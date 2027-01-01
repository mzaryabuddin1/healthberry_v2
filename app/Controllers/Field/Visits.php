<?php

namespace App\Controllers\Field;

use App\Controllers\BaseController;
use App\Controllers\Admin\Visits as AdminVisits;
use App\Libraries\DayAttendance;
use App\Libraries\Hb;

class Visits extends BaseController
{
    private function mine(int $id): ?array
    {
        return db_connect()->table('visits v')
            ->select('v.*, d.name AS doctor_name, d.city AS doctor_city, d.clinic_name, d.address AS d_address, d.lat AS d_lat, d.lng AS d_lng, c.shop_name AS chemist_name, c.address AS c_address, c.lat AS c_lat, c.lng AS c_lng')
            ->join('doctors d', 'd.id = v.doctor_id', 'left')->join('chemists c', 'c.id = v.chemist_id', 'left')
            ->where('v.id', $id)->where('v.assigned_to', current_user()['id'])->get()->getRowArray();
    }

    public function index()
    {
        AdminVisits::markMissed();
        $me  = current_user();
        $tab = $this->request->getGet('tab') ?: 'today';
        [$from, $to] = match ($tab) {
            'week'  => [date('Y-m-d', strtotime('monday this week')), date('Y-m-d', strtotime('sunday this week'))],
            'month' => [date('Y-m-01'), date('Y-m-t')],
            default => [date('Y-m-d'), date('Y-m-d')],
        };
        $rows = db_connect()->table('visits v')
            ->select('v.*, d.name AS doctor_name, d.clinic_name, c.shop_name AS chemist_name')
            ->join('doctors d', 'd.id = v.doctor_id', 'left')->join('chemists c', 'c.id = v.chemist_id', 'left')
            ->where('v.assigned_to', $me['id'])->where('v.visit_date >=', $from)->where('v.visit_date <=', $to)
            ->orderBy('v.visit_date')->orderBy('v.window_start')->get()->getResultArray();

        return view('field/visits', ['title' => 'My visits', 'rows' => $rows, 'tab' => $tab, 'hbf' => 'visits']);
    }

    public function planForm()
    {
        $me = current_user();
        // Always open on All. An old ?city= link must not put the list back on one city.
        [, $cities] = Hb::planCity((int) $me['id'], '');
        $city = 'all';
        // The full list stays on the page. City and Load more are applied in the browser, including offline.
        $doctors = Hb::activeDoctors();

        return view('field/plan', [
            'title' => 'Plan my visits', 'back' => 'field/visits', 'hbf' => 'visits', 'me' => $me, 'city' => $city, 'cities' => $cities,
            'doctors' => $doctors, 'pick' => (int) $this->request->getGet('doctor'),
        ]);
    }

    public function show(int $id)
    {
        $v = $this->mine($id);
        if (! $v) {
            return redirect()->to('/field/visits')->with('error', 'Visit not found.');
        }
        $db = db_connect();
        return view('field/visit_show', [
            'title' => 'Visit', 'back' => 'field/visits', 'v' => $v,
            'radius' => (int) setting_val('geofence_radius_m', 150),
            'invoices' => $db->table('invoices')->where('visit_id', $id)->get()->getResultArray(),
        ]);
    }

    public function checkin(int $id)
    {
        $me = current_user();
        $db = db_connect();
        $v  = $this->mine($id);
        if (! $v || $v['status'] !== 'planned') {
            return redirect()->to('/field/visits')->with('error', 'This visit cannot be checked in.');
        }

        $p   = $this->request->getPost();
        $now = time();
        $errors = [];

        if ($v['visit_date'] !== date('Y-m-d')) {
            return redirect()->back()->with('error', 'You can only check in on the visit date.');
        }

        // Time window
        if ($v['window_start'] && $v['window_end']) {
            $before = (int) setting_val('punch_window_before_min', 60) * 60;
            $after  = (int) setting_val('punch_window_after_min', 120) * 60;
            $s = strtotime($v['visit_date'] . ' ' . $v['window_start']) - $before;
            $e = strtotime($v['visit_date'] . ' ' . $v['window_end']) + $after;
            if ($now < $s || $now > $e) {
                $errors[] = 'Outside the allowed time window (' . substr($v['window_start'], 0, 5) . '-' . substr($v['window_end'], 0, 5) . ').';
            }
        }

        // Location vs. party map pin
        $lat = is_numeric($p['lat'] ?? null) ? (float) $p['lat'] : null;
        $lng = is_numeric($p['lng'] ?? null) ? (float) $p['lng'] : null;
        $pLat = $v['target_type'] === 'doctor' ? $v['d_lat'] : $v['c_lat'];
        $pLng = $v['target_type'] === 'doctor' ? $v['d_lng'] : $v['c_lng'];
        $radius = (int) setting_val('geofence_radius_m', 150);
        $dist = null;
        if ($lat === null || $lng === null) {
            $errors[] = 'Device location is not available. Turn on GPS/location permission.';
        } elseif ($pLat !== null && $pLng !== null) {
            $dist = distance_m($lat, $lng, (float) $pLat, (float) $pLng);
            if ($dist > $radius) {
                $errors[] = 'You are ' . round($dist) . ' m away; allowed radius is ' . $radius . ' m.';
            }
        }

        // Photos (live capture): nameplate + clinic
        $nameplate = Hb::saveImage($this->request->getFile('photo_nameplate'), 'visits');
        $clinic    = Hb::saveImage($this->request->getFile('photo_clinic'), 'visits');
        if (! $nameplate || ! $clinic) {
            $errors[] = 'Both nameplate and clinic photos are required.';
        }

        // Duplicate active check-in / repeat-call gap
        if ($db->table('visits')->where('assigned_to', $me['id'])->where('status', 'checked_in')->where('id !=', $id)->countAllResults()) {
            $errors[] = 'You have an active call. Complete it before starting another.';
        }
        $gap  = (int) setting_val('repeat_gap_min', 10);
        $last = $db->table('visits')->where('assigned_to', $me['id'])->where('target_type', $v['target_type'])
            ->where($v['target_type'] === 'doctor' ? 'doctor_id' : 'chemist_id', $v['doctor_id'] ?: $v['chemist_id'])
            ->whereIn('status', ['checked_in', 'completed'])->where('id !=', $id)->orderBy('checkin_at', 'DESC')->get()->getRowArray();
        if ($last && $last['checkin_at'] && strtotime($last['checkin_at']) + $gap * 60 > $now) {
            $wait = ceil((strtotime($last['checkin_at']) + $gap * 60 - $now) / 60);
            $errors[] = 'Repeat call blocked. Wait ' . $wait . ' more minute(s) after the previous call.';
        }

        $cool = (int) setting_val('visit_cooldown_min', 10);
        $prev = $cool > 0 ? $db->table('visits')->where('assigned_to', $me['id'])->whereIn('status', ['checked_in', 'completed'])->where('id !=', $id)->where('checkin_at >', date('Y-m-d H:i:s', $now - $cool * 60))->orderBy('checkin_at', 'DESC')->get()->getRowArray() : null;
        if ($prev) {
            $errors[] = 'Wait ' . ceil((strtotime($prev['checkin_at']) + $cool * 60 - $now) / 60) . ' more minute(s). The next visit can be marked ' . $cool . ' minutes after the previous one.';
        }

        $reason = trim((string) ($p['exception_reason'] ?? ''));
        $upd = [
            'checkin_lat' => $lat, 'checkin_lng' => $lng, 'distance_m' => $dist,
            'photo_nameplate' => $nameplate, 'photo_clinic' => $clinic, 'updated_at' => date('Y-m-d H:i:s', $now),
        ];

        if (! $errors) {
            $db->table('visits')->where('id', $id)->update($upd + ['status' => 'checked_in', 'checkin_at' => date('Y-m-d H:i:s', $now), 'exception_status' => 'none']);
            audit('visit', $id, 'checked_in');
            DayAttendance::refresh((int) $me['id'], $v['visit_date']);
            return redirect()->to('/field/visits/' . $id)->with('success', 'Checked in. Valid punch recorded.');
        }

        // GPS / radius / network problems never auto-punch: send an exception for review.
        if ($reason !== '') {
            $db->table('visits')->where('id', $id)->update($upd + ['exception_reason' => $reason . ' [' . implode(' ', $errors) . ']', 'exception_status' => 'pending']);
            audit('visit', $id, 'exception_requested', $reason);
            return redirect()->to('/field/visits/' . $id)->with('success', 'Exception sent for review. Your punch is not active until it is approved.');
        }
        return redirect()->to('/field/visits/' . $id)->with('error', implode(' ', $errors) . ' You can submit an exception with a reason.')->with('show_exception', true);
    }

    public function complete(int $id)
    {
        $v = $this->mine($id);
        if (! $v || $v['status'] !== 'checked_in') {
            return redirect()->to('/field/visits')->with('error', 'Only checked-in visits can be completed.');
        }
        $notes  = trim((string) $this->request->getPost('notes'));
        $result = trim((string) $this->request->getPost('result'));
        if ($result === '') {
            return redirect()->back()->with('error', 'Please select a visit result.');
        }
        db_connect()->table('visits')->where('id', $id)->update([
            'status' => 'completed', 'notes' => $notes, 'result' => $result,
            'completed_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        audit('visit', $id, 'completed');
        DayAttendance::refresh((int) $v['assigned_to'], $v['visit_date']);
        return redirect()->to('/field/visits/' . $id)->with('success', 'Visit completed.');
    }
}
