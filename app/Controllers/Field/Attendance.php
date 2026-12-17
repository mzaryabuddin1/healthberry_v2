<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;
use App\Libraries\Hb;

/** A person's own attendance: today's calls against the target, and the last days. */
class Attendance extends BaseController
{
    public function index()
    {
        $me    = current_user();
        $db    = db_connect();
        $today = date('Y-m-d');

        return view('field/attendance', [
            'title' => 'Attendance', 'back' => 'field', 'hbf' => '',
            'done' => Hb::dailyDoctorCount((int) $me['id'], $today), 'goal' => Hb::dailyTarget((int) $me['id']),
            'today' => $db->table('attendance')->where('user_id', $me['id'])->where('att_date', $today)->get()->getRowArray(),
            'history' => $db->table('attendance')->where('user_id', $me['id'])->orderBy('att_date', 'DESC')->limit(14)->get()->getResultArray(),
        ]);
    }
}
