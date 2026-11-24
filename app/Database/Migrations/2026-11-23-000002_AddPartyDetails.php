<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPartyDetails extends Migration
{
    public function up()
    {
        $this->forge->addColumn('doctors', [
            'other_specialities' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'specialty'],
            'qualification'      => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true],
            'experience_years'   => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true],
            'email'              => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'city'               => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'clinic_days'        => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'morning_from'       => ['type' => 'TIME', 'null' => true],
            'morning_to'         => ['type' => 'TIME', 'null' => true],
            'evening_from'       => ['type' => 'TIME', 'null' => true],
            'evening_to'         => ['type' => 'TIME', 'null' => true],
            'notes'              => ['type' => 'TEXT', 'null' => true],
        ]);

        $this->forge->addColumn('chemists', [
            'email'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'city'      => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'open_days' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'open_from' => ['type' => 'TIME', 'null' => true],
            'open_to'   => ['type' => 'TIME', 'null' => true],
            'notes'     => ['type' => 'TEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('doctors', ['other_specialities', 'qualification', 'experience_years', 'email', 'city', 'clinic_days', 'morning_from', 'morning_to', 'evening_from', 'evening_to', 'notes']);
        $this->forge->dropColumn('chemists', ['email', 'city', 'open_days', 'open_from', 'open_to', 'notes']);
    }
}
