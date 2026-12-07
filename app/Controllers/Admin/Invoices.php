<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;

class Invoices extends BaseController
{
    private function base()
    {
        return db_connect()->table('invoices i')
            ->select('i.*, u.name AS field_name, u.role AS owner_role, d.name AS doctor_name, c.shop_name AS chemist_name, v.visit_date')
            ->join('users u', 'u.id = i.field_user_id', 'left')
            ->join('doctors d', 'd.id = i.doctor_id', 'left')
            ->join('chemists c', 'c.id = i.chemist_id', 'left')
            ->join('visits v', 'v.id = i.visit_id', 'left');
    }

    /** May this user see this invoice at all? */
    private function visible(array $inv): bool
    {
        $me = current_user();
        if ($me['role'] === 'super_admin') {
            return true;
        }
        if ($me['role'] === 'sales_user') {
            return $inv['status'] !== 'draft';
        }
        return in_array((int) $inv['field_user_id'], Hb::scopeUserIds($me), true) && $inv['status'] !== 'draft';
    }

    /** Who may change the items of an invoice (every change is logged with before/after values). */
    private function canEditItems(array $inv): bool
    {
        $me = current_user();
        $st = $inv['status'];
        if ($me['role'] === 'sales_user') {
            return $st === 'submitted';
        }
        if (! in_array($st, ['submitted', 'verified'], true)) {
            return false;
        }
        if ($me['role'] === 'super_admin') {
            return true;
        }

        // A manager edits the sales of their team, not their own
        return $me['role'] === 'manager' && $inv['owner_role'] !== 'manager' && $this->visible($inv);
    }

    public function index()
    {
        $me = current_user();
        $q  = $this->base()->where('i.status !=', 'draft');
        if ($me['role'] === 'manager') {
            $q->whereIn('i.field_user_id', Hb::scopeUserIds($me));
        }
        $status = $this->request->getGet('status');
        if ($status) {
            $q->where('i.status', $status);
        } elseif ($me['role'] === 'sales_user') {
            // Everything stays listed after a decision; the ones still waiting for verification come first.
            $q->orderBy("i.status = 'submitted'", 'DESC', false);
        }
        return view('admin/invoices/index', [
            'title' => 'Invoices',
            'rows'  => $q->orderBy('i.id', 'DESC')->limit(300)->get()->getResultArray(),
            'status' => $status, 'me' => $me,
        ]);
    }

    public function show(int $id)
    {
        $inv = $this->base()->where('i.id', $id)->get()->getRowArray();
        if (! $inv || ! $this->visible($inv)) {
            return redirect()->to('/admin/invoices')->with('error', 'Invoice not found.');
        }
        $db = db_connect();
        return view('admin/invoices/show', [
            'title'    => 'Invoice ' . ($inv['invoice_no'] ?: '#' . $inv['id']),
            'inv'      => $inv, 'items' => Hb::invoiceItems($id), 'me' => current_user(), 'canEdit' => $this->canEditItems($inv),
            'products' => $db->table('products')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'history'  => $db->table('invoice_history h')->select('h.*, u.name AS actor')->join('users u', 'u.id = h.actor_id', 'left')->where('h.invoice_id', $id)->orderBy('h.id', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function updateItems(int $id)
    {
        $me  = current_user();
        $inv = $this->base()->where('i.id', $id)->get()->getRowArray();
        if (! $inv || ! $this->canEditItems($inv)) {
            return redirect()->back()->with('error', 'You cannot edit this invoice at its current stage.');
        }
        $p = $this->request->getPost();
        if ($me['role'] !== 'sales_user' && trim((string) ($p['reason'] ?? '')) === '') {
            return redirect()->back()->with('error', 'Please write a short note explaining the change. It is saved in the history.');
        }
        $old = ['items' => Hb::invoiceItems($id), 'total' => $inv['total']];
        [$items, $total] = Hb::saveItems($id, (array) ($p['product_id'] ?? []), (array) ($p['qty'] ?? []), (array) ($p['price'] ?? []));
        if (! $items) {
            // Restore on empty edit
            Hb::saveItems($id, array_column($old['items'], 'product_id'), array_column($old['items'], 'qty'), array_column($old['items'], 'unit_price'));
            return redirect()->back()->with('error', 'An invoice needs at least one item.');
        }
        Hb::logInvoice($id, 'items_edited', $old, ['items' => Hb::invoiceItems($id), 'total' => $total], trim((string) ($p['reason'] ?? '')) ?: null);
        audit('invoice', $id, 'items_edited', 'by ' . role_label($me['role']));

        return redirect()->back()->with('success', 'Items updated. Total recalculated and the old values are saved in history.');
    }

    public function decide(int $id, string $action)
    {
        $me  = current_user();
        $db  = db_connect();
        $inv = $this->base()->where('i.id', $id)->get()->getRowArray();
        if (! $inv || ! $this->visible($inv)) {
            return redirect()->back()->with('error', 'Invoice not found.');
        }
        $reason = trim((string) $this->request->getPost('reason'));
        $now    = date('Y-m-d H:i:s');
        $st     = $inv['status'];

        $isSales   = $me['role'] === 'sales_user' && $st === 'submitted';
        // Manager invoices go to Super Admin (route to be confirmed in FRS draft decisions)
        $isApprover = ($me['role'] === 'super_admin' || ($me['role'] === 'manager' && $inv['owner_role'] !== 'manager')) && $st === 'verified';

        $new = null;
        switch ($action) {
            case 'verify':
                if ($isSales) $new = ['status' => 'verified', 'sales_user_id' => $me['id']];
                break;
            case 'approve':
                if ($isApprover) $new = ['status' => 'approved', 'approved_by' => $me['id'], 'approved_at' => $now];
                break;
            case 'return':
            case 'reject':
                if ($isSales || $isApprover) {
                    if ($reason === '') {
                        return redirect()->back()->with('error', 'A reason is required.');
                    }
                    $new = ['status' => $action === 'return' ? 'returned' : 'rejected', 'remarks' => $reason];
                    if ($isSales) $new['sales_user_id'] = $me['id'];
                }
                break;
        }
        if (! $new) {
            return redirect()->back()->with('error', 'This action is not available for you at this stage.');
        }
        $db->table('invoices')->where('id', $id)->update($new + ['updated_at' => $now]);
        Hb::logInvoice($id, $action, ['status' => $st], ['status' => $new['status']], $reason ?: null);
        audit('invoice', $id, $action, $reason ?: null);
        $no = $inv['invoice_no'] ?: '#' . $id;
        if ($action === 'verify') {
            \App\Libraries\Notify::approversOf((int) $inv['field_user_id'], 'Invoice to approve', $no . ' from ' . $inv['field_name'] . ' was verified by Sales.', 'admin/invoices/' . $id);
        }
        \App\Libraries\Notify::to((int) $inv['field_user_id'], 'Invoice ' . ['verify' => 'verified', 'approve' => 'approved', 'return' => 'returned', 'reject' => 'rejected'][$action], $no . ($reason !== '' ? ' - ' . $reason : ''), 'admin/invoices/' . $id, 'field/invoices/' . $id);

        $msg = $action === 'approve' ? 'Invoice approved. Amount now counts in sales and target progress.' : 'Invoice ' . $new['status'] . '.';
        return redirect()->to($me['role'] === 'sales_user' ? '/admin/invoices' : '/admin/invoices/' . $id)->with('success', $msg);
    }
}
