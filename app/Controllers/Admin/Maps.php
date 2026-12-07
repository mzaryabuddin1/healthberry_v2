<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Hb;

/** Map data: latest doctor calls (dashboard) and one person's route for a day. Managers only see their own team. */
class Maps extends BaseController
{
    private const LATEST = 30;

    public function calls()
    {
        $ids = Hb::scopeUserIds(current_user());
        $q   = db_connect()->table('visits v')
            ->select('v.checkin_at, v.checkin_lat AS lat, v.checkin_lng AS lng, d.name AS doctor, d.clinic_name, u.name AS rep')
            ->join('doctors d', 'd.id = v.doctor_id')->join('users u', 'u.id = v.assigned_to')
            ->where('v.target_type', 'doctor')->whereIn('v.status', ['checked_in', 'completed'])
            ->where('v.checkin_at IS NOT NULL', null, false)->where('v.checkin_lat IS NOT NULL', null, false)->where('v.checkin_lng IS NOT NULL', null, false);
        if ($ids !== null) {
            $q->whereIn('v.assigned_to', $ids ?: [0]);
        }
        $calls = array_map(static fn ($r) => [
            'lat'    => (float) $r['lat'], 'lng' => (float) $r['lng'],
            'doctor' => $r['doctor'], 'clinic' => $r['clinic_name'], 'rep' => $r['rep'],
            'at'     => date('d M, H:i', strtotime($r['checkin_at'])),
        ], $q->orderBy('v.checkin_at', 'DESC')->limit(self::LATEST)->get()->getResultArray());

        return $this->response->setJSON(['calls' => $calls, 'updated' => date('H:i')]);
    }

    /** Attendance point and every call of the day, in the order they happened. */
    public function userRoute(int $id)
    {
        $ids = Hb::scopeUserIds(current_user());
        $db  = db_connect();
        $u   = $db->table('users')->select('id, name')->where('id', $id)->whereIn('role', ['manager', 'field_user'])->get()->getRowArray();
        if (! $u || ($ids !== null && ! in_array($id, $ids, true))) {
            return $this->response->setStatusCode(404)->setJSON(['message' => 'User not found.']);
        }
        $date = (string) $this->request->getGet('date');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        $points = [];
        $att    = $db->table('attendance')->where('user_id', $id)->where('att_date', $date)->where('lat IS NOT NULL', null, false)->get()->getRowArray();
        if ($att) {
            $points[] = ['type' => 'attendance', 'name' => 'Attendance marked', 'at' => $att['marked_at'], 'lat' => (float) $att['lat'], 'lng' => (float) $att['lng']];
        }
        $visits = $db->table('visits v')
            ->select('v.target_type, v.checkin_at, v.checkin_lat, v.checkin_lng, d.name AS doctor_name, c.shop_name AS chemist_name')
            ->join('doctors d', 'd.id = v.doctor_id', 'left')->join('chemists c', 'c.id = v.chemist_id', 'left')
            ->where('v.assigned_to', $id)->where('v.visit_date', $date)->whereIn('v.status', ['checked_in', 'completed'])
            ->get()->getResultArray();
        $noLocation = 0;
        foreach ($visits as $v) {
            if ($v['checkin_lat'] === null || $v['checkin_lng'] === null || ! $v['checkin_at']) {
                $noLocation++;
                continue;
            }
            $points[] = [
                'type' => $v['target_type'], 'name' => Hb::partyName($v), 'at' => $v['checkin_at'],
                'lat' => (float) $v['checkin_lat'], 'lng' => (float) $v['checkin_lng'],
            ];
        }
        usort($points, static fn ($a, $b) => strcmp($a['at'], $b['at']));

        $km = 0.0;
        foreach ($points as $i => &$p) {
            if ($i) {
                $km += distance_m($points[$i - 1]['lat'], $points[$i - 1]['lng'], $p['lat'], $p['lng']) / 1000;
            }
            $p['time'] = date('H:i', strtotime($p['at']));
        }
        unset($p);

        return $this->response->setJSON(['name' => $u['name'], 'date' => $date, 'points' => $points, 'km' => round($km, 1), 'no_location' => $noLocation]);
    }
}
