<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\PartySpec;

/** Doctors and Chemists: separate lists, same approval flow (Field User -> Manager -> Super Admin -> Active). */
class Parties extends BaseController
{
    public const CFG = [
        'doctors' => [
            'table' => 'doctors', 'label' => 'Doctor', 'title' => 'Doctors', 'name' => 'name',
            'photos' => ['nameplate_photo', 'clinic_photo'],
        ],
        'chemists' => [
            'table' => 'chemists', 'label' => 'Chemist', 'title' => 'Chemists', 'name' => 'shop_name',
            'photos' => ['nameplate_photo', 'shop_photo'],
        ],
    ];

    public function index(string $type)
    {
        $c  = self::CFG[$type];
        $db = db_connect();
        $q  = $db->table($c['table'] . ' t')->select('t.*, u.name AS requester')->join('users u', 'u.id = t.requested_by', 'left');
        if ($type === 'doctors') {
            $q->select('ch.shop_name AS chemist_name')->join('chemists ch', 'ch.id = t.chemist_id', 'left');
        }

        if ($type === 'doctors') {
            $q->where('t.merged_into', null);   // merged duplicates stay in history only
        }
        $status = $this->request->getGet('status');
        if ($status) {
            $q->where('t.status', $status);
        }
        if ($s = trim((string) $this->request->getGet('q'))) {
            $q->groupStart()->like('t.' . $c['name'], $s)->orLike('t.area', $s)->groupEnd();
        }
        $me   = current_user();
        $city = $me['role'] === 'super_admin' ? '' : Hb::userCity((int) $me['id']);
        if ($me['role'] === 'manager') {
            // City list for planning, plus every request from this manager's own team.
            // A field user in another city still reports to this manager.
            $team = Hb::scopeUserIds($me) ?: [(int) $me['id']];
            $q->groupStart();
            if ($city !== '') {
                $q->where('t.city', $city);
            } else {
                $q->where('t.id', 0);
            }
            $q->orWhereIn('t.requested_by', $team);
            $q->groupEnd();
        } elseif ($me['role'] !== 'super_admin') {
            if ($city === '') {
                $q->where('t.id', 0);
            } else {
                $q->where('t.city', $city);
            }
        }
        return view('admin/parties/index', [
            'title' => $c['title'], 'type' => $type, 'c' => $c, 'status' => $status, 'city' => $city,
            'rows'  => $q->orderBy('t.id', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function form(string $type, ?int $id = null)
    {
        $c   = self::CFG[$type];
        $row = $id ? db_connect()->table($c['table'])->where('id', $id)->get()->getRowArray() : null;
        if ($id && ! $row) {
            return redirect()->to('/admin/' . $type)->with('error', 'Record not found.');
        }
        return view('admin/parties/form', [
            'title' => ($id ? 'Edit ' : 'Add ') . $c['label'], 'type' => $type, 'c' => $c,
            'fields' => PartySpec::fields($type), 'row' => $row,
        ]);
    }

    public function save(string $type, ?int $id = null)
    {
        $c  = self::CFG[$type];
        $db = db_connect();
        $me = current_user();
        $p  = $this->request->getPost();

        if (! $this->validateData($p, PartySpec::rules($type), PartySpec::messages($type))) {
            return redirect()->back()->withInput()->with('errors', array_values($this->validator->getErrors()));
        }

        $row = PartySpec::collect($type, $p);
        foreach ($c['photos'] as $ph) {
            $path = Hb::saveImage($this->request->getFile($ph), $type);
            if ($path) {
                $row[$ph] = $path;   // keep the old photo when none is uploaded
            }
        }
        $now = date('Y-m-d H:i:s');

        if ($id) {
            if (! $db->table($c['table'])->where('id', $id)->countAllResults()) {
                return redirect()->to('/admin/' . $type)->with('error', 'Record not found.');
            }
            $db->table($c['table'])->where('id', $id)->update($row + ['updated_at' => $now]);
            if ($type === 'doctors') {
                PartySpec::saveDoctorProducts($id, PartySpec::productIds($p));
            }
            audit($type, $id, 'edited');
            return redirect()->to('/admin/' . $type)->with('success', $c['label'] . ' updated.');
        }

        // Duplicate hint: same name + area already exists
        $dup = $db->table($c['table'])->where($c['name'], $row[$c['name']])->where('area', $row['area'])->countAllResults();

        $row += [
            'status'       => $me['role'] === 'super_admin' ? 'active' : 'super_admin_review',
            'requested_by' => $me['id'],
            'manager_by'   => $me['role'] === 'manager' ? $me['id'] : null,
            'approved_by'  => $me['role'] === 'super_admin' ? $me['id'] : null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ];
        $db->table($c['table'])->insert($row);
        $newId = (int) $db->insertID();
        if ($type === 'doctors') {
            PartySpec::saveDoctorProducts($newId, PartySpec::productIds($p));
        }
        audit($type, $newId, 'created');
        if ($me['role'] === 'manager') {
            \App\Libraries\Notify::role('super_admin', 'New ' . strtolower($c['label']) . ' to approve', $row[$c['name']] . ' was added by ' . $me['name'] . '.', 'admin/' . $type . '?status=super_admin_review');
        }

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

        if ($me['role'] === 'manager') {
            $requester = $db->table('users')->select('manager_id')->where('id', (int) $row['requested_by'])->get()->getRowArray();
            if (! $requester || (int) $requester['manager_id'] !== (int) $me['id']) {
                return redirect()->back()->with('error', 'This request is not from your team.');
            }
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
        } elseif ($action === 'reactivate') {
            if (! empty($row['merged_into'])) {
                return redirect()->back()->with('error', 'This record was merged into another doctor and cannot be reactivated.');
            }
            if ($me['role'] !== 'super_admin' || $stage !== 'inactive') {
                return redirect()->back()->with('error', 'Only Super Admin can reactivate an inactive record.');
            }
            $upd += ['status' => 'active'];
        } elseif ($action === 'deactivate') {
            if (! $canAdmin) {
                return redirect()->back()->with('error', 'Only Super Admin can deactivate.');
            }
            $upd += ['status' => $stage === 'active' ? 'inactive' : $stage];
        }

        $db->table($c['table'])->where('id', $id)->update($upd);
        audit($type, $id, $action, $reason ?: null);
        $label = $row[$c['name']] ?? $c['label'];
        $verb  = ['approve' => 'approved', 'return' => 'returned for changes', 'reject' => 'rejected', 'deactivate' => 'deactivated', 'reactivate' => 'reactivated'][$action] ?? $action;
        if ($action === 'approve' && ($upd['status'] ?? '') === 'super_admin_review') {
            \App\Libraries\Notify::role('super_admin', 'New ' . strtolower($c['label']) . ' to approve', $label . ' was approved by ' . $me['name'] . ' and needs your approval.', 'admin/' . $type . '?status=super_admin_review');
            \App\Libraries\Notify::to((int) $row['requested_by'], ucfirst($c['label']) . ' approved by manager', $label . ' now waits for Super Admin.', 'admin/' . $type, 'field/' . $type);
        } elseif (in_array($action, ['approve', 'return', 'reject'], true)) {
            \App\Libraries\Notify::to((int) $row['requested_by'], ucfirst($c['label']) . ' ' . $verb, $label . ($reason !== '' ? ' - ' . $reason : ''), 'admin/' . $type, 'field/' . $type);
        }
        return redirect()->back()->with('success', $c['label'] . ' updated.');
    }
}
