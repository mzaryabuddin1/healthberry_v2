<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/** Field rules the admin can tune: visit radius, duplicate-call window, default call target, weekly off and doctor / chemist approval. */
class Settings extends BaseController
{
    public function index()
    {
        $v = [];
        foreach (['geofence_radius_m' => 150, 'repeat_gap_min' => 10, 'visit_cooldown_min' => 10, 'daily_doctor_target' => 6, 'weekly_off' => 'Sun', 'party_approval' => '1'] as $k => $d) {
            $v[$k] = setting_val($k, $d);
        }

        return view('admin/settings', ['title' => 'Settings', 'v' => $v]);
    }

    public function save()
    {
        $p = $this->request->getPost();
        if (! $this->validateData($p, [
            'geofence_radius_m'   => 'required|is_natural_no_zero|greater_than_equal_to[20]|less_than_equal_to[5000]',
            'repeat_gap_min'      => 'required|is_natural|less_than_equal_to[1440]',
            'visit_cooldown_min'  => 'required|is_natural|less_than_equal_to[360]',
            'daily_doctor_target' => 'required|is_natural_no_zero|less_than_equal_to[100]',
        ], [
            'geofence_radius_m'   => ['greater_than_equal_to' => 'Visit radius must be 20 - 5000 metres.', 'less_than_equal_to' => 'Visit radius must be 20 - 5000 metres.'],
            'repeat_gap_min'      => ['less_than_equal_to' => 'Duplicate window can be 1440 minutes (24 h) at most.'],
            'visit_cooldown_min'  => ['less_than_equal_to' => 'Cool-down can be 360 minutes (6 h) at most.'],
        ])) {
            return redirect()->back()->withInput()->with('errors', array_values($this->validator->getErrors()));
        }
        $off = implode(',', array_values(array_intersect(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], (array) ($p['weekly_off'] ?? []))));
        $new = [
            'geofence_radius_m'   => (string) (int) $p['geofence_radius_m'],
            'repeat_gap_min'      => (string) (int) $p['repeat_gap_min'],
            'visit_cooldown_min'  => (string) (int) $p['visit_cooldown_min'],
            'daily_doctor_target' => (string) (int) $p['daily_doctor_target'],
            'weekly_off'          => $off,
            'party_approval'      => empty($p['party_approval']) ? '0' : '1',
        ];
        $db = db_connect();
        foreach ($new as $k => $val) {
            $exists = $db->table('settings')->where('skey', $k)->countAllResults();
            $exists ? $db->table('settings')->where('skey', $k)->update(['svalue' => $val]) : $db->table('settings')->insert(['skey' => $k, 'svalue' => $val]);
        }
        audit('settings', 0, 'updated', json_encode($new));

        return redirect()->back()->with('success', 'Settings saved. Devices pick them up the next time they sync.');
    }
}
