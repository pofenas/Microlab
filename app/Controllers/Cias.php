<?php

namespace App\Controllers;

use App\Models\CiaModelCrud;

class Cias extends CrudController
{
    protected string $modelClass = CiaModelCrud::class;
    protected string $pageTitle  = 'Compañías';
}