<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-3">
    <?= view('admin/_nav', ['activeAdminTab' => $activeAdminTab, 'openReportsCount' => $openReportsCount]) ?>

    <!-- Pencarian & Filter -->
    <form method="get" action="<?= base_url('admin/pengguna') ?>" class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="input-group input-group-sm mb-2">
            <input type="text" name="q" value="<?= esc($query) ?>" class="form-control rounded-start-3"
                   placeholder="Cari nama atau email pengguna...">
            <button type="submit" class="btn btn-success rounded-end-3 px-3">
                <i class="bi bi-search"></i>
            </button>
        </div>
        <div class="row g-2">
            <div class="col-6">
                <select name="role" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                    <option value="">Semua Role</option>
                    <option value="user" <?= $activeRole === 'user' ? 'selected' : '' ?>>User</option>
                    <option value="admin" <?= $activeRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <div class="col-6">
                <select name="status" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="active" <?= $activeStatus === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="inactive" <?= $activeStatus === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
        </div>
    </form>

    <?php if (empty($users)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
            <i class="bi bi-people text-muted fs-1 mb-2"></i>
            <div class="fw-semibold small">Tidak ada pengguna ditemukan</div>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($users as $u): ?>
                <?php
                    $isMe      = (int) $u['id'] === (int) $currentId;
                    $isActive  = (int) ($u['is_active'] ?? 1) === 1;
                    $isAdmin   = ($u['role'] ?? 'user') === 'admin';
                    $hasAvatar = ! empty($u['avatar']) && is_file(FCPATH . $u['avatar']);
                    $initial   = strtoupper(substr(trim((string) $u['name']), 0, 1));
                    $itemsCnt  = (int) ($itemCounts[(int) $u['id']] ?? 0);
                    $repCnt    = (int) ($reportCounts[(int) $u['id']] ?? 0);
                ?>
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <div class="d-flex align-items-center gap-3">
                        <?php if ($hasAvatar): ?>
                            <img src="<?= base_url($u['avatar']) ?>" alt="<?= esc($u['name']) ?>"
                                 class="rounded-circle object-fit-cover flex-shrink-0" style="width: 44px; height: 44px;">
                        <?php else: ?>
                            <div class="rounded-circle bg-success-subtle text-success fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 44px; height: 44px;">
                                <?= esc($initial) ?>
                            </div>
                        <?php endif; ?>

                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <span class="fw-bold small text-truncate"><?= esc($u['name']) ?></span>
                                <?php if ($isMe): ?>
                                    <span class="badge bg-light text-muted border rounded-pill" style="font-size: 0.6rem;">Anda</span>
                                <?php endif; ?>
                                <span class="badge rounded-pill <?= $isAdmin ? 'bg-success text-white' : 'bg-secondary-subtle text-secondary' ?>" style="font-size: 0.6rem;">
                                    <?= $isAdmin ? 'Admin' : 'User' ?>
                                </span>
                                <?php if (! $isActive): ?>
                                    <span class="badge bg-danger-subtle text-danger rounded-pill" style="font-size: 0.6rem;">Nonaktif</span>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted text-truncate" style="font-size: 0.72rem;"><?= esc($u['email']) ?></div>
                            <div class="text-muted" style="font-size: 0.68rem;">
                                <?= $itemsCnt ?> barang
                                <?php if ($repCnt > 0): ?>
                                    · <span class="text-danger fw-semibold"><?= $repCnt ?> laporan terbuka</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top">
                        <a href="<?= esc(base_url('ulasan/pengguna/' . $u['id'])) ?>" target="_blank"
                           class="btn btn-outline-secondary btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                            Reputasi
                        </a>

                        <?php if (! $isMe): ?>
                            <form action="<?= esc(base_url('admin/pengguna/' . $u['id'] . '/role')) ?>" method="post"
                                  onsubmit="return confirm('Ubah role pengguna ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="role" value="<?= $isAdmin ? 'user' : 'admin' ?>">
                                <button type="submit" class="btn btn-outline-success btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                    <?= $isAdmin ? 'Turunkan ke User' : 'Jadikan Admin' ?>
                                </button>
                            </form>

                            <form action="<?= esc(base_url('admin/pengguna/' . $u['id'] . '/status')) ?>" method="post"
                                  onsubmit="return confirm('<?= $isActive ? 'Nonaktifkan' : 'Aktifkan kembali' ?> akun ini?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn <?= $isActive ? 'btn-outline-danger' : 'btn-success' ?> btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                                    <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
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