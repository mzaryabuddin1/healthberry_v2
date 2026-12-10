<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Leave applications of field users and managers. */
class AddLeaves extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'type'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'from_date'     => ['type' => 'DATE'],
            'to_date'       => ['type' => 'DATE'],
            'reason'        => ['type' => 'VARCHAR', 'constraint' => 500],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'decided_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'decided_at'    => ['type' => 'DATETIME', 'null' => true],
            'decision_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'status']);
        $this->forge->addKey(['from_date', 'to_date']);
        $this->forge->createTable('leaves', true);
    }

    public function down()
    {
        $this->forge->dropTable('leaves', true);
    }
}
