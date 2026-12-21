<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-3">
    <?= view('admin/_nav', ['activeAdminTab' => $activeAdminTab, 'openReportsCount' => $openReportsCount]) ?>

    <!-- Filter Status & Jenis -->
    <form method="get" action="<?= base_url('admin/laporan') ?>" class="card border-0 shadow-sm rounded-4 p-2 px-3 mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-5">
                <select name="status" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="open" <?= $activeStatus === 'open' ? 'selected' : '' ?>>Menunggu (Open)</option>
                    <option value="reviewed" <?= $activeStatus === 'reviewed' ? 'selected' : '' ?>>Ditinjau</option>
                    <option value="resolved" <?= $activeStatus === 'resolved' ? 'selected' : '' ?>>Selesai</option>
                </select>
            </div>
            <div class="col-5">
                <select name="type" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                    <option value="">Semua Jenis</option>
                    <option value="item" <?= $activeType === 'item' ? 'selected' : '' ?>>Laporan Barang</option>
                    <option value="user" <?= $activeType === 'user' ? 'selected' : '' ?>>Laporan Pengguna</option>
                </select>
            </div>
            <div class="col-2 d-grid">
                <a href="<?= base_url('admin/laporan') ?>" class="btn btn-light btn-sm border rounded-3" title="Reset">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </div>
    </form>

    <?php if (empty($reports)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
            <i class="bi bi-shield-check text-success fs-1 mb-2"></i>
            <div class="fw-semibold small">Tidak ada laporan sesuai filter</div>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($reports as $rep): ?>
                <?php
                    $isItemRep   = ! empty($rep['item_id']) || ! empty($rep['item_title']);
                    $meta        = \App\Models\ReportModel::getStatusMeta((string) $rep['status']);
                    $reasonLabel = \App\Models\ReportModel::getReasonLabel((string) $rep['reason']);
                    $createdLbl  = ! empty($rep['created_at']) ? date('d M Y, H:i', strtotime($rep['created_at'])) : '-';
                    $canHideItem = ! empty($rep['item_id'])
                        && ! in_array($rep['item_status'] ?? '', ['removed', 'completed'], true);
                ?>
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <span class="badge bg-light text-dark border rounded-pill" style="font-size: 0.65rem;">
                            #<?= (int) $rep['id'] ?> · <?= $isItemRep ? 'Barang' : 'Pengguna' ?>
                        </span>
                        <span class="badge rounded-pill <?= esc($meta['class']) ?>" style="font-size: 0.65rem;">
                            <?= esc($meta['label']) ?>
                        </span>
                    </div>

                    <div class="fw-bold small mb-1">
                        <?= esc($isItemRep ? ($rep['item_title'] ?? 'Barang telah dihapus') : ($rep['reported_name'] ?? 'Pengguna telah dihapus')) ?>
                    </div>

                    <div class="text-danger fw-semibold" style="font-size: 0.74rem;">
                        <i class="bi bi-flag me-1"></i><?= esc($reasonLabel) ?>
                    </div>

                    <?php if (! empty($rep['description'])): ?>
                        <div class="bg-light border rounded-3 p-2 mt-2 text-secondary" style="font-size: 0.74rem;">
                            <?= nl2br(esc($rep['description'])) ?>
                        </div>
                    <?php endif; ?>

                    <div class="text-muted mt-2" style="font-size: 0.7rem;">
                        <div>Pelapor: <strong><?= esc($rep['reporter_name'] ?? 'Pengguna') ?></strong> · <?= esc($createdLbl) ?></div>
                        <?php if (! empty($rep['reported_name'])): ?>
                            <div>Pihak terkait: <strong><?= esc($rep['reported_name']) ?></strong>
                                <?= (int) ($rep['reported_is_active'] ?? 1) === 0 ? '<span class="text-danger">(Nonaktif)</span>' : '' ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top">
                        <?php if (! empty($rep['item_id']) && ($rep['item_status'] ?? '') !== 'removed'): ?>
                            <a href="<?= esc(base_url('barang/' . $rep['item_id'])) ?>" target="_blank"
                               class="btn btn-outline-secondary btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                Lihat Barang
                            </a>
                        <?php endif; ?>

                        <?php if ($rep['status'] === 'open'): ?>
                            <form action="<?= esc(base_url('admin/laporan/' . $rep['id'] . '/status')) ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="reviewed">
                                <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                    Tandai Ditinjau
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($rep['status'] !== 'resolved'): ?>
                            <form action="<?= esc(base_url('admin/laporan/' . $rep['id'] . '/status')) ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="resolved">
                                <button type="submit" class="btn btn-success btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                    Selesaikan
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($canHideItem): ?>
                            <form action="<?= esc(base_url('admin/laporan/' . $rep['id'] . '/status')) ?>" method="post"
                                  onsubmit="return confirm('Sembunyikan barang ini dari katalog dan tandai laporan selesai?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="resolved">
                                <input type="hidden" name="hide_item" value="1">
                                <button type="submit" class="btn btn-danger btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                    Sembunyikan Barang &amp; Selesai
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($rep['status'] === 'resolved'): ?>
                            <form action="<?= esc(base_url('admin/laporan/' . $rep['id'] . '/status')) ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="open">
                                <button type="submit" class="btn btn-outline-warning text-dark btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                    Buka Kembali
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>