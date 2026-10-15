<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->group('api', ['namespace' => 'App\Controllers\Api', 'filter' => 'apikey'], function ($routes) {
    $routes->post('lokasi', 'Cuaca::terimaLokasi');
    $routes->get('cuaca', 'Cuaca::index');
});
