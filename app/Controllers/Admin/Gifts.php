<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;

class Gifts extends BaseController
{
    public function index()
    {
        $me  = current_user();
        $db  = db_connect();
        $ids = Hb::scopeUserIds($me);

        $q = $db->table('gift_requests g')
            ->select('g.*, d.name AS doctor_name, u.name AS field_name, i.name AS gift_name')
            ->join('doctors d', 'd.id = g.doctor_id', 'left')->join('users u', 'u.id = g.field_user_id', 'left')->join('gift_items i', 'i.id = g.gift_item_id', 'left');
        if ($ids !== null) {
            $q->whereIn('g.field_user_id', $ids);
        }
        if ($s = $this->request->getGet('status')) {
            $q->where('g.status', $s);
        }

        $fq = $db->table('users')->select('id, name')->where('role', 'field_user')->where('is_active', 1);
        if ($me['role'] === 'manager') {
            $fq->where('manager_id', $me['id']);
        }
        return view('admin/gifts', [
            'title' => 'Gifts', 'rows' => $q->orderBy('g.id', 'DESC')->limit(300)->get()->getResultArray(),
            'doctors' => $db->table('doctors')->where('status', 'active')->orderBy('name')->get()->getResultArray(),
            'fieldUsers' => $fq->orderBy('name')->get()->getResultArray(),
            'items' => $db->table('gift_items')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'status' => $this->request->getGet('status'),
        ]);
    }

    public function save()
    {
        $db = db_connect();
        $p  = $this->request->getPost();
        $me = current_user();

        $itemId = (int) ($p['gift_item_id'] ?? 0);
        if (! empty($p['new_item']) && $me['role'] === 'super_admin') {
            $db->table('gift_items')->insert(['name' => trim($p['new_item']), 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
            $itemId = (int) $db->insertID();
        }
        $req = ['doctor_id' => $p['doctor_id'] ?? '', 'field_user_id' => $p['field_user_id'] ?? '', 'qty' => $p['qty'] ?? ''];
        if (! $this->validateData($req, ['doctor_id' => 'required|is_natural_no_zero', 'field_user_id' => 'required|is_natural_no_zero', 'qty' => 'required|is_natural_no_zero']) || ! $itemId) {
            return redirect()->back()->withInput()->with('error', 'Doctor, field user, gift item and quantity are required.');
        }
        $ids = Hb::scopeUserIds($me);
        if ($ids !== null && ! in_array((int) $p['field_user_id'], $ids, true)) {
            return redirect()->back()->with('error', 'You can only assign gifts to your team.');
        }
        $now = date('Y-m-d H:i:s');
        $db->table('gift_requests')->insert([
            'doctor_id' => (int) $p['doctor_id'], 'field_user_id' => (int) $p['field_user_id'], 'gift_item_id' => $itemId,
            'qty' => (int) $p['qty'], 'expected_date' => ($p['expected_date'] ?? '') ?: null,
            'status' => 'assigned', 'requested_by' => $me['id'], 'created_at' => $now, 'updated_at' => $now,
        ]);
        audit('gift', (int) $db->insertID(), 'requested');
        return redirect()->to('/admin/gifts')->with('success', 'Gift request created and assigned to the field user.');
    }

    public function cancel(int $id)
    {
        $db = db_connect();
        $g  = $db->table('gift_requests')->where('id', $id)->get()->getRowArray();
        $reason = trim((string) $this->request->getPost('reason'));
        $ids = Hb::scopeUserIds(current_user());
        if (! $g || ($ids !== null && ! in_array((int) $g['field_user_id'], $ids, true)) || ! in_array($g['status'], ['requested', 'assigned'], true) || $reason === '') {
            return redirect()->back()->with('error', 'Only open requests can be cancelled, with a reason.');
        }
        $db->table('gift_requests')->where('id', $id)->update(['status' => 'cancelled', 'reason' => $reason, 'updated_at' => date('Y-m-d H:i:s')]);
        audit('gift', $id, 'cancelled', $reason);
        return redirect()->back()->with('success', 'Gift request cancelled.');
    }
}
