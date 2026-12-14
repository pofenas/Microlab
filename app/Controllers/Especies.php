<?php

namespace App\Controllers;

use App\Models\EspecieModelCrud;

class Especies extends CrudController
{
    protected string $modelClass = EspecieModelCrud::class;
    protected string $pageTitle  = 'Especies';
}