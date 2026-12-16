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

        // Pacientes: introducir, consultar, recuperar, editar filiaciones
        [
            'Pacientes',
            [
                ['Introducción',    '/Inpac',         'Introducir'],    // introduccion standard (en el laboratorio)
                ['Accion2',         '/Accion2',''],
                ['Accion3',         '/Accion3',''],
            ]
        ],
        // Resultados: Hojas de trabajo, introd. por pruebas, pacientes, por hojas. Validar
        [
            'Resultados',
            [
                ['Accion1',    '/Accion1','Resultados'],
                ['Accion2',    '/Accion2','Resultados'],
                ['Accion3',    '/Accion3','Resultados'],
            ]
        ],
        // Configuración: ficheros maestros
        [
            'Configuración',
            [
                ['Áreas',                       '/Areas',           'Configurar'],
                ['Pruebas',                     '/Pruebas',         'Configurar'],
                ['Compañías/clínicas',          '/Cias',            'Configurar'],
                ['Especies',                    '/Especies',        'Configurar'],
                ['Perfiles',    '/Accion3',''],
            ]
        ],
        // Grupo: Administración
        [
            'Administración',
            [
                ['Usuarios',   'usuarios',    'Administrar'],
                ['Grupos',     'grupos',      'Administrar'],
                ['Permisos',   'permisos',    'Administrar'],
            ]
        ],
    ];
}