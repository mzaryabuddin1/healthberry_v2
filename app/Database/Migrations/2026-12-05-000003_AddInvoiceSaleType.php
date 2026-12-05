<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** A sale is either a doctor sale or a street (chemist) sale. Never both. */
class AddInvoiceSaleType extends Migration
{
    public function up()
    {
        $this->forge->addColumn('invoices', [
            'sale_type' => ['type' => 'ENUM', 'constraint' => ['doctor', 'street'], 'default' => 'doctor', 'null' => false, 'after' => 'chemist_id'],
        ]);
        $this->db->query("UPDATE invoices SET sale_type = 'street' WHERE chemist_id IS NOT NULL AND (doctor_id IS NULL OR doctor_id = 0)");
        $this->db->query("UPDATE invoices SET doctor_id = NULL WHERE sale_type = 'street'");
        $this->db->query("UPDATE invoices SET chemist_id = NULL WHERE sale_type = 'doctor'");
    }

    public function down()
    {
        $this->forge->dropColumn('invoices', 'sale_type');
    }
}
