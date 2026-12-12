<?php

namespace App\Controllers\Field;

use App\Controllers\Admin\Parties;
use App\Controllers\Admin\Visits as AdminVisits;
use App\Controllers\BaseController;
use App\Libraries\Hb;
use App\Libraries\PartySpec;

/**
 * Offline-first API for the field PWA.
 *  - plan(): everything the device needs to work without internet (visits, parties, products, team point, settings)
 *  - push(): receives queued actions (attendance, visit punch, sale) that were captured on the device.
 *    Every action carries a client uid so a retry after a dropped connection can never create duplicates.
 */
class Sync extends BaseController
{
    public function plan()
    {
        AdminVisits::markMissed();
        $me    = current_user();
        $db    = db_connect();
        $today = date('Y-m-d');
        $gap   = (int) setting_val('repeat_gap_min', 10);

        $user = $db->table('users')->select('id, name, role, team_id')->where('id', $me['id'])->get()->getRowArray();
        $team = $user['team_id'] ? $db->table('teams')->select('id, name, lat, lng, radius_m, location_label')->where('id', $user['team_id'])->where('is_active', 1)->get()->getRowArray() : null;
        $att  = $db->table('attendance')->where('user_id', $me['id'])->where('att_date', $today)->get()->getRowArray();

        $visits = $db->table('visits v')
            ->select('v.id, v.visit_date, v.target_type, v.status, v.window_start, v.window_end, v.result, v.with_manager, v.completed_at, d.id AS doctor_id, d.name AS doctor_name, d.clinic_name, d.area AS d_area, d.address AS d_address, d.lat AS d_lat, d.lng AS d_lng, c.id AS chemist_id, c.shop_name AS chemist_name, c.area AS c_area, c.address AS c_address, c.lat AS c_lat, c.lng AS c_lng')
            ->join('doctors d', 'd.id = v.doctor_id', 'left')->join('chemists c', 'c.id = v.chemist_id', 'left')
            ->where('v.assigned_to', $me['id'])
            ->where('v.visit_date >=', date('Y-m-d', strtotime('-1 day')))->where('v.visit_date <=', date('Y-m-d', strtotime('+7 days')))
            ->whereIn('v.status', ['planned', 'checked_in', 'completed'])
            ->orderBy('v.visit_date')->orderBy('v.window_start')->orderBy('v.id')->get()->getResultArray();

        $out = [];
        foreach ($visits as $v) {
            $isD = $v['target_type'] === 'doctor';
            $out[] = [
                'id' => (int) $v['id'], 'date' => $v['visit_date'], 'type' => $v['target_type'], 'status' => $v['status'],
                'party_id' => (int) ($isD ? $v['doctor_id'] : $v['chemist_id']),
                'name' => $isD ? $v['doctor_name'] : $v['chemist_name'], 'sub' => $isD ? $v['clinic_name'] : null,
                'area' => $isD ? $v['d_area'] : $v['c_area'], 'address' => $isD ? $v['d_address'] : $v['c_address'],
                'lat' => ($isD ? $v['d_lat'] : $v['c_lat']) !== null ? (float) ($isD ? $v['d_lat'] : $v['c_lat']) : null,
                'lng' => ($isD ? $v['d_lng'] : $v['c_lng']) !== null ? (float) ($isD ? $v['d_lng'] : $v['c_lng']) : null,
                'from' => $v['window_start'] ? substr($v['window_start'], 0, 5) : null, 'to' => $v['window_end'] ? substr($v['window_end'], 0, 5) : null,
                'result' => $v['result'], 'with_manager' => (int) $v['with_manager'], 'done_at' => $v['completed_at'],
            ];
        }

        // Recent valid punches: the device uses them for the repeat-call (duplicate) rule while offline.
        $recent = [];
        foreach ($db->table('visit_punches')->select('target_type, doctor_id, chemist_id, captured_at')->where('user_id', $me['id'])->where('is_duplicate', 0)->where('captured_at >=', date('Y-m-d H:i:s', time() - 6 * 3600))->get()->getResultArray() as $r) {
            $recent[] = ['type' => $r['target_type'], 'id' => (int) ($r['doctor_id'] ?: $r['chemist_id']), 'at' => strtotime($r['captured_at']) * 1000];
        }

        $hol = $db->table('holidays')->where('holiday_date', $today)->get()->getRowArray();

        return $this->response->setJSON([
            'now'      => time() * 1000,
            'today'    => $today,
            'user'     => ['id' => (int) $me['id'], 'name' => $me['name'], 'role' => $me['role']],
            'settings' => ['radius_m' => (int) setting_val('geofence_radius_m', 150), 'gap_min' => $gap, 'require_attendance' => (int) setting_val('require_attendance', 1)],
            'holiday'  => $hol['title'] ?? null,
            'attendance' => ['marked' => (bool) $att, 'marked_at' => $att['marked_at'] ?? null],
            'team'     => $team ? ['id' => (int) $team['id'], 'name' => $team['name'], 'lat' => $team['lat'] !== null ? (float) $team['lat'] : null, 'lng' => $team['lng'] !== null ? (float) $team['lng'] : null, 'radius_m' => (int) $team['radius_m'], 'label' => $team['location_label']] : null,
            'visits'   => $out,
            'recent'   => $recent,
            'doctors'  => $this->cityRows('doctors', $me['id']),
            'chemists' => $this->cityRows('chemists', $me['id']),
            'products' => array_map(static fn ($p) => ['id' => (int) $p['id'], 'name' => $p['name'], 'price' => ($p['tp'] === null || $p['tp'] === '') ? null : (float) $p['tp']], $db->table('products')->select('id, name, tp')->where('is_active', 1)->orderBy('name')->get()->getResultArray()),
        ]);
    }

    /** Active doctors or chemists in this user's city, for the offline plan. */
    private function cityRows(string $type, int $userId): array
    {
        $city = Hb::userCity($userId);
        if ($city === '') {
            return [];
        }
        if ($type === 'doctors') {
            $rows = db_connect()->table('doctors')->select('id, name, area')->where('status', 'active')->where('city', $city)->orderBy('name')->limit(3000)->get()->getResultArray();

            return array_map(static fn ($d) => ['id' => (int) $d['id'], 'name' => $d['name'], 'area' => $d['area']], $rows);
        }
        $rows = db_connect()->table('chemists')->select('id, shop_name, area')->where('status', 'active')->where('city', $city)->orderBy('shop_name')->limit(3000)->get()->getResultArray();

        return array_map(static fn ($d) => ['id' => (int) $d['id'], 'name' => $d['shop_name'], 'area' => $d['area']], $rows);
    }

    private function reply(bool $ok, string $status, string $message, array $extra = [])
    {
        return $this->response->setJSON(['ok' => $ok, 'status' => $status, 'message' => $message] + $extra);
    }

    /** One queued action from the device. ok=true means "done, remove it from the queue" (also for harmless duplicates). */
    public function push()
    {
        if ($this->request->getHeaderLine('X-HB-Sync') !== '1') {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'status' => 'rejected', 'message' => 'Bad request.']);
        }
        $p    = $this->request->getPost();
        $uid  = trim((string) ($p['uid'] ?? ''));
        $type = (string) ($p['type'] ?? '');
        if (! preg_match('/^[A-Za-z0-9_-]{8,64}$/', $uid) || ! in_array($type, ['attendance', 'punch', 'sale', 'party'], true)) {
            return $this->reply(false, 'rejected', 'Invalid request.');
        }
        $ms  = (int) ($p['captured_ms'] ?? 0);
        $ts  = $ms > 0 ? min((int) ($ms / 1000), time()) : time();
        $lat = is_numeric($p['lat'] ?? null) ? (float) $p['lat'] : null;
        $lng = is_numeric($p['lng'] ?? null) ? (float) $p['lng'] : null;

        return match ($type) {
            'attendance' => $this->attendance($uid, $ts, $lat, $lng),
            'punch'      => $this->punch($uid, $ts, $lat, $lng, $p),
            'party'      => $this->party($uid, $p),
            default      => $this->sale($uid, $ts, $p),
        };
    }

    private function attendance(string $uid, int $ts, ?float $lat, ?float $lng)
    {
        $db   = db_connect();
        $me   = current_user();
        $date = date('Y-m-d', $ts);

        if ($db->table('attendance')->where('client_uid', $uid)->countAllResults()) {
            return $this->reply(true, 'recorded', 'Attendance already saved.');
        }
        if ($row = $db->table('attendance')->where('user_id', $me['id'])->where('att_date', $date)->get()->getRowArray()) {
            return $this->reply(true, 'duplicate', 'Attendance for ' . date('d M', $ts) . ' was already marked at ' . date('H:i', strtotime($row['marked_at'])) . '.');
        }

        $u    = $db->table('users')->select('team_id')->where('id', $me['id'])->get()->getRowArray();
        $team = $u && $u['team_id'] ? $db->table('teams')->where('id', $u['team_id'])->where('is_active', 1)->get()->getRowArray() : null;
        // Without an attendance point there is nothing to verify against, so attendance is not accepted.
        if (! $team || $team['lat'] === null || $team['lng'] === null) {
            return $this->reply(false, 'rejected', 'Your attendance point is not set. Ask the admin to add you to a team with an attendance point.');
        }
        if ($lat === null || $lng === null) {
            return $this->reply(false, 'rejected', 'Your location was not captured, so attendance cannot be verified.');
        }
        $dist = distance_m($lat, $lng, (float) $team['lat'], (float) $team['lng']);
        if ($dist > (int) $team['radius_m']) {
            return $this->reply(false, 'rejected', 'Attendance rejected: you were ' . round($dist) . ' m from the team point (allowed ' . (int) $team['radius_m'] . ' m).');
        }
        $photo = Hb::saveImage($this->request->getFile('photo'), 'attendance');
        if (! $photo) {
            return $this->reply(false, 'rejected', 'A photo of yourself is required for attendance.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('attendance')->insert([
            'user_id' => $me['id'], 'team_id' => $team['id'], 'att_date' => $date, 'marked_at' => date('Y-m-d H:i:s', $ts),
            'lat' => $lat, 'lng' => $lng, 'distance_m' => $dist, 'photo' => $photo, 'client_uid' => $uid, 'synced_at' => $now, 'created_at' => $now,
        ]);
        audit('attendance', (int) $db->insertID(), 'marked');

        return $this->reply(true, 'recorded', 'Attendance saved for ' . date('d M, H:i', $ts) . '.');
    }

    private function punch(string $uid, int $ts, ?float $lat, ?float $lng, array $p)
    {
        $db = db_connect();
        $me = current_user();

        if ($db->table('visit_punches')->where('client_uid', $uid)->countAllResults()) {
            return $this->reply(true, 'recorded', 'Visit already saved.');
        }
        $v = $db->table('visits v')
            ->select('v.*, d.lat AS d_lat, d.lng AS d_lng, c.lat AS c_lat, c.lng AS c_lng, d.name AS doctor_name, c.shop_name AS chemist_name')
            ->join('doctors d', 'd.id = v.doctor_id', 'left')->join('chemists c', 'c.id = v.chemist_id', 'left')
            ->where('v.id', (int) ($p['visit_id'] ?? 0))->where('v.assigned_to', $me['id'])->get()->getRowArray();
        if (! $v) {
            return $this->reply(false, 'rejected', 'This visit is no longer assigned to you.');
        }
        $label = $v['doctor_name'] ?? $v['chemist_name'] ?? 'visit';
        $date  = date('Y-m-d', $ts);
        if (in_array($v['status'], ['cancelled', 'rejected', 'pending_approval'], true)) {
            return $this->reply(false, 'rejected', $label . ': this visit was ' . str_replace('_', ' ', $v['status']) . '.');
        }
        if ($v['visit_date'] !== $date) {
            return $this->reply(false, 'rejected', $label . ' was planned for ' . date('d M', strtotime($v['visit_date'])) . ', not ' . date('d M', $ts) . '.');
        }
        if ((int) setting_val('require_attendance', 1) && ! $db->table('attendance')->where('user_id', $me['id'])->where('att_date', $date)->countAllResults()) {
            return $this->reply(false, 'rejected', $label . ': attendance was not marked for ' . date('d M', $ts) . '. Mark attendance first.');
        }

        $isDoc = $v['target_type'] === 'doctor';
        $pLat  = $isDoc ? $v['d_lat'] : $v['c_lat'];
        $pLng  = $isDoc ? $v['d_lng'] : $v['c_lng'];
        $dist  = null;
        $radius = (int) setting_val('geofence_radius_m', 150);
        if ($pLat !== null && $pLng !== null) {
            if ($lat === null || $lng === null) {
                return $this->reply(false, 'rejected', $label . ': your location was not captured, so the visit cannot be verified.');
            }
            $dist = distance_m($lat, $lng, (float) $pLat, (float) $pLng);
            if ($dist > $radius) {
                return $this->reply(false, 'rejected', $label . ': you were ' . round($dist) . ' m away (allowed ' . $radius . ' m).');
            }
        }
        $photo = Hb::saveImage($this->request->getFile('photo'), 'punch');
        if (! $photo) {
            return $this->reply(false, 'rejected', $label . ': a photo is required to mark the visit.');
        }

        // Duplicate rule: another valid punch on the same party within the configured gap (default 10 min).
        $gap   = (int) setting_val('repeat_gap_min', 10) * 60;
        $col   = $isDoc ? 'doctor_id' : 'chemist_id';
        $other = $db->table('visit_punches')->where('user_id', $me['id'])->where($col, $v[$col])->where('is_duplicate', 0)
            ->where('captured_at >', date('Y-m-d H:i:s', $ts - $gap))->where('captured_at <', date('Y-m-d H:i:s', $ts + $gap))
            ->orderBy('captured_at')->get()->getRowArray();
        $dup = $other ?: null;
        if (! $dup && in_array($v['status'], ['checked_in', 'completed'], true)) {
            $dup = $db->table('visit_punches')->where('visit_id', $v['id'])->where('is_duplicate', 0)->orderBy('id')->get()->getRowArray() ?: ['id' => null];
        }

        $now = date('Y-m-d H:i:s');
        $at  = date('Y-m-d H:i:s', $ts);
        $result = mb_substr(trim((string) ($p['result'] ?? '')), 0, 255);
        $notes  = trim((string) ($p['notes'] ?? '')) ?: null;
        $withMgr = $me['role'] === 'field_user' && ($p['with_manager'] ?? '') === '1' ? 1 : 0;
        $db->table('visit_punches')->insert([
            'visit_id' => $v['id'], 'user_id' => $me['id'], 'target_type' => $v['target_type'], 'doctor_id' => $v['doctor_id'], 'chemist_id' => $v['chemist_id'],
            'captured_at' => $at, 'lat' => $lat, 'lng' => $lng, 'distance_m' => $dist, 'photo' => $photo, 'result' => $result ?: null, 'notes' => $notes, 'with_manager' => $withMgr,
            'is_duplicate' => $dup ? 1 : 0, 'duplicate_of' => $dup['id'] ?? null, 'client_uid' => $uid, 'synced_at' => $now, 'created_at' => $now,
        ]);
        $punchId = (int) $db->insertID();

        if ($dup) {
            audit('visit', (int) $v['id'], 'duplicate_punch', 'Within ' . ($gap / 60) . ' min of an earlier call');
            return $this->reply(true, 'duplicate', $label . ': marked as a duplicate call (repeat within ' . ($gap / 60) . ' minutes). It does not count.');
        }

        $db->table('visits')->where('id', $v['id'])->update([
            'status' => 'completed', 'checkin_at' => $at, 'completed_at' => $at, 'checkin_lat' => $lat, 'checkin_lng' => $lng, 'distance_m' => $dist,
            'photo_clinic' => $photo, 'result' => $result ?: null, 'notes' => $notes, 'with_manager' => $withMgr, 'exception_status' => 'none', 'updated_at' => $now,
        ]);
        audit('visit', (int) $v['id'], 'punched', 'punch #' . $punchId);

        return $this->reply(true, 'recorded', $label . ': visit saved.');
    }

    /** A new doctor or chemist entered on the device (with its two photos). */
    private function party(string $uid, array $p)
    {
        $type = (string) ($p['ptype'] ?? '');
        if (! isset(Parties::CFG[$type])) {
            return $this->reply(false, 'rejected', 'Invalid request.');
        }
        $c = Parties::CFG[$type];
        if (db_connect()->table($c['table'])->where('client_uid', $uid)->countAllResults()) {
            return $this->reply(true, 'recorded', $c['label'] . ' already saved.');
        }
        $files = [];
        foreach ($c['photos'] as $ph) {
            $files[$ph] = $this->request->getFile($ph);
        }
        $res = PartySpec::submitRequest($type, $p, $files, current_user(), $uid);

        return $this->reply($res['ok'], $res['ok'] ? 'recorded' : 'rejected', $res['message']);
    }

    private function sale(string $uid, int $ts, array $p)
    {
        $db = db_connect();
        $me = current_user();

        if ($db->table('invoices')->where('client_uid', $uid)->countAllResults()) {
            return $this->reply(true, 'recorded', 'Sale already saved.');
        }
        $doctor  = (int) ($p['doctor_id'] ?? 0) ?: null;
        $chemist = (int) ($p['chemist_id'] ?? 0) ?: null;
        if (($doctor === null) === ($chemist === null)) {
            return $this->reply(false, 'rejected', 'Choose a doctor or a chemist for the sale.');
        }
        $partyOk = $doctor
            ? $db->table('doctors')->where('id', $doctor)->where('status', 'active')->countAllResults()
            : $db->table('chemists')->where('id', $chemist)->where('status', 'active')->countAllResults();
        if (! $partyOk) {
            return $this->reply(false, 'rejected', 'That ' . ($doctor ? 'doctor' : 'chemist') . ' is not active any more.');
        }
        $items = json_decode((string) ($p['items'] ?? '[]'), true);
        $ids = $qtys = [];
        foreach ((array) $items as $it) {
            $ids[]  = (int) ($it['product_id'] ?? 0);
            $qtys[] = max(0, min(100000, (int) ($it['qty'] ?? 0)));
        }
        if (! array_filter($ids)) {
            return $this->reply(false, 'rejected', 'Add at least one medicine to the sale.');
        }
        $discount = Hb::discountPercent($p['discount'] ?? 0);
        if ($discount < 0) {
            return $this->reply(false, 'rejected', 'Discount must be a percent from 0 to 100.');
        }

        $visit = $db->table('visits')->where('assigned_to', $me['id'])->where('visit_date', date('Y-m-d', $ts))->where($doctor ? 'doctor_id' : 'chemist_id', $doctor ?: $chemist)->whereIn('status', ['checked_in', 'completed'])->orderBy('id', 'DESC')->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table('invoices')->insert([
            'visit_id' => $visit['id'] ?? null, 'field_user_id' => $me['id'], 'doctor_id' => $doctor, 'chemist_id' => $chemist,
            'status' => 'submitted', 'total' => 0, 'client_uid' => $uid, 'captured_at' => date('Y-m-d H:i:s', $ts),
            'remarks' => null, 'created_at' => date('Y-m-d H:i:s', $ts), 'updated_at' => $now,
        ]);
        $id = (int) $db->insertID();
        [$saved, $total] = Hb::saveItems($id, $ids, $qtys, null, $discount);
        if (! $saved) {
            $db->transRollback();
            return $this->reply(false, 'rejected', 'None of these medicines have a trade price (TP). Set TP on the product first.');
        }
        $no = 'INV-' . date('ym', $ts) . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
        $db->table('invoices')->where('id', $id)->update(['invoice_no' => $no]);
        $db->transComplete();
        \App\Libraries\Notify::role('sales_user', 'Invoice to verify', $no . ' from ' . $me['name'] . ' (' . money($total) . ')', 'admin/invoices/' . $id);
        Hb::logInvoice($id, 'submitted', null, ['total' => $total], 'Entered in the field app' . ($ts < time() - 120 ? ' (offline, synced later)' : ''));

        return $this->reply(true, 'recorded', 'Sale ' . $no . ' saved (' . money($total) . ').');
    }
}
