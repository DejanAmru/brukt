<?php
$uri = service('uri');
$segment = $uri->getTotalSegments() > 0 ? $uri->getSegment(1) : '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#198754">
    <title><?= esc($title ?? 'Brukt — Bagikan Barang, Perpanjang Manfaatnya') ?></title>

    <!-- Bootstrap 5 & Icons Lokal -->
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/brukt.css') ?>">

    <link rel="manifest" href="<?= base_url('manifest.json') ?>">
    <meta name="theme-color" content="#198754">
    <meta name="app-base-url" content="<?= rtrim(base_url(), '/') ?>">
    <meta name="sw-url" content="<?= base_url('sw.js') ?>">
    <meta name="user-logged-in" content="<?= session()->get('isLoggedIn') ? '1' : '0' ?>">
    <meta name="vapid-public-key" content="<?= esc(trim((string) env('VAPID_PUBLIC_KEY', ''))) ?>">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="csrf-header" content="<?= csrf_header() ?>">

    <?= $this->renderSection('styles') ?>
</head>
<body>

<div class="app-shell">
    <!-- Top App Bar -->
    <header class="app-topbar d-flex align-items-center justify-content-between">
        <a href="<?= base_url('/') ?>" class="brand-logo d-flex align-items-center gap-2">
            <i class="bi bi-box2-heart-fill"></i>
            <span>Brukt</span>
        </a>

        <div class="d-flex align-items-center gap-2">
            <!-- Indikator Status Online/Offline -->
            <span id="network-badge" class="badge rounded-pill bg-success-subtle text-success border border-success-subtle small">
                <i class="bi bi-wifi"></i> Online
            </span>
            <button
    type="button"
    class="btn btn-light btn-sm rounded-circle position-relative"
    data-bs-toggle="modal"
    data-bs-target="#notifModal"
    aria-label="Pengaturan notifikasi"
>
    <i class="bi bi-bell"></i>
    <span id="notifActiveDot" class="position-absolute top-0 start-100 translate-middle p-1 bg-success border border-light rounded-circle d-none"></span>
</button>
        </div>
    </header>

    <!-- Banner Peringatan Mode Offline (otomatis muncul saat jaringan putus) -->
    <div id="offline-banner" class="alert alert-warning rounded-0 mb-0 py-2 px-3 small d-none" role="alert">
        <i class="bi bi-wifi-off me-1"></i>
        <strong>Mode Offline:</strong> Menampilkan data tersimpan. Publikasi & klaim butuh koneksi internet.
    </div>

    <!-- Konten Utama Halaman -->
    <main class="flex-grow-1 p-3">
        <?= $this->renderSection('content') ?>
    </main>

    <!-- Bottom Navigation Bar -->
    <nav class="app-bottom-nav" aria-label="Navigasi Utama">
        <a href="<?= base_url('/') ?>" class="nav-item-link <?= ($segment === '') ? 'active' : '' ?>">
            <i class="bi <?= ($segment === '') ? 'bi-house-door-fill' : 'bi-house-door' ?>"></i>
            <span>Beranda</span>
        </a>

        <a href="<?= base_url('jelajahi') ?>" class="nav-item-link <?= ($segment === 'jelajahi') ? 'active' : '' ?>">
            <i class="bi <?= ($segment === 'jelajahi') ? 'bi-compass-fill' : 'bi-compass' ?>"></i>
            <span>Jelajahi</span>
        </a>

        <a href="<?= base_url('barang/tambah') ?>" class="nav-item-link <?= ($segment === 'barang/tambah') ? 'active' : '' ?>">
            <div class="nav-fab-wrapper">
                <div class="nav-fab-btn">
                    <i class="bi bi-plus-lg fs-5"></i>
                </div>
            </div>
            <span style="margin-top: -10px;">Bagikan</span>
        </a>

        <a href="<?= base_url('riwayat') ?>" class="nav-item-link <?= ($segment === 'riwayat') ? 'active' : '' ?>">
            <i class="bi <?= ($segment === 'riwayat') ? 'bi-clock-history' : 'bi-clock' ?>"></i>
            <span>Riwayat</span>
        </a>

        <a href="<?= base_url('akun') ?>" class="nav-item-link <?= ($segment === 'akun' || $segment === 'masuk') ? 'active' : '' ?>">
            <i class="bi <?= ($segment === 'akun' || $segment === 'masuk') ? 'bi-person-fill' : 'bi-person' ?>"></i>
            <span>Akun</span>
        </a>
    </nav>
</div>

<?php if (session()->get('isLoggedIn') && session()->get('user_role') === 'admin'): ?>
    <a href="<?= base_url('admin') ?>"
       class="btn btn-outline-success btn-sm rounded-pill px-2 py-0 d-inline-flex align-items-center gap-1 fw-semibold"
       style="font-size: 0.72rem;"
       aria-label="Panel Admin">
        <i class="bi bi-shield-lock"></i>
        Admin
    </a>
<?php endif; ?>

<!-- Modal Pengaturan Push Notification -->
<div class="modal fade" id="notifModal" tabindex="-1" aria-labelledby="notifModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title h6 fw-bold mb-0" id="notifModalLabel">
                    <i class="bi bi-bell text-success me-1"></i> Notifikasi Perangkat
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-2">
                <?php if (! session()->get('isLoggedIn')): ?>
                    <p class="small text-muted mb-3">
                        Masuk terlebih dahulu untuk mengaktifkan notifikasi klaim hibah, tukar barang, dan serah terima.
                    </p>
                    <a href="<?= base_url('masuk') ?>" class="btn btn-success btn-sm w-100 rounded-pill fw-semibold">
                        Masuk Sekarang
                    </a>
                <?php else: ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold">Status di browser ini</span>
                        <span id="notifStatusBadge" class="badge rounded-pill bg-secondary-subtle text-secondary">Memeriksa...</span>
                    </div>
                    <p id="notifStatusText" class="small text-muted mb-3">Memeriksa dukungan notifikasi perangkat...</p>

                    <div class="d-grid gap-2">
                        <button type="button" id="btnEnablePush" class="btn btn-success btn-sm rounded-pill py-2 fw-semibold d-none">
                            <i class="bi bi-bell-fill me-1"></i> Aktifkan Notifikasi
                        </button>
                        <button type="button" id="btnTestPush" class="btn btn-outline-success btn-sm rounded-pill py-2 fw-semibold d-none">
                            <i class="bi bi-send me-1"></i> Kirim Notifikasi Tes
                        </button>
                        <button type="button" id="btnDisablePush" class="btn btn-outline-danger btn-sm rounded-pill py-2 d-none">
                            Nonaktifkan di Perangkat Ini
                        </button>
                    </div>

                    <div id="notifFeedback" class="d-none"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/push-notifications.js') ?>" defer></script>

<!-- Bootstrap JS Bundle -->
<script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>

<!-- Deteksi Status Jaringan Dasar -->
<script>
    function updateNetworkUI() {
        const badge = document.getElementById('network-badge');
        const banner = document.getElementById('offline-banner');
        if (navigator.onLine) {
            badge.className = 'badge rounded-pill bg-success-subtle text-success border border-success-subtle small';
            badge.innerHTML = '<i class="bi bi-wifi"></i> Online';
            banner.classList.add('d-none');
        } else {
            badge.className = 'badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle small';
            badge.innerHTML = '<i class="bi bi-wifi-off"></i> Offline';
            banner.classList.remove('d-none');
        }
    }
    window.addEventListener('online', updateNetworkUI);
    window.addEventListener('offline', updateNetworkUI);
    updateNetworkUI();
</script>

<?= $this->renderSection('scripts') ?>
</body>
</html> 