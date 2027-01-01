<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Doctor "activity" (yes / no) and the cool-down between two visit marks. */
class AddDoctorActivityCooldown extends Migration
{
    public function up()
    {
        $this->forge->addColumn('doctors', [
            'activity' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => false, 'default' => 1],
        ]);
        $this->db->query('ALTER TABLE doctors ADD KEY doctors_activity (activity)');
        $this->db->table('settings')->ignore(true)->insert(['skey' => 'visit_cooldown_min', 'svalue' => '10']);
    }

    public function down()
    {
        $this->forge->dropColumn('doctors', 'activity');
        $this->db->table('settings')->where('skey', 'visit_cooldown_min')->delete();
    }
}
