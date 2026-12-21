<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->get('/', 'OnboardingController::splash');
$routes->get('onboarding', 'OnboardingController::index');
$routes->get('onboarding/selesai', 'OnboardingController::selesai');

// Sementara mengarah ke Home::index sebelum Fase 3 dibuat
$routes->get('beranda', 'Home::index');

// Autentikasi (hanya untuk tamu yang belum login)
$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('masuk', 'AuthController::login');
    $routes->post('masuk', 'AuthController::attemptLogin');
    $routes->get('daftar', 'AuthController::register');
    $routes->post('daftar', 'AuthController::attemptRegister');
});

// Keluar (hanya untuk pengguna yang sudah login, wajib POST)
$routes->post('keluar', 'AuthController::logout', ['filter' => 'auth']);

// Profil & Akun (wajib login)
$routes->group('akun', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ProfileController::index');
    $routes->get('edit', 'ProfileController::edit');
    $routes->post('edit', 'ProfileController::update');
    $routes->get('sandi', 'ProfileController::password');
    $routes->post('sandi', 'ProfileController::updatePassword');
});

// Posting Barang (wajib login)
$routes->group('barang', ['filter' => 'auth'], static function ($routes) {
    $routes->get('tambah', 'ItemController::create');
    $routes->post('tambah', 'ItemController::store');
});

// Detail Barang (publik)
$routes->get('barang/(:num)', 'ItemController::show/$1');