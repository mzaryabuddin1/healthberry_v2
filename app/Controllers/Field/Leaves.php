<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;
use App\Libraries\Leaves as LeaveRules;
use App\Libraries\Notify;

/** A field user or manager applies for leave and follows their own requests. */
class Leaves extends BaseController
{
    public function index()
    {
        $me   = current_user();
        $rows = LeaveRules::listing([$me['id']]);
        $year = date('Y');
        $used = 0;
        foreach ($rows as $r) {
            if ($r['status'] === 'approved') {
                $used += LeaveRules::workingDays($r['from_date'], $r['to_date'], $year . '-01-01', $year . '-12-31');
            }
        }

        return view('field/leaves', ['title' => 'Leave', 'back' => 'field/more', 'rows' => $rows, 'used' => $used]);
    }

    public function save()
    {
        [, $error] = LeaveRules::apply(current_user(), $this->request->getPost());
        if ($error) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        return redirect()->to('/field/leaves')->with('success', 'Leave request sent for approval.');
    }

    /** Withdraw a pending request, or an approved one that has not started yet. */
    public function cancel(int $id)
    {
        $me = current_user();
        $db = db_connect();
        $l  = $db->table('leaves')->where('id', $id)->where('user_id', $me['id'])->get()->getRowArray();
        if (! $l || ! ($l['status'] === 'pending' || ($l['status'] === 'approved' && $l['from_date'] > date('Y-m-d')))) {
            return redirect()->back()->with('error', 'This request can no longer be cancelled.');
        }
        $db->table('leaves')->where('id', $id)->update(['status' => 'cancelled', 'decided_by' => $me['id'], 'decided_at' => date('Y-m-d H:i:s'), 'decision_note' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        if ($l['status'] === 'approved') {
            LeaveRules::restoreVisits($l);
        }
        audit('leave', $id, 'cancelled', 'By the applicant');
        Notify::approversOf((int) $me['id'], 'Leave withdrawn', $me['name'] . ' cancelled the ' . LeaveRules::label($l['type']) . ' leave for ' . LeaveRules::range($l['from_date'], $l['to_date']) . '.', 'admin/leaves');

        return redirect()->to('/field/leaves')->with('success', 'Leave request cancelled.');
    }
}
