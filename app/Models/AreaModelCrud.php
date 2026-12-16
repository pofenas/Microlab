<?php

namespace App\Models;

class AreaModelCrud extends CrudModel
{
    protected $table      = 'areas';
    protected $primaryKey = 'id_area';

    protected $allowedFields = ['nombre'];

    protected $validationRules = [
        'nombre' => 'required|max_length[64]',
    ];

    protected array $hideFields = [];
    protected array $noEdit     = [];
    protected array $noInsert   = [];
}