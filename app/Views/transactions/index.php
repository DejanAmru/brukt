<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-3">
    <!-- Header -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= base_url('aktivitas') ?>" class="btn btn-light btn-sm rounded-circle" aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1 class="h6 fw-bold mb-0">Riwayat Transaksi</h1>
            <div class="text-muted" style="font-size: 0.74rem;">Catatan serah terima hibah & tukar barang Anda</div>
        </div>
    </div>

    <!-- Flash Alert -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle me-1"></i>
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Statistik -->
    <div class="row g-2 mb-3 text-center">
        <div class="col-4">
            <div class="card border-0 shadow-sm rounded-4 py-2 px-1">
                <div class="fw-bold text-success fs-5"><?= (int) ($stats['given'] ?? 0) ?></div>
                <div class="text-muted" style="font-size: 0.7rem;">Disalurkan</div>
            </div>
        </div>
        <div class="col-4">
            <div class="card border-0 shadow-sm rounded-4 py-2 px-1">
                <div class="fw-bold text-success fs-5"><?= (int) ($stats['received'] ?? 0) ?></div>
                <div class="text-muted" style="font-size: 0.7rem;">Diterima</div>
            </div>
        </div>
        <div class="col-4">
            <div class="card border-0 shadow-sm rounded-4 py-2 px-1">
                <div class="fw-bold text-warning fs-5"><?= (int) ($stats['ongoing'] ?? 0) ?></div>
                <div class="text-muted" style="font-size: 0.7rem;">Berlangsung</div>
            </div>
        </div>
    </div>

    <!-- Filter Status -->
    <div class="chip-scroll mb-3">
        <a href="<?= base_url('riwayat') ?>" class="chip-item <?= $activeFilter === '' ? 'active' : '' ?>">
            Semua (<?= (int) ($stats['total'] ?? 0) ?>)
        </a>
        <a href="<?= base_url('riwayat?status=completed') ?>" class="chip-item <?= $activeFilter === 'completed' ? 'active' : '' ?>">
            Selesai
        </a>
        <a href="<?= base_url('riwayat?status=ongoing') ?>" class="chip-item <?= $activeFilter === 'ongoing' ? 'active' : '' ?>">
            Menunggu Konfirmasi
        </a>
        <a href="<?= base_url('riwayat?status=cancelled') ?>" class="chip-item <?= $activeFilter === 'cancelled' ? 'active' : '' ?>">
            Dibatalkan
        </a>
    </div>

    <!-- Daftar Transaksi -->
    <?php if (empty($transactions)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center my-3">
            <div class="text-success opacity-75 mb-2" style="font-size: 2.3rem;">
                <i class="bi bi-clock-history"></i>
            </div>
            <h2 class="h6 fw-bold mb-1">Belum ada riwayat transaksi</h2>
            <p class="text-muted small mb-3">
                Transaksi akan tercatat di sini setelah klaim masuk tahap konfirmasi serah terima.
            </p>
            <a href="<?= base_url('aktivitas') ?>" class="btn btn-success btn-sm rounded-pill px-4">
                Lihat Aktivitas Klaim
            </a>
        </div>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($transactions as $tx): ?>
                <?php
                    $isDonor     = (int) $tx['donor_id'] === (int) $currentUser;
                    $isHibah     = ($tx['claim_type'] ?? 'hibah') === 'hibah';
                    $isCancelled = $tx['status'] === 'cancelled';
                    $isCompleted = ! $isCancelled && ! empty($tx['completed_at']);
                    $hasPhoto    = ! empty($tx['item_photo']) && is_file(FCPATH . $tx['item_photo']);

                    if ($isCancelled) {
                        $badgeText  = 'Dibatalkan';
                        $badgeClass = 'bg-danger-subtle text-danger';
                    } elseif ($isCompleted) {
                        $badgeText  = 'Selesai';
                        $badgeClass = 'bg-success-subtle text-success';
                    } else {
                        $badgeText  = 'Menunggu Konfirmasi';
                        $badgeClass = 'bg-warning-subtle text-dark';
                    }

                    $counterpartName = $isDonor ? ($tx['receiver_name'] ?? 'Penerima') : ($tx['donor_name'] ?? 'Pemilik');
                    $timestamp       = $tx['completed_at'] ?: $tx['updated_at'];
                ?>
                <a href="<?= base_url('riwayat/' . $tx['id']) ?>" class="text-decoration-none text-dark">
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <div class="d-flex gap-3">
                            <?php if ($hasPhoto): ?>
                                <img src="<?= base_url($tx['item_photo']) ?>" alt="<?= esc($tx['item_title']) ?>" class="claim-item-thumb">
                            <?php else: ?>
                                <div class="claim-item-thumb-fallback">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                            <?php endif; ?>

                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                    <span class="badge rounded-pill <?= $isHibah ? 'bg-success text-white' : 'bg-warning text-dark' ?>" style="font-size: 0.63rem;">
                                        <?= $isHibah ? 'Hibah' : 'Tukar' ?>
                                    </span>
                                    <span class="badge rounded-pill <?= esc($badgeClass) ?>" style="font-size: 0.63rem;">
                                        <?= esc($badgeText) ?>
                                    </span>
                                    <span class="badge rounded-pill bg-light text-muted border" style="font-size: 0.63rem;">
                                        <?= $isDonor ? 'Sebagai Pemilik' : 'Sebagai Penerima' ?>
                                    </span>
                                </div>

                                <h2 class="fw-semibold mb-1 line-clamp-2" style="font-size: 0.88rem; line-height: 1.3;">
                                    <?= esc($tx['item_title']) ?>
                                </h2>

                                <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.72rem;">
                                    <span class="text-truncate me-2">
                                        <?= $isDonor ? 'Penerima:' : 'Pemilik:' ?> <strong class="text-dark"><?= esc($counterpartName) ?></strong>
                                    </span>
                                    <span class="flex-shrink-0">
                                        <?= ! empty($timestamp) ? esc(date('d M Y', strtotime($timestamp))) : '' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>