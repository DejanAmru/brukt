<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isHibah = ($item['type'] ?? 'hibah') === 'hibah';
$hasPhoto = !empty($item['photo_path']) && is_file(FCPATH . $item['photo_path']);
$ownerName = $item['owner_name'] ?? 'Pengguna Brukt';
$initial = strtoupper(substr(trim($ownerName), 0, 1));
$hasAvatar = !empty($item['owner_avatar']) && is_file(FCPATH . $item['owner_avatar']);

$statusMap = [
    'available' => ['label' => 'Tersedia', 'class' => 'bg-success-subtle text-success'],
    'reserved' => ['label' => 'Dipesan', 'class' => 'bg-warning-subtle text-dark'],
    'completed' => ['label' => 'Tersalurkan', 'class' => 'bg-secondary-subtle text-secondary'],
    'removed' => ['label' => 'Dihapus', 'class' => 'bg-danger-subtle text-danger'],
];
$statusInfo = $statusMap[$item['status'] ?? 'available'] ?? $statusMap['available'];
?>

<div class="p-3">
    <!-- Navigasi Atas -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('beranda') ?>" class="btn btn-light btn-sm rounded-circle"
            aria-label="Kembali ke beranda">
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

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= esc(session()->getFlashdata('error')) ?>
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
                <?= !empty($item['created_at']) ? esc(date('d M Y, H:i', strtotime($item['created_at']))) : '' ?>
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
                <?php if (!empty($item['owner_joined_at'])): ?>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        Bergabung <?= esc(date('M Y', strtotime($item['owner_joined_at']))) ?>
                    </div>
                <?php endif; ?>
            </div>
            <a href="<?= esc(base_url('ulasan/pengguna/' . $item['user_id'])) ?>"
                class="badge bg-warning-subtle text-dark text-decoration-none rounded-pill fw-normal">
                <i class="bi bi-star-fill text-warning me-1"></i>
                <?php if ((int) ($ownerRating['count'] ?? 0) > 0): ?>
                    <?= esc(number_format((float) $ownerRating['average'], 1)) ?>
                    (<?= (int) $ownerRating['count'] ?>)
                <?php else: ?>
                    Belum ada ulasan
                <?php endif; ?>
            </a>
        </div>
    </div>

    <!-- Peta Lokasi Area Serah Terima -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="small fw-bold mb-0">
                <i class="bi bi-map text-success me-1"></i> Perkiraan Area Serah Terima
            </h2>
            <a href="https://www.google.com/maps?q=<?= esc($item['latitude']) ?>,<?= esc($item['longitude']) ?>"
                target="_blank" rel="noopener noreferrer" class="small text-success text-decoration-none fw-semibold"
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

    <?php $claimErrors = session()->getFlashdata('claim_errors') ?? []; ?>

    <!-- Panel Aksi Bawah -->
    <div class="card border-0 shadow-sm rounded-4 p-3">
        <?php if ($isOwner): ?>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small text-muted">
                    <i class="bi bi-info-circle me-1"></i> Ini adalah barang Anda.
                </span>
                <?php if (($pendingClaimsCount ?? 0) > 0): ?>
                    <a href="<?= base_url('aktivitas?tab=masuk&status=pending') ?>"
                        class="badge bg-success text-white text-decoration-none rounded-pill px-2 py-1">
                        <?= (int) $pendingClaimsCount ?> Klaim Menunggu
                    </a>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= base_url('barang/' . $item['id'] . '/edit') ?>"
                    class="btn btn-outline-success btn-sm rounded-pill flex-fill fw-semibold">
                    <i class="bi bi-pencil-square me-1"></i> Edit Barang
                </a>
                <a href="<?= base_url('barang-saya') ?>" class="btn btn-success btn-sm rounded-pill flex-fill fw-semibold">
                    <i class="bi bi-collection me-1"></i> Barang Saya
                </a>
            </div>
        <?php elseif (!empty($existingClaim)): ?>
            <?php $isAccepted = $existingClaim['status'] === 'accepted'; ?>
            <div class="alert <?= $isAccepted ? 'alert-success' : 'alert-warning' ?> py-2 px-3 small rounded-3 mb-2">
                <i class="bi <?= $isAccepted ? 'bi-check-circle-fill' : 'bi-hourglass-split' ?> me-1"></i>
                <?= $isAccepted
                    ? 'Pengajuan Anda sudah <strong>Diterima</strong> oleh pemilik!'
                    : 'Pengajuan Anda sedang <strong>Menunggu</strong> persetujuan pemilik.' ?>
            </div>
            <a href="<?= base_url('aktivitas?tab=keluar') ?>" class="btn btn-success w-100 rounded-pill py-2 fw-semibold">
                <i class="bi bi-list-check me-1"></i> Lihat di Aktivitas Saya
            </a>
        <?php elseif ($item['status'] !== 'available'): ?>
            <button type="button" class="btn btn-secondary w-100 rounded-pill py-2 fw-semibold" disabled>
                Barang Saat Ini <?= esc($statusInfo['label']) ?>
            </button>
        <?php elseif (!session()->get('isLoggedIn')): ?>
            <a href="<?= base_url('masuk') ?>" class="btn btn-success w-100 rounded-pill py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk untuk <?= $isHibah ? 'Klaim Hibah' : 'Ajukan Tukar' ?>
            </a>
        <?php else: ?>
            <button type="button"
                class="btn <?= $isHibah ? 'btn-success' : 'btn-warning text-dark' ?> w-100 rounded-pill py-2 fw-semibold"
                data-bs-toggle="modal" data-bs-target="#claimFormModal">
                <i class="bi <?= $isHibah ? 'bi-hand-thumbs-up' : 'bi-arrow-left-right' ?> me-1"></i>
                <?= $isHibah ? 'Ajukan Klaim Hibah' : 'Ajukan Tukar Barang' ?>
            </button>

            <?php if (session()->get('isLoggedIn') && (int) session()->get('user_id') !== (int) $item['user_id']): ?>
                <div class="text-center mt-2">
                    <a href="<?= esc(base_url('laporan/barang/' . $item['id'])) ?>"
                        class="btn btn-link btn-sm text-danger text-decoration-none" style="font-size: 0.76rem;">
                        <i class="bi bi-flag me-1"></i>Laporkan barang ini
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Form Pengajuan Klaim Hibah / Tukar Barang -->
<?php if (session()->get('isLoggedIn') && !$isOwner && empty($existingClaim) && $item['status'] === 'available'): ?>
    <div class="modal fade" id="claimFormModal" tabindex="-1" aria-labelledby="claimFormLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0">
                <form action="<?= base_url('barang/' . $item['id'] . '/klaim') ?>" method="post"
                    enctype="multipart/form-data" novalidate>
                    <?= csrf_field() ?>

                    <div class="modal-header border-0 pb-1">
                        <div>
                            <h3 class="modal-title h6 fw-bold mb-0" id="claimFormLabel">
                                <?= $isHibah ? 'Ajukan Klaim Hibah' : 'Ajukan Tukar Barang' ?>
                            </h3>
                            <div class="text-muted text-truncate" style="font-size: 0.74rem; max-width: 260px;">
                                <?= esc($item['title']) ?>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body pt-2">
                        <?php if (!$isHibah): ?>
                            <div class="mb-3">
                                <label for="barter_offer_title" class="form-label small fw-semibold">
                                    Barang yang Ditawarkan <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="barter_offer_title" name="barter_offer_title"
                                    value="<?= esc(old('barter_offer_title')) ?>"
                                    class="form-control rounded-3 <?= isset($claimErrors['barter_offer_title']) ? 'is-invalid' : '' ?>"
                                    placeholder="Contoh: Mouse Wireless Logitech M331" maxlength="150" required>
                                <?php if (isset($claimErrors['barter_offer_title'])): ?>
                                    <div class="invalid-feedback"><?= esc($claimErrors['barter_offer_title']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="barter_offer_photo" class="form-label small fw-semibold">
                                    Foto Barang Tawaran <span class="text-muted fw-normal">(opsional, disarankan)</span>
                                </label>
                                <input type="file" id="barter_offer_photo" name="barter_offer_photo"
                                    class="form-control form-control-sm rounded-3 <?= isset($claimErrors['barter_offer_photo']) ? 'is-invalid' : '' ?>"
                                    accept="image/jpeg,image/png,image/webp">
                                <?php if (isset($claimErrors['barter_offer_photo'])): ?>
                                    <div class="invalid-feedback"><?= esc($claimErrors['barter_offer_photo']) ?></div>
                                <?php endif; ?>
                                <img id="barterPhotoPreview" src="" alt="Pratinjau tawaran"
                                    class="img-fluid rounded-3 mt-2 d-none" style="max-height: 150px; object-fit: cover;">
                            </div>
                        <?php endif; ?>

                        <div class="mb-1">
                            <label for="notes" class="form-label small fw-semibold">
                                Pesan & Rencana Pengambilan <span class="text-danger">*</span>
                            </label>
                            <textarea id="notes" name="notes" rows="3"
                                class="form-control rounded-3 <?= isset($claimErrors['notes']) ? 'is-invalid' : '' ?>"
                                placeholder="<?= $isHibah
                                    ? 'Contoh: Halo, saya butuh untuk keperluan kos. Bisa ambil besok sore sekitar jam 17.00 di area Tebet.'
                                    : 'Contoh: Kondisi mouse masih mulus dan berfungsi normal. Bisa ketemuan akhir pekan ini di sekitar Kemang.' ?>"
                                required><?= esc(old('notes')) ?></textarea>
                            <?php if (isset($claimErrors['notes'])): ?>
                                <div class="invalid-feedback"><?= esc($claimErrors['notes']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light btn-sm rounded-pill px-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit"
                            class="btn <?= $isHibah ? 'btn-success' : 'btn-warning text-dark' ?> btn-sm rounded-pill px-4 fw-semibold">
                            <i class="bi bi-send me-1"></i> Kirim Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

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
                Alur pengajuan <?= $isHibah ? 'klaim hibah' : 'penawaran tukar barang' ?>, pemilihan jadwal temu, dan
                persetujuan pemilik akan diaktifkan pada <strong>Fase 4</strong>.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-success btn-sm rounded-pill px-4"
                    data-bs-dismiss="modal">Mengerti</button>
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

    // Pratinjau foto tawaran tukar
    const barterPhotoInput = document.getElementById('barter_offer_photo');
    const barterPhotoPreview = document.getElementById('barterPhotoPreview');
    if (barterPhotoInput && barterPhotoPreview) {
        barterPhotoInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) {
                barterPhotoPreview.classList.add('d-none');
                return;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                barterPhotoPreview.src = ev.target.result;
                barterPhotoPreview.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    }

    // Buka ulang modal otomatis jika validasi form gagal
    <?php if (!empty($claimErrors)): ?>
        const claimModalEl = document.getElementById('claimFormModal');
        if (claimModalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(claimModalEl).show();
        }
    <?php endif; ?>
</script>
<?= $this->endSection() ?>