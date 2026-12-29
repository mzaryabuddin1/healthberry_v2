<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;
use App\Controllers\Admin\Visits as AdminVisits;
use App\Libraries\Hb;

class Home extends BaseController
{
    public function index()
    {
        AdminVisits::markMissed();
        $me = current_user();
        $db = db_connect();
        $today = date('Y-m-d');

        $todayVisits = $db->table('visits v')
            ->select('v.*, d.name AS doctor_name, d.city AS doctor_city, d.clinic_name, c.shop_name AS chemist_name')
            ->join('doctors d', 'd.id = v.doctor_id', 'left')->join('chemists c', 'c.id = v.chemist_id', 'left')
            ->where('v.assigned_to', $me['id'])->where('v.visit_date', $today)
            ->whereIn('v.status', ['planned', 'checked_in', 'completed', 'pending_approval'])
            ->orderBy('v.window_start')->get()->getResultArray();

        return view('field/home', [
            'title'   => 'Hi, ' . explode(' ', $me['name'])[0], 'hbf' => 'home',
            'visits'  => $todayVisits,
            'done'    => Hb::dailyDoctorCount($me['id'], $today),
            'goal'    => Hb::dailyTarget((int) $me['id']),
            'att'     => $db->table('attendance')->where('user_id', $me['id'])->where('att_date', $today)->get()->getRowArray(),
            'invPending' => $db->table('invoices')->where('field_user_id', $me['id'])->whereIn('status', ['submitted', 'verified'])->countAllResults(),
            'invReturned' => $db->table('invoices')->where('field_user_id', $me['id'])->where('status', 'returned')->countAllResults(),
            'gifts'   => array_sum(array_column(\App\Libraries\GiftStock::userStock([(int) $me['id']]), 'holding')),
            'targets' => Hb::targetProgress($me['id'], $me['role']),
            'leaveToday' => \App\Libraries\Leaves::on($today, [(int) $me['id']])[(int) $me['id']] ?? null,
        ]);
    }

    /** The signed-in user's own progress (attendance, calls, sales). */
    public function progress()
    {
        $me = current_user();
        $m  = \App\Libraries\UserStats::month($this->request->getGet('month'));

        return view('field/team_member', [
            'title' => 'My progress', 'back' => 'field/more', 'hbf' => '', 'm' => $m, 's' => \App\Libraries\UserStats::summary($me['id'], $m['from'], $m['to']),
            'u' => db_connect()->table('users')->where('id', $me['id'])->get()->getRowArray(), 'self' => true,
        ]);
    }

    public function more()
    {
        $me = current_user();
        return view('field/more', [
            'title' => 'More', 'me' => $me,
            'targets' => Hb::targetProgress($me['id'], $me['role']),
            'user' => db_connect()->table('users')->where('id', $me['id'])->get()->getRowArray(),
        ]);
    }

    public function catalogue()
    {
        return view('field/catalogue', [
            'title' => 'Product catalogue', 'back' => 'field/more',
            'rows'  => db_connect()->table('products')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
        ]);
    }
}
