<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialSeeder extends Seeder
{
    public function run()
    {
        $this->db->table('grupos')->insert([
            'nombre'  => 'Administradores',
            'idPadre' => null,
        ]);
        $idGrupo = $this->db->insertID();

        $this->db->table('permisos')->insert([
            'permiso' => 'administrar',
        ]);
        $idPermiso = $this->db->insertID();

        $this->db->table('relPG')->insert([
            'idGrupo'   => $idGrupo,
            'idPermiso' => $idPermiso,
        ]);

        $this->db->table('usuarios')->insert([
            'alias'    => 'admin',
            'nombre'   => 'Administrador',
            'telefono' => '',
            'empresa'  => '',
            'idGrupo'  => $idGrupo,
            'password' => md5('admin'),
        ]);
    }
}