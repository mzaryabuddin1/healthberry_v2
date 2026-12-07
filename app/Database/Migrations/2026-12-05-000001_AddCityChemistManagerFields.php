<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * User city, doctor chemist + patients per day, "with manager" on calls, and a device uid
 * so a doctor / chemist saved offline is never created twice.
 */
class AddCityChemistManagerFields extends Migration
{
    public function up()
    {
        $uid  = ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true];
        $flag = ['type' => 'TINYINT', 'constraint' => 1, 'null' => false, 'default' => 0];

        $this->forge->addColumn('users', ['city' => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true]]);
        $this->forge->addColumn('doctors', [
            'chemist_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'patients_per_day' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'client_uid'       => $uid,
        ]);
        $this->forge->addColumn('chemists', ['client_uid' => $uid]);
        $this->forge->addColumn('visit_punches', ['with_manager' => $flag]);
        $this->forge->addColumn('visits', ['with_manager' => $flag]);

        $this->db->query('ALTER TABLE ' . $this->db->prefixTable('doctors') . ' ADD UNIQUE KEY doctors_client_uid (client_uid)');
        $this->db->query('ALTER TABLE ' . $this->db->prefixTable('chemists') . ' ADD UNIQUE KEY chemists_client_uid (client_uid)');
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'city');
        $this->forge->dropColumn('doctors', ['chemist_id', 'patients_per_day', 'client_uid']);
        $this->forge->dropColumn('chemists', 'client_uid');
        $this->forge->dropColumn('visit_punches', 'with_manager');
        $this->forge->dropColumn('visits', 'with_manager');
    }
}
