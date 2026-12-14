<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Demo');
$routes->setDefaultMethod('index');

$routes->get('logout', static function ()
    {
        session()->destroy();
        return redirect()->to('/demo');
    });

$crudControllers = [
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