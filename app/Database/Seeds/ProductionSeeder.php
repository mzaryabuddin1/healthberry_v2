<?php

namespace App\Database\Seeds;

use App\Libraries\PkCities;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * First-time data for a live site: settings, cities of Pakistan and one Super Admin.
 * No demo users, products or doctors. Safe to run again: existing rows are left alone.
 *
 *   php spark migrate
 *   php spark db:seed ProductionSeeder
 */
class ProductionSeeder extends Seeder
{
    public function run()
    {
        $this->settings();
        $this->cities();
        $this->admin();
    }

    private function settings(): void
    {
        $defaults = [
            'geofence_radius_m'       => '150',
            'repeat_gap_min'          => '10',
            'daily_doctor_target'     => '6',
            'punch_window_before_min' => '60',
            'punch_window_after_min'  => '120',
            'weekly_off'              => 'Sun',
        ];

        foreach ($defaults as $key => $value) {
            $this->db->table('settings')->ignore(true)->insert(['skey' => $key, 'svalue' => $value]);
        }
    }

    /** The migration already imports these; this restores any that are missing. */
    private function cities(): void
    {
        $rows = [];
        foreach (PkCities::DATA as $province => $list) {
            foreach ($list as $name) {
                $rows[$name] = ['name' => $name, 'province' => $province];
            }
        }
        ksort($rows);
        $this->db->table('cities')->ignore(true)->insertBatch(array_values($rows));
    }

    /** The password is made up here and shown once, so it is never stored in the code. */
    private function admin(): void
    {
        $users = $this->db->table('users');

        if ($users->where('role', 'super_admin')->countAllResults() > 0 || $users->where('login_id', 'admin')->countAllResults() > 0) {
            CLI::write('An admin account already exists, so none was created.', 'yellow');

            return;
        }

        $password = $this->password();
        $now      = date('Y-m-d H:i:s');

        $users->insert([
            'name'          => 'Super Admin',
            'login_id'      => 'admin',
            'role'          => 'super_admin',
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        CLI::newLine();
        CLI::write('Super Admin created. Save this password now, it is not shown again.', 'green');
        CLI::write('  Login ID: admin');
        CLI::write('  Password: ' . $password);
        CLI::newLine();
    }

    /** 20 random characters with at least one of each kind; look-alikes (0/O, 1/l/I) left out. */
    private function password(int $length = 20): string
    {
        $sets  = ['abcdefghijkmnpqrstuvwxyz', 'ABCDEFGHJKLMNPQRSTUVWXYZ', '23456789', '!@#%*-_=+?'];
        $all   = implode('', $sets);
        $chars = array_map(static fn ($set) => $set[random_int(0, strlen($set) - 1)], $sets);

        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Fisher-Yates with a secure source, so the first four are not always in the same order.
        for ($i = $length - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
