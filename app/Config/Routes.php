<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Demo');
$routes->setDefaultMethod('index');
$routes->get('/logout', static function() {
    session()->destroy();
    return redirect()->to('/demo');
});
$routes->post('grupos/mtm/get',    'Grupos::manyToManyGet');
$routes->post('grupos/mtm/add',    'Grupos::manyToManyAdd');
$routes->post('grupos/mtm/remove', 'Grupos::manyToManyRemove');