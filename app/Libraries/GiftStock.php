<?php

namespace App\Libraries;

/**
 * Gift inventory built on the gift_stock_moves ledger.
 *
 *   in the store  = stock_in + returned - allocate - written_off
 *   with field    = allocate - given - returned          (per field user: their gift bag)
 *   handed out    = given
 */
class GiftStock
{
    private static function db()
    {
        return db_connect();
    }

    /** Record one movement. */
    public static function move(int $itemId, string $type, int $qty, array $ctx = []): void
    {
        if ($qty < 1) {
            return;
        }
        self::db()->table('gift_stock_moves')->insert([
            'gift_item_id'  => $itemId,
            'type'          => $type,
            'qty'           => $qty,
            'field_user_id' => $ctx['user'] ?? null,
            'doctor_id'     => $ctx['doctor'] ?? null,
            'request_id'    => $ctx['request'] ?? null,
            'visit_id'      => $ctx['visit'] ?? null,
            'note'          => ($ctx['note'] ?? '') !== '' ? $ctx['note'] : null,
            'created_by'    => (int) session()->get('user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /** Units currently in the store for one item. */
    public static function available(int $itemId): int
    {
        $r = self::db()->query(
            "SELECT COALESCE(SUM(CASE WHEN type IN ('stock_in','returned') THEN qty WHEN type IN ('allocate','written_off') THEN -qty ELSE 0 END), 0) AS n
             FROM gift_stock_moves WHERE gift_item_id = ?",
            [$itemId]
        )->getRowArray();

        return (int) $r['n'];
    }

    /**
     * Take stock out of the store for a field user. Locks the item row so two admins
     * cannot allocate the same units at once. Returns an error message or null.
     */
    public static function allocate(int $itemId, int $qty, int $userId, int $requestId): ?string
    {
        $db = self::db();
        $db->transStart();
        $db->query('SELECT id FROM gift_items WHERE id = ? FOR UPDATE', [$itemId]);
        $have = self::available($itemId);
        if ($have < $qty) {
            $db->transComplete();

            return "Not enough stock: only $have in the store, $qty needed.";
        }
        self::move($itemId, 'allocate', $qty, ['user' => $userId, 'request' => $requestId]);
        $db->transComplete();

        return $db->transStatus() ? null : 'Could not reserve the stock. Please try again.';
    }

    // ------------------------------------------------ the field user's gift bag

    /** What one user has of one gift: holding (in the bag), waiting (being returned) and free to use. */
    public static function bag(int $userId, int $itemId): array
    {
        $holding = (int) self::db()->query(
            "SELECT COALESCE(SUM(CASE WHEN type = 'allocate' THEN qty WHEN type IN ('given','returned') THEN -qty ELSE 0 END), 0) AS n
             FROM gift_stock_moves WHERE field_user_id = ? AND gift_item_id = ?",
            [$userId, $itemId]
        )->getRowArray()['n'];
        $waiting = (int) self::db()->query(
            "SELECT COALESCE(SUM(qty), 0) AS n FROM gift_returns WHERE field_user_id = ? AND gift_item_id = ? AND status = 'waiting'",
            [$userId, $itemId]
        )->getRowArray()['n'];

        return ['holding' => $holding, 'waiting' => $waiting, 'free' => max(0, $holding - $waiting)];
    }

    /**
     * Run $fn while the gift item is locked, so a double tap cannot use the same units twice.
     * $fn returns an error message or null.
     */
    private static function locked(int $itemId, callable $fn): ?string
    {
        $db = self::db();
        $db->transStart();
        $db->query('SELECT id FROM gift_items WHERE id = ? FOR UPDATE', [$itemId]);
        $err = $fn();
        $db->transComplete();

        return $err ?? ($db->transStatus() ? null : 'Could not save. Please try again.');
    }

    private static function limit(string $verb, int $qty, int $free): ?string
    {
        if ($free < 1) {
            return "There are none of this gift available to $verb.";
        }

        return $qty < 1 || $qty > $free ? "You can $verb between 1 and $free unit(s)." : null;
    }

    /** Field user gives units from their bag to a doctor. */
    public static function give(int $userId, int $itemId, int $doctorId, int $qty, string $note, ?int $visitId): ?string
    {
        return self::locked($itemId, static function () use ($userId, $itemId, $doctorId, $qty, $note, $visitId) {
            if ($err = self::limit('give', $qty, self::bag($userId, $itemId)['free'])) {
                return $err;
            }
            self::move($itemId, 'given', $qty, ['user' => $userId, 'doctor' => $doctorId, 'visit' => $visitId, 'note' => $note]);

            return null;
        });
    }

    /** Field user says they are giving units back; stock changes only when the admin confirms. */
    public static function askReturn(int $userId, int $itemId, int $qty, string $note): ?string
    {
        return self::locked($itemId, static function () use ($userId, $itemId, $qty, $note) {
            if ($err = self::limit('return', $qty, self::bag($userId, $itemId)['free'])) {
                return $err;
            }
            $now = date('Y-m-d H:i:s');
            self::db()->table('gift_returns')->insert([
                'field_user_id' => $userId, 'gift_item_id' => $itemId, 'qty' => $qty, 'note' => $note ?: null,
                'status' => 'waiting', 'created_at' => $now, 'updated_at' => $now,
            ]);

            return null;
        });
    }

    /** Settle a waiting return: received (back into the store), declined (not handed in) or withdrawn. */
    public static function closeReturn(int $returnId, string $status, ?string $reason = null): ?string
    {
        $row = self::db()->table('gift_returns')->where('id', $returnId)->get()->getRowArray();
        if (! $row) {
            return 'Return not found.';
        }

        return self::locked((int) $row['gift_item_id'], static function () use ($returnId, $status, $reason) {
            $r = self::db()->query('SELECT * FROM gift_returns WHERE id = ? FOR UPDATE', [$returnId])->getRowArray();
            if ($r['status'] !== 'waiting') {
                return 'This return was already dealt with.';
            }
            self::db()->table('gift_returns')->where('id', $returnId)->update([
                'status' => $status, 'reason' => $reason, 'decided_by' => (int) session()->get('user_id') ?: null, 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            if ($status === 'received') {
                self::move((int) $r['gift_item_id'], 'returned', (int) $r['qty'], ['user' => (int) $r['field_user_id'], 'note' => (string) $r['note']]);
            }

            return null;
        });
    }

    /** Admin takes units back from a user directly, without a return being sent first. */
    public static function takeBack(int $userId, int $itemId, int $qty, string $note): ?string
    {
        return self::locked($itemId, static function () use ($userId, $itemId, $qty, $note) {
            if ($err = self::limit('receive', $qty, self::bag($userId, $itemId)['free'])) {
                return $err;
            }
            self::move($itemId, 'returned', $qty, ['user' => $userId, 'note' => $note]);

            return null;
        });
    }

    /** Return requests with names, newest first. */
    public static function returns(?array $userIds, array $statuses, int $limit = 100): array
    {
        if ($userIds === []) {
            return [];
        }
        $q = self::db()->table('gift_returns r')->select('r.*, i.name AS item_name, u.name AS user_name')
            ->join('gift_items i', 'i.id = r.gift_item_id')->join('users u', 'u.id = r.field_user_id', 'left')
            ->whereIn('r.status', $statuses);
        if ($userIds !== null) {
            $q->whereIn('r.field_user_id', $userIds);
        }

        return $q->orderBy('r.id', 'DESC')->limit($limit)->get()->getResultArray();
    }

    /** Per field user and gift: received, given, returned and still holding (one row per pair ever issued). */
    public static function userStock(?array $userIds = null): array
    {
        if ($userIds === []) {
            return [];
        }
        $where = $userIds === null ? '' : ' AND m.field_user_id IN (' . implode(',', array_map('intval', $userIds)) . ')';

        return self::db()->query(
            "SELECT m.field_user_id, u.name AS user_name, i.id AS item_id, i.name AS item_name,
                COALESCE(SUM(CASE WHEN m.type = 'allocate' THEN m.qty END), 0) AS received,
                COALESCE(SUM(CASE WHEN m.type = 'given' THEN m.qty END), 0)    AS given,
                COALESCE(SUM(CASE WHEN m.type = 'returned' THEN m.qty END), 0) AS returned,
                SUM(CASE WHEN m.type = 'allocate' THEN m.qty WHEN m.type IN ('given','returned') THEN -m.qty ELSE 0 END) AS holding,
                (SELECT COALESCE(SUM(r.qty), 0) FROM gift_returns r WHERE r.field_user_id = m.field_user_id AND r.gift_item_id = i.id AND r.status = 'waiting') AS waiting
             FROM gift_stock_moves m
             JOIN users u ON u.id = m.field_user_id
             JOIN gift_items i ON i.id = m.gift_item_id
             WHERE m.field_user_id IS NOT NULL $where
             GROUP BY m.field_user_id, u.name, i.id, i.name ORDER BY u.name, i.name"
        )->getResultArray();
    }

    /** Handovers to doctors, newest first. Filters: item, user, doctor, from, to. */
    public static function handovers(?array $userIds, array $f = [], int $limit = 500): array
    {
        if ($userIds === []) {
            return [];
        }
        $q = self::db()->table('gift_stock_moves m')
            ->select('m.*, i.name AS item_name, u.name AS user_name, d.name AS doctor_name, d.city AS doctor_city, d.area AS doctor_area')
            ->join('gift_items i', 'i.id = m.gift_item_id')
            ->join('users u', 'u.id = m.field_user_id', 'left')
            ->join('doctors d', 'd.id = m.doctor_id', 'left')
            ->where('m.type', 'given');
        if ($userIds !== null) {
            $q->whereIn('m.field_user_id', $userIds);
        }
        if (! empty($f['item']))   $q->where('m.gift_item_id', (int) $f['item']);
        if (! empty($f['user']))   $q->where('m.field_user_id', (int) $f['user']);
        if (! empty($f['doctor'])) $q->where('m.doctor_id', (int) $f['doctor']);
        if (! empty($f['from']))   $q->where('m.created_at >=', $f['from'] . ' 00:00:00');
        if (! empty($f['to']))     $q->where('m.created_at <=', $f['to'] . ' 23:59:59');

        return $q->orderBy('m.id', 'DESC')->limit($limit)->get()->getResultArray();
    }

    /** Per-item totals for the balance table. */
    public static function balances(): array
    {
        return self::db()->query(
            "SELECT i.id, i.name, i.is_active,
                COALESCE(SUM(CASE WHEN m.type = 'stock_in' THEN m.qty END), 0)    AS total_in,
                COALESCE(SUM(CASE WHEN m.type = 'allocate' THEN m.qty END), 0)    AS allocated,
                COALESCE(SUM(CASE WHEN m.type = 'given' THEN m.qty END), 0)       AS given,
                COALESCE(SUM(CASE WHEN m.type = 'returned' THEN m.qty END), 0)    AS returned,
                COALESCE(SUM(CASE WHEN m.type = 'written_off' THEN m.qty END), 0) AS written_off
             FROM gift_items i LEFT JOIN gift_stock_moves m ON m.gift_item_id = i.id
             GROUP BY i.id, i.name, i.is_active ORDER BY i.name"
        )->getResultArray();
    }

    /** Store balance for each item keyed by id (used for "in stock" hints). */
    public static function availableMap(): array
    {
        $out = [];
        foreach (self::balances() as $b) {
            $out[(int) $b['id']] = (int) $b['total_in'] + (int) $b['returned'] - (int) $b['allocated'] - (int) $b['written_off'];
        }

        return $out;
    }
}
