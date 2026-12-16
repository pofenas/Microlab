<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Main');
$routes->setDefaultMethod('index');

$routes->get('logout', static function ()
    {
        session()->destroy();
        return redirect()->to('/main');
    });

$crudControllers = 
 [
    ['nombre' => 'Grupos',      'mtm' => 'mtm'],
    ['nombre' => 'Permisos',    'mtm' => ''],
    ['nombre' => 'Usuarios',    'mtm' => ''],
    ['nombre' => 'Areas',       'mtm' => ''],
    ['nombre' => 'Pruebas',     'mtm' => ''],
    ['nombre' => 'Cias',        'mtm' => ''],
    ['nombre' => 'Especies',    'mtm' => ''],

    // añade aquí el resto
 ];

foreach ($crudControllers as $item)


 {
    $controller = $item['nombre'];
    $uri        = $item['uri'] ?? strtolower($controller);

    $routes->get($uri, $controller . '::index');
    $routes->post($uri . '/save', $controller . '::save');
    $routes->post($uri . '/delete', $controller . '::delete');

    if ($item['mtm'] === 'mtm')
    {
        $routes->group($uri . '/mtm', static function ($routes) use ($controller)
            {
                $routes->post('get', $controller . '::manyToManyGet');
                $routes->post('add', $controller . '::manyToManyAdd');
                $routes->post('remove', $controller . '::manyToManyRemove');
            });
    }
 }
// INPAC
    $routes->get('inpac', 'Inpac::index');

    $routes->get('filiaciones/ajax/buscar', 'Ajax\FiliacionesAjax::buscar');
    $routes->get('filiaciones/ajax/detalle', 'Ajax\FiliacionesAjax::detalle');
    $routes->post('filiaciones/ajax/crear', 'Ajax\FiliacionesAjax::crear');
    $routes->post('filiaciones/ajax/actualizar', 'Ajax\FiliacionesAjax::actualizar');

    $routes->get('analiticas/ajax/pendientes', 'Ajax\AnaliticasAjax::pendientes');
    $routes->post('analiticas/ajax/crear', 'Ajax\AnaliticasAjax::crear');
    $routes->post('analiticas/ajax/actualizar', 'Ajax\AnaliticasAjax::actualizar');
    $routes->get('pruebas/ajax/lista', 'Ajax\PruebasAjax::lista');
    $routes->get('pruebas/ajax/resolver', 'Ajax\PruebasAjax::resolver');
    $routes->get('pruebas/ajax/existentes', 'Ajax\PruebasAjax::existentes');
    $routes->post('pruebas/ajax/guardar', 'Ajax\PruebasAjax::guardar');
    $routes->post('analiticas/ajax/eliminar', 'Ajax\AnaliticasAjax::eliminar');