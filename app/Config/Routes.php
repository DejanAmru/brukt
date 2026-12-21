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

// Kelola Barang Saya & Posting Barang (wajib login)
$routes->get('barang-saya', 'ItemController::myItems', ['filter' => 'auth']);

$routes->group('barang', ['filter' => 'auth'], static function ($routes) {
    $routes->get('tambah', 'ItemController::create');
    $routes->post('tambah', 'ItemController::store');
    $routes->get('(:num)/edit', 'ItemController::edit/$1');
    $routes->post('(:num)/edit', 'ItemController::update/$1');
    $routes->post('(:num)/status', 'ItemController::updateStatus/$1');
    $routes->post('(:num)/hapus', 'ItemController::delete/$1');
});

// Detail Barang (publik)
$routes->get('barang/(:num)', 'ItemController::show/$1');

// Halaman Peta & Jelajah Sekitar (publik)
$routes->get('jelajahi', 'ExploreController::index');
$routes->get('peta', 'ExploreController::index');

// Aktivitas & Transaksi Klaim (wajib login)
$routes->get('aktivitas', 'ClaimController::index', ['filter' => 'auth']);
$routes->post('barang/(:num)/klaim', 'ClaimController::store/$1', ['filter' => 'auth']);

$routes->group('klaim', ['filter' => 'auth'], static function ($routes) {
    $routes->post('(:num)/terima', 'ClaimController::accept/$1');
    $routes->post('(:num)/tolak', 'ClaimController::reject/$1');
    $routes->post('(:num)/batal', 'ClaimController::cancel/$1');
});

// Konfirmasi Serah Terima & Riwayat Transaksi (wajib login)
$routes->post('klaim/(:num)/konfirmasi', 'TransactionController::confirm/$1', ['filter' => 'auth']);
$routes->post('klaim/(:num)/batalkan-serah-terima', 'TransactionController::cancelAccepted/$1', ['filter' => 'auth']);

$routes->group('riwayat', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'TransactionController::index');
    $routes->get('(:num)', 'TransactionController::show/$1');
});

// Web Push Notification (wajib login)
$routes->group('push', ['filter' => 'auth'], static function ($routes) {
    $routes->get('status', 'PushController::status');
    $routes->post('subscribe', 'PushController::subscribe');
    $routes->post('unsubscribe', 'PushController::unsubscribe');
    $routes->post('test', 'PushController::test');
});

$routes->get('klaim/(:num)/jadwal', 'MeetupController::form/$1', ['filter' => 'auth']);
$routes->post('klaim/(:num)/jadwal', 'MeetupController::save/$1', ['filter' => 'auth']);
$routes->post('klaim/(:num)/jadwal/konfirmasi', 'MeetupController::confirm/$1', ['filter' => 'auth']);

// Laporan Barang & Pengguna (wajib login)
$routes->group('laporan', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ReportController::index');
    $routes->get('barang/(:num)', 'ReportController::createItem/$1');
    $routes->post('barang/(:num)', 'ReportController::storeItem/$1');
    $routes->get('pengguna/(:num)', 'ReportController::createUser/$1');
    $routes->post('pengguna/(:num)', 'ReportController::storeUser/$1');
    $routes->post('(:num)/hapus', 'ReportController::delete/$1');
});

// Obrolan Internal (wajib login)
$routes->get('obrolan', 'ChatController::index', ['filter' => 'auth']);
$routes->get('klaim/(:num)/obrolan', 'ChatController::room/$1', ['filter' => 'auth']);
$routes->get('klaim/(:num)/obrolan/pesan', 'ChatController::messages/$1', ['filter' => 'auth']);
$routes->post('klaim/(:num)/obrolan/kirim', 'ChatController::send/$1', ['filter' => 'auth']);

// Ulasan & Rating
$routes->get('ulasan/pengguna/(:num)', 'ReviewController::user/$1');
$routes->get('ulasan', 'ReviewController::index', ['filter' => 'auth']);
$routes->get('riwayat/(:num)/ulasan', 'ReviewController::create/$1', ['filter' => 'auth']);
$routes->post('riwayat/(:num)/ulasan', 'ReviewController::store/$1', ['filter' => 'auth']);

// Panel Admin (wajib login & role admin)
$routes->group('admin', ['filter' => 'admin'], static function ($routes) {
    $routes->get('/', 'AdminController::dashboard');
    $routes->get('laporan', 'AdminController::reports');
    $routes->post('laporan/(:num)/status', 'AdminController::updateReportStatus/$1');
    $routes->get('barang', 'AdminController::items');
    $routes->post('barang/(:num)/status', 'AdminController::updateItemStatus/$1');
    $routes->get('pengguna', 'AdminController::users');
    $routes->post('pengguna/(:num)/role', 'AdminController::updateUserRole/$1');
    $routes->post('pengguna/(:num)/status', 'AdminController::toggleUserStatus/$1');
    $routes->get('transaksi', 'AdminController::transactions');
});