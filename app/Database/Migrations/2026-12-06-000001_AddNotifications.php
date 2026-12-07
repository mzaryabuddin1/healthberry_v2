<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** In-app notifications, and the approval flag for users created by a manager. */
class AddNotifications extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 191],
            'body'       => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'url'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_read'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'is_read']);
        $this->forge->createTable('notifications', true);

        $this->forge->addColumn('users', ['pending_approval' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => false, 'default' => 0]]);
    }

    public function down()
    {
        $this->forge->dropTable('notifications', true);
        $this->forge->dropColumn('users', 'pending_approval');
    }
}
