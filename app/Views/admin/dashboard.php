<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-3">
    <?= view('admin/_nav', ['activeAdminTab' => $activeAdminTab, 'openReportsCount' => $openReportsCount]) ?>

    <!-- Kartu Statistik -->
    <div class="row g-2 mb-3">
        <div class="col-6">
            <a href="<?= base_url('admin/pengguna') ?>" class="card border-0 shadow-sm rounded-4 p-3 text-decoration-none text-dark h-100">
                <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-people text-success me-1"></i>Pengguna</div>
                <div class="fs-4 fw-bold lh-sm mt-1"><?= (int) $stats['users_total'] ?></div>
                <div class="text-muted" style="font-size: 0.68rem;"><?= (int) $stats['users_active'] ?> aktif</div>
            </a>
        </div>
        <div class="col-6">
            <a href="<?= base_url('admin/barang') ?>" class="card border-0 shadow-sm rounded-4 p-3 text-decoration-none text-dark h-100">
                <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-box-seam text-success me-1"></i>Barang</div>
                <div class="fs-4 fw-bold lh-sm mt-1"><?= (int) $stats['items_total'] ?></div>
                <div class="text-muted" style="font-size: 0.68rem;">
                    <?= (int) $stats['items_available'] ?> tersedia · <?= (int) $stats['items_removed'] ?> disembunyikan
                </div>
            </a>
        </div>
        <div class="col-6">
            <a href="<?= base_url('admin/laporan?status=open') ?>" class="card border-0 shadow-sm rounded-4 p-3 text-decoration-none text-dark h-100">
                <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-flag text-danger me-1"></i>Laporan Terbuka</div>
                <div class="fs-4 fw-bold lh-sm mt-1 <?= (int) $stats['reports_open'] > 0 ? 'text-danger' : '' ?>">
                    <?= (int) $stats['reports_open'] ?>
                </div>
                <div class="text-muted" style="font-size: 0.68rem;">
                    <?= (int) $stats['reports_review'] ?> ditinjau · <?= (int) $stats['reports_done'] ?> selesai
                </div>
            </a>
        </div>
        <div class="col-6">
            <a href="<?= base_url('admin/transaksi') ?>" class="card border-0 shadow-sm rounded-4 p-3 text-decoration-none text-dark h-100">
                <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-patch-check text-success me-1"></i>Transaksi Selesai</div>
                <div class="fs-4 fw-bold lh-sm mt-1"><?= (int) $stats['tx_completed'] ?></div>
                <div class="text-muted" style="font-size: 0.68rem;">
                    <?= (int) $stats['tx_ongoing'] ?> berjalan · <?= (int) $stats['claims_pending'] ?> klaim pending
                </div>
            </a>
        </div>
    </div>

    <!-- Rating Komunitas -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted" style="font-size: 0.72rem;">Rata-rata Ulasan Komunitas</div>
                <div class="fw-bold fs-5">
                    <i class="bi bi-star-fill text-warning me-1"></i>
                    <?= (int) $stats['reviews_total'] > 0 ? esc(number_format((float) $stats['rating_avg'], 1)) : '—' ?>
                    <span class="text-muted fw-normal small">/ 5</span>
                </div>
            </div>
            <span class="badge bg-light text-dark border rounded-pill">
                <?= (int) $stats['reviews_total'] ?> ulasan
            </span>
        </div>
    </div>

    <!-- Laporan Terbuka Terbaru -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 fw-bold mb-0">Laporan Perlu Tinjauan</h2>
            <a href="<?= base_url('admin/laporan?status=open') ?>" class="small text-success text-decoration-none fw-semibold">
                Lihat semua
            </a>
        </div>

        <?php if (empty($recentReports)): ?>
            <div class="text-center text-muted py-3 small">
                <i class="bi bi-shield-check text-success fs-4 d-block mb-1"></i>
                Tidak ada laporan terbuka saat ini.
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($recentReports as $rep): ?>
                    <?php
                        $isItemRep = ! empty($rep['item_id']) || ! empty($rep['item_title']);
                        $target    = $isItemRep
                            ? ($rep['item_title'] ?? 'Barang')
                            : ($rep['reported_name'] ?? 'Pengguna');
                    ?>
                    <a href="<?= base_url('admin/laporan?status=open') ?>"
                       class="bg-light border rounded-3 p-2 text-decoration-none text-dark d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="fw-semibold small text-truncate">
                                #<?= (int) $rep['id'] ?> · <?= esc($target) ?>
                            </div>
                            <div class="text-muted text-truncate" style="font-size: 0.7rem;">
                                <?= esc(\App\Models\ReportModel::getReasonLabel((string) $rep['reason'])) ?>
                                · oleh <?= esc($rep['reporter_name'] ?? 'Pengguna') ?>
                            </div>
                        </div>
                        <span class="badge bg-warning-subtle text-dark rounded-pill flex-shrink-0" style="font-size: 0.62rem;">
                            Open
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Barang Terbaru -->
    <div class="card border-0 shadow-sm rounded-4 p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 fw-bold mb-0">Barang Terbaru</h2>
            <a href="<?= base_url('admin/barang') ?>" class="small text-success text-decoration-none fw-semibold">
                Kelola
            </a>
        </div>

        <?php if (empty($recentItems)): ?>
            <div class="text-muted small text-center py-2">Belum ada barang terdaftar.</div>
        <?php else: ?>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($recentItems as $item): ?>
                    <?php
                        $stClass = match ($item['status']) {
                            'available' => 'bg-success-subtle text-success',
                            'removed'   => 'bg-danger-subtle text-danger',
                            default     => 'bg-secondary-subtle text-secondary',
                        };
                    ?>
                    <div class="d-flex justify-content-between align-items-center gap-2 border-bottom pb-2">
                        <div class="min-w-0">
                            <a href="<?= esc(base_url('barang/' . $item['id'])) ?>" class="fw-semibold small text-dark text-decoration-none text-truncate d-block">
                                <?= esc($item['title']) ?>
                            </a>
                            <div class="text-muted" style="font-size: 0.7rem;">
                                <?= esc($item['owner_name'] ?? 'Pengguna') ?> · <?= esc($item['type'] === 'tukar' ? 'Tukar' : 'Hibah') ?>
                            </div>
                        </div>
                        <span class="badge rounded-pill flex-shrink-0 <?= $stClass ?>" style="font-size: 0.62rem;">
                            <?= esc($item['status']) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>