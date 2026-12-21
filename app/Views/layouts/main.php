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
            <a href="<?= base_url('notifikasi') ?>" class="btn btn-light btn-sm rounded-circle position-relative" aria-label="Notifikasi">
                <i class="bi bi-bell"></i>
            </a>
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