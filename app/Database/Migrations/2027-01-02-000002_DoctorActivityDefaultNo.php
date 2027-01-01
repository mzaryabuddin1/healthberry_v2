<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Activity starts as No. Nobody had chosen a value yet, so every doctor added so far becomes No too. */
class DoctorActivityDefaultNo extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE doctors ALTER COLUMN activity SET DEFAULT 0');
        $this->db->table('doctors')->update(['activity' => 0]);
    }

    public function down()
    {
        $this->db->query('ALTER TABLE doctors ALTER COLUMN activity SET DEFAULT 1');
    }
}
