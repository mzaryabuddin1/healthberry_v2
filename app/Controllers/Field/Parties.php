<?php

namespace App\Controllers\Field;

use App\Controllers\Admin\Parties as AdminParties;
use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\PartySpec;

class Parties extends BaseController
{
    public function index(string $type)
    {
        $c  = AdminParties::CFG[$type];
        $me = current_user();
        $q = db_connect()->table($c['table'] . ' t');
        if ($type === 'doctors') {
            $q->select('t.*, ch.shop_name AS chemist_name')->join('chemists ch', 'ch.id = t.chemist_id', 'left');
        }
        $rows = $q->groupStart()->where('t.status', 'active')->orWhere('t.requested_by', $me['id'])->groupEnd()
            ->orderBy('t.id', 'DESC')->limit(200)->get()->getResultArray();
        return view('field/parties', ['title' => $c['title'], 'type' => $type, 'c' => $c, 'rows' => $rows, 'me' => $me]);
    }

    public function form(string $type)
    {
        $c = AdminParties::CFG[$type];
        return view('field/party_form', ['title' => 'Request ' . $c['label'], 'back' => 'field/' . $type, 'type' => $type, 'c' => $c, 'fields' => PartySpec::fields($type)]);
    }

    public function save(string $type)
    {
        $c  = AdminParties::CFG[$type];
        $db = db_connect();
        $me = current_user();
        $p  = $this->request->getPost();

        $rules = PartySpec::rules($type);
        if (! $this->validateData($p, $rules, PartySpec::messages($type))) {
            return redirect()->back()->withInput()->with('errors', array_values($this->validator->getErrors()));
        }
        $row = PartySpec::collect($type, $p);
        if ($type === 'doctors') {
            $chemistId = PartySpec::chemistId($p);
            if ($chemistId === -1) {
                return redirect()->back()->withInput()->with('error', 'Choose a chemist from the list.');
            }
            $row['chemist_id'] = $chemistId;
        }
        foreach ($c['photos'] as $ph) {
            $row[$ph] = Hb::saveImage($this->request->getFile($ph), $type);
        }
        if (! $row[$c['photos'][0]] || ! $row[$c['photos'][1]]) {
            return redirect()->back()->withInput()->with('error', 'Both photos are required (take them with your camera).');
        }

        $dup = $db->table($c['table'])->select($c['name'] . ' AS n, area')->like($c['name'], (string) $row[$c['name']])->where('area', $row['area'])->get()->getResultArray();

        // Field Users go to Manager review first; a Manager's own request goes straight to Super Admin.
        $row += [
            'status' => $me['role'] === 'manager' ? 'super_admin_review' : 'manager_review',
            'requested_by' => $me['id'], 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ];
        $db->table($c['table'])->insert($row);
        $newId = (int) $db->insertID();
        if ($type === 'doctors') {
            PartySpec::saveDoctorProducts($newId, PartySpec::productIds($p));
        }
        audit($type, $newId, 'requested');

        $msg = 'Request submitted for review.';
        if ($dup) {
            $msg .= ' Similar entry already exists: ' . $dup[0]['n'] . ' (' . $dup[0]['area'] . ').';
        }
        return redirect()->to('/field/' . $type)->with('success', $msg);
    }
}
