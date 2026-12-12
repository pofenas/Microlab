<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUsuarios extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'idUser' => [
                'type'           => 'INTEGER',
                'auto_increment' => true,
            ],
            'alias' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'null'       => false,
            ],
            'nombre' => [
                'type'       => 'VARCHAR',
                'constraint' => 256,
                'null'       => false,
            ],
            'telefono' => [
                'type'       => 'VARCHAR',
                'constraint' => 12,
                'null'       => false,
            ],
            'empresa' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => false,
            ],
            'idGrupo' => [
                'type' => 'INTEGER',
                'null' => false,
            ],
            'password' => [
                'type'       => 'CHAR',
                'constraint' => 32,
                'null'       => false,
            ],
        ]);
        $this->forge->addKey('idUser', true);
        $this->forge->createTable('usuarios');
    }

    public function down()
    {
        $this->forge->dropTable('usuarios');
    }
}