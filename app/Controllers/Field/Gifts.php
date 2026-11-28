<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;
use App\Libraries\GiftStock;

class Gifts extends BaseController
{
    public function index()
    {
        $rows = db_connect()->table('gift_requests g')
            ->select('g.*, d.name AS doctor_name, i.name AS gift_name')
            ->join('doctors d', 'd.id = g.doctor_id', 'left')->join('gift_items i', 'i.id = g.gift_item_id', 'left')
            ->where('g.field_user_id', current_user()['id'])
            ->orderBy("FIELD(g.status,'assigned','requested','given','not_given','rejected','cancelled')", '', false)->orderBy('g.id', 'DESC')->limit(100)->get()->getResultArray();

        return view('field/gifts', ['title' => 'My gifts', 'back' => 'field/more', 'rows' => $rows]);
    }

    public function form()
    {
        $db = db_connect();

        return view('field/gift_form', [
            'title'   => 'Request a gift', 'back' => 'field/gifts',
            'doctors' => $db->table('doctors')->select('id, name, area')->where('status', 'active')->orderBy('name')->get()->getResultArray(),
            'items'   => $db->table('gift_items')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'stock'   => GiftStock::availableMap(),
        ]);
    }

    /** Field user asks for a gift for one of their doctors; an admin approves it. */
    public function request()
    {
        $db = db_connect();
        $me = current_user();
        $p  = $this->request->getPost();

        $doctor = (int) ($p['doctor_id'] ?? 0);
        $item   = (int) ($p['gift_item_id'] ?? 0);
        $qty    = (int) ($p['qty'] ?? 0);
        if (! $doctor || ! $item || $qty < 1) {
            return redirect()->back()->withInput()->with('error', 'Choose a doctor, a gift and a quantity.');
        }
        if ($qty > 1000) {
            return redirect()->back()->withInput()->with('error', 'That quantity is too large.');
        }
        if (! $db->table('doctors')->where('id', $doctor)->where('status', 'active')->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Choose an active doctor.');
        }
        if (! $db->table('gift_items')->where('id', $item)->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'That gift is not available.');
        }
        $date = trim((string) ($p['expected_date'] ?? ''));
        if ($date !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return redirect()->back()->withInput()->with('error', 'Enter a valid date.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('gift_requests')->insert([
            'doctor_id' => $doctor, 'field_user_id' => $me['id'], 'gift_item_id' => $item, 'qty' => $qty,
            'expected_date' => $date ?: null, 'request_note' => trim((string) ($p['note'] ?? '')) ?: null,
            'status' => 'requested', 'requested_by' => $me['id'], 'created_at' => $now, 'updated_at' => $now,
        ]);
        audit('gift', (int) $db->insertID(), 'requested');

        return redirect()->to('/field/gifts')->with('success', 'Request sent. You can give the gift once it is approved.');
    }

    public function cancel(int $id)
    {
        $db = db_connect();
        $g  = $db->table('gift_requests')->where('id', $id)->where('field_user_id', current_user()['id'])->get()->getRowArray();
        if (! $g || $g['status'] !== 'requested') {
            return redirect()->back()->with('error', 'Only requests that are still waiting for approval can be cancelled.');
        }
        $db->table('gift_requests')->where('id', $id)->update(['status' => 'cancelled', 'reason' => 'Cancelled by field user', 'updated_at' => date('Y-m-d H:i:s')]);
        audit('gift', $id, 'cancelled', 'by field user');

        return redirect()->back()->with('success', 'Request cancelled.');
    }

    /** Only approved ('assigned') gifts can be handed over. Updates the stock ledger. */
    public function handover(int $id)
    {
        $db = db_connect();
        $me = current_user();
        $g  = $db->table('gift_requests')->where('id', $id)->where('field_user_id', $me['id'])->get()->getRowArray();
        if (! $g) {
            return redirect()->back()->with('error', 'Gift request not found.');
        }
        if ($g['status'] === 'requested') {
            return redirect()->back()->with('error', 'This request is still waiting for approval.');
        }
        if ($g['status'] !== 'assigned') {
            return redirect()->back()->with('error', 'This gift request is not open.');
        }
        $p   = $this->request->getPost();
        $now = date('Y-m-d H:i:s');
        $ctx = ['user' => $me['id'], 'doctor' => (int) $g['doctor_id'], 'request' => $id];

        if (($p['do'] ?? '') === 'not_given') {
            $reason = trim((string) ($p['reason'] ?? ''));
            if ($reason === '') {
                return redirect()->back()->with('error', 'Please give a reason.');
            }
            $db->table('gift_requests')->where('id', $id)->update(['status' => 'not_given', 'reason' => $reason, 'updated_at' => $now]);
            GiftStock::move((int) $g['gift_item_id'], 'returned', (int) $g['qty'], $ctx + ['note' => 'Not given: ' . $reason]);
            audit('gift', $id, 'not_given', $reason);

            return redirect()->back()->with('success', 'Marked as not given. The gifts went back to stock.');
        }

        $qty = (int) ($p['given_qty'] ?? 0);
        if ($qty < 1) {
            return redirect()->back()->with('error', 'Enter the quantity handed over.');
        }
        if ($qty > (int) $g['qty']) {
            return redirect()->back()->with('error', 'You were approved for only ' . $g['qty'] . ' unit(s).');
        }
        // Link the gift entry to the doctor's visit (latest valid call)
        $visit = $db->table('visits')->where('assigned_to', $me['id'])->where('doctor_id', $g['doctor_id'])->whereIn('status', ['checked_in', 'completed'])->orderBy('visit_date', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray();
        $note  = trim((string) ($p['note'] ?? ''));
        $db->table('gift_requests')->where('id', $id)->update([
            'status' => 'given', 'given_at' => $now, 'given_qty' => $qty, 'handover_note' => $note,
            'visit_id' => $visit['id'] ?? null, 'updated_at' => $now,
        ]);
        GiftStock::move((int) $g['gift_item_id'], 'given', $qty, $ctx + ['note' => $note]);
        if ($qty < (int) $g['qty']) {
            GiftStock::move((int) $g['gift_item_id'], 'returned', (int) $g['qty'] - $qty, $ctx + ['note' => 'Unused part of the approved quantity']);
        }
        audit('gift', $id, 'given');

        return redirect()->back()->with('success', 'Gift handover recorded.');
    }
}
