<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $initial   = strtoupper(substr(trim((string) $user['name']), 0, 1));
    $hasAvatar = ! empty($user['avatar']) && is_file(FCPATH . $user['avatar']);
?>

<div class="p-3">
    <!-- Flash Alert -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle me-1"></i>
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- Kartu Header Profil -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <?php if ($hasAvatar): ?>
                <img src="<?= base_url($user['avatar']) ?>" alt="Foto <?= esc($user['name']) ?>" class="profile-avatar">
            <?php else: ?>
                <div class="profile-avatar profile-avatar-fallback fs-3"><?= esc($initial) ?></div>
            <?php endif; ?>

            <div class="flex-grow-1 min-w-0">
                <h1 class="h6 fw-bold mb-0 text-truncate"><?= esc($user['name']) ?></h1>
                <p class="text-muted small mb-1 text-truncate"><?= esc($user['email']) ?></p>
                <?php if (! empty($user['phone'])): ?>
                    <span class="badge bg-success-subtle text-success rounded-pill fw-normal">
                        <i class="bi bi-whatsapp me-1"></i><?= esc($user['phone']) ?>
                    </span>
                <?php else: ?>
                    <span class="badge bg-light text-muted rounded-pill fw-normal border">
                        No. WA belum diisi
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (! empty($user['address'])): ?>
            <div class="mt-3 pt-2 border-top small text-muted d-flex align-items-start gap-2">
                <i class="bi bi-geo-alt text-success mt-1"></i>
                <span><?= esc($user['address']) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Ringkasan Aktivitas -->
    <div class="row g-2 mb-3 text-center">
        <div class="col-4">
            <a href="<?= base_url('barang-saya?status=available') ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-4 py-2 px-1">
                    <div class="fw-bold text-success fs-5"><?= (int) ($stats['available'] ?? 0) ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;">Barang Aktif</div>
                </div>
            </a>
        </div>
        <div class="col-4">
            <a href="<?= base_url('aktivitas?tab=masuk&status=pending') ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-4 py-2 px-1">
                    <div class="fw-bold text-success fs-5"><?= (int) ($incomingPending ?? 0) ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;">Klaim Masuk</div>
                </div>
            </a>
        </div>
        <div class="col-4">
            <a href="<?= base_url('barang-saya?status=completed') ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-4 py-2 px-1">
                    <div class="fw-bold text-success fs-5"><?= (int) ($stats['completed'] ?? 0) ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;">Tersalurkan</div>
                </div>
            </a>
        </div>
    </div>

    <?php if (! empty($isAdmin)): ?>
            <a href="<?= base_url('admin') ?>" class="profile-menu-item border-bottom bg-success-subtle bg-opacity-25">
                <span class="d-flex align-items-center gap-3 small fw-bold text-success">
                    <i class="bi bi-shield-lock fs-5"></i>
                    Panel Admin
                </span>
                <span class="d-flex align-items-center gap-2">
                    <?php if ((int) ($openReportsCount ?? 0) > 0): ?>
                        <span class="badge bg-danger text-white rounded-pill">
                            <?= (int) $openReportsCount ?>
                        </span>
                    <?php endif; ?>
                    <i class="bi bi-chevron-right text-success small"></i>
                </span>
            </a>
        <?php endif; ?>

    <!-- Menu Pengaturan Akun -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-3">
        <a href="<?= base_url('barang-saya') ?>" class="profile-menu-item border-bottom">
            <span class="d-flex align-items-center gap-3 small fw-semibold">
                <i class="bi bi-collection text-success fs-5"></i>
                Barang Saya
            </span>
            <span class="d-flex align-items-center gap-2">
                <span class="badge bg-success-subtle text-success rounded-pill">
                    <?= (int) ($stats['total'] ?? 0) ?>
                </span>
                <i class="bi bi-chevron-right text-muted small"></i>
            </span>
        </a>

        <a href="<?= base_url('aktivitas') ?>" class="profile-menu-item border-bottom">
            <span class="d-flex align-items-center gap-3 small fw-semibold">
                <i class="bi bi-arrow-left-right text-success fs-5"></i>
                Aktivitas Klaim
            </span>
            <span class="d-flex align-items-center gap-2">
                <?php if ((int) ($incomingPending ?? 0) > 0): ?>
                    <span class="badge bg-success text-white rounded-pill">
                        <?= (int) $incomingPending ?> Baru
                    </span>
                <?php endif; ?>
                <i class="bi bi-chevron-right text-muted small"></i>
            </span>
        </a>

        <a href="<?= base_url('obrolan') ?>" class="profile-menu-item border-bottom">
            <span class="d-flex align-items-center gap-3 small fw-semibold">
                <i class="bi bi-chat-dots text-success fs-5"></i>
                Obrolan
            </span>
            <i class="bi bi-chevron-right text-muted small"></i>
        </a>

        <a href="<?= base_url('riwayat') ?>" class="profile-menu-item border-bottom">
            <span class="d-flex align-items-center gap-3 small fw-semibold">
                <i class="bi bi-clock-history text-success fs-5"></i>
                Riwayat Transaksi
            </span>
            <i class="bi bi-chevron-right text-muted small"></i>
        </a>

        <a href="<?= base_url('ulasan') ?>" class="profile-menu-item border-bottom">
            <span class="d-flex align-items-center gap-3 small fw-semibold">
                <i class="bi bi-star text-success fs-5"></i>
                Ulasan & Rating
            </span>
            <span class="d-flex align-items-center gap-2">
                <?php if ((int) ($ratingSummary['count'] ?? 0) > 0): ?>
                    <span class="badge bg-warning-subtle text-dark rounded-pill">
                        <i class="bi bi-star-fill text-warning me-1"></i><?= esc(number_format((float) $ratingSummary['average'], 1)) ?>
                    </span>
                <?php endif; ?>
                <i class="bi bi-chevron-right text-muted small"></i>
            </span>
        </a>

        <a href="<?= base_url('akun/edit') ?>" class="profile-menu-item border-bottom">
            <span class="d-flex align-items-center gap-3 small fw-semibold">
                <i class="bi bi-person-gear text-success fs-5"></i>
                Edit Profil & Foto
            </span>
            <i class="bi bi-chevron-right text-muted small"></i>
        </a>

        <a href="<?= base_url('akun/sandi') ?>" class="profile-menu-item border-bottom">
            <span class="d-flex align-items-center gap-3 small fw-semibold">
                <i class="bi bi-shield-lock text-success fs-5"></i>
                Ubah Kata Sandi
            </span>
            <i class="bi bi-chevron-right text-muted small"></i>
        </a>

        <a href="<?= base_url('laporan') ?>" class="profile-menu-item border-bottom">
            <span class="d-flex align-items-center gap-3 small fw-semibold">
                <i class="bi bi-flag text-success fs-5"></i>
                Laporan Saya
            </span>
            <i class="bi bi-chevron-right text-muted small"></i>
        </a>

        <a href="<?= base_url('jelajahi') ?>" class="profile-menu-item">
            <span class="d-flex align-items-center gap-3 small fw-semibold">
                <i class="bi bi-box-seam text-success fs-5"></i>
                Jelajahi Barang Sekitar
            </span>
            <i class="bi bi-chevron-right text-muted small"></i>
        </a>
    </div>

    <!-- Tombol Keluar -->
    <form action="<?= base_url('keluar') ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-danger w-100 rounded-pill py-2 fw-semibold">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar dari Akun
        </button>
    </form>
</div>
<?= $this->endSection() ?>