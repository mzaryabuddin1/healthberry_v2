<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;

class Gifts extends BaseController
{
    public function index()
    {
        $rows = db_connect()->table('gift_requests g')
            ->select('g.*, d.name AS doctor_name, i.name AS gift_name')
            ->join('doctors d', 'd.id = g.doctor_id', 'left')->join('gift_items i', 'i.id = g.gift_item_id', 'left')
            ->where('g.field_user_id', current_user()['id'])->orderBy("FIELD(g.status,'assigned','requested','given','not_given','cancelled')", '', false)->orderBy('g.id', 'DESC')->get()->getResultArray();
        return view('field/gifts', ['title' => 'My gifts', 'back' => 'field/more', 'rows' => $rows]);
    }

    public function handover(int $id)
    {
        $db = db_connect();
        $me = current_user();
        $g  = $db->table('gift_requests')->where('id', $id)->where('field_user_id', $me['id'])->get()->getRowArray();
        if (! $g || ! in_array($g['status'], ['assigned', 'requested'], true)) {
            return redirect()->back()->with('error', 'This gift request is not open.');
        }
        $p = $this->request->getPost();
        $now = date('Y-m-d H:i:s');

        if (($p['do'] ?? '') === 'not_given') {
            $reason = trim((string) ($p['reason'] ?? ''));
            if ($reason === '') {
                return redirect()->back()->with('error', 'Please give a reason.');
            }
            $db->table('gift_requests')->where('id', $id)->update(['status' => 'not_given', 'reason' => $reason, 'updated_at' => $now]);
            audit('gift', $id, 'not_given', $reason);
            return redirect()->back()->with('success', 'Marked as not given.');
        }

        $qty = (int) ($p['given_qty'] ?? 0);
        if ($qty < 1) {
            return redirect()->back()->with('error', 'Enter the quantity handed over.');
        }
        // Link the gift entry to the doctor's visit (today's valid call, else latest)
        $visit = $db->table('visits')->where('assigned_to', $me['id'])->where('doctor_id', $g['doctor_id'])->whereIn('status', ['checked_in', 'completed'])->orderBy('visit_date', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray();
        $db->table('gift_requests')->where('id', $id)->update([
            'status' => 'given', 'given_at' => $now, 'given_qty' => $qty, 'handover_note' => trim((string) ($p['note'] ?? '')),
            'visit_id' => $visit['id'] ?? null, 'updated_at' => $now,
        ]);
        audit('gift', $id, 'given');
        return redirect()->back()->with('success', 'Gift handover recorded.');
    }
}
