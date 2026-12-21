<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $isHibah   = ($item['type'] ?? 'hibah') === 'hibah';
    $hasPhoto  = ! empty($item['photo_path']) && is_file(FCPATH . $item['photo_path']);
    $ownerName = $item['owner_name'] ?? 'Pengguna Brukt';
    $initial   = strtoupper(substr(trim($ownerName), 0, 1));
    $hasAvatar = ! empty($item['owner_avatar']) && is_file(FCPATH . $item['owner_avatar']);

    $statusMap = [
        'available' => ['label' => 'Tersedia', 'class' => 'bg-success-subtle text-success'],
        'reserved'  => ['label' => 'Dipesan', 'class' => 'bg-warning-subtle text-dark'],
        'completed' => ['label' => 'Tersalurkan', 'class' => 'bg-secondary-subtle text-secondary'],
        'removed'   => ['label' => 'Dihapus', 'class' => 'bg-danger-subtle text-danger'],
    ];
    $statusInfo = $statusMap[$item['status'] ?? 'available'] ?? $statusMap['available'];
?>

<div class="p-3">
    <!-- Navigasi Atas -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('beranda') ?>" class="btn btn-light btn-sm rounded-circle" aria-label="Kembali ke beranda">
            <i class="bi bi-arrow-left"></i>
        </a>
        <span class="small fw-semibold text-muted">Detail Barang</span>
        <span class="badge <?= esc($statusInfo['class']) ?> rounded-pill px-2 py-1" style="font-size: 0.72rem;">
            <?= esc($statusInfo['label']) ?>
        </span>
    </div>

    <!-- Flash Alert -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle me-1"></i>
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- Foto Utama -->
    <div class="item-detail-hero shadow-sm mb-3">
        <?php if ($hasPhoto): ?>
            <img src="<?= base_url($item['photo_path']) ?>" alt="<?= esc($item['title']) ?>">
        <?php else: ?>
            <div class="item-thumb-fallback" style="font-size: 3.5rem;">
                <i class="bi bi-box-seam"></i>
            </div>
        <?php endif; ?>

        <span class="item-type-badge <?= $isHibah ? 'bg-success text-white' : 'bg-warning text-dark' ?>">
            <i class="bi <?= $isHibah ? 'bi-gift' : 'bi-arrow-left-right' ?> me-1"></i>
            <?= $isHibah ? 'Hibah Gratis' : 'Tukar Barang' ?>
        </span>
    </div>

    <!-- Informasi Utama -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="d-flex flex-wrap gap-1 mb-2">
            <span class="badge bg-light text-dark border rounded-pill fw-normal">
                <i class="bi bi-tag me-1 text-success"></i><?= esc($item['category']) ?>
            </span>
            <span class="badge bg-light text-dark border rounded-pill fw-normal">
                <i class="bi bi-stars me-1 text-success"></i><?= esc($item['condition_label']) ?>
            </span>
        </div>

        <h1 class="h5 fw-bold mb-2"><?= esc($item['title']) ?></h1>

        <div class="d-flex align-items-center justify-content-between text-muted small mb-3 pb-2 border-bottom">
            <span>
                <i class="bi bi-geo-alt-fill text-success me-1"></i><?= esc($item['area_name']) ?>
            </span>
            <span style="font-size: 0.74rem;">
                <?= ! empty($item['created_at']) ? esc(date('d M Y, H:i', strtotime($item['created_at']))) : '' ?>
            </span>
        </div>

        <h2 class="small fw-bold text-uppercase text-muted mb-1" style="letter-spacing: 0.4px;">Deskripsi</h2>
        <p class="small text-body mb-0" style="white-space: pre-line; line-height: 1.6;">
            <?= esc($item['description']) ?>
        </p>
    </div>

    <!-- Kartu Pemilik -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <?php if ($hasAvatar): ?>
                <img src="<?= base_url($item['owner_avatar']) ?>" alt="<?= esc($ownerName) ?>" class="owner-mini-avatar">
            <?php else: ?>
                <div class="owner-mini-avatar profile-avatar-fallback"><?= esc($initial) ?></div>
            <?php endif; ?>

            <div class="flex-grow-1 min-w-0">
                <div class="text-muted" style="font-size: 0.72rem;">Dibagikan oleh</div>
                <div class="fw-bold small text-truncate">
                    <?= esc($ownerName) ?>
                    <?php if ($isOwner): ?>
                        <span class="badge bg-success-subtle text-success rounded-pill ms-1 fw-normal">Anda</span>
                    <?php endif; ?>
                </div>
                <?php if (! empty($item['owner_joined_at'])): ?>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        Bergabung <?= esc(date('M Y', strtotime($item['owner_joined_at']))) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Peta Lokasi Area Serah Terima -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="small fw-bold mb-0">
                <i class="bi bi-map text-success me-1"></i> Perkiraan Area Serah Terima
            </h2>
            <a href="https://www.google.com/maps?q=<?= esc($item['latitude']) ?>,<?= esc($item['longitude']) ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="small text-success text-decoration-none fw-semibold"
               style="font-size: 0.75rem;">
                Google Maps <i class="bi bi-box-arrow-up-right"></i>
            </a>
        </div>

        <div id="detailMap" class="brukt-map" style="height: 200px;"></div>
        <div class="text-muted mt-2" style="font-size: 0.72rem;">
            <i class="bi bi-shield-check text-success me-1"></i>
            Demi keamanan, sepakati titik temu publik bersama pemilik sebelum serah terima.
        </div>
    </div>

    <!-- Panel Aksi Bawah -->
    <div class="card border-0 shadow-sm rounded-4 p-3">
        <?php if ($isOwner): ?>
            <div class="small text-muted mb-2">
                <i class="bi bi-info-circle me-1"></i> Ini adalah barang yang Anda publikasikan.
            </div>
            <div class="d-flex gap-2">
                <a href="<?= base_url('barang/' . $item['id'] . '/edit') ?>" class="btn btn-outline-success btn-sm rounded-pill flex-fill fw-semibold">
                    <i class="bi bi-pencil-square me-1"></i> Edit Barang
                </a>
                <a href="<?= base_url('barang-saya') ?>" class="btn btn-success btn-sm rounded-pill flex-fill fw-semibold">
                    <i class="bi bi-collection me-1"></i> Barang Saya
                </a>
            </div>
        <?php elseif ($item['status'] !== 'available'): ?>
            <button type="button" class="btn btn-secondary w-100 rounded-pill py-2 fw-semibold" disabled>
                Barang Saat Ini <?= esc($statusInfo['label']) ?>
            </button>
        <?php elseif (! session()->get('isLoggedIn')): ?>
            <a href="<?= base_url('masuk') ?>" class="btn btn-success w-100 rounded-pill py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk untuk <?= $isHibah ? 'Klaim Hibah' : 'Ajukan Tukar' ?>
            </a>
        <?php else: ?>
            <button type="button"
                    class="btn <?= $isHibah ? 'btn-success' : 'btn-warning text-dark' ?> w-100 rounded-pill py-2 fw-semibold"
                    data-bs-toggle="modal"
                    data-bs-target="#claimPreviewModal">
                <i class="bi <?= $isHibah ? 'bi-hand-thumbs-up' : 'bi-arrow-left-right' ?> me-1"></i>
                <?= $isHibah ? 'Ajukan Klaim Hibah' : 'Ajukan Tukar Barang' ?>
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Informasi Sementara sebelum Fase 4 (Transaksi Klaim/Tukar) -->
<div class="modal fade" id="claimPreviewModal" tabindex="-1" aria-labelledby="claimPreviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h3 class="modal-title h6 fw-bold" id="claimPreviewLabel">
                    <?= $isHibah ? 'Pengajuan Klaim Hibah' : 'Pengajuan Tukar Barang' ?>
                </h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small text-muted">
                Alur pengajuan <?= $isHibah ? 'klaim hibah' : 'penawaran tukar barang' ?>, pemilihan jadwal temu, dan persetujuan pemilik akan diaktifkan pada <strong>Fase 4</strong>.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-success btn-sm rounded-pill px-4" data-bs-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    const itemLat = <?= json_encode((float) $item['latitude']) ?>;
    const itemLng = <?= json_encode((float) $item['longitude']) ?>;

    const detailMap = L.map('detailMap', { scrollWheelZoom: false }).setView([itemLat, itemLng], 14);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(detailMap);

    // Lingkaran area perkiraan + marker
    L.circle([itemLat, itemLng], {
        color: '#198754',
        fillColor: '#198754',
        fillOpacity: 0.15,
        radius: 350
    }).addTo(detailMap);

    L.marker([itemLat, itemLng]).addTo(detailMap)
        .bindPopup('<strong><?= esc($item['area_name'], 'js') ?></strong>')
        .openPopup();
</script>
<?= $this->endSection() ?>