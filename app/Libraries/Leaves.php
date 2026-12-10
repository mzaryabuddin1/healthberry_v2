<?php

namespace App\Libraries;

/**
 * Leave rules. Field users are approved by their manager (or Super Admin), managers by Super Admin.
 * Only approved leave counts: those days are not "absent", and visits planned on them are cancelled.
 */
class Leaves
{
    public const TYPES = ['casual' => 'Casual', 'sick' => 'Sick', 'annual' => 'Annual', 'unpaid' => 'Unpaid'];

    private const VISIT_MARK = 'On leave (leave #';

    public static function label(string $type): string
    {
        return self::TYPES[$type] ?? ucfirst($type);
    }

    /** Working days (no weekly off / holidays) covered by a leave, optionally limited to a date range. */
    public static function workingDays(string $from, string $to, ?string $min = null, ?string $max = null): int
    {
        $from = $min ? max($from, $min) : $from;
        $to   = $max ? min($to, $max) : $to;

        return $from <= $to ? count(UserStats::workingDays($from, $to)) : 0;
    }

    /**
     * Approved leave days between two dates as [userId => [date => type]].
     *
     * @param list<int>|null $userIds null = everyone
     */
    public static function days(?array $userIds, string $from, string $to): array
    {
        $q = db_connect()->table('leaves')->where('status', 'approved')->where('from_date <=', $to)->where('to_date >=', $from);
        if ($userIds !== null) {
            $q->whereIn('user_id', $userIds ?: [0]);
        }
        $out = [];
        foreach ($q->get()->getResultArray() as $l) {
            $end = strtotime(min($to, $l['to_date']));
            for ($t = strtotime(max($from, $l['from_date'])); $t <= $end; $t = strtotime('+1 day', $t)) {
                $out[(int) $l['user_id']][date('Y-m-d', $t)] = $l['type'];
            }
        }

        return $out;
    }

    /** Who is on approved leave on a date: [userId => type]. */
    public static function on(string $date, ?array $userIds = null): array
    {
        return array_map(static fn ($d) => $d[$date], self::days($userIds, $date, $date));
    }

    /** Returns [id|null, error|null]. */
    public static function apply(array $me, array $p): array
    {
        $db     = db_connect();
        $type   = (string) ($p['type'] ?? '');
        $from   = (string) ($p['from_date'] ?? '');
        $to     = (string) ($p['to_date'] ?? '');
        $reason = trim((string) ($p['reason'] ?? ''));
        $isDate = static fn ($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));

        if (! isset(self::TYPES[$type])) {
            return [null, 'Choose the type of leave.'];
        }
        if (! $isDate($from) || ! $isDate($to) || $to < $from) {
            return [null, 'Choose valid dates. "To" cannot be before "From".'];
        }
        if ($from < date('Y-m-d', strtotime('-30 days'))) {
            return [null, 'Leave cannot start more than 30 days in the past.'];
        }
        if ($to > date('Y-m-d', strtotime($from . ' +59 days'))) {
            return [null, 'One application can cover at most 60 days.'];
        }
        if ($reason === '' || mb_strlen($reason) > 500) {
            return [null, 'Write a reason (up to 500 characters).'];
        }
        $days = self::workingDays($from, $to);
        if (! $days) {
            return [null, 'Those dates are only holidays or weekly off days, so no leave is needed.'];
        }
        $clash = $db->table('leaves')->where('user_id', $me['id'])->whereIn('status', ['pending', 'approved'])->where('from_date <=', $to)->where('to_date >=', $from)->countAllResults();
        if ($clash) {
            return [null, 'You already have a leave request covering some of these dates.'];
        }

        $now = date('Y-m-d H:i:s');
        $db->table('leaves')->insert(['user_id' => $me['id'], 'type' => $type, 'from_date' => $from, 'to_date' => $to, 'reason' => $reason, 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now]);
        $id = (int) $db->insertID();
        audit('leave', $id, 'applied');
        Notify::approversOf((int) $me['id'], 'Leave request', $me['name'] . ': ' . self::label($type) . ' leave, ' . self::range($from, $to) . ' (' . $days . ' working day' . ($days > 1 ? 's' : '') . ').', 'admin/leaves');

        return [$id, null];
    }

    public static function range(string $from, string $to): string
    {
        return date('d M', strtotime($from)) . ($to !== $from ? ' - ' . date('d M', strtotime($to)) : '');
    }

    /** Super Admin decides any request; a manager decides their own field users' requests (never their own). */
    public static function canDecide(array $me, array $leave): bool
    {
        if ($me['role'] === 'super_admin') {
            return true;
        }
        if ($me['role'] !== 'manager' || (int) $leave['user_id'] === (int) $me['id']) {
            return false;
        }

        return db_connect()->table('users')->where('id', $leave['user_id'])->where('role', 'field_user')->where('manager_id', $me['id'])->countAllResults() > 0;
    }

    /** Visits not yet done on approved leave days are cancelled, so they never show up as missed. */
    public static function cancelVisits(array $leave): int
    {
        $db = db_connect();
        $db->table('visits')->where('assigned_to', $leave['user_id'])->where('visit_date >=', $leave['from_date'])->where('visit_date <=', $leave['to_date'])
            ->whereIn('status', ['planned', 'pending_approval', 'missed'])
            ->update(['status' => 'cancelled', 'reject_reason' => self::VISIT_MARK . $leave['id'] . ')', 'updated_at' => date('Y-m-d H:i:s')]);

        return $db->affectedRows();
    }

    /** An approved leave was withdrawn: bring back the visits it cancelled. */
    public static function restoreVisits(array $leave): void
    {
        $db   = db_connect();
        $mark = self::VISIT_MARK . $leave['id'] . ')';
        $now  = date('Y-m-d H:i:s');
        // A manager's own plan that was never approved goes back to waiting for approval.
        $db->table('visits')->where('reject_reason', $mark)->where('status', 'cancelled')->where('is_self_plan', 1)->where('approved_by', null)
            ->update(['status' => 'pending_approval', 'reject_reason' => null, 'updated_at' => $now]);
        $db->table('visits')->where('reject_reason', $mark)->where('status', 'cancelled')
            ->update(['status' => 'planned', 'reject_reason' => null, 'updated_at' => $now]);
    }

    /** Requests with names and working-day counts, newest first. */
    public static function listing(?array $userIds, ?string $status = null, ?string $from = null, ?string $to = null): array
    {
        $q = db_connect()->table('leaves l')->select('l.*, u.name, u.role, u.manager_id, d.name AS decider')
            ->join('users u', 'u.id = l.user_id')->join('users d', 'd.id = l.decided_by', 'left');
        if ($userIds !== null) {
            $q->whereIn('l.user_id', $userIds ?: [0]);
        }
        if ($status) {
            $q->where('l.status', $status);
        }
        if ($from && $to) {
            $q->where('l.from_date <=', $to)->where('l.to_date >=', $from);
        }
        $rows = $q->orderBy("l.status = 'pending'", 'DESC', false)->orderBy('l.from_date', 'DESC')->limit(300)->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['days'] = self::workingDays($r['from_date'], $r['to_date']);
        }

        return $rows;
    }
}
