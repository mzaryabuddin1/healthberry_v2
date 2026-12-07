<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\GiftStock;
use App\Libraries\Hb;

class Gifts extends BaseController
{
    /** Gift requests: approvals queue, returns to confirm and everything issued. */
    public function index()
    {
        $me  = current_user();
        $db  = db_connect();
        $ids = Hb::scopeUserIds($me);

        $q = $db->table('gift_requests g')
            ->select('g.*, u.name AS field_name, i.name AS gift_name')
            ->join('users u', 'u.id = g.field_user_id', 'left')->join('gift_items i', 'i.id = g.gift_item_id', 'left');
        if ($ids !== null) {
            $q->whereIn('g.field_user_id', $ids);
        }
        if ($s = $this->request->getGet('status')) {
            // Older rows may carry given / not_given: they were all issued to the user.
            $s === 'issued' ? $q->whereIn('g.status', ['assigned', 'given', 'not_given']) : $q->where('g.status', $s);
        }

        $fq = $db->table('users')->select('id, name')->where('role', 'field_user')->where('is_active', 1);
        if ($me['role'] === 'manager') {
            $fq->where('manager_id', $me['id']);
        }

        $pending = $db->table('gift_requests')->where('status', 'requested');
        if ($ids !== null) {
            $pending->whereIn('field_user_id', $ids);
        }

        return view('admin/gifts/index', [
            'returns'    => GiftStock::returns($ids, ['waiting']),
            'title'      => 'Gifts',
            'tab'        => 'requests',
            'rows'       => $q->orderBy("g.status = 'requested'", 'DESC', false)->orderBy('g.id', 'DESC')->limit(300)->get()->getResultArray(),
            'fieldUsers' => $fq->orderBy('name')->get()->getResultArray(),
            'items'      => $db->table('gift_items')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'stock'      => GiftStock::availableMap(),
            'status'     => $this->request->getGet('status'),
            'pending'    => $pending->countAllResults(),
        ]);
    }

    /** Admin hands a gift to a field user directly (already approved). */
    public function save()
    {
        $db = db_connect();
        $p  = $this->request->getPost();
        $me = current_user();

        $itemId = (int) ($p['gift_item_id'] ?? 0);
        $req    = ['field_user_id' => $p['field_user_id'] ?? '', 'qty' => $p['qty'] ?? ''];
        if (! $this->validateData($req, ['field_user_id' => 'required|is_natural_no_zero', 'qty' => 'required|is_natural_no_zero']) || ! $itemId) {
            return redirect()->back()->withInput()->with('error', 'Field user, gift item and quantity are required.');
        }
        $ids = Hb::scopeUserIds($me);
        if ($ids !== null && ! in_array((int) $p['field_user_id'], $ids, true)) {
            return redirect()->back()->with('error', 'You can only assign gifts to your team.');
        }
        if (! $db->table('gift_items')->where('id', $itemId)->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'That gift item is not available.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('gift_requests')->insert([
            'field_user_id' => (int) $p['field_user_id'], 'gift_item_id' => $itemId,
            'qty' => (int) $p['qty'],
            'status' => 'assigned', 'requested_by' => $me['id'], 'approved_by' => $me['id'], 'approved_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $id  = (int) $db->insertID();
        $err = GiftStock::allocate($itemId, (int) $p['qty'], (int) $p['field_user_id'], $id);
        if ($err) {
            $db->table('gift_requests')->where('id', $id)->delete();

            return redirect()->back()->withInput()->with('error', $err);
        }
        audit('gift', $id, 'assigned');

        return redirect()->to('/admin/gifts')->with('success', 'Gifts added to the field user\'s account and taken out of stock.');
    }

    private function findScoped(int $id): ?array
    {
        $g   = db_connect()->table('gift_requests')->where('id', $id)->get()->getRowArray();
        $ids = Hb::scopeUserIds(current_user());
        if (! $g || ($ids !== null && ! in_array((int) $g['field_user_id'], $ids, true))) {
            return null;
        }

        return $g;
    }

    /** Approve a field user's request: the units leave the store and go into the user's account. */
    public function approve(int $id)
    {
        $db = db_connect();
        $g  = $this->findScoped($id);
        if (! $g || $g['status'] !== 'requested') {
            return redirect()->back()->with('error', 'Only pending requests can be approved.');
        }
        $qty = (int) ($this->request->getPost('approve_qty') ?: $g['qty']);
        if ($qty < 1 || $qty > (int) $g['qty']) {
            return redirect()->back()->with('error', 'Approve between 1 and ' . $g['qty'] . ' units.');
        }
        $err = GiftStock::allocate((int) $g['gift_item_id'], $qty, (int) $g['field_user_id'], $id);
        if ($err) {
            return redirect()->back()->with('error', $err);
        }
        $now = date('Y-m-d H:i:s');
        $db->table('gift_requests')->where('id', $id)->update([
            'status' => 'assigned', 'qty' => $qty, 'approved_by' => current_user()['id'], 'approved_at' => $now, 'updated_at' => $now,
        ]);
        audit('gift', $id, 'approved', $qty < (int) $g['qty'] ? "approved $qty of {$g['qty']}" : null);
        \App\Libraries\Notify::to((int) $g['field_user_id'], 'Gift request approved', $qty . ' unit(s) are now in your account.', 'admin/gifts', 'field/gifts');

        return redirect()->back()->with('success', 'Request approved. The gifts are now in the field user\'s account.');
    }

    public function reject(int $id)
    {
        $g      = $this->findScoped($id);
        $reason = trim((string) $this->request->getPost('reason'));
        if (! $g || $g['status'] !== 'requested' || $reason === '') {
            return redirect()->back()->with('error', 'Only pending requests can be rejected, with a reason.');
        }
        db_connect()->table('gift_requests')->where('id', $id)->update(['status' => 'rejected', 'reason' => $reason, 'updated_at' => date('Y-m-d H:i:s')]);
        audit('gift', $id, 'rejected', $reason);
        \App\Libraries\Notify::to((int) $g['field_user_id'], 'Gift request rejected', $reason, 'admin/gifts', 'field/gifts');

        return redirect()->back()->with('success', 'Request rejected.');
    }

    /** Confirm that the units of a return are in hand: they go back into stock. */
    public function receiveReturn(int $id)
    {
        if (! $this->findReturn($id)) {
            return redirect()->back()->with('error', 'Return not found.');
        }
        if ($err = GiftStock::closeReturn($id, 'received')) {
            return redirect()->back()->with('error', $err);
        }
        audit('gift_return', $id, 'received');

        return redirect()->back()->with('success', 'Received back into stock.');
    }

    /** The admin did not get the units the field user said they were returning. */
    public function declineReturn(int $id)
    {
        $reason = trim((string) $this->request->getPost('reason'));
        if (! $this->findReturn($id) || $reason === '') {
            return redirect()->back()->with('error', 'Give a reason for not accepting the return.');
        }
        if ($err = GiftStock::closeReturn($id, 'declined', $reason)) {
            return redirect()->back()->with('error', $err);
        }
        audit('gift_return', $id, 'declined', $reason);

        return redirect()->back()->with('success', 'Return not accepted. The gifts remain with the field user.');
    }

    /** Take units back from a user's account without waiting for them to send a return. */
    public function takeBack()
    {
        $user = (int) $this->request->getPost('field_user_id');
        $item = (int) $this->request->getPost('gift_item_id');
        $qty  = (int) $this->request->getPost('qty');
        $ids  = Hb::scopeUserIds(current_user());
        if (! $user || ! $item || ($ids !== null && ! in_array($user, $ids, true))) {
            return redirect()->back()->with('error', 'That field user is not in your team.');
        }
        if ($err = GiftStock::takeBack($user, $item, $qty, 'Received back by admin')) {
            return redirect()->back()->with('error', $err);
        }
        audit('gift_item', $item, 'taken_back', "qty $qty from user $user");

        return redirect()->back()->with('success', "$qty unit(s) received back into stock.");
    }

    private function findReturn(int $id): bool
    {
        $r   = db_connect()->table('gift_returns')->where('id', $id)->get()->getRowArray();
        $ids = Hb::scopeUserIds(current_user());

        return $r && ($ids === null || in_array((int) $r['field_user_id'], $ids, true));
    }

    /** Which doctor got which gift, from whom and when. */
    public function history()
    {
        $db   = db_connect();
        $g    = $this->request->getGet();
        $rows = GiftStock::handovers(Hb::scopeUserIds(current_user()), $g);

        $totals = [];
        foreach ($rows as $r) {
            $k = $r['doctor_id'] . '-' . $r['gift_item_id'];
            $totals[$k] ??= ['doctor' => $r['doctor_name'], 'item' => $r['item_name'], 'qty' => 0, 'times' => 0, 'last' => $r['created_at']];
            $totals[$k]['qty'] += (int) $r['qty'];
            $totals[$k]['times']++;
        }
        usort($totals, static fn ($a, $b) => [$a['doctor'], $a['item']] <=> [$b['doctor'], $b['item']]);

        return view('admin/gifts/history', [
            'title'   => 'Gifts given to doctors', 'tab' => 'history', 'rows' => $rows, 'totals' => $totals, 'g' => $g,
            'items'   => $db->table('gift_items')->orderBy('name')->get()->getResultArray(),
            'users'   => $db->table('users')->select('id, name')->whereIn('role', ['field_user', 'manager'])->orderBy('name')->get()->getResultArray(),
            'doctors' => $db->table('doctors')->select('id, name')->orderBy('name')->get()->getResultArray(),
        ]);
    }

    // ---------------------------------------------------------------- stock

    public function stock()
    {
        $db  = db_connect();
        $ids = Hb::scopeUserIds(current_user());
        $bal = GiftStock::balances();
        foreach ($bal as &$b) {
            $b['available'] = (int) $b['total_in'] + (int) $b['returned'] - (int) $b['allocated'] - (int) $b['written_off'];
            $b['with_field'] = (int) $b['allocated'] - (int) $b['given'] - (int) $b['returned'];
        }
        unset($b);

        return view('admin/gifts/stock', [
            'title'    => 'Gift stock',
            'tab'      => 'stock',
            'bal'      => $bal,
            'holdings' => GiftStock::userStock($ids),
            'recent'   => $db->table('gift_stock_moves m')->select('m.*, i.name AS item_name')->join('gift_items i', 'i.id = m.gift_item_id')
                ->whereIn('m.type', ['stock_in', 'written_off'])->orderBy('m.id', 'DESC')->limit(8)->get()->getResultArray(),
        ]);
    }

    public function addStock()
    {
        if (! has_role('super_admin')) {
            return redirect()->back()->with('error', 'Only Super Admin can add gift stock.');
        }
        $db   = db_connect();
        $p    = $this->request->getPost();
        $qty  = (int) ($p['qty'] ?? 0);
        $name = trim((string) ($p['new_item'] ?? ''));
        $item = (int) ($p['gift_item_id'] ?? 0);
        $now  = date('Y-m-d H:i:s');

        if ($qty < 1) {
            return redirect()->back()->withInput()->with('error', 'Enter how many units you are adding.');
        }
        if ($name !== '') {
            $existing = $db->table('gift_items')->where('name', $name)->get()->getRowArray();
            if ($existing) {
                $item = (int) $existing['id'];
            } else {
                $db->table('gift_items')->insert(['name' => $name, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
                $item = (int) $db->insertID();
            }
        }
        if (! $item || ! $db->table('gift_items')->where('id', $item)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Choose a gift item or type the name of a new one.');
        }
        GiftStock::move($item, 'stock_in', $qty, ['note' => trim((string) ($p['note'] ?? ''))]);
        audit('gift_item', $item, 'stock_in', (string) $qty);

        return redirect()->to('/admin/gifts/stock')->with('success', "$qty unit(s) added to stock.");
    }

    public function writeOff()
    {
        if (! has_role('super_admin')) {
            return redirect()->back()->with('error', 'Only Super Admin can write off stock.');
        }
        $p    = $this->request->getPost();
        $item = (int) ($p['gift_item_id'] ?? 0);
        $qty  = (int) ($p['qty'] ?? 0);
        $note = trim((string) ($p['note'] ?? ''));
        if (! $item || $qty < 1 || $note === '') {
            return redirect()->back()->withInput()->with('error', 'Choose an item, a quantity and give a reason.');
        }
        if ($qty > GiftStock::available($item)) {
            return redirect()->back()->withInput()->with('error', 'You cannot write off more than what is in the store (' . GiftStock::available($item) . ').');
        }
        GiftStock::move($item, 'written_off', $qty, ['note' => $note]);
        audit('gift_item', $item, 'written_off', "$qty: $note");

        return redirect()->to('/admin/gifts/stock')->with('success', "$qty unit(s) written off.");
    }

    public function toggleItem(int $id)
    {
        if (! has_role('super_admin')) {
            return redirect()->back()->with('error', 'Only Super Admin can change gift items.');
        }
        $db = db_connect();
        $i  = $db->table('gift_items')->where('id', $id)->get()->getRowArray();
        if ($i) {
            $db->table('gift_items')->where('id', $id)->update(['is_active' => $i['is_active'] ? 0 : 1, 'updated_at' => date('Y-m-d H:i:s')]);
            audit('gift_item', $id, $i['is_active'] ? 'deactivated' : 'activated');
        }

        return redirect()->back()->with('success', 'Gift item updated.');
    }

    // ------------------------------------------------------------------ log

    /** Full movement history: who got which gift, and which doctor it ended up with. */
    public function log()
    {
        $db  = db_connect();
        $ids = Hb::scopeUserIds(current_user());
        $g   = $this->request->getGet();

        $q = $db->table('gift_stock_moves m')
            ->select('m.*, i.name AS item_name, u.name AS user_name, d.name AS doctor_name, c.name AS by_name')
            ->join('gift_items i', 'i.id = m.gift_item_id')
            ->join('users u', 'u.id = m.field_user_id', 'left')
            ->join('doctors d', 'd.id = m.doctor_id', 'left')
            ->join('users c', 'c.id = m.created_by', 'left');
        if ($ids !== null) {
            $q->whereIn('m.field_user_id', $ids ?: [0]);
        }
        if (! empty($g['item']))   $q->where('m.gift_item_id', (int) $g['item']);
        if (! empty($g['user']))   $q->where('m.field_user_id', (int) $g['user']);
        if (! empty($g['type']))   $q->where('m.type', $g['type']);
        if (! empty($g['doctor'])) $q->where('m.doctor_id', (int) $g['doctor']);
        if (! empty($g['from']))   $q->where('m.created_at >=', $g['from'] . ' 00:00:00');
        if (! empty($g['to']))     $q->where('m.created_at <=', $g['to'] . ' 23:59:59');

        return view('admin/gifts/log', [
            'title'   => 'Gift movement log',
            'tab'     => 'log',
            'rows'    => $q->orderBy('m.id', 'DESC')->limit(500)->get()->getResultArray(),
            'items'   => $db->table('gift_items')->orderBy('name')->get()->getResultArray(),
            'users'   => $db->table('users')->select('id, name')->where('role', 'field_user')->orderBy('name')->get()->getResultArray(),
            'doctors' => $db->table('doctors')->select('id, name')->orderBy('name')->get()->getResultArray(),
            'g'       => $g,
        ]);
    }
}
