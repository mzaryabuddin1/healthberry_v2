<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\UserStats;

/** Daily attendance roll: who is in, when, how far from the team point, with the selfie. */
class Attendance extends BaseController
{
    public function index()
    {
        $db   = db_connect();
        $me   = current_user();
        $date = (string) ($this->request->getGet('date') ?: date('Y-m-d'));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }
        $teamId = (int) $this->request->getGet('team');
        $ids    = Hb::scopeUserIds($me);

        $q = $db->table('users u')
            ->select('u.id, u.name, u.role, u.team_id, t.name AS team_name, t.radius_m, a.marked_at, a.distance_m, a.photo, a.synced_at')
            ->join('teams t', 't.id = u.team_id', 'left')
            ->join('attendance a', "a.user_id = u.id AND a.att_date = " . $db->escape($date), 'left', false)
            ->whereIn('u.role', ['field_user', 'manager'])->where('u.is_active', 1)
            // Leave out people whose account did not exist yet on that date.
            ->groupStart()->where('u.created_at', null)->orWhere('u.created_at <=', $date . ' 23:59:59')->orWhere('a.marked_at IS NOT NULL', null, false)->groupEnd();
        if ($ids !== null) {
            $q->whereIn('u.id', $ids);
        }
        if ($teamId) {
            $q->where('u.team_id', $teamId);
        }
        $rows = $q->orderBy('t.name')->orderBy('u.name')->get()->getResultArray();

        $holiday = UserStats::holidays($date, $date)[$date] ?? null;

        return view('admin/attendance/index', [
            'title' => 'Attendance', 'rows' => $rows, 'date' => $date, 'team' => $teamId, 'holiday' => $holiday,
            'off' => UserStats::isWeeklyOff($date),
            'leave' => \App\Libraries\Leaves::on($date, $ids),
            'teams' => $db->table('teams')->select('id, name')->orderBy('name')->get()->getResultArray(),
        ]);
    }
}
