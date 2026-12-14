<?php

namespace App\Models;

class PruebaModelCrud extends CrudModel
{
    protected $table      = 'pruebas';
    protected $primaryKey = 'id_prueba';

    protected $allowedFields = [
        'id_area',
        'copru',
        'codigoalfa',
        'desglose',
        'nombre',
        'desgloses',
        'unidades',
        'tipo',
        'clase',
        'r1',
        'r2',
        'r3',
        'r4',
        'r5',
        'r6',
        'r7',
        'r8',
        'r9',
        'r10',
        'r11',
        'r12',
        'r13',
        'r14',
        'r15',
        'r16',
        'calculo',
        'informada',
        'comentario',
        'solofacturacion',
        'sangre',
        'tecnica',
        'instrucciones_ext',
        'sinonimos',
    ];

    protected $validationRules = [
        'id_area'     => 'permit_empty|integer',
        'copru'       => 'permit_empty|integer',
        'codigoalfa'  => 'permit_empty|max_length[3]',
        'desglose'    => 'permit_empty|integer',
        'nombre'      => 'permit_empty|max_length[25]',
        'desgloses'   => 'permit_empty|integer',
        'unidades'    => 'permit_empty|max_length[15]',
        'tipo'        => 'permit_empty|max_length[1]',
        'clase'       => 'permit_empty|integer',
        'calculo'     => 'permit_empty|max_length[64]',
        'comentario'  => 'permit_empty|max_length[1024]',
        'tecnica'     => 'permit_empty|max_length[40]',
    ];

    protected array $hideFields = [];
    protected array $noEdit     = [];
    protected array $noInsert   = [];

    protected array $foreignKeys = [
        'id_area' => ['table' => 'areas', 'display' => 'nombre'],
    ];
}