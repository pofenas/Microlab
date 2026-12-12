<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRelPG extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INTEGER',
                'auto_increment' => true,
            ],
            'idGrupo' => [
                'type' => 'INTEGER',
                'null' => false,
            ],
            'idPermiso' => [
                'type' => 'INTEGER',
                'null' => false,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('idGrupo', 'grupos', 'idGrupo', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('idPermiso', 'permisos', 'idPermiso', 'CASCADE', 'CASCADE');
        $this->forge->createTable('relPG');
    }

    public function down()
    {
        $this->forge->dropTable('relPG');
    }
}