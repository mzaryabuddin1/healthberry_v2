<?php

namespace App\Controllers\Field;

use App\Controllers\Admin\Parties as AdminParties;
use App\Controllers\BaseController;
use App\Libraries\PartySpec;

class Parties extends BaseController
{
    public function index(string $type)
    {
        $c  = AdminParties::CFG[$type];
        $me = current_user();
        $rows = db_connect()->table($c['table'])
            ->groupStart()->where('status', 'active')->orWhere('requested_by', $me['id'])->groupEnd()
            ->orderBy('id', 'DESC')->limit(200)->get()->getResultArray();
        return view('field/parties', ['title' => $c['title'], 'type' => $type, 'c' => $c, 'rows' => $rows, 'me' => $me, 'hbf' => 'parties']);
    }

    /** New requests are saved by hb-field.js through field/sync/push, so they also work without internet. */
    public function form(string $type)
    {
        $c    = AdminParties::CFG[$type];
        $user = db_connect()->table('users')->select('city')->where('id', current_user()['id'])->get()->getRowArray();

        return view('field/party_form', [
            'title' => 'Request ' . $c['label'], 'back' => 'field/' . $type, 'hbf' => 'party', 'type' => $type, 'c' => $c,
            'fields' => PartySpec::fields($type), 'defaults' => ['city' => $user['city'] ?? ''],
        ]);
    }
}
