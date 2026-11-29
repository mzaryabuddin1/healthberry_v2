<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;

/** Attendance page shell (the camera / location / offline queue is handled by public/assets/js/hb-field.js). */
class Attendance extends BaseController
{
    public function index()
    {
        $me = current_user();
        $db = db_connect();

        return view('field/attendance', [
            'title' => 'Attendance', 'back' => 'field', 'hbf' => 'attendance',
            'history' => $db->table('attendance')->where('user_id', $me['id'])->orderBy('att_date', 'DESC')->limit(14)->get()->getResultArray(),
        ]);
    }
}
