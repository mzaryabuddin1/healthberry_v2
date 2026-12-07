<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Invoice-level discount percent. The sale amount is trade price (TP) after this discount. */
class AddInvoiceDiscount extends Migration
{
    public function up()
    {
        $this->forge->addColumn('invoices', [
            'discount' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => false, 'default' => 0, 'after' => 'total'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('invoices', 'discount');
    }
}
