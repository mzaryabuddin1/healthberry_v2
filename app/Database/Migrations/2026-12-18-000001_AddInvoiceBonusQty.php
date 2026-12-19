<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Free bonus units on a sale line. Only qty is priced; bonus is shown as "10 + 1". */
class AddInvoiceBonusQty extends Migration
{
    public function up()
    {
        $this->forge->addColumn('invoice_items', [
            'bonus' => ['type' => 'INT', 'constraint' => 11, 'null' => false, 'default' => 0, 'after' => 'qty'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('invoice_items', 'bonus');
    }
}
