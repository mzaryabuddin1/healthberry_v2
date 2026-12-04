<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Gifts are issued to a field user, not to a doctor: the user keeps them in their own bag and picks the doctor
 * at handover time. What the user holds comes from the gift_stock_moves ledger.
 * gift_returns: units a field user says they are giving back, until the admin confirms them.
 */
class AddGiftReturns extends Migration
{
    public function up()
    {
        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true];

        $this->db->query('ALTER TABLE gift_requests MODIFY doctor_id INT UNSIGNED NULL');
        $this->forge->addColumn('gift_stock_moves', ['visit_id' => $id + ['null' => true]]);

        $this->forge->addField([
            'id'            => $id + ['auto_increment' => true],
            'field_user_id' => $id,
            'gift_item_id'  => $id,
            'qty'           => $id,
            'note'          => ['type' => 'TEXT', 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['waiting', 'received', 'declined', 'withdrawn'], 'default' => 'waiting'],
            'reason'        => ['type' => 'TEXT', 'null' => true],
            'decided_by'    => $id + ['null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['field_user_id', 'gift_item_id']);
        $this->forge->addKey('status');
        $this->forge->createTable('gift_returns', true);
    }

    public function down()
    {
        $this->forge->dropTable('gift_returns', true);
        $this->forge->dropColumn('gift_stock_moves', 'visit_id');
        $this->db->query('UPDATE gift_requests SET doctor_id = 0 WHERE doctor_id IS NULL');
        $this->db->query('ALTER TABLE gift_requests MODIFY doctor_id INT UNSIGNED NOT NULL');
    }
}
