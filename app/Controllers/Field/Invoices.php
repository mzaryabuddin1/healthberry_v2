<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;
use App\Libraries\Hb;

class Invoices extends BaseController
{
    private function mine(int $id): ?array
    {
        return db_connect()->table('invoices i')
            ->select('i.*, d.name AS doctor_name, d.city AS doctor_city, c.shop_name AS chemist_name')
            ->join('doctors d', 'd.id = i.doctor_id', 'left')->join('chemists c', 'c.id = i.chemist_id', 'left')
            ->where('i.id', $id)->where('i.field_user_id', current_user()['id'])->get()->getRowArray();
    }

    private function products(): array
    {
        return db_connect()->table('products')->where('is_active', 1)->orderBy('name')->get()->getResultArray();
    }

    public function index()
    {
        $rows = db_connect()->table('invoices i')
            ->select('i.*, d.name AS doctor_name, d.city AS doctor_city, c.shop_name AS chemist_name')
            ->join('doctors d', 'd.id = i.doctor_id', 'left')->join('chemists c', 'c.id = i.chemist_id', 'left')
            ->where('i.field_user_id', current_user()['id'])->orderBy('i.id', 'DESC')->limit(100)->get()->getResultArray();
        return view('field/invoices', ['title' => 'My invoices', 'rows' => $rows]);
    }

    public function show(int $id)
    {
        $inv = $this->mine($id);
        if (! $inv) {
            return redirect()->to('/field/invoices')->with('error', 'Invoice not found.');
        }
        return view('field/invoice_show', [
            'title' => 'Invoice', 'back' => 'field/invoices', 'inv' => $inv, 'items' => Hb::invoiceItems($id),
            'history' => db_connect()->table('invoice_history h')->select('h.*, u.name AS actor')->join('users u', 'u.id = h.actor_id', 'left')->where('h.invoice_id', $id)->orderBy('h.id', 'DESC')->get()->getResultArray(),
        ]);
    }

    /** New invoice from a checked-in / completed visit. */
    public function form(int $visitId)
    {
        $v = db_connect()->table('visits')->where('id', $visitId)->where('assigned_to', current_user()['id'])->whereIn('status', ['checked_in', 'completed'])->get()->getRowArray();
        if (! $v) {
            return redirect()->to('/field/visits')->with('error', 'Invoices can only be created for a checked-in visit.');
        }
        return view('field/invoice_form', ['title' => 'New invoice', 'back' => 'field/visits/' . $visitId, 'visit_id' => $visitId, 'inv' => null, 'items' => [], 'products' => $this->products()]);
    }

    public function edit(int $id)
    {
        $inv = $this->mine($id);
        if (! $inv || ! in_array($inv['status'], ['draft', 'returned'], true)) {
            return redirect()->to('/field/invoices')->with('error', 'This invoice can no longer be edited.');
        }
        return view('field/invoice_form', ['title' => 'Edit invoice', 'back' => 'field/invoices/' . $id, 'visit_id' => $inv['visit_id'], 'inv' => $inv, 'items' => Hb::invoiceItems($id), 'products' => $this->products()]);
    }

    public function save(?int $id = null)
    {
        $me = current_user();
        $db = db_connect();
        $p  = $this->request->getPost();
        $submit = ($p['do'] ?? 'draft') === 'submit';
        $now = date('Y-m-d H:i:s');

        if ($id) {
            $inv = $this->mine($id);
            if (! $inv || ! in_array($inv['status'], ['draft', 'returned'], true)) {
                return redirect()->to('/field/invoices')->with('error', 'This invoice can no longer be edited.');
            }
        } else {
            $v = $db->table('visits')->where('id', (int) ($p['visit_id'] ?? 0))->where('assigned_to', $me['id'])->whereIn('status', ['checked_in', 'completed'])->get()->getRowArray();
            if (! $v) {
                return redirect()->to('/field/visits')->with('error', 'Invoices can only be created for a checked-in visit.');
            }
            $db->table('invoices')->insert([
                'visit_id' => $v['id'], 'field_user_id' => $me['id'], 'doctor_id' => $v['doctor_id'], 'chemist_id' => $v['chemist_id'],
                'status' => 'draft', 'total' => 0, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $id  = (int) $db->insertID();
            $inv = $this->mine($id);
        }

        $discount = Hb::discountPercent($p['discount'] ?? 0);
        if ($discount < 0) {
            return redirect()->back()->withInput()->with('error', 'Discount must be a percent from 0 to 100.');
        }
        // Field users never set prices: the unit price is the product trade price (TP).
        [$items, $total] = Hb::saveItems($id, (array) ($p['product_id'] ?? []), (array) ($p['qty'] ?? []), null, $discount, (array) ($p['bonus'] ?? []));
        if ($submit && ! $items) {
            return redirect()->back()->with('error', 'Add a medicine that has a trade price (TP) before submitting.');
        }

        $upd = ['updated_at' => $now];
        if ($submit) {
            $upd += ['status' => 'submitted', 'invoice_no' => $inv['invoice_no'] ?: 'INV-' . date('ym') . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT), 'remarks' => null];
        }
        $db->table('invoices')->where('id', $id)->update($upd);
        Hb::logInvoice($id, $submit ? 'submitted' : 'draft_saved', null, ['total' => $total]);
        if ($submit) {
            \App\Libraries\Notify::role('sales_user', 'Invoice to approve', ($inv['invoice_no'] ?: 'Invoice #' . $id) . ' from ' . current_user()['name'] . ' (' . money($total) . ')', 'admin/invoices/' . $id);
        }

        return redirect()->to('/field/invoices/' . $id)->with('success', $submit ? 'Invoice submitted for approval.' : 'Draft saved.');
    }
}
