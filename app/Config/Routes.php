<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->group('api', ['namespace' => 'App\Controllers\Api', 'filter' => 'apikey'], function ($routes) {
    // $routes->post('lokasi/terima', 'Cuaca::terimaLokasi');
    // $routes->get('cuaca/terbaru', 'Cuaca::index');
    $routes->post('lokasi', 'Cuaca::terimaLokasi');
    $routes->get('cuaca', 'Cuaca::index');

    // $routes->resource('lokasi', ['controller' => 'Lokasi']); 
    // $routes->resource('cuaca', ['controller' => 'Cuaca']);
    $routes->get('backups', 'Backup::index');
    $routes->post('backups', 'Backup::create');
    $routes->get('backups/(:segment)/verify', 'Backup::verify/$1');
});
