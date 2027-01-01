<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\ListTable;
use App\Libraries\PartySpec;

/** Doctors and Chemists: separate lists. A manager's doctor is active at once. A field user's doctor waits for the manager, then Super Admin. */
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
        $c    = self::CFG[$type];
        $db   = db_connect();
        $me   = current_user();
        $city = $me['role'] === 'super_admin' ? '' : Hb::userCity((int) $me['id']);
        $list = new ListTable('admin/' . $type, ['q', 'status', 'city', 'specialty', 'by', 'activity'], [
            'name' => 't.' . $c['name'], 'area' => 't.area', 'city' => 't.city', 'contact' => 't.contact',
            'requester' => 'u.name', 'status' => 't.status', 'created' => 't.created_at',
        ]);
        $f = $list->f;

        // What this user may see at all; the filters below only narrow it.
        $base = static function () use ($db, $c, $type, $me, $city) {
            $q = $db->table($c['table'] . ' t')->join('users u', 'u.id = t.requested_by', 'left');
            if ($type === 'doctors') {
                $q->where('t.merged_into', null);   // merged duplicates stay in history only
            }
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

            return $q;
        };

        $q = $base()->select('t.*, u.name AS requester, u.role AS requester_role, ap.name AS approver, ap.role AS approver_role')->join('users ap', 'ap.id = t.approved_by', 'left');
        if ($type === 'doctors') {
            $q->select('ch.shop_name AS chemist_name')->join('chemists ch', 'ch.id = t.chemist_id', 'left');
        }
        if ($f['q'] !== '') {
            $q->groupStart()->like('t.' . $c['name'], $f['q'])->orLike('t.area', $f['q'])->orLike('t.contact', $f['q']);
            $q->orLike('t.' . ($type === 'doctors' ? 'clinic_name' : 'owner_name'), $f['q'])->groupEnd();
        }
        if ($f['status'] === 'pending') {
            $q->whereIn('t.status', ['manager_review', 'super_admin_review']);   // everything waiting for approval
        } elseif ($f['status'] !== '') {
            $q->where('t.status', $f['status']);
        }
        if ($type === 'doctors' && in_array($f['activity'], ['0', '1'], true)) {
            $q->where('t.activity', (int) $f['activity']);
        }
        if ($f['city'] !== '') {
            $q->where('t.city', $f['city']);
        }
        if ($f['specialty'] !== '' && $type === 'doctors') {
            $q->where('t.specialty', $f['specialty']);
        }
        if ($f['by'] !== '') {
            $q->where('t.requested_by', (int) $f['by']);
        }
        $default = static fn ($q) => $q->orderBy('t.id', 'DESC');

        if ($list->wantsCsv()) {
            return $this->export($list, $type, $list->all($q, $default, 't.id'));
        }

        $options = static function (string $column) use ($base) {
            $values = array_column($base()->select("t.$column AS v")->distinct()->where("t.$column IS NOT NULL", null, false)->where("t.$column !=", '')->orderBy("t.$column")->get()->getResultArray(), 'v');

            return array_combine($values, $values);
        };

        return view('admin/parties/index', [
            'title' => $c['title'], 'type' => $type, 'c' => $c, 'city' => $city, 'list' => $list,
            'rows'  => $list->rows($q, $default, 't.id'),
            'cities'      => $options('city'),
            'specialties' => $type === 'doctors' ? $options('specialty') : [],
            'requesters'  => array_column($base()->select('u.id, u.name')->distinct()->where('u.id IS NOT NULL', null, false)->orderBy('u.name')->get()->getResultArray(), 'name', 'id'),
        ]);
    }

    /** Every field of the form, so the file is a complete copy of the record. */
    private function export(ListTable $list, string $type, array $rows)
    {
        $fields = PartySpec::fields($type);
        $header = array_merge(array_column($fields, 1), ['Latitude', 'Longitude', 'Status', 'Requested by', 'Added on']);
        $data   = array_map(static function (array $r) use ($fields) {
            $row = [];
            foreach ($fields as $field) {
                $row[] = $field[0] === 'chemist_id' ? ($r['chemist_name'] ?? '') : ($r[$field[0]] ?? '');
            }

            return array_merge($row, [$r['lat'], $r['lng'], ucwords(str_replace('_', ' ', $r['status'])), $r['requester'], $r['created_at']]);
        }, $rows);

        return $list->csv($type, $header, $data);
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
        $saved = $id ? $db->table($c['table'])->where('id', $id)->get()->getRowArray() : null;
        $labels = ['nameplate_photo' => 'Nameplate photo', 'clinic_photo' => 'Clinic photo', 'shop_photo' => 'Shop photo'];
        foreach ($c['photos'] as $ph) {
            $path = Hb::saveImage($this->request->getFile($ph), $type);
            if ($path) {
                $row[$ph] = $path;   // keep the old photo when none is uploaded
            } elseif (empty($saved[$ph])) {
                return redirect()->back()->withInput()->with('error', $labels[$ph] . ' is required (JPG, PNG or WebP).');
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
                PartySpec::rememberDoctorSpecialities($row);
            }
            audit($type, $id, 'edited');
            return redirect()->to('/admin/' . $type)->with('success', $c['label'] . ' updated.');
        }

        // Duplicate hint: same name + area already exists
        $dup = $db->table($c['table'])->where($c['name'], $row[$c['name']])->where('area', $row['area'])->countAllResults();

        // A manager's doctor needs no approval. Chemists added by a manager still wait for Super Admin.
        $managerDoctor = $type === 'doctors' && $me['role'] === 'manager';
        $activeNow = $me['role'] === 'super_admin' || $managerDoctor || ! party_approval_on();
        $row += [
            'status'       => $activeNow ? 'active' : 'super_admin_review',
            'requested_by' => $me['id'],
            'manager_by'   => $me['role'] === 'manager' ? $me['id'] : null,
            'approved_by'  => $me['role'] === 'super_admin' || $managerDoctor ? $me['id'] : null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ];
        $db->table($c['table'])->insert($row);
        $newId = (int) $db->insertID();
        if ($type === 'doctors') {
            PartySpec::saveDoctorProducts($newId, PartySpec::productIds($p));
            PartySpec::rememberDoctorSpecialities($row);
        }
        audit($type, $newId, 'created');
        if ($me['role'] === 'manager' && ! $activeNow) {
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
        $stage  = $row['status'];
        $bypass = false;
        $canManager = $me['role'] === 'manager' && $stage === 'manager_review';
        $canAdmin   = $me['role'] === 'super_admin' && in_array($stage, ['super_admin_review', 'manager_review', 'active'], true);

        if ($action === 'approve') {
            if ($canManager) {
                // The manager's approval is the only one needed.
                $upd += ['status' => 'active', 'manager_by' => $me['id'], 'approved_by' => $me['id'], 'return_reason' => null];
            } elseif ($me['role'] === 'super_admin' && in_array($stage, ['manager_review', 'super_admin_review'], true)) {
                $upd += ['status' => 'active', 'approved_by' => $me['id'], 'return_reason' => null];
                $bypass = $stage === 'manager_review';   // Super Admin approved before the manager did
            } else {
                return redirect()->back()->with('error', 'This record is not waiting for your approval.');
            }
        } elseif ($action === 'return' || $action === 'reject') {
            if (! ($canManager || ($me['role'] === 'super_admin' && in_array($stage, ['manager_review', 'super_admin_review'], true)))) {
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
        if ($bypass) {
            audit($type, $id, 'approved_by_super_admin', 'Approved by Super Admin (' . $me['name'] . ') without waiting for the manager review');
        } else {
            audit($type, $id, $action, $reason ?: null);
        }
        $label = $row[$c['name']] ?? $c['label'];
        $verb  = ['approve' => 'approved', 'return' => 'returned for changes', 'reject' => 'rejected', 'deactivate' => 'deactivated', 'reactivate' => 'reactivated'][$action] ?? $action;
        if ($bypass) {
            \App\Libraries\Notify::to((int) $row['requested_by'], ucfirst($c['label']) . ' approved', $label . ' was approved by Super Admin.', 'admin/' . $type, 'field/' . $type);
            $req = $db->table('users')->select('manager_id')->where('id', (int) $row['requested_by'])->get()->getRowArray();
            if (! empty($req['manager_id'])) {
                \App\Libraries\Notify::to((int) $req['manager_id'], ucfirst($c['label']) . ' approved by Super Admin', $label . ' was approved directly by ' . $me['name'] . '. No action needed from you.', 'admin/' . $type);
            }
        } elseif (in_array($action, ['approve', 'return', 'reject'], true)) {
            \App\Libraries\Notify::to((int) $row['requested_by'], ucfirst($c['label']) . ' ' . $verb, $label . ($reason !== '' ? ' - ' . $reason : ''), 'admin/' . $type, 'field/' . $type);
        }
        return redirect()->back()->with('success', $c['label'] . ' updated.');
    }
}
