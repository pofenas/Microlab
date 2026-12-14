<?php

namespace App\Models;

class EspecieModelCrud extends CrudModel
{
    protected $table      = 'especies';
    protected $primaryKey = 'id_especie';

    protected $allowedFields = ['especie'];

    protected $validationRules = [
        'especie' => 'required|max_length[16]',
    ];

    protected array $hideFields = [];
    protected array $noEdit     = [];
    protected array $noInsert   = [];

    protected array $foreignKeys = [];
}