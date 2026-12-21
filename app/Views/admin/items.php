<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-3">
    <?= view('admin/_nav', ['activeAdminTab' => $activeAdminTab, 'openReportsCount' => $openReportsCount]) ?>

    <!-- Pencarian & Filter -->
    <form method="get" action="<?= base_url('admin/barang') ?>" class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="input-group input-group-sm mb-2">
            <input type="text" name="q" value="<?= esc($query) ?>" class="form-control rounded-start-3"
                   placeholder="Cari judul barang, area, atau pemilik...">
            <button type="submit" class="btn btn-success rounded-end-3 px-3">
                <i class="bi bi-search"></i>
            </button>
        </div>
        <div class="row g-2">
            <div class="col-6">
                <select name="status" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="available" <?= $activeStatus === 'available' ? 'selected' : '' ?>>Tersedia</option>
                    <option value="completed" <?= $activeStatus === 'completed' ? 'selected' : '' ?>>Selesai</option>
                    <option value="removed" <?= $activeStatus === 'removed' ? 'selected' : '' ?>>Disembunyikan</option>
                </select>
            </div>
            <div class="col-6">
                <select name="type" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                    <option value="">Semua Tipe</option>
                    <option value="hibah" <?= $activeType === 'hibah' ? 'selected' : '' ?>>Hibah</option>
                    <option value="tukar" <?= $activeType === 'tukar' ? 'selected' : '' ?>>Tukar</option>
                </select>
            </div>
        </div>
    </form>

    <?php if (empty($items)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
            <i class="bi bi-box-seam text-muted fs-1 mb-2"></i>
            <div class="fw-semibold small">Tidak ada barang ditemukan</div>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($items as $item): ?>
                <?php
                    $hasPhoto  = ! empty($item['photo_path']) && is_file(FCPATH . $item['photo_path']);
                    $openReps  = (int) ($reportCounts[(int) $item['id']] ?? 0);
                    $badgeMeta = match ($item['status']) {
                        'available' => ['label' => 'Tersedia',      'class' => 'bg-success-subtle text-success'],
                        'completed' => ['label' => 'Selesai',       'class' => 'bg-secondary-subtle text-secondary'],
                        'removed'   => ['label' => 'Disembunyikan', 'class' => 'bg-danger-subtle text-danger'],
                        default     => ['label' => $item['status'], 'class' => 'bg-warning-subtle text-dark'],
                    };
                ?>
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <div class="d-flex gap-3">
                        <?php if ($hasPhoto): ?>
                            <img src="<?= base_url($item['photo_path']) ?>" alt="<?= esc($item['title']) ?>"
                                 class="rounded-3 object-fit-cover flex-shrink-0" style="width: 56px; height: 56px;">
                        <?php else: ?>
                            <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 56px; height: 56px;">
                                <i class="bi bi-box-seam text-muted fs-4"></i>
                            </div>
                        <?php endif; ?>

                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-bold small text-truncate"><?= esc($item['title']) ?></div>
                                <span class="badge rounded-pill flex-shrink-0 <?= esc($badgeMeta['class']) ?>" style="font-size: 0.62rem;">
                                    <?= esc($badgeMeta['label']) ?>
                                </span>
                            </div>

                            <div class="text-muted" style="font-size: 0.72rem;">
                                <?= esc($item['owner_name'] ?? 'Pengguna') ?>
                                · <?= esc($item['type'] === 'tukar' ? 'Tukar' : 'Hibah') ?>
                                <?php if (! empty($item['area_name'])): ?>
                                    · <?= esc($item['area_name']) ?>
                                <?php endif; ?>
                            </div>

                            <?php if ($openReps > 0): ?>
                                <div class="mt-1">
                                    <span class="badge bg-danger-subtle text-danger rounded-pill" style="font-size: 0.64rem;">
                                        <i class="bi bi-flag me-1"></i><?= $openReps ?> laporan terbuka
                                    </span>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex flex-wrap gap-1 mt-2">
                                <?php if ($item['status'] !== 'removed'): ?>
                                    <a href="<?= esc(base_url('barang/' . $item['id'])) ?>" target="_blank"
                                       class="btn btn-outline-secondary btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                        Lihat
                                    </a>
                                <?php endif; ?>

                                <?php if ($item['status'] === 'available'): ?>
                                    <form action="<?= esc(base_url('admin/barang/' . $item['id'] . '/status')) ?>" method="post"
                                          onsubmit="return confirm('Sembunyikan barang ini dari katalog publik?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="removed">
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                            Sembunyikan
                                        </button>
                                    </form>
                                <?php elseif ($item['status'] === 'removed'): ?>
                                    <form action="<?= esc(base_url('admin/barang/' . $item['id'] . '/status')) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="available">
                                        <button type="submit" class="btn btn-success btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                            Pulihkan
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>