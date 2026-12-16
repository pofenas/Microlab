<?php

namespace App\Models;

class CiaModelCrud extends CrudModel
{
    protected $table      = 'cias';
    protected $primaryKey = 'id_cia';

    protected $allowedFields = [
        'nombre',
        'codigo',
        'proceso_facturacion',
        'fecha_ultima_factura',
        'total_anual',
        'total_anual_anterior',
        'observaciones',
    ];

    protected $validationRules = [
        'nombre'               => 'permit_empty|max_length[30]',
        'codigo'               => 'permit_empty|integer',
        'proceso_facturacion'  => 'permit_empty|max_length[256]',
        'fecha_ultima_factura' => 'permit_empty|valid_date[Y-m-d]',
        'total_anual'          => 'permit_empty|numeric',
        'total_anual_anterior' => 'permit_empty|numeric',
    ];

    protected array $hideFields = [];
    protected array $noEdit     = [];
    protected array $noInsert   = [];

    protected array $foreignKeys = [];
}