<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePermisos extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'idPermiso' => [
                'type'           => 'INTEGER',
                'auto_increment' => true,
            ],
            'permiso' => [
                'type'       => 'CHAR',
                'constraint' => 20,
                'null'       => false,
            ],
        ]);
        $this->forge->addKey('idPermiso', true);
        $this->forge->createTable('permisos');
    }

    public function down()
    {
        $this->forge->dropTable('permisos');
    }
}