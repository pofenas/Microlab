<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateGrupos extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'idGrupo' => [
                'type'           => 'INTEGER',
                'auto_increment' => true,
            ],
            'nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => false,
            ],
            'idPadre' => [
                'type' => 'INTEGER',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('idGrupo', true);
        $this->forge->createTable('grupos');
    }

    public function down()
    {
        $this->forge->dropTable('grupos');
    }
}