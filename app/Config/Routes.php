<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->group('api', ['namespace' => 'App\Controllers\Api', 'filter' => 'apikey'], function ($routes) {
    $routes->post('lokasi/terima', 'Cuaca::terimaLokasi');
    $routes->get('cuaca/terbaru', 'Cuaca::index');

    $routes->resource('lokasi', ['controller' => 'Lokasi']); 
    $routes->resource('cuaca', ['controller' => 'Cuaca']);
});
