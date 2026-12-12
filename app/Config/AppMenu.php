<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Definición del menú lateral.
 *
 * Entrada simple:
 *   ['Etiqueta', '/ruta', 'PERMISO']
 *
 * Permiso vacío ('') → visible para todos los usuarios autenticados.
 *
 * Grupo (acordeón):
 *   [
 *     'Etiqueta del grupo',           // primer elemento: título del acordeón
 *     [                               // segundo elemento: array de entradas
 *       ['Subitem 1', '/ruta1', 'PERMISO_A'],
 *       ['Subitem 2', '/ruta2', 'PERMISO_B'],
 *     ]
 *   ]
 */
class AppMenu extends BaseConfig
{
    public array $menu = [

        ['Inicio',      '/',               ''],

        // Grupo: Grupo1
        [
            'Grupo1',
            [
                ['Accion1',    '/Accion1','permiso para accion1'],
                ['Accion2',    '/Accion2',''],
                ['Accion3',    '/Accion3',''],
            ]
        ],
        // Grupo: Grupo2
        [
            'Grupo2',
            [
                ['Accion1',    '/Accion1','permiso para accion1'],
                ['Accion2',    '/Accion2',''],
                ['Accion3',    '/Accion3',''],
            ]
        ],
        // Grupo: Administración
        [
            'Administración',
            [
                ['Usuarios',   'usuarios',    'administrar'],
                ['Grupos',     'grupos',      'administrar'],
                ['Permisos',   'permisos',    'administrar'],
            ]
        ],
    ];
}