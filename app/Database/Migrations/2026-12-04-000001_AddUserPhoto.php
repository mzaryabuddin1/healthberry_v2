<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Profile photo of a user (relative path under public/). */
class AddUserPhoto extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', ['photo' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'photo');
    }
}
