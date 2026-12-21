<?php
    $activeTab   = $activeAdminTab ?? 'dashboard';
    $openReports = (int) ($openReportsCount ?? 0);

    $tabs = [
        'dashboard'    => ['url' => 'admin',           'icon' => 'bi-speedometer2',      'label' => 'Ringkasan'],
        'reports'      => ['url' => 'admin/laporan',   'icon' => 'bi-flag',              'label' => 'Laporan', 'badge' => $openReports],
        'items'        => ['url' => 'admin/barang',    'icon' => 'bi-box-seam',          'label' => 'Barang'],
        'users'        => ['url' => 'admin/pengguna',  'icon' => 'bi-people',            'label' => 'Pengguna'],
        'transactions' => ['url' => 'admin/transaksi', 'icon' => 'bi-arrow-left-right',  'label' => 'Transaksi'],
    ];
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <div class="d-flex align-items-center gap-2">
        <a href="<?= base_url('akun') ?>"
           class="btn btn-light btn-sm rounded-circle border"
           aria-label="Kembali ke Akun">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1 class="h6 fw-bold mb-0">
                <i class="bi bi-shield-lock text-success me-1"></i>Panel Admin
            </h1>
            <div class="text-muted" style="font-size: 0.72rem;">Pengelolaan & moderasi aplikasi Brukt</div>
        </div>
    </div>
    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 0.66rem;">
        Admin
    </span>
</div>

<div class="d-flex gap-2 overflow-auto pb-2 mb-2">
    <?php foreach ($tabs as $key => $tab): ?>
        <?php $isActive = $activeTab === $key; ?>
        <a href="<?= esc(base_url($tab['url'])) ?>"
           class="btn btn-sm rounded-pill px-3 flex-shrink-0 d-inline-flex align-items-center gap-1 <?= $isActive ? 'btn-success fw-semibold' : 'btn-light border text-muted' ?>"
           style="font-size: 0.76rem;">
            <i class="bi <?= esc($tab['icon']) ?>"></i>
            <?= esc($tab['label']) ?>
            <?php if (! empty($tab['badge'])): ?>
                <span class="badge bg-danger text-white rounded-pill ms-1" style="font-size: 0.62rem;">
                    <?= (int) $tab['badge'] ?>
                </span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>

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