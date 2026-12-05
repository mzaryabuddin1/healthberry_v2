<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** A doctor may point at one chemist. The chemist record itself stays independent. */
class AddDoctorChemist extends Migration
{
    public function up()
    {
        $this->forge->addColumn('doctors', [
            'chemist_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'area'],
        ]);
        $this->db->query('ALTER TABLE doctors ADD KEY doctors_chemist_id (chemist_id)');
    }

    public function down()
    {
        $this->forge->dropColumn('doctors', 'chemist_id');
    }
}
