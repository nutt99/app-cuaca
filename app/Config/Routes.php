<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Halaman UI (hanya render view HTML + JS, tanpa akses DB)
$routes->get('/', 'Home::index');

// Proxy API ke App C (tetap diproteksi filter apikey)
$routes->group('proxy', ['filter' => 'apikey'], function ($routes) {
    $routes->post('sinkron-c', 'Home::sinkronAppC');
    $routes->get('ringkasan-c', 'Home::ringkasanAppC');
});

// Route API utama App B & Backup (tetap dipertahankan)
$routes->group('api', ['namespace' => 'App\Controllers\Api', 'filter' => 'apikey'], function ($routes) {
    $routes->post('lokasi', 'Cuaca::terimaLokasi');
    $routes->post('lokasi/terima', 'Cuaca::terimaLokasi');
    $routes->get('cuaca', 'Cuaca::index');
    $routes->get('cuaca/terbaru', 'Cuaca::index');

    $routes->get('backups', 'Backup::index');
    $routes->post('backups', 'Backup::create');
    $routes->get('backups/(:segment)/verify', 'Backup::verify/$1');
});
