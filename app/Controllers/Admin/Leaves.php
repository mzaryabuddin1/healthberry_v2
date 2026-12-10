<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\Leaves as LeaveRules;
use App\Libraries\Notify;

/** Leave requests: Super Admin sees everyone, a manager sees their team and their own. */
class Leaves extends BaseController
{
    public function index()
    {
        $me     = current_user();
        $status = (string) $this->request->getGet('status');
        $status = in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true) ? $status : '';
        $rows   = LeaveRules::listing(Hb::scopeUserIds($me), $status ?: null);
        foreach ($rows as &$r) {
            $r['can_decide'] = LeaveRules::canDecide($me, $r);
        }

        return view('admin/leaves', ['title' => 'Leave', 'rows' => $rows, 'status' => $status]);
    }

    public function decide(int $id, string $action)
    {
        $me = current_user();
        $db = db_connect();
        $l  = $db->table('leaves')->where('id', $id)->get()->getRowArray();
        if (! $l || ! LeaveRules::canDecide($me, $l)) {
            return redirect()->back()->with('error', 'You cannot decide this leave request.');
        }
        $from = ['approve' => 'pending', 'reject' => 'pending', 'cancel' => 'approved'][$action];
        if ($l['status'] !== $from) {
            return redirect()->back()->with('error', 'This request has already been ' . $l['status'] . '.');
        }
        $note   = mb_substr(trim((string) $this->request->getPost('note')), 0, 500);
        if ($action !== 'approve' && $note === '') {
            return redirect()->back()->with('error', 'Write the reason first.');
        }
        $status = ['approve' => 'approved', 'reject' => 'rejected', 'cancel' => 'cancelled'][$action];
        $now    = date('Y-m-d H:i:s');

        $db->transStart();
        $db->table('leaves')->where('id', $id)->update(['status' => $status, 'decided_by' => $me['id'], 'decided_at' => $now, 'decision_note' => $note ?: null, 'updated_at' => $now]);
        $visits = 0;
        if ($action === 'approve') {
            $visits = LeaveRules::cancelVisits($l);
        } elseif ($action === 'cancel') {
            LeaveRules::restoreVisits($l);
        }
        $db->transComplete();
        audit('leave', $id, $status, $note ?: null);

        Notify::to((int) $l['user_id'], 'Leave ' . $status,
            LeaveRules::label($l['type']) . ' leave, ' . LeaveRules::range($l['from_date'], $l['to_date']) . ($note !== '' ? ' - ' . $note : ''),
            'admin/leaves', 'field/leaves');

        return redirect()->back()->with('success', 'Leave ' . $status . '.' . ($visits ? ' ' . $visits . ' visit(s) on those days were cancelled.' : ''));
    }
}
