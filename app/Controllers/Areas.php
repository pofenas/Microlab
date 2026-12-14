<?php

namespace App\Controllers;

use App\Models\AreaModelCrud;

class Areas extends CrudController
{
    protected string $modelClass = AreaModelCrud::class;
    protected string $pageTitle  = 'Áreas';
}