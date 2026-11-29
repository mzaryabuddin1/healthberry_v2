<?php

namespace App\Database\Migrations;

use App\Libraries\PkCities;
use CodeIgniter\Database\Migration;

/**
 * Cities, doctor products, teams + attendance, holidays, doctor merge, offline-sync tables.
 */
class AddTeamsAttendanceOffline extends Migration
{
    private function int(bool $null = true): array
    {
        return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $null];
    }

    private function id(): array
    {
        return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
    }

    private function str(int $len = 191, bool $null = true): array
    {
        return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => $null];
    }

    private function dec(int $p, int $s): array
    {
        return ['type' => 'DECIMAL', 'constraint' => "$p,$s", 'null' => true];
    }

    private function dt(): array
    {
        return ['type' => 'DATETIME', 'null' => true];
    }

    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // ---- Cities (imported below)
        $this->forge->addField(['id' => $this->id(), 'name' => $this->str(120, false), 'province' => $this->str(80)]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('cities', true);
        $this->db->query('ALTER TABLE cities ADD UNIQUE KEY cities_name_unique (name)');
        $rows = [];
        foreach (PkCities::DATA as $province => $list) {
            foreach ($list as $name) {
                $rows[$name] = ['name' => $name, 'province' => $province];
            }
        }
        ksort($rows);
        $this->db->table('cities')->insertBatch(array_values($rows));

        // ---- Products a doctor prescribes / is interested in (optional)
        $this->forge->addField(['doctor_id' => $this->int(false), 'product_id' => $this->int(false)]);
        $this->forge->addKey(['doctor_id', 'product_id'], true);
        $this->forge->addKey('product_id');
        $this->forge->createTable('doctor_products', true);

        // ---- Doctor merge
        $this->forge->addColumn('doctors', [
            'merged_into' => $this->int(),
            'merged_at'   => $this->dt(),
        ]);

        // ---- Teams (one user in one team) with an attendance point
        $this->forge->addField([
            'id' => $this->id(), 'name' => $this->str(120, false), 'manager_id' => $this->int(),
            'lat' => $this->dec(10, 7), 'lng' => $this->dec(10, 7),
            'radius_m' => ['type' => 'INT', 'constraint' => 6, 'unsigned' => true, 'default' => 100],
            'location_label' => $this->str(191),
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->dt(), 'updated_at' => $this->dt(),
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('teams', true);
        $this->forge->addColumn('users', ['team_id' => $this->int()]);
        $this->db->query('ALTER TABLE users ADD KEY users_team_id (team_id)');

        // ---- Daily attendance (one per user per day) with a selfie
        $this->forge->addField([
            'id' => $this->id(), 'user_id' => $this->int(false), 'team_id' => $this->int(),
            'att_date' => ['type' => 'DATE', 'null' => false],
            'marked_at' => ['type' => 'DATETIME', 'null' => false],
            'lat' => $this->dec(10, 7), 'lng' => $this->dec(10, 7), 'distance_m' => $this->dec(10, 1),
            'photo' => $this->str(255), 'client_uid' => $this->str(64), 'synced_at' => $this->dt(),
            'created_at' => $this->dt(),
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('attendance', true);
        $this->db->query('ALTER TABLE attendance ADD UNIQUE KEY att_user_day (user_id, att_date)');
        $this->db->query('ALTER TABLE attendance ADD UNIQUE KEY att_client_uid (client_uid)');
        $this->db->query('ALTER TABLE attendance ADD KEY att_date_idx (att_date)');

        // ---- Holidays
        $this->forge->addField(['id' => $this->id(), 'holiday_date' => ['type' => 'DATE', 'null' => false], 'title' => $this->str(150, false), 'created_at' => $this->dt()]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('holidays', true);
        $this->db->query('ALTER TABLE holidays ADD UNIQUE KEY holiday_date_unique (holiday_date)');

        // ---- Visit punches (every punch that reached the server, incl. duplicates)
        $this->forge->addField([
            'id' => $this->id(), 'visit_id' => $this->int(), 'user_id' => $this->int(false),
            'target_type' => ['type' => 'ENUM', 'constraint' => ['doctor', 'chemist'], 'default' => 'doctor'],
            'doctor_id' => $this->int(), 'chemist_id' => $this->int(),
            'captured_at' => ['type' => 'DATETIME', 'null' => false],
            'lat' => $this->dec(10, 7), 'lng' => $this->dec(10, 7), 'distance_m' => $this->dec(10, 1),
            'photo' => $this->str(255), 'result' => $this->str(255),
            'notes' => ['type' => 'TEXT', 'null' => true],
            'is_duplicate' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'duplicate_of' => $this->int(),
            'client_uid' => $this->str(64), 'synced_at' => $this->dt(), 'created_at' => $this->dt(),
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('visit_punches', true);
        $this->db->query('ALTER TABLE visit_punches ADD UNIQUE KEY punch_client_uid (client_uid)');
        $this->db->query('ALTER TABLE visit_punches ADD KEY punch_visit (visit_id)');
        $this->db->query('ALTER TABLE visit_punches ADD KEY punch_user_time (user_id, captured_at)');

        // ---- Offline sales: idempotency key on invoices
        $this->forge->addColumn('invoices', ['client_uid' => $this->str(64), 'captured_at' => $this->dt()]);
        $this->db->query('ALTER TABLE invoices ADD UNIQUE KEY invoice_client_uid (client_uid)');

        // ---- New settings (never overwrite an existing value)
        $this->db->table('settings')->ignore(true)->insertBatch([
            ['skey' => 'require_attendance', 'svalue' => '1'],
            ['skey' => 'weekly_off', 'svalue' => 'Sun'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('invoices', ['client_uid', 'captured_at']);
        foreach (['visit_punches', 'holidays', 'attendance', 'teams', 'doctor_products', 'cities'] as $t) {
            $this->forge->dropTable($t, true);
        }
        $this->forge->dropColumn('users', 'team_id');
        $this->forge->dropColumn('doctors', ['merged_into', 'merged_at']);
    }
}
