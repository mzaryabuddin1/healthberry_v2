<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ListTable;
use App\Libraries\Hb;

class Products extends BaseController
{
    public const ATTACH_TYPES = ['pdf', 'ppt', 'pptx', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'jpg', 'jpeg', 'png', 'webp'];

    public function index()
    {
        $list = new ListTable('admin/products', ['q', 'status', 'unit'], [
            'name' => 'name', 'sku' => 'sku', 'pack' => 'pack', 'unit' => 'unit', 'mrp' => 'mrp', 'tp' => 'tp', 'status' => 'is_active', 'created' => 'created_at',
        ], ['created', 'mrp', 'tp']);
        $f = $list->f;
        $q = db_connect()->table('products');
        if ($f['q'] !== '') {
            $q->groupStart()->like('name', $f['q'])->orLike('sku', $f['q'])->groupEnd();
        }
        if ($f['status'] !== '') {
            $q->where('is_active', $f['status'] === 'active' ? 1 : 0);
        }
        if ($f['unit'] !== '') {
            $q->where('unit', $f['unit']);
        }
        $default = static fn ($q) => $q->orderBy('name');

        if ($list->wantsCsv()) {
            return $list->csv('products', ['Product', 'SKU', 'Pack', 'Strength', 'Unit', 'MRP', 'TP', 'Status', 'Added on'], array_map(static fn ($r) => [
                $r['name'], $r['sku'], $r['pack'], $r['strength'], $r['unit'], $r['mrp'], $r['tp'], $r['is_active'] ? 'Active' : 'Inactive', $r['created_at'],
            ], $list->all($q, $default, 'id')));
        }

        $units = array_column(db_connect()->table('products')->select('unit')->distinct()->where('unit IS NOT NULL', null, false)->where('unit !=', '')->orderBy('unit')->get()->getResultArray(), 'unit');

        return view('admin/products/index', ['title' => 'Products', 'list' => $list, 'rows' => $list->rows($q, $default, 'id'), 'units' => array_combine($units, $units)]);
    }

    public function catalogue()
    {
        $rows = db_connect()->table('products')->where('is_active', 1)->orderBy("name")->get()->getResultArray();

        return view('admin/products/catalogue', ['title' => 'Product catalogue', 'rows' => $rows]);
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
            'mrp'        => 'required|decimal|greater_than_equal_to[0]',
            'tp'         => 'required|decimal|greater_than_equal_to[0]',
        ];
        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $row = [
            'name' => trim($post['name']), 'sku' => trim($post['sku']), 'pack' => trim($post['pack'] ?? ''),
            'strength' => trim($post['strength'] ?? ''), 'unit' => trim($post['unit'] ?? ''),
            'is_active' => isset($post['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $row['mrp'] = $post['mrp'];
        $row['tp']  = $post['tp'];

        // Optional uploads; an existing picture / leaflet is kept when no new file is chosen.
        $imgMimes = ['image/jpeg', 'image/png', 'image/webp'];
        [$img, $e1]  = Hb::saveUpload($this->request->getFile('image'), 'products', $imgMimes, 4 * 1048576, 'Product picture');
        [$leaf, $e2] = Hb::saveUpload($this->request->getFile('leaflet'), 'products', array_merge($imgMimes, ['application/pdf']), 10 * 1048576, 'Leaflet');
        [$att, $attName, $e3] = $this->saveAttachment($this->request->getFile('attachment'));
        $errors = array_values(array_filter([$e1, $e2, $e3]));
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }
        if ($img) {
            $row['image'] = $img;
        }
        if ($leaf) {
            $row['leaflet'] = $leaf;
        }
        if ($att) {
            $row['attachment']      = $att;
            $row['attachment_name'] = $attName;
        } elseif (! empty($post['remove_attachment'])) {
            $row['attachment'] = $row['attachment_name'] = null;
        }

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

    /** Office documents, PDF and pictures. Returns [path, original name, error]; no file chosen => all null. */
    private function saveAttachment($file): array
    {
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return [null, null, null];
        }
        if (! $file->isValid() || $file->hasMoved()) {
            return [null, null, 'The attachment could not be uploaded. It may be too large.'];
        }
        // Checked by extension: the stored name is random and keeps only one of these, so nothing can be executed.
        $ext = strtolower(pathinfo($file->getClientName(), PATHINFO_EXTENSION));
        if (! in_array($ext, self::ATTACH_TYPES, true)) {
            return [null, null, 'The attachment must be a PowerPoint, PDF, Word, Excel or image file.'];
        }
        if ($file->getSize() > 20 * 1048576) {
            return [null, null, 'The attachment is too large (max 20 MB).'];
        }
        if (! is_dir(FCPATH . 'uploads/products')) {
            mkdir(FCPATH . 'uploads/products', 0775, true);
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $original = mb_substr(basename($file->getClientName()), -150);
        $file->move(FCPATH . 'uploads/products', $name);

        return ['uploads/products/' . $name, $original, null];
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
