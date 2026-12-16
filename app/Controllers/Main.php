<?php

namespace App\Controllers;

class Main extends BaseController
{
    // Sin restricciones: cualquier usuario autenticado puede ver esto
    protected array  $allow     = [];
    protected array  $deny      = [];
    protected string $pageTitle = 'Análisis Clínicos MICROLAB';

    public function index(): void
    {
        $this->render('main/index');
    }
}