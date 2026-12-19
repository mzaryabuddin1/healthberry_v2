<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Products are priced by TP (trade price) and MRP only. The separate sale price is gone. */
class DropProductSalePrice extends Migration
{
    public function up()
    {
        $this->forge->dropColumn('products', 'sale_price');
    }

    public function down()
    {
        $this->forge->addColumn('products', [
            'sale_price' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => false, 'default' => 0],
        ]);
    }
}
