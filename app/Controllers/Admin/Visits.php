<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\Notify;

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
        if ($me['role'] === 'manager') {
            $q->groupStart()->where('manager_id', $me['id'])->orWhere('id', $me['id'])->groupEnd();
        } else {
            $q->whereIn('role', ['field_user', 'manager']);
        }
        return $q->orderBy('name')->get()->getResultArray();
    }

    public function index()
    {
        self::markMissed();
        $me  = current_user();
        $db  = db_connect();
        $ids = Hb::scopeUserIds($me);

        $q = $db->table('visits v')
            ->select('v.*, u.name AS user_name, d.name AS doctor_name, c.shop_name AS chemist_name')
            ->join('users u', 'u.id = v.assigned_to', 'left')
            ->join('doctors d', 'd.id = v.doctor_id', 'left')
            ->join('chemists c', 'c.id = v.chemist_id', 'left');
        if ($ids !== null) {
            $q->whereIn('v.assigned_to', $ids);
        }
        $g = $this->request->getGet();
        if (! empty($g['status']))   $q->where('v.status', $g['status']);
        if (! empty($g['user']))     $q->where('v.assigned_to', (int) $g['user']);
        if (! empty($g['from']))     $q->where('v.visit_date >=', $g['from']);
        if (! empty($g['to']))       $q->where('v.visit_date <=', $g['to']);
        if (! empty($g['exception'])) $q->where('v.exception_status', 'pending');
        if (empty($g['from']) && empty($g['to']) && empty($g['status']) && empty($g['exception'])) {
            $q->where('v.visit_date >=', date('Y-m-d', strtotime('-7 days')));
        }

        return view('admin/visits/index', [
            'title' => 'Visits', 'rows' => $q->orderBy('v.visit_date', 'DESC')->orderBy('v.window_start')->limit(300)->get()->getResultArray(),
            'users' => $this->assignees(), 'g' => $g, 'me' => $me,
        ]);
    }

    public function form()
    {
        $db = db_connect();
        return view('admin/visits/form', [
            'title'    => 'Plan visits',
            'users'    => $this->assignees(),
            'doctors'  => $db->table('doctors')->where('status', 'active')->orderBy('name')->get()->getResultArray(),
            'chemists' => $db->table('chemists')->where('status', 'active')->orderBy('shop_name')->get()->getResultArray(),
            'me'       => current_user(),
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
        $table    = $type === 'doctor' ? 'doctors' : 'chemists';
        $partyIds = array_values(array_unique(array_filter(array_map('intval', (array) ($p[$type === 'doctor' ? 'doctor_ids' : 'chemist_ids'] ?? [])))));
        if (! $partyIds) {
            return redirect()->back()->withInput()->with('error', 'Select at least one ' . $type . ' to visit.');
        }
        $valid = array_map('intval', array_column($db->table($table)->select('id')->whereIn('id', $partyIds)->where('status', 'active')->get()->getResultArray(), 'id'));
        if (count($valid) !== count($partyIds)) {
            return redirect()->back()->withInput()->with('error', 'Only active ' . $type . 's can be planned. Pending or rejected records were selected.');
        }

        // Manager self plans need Super Admin approval before they become active.
        $selfPlan = $me['role'] === 'manager' && $assignee === (int) $me['id'];
        $status   = $selfPlan ? 'pending_approval' : 'planned';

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
        [$rows, $skipped] = $this->withoutDuplicates($rows, $col);
        if (! $rows) {
            return redirect()->back()->withInput()->with('error', 'Nothing new to plan: all of those visits already exist.');
        }
        $db->table('visits')->insertBatch($rows);
        if ($selfPlan) {
            $this->notifyPendingVisits($me, count($rows), $rows);
        }

        $msg = count($rows) . ' visit(s) planned' . ($selfPlan ? ' and sent to Super Admin. They were notified and the visits stay inactive until approved' : '') . '.';
        if ($skipped) {
            $msg .= ' ' . $skipped . ' skipped because they were already planned.';
        }

        return redirect()->to($this->afterPlan())->with('success', $msg);
    }

    /** The field app (manager) plans through the same code and returns to its own screen. */
    private function afterPlan(): string
    {
        $b = (string) $this->request->getPost('_back');

        return preg_match('#^/field(/[A-Za-z0-9/_-]*)?$#', $b) ? $b : '/admin/visits';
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
        $pendingMade = 0;
        $pendingRows = [];
        foreach ($targets as $uid) {
            $selfPlan = $me['role'] === 'manager' && $uid === (int) $me['id'];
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
                        'status' => $selfPlan ? 'pending_approval' : 'planned', 'exception_status' => 'none', 'created_at' => $now, 'updated_at' => $now,
                    ];
                }
                [$rows, $dup] = $this->withoutDuplicates($rows, $col);
                $skip += $dup;
                if ($rows) {
                    $db->table('visits')->insertBatch($rows);
                    $made += count($rows);
                    foreach ($rows as $r) {
                        if ($r['status'] === 'pending_approval') {
                            $pendingMade++;
                            $pendingRows[] = $r;
                        }
                    }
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
        if ($pendingMade) {
            $this->notifyPendingVisits($me, $pendingMade, $pendingRows);
            $msg .= ' Self plans were sent to Super Admin for approval.';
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
                Notify::send(
                    (int) $v['created_by'],
                    'visit_decision',
                    $action === 'approve' ? 'Visit approved' : 'Visit rejected',
                    $action === 'approve'
                        ? 'Your visit on ' . date('d M Y', strtotime($v['visit_date'])) . ' is now planned.'
                        : 'Your visit on ' . date('d M Y', strtotime($v['visit_date'])) . ' was rejected.' . ($reason ? ' Reason: ' . $reason : ''),
                    '/admin/visits?status=' . ($action === 'approve' ? 'planned' : 'rejected'),
                    $me['id'],
                    'visit',
                    $id
                );
                $still = $db->table('visits')->where('created_by', (int) $v['created_by'])->where('status', 'pending_approval')->countAllResults();
                if ($still === 0) {
                    $db->table('notifications')->where('type', 'visit_request')->where('actor_id', (int) $v['created_by'])->where('is_read', 0)
                        ->update(['is_read' => 1, 'read_at' => $now]);
                }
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
                } else {
                    $db->table('visits')->where('id', $id)->update(['exception_status' => 'rejected', 'updated_at' => $now]);
                }
                Notify::clear('visit', $id);
                Notify::send(
                    (int) $v['assigned_to'],
                    'visit_exception',
                    $action === 'exc-approve' ? 'Punch exception accepted' : 'Punch exception rejected',
                    $action === 'exc-approve' ? 'Your punch is now active.' : 'Your punch was not accepted.',
                    '/field/visits/' . $id,
                    $me['id'],
                    'visit',
                    $id
                );
                break;
        }
        audit('visit', $id, $action, $reason ?: null);
        return redirect()->back()->with('success', 'Visit updated.');
    }

    /** Tell every Super Admin that a manager's own visits are waiting. */
    private function notifyPendingVisits(array $me, int $count, array $rows): void
    {
        if ($me['role'] !== 'manager' || $count < 1) {
            return;
        }
        $dates = array_values(array_unique(array_column($rows, 'visit_date')));
        sort($dates);
        $when = count($dates) === 1 ? date('d M Y', strtotime($dates[0])) : count($dates) . ' dates';
        Notify::admins(
            'visit_request',
            'Visit request needs approval',
            $me['name'] . ' submitted ' . $count . ' visit(s) for ' . $when . '. They stay inactive until you approve.',
            '/admin/visits?status=pending_approval',
            (int) $me['id'],
            'visit',
            null
        );
    }
}
