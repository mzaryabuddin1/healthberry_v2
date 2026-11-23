<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Products extends BaseController
{
    public function index()
    {
        $rows = db_connect()->table('products')->orderBy('name')->get()->getResultArray();
        return view('admin/products/index', ['title' => 'Products', 'rows' => $rows]);
    }

    public function form(?int $id = null)
    {
        $p = $id ? db_connect()->table('products')->where('id', $id)->get()->getRowArray() : null;
        if ($id && ! $p) {
            return redirect()->to('/admin/products')->with('error', 'Product not found.');
        }
        return view('admin/products/form', ['title' => $id ? 'Edit product' : 'New product', 'p' => $p]);
    }

    public function save(?int $id = null)
    {
        $post = $this->request->getPost();
        $rules = [
            'name'       => 'required|max_length[150]',
            'sku'        => 'required|max_length[60]|is_unique[products.sku,id,' . ($id ?? 0) . ']',
            'sale_price' => 'required|decimal|greater_than_equal_to[0]',
        ];
        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $row = [
            'name' => trim($post['name']), 'sku' => trim($post['sku']), 'pack' => trim($post['pack'] ?? ''),
            'strength' => trim($post['strength'] ?? ''), 'unit' => trim($post['unit'] ?? ''),
            'sale_price' => $post['sale_price'], 'is_active' => isset($post['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $db = db_connect();
        if ($id) {
            // Price change only affects new invoices: invoice_items store their own unit_price.
            $db->table('products')->where('id', $id)->update($row);
            audit('product', $id, 'updated');
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $db->table('products')->insert($row);
            audit('product', (int) $db->insertID(), 'created');
        }
        return redirect()->to('/admin/products')->with('success', 'Product saved. Existing invoices keep their saved prices.');
    }

    public function toggle(int $id)
    {
        $db = db_connect();
        $p  = $db->table('products')->where('id', $id)->get()->getRowArray();
        if ($p) {
            $db->table('products')->where('id', $id)->update(['is_active' => $p['is_active'] ? 0 : 1, 'updated_at' => date('Y-m-d H:i:s')]);
            audit('product', $id, $p['is_active'] ? 'deactivated' : 'activated');
        }
        return redirect()->back()->with('success', 'Product updated.');
    }
}
