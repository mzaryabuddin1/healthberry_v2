<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run()
    {
        $now  = date('Y-m-d H:i:s');
        $hash = password_hash('password123', PASSWORD_DEFAULT);

        $this->db->table('settings')->ignore(true)->insertBatch([
            ['skey' => 'geofence_radius_m', 'svalue' => '150'],
            ['skey' => 'repeat_gap_min', 'svalue' => '10'],
            ['skey' => 'daily_doctor_target', 'svalue' => '6'],
            ['skey' => 'punch_window_before_min', 'svalue' => '60'],
            ['skey' => 'punch_window_after_min', 'svalue' => '120'],
        ]);

        if ($this->db->table('users')->countAllResults() > 0) {
            return;
        }

        $u = fn ($name, $login, $role, $mgr = null, $mobile = '') => [
            'name' => $name, 'login_id' => $login, 'role' => $role, 'manager_id' => $mgr,
            'mobile' => $mobile, 'email' => $login . '@healthberry.test', 'password_hash' => $hash,
            'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
        ];

        $this->db->table('users')->insert($u('Super Admin', 'admin', 'super_admin'));
        $this->db->table('users')->insert($u('Ali Manager', 'manager', 'manager', null, '0300-1111111'));
        $mgr = $this->db->insertID();
        $this->db->table('users')->insert($u('Usman Field', 'field', 'field_user', $mgr, '0300-2222222'));
        $this->db->table('users')->insert($u('Sana Sales', 'sales', 'sales_user', null, '0300-3333333'));

        $this->db->table('products')->insertBatch([
            ['name' => 'Berrycef 500', 'sku' => 'HB-001', 'pack' => '10 caps', 'strength' => '500mg', 'unit' => 'Box', 'sale_price' => 450, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Healvit-D', 'sku' => 'HB-002', 'pack' => '30 tabs', 'strength' => '1000IU', 'unit' => 'Bottle', 'sale_price' => 780, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Gastro-B Syrup', 'sku' => 'HB-003', 'pack' => '120ml', 'strength' => '-', 'unit' => 'Bottle', 'sale_price' => 320, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('gift_items')->insertBatch([
            ['name' => 'Pen set', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Desk calendar', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('doctors')->insert([
            'name' => 'Dr. Ayesha Khan', 'specialty' => 'General Physician', 'contact' => '0321-5550101',
            'clinic_name' => 'Shifa Clinic', 'address' => 'Block 5, Clifton', 'area' => 'Clifton',
            'lat' => 24.8138, 'lng' => 67.0300, 'status' => 'active', 'requested_by' => $mgr,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
