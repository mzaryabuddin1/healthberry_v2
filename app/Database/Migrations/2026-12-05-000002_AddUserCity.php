<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserCity extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'city' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'after' => 'manager_id'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'city');
    }
}
