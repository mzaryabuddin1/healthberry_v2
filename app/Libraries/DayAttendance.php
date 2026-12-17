<?php

namespace App\Libraries;

/**
 * Attendance of one person on one day. It is earned by reaching the daily doctor-call target;
 * the Super Admin can also set it by hand, and a hand-set day is never changed by calls.
 */
class DayAttendance
{
    private static function row(int $userId, string $date): ?array
    {
        return db_connect()->table('attendance')->where('user_id', $userId)->where('att_date', $date)->get()->getRowArray();
    }

    /** Re-check one day after calls (or the person's target) changed. */
    public static function refresh(int $userId, string $date): void
    {
        $db   = db_connect();
        $user = $db->table('users')->select('role, team_id')->where('id', $userId)->get()->getRowArray();
        if (! $user || ! in_array($user['role'], ['field_user', 'manager'], true)) {
            return;
        }
        $row = self::row($userId, $date);
        if ($row && $row['source'] !== 'calls') {
            return;
        }
        $calls  = Hb::dailyDoctorCount($userId, $date);
        $target = Hb::dailyTarget($userId);

        if ($calls < $target) {
            if ($row) {
                $db->table('attendance')->where('id', $row['id'])->delete();
            }
            return;
        }
        if ($row) {
            $db->table('attendance')->where('id', $row['id'])->update(['calls' => $calls, 'target' => $target]);
            return;
        }
        $last = $db->table('visits')->select('MAX(COALESCE(completed_at, checkin_at)) AS at', false)
            ->where('assigned_to', $userId)->where('visit_date', $date)->whereIn('status', ['checked_in', 'completed'])->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $db->table('attendance')->ignore(true)->insert([
            'user_id' => $userId, 'team_id' => $user['team_id'], 'att_date' => $date, 'marked_at' => $last['at'] ?? $now,
            'status' => 'present', 'source' => 'calls', 'calls' => $calls, 'target' => $target, 'created_at' => $now,
        ]);
    }

    /** Super Admin marks a day by hand. $status: present | absent | auto (go back to counting calls). */
    public static function set(int $userId, string $date, string $status, string $note, int $by): void
    {
        $db  = db_connect();
        $row = self::row($userId, $date);
        $now = date('Y-m-d H:i:s');

        if ($status === 'auto') {
            if ($row) {
                // A selfie taken at the team point (old records) is kept as it was.
                if ($row['photo']) {
                    $db->table('attendance')->where('id', $row['id'])->update(['status' => 'present', 'source' => 'location', 'note' => null, 'marked_by' => null]);
                } else {
                    $db->table('attendance')->where('id', $row['id'])->delete();
                    self::refresh($userId, $date);
                }
            }
            return;
        }

        $data = [
            'status' => $status, 'source' => 'admin', 'note' => $note !== '' ? mb_substr($note, 0, 255) : null, 'marked_by' => $by,
            'calls' => Hb::dailyDoctorCount($userId, $date), 'target' => Hb::dailyTarget($userId),
        ];
        if ($row) {
            $db->table('attendance')->where('id', $row['id'])->update($data);
            return;
        }
        $team = $db->table('users')->select('team_id')->where('id', $userId)->get()->getRowArray();
        $db->table('attendance')->insert($data + [
            'user_id' => $userId, 'team_id' => $team['team_id'] ?? null, 'att_date' => $date,
            'marked_at' => $date === date('Y-m-d') ? $now : $date . ' 09:00:00', 'created_at' => $now,
        ]);
    }
}
