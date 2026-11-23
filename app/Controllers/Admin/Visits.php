<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;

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
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $assignee = (int) $p['assigned_to'];
        if (! in_array($assignee, array_map('intval', array_column($this->assignees(), 'id')), true)) {
            return redirect()->back()->withInput()->with('error', 'You cannot plan visits for that user.');
        }
        $type    = $p['target_type'];
        $partyId = (int) ($p[$type === 'doctor' ? 'doctor_id' : 'chemist_id'] ?? 0);
        $table   = $type === 'doctor' ? 'doctors' : 'chemists';
        if (! $db->table($table)->where('id', $partyId)->where('status', 'active')->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Select an active ' . $type . '. Pending or rejected records cannot be planned.');
        }

        // Manager self plans need Super Admin approval before they become active.
        $selfPlan = $me['role'] === 'manager' && $assignee === $me['id'];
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

        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($dates as $d) {
            $rows[] = [
                'assigned_to' => $assignee, 'created_by' => $me['id'], 'is_self_plan' => $selfPlan ? 1 : 0,
                'target_type' => $type, 'doctor_id' => $type === 'doctor' ? $partyId : null, 'chemist_id' => $type === 'chemist' ? $partyId : null,
                'visit_date' => $d, 'window_start' => ($p['window_start'] ?? '') ?: null, 'window_end' => ($p['window_end'] ?? '') ?: null,
                'status' => $status, 'exception_status' => 'none', 'created_at' => $now, 'updated_at' => $now,
            ];
        }
        if (! $rows) {
            return redirect()->back()->withInput()->with('error', 'No dates matched the selected repeat days.');
        }
        $db->table('visits')->insertBatch($rows);

        return redirect()->to('/admin/visits')->with('success', count($rows) . ' visit(s) created' . ($selfPlan ? ' and sent to Super Admin for approval.' : '.'));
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
                } else {
                    $db->table('visits')->where('id', $id)->update(['exception_status' => 'rejected', 'updated_at' => $now]);
                }
                break;
        }
        audit('visit', $id, $action, $reason ?: null);
        return redirect()->back()->with('success', 'Visit updated.');
    }
}
