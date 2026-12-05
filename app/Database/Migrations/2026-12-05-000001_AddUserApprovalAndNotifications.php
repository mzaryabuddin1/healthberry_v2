<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserApprovalAndNotifications extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'approval_status' => ['type' => 'ENUM', 'constraint' => ['pending', 'live', 'rejected'], 'default' => 'live', 'after' => 'is_active'],
            'requested_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'approval_status'],
            'approved_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'requested_by'],
            'approved_at'     => ['type' => 'DATETIME', 'null' => true, 'after' => 'approved_by'],
            'reject_reason'   => ['type' => 'TEXT', 'null' => true, 'after' => 'approved_at'],
        ]);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'actor_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'type'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 160],
            'body'       => ['type' => 'TEXT', 'null' => true],
            'link'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'entity'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'entity_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'is_read'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'read_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey(['user_id', 'is_read']);
        $this->forge->createTable('notifications', true);
    }

    public function down()
    {
        $this->forge->dropTable('notifications', true);
        $this->forge->dropColumn('users', ['approval_status', 'requested_by', 'approved_by', 'approved_at', 'reject_reason']);
    }
}
