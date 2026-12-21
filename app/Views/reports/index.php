<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-3">
    <!-- Header -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= base_url('akun') ?>"
           class="btn btn-light btn-sm rounded-circle border"
           aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1 class="h6 fw-bold mb-0">Laporan Saya</h1>
            <div class="text-muted" style="font-size: 0.74rem;">
                Pantau status laporan barang dan pengguna yang pernah Anda kirim
            </div>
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

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- Filter Status -->
    <?php
        $filters = [
            ''         => 'Semua',
            'open'     => 'Menunggu',
            'reviewed' => 'Ditinjau',
            'resolved' => 'Selesai',
        ];
    ?>
    <div class="d-flex gap-2 overflow-auto pb-2 mb-2">
        <?php foreach ($filters as $val => $label): ?>
            <?php
                $isActive = $activeStatus === $val;
                $url = $val === '' ? base_url('laporan') : base_url('laporan?status=' . $val);
            ?>
            <a href="<?= esc($url) ?>"
               class="btn btn-sm rounded-pill px-3 flex-shrink-0 <?= $isActive ? 'btn-success' : 'btn-light border text-muted' ?>"
               style="font-size: 0.76rem;">
                <?= esc($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Daftar Laporan -->
    <?php if (empty($reports)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
            <i class="bi bi-shield-check text-success fs-1 mb-2"></i>
            <div class="fw-semibold small mb-1">Belum ada laporan</div>
            <p class="text-muted mb-0" style="font-size: 0.76rem;">
                <?= $activeStatus !== ''
                    ? 'Tidak ada laporan dengan status ini.'
                    : 'Jika Anda menemukan barang atau perilaku mencurigakan, gunakan tombol Laporkan pada halaman barang atau detail transaksi.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($reports as $report): ?>
                <?php
                    $isItemReport = ! empty($report['item_id']) || (! empty($report['item_title']));
                    $meta         = \App\Models\ReportModel::getStatusMeta((string) $report['status']);
                    $reasonLabel  = \App\Models\ReportModel::getReasonLabel((string) $report['reason']);
                    $targetName   = $isItemReport
                        ? ($report['item_title'] ?? 'Barang telah dihapus')
                        : ($report['reported_user_name'] ?? 'Pengguna telah dihapus');
                    $createdLabel = ! empty($report['created_at'])
                        ? date('d M Y, H:i', strtotime($report['created_at']))
                        : '-';
                ?>
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <span class="badge bg-light text-dark border rounded-pill" style="font-size: 0.66rem;">
                            <i class="bi <?= $isItemReport ? 'bi-box-seam' : 'bi-person' ?> me-1"></i>
                            <?= $isItemReport ? 'Laporan Barang' : 'Laporan Pengguna' ?>
                        </span>
                        <span class="badge rounded-pill <?= esc($meta['class']) ?>" style="font-size: 0.66rem;">
                            <?= esc($meta['label']) ?>
                        </span>
                    </div>

                    <div class="fw-semibold small mb-1"><?= esc($targetName) ?></div>
                    <div class="text-muted" style="font-size: 0.75rem;">
                        <i class="bi bi-flag text-danger me-1"></i><?= esc($reasonLabel) ?>
                    </div>

                    <?php if (! empty($report['description'])): ?>
                        <div class="bg-light border rounded-3 p-2 mt-2 text-secondary" style="font-size: 0.74rem;">
                            <?= nl2br(esc($report['description'])) ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center gap-2 mt-2 pt-2 border-top">
                        <span class="text-muted" style="font-size: 0.7rem;">
                            <i class="bi bi-clock me-1"></i><?= esc($createdLabel) ?>
                        </span>

                        <div class="d-flex gap-1">
                            <?php if (! empty($report['item_id']) && ($report['item_status'] ?? '') !== 'removed'): ?>
                                <a href="<?= esc(base_url('barang/' . $report['item_id'])) ?>"
                                   class="btn btn-outline-success btn-sm rounded-pill py-0 px-2"
                                   style="font-size: 0.7rem;">
                                    Lihat Barang
                                </a>
                            <?php endif; ?>

                            <?php if ($report['status'] === 'open'): ?>
                                <form action="<?= esc(base_url('laporan/' . $report['id'] . '/hapus')) ?>"
                                      method="post"
                                      onsubmit="return confirm('Batalkan laporan ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                            class="btn btn-outline-danger btn-sm rounded-pill py-0 px-2"
                                            style="font-size: 0.7rem;">
                                        Batalkan
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>