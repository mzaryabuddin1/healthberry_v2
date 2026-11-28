<?php

namespace App\Libraries;

/**
 * Gift inventory built on the gift_stock_moves ledger.
 *
 *   in the store  = stock_in + returned - allocate - written_off
 *   with field    = allocate - given - returned          (per field user)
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
    public static function allocate(int $itemId, int $qty, int $userId, int $doctorId, int $requestId): ?string
    {
        $db = self::db();
        $db->transStart();
        $db->query('SELECT id FROM gift_items WHERE id = ? FOR UPDATE', [$itemId]);
        $have = self::available($itemId);
        if ($have < $qty) {
            $db->transComplete();

            return "Not enough stock: only $have in the store, $qty needed.";
        }
        self::move($itemId, 'allocate', $qty, ['user' => $userId, 'doctor' => $doctorId, 'request' => $requestId]);
        $db->transComplete();

        return $db->transStatus() ? null : 'Could not reserve the stock. Please try again.';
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

    /** What each field user is still holding (allocated but not yet given / returned). */
    public static function holdings(?array $userIds = null): array
    {
        $sql = "SELECT m.field_user_id, u.name AS user_name, i.id AS item_id, i.name AS item_name,
                    SUM(CASE WHEN m.type = 'allocate' THEN m.qty WHEN m.type IN ('given','returned') THEN -m.qty ELSE 0 END) AS holding
                FROM gift_stock_moves m
                JOIN users u ON u.id = m.field_user_id
                JOIN gift_items i ON i.id = m.gift_item_id
                WHERE m.field_user_id IS NOT NULL";
        $bind = [];
        if ($userIds !== null) {
            if (! $userIds) {
                return [];
            }
            $sql  .= ' AND m.field_user_id IN (' . implode(',', array_map('intval', $userIds)) . ')';
        }
        $sql .= ' GROUP BY m.field_user_id, u.name, i.id, i.name HAVING holding > 0 ORDER BY u.name, i.name';

        return self::db()->query($sql, $bind)->getResultArray();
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
