<?php

namespace App\Controllers;

use App\Models\PruebaModelCrud;

class Pruebas extends CrudController
{
    protected string $modelClass = PruebaModelCrud::class;
    protected string $pageTitle  = 'Pruebas';
}