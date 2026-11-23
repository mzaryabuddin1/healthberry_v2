<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;

/** Doctors and Chemists: separate lists, same approval flow (Field User -> Manager -> Super Admin -> Active). */
class Parties extends BaseController
{
    public const CFG = [
        'doctors' => [
            'table' => 'doctors', 'label' => 'Doctor', 'title' => 'Doctors', 'name' => 'name',
            'fields' => ['name', 'specialty', 'contact', 'clinic_name', 'address', 'area', 'lat', 'lng'],
            'photos' => ['nameplate_photo', 'clinic_photo'],
        ],
        'chemists' => [
            'table' => 'chemists', 'label' => 'Chemist', 'title' => 'Chemists', 'name' => 'shop_name',
            'fields' => ['shop_name', 'owner_name', 'contact', 'phone', 'address', 'area', 'lat', 'lng'],
            'photos' => ['nameplate_photo', 'shop_photo'],
        ],
    ];

    public function index(string $type)
    {
        $c  = self::CFG[$type];
        $db = db_connect();
        $q  = $db->table($c['table'] . ' t')->select('t.*, u.name AS requester')->join('users u', 'u.id = t.requested_by', 'left');

        $status = $this->request->getGet('status');
        if ($status) {
            $q->where('t.status', $status);
        }
        if ($s = trim((string) $this->request->getGet('q'))) {
            $q->groupStart()->like('t.' . $c['name'], $s)->orLike('t.area', $s)->groupEnd();
        }
        return view('admin/parties/index', [
            'title' => $c['title'], 'type' => $type, 'c' => $c, 'status' => $status,
            'rows'  => $q->orderBy('t.id', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function form(string $type)
    {
        $c = self::CFG[$type];
        return view('admin/parties/form', ['title' => 'Add ' . $c['label'], 'type' => $type, 'c' => $c]);
    }

    public function save(string $type)
    {
        $c  = self::CFG[$type];
        $db = db_connect();
        $me = current_user();
        $p  = $this->request->getPost();

        if (! $this->validateData($p, [$c['name'] => 'required|min_length[2]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $row = [];
        foreach ($c['fields'] as $f) {
            $row[$f] = trim((string) ($p[$f] ?? '')) ?: null;
        }
        foreach ($c['photos'] as $ph) {
            $row[$ph] = Hb::saveImage($this->request->getFile($ph), $type);
        }

        // Duplicate hint: same name + area already exists
        $dup = $db->table($c['table'])->where($c['name'], $row[$c['name']])->where('area', $row['area'])->countAllResults();

        $row += [
            'status'       => $me['role'] === 'super_admin' ? 'active' : 'super_admin_review',
            'requested_by' => $me['id'],
            'manager_by'   => $me['role'] === 'manager' ? $me['id'] : null,
            'approved_by'  => $me['role'] === 'super_admin' ? $me['id'] : null,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ];
        $db->table($c['table'])->insert($row);
        audit($type, (int) $db->insertID(), 'created');

        $msg = $c['label'] . ' added' . ($row['status'] === 'active' ? ' and active.' : ' and sent to Super Admin for approval.');
        if ($dup) {
            $msg .= ' Note: a similar ' . strtolower($c['label']) . ' already exists in this area.';
        }
        return redirect()->to('/admin/' . $type)->with('success', $msg);
    }

    public function decide(string $type, int $id, string $action)
    {
        $c  = self::CFG[$type];
        $db = db_connect();
        $me = current_user();
        $row = $db->table($c['table'])->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Record not found.');
        }

        $reason = trim((string) $this->request->getPost('reason'));
        $now    = date('Y-m-d H:i:s');
        $upd    = ['updated_at' => $now];

        // Who can act at which stage
        $stage = $row['status'];
        $canManager = $me['role'] === 'manager' && $stage === 'manager_review';
        $canAdmin   = $me['role'] === 'super_admin' && in_array($stage, ['super_admin_review', 'manager_review', 'active'], true);

        if ($action === 'approve') {
            if ($canManager) {
                $upd += ['status' => 'super_admin_review', 'manager_by' => $me['id']];
            } elseif ($me['role'] === 'super_admin' && $stage === 'super_admin_review') {
                $upd += ['status' => 'active', 'approved_by' => $me['id'], 'return_reason' => null];
            } else {
                return redirect()->back()->with('error', 'This record is not waiting for your approval.');
            }
        } elseif ($action === 'return' || $action === 'reject') {
            if (! ($canManager || ($me['role'] === 'super_admin' && $stage === 'super_admin_review'))) {
                return redirect()->back()->with('error', 'This record is not waiting for your review.');
            }
            if ($reason === '') {
                return redirect()->back()->with('error', 'A reason is required to ' . $action . '.');
            }
            $upd += ['status' => $action === 'return' ? 'returned' : 'rejected', 'return_reason' => $reason];
        } elseif ($action === 'deactivate') {
            if (! $canAdmin) {
                return redirect()->back()->with('error', 'Only Super Admin can deactivate.');
            }
            $upd += ['status' => $stage === 'active' ? 'inactive' : $stage];
        }

        $db->table($c['table'])->where('id', $id)->update($upd);
        audit($type, $id, $action, $reason ?: null);
        return redirect()->back()->with('success', $c['label'] . ' updated.');
    }
}
