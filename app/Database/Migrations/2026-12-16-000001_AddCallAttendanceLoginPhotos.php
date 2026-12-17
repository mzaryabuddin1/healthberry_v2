<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Attendance from daily doctor calls, sign-in photos and a product attachment. */
class AddCallAttendanceLoginPhotos extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'daily_call_target' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 6],
        ]);
        // Rows that exist already were marked at the team point ("location") and stay present.
        $this->forge->addColumn('attendance', [
            'status'    => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'present'],
            'source'    => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'location'],
            'calls'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'target'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'note'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'marked_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addColumn('products', [
            'attachment'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'attachment_name' => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true],
        ]);
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'photo'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'created_at']);
        $this->forge->createTable('login_photos', true);

        $this->db->table('settings')->where('skey', 'require_attendance')->delete();
    }

    public function down()
    {
        $this->forge->dropTable('login_photos', true);
        $this->forge->dropColumn('products', ['attachment', 'attachment_name']);
        $this->forge->dropColumn('attendance', ['status', 'source', 'calls', 'target', 'note', 'marked_by']);
        $this->forge->dropColumn('users', 'daily_call_target');
    }
}
