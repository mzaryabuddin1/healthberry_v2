<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductCatalogue extends Migration
{
    public function up()
    {
        $this->forge->addColumn('products', [
            'mrp'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true, 'after' => 'sale_price'],
            'tp'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true, 'after' => 'mrp'],
            'image'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'leaflet' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('products', ['mrp', 'tp', 'image', 'leaflet']);
    }
}
