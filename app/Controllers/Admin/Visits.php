<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\ListTable;

class Visits extends BaseController
{
    /** Time passed without check-in => Missed. */
    public static function markMissed(): void
    {
        db_connect()->table('visits')
            ->whereIn('status', ['planned'])
            ->where('visit_date <', date('Y-m-d'))
            ->update(['status' => 'missed', 'updated_at' => date('Y-m-d H:i:s')]);
    }

    private function assignees(): array
    {
        $me = current_user();
        $q  = db_connect()->table('users')->select('id, name, role')->where('is_active', 1);
        if ($me['role'] === 'field_user') {
            $q->where('id', $me['id']);
        } elseif ($me['role'] === 'manager') {
            $q->groupStart()->where('manager_id', $me['id'])->orWhere('id', $me['id'])->groupEnd();
        } else {
            $q->whereIn('role', ['field_user', 'manager']);
        }
        return $q->orderBy('name')->get()->getResultArray();
    }

    public function index()
    {
        self::markMissed();
        $me   = current_user();
        $ids  = Hb::scopeUserIds($me);
        $list = new ListTable('admin/visits', ['q', 'from', 'to', 'user', 'status', 'type', 'exception'], [
            'date' => 'v.visit_date', 'user' => 'u.name', 'target' => 'COALESCE(d.name, c.shop_name)',
            'window' => 'v.window_start', 'status' => 'v.status', 'checkin' => 'v.checkin_at',
        ], ['date', 'checkin']);
        $f = $list->f;

        $q = db_connect()->table('visits v')
            ->select('v.*, u.name AS user_name, d.name AS doctor_name, c.shop_name AS chemist_name')
            ->join('users u', 'u.id = v.assigned_to', 'left')
            ->join('doctors d', 'd.id = v.doctor_id', 'left')
            ->join('chemists c', 'c.id = v.chemist_id', 'left');
        if ($ids !== null) {
            $q->whereIn('v.assigned_to', $ids);
        }
        if ($f['q'] !== '') {
            $q->groupStart()->like('d.name', $f['q'])->orLike('c.shop_name', $f['q'])->groupEnd();
        }
        if ($f['status'] !== '')    $q->where('v.status', $f['status']);
        if ($f['user'] !== '')      $q->where('v.assigned_to', (int) $f['user']);
        if ($f['type'] !== '')      $q->where('v.target_type', $f['type']);
        if ($f['from'] !== '')      $q->where('v.visit_date >=', $f['from']);
        if ($f['to'] !== '')        $q->where('v.visit_date <=', $f['to']);
        if ($f['exception'] !== '') $q->where('v.exception_status', 'pending');
        // Without a date, status or exception filter, older visits are left out.
        $recent = $f['from'] === '' && $f['to'] === '' && $f['status'] === '' && $f['exception'] === '';
        if ($recent) {
            $q->where('v.visit_date >=', date('Y-m-d', strtotime('-7 days')));
        }
        $default = static fn ($q) => $q->orderBy('v.visit_date', 'DESC')->orderBy('v.window_start');

        if ($list->wantsCsv()) {
            $header = ['Date', 'User', 'Type', 'Doctor / Chemist', 'Window start', 'Window end', 'Status', 'Self planned', 'With manager', 'Checked in', 'Distance (m)', 'GPS exception', 'Exception reason', 'Reject reason', 'Result', 'Notes'];

            return $list->csv('visits', $header, array_map(static fn ($r) => [
                $r['visit_date'], $r['user_name'], ucfirst($r['target_type']), $r['doctor_name'] ?? $r['chemist_name'],
                substr((string) $r['window_start'], 0, 5), substr((string) $r['window_end'], 0, 5), ucwords(str_replace('_', ' ', $r['status'])),
                $r['is_self_plan'] ? 'Yes' : 'No', $r['with_manager'] ? 'Yes' : 'No', $r['checkin_at'], $r['distance_m'],
                $r['exception_status'] === 'none' ? '' : ucfirst($r['exception_status']), $r['exception_reason'], $r['reject_reason'], $r['result'], $r['notes'],
            ], $list->all($q, $default, 'v.id')));
        }

        return view('admin/visits/index', [
            'title' => 'Visits', 'list' => $list, 'rows' => $list->rows($q, $default, 'v.id'),
            'users' => array_column($this->assignees(), 'name', 'id'), 'recent' => $recent, 'me' => $me,
        ]);
    }

    public function form()
    {
        $db  = db_connect();
        $me  = current_user();
        $doc = $db->table('doctors')->where('status', 'active');
        $chem = $db->table('chemists')->where('status', 'active');
        if ($me['role'] !== 'super_admin') {
            $city = Hb::userCity((int) $me['id']);
            if ($city === '') {
                $doc->where('id', 0);
                $chem->where('id', 0);
            } else {
                $doc->where('city', $city);
                $chem->where('city', $city);
            }
        }

        return view('admin/visits/form', [
            'title'    => 'Plan visits',
            'users'    => $this->assignees(),
            'doctors'  => $doc->orderBy('name')->get()->getResultArray(),
            'chemists' => $chem->orderBy('shop_name')->get()->getResultArray(),
            'me'       => $me,
            'city'     => $me['role'] === 'super_admin' ? '' : Hb::userCity((int) $me['id']),
        ]);
    }

    /** Statuses that still count as "already planned" when checking for duplicates. */
    private const LIVE = ['pending_approval', 'planned', 'checked_in', 'completed'];

    public function save()
    {
        $me = current_user();
        $db = db_connect();
        $p  = $this->request->getPost();

        $rules = [
            'assigned_to' => 'required|is_natural_no_zero',
            'target_type' => 'required|in_list[doctor,chemist]',
            'visit_date'  => 'required|valid_date[Y-m-d]',
            'end_date'    => 'permit_empty|valid_date[Y-m-d]',
        ];
        if (! $this->validateData($p, $rules)) {
            return redirect()->back()->withInput()->with('errors', array_values($this->validator->getErrors()));
        }

        $assignee = (int) $p['assigned_to'];
        if (! in_array($assignee, $this->visibleUserIds(), true)) {
            return redirect()->back()->withInput()->with('error', 'You cannot plan visits for that user.');
        }

        // One or many doctors / chemists in a single plan.
        $type     = $p['target_type'];
        // The field app plans doctor calls only, in any city (intercity tours).
        $fromField = str_contains('/' . trim($this->request->getUri()->getPath(), '/') . '/', '/field/');
        if ($fromField && $type !== 'doctor') {
            return redirect()->back()->withInput()->with('error', 'Only doctor visits can be planned.');
        }
        $table    = $type === 'doctor' ? 'doctors' : 'chemists';
        $partyIds = array_values(array_unique(array_filter(array_map('intval', (array) ($p[$type === 'doctor' ? 'doctor_ids' : 'chemist_ids'] ?? [])))));
        if (! $partyIds) {
            return redirect()->back()->withInput()->with('error', 'Select at least one ' . $type . ' to visit.');
        }
        $partyQ = $db->table($table)->select('id')->whereIn('id', $partyIds)->where('status', 'active');
        // Field app plans may be in any city (intercity tours); the back office stays limited to the person's own.
        $cityLocked = ! $fromField && in_array($me['role'], ['field_user', 'manager'], true);
        if ($cityLocked) {
            $city = Hb::userCity((int) $me['id']);
            if ($city === '') {
                return redirect()->back()->withInput()->with('error', 'Your account has no city, so a plan cannot be made. Ask Super Admin to set your city.');
            }
            $partyQ->where('city', $city);
        }
        $valid = array_map('intval', array_column($partyQ->get()->getResultArray(), 'id'));
        if (count($valid) !== count($partyIds)) {
            return redirect()->back()->withInput()->with('error', 'Only active ' . $type . 's' . ($cityLocked ? ' in your city' : '') . ' can be planned.');
        }

        // A field user or manager planning their own day can call the same day.
        $selfPlan = in_array($me['role'], ['field_user', 'manager'], true) && $assignee === (int) $me['id'];
        $status   = 'planned';

        // Build date list (single date, or repeat on weekdays until end date)
        $dates = [$p['visit_date']];
        $days  = array_map('intval', (array) ($p['days'] ?? []));
        if (! empty($p['end_date']) && $days) {
            $dates = [];
            $cur = strtotime($p['visit_date']);
            $end = min(strtotime($p['end_date']), strtotime($p['visit_date'] . ' +92 days'));
            for (; $cur <= $end; $cur = strtotime('+1 day', $cur)) {
                if (in_array((int) date('w', $cur), $days, true)) {
                    $dates[] = date('Y-m-d', $cur);
                }
            }
        }
        if (! $dates) {
            return redirect()->back()->withInput()->with('error', 'No dates matched the selected repeat days.');
        }
        if (count($dates) * count($valid) > 500) {
            return redirect()->back()->withInput()->with('error', 'That would create more than 500 visits at once. Shorten the date range or pick fewer ' . $type . 's.');
        }

        $col  = $type === 'doctor' ? 'doctor_id' : 'chemist_id';
        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($valid as $partyId) {
            foreach ($dates as $d) {
                $rows[] = [
                    'assigned_to' => $assignee, 'created_by' => $me['id'], 'is_self_plan' => $selfPlan ? 1 : 0,
                    'target_type' => $type, 'doctor_id' => $type === 'doctor' ? $partyId : null, 'chemist_id' => $type === 'chemist' ? $partyId : null,
                    'visit_date' => $d, 'window_start' => ($p['window_start'] ?? '') ?: null, 'window_end' => ($p['window_end'] ?? '') ?: null,
                    'status' => $status, 'exception_status' => 'none', 'created_at' => $now, 'updated_at' => $now,
                ];
            }
        }
        [$rows, $onLeave] = $this->withoutLeave($rows);
        if (! $rows) {
            return redirect()->back()->withInput()->with('error', 'That person is on approved leave on the chosen date(s).');
        }
        [$rows, $skipped] = $this->withoutDuplicates($rows, $col);
        if (! $rows) {
            return redirect()->back()->withInput()->with('error', 'Nothing new to plan: all of those visits already exist.');
        }
        $db->table('visits')->insertBatch($rows);

        $msg = count($rows) . ' visit(s) planned' . ($selfPlan ? '. You can call them on the visit date.' : '.') ;
        if ($skipped) {
            $msg .= ' ' . $skipped . ' skipped because they were already planned.';
        }
        if ($onLeave) {
            $msg .= ' ' . $onLeave . ' skipped because of approved leave.';
        }

        return redirect()->to($this->afterPlan())->with('success', $msg);
    }

    /** The field app (manager) plans through the same code and returns to its own screen. */
    private function afterPlan(): string
    {
        $b = (string) $this->request->getPost('_back');

        if (preg_match('#^/field(/[A-Za-z0-9/_-]*)?$#', $b)) {
            return $b;
        }

        return current_user()['role'] === 'field_user' ? '/field/visits' : '/admin/visits';
    }

    /** Drop rows on days the assignee has approved leave. Returns [rows, skippedCount]. */
    private function withoutLeave(array $rows): array
    {
        if (! $rows) {
            return [[], 0];
        }
        $dates = array_column($rows, 'visit_date');
        $leave = \App\Libraries\Leaves::days(array_values(array_unique(array_column($rows, 'assigned_to'))), min($dates), max($dates));
        $keep  = array_values(array_filter($rows, static fn ($r) => ! isset($leave[$r['assigned_to']][$r['visit_date']])));

        return [$keep, count($rows) - count($keep)];
    }

    /** Drop rows that already exist for the same user + party + date. Returns [rows, skippedCount]. */
    private function withoutDuplicates(array $rows, string $col): array
    {
        if (! $rows) {
            return [[], 0];
        }
        $seen     = [];
        $keep     = [];
        $existing = db_connect()->table('visits')->select("assigned_to, visit_date, $col AS pid")
            ->whereIn('assigned_to', array_unique(array_column($rows, 'assigned_to')))
            ->whereIn('visit_date', array_unique(array_column($rows, 'visit_date')))
            ->whereIn('status', self::LIVE)->where("$col IS NOT NULL", null, false)
            ->get()->getResultArray();
        foreach ($existing as $e) {
            $seen[$e['assigned_to'] . '|' . $e['visit_date'] . '|' . $e['pid']] = true;
        }
        foreach ($rows as $r) {
            $k = $r['assigned_to'] . '|' . $r['visit_date'] . '|' . $r[$col];
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $keep[]   = $r;
        }

        return [$keep, count($rows) - count($keep)];
    }

    /** Visits of $userId between two dates that can be copied (not cancelled / rejected). */
    private function copySource(int $userId, string $from, string $to): array
    {
        return db_connect()->table('visits v')
            ->select('v.*, d.name AS doctor_name, c.shop_name AS chemist_name')
            ->join('doctors d', 'd.id = v.doctor_id', 'left')->join('chemists c', 'c.id = v.chemist_id', 'left')
            ->where('v.assigned_to', $userId)->where('v.visit_date >=', $from)->where('v.visit_date <=', $to)
            ->whereNotIn('v.status', ['cancelled', 'rejected'])
            ->orderBy('v.visit_date')->orderBy('v.window_start')->get()->getResultArray();
    }

    private function visibleUserIds(): array
    {
        return array_map('intval', array_column($this->assignees(), 'id'));
    }

    public function copyForm()
    {
        return view('admin/visits/copy', ['title' => 'Copy visit plan', 'users' => $this->assignees(), 'me' => current_user()]);
    }

    /** Live preview for the copy screen. */
    public function copyPreview()
    {
        $g    = $this->request->getGet();
        $from = (int) ($g['from_user'] ?? 0);
        $a    = (string) ($g['from'] ?? '');
        $b    = (string) ($g['to'] ?? '');
        $ok   = static fn ($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
        if (! in_array($from, $this->visibleUserIds(), true) || ! $ok($a) || ! $ok($b) || $b < $a) {
            return $this->response->setJSON(['count' => 0, 'items' => [], 'first' => null]);
        }
        $rows = $this->copySource($from, $a, $b);

        return $this->response->setJSON([
            'count' => count($rows),
            'first' => $rows[0]['visit_date'] ?? null,
            'items' => array_map(static fn ($r) => [
                'date' => date('D d M', strtotime($r['visit_date'])),
                'name' => $r['doctor_name'] ?? $r['chemist_name'] ?? '-',
                'type' => $r['target_type'],
            ], array_slice($rows, 0, 40)),
        ]);
    }

    public function copySave()
    {
        $me      = current_user();
        $db      = db_connect();
        $p       = $this->request->getPost();
        $visible = $this->visibleUserIds();

        $from    = (int) ($p['from_user'] ?? 0);
        $a       = (string) ($p['from'] ?? '');
        $b       = (string) ($p['to'] ?? '');
        $targets = array_values(array_unique(array_filter(array_map('intval', (array) ($p['to_users'] ?? [])))));
        $targets = array_values(array_diff($targets, [$from]));
        $isDate  = static fn ($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        if (! in_array($from, $visible, true)) {
            return redirect()->back()->withInput()->with('error', 'Choose the user whose plan you want to copy.');
        }
        if (! $isDate($a) || ! $isDate($b) || $b < $a) {
            return redirect()->back()->withInput()->with('error', 'Choose a valid date range to copy.');
        }
        if (! $targets || array_diff($targets, $visible)) {
            return redirect()->back()->withInput()->with('error', 'Select at least one user to copy the plan to.');
        }
        $src = $this->copySource($from, $a, $b);
        if (! $src) {
            return redirect()->back()->withInput()->with('error', 'That user has no visits in the chosen dates.');
        }

        // Optional shift: move the whole plan so that its first day lands on a new start date.
        $shift = 0;
        if (($p['mode'] ?? 'same') === 'shift' && $isDate((string) ($p['new_start'] ?? ''))) {
            $shift = (int) round((strtotime($p['new_start']) - strtotime($src[0]['visit_date'])) / 86400);
        }

        $today = date('Y-m-d');
        $now   = date('Y-m-d H:i:s');
        $made  = 0;
        $skip  = 0;
        $past  = 0;
        $leaveSkip = 0;
        foreach ($targets as $uid) {
            $selfPlan = in_array($me['role'], ['field_user', 'manager'], true) && $uid === (int) $me['id'];
            foreach (['doctor_id', 'chemist_id'] as $col) {
                $rows = [];
                foreach ($src as $v) {
                    if ($v[$col] === null) {
                        continue;
                    }
                    $d = $shift ? date('Y-m-d', strtotime($v['visit_date'] . ' ' . ($shift >= 0 ? '+' : '-') . abs($shift) . ' days')) : $v['visit_date'];
                    if ($d < $today) {
                        $past++;
                        continue;
                    }
                    $rows[] = [
                        'assigned_to' => $uid, 'created_by' => $me['id'], 'is_self_plan' => $selfPlan ? 1 : 0,
                        'target_type' => $v['target_type'], 'doctor_id' => $v['doctor_id'], 'chemist_id' => $v['chemist_id'],
                        'visit_date' => $d, 'window_start' => $v['window_start'], 'window_end' => $v['window_end'],
                        'status' => 'planned', 'exception_status' => 'none', 'created_at' => $now, 'updated_at' => $now,
                    ];
                }
                [$rows, $away] = $this->withoutLeave($rows);
                $leaveSkip += $away;
                [$rows, $dup] = $this->withoutDuplicates($rows, $col);
                $skip += $dup;
                if ($rows) {
                    $db->table('visits')->insertBatch($rows);
                    $made += count($rows);
                }
            }
        }
        audit('visit', $from, 'plan_copied', count($targets) . ' user(s), ' . $made . ' visit(s)');

        if (! $made) {
            return redirect()->back()->withInput()->with('error', 'Nothing was copied.' . ($past ? " $past visit(s) fall on past dates." : '') . ($skip ? " $skip already exist for those users." : ''));
        }
        $msg = $made . ' visit(s) copied to ' . count($targets) . ' user(s).';
        if ($skip) {
            $msg .= " $skip skipped (already planned).";
        }
        if ($past) {
            $msg .= " $past skipped (past dates).";
        }
        if ($leaveSkip) {
            $msg .= " $leaveSkip skipped (approved leave).";
        }

        return redirect()->to('/admin/visits')->with('success', $msg);
    }

    public function decide(int $id, string $action)
    {
        $me = current_user();
        $db = db_connect();
        $v  = $db->table('visits')->where('id', $id)->get()->getRowArray();
        if (! $v) {
            return redirect()->back()->with('error', 'Visit not found.');
        }
        $ids = Hb::scopeUserIds($me);
        if ($ids !== null && ! in_array((int) $v['assigned_to'], $ids, true)) {
            return redirect()->back()->with('error', 'Not allowed.');
        }
        $reason = trim((string) $this->request->getPost('reason'));
        $now    = date('Y-m-d H:i:s');
        $isManagerOwn = (int) $v['assigned_to'] === $me['id'] && $me['role'] === 'manager';

        switch ($action) {
            case 'approve':
            case 'reject':
                if ($me['role'] !== 'super_admin' || $v['status'] !== 'pending_approval') {
                    return redirect()->back()->with('error', 'Only Super Admin can decide pending self plans.');
                }
                if ($action === 'reject' && $reason === '') {
                    return redirect()->back()->with('error', 'Reason is required to reject.');
                }
                $db->table('visits')->where('id', $id)->update([
                    'status' => $action === 'approve' ? 'planned' : 'rejected', 'approved_by' => $me['id'],
                    'reject_reason' => $action === 'reject' ? $reason : null, 'updated_at' => $now,
                ]);
                break;

            case 'cancel':
                if (! in_array($v['status'], ['planned', 'pending_approval'], true) || $reason === '') {
                    return redirect()->back()->with('error', 'Only open visits can be cancelled, with a reason.');
                }
                $db->table('visits')->where('id', $id)->update(['status' => 'cancelled', 'reject_reason' => $reason, 'updated_at' => $now]);
                break;

            case 'exc-approve':
            case 'exc-reject':
                if ($v['exception_status'] !== 'pending') {
                    return redirect()->back()->with('error', 'No pending exception.');
                }
                // Field User exceptions -> Manager; Manager's own -> Super Admin
                $allowed = $me['role'] === 'super_admin' || ($me['role'] === 'manager' && ! $isManagerOwn);
                if (! $allowed) {
                    return redirect()->back()->with('error', 'Your own exception must be reviewed by Super Admin.');
                }
                if ($action === 'exc-approve') {
                    $db->table('visits')->where('id', $id)->update(['exception_status' => 'approved', 'status' => 'checked_in', 'updated_at' => $now]);
                    \App\Libraries\DayAttendance::refresh((int) $v['assigned_to'], $v['visit_date']);
                } else {
                    $db->table('visits')->where('id', $id)->update(['exception_status' => 'rejected', 'updated_at' => $now]);
                }
                break;
        }
        audit('visit', $id, $action, $reason ?: null);
        $nice = ['approve' => 'approved', 'reject' => 'rejected', 'cancel' => 'cancelled', 'exc-approve' => 'punch exception accepted', 'exc-reject' => 'punch exception rejected'][$action] ?? $action;
        \App\Libraries\Notify::to((int) $v['assigned_to'], 'Visit ' . $nice, date('d M', strtotime($v['visit_date'])) . ($reason !== '' ? ' - ' . $reason : ''), 'admin/visits', 'field/visits/' . $id);
        return redirect()->back()->with('success', 'Visit updated.');
    }
}
