<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Forge;
use CodeIgniter\Database\Migration;

class CreateHealthberryTables extends Migration
{
    private function ts(): array
    {
        return [
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];
    }

    private function make(string $table, array $fields, array $keys = [], bool $ts = true): void
    {
        $this->forge->addField(array_merge(
            ['id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true]],
            $fields,
            $ts ? $this->ts() : []
        ));
        $this->forge->addKey('id', true);
        foreach ($keys as $k) {
            $this->forge->addKey($k);
        }
        $this->forge->createTable($table, true);
    }

    private function int(bool $null = true): array
    {
        return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $null];
    }

    private function str(int $len = 191, bool $null = true): array
    {
        return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => $null];
    }

    private function dec(int $p = 12, int $s = 2, bool $null = true): array
    {
        return ['type' => 'DECIMAL', 'constraint' => "$p,$s", 'null' => $null];
    }

    public function up()
    {
        // ---- Users
        $this->make('users', [
            'name'          => $this->str(150, false),
            'mobile'        => $this->str(30),
            'email'         => $this->str(150),
            'login_id'      => $this->str(100, false),
            'password_hash' => $this->str(255, false),
            'role'          => ['type' => 'ENUM', 'constraint' => ['super_admin', 'manager', 'field_user', 'sales_user'], 'default' => 'field_user'],
            'manager_id'    => $this->int(),
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ], ['role', 'manager_id']);
        $this->db->query('ALTER TABLE users ADD UNIQUE KEY users_login_id_unique (login_id)');

        // ---- Doctors (approval flow: draft -> manager_review -> super_admin_review -> active)
        $statuses = ['draft', 'manager_review', 'super_admin_review', 'active', 'returned', 'rejected', 'inactive'];
        $this->make('doctors', [
            'name'             => $this->str(150, false),
            'specialty'        => $this->str(120),
            'contact'          => $this->str(40),
            'clinic_name'      => $this->str(150),
            'address'          => ['type' => 'TEXT', 'null' => true],
            'area'             => $this->str(120),
            'lat'              => $this->dec(10, 7),
            'lng'              => $this->dec(10, 7),
            'nameplate_photo'  => $this->str(255),
            'clinic_photo'     => $this->str(255),
            'status'           => ['type' => 'ENUM', 'constraint' => $statuses, 'default' => 'draft'],
            'requested_by'     => $this->int(),
            'manager_by'       => $this->int(),
            'approved_by'      => $this->int(),
            'return_reason'    => ['type' => 'TEXT', 'null' => true],
        ], ['status', 'requested_by', 'area']);

        // ---- Chemists (separate list, same approval flow)
        $this->make('chemists', [
            'shop_name'        => $this->str(150, false),
            'owner_name'       => $this->str(150),
            'contact'          => $this->str(40),
            'phone'            => $this->str(40),
            'address'          => ['type' => 'TEXT', 'null' => true],
            'area'             => $this->str(120),
            'lat'              => $this->dec(10, 7),
            'lng'              => $this->dec(10, 7),
            'nameplate_photo'  => $this->str(255),
            'shop_photo'       => $this->str(255),
            'status'           => ['type' => 'ENUM', 'constraint' => $statuses, 'default' => 'draft'],
            'requested_by'     => $this->int(),
            'manager_by'       => $this->int(),
            'approved_by'      => $this->int(),
            'return_reason'    => ['type' => 'TEXT', 'null' => true],
        ], ['status', 'requested_by', 'area']);

        // ---- Products
        $this->make('products', [
            'name'       => $this->str(150, false),
            'sku'        => $this->str(60, false),
            'pack'       => $this->str(60),
            'strength'   => $this->str(60),
            'unit'       => $this->str(30),
            'sale_price' => $this->dec(12, 2, false),
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->db->query('ALTER TABLE products ADD UNIQUE KEY products_sku_unique (sku)');

        // ---- Visits
        $this->make('visits', [
            'assigned_to'    => $this->int(false),
            'created_by'     => $this->int(false),
            'is_self_plan'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'target_type'    => ['type' => 'ENUM', 'constraint' => ['doctor', 'chemist'], 'default' => 'doctor'],
            'doctor_id'      => $this->int(),
            'chemist_id'     => $this->int(),
            'visit_date'     => ['type' => 'DATE', 'null' => false],
            'window_start'   => ['type' => 'TIME', 'null' => true],
            'window_end'     => ['type' => 'TIME', 'null' => true],
            'status'         => ['type' => 'ENUM', 'constraint' => ['pending_approval', 'planned', 'checked_in', 'completed', 'missed', 'cancelled', 'rejected'], 'default' => 'planned'],
            'approved_by'    => $this->int(),
            'reject_reason'  => ['type' => 'TEXT', 'null' => true],
            'checkin_at'     => ['type' => 'DATETIME', 'null' => true],
            'checkin_lat'    => $this->dec(10, 7),
            'checkin_lng'    => $this->dec(10, 7),
            'distance_m'     => $this->dec(10, 1),
            'photo_nameplate' => $this->str(255),
            'photo_clinic'   => $this->str(255),
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'result'         => $this->str(255),
            'completed_at'   => ['type' => 'DATETIME', 'null' => true],
            'exception_reason' => ['type' => 'TEXT', 'null' => true],
            'exception_status' => ['type' => 'ENUM', 'constraint' => ['none', 'pending', 'approved', 'rejected'], 'default' => 'none'],
        ], ['assigned_to', 'visit_date', 'status', 'doctor_id', 'chemist_id']);

        // ---- Invoices
        $this->make('invoices', [
            'invoice_no'    => $this->str(40),
            'visit_id'      => $this->int(),
            'field_user_id' => $this->int(false),
            'doctor_id'     => $this->int(),
            'chemist_id'    => $this->int(),
            'status'        => ['type' => 'ENUM', 'constraint' => ['draft', 'submitted', 'verified', 'returned', 'approved', 'rejected'], 'default' => 'draft'],
            'total'         => $this->dec(14, 2, false),
            'sales_user_id' => $this->int(),
            'approved_by'   => $this->int(),
            'remarks'       => ['type' => 'TEXT', 'null' => true],
            'approved_at'   => ['type' => 'DATETIME', 'null' => true],
        ], ['field_user_id', 'status', 'visit_id']);

        $this->make('invoice_items', [
            'invoice_id' => $this->int(false),
            'product_id' => $this->int(false),
            'qty'        => $this->int(false),
            'unit_price' => $this->dec(12, 2, false),
            'line_total' => $this->dec(14, 2, false),
        ], ['invoice_id'], false);

        $this->make('invoice_history', [
            'invoice_id' => $this->int(false),
            'actor_id'   => $this->int(),
            'action'     => $this->str(60, false),
            'old_data'   => ['type' => 'TEXT', 'null' => true],
            'new_data'   => ['type' => 'TEXT', 'null' => true],
            'reason'     => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ], ['invoice_id'], false);

        // ---- Targets
        $this->make('targets', [
            'user_id'      => $this->int(false),
            'period_start' => ['type' => 'DATE', 'null' => false],
            'period_end'   => ['type' => 'DATE', 'null' => false],
            'amount'       => $this->dec(14, 2, false),
            'set_by'       => $this->int(false),
        ], ['user_id', 'period_start']);

        // ---- Gifts
        $this->make('gift_items', [
            'name'      => $this->str(150, false),
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);

        $this->make('gift_requests', [
            'doctor_id'     => $this->int(false),
            'field_user_id' => $this->int(false),
            'gift_item_id'  => $this->int(false),
            'qty'           => $this->int(false),
            'expected_date' => ['type' => 'DATE', 'null' => true],
            'visit_id'      => $this->int(),
            'status'        => ['type' => 'ENUM', 'constraint' => ['requested', 'assigned', 'given', 'not_given', 'cancelled'], 'default' => 'requested'],
            'requested_by'  => $this->int(false),
            'given_at'      => ['type' => 'DATETIME', 'null' => true],
            'given_qty'     => $this->int(),
            'handover_note' => ['type' => 'TEXT', 'null' => true],
            'reason'        => ['type' => 'TEXT', 'null' => true],
        ], ['field_user_id', 'doctor_id', 'status']);

        // ---- Audit log + settings
        $this->make('audit_logs', [
            'actor_id'   => $this->int(),
            'entity'     => $this->str(60, false),
            'entity_id'  => $this->int(false),
            'action'     => $this->str(80, false),
            'reason'     => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ], ['entity', 'entity_id'], false);

        $this->forge->addField([
            'skey'   => $this->str(80, false),
            'svalue' => $this->str(255),
        ]);
        $this->forge->addKey('skey', true);
        $this->forge->createTable('settings', true);
    }

    public function down()
    {
        foreach (['settings', 'audit_logs', 'gift_requests', 'gift_items', 'targets', 'invoice_history', 'invoice_items', 'invoices', 'visits', 'products', 'chemists', 'doctors', 'users'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
