<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\DayAttendance;
use App\Libraries\Hb;
use App\Libraries\UserStats;

/** Daily attendance roll: calls against each person's target, sign-in photos and manual marking. */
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
        $userId = (int) $this->request->getGet('user');
        $status = (string) $this->request->getGet('status');
        if (! in_array($status, ['present', 'absent', 'pending', 'leave'], true)) {
            $status = '';
        }
        $ids    = Hb::scopeUserIds($me);

        $q = $db->table('users u')
            ->select('u.id, u.name, u.role, u.daily_call_target, t.name AS team_name, a.marked_at, a.status, a.source, a.note, m.name AS marker')
            ->join('teams t', 't.id = u.team_id', 'left')
            ->join('attendance a', "a.user_id = u.id AND a.att_date = " . $db->escape($date), 'left', false)
            ->join('users m', 'm.id = a.marked_by', 'left')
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
        $people = array_map(static fn ($r) => ['id' => (int) $r['id'], 'name' => $r['name']], $rows);
        if ($userId && ! in_array($userId, array_column($people, 'id'), true)) {
            $userId = 0;
        }

        $calls = $photos = [];
        foreach ($db->table('visits')->select('assigned_to, COUNT(DISTINCT doctor_id) AS c')->where('visit_date', $date)->where('target_type', 'doctor')
            ->whereIn('status', ['checked_in', 'completed'])->groupBy('assigned_to')->get()->getResultArray() as $r) {
            $calls[(int) $r['assigned_to']] = (int) $r['c'];
        }
        foreach ($db->table('login_photos')->where('created_at >=', $date . ' 00:00:00')->where('created_at <=', $date . ' 23:59:59')->orderBy('id')->get()->getResultArray() as $r) {
            $photos[(int) $r['user_id']][] = $r;
        }
        // A present person may still be signed in from an earlier day, so that day's photo is missing.
        // Show the sign-in photo from the login that was still active.
        $needEarlier = [];
        foreach ($rows as $r) {
            if (($r['status'] ?? '') === 'present' && empty($photos[(int) $r['id']])) {
                $needEarlier[] = (int) $r['id'];
            }
        }
        if ($needEarlier) {
            $latest = $db->table('login_photos')->select('user_id, MAX(id) AS id')
                ->whereIn('user_id', $needEarlier)->where('created_at <=', $date . ' 23:59:59')
                ->groupBy('user_id')->get()->getResultArray();
            $latestIds = array_map('intval', array_column($latest, 'id'));
            if ($latestIds) {
                foreach ($db->table('login_photos')->whereIn('id', $latestIds)->get()->getResultArray() as $r) {
                    $photos[(int) $r['user_id']][] = $r;
                }
            }
        }

        $holiday = UserStats::holidays($date, $date)[$date] ?? null;
        $off     = UserStats::isWeeklyOff($date);
        $leave   = \App\Libraries\Leaves::on($date, $ids);
        if ($userId) {
            $rows = array_values(array_filter($rows, static fn ($r) => (int) $r['id'] === $userId));
        }
        if ($status !== '') {
            $rows = array_values(array_filter($rows, static function ($r) use ($status, $leave, $holiday, $off, $date) {
                return self::dayStatus($r, $leave, $holiday, $off, $date) === $status;
            }));
        }

        return view('admin/attendance/index', [
            'title' => 'Attendance', 'rows' => $rows, 'date' => $date, 'team' => $teamId, 'me' => $me,
            'userId' => $userId, 'status' => $status, 'people' => $people,
            'holiday' => $holiday,
            'off' => $off, 'calls' => $calls, 'photos' => $photos,
            'leave' => $leave,
            'teams' => $db->table('teams')->select('id, name')->orderBy('name')->get()->getResultArray(),
        ]);
    }

    /** Status shown in the attendance table for one person on one date. */
    private static function dayStatus(array $row, array $leave, ?string $holiday, bool $off, string $date): string
    {
        if ($row['status'] === 'present') {
            return 'present';
        }
        if ($row['status'] === 'absent') {
            return 'absent';
        }
        if (isset($leave[(int) $row['id']])) {
            return 'leave';
        }
        if ($holiday || $off) {
            return 'off';
        }

        return $date < date('Y-m-d') ? 'absent' : 'pending';
    }

    /** Super Admin only (route filter): mark anyone present or absent, or hand the day back to the call count. */
    public function mark()
    {
        $p      = $this->request->getPost();
        $userId = (int) ($p['user_id'] ?? 0);
        $date   = (string) ($p['date'] ?? '');
        $status = (string) ($p['status'] ?? '');
        $user   = db_connect()->table('users')->where('id', $userId)->whereIn('role', ['field_user', 'manager'])->get()->getRowArray();

        if (! $user || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d') || ! in_array($status, ['present', 'absent', 'auto'], true)) {
            return redirect()->back()->with('error', 'Attendance could not be changed.');
        }
        $note = trim((string) ($p['note'] ?? ''));
        DayAttendance::set($userId, $date, $status, $note, (int) current_user()['id']);
        audit('attendance', $userId, 'set_' . $status, $date . ($note !== '' ? ' - ' . $note : ''));

        $label = ['present' => 'marked present', 'absent' => 'marked absent', 'auto' => 'back to automatic'][$status];
        if ($status !== 'auto') {
            \App\Libraries\Notify::to($userId, 'Attendance ' . $label, date('d M', strtotime($date)) . ($note !== '' ? ' - ' . $note : ''), 'admin/attendance?date=' . $date, 'field/attendance');
        }

        return redirect()->back()->with('success', $user['name'] . ': ' . $label . ' for ' . date('d M', strtotime($date)) . '.');
    }
}
