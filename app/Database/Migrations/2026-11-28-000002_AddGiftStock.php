<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Gift inventory: every stock movement is one row in gift_stock_moves, so the balance
 * and "where did the gifts go" log are always derived from the same source of truth.
 */
class AddGiftStock extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'gift_item_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // stock_in: admin adds stock | allocate: stock leaves the store for a field user
            // given: field user handed it to a doctor | returned: unused stock goes back to the store
            // written_off: damaged / lost (removed from the store)
            'type'          => ['type' => 'ENUM', 'constraint' => ['stock_in', 'allocate', 'given', 'returned', 'written_off']],
            'qty'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'field_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'doctor_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'request_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'note'          => ['type' => 'TEXT', 'null' => true],
            'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        foreach (['gift_item_id', 'type', 'field_user_id', 'doctor_id', 'request_id', 'created_at'] as $k) {
            $this->forge->addKey($k);
        }
        $this->forge->createTable('gift_stock_moves', true);

        $this->forge->addColumn('gift_requests', [
            'request_note' => ['type' => 'TEXT', 'null' => true],
            'approved_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'approved_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->db->query("ALTER TABLE gift_requests MODIFY status ENUM('requested','assigned','given','not_given','cancelled','rejected') NOT NULL DEFAULT 'requested'");
    }

    public function down()
    {
        $this->db->query("UPDATE gift_requests SET status = 'cancelled' WHERE status = 'rejected'");
        $this->db->query("ALTER TABLE gift_requests MODIFY status ENUM('requested','assigned','given','not_given','cancelled') NOT NULL DEFAULT 'requested'");
        $this->forge->dropColumn('gift_requests', ['request_note', 'approved_by', 'approved_at']);
        $this->forge->dropTable('gift_stock_moves', true);
    }
}
