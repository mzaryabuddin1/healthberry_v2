<?php

namespace App\Libraries;

/**
 * Progress numbers for a field user / field manager: attendance, calls, visits and sales.
 * Holidays (and the weekly off day, default Sunday) are excluded from "working days".
 */
class UserStats
{
    /** @return array<string,string> date => holiday title, for the range */
    public static function holidays(string $from, string $to): array
    {
        $out = [];
        foreach (db_connect()->table('holidays')->where('holiday_date >=', $from)->where('holiday_date <=', $to)->get()->getResultArray() as $h) {
            $out[$h['holiday_date']] = $h['title'];
        }
        return $out;
    }

    /** Is this a weekly-off day (setting `weekly_off`, e.g. "Sun" or "Fri,Sat")? */
    public static function isWeeklyOff(string $date): bool
    {
        $off = array_filter(array_map('trim', explode(',', (string) setting_val('weekly_off', 'Sun'))));
        return in_array(date('D', strtotime($date)), $off, true);
    }

    /** Working days from..to (inclusive), no holidays / weekly off. */
    public static function workingDays(string $from, string $to, ?array $holidays = null): array
    {
        $holidays ??= self::holidays($from, $to);
        $days = [];
        for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
            $d = date('Y-m-d', $t);
            if (! isset($holidays[$d]) && ! self::isWeeklyOff($d)) {
                $days[] = $d;
            }
        }
        return $days;
    }

    /** Date (Y-m-d) an account was created, or null when unknown. */
    public static function joinedOn(?string $createdAt): ?string
    {
        return $createdAt ? substr($createdAt, 0, 10) : null;
    }

    /** Month helper: [from, to, label, prev, next] for "YYYY-MM". */
    public static function month(?string $m): array
    {
        $m    = $m && preg_match('/^\d{4}-\d{2}$/', $m) ? $m : date('Y-m');
        $from = $m . '-01';
        $to   = date('Y-m-t', strtotime($from));
        return ['from' => $from, 'to' => $to, 'key' => $m, 'label' => date('F Y', strtotime($from)),
            'prev' => date('Y-m', strtotime($from . ' -1 month')), 'next' => date('Y-m', strtotime($from . ' +1 month'))];
    }

    /** [1 => working days, 2 => present, 3 => leave, 4 => absent, 5 => attendance %] for the report. Today is not counted as absent. */
    public static function presence(int $userId, string $from, string $to): array
    {
        $s = self::summary($userId, $from, $to);

        return [1 => $s['work_days'], 2 => $s['present'], 3 => $s['leave_days'], 4 => count($s['absent_days']), 5 => $s['attendance_pct'] === null ? '-' : $s['attendance_pct'] . '%'];
    }

    public static function summary(int $userId, string $from, string $to): array
    {
        $db     = db_connect();
        $today  = date('Y-m-d');
        $upTo   = min($to, $today);
        $hol    = self::holidays($from, $to);
        $user   = $db->table('users')->select('role, created_at')->where('id', $userId)->get()->getRowArray() ?? [];
        // Nothing is expected of a user before the day the account was created.
        $joined = self::joinedOn($user['created_at'] ?? null);
        $start  = $joined ? max($from, $joined) : $from;
        $work   = $start <= $upTo ? self::workingDays($start, $upTo, $hol) : [];
        $goal   = Hb::dailyTarget($userId);

        // Attendance
        $att = [];
        foreach ($db->table('attendance')->where('user_id', $userId)->where('att_date >=', $from)->where('att_date <=', $to)->where('status', 'present')->orderBy('att_date')->get()->getResultArray() as $a) {
            $att[$a['att_date']] = $a;
        }
        // Approved leave is not a working day for this person, unless they came in anyway.
        $leave = Leaves::days([$userId], $from, $to)[$userId] ?? [];
        $leaveWork = array_values(array_diff(array_intersect($work, array_keys($leave)), array_keys($att)));
        $work  = array_values(array_diff($work, $leaveWork));

        $presentWork = count(array_intersect($work, array_keys($att)));
        // Today is not over yet, so it is never listed as absent.
        $absent      = array_values(array_filter(array_diff($work, array_keys($att)), static fn ($d) => $d < $today));

        // Calls = unique doctors with a valid (checked-in/completed) visit per day
        $calls = [];
        foreach ($db->table('visits')->select('visit_date, COUNT(DISTINCT doctor_id) AS c')->where('assigned_to', $userId)->where('target_type', 'doctor')
            ->whereIn('status', ['checked_in', 'completed'])->where('visit_date >=', $from)->where('visit_date <=', $to)->groupBy('visit_date')->get()->getResultArray() as $r) {
            $calls[$r['visit_date']] = (int) $r['c'];
        }
        $goalDays = count(array_filter($work, static fn ($d) => ($calls[$d] ?? 0) >= $goal));

        // Visit statuses
        $vs = ['planned' => 0, 'completed' => 0, 'checked_in' => 0, 'missed' => 0, 'cancelled' => 0, 'pending_approval' => 0, 'rejected' => 0];
        foreach ($db->table('visits')->select('status, COUNT(*) AS c')->where('assigned_to', $userId)->where('visit_date >=', $from)->where('visit_date <=', $to)->groupBy('status')->get()->getResultArray() as $r) {
            $vs[$r['status']] = (int) $r['c'];
        }
        $dups = (int) $db->table('visit_punches')->where('user_id', $userId)->where('is_duplicate', 1)->where('DATE(captured_at) >=', $from)->where('DATE(captured_at) <=', $to)->countAllResults();

        // Sales
        $salesByStatus = [];
        foreach ($db->table('invoices')->select('status, COUNT(*) AS c, SUM(total) AS amt')->where('field_user_id', $userId)->where('status !=', 'draft')
            ->where('DATE(created_at) >=', $from)->where('DATE(created_at) <=', $to)->groupBy('status')->get()->getResultArray() as $r) {
            $salesByStatus[$r['status']] = ['count' => (int) $r['c'], 'amount' => (float) $r['amt']];
        }
        $approvedDaily = [];
        foreach ($db->table('invoices')->select('DATE(approved_at) AS d, SUM(total) AS amt')->where('field_user_id', $userId)->where('status', 'approved')
            ->where('DATE(approved_at) >=', $from)->where('DATE(approved_at) <=', $to)->groupBy('DATE(approved_at)')->get()->getResultArray() as $r) {
            $approvedDaily[$r['d']] = (float) $r['amt'];
        }
        $enteredDaily = [];
        foreach ($db->table('invoices')->select('DATE(created_at) AS d, SUM(total) AS amt')->where('field_user_id', $userId)->where('status !=', 'draft')->where('status !=', 'rejected')
            ->where('DATE(created_at) >=', $from)->where('DATE(created_at) <=', $to)->groupBy('DATE(created_at)')->get()->getResultArray() as $r) {
            $enteredDaily[$r['d']] = (float) $r['amt'];
        }

        $role = $user['role'] ?? 'field_user';

        // A manager's progress shows the team's sales beside their own.
        $team = null;
        if ($role === 'manager') {
            $ids  = array_column($db->table('users')->select('id')->where('manager_id', $userId)->get()->getResultArray(), 'id');
            $team = ['members' => count($ids), 'approved' => 0.0, 'entered' => 0.0];
            if ($ids) {
                $team['approved'] = (float) ($db->table('invoices')->selectSum('total', 'amt')->whereIn('field_user_id', $ids)->where('status', 'approved')
                    ->where('DATE(approved_at) >=', $from)->where('DATE(approved_at) <=', $to)->get()->getRowArray()['amt'] ?? 0);
                $team['entered'] = (float) ($db->table('invoices')->selectSum('total', 'amt')->whereIn('field_user_id', $ids)->whereNotIn('status', ['draft', 'rejected'])
                    ->where('DATE(created_at) >=', $from)->where('DATE(created_at) <=', $to)->get()->getRowArray()['amt'] ?? 0);
            }
        }

        return [
            'from' => $from, 'to' => $to, 'goal' => $goal, 'holidays' => $hol, 'joined' => $joined, 'leave' => $leave, 'leave_days' => count($leaveWork),
            'work_days' => count($work), 'present' => $presentWork, 'absent_days' => $absent, 'attendance' => $att,
            'attendance_pct' => $work ? round($presentWork / count($work) * 100) : null,
            'calls' => $calls, 'calls_total' => array_sum($calls), 'goal_days' => $goalDays,
            'calls_pct' => $work ? round(array_sum(array_intersect_key($calls, array_flip($work))) / (count($work) * max(1, $goal)) * 100) : null,
            'visits' => $vs, 'duplicates' => $dups,
            'sales_status' => $salesByStatus, 'approved_total' => array_sum($approvedDaily), 'entered_total' => array_sum($enteredDaily),
            'team_sales' => $team,
            'approved_daily' => $approvedDaily, 'entered_daily' => $enteredDaily,
            'targets' => Hb::targetProgress($userId, $role),
            'gifts_given' => (int) ($db->table('gift_stock_moves')->selectSum('qty', 'q')->where('field_user_id', $userId)->where('type', 'given')->where('DATE(created_at) >=', $from)->where('DATE(created_at) <=', $to)->get()->getRowArray()['q'] ?? 0),
        ];
    }

    /** Daily series (date => value) for chart labels. */
    public static function days(string $from, string $to): array
    {
        $out = [];
        for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
            $out[] = date('Y-m-d', $t);
        }
        return $out;
    }

    /** Quick "today" snapshot for several users (team lists). */
    public static function today(array $userIds): array
    {
        if (! $userIds) {
            return [];
        }
        $db    = db_connect();
        $today = date('Y-m-d');
        $out   = [];
        foreach ($userIds as $id) {
            $out[(int) $id] = ['leave' => null, 'attended' => false, 'at' => null, 'calls' => 0, 'planned' => 0, 'sales_month' => 0.0, 'target' => 0];
        }
        foreach ($db->table('users')->select('id, daily_call_target')->whereIn('id', $userIds)->get()->getResultArray() as $u) {
            $out[(int) $u['id']]['target'] = (int) $u['daily_call_target'];
        }
        foreach (Leaves::on($today, $userIds) as $uid => $type) {
            $out[$uid]['leave'] = $type;
        }
        foreach ($db->table('attendance')->whereIn('user_id', $userIds)->where('att_date', $today)->where('status', 'present')->get()->getResultArray() as $a) {
            $out[(int) $a['user_id']]['attended'] = true;
            $out[(int) $a['user_id']]['at'] = date('H:i', strtotime($a['marked_at']));
        }
        foreach ($db->table('visits')->select('assigned_to, COUNT(DISTINCT doctor_id) AS c')->whereIn('assigned_to', $userIds)->where('visit_date', $today)->where('target_type', 'doctor')->whereIn('status', ['checked_in', 'completed'])->groupBy('assigned_to')->get()->getResultArray() as $r) {
            $out[(int) $r['assigned_to']]['calls'] = (int) $r['c'];
        }
        foreach ($db->table('visits')->select('assigned_to, COUNT(*) AS c')->whereIn('assigned_to', $userIds)->where('visit_date', $today)->whereIn('status', ['planned', 'checked_in', 'completed'])->groupBy('assigned_to')->get()->getResultArray() as $r) {
            $out[(int) $r['assigned_to']]['planned'] = (int) $r['c'];
        }
        foreach ($db->table('invoices')->select('field_user_id, SUM(total) AS amt')->whereIn('field_user_id', $userIds)->where('status', 'approved')->where('DATE(approved_at) >=', date('Y-m-01'))->groupBy('field_user_id')->get()->getResultArray() as $r) {
            $out[(int) $r['field_user_id']]['sales_month'] = (float) $r['amt'];
        }
        return $out;
    }
}
