<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $claimStatusMap = [
        'pending'   => ['label' => 'Menunggu', 'class' => 'bg-warning-subtle text-dark'],
        'accepted'  => ['label' => 'Diterima', 'class' => 'bg-success-subtle text-success'],
        'rejected'  => ['label' => 'Ditolak', 'class' => 'bg-danger-subtle text-danger'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-secondary-subtle text-secondary'],
    ];

    $formatWaUrl = static function (?string $phone, string $itemTitle): ?string {
        if (! $phone) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (! $digits) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }
        $text = rawurlencode('Halo, terkait serah terima barang "' . $itemTitle . '" di aplikasi Brukt.');
        return 'https://wa.me/' . $digits . '?text=' . $text;
    };

    $buildTabUrl = static function (string $tab, string $status = ''): string {
        $params = ['tab' => $tab];
        if ($status !== '') {
            $params['status'] = $status;
        }
        return base_url('aktivitas') . '?' . http_build_query($params);
    };
?>

<div class="p-3">
    <!-- Header -->
    <div class="mb-3">
        <h1 class="h6 fw-bold mb-0">Aktivitas Klaim</h1>
        <div class="text-muted" style="font-size: 0.74rem;">Kelola pengajuan hibah & tukar barang Anda</div>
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

    <!-- Tab Utama: Klaim Masuk / Pengajuan Saya -->
    <div class="d-flex gap-2 mb-2">
        <a href="<?= esc($buildTabUrl('masuk')) ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $activeTab === 'masuk' ? 'btn-success' : 'btn-light border text-muted' ?>">
            Klaim Masuk
            <?php if (($incomingPending ?? 0) > 0): ?>
                <span class="badge rounded-pill <?= $activeTab === 'masuk' ? 'bg-white text-success' : 'bg-success text-white' ?> ms-1">
                    <?= (int) $incomingPending ?>
                </span>
            <?php endif; ?>
        </a>
        <a href="<?= esc($buildTabUrl('keluar')) ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $activeTab === 'keluar' ? 'btn-success' : 'btn-light border text-muted' ?>">
            Pengajuan Saya
        </a>
    </div>

    <!-- Filter Status -->
    <div class="chip-scroll mb-3">
        <a href="<?= esc($buildTabUrl($activeTab, '')) ?>" class="chip-item <?= $activeStatus === '' ? 'active' : '' ?>">
            Semua
        </a>
        <a href="<?= esc($buildTabUrl($activeTab, 'pending')) ?>" class="chip-item <?= $activeStatus === 'pending' ? 'active' : '' ?>">
            Menunggu
        </a>
        <a href="<?= esc($buildTabUrl($activeTab, 'accepted')) ?>" class="chip-item <?= $activeStatus === 'accepted' ? 'active' : '' ?>">
            Diterima
        </a>
        <a href="<?= esc($buildTabUrl($activeTab, 'rejected')) ?>" class="chip-item <?= $activeStatus === 'rejected' ? 'active' : '' ?>">
            Ditolak
        </a>
        <a href="<?= esc($buildTabUrl($activeTab, 'cancelled')) ?>" class="chip-item <?= $activeStatus === 'cancelled' ? 'active' : '' ?>">
            Dibatalkan
        </a>
    </div>

    <!-- Daftar Klaim -->
    <?php if (empty($claims)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center my-3">
            <div class="text-success opacity-75 mb-2" style="font-size: 2.4rem;">
                <i class="bi bi-arrow-left-right"></i>
            </div>
            <h2 class="h6 fw-bold mb-1">
                <?= $activeTab === 'masuk' ? 'Belum ada klaim masuk' : 'Belum ada pengajuan' ?>
            </h2>
            <p class="text-muted small mb-3">
                <?= $activeTab === 'masuk'
                    ? 'Pengajuan dari pengguna lain untuk barang Anda akan tampil di sini.'
                    : 'Jelajahi katalog untuk mengklaim hibah atau mengajukan tukar barang.' ?>
            </p>
            <a href="<?= base_url($activeTab === 'masuk' ? 'barang/tambah' : 'beranda') ?>" class="btn btn-success btn-sm rounded-pill px-4">
                <?= $activeTab === 'masuk' ? 'Posting Barang' : 'Jelajahi Beranda' ?>
            </a>
        </div>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($claims as $claim): ?>
                <?php
                    $isHibah      = ($claim['claim_type'] ?? 'hibah') === 'hibah';
                    $statusInfo   = $claimStatusMap[$claim['status']] ?? $claimStatusMap['pending'];
                    $hasItemPhoto = ! empty($claim['item_photo']) && is_file(FCPATH . $claim['item_photo']);
                    $hasOfferImg  = ! empty($claim['barter_offer_photo']) && is_file(FCPATH . $claim['barter_offer_photo']);

                    $counterpartName  = $activeTab === 'masuk'
                        ? ($claim['claimer_name'] ?? 'Pengguna')
                        : ($claim['owner_name'] ?? 'Pemilik');
                    $counterpartPhone = $activeTab === 'masuk'
                        ? ($claim['claimer_phone'] ?? null)
                        : ($claim['owner_phone'] ?? null);
                    $waUrl = $claim['status'] === 'accepted'
                        ? $formatWaUrl($counterpartPhone, (string) $claim['item_title'])
                        : null;
                ?>
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <!-- Header Barang & Status -->
                    <div class="d-flex gap-3">
                        <a href="<?= base_url('barang/' . $claim['item_id']) ?>" class="text-decoration-none">
                            <?php if ($hasItemPhoto): ?>
                                <img src="<?= base_url($claim['item_photo']) ?>" alt="<?= esc($claim['item_title']) ?>" class="claim-item-thumb">
                            <?php else: ?>
                                <div class="claim-item-thumb-fallback">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                            <?php endif; ?>
                        </a>

                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                <span class="badge rounded-pill <?= $isHibah ? 'bg-success text-white' : 'bg-warning text-dark' ?>" style="font-size: 0.64rem;">
                                    <?= $isHibah ? 'Hibah' : 'Tukar' ?>
                                </span>
                                <span class="badge rounded-pill <?= esc($statusInfo['class']) ?>" style="font-size: 0.64rem;">
                                    <?= esc($statusInfo['label']) ?>
                                </span>
                            </div>

                            <a href="<?= base_url('barang/' . $claim['item_id']) ?>" class="text-decoration-none text-dark">
                                <h2 class="fw-semibold mb-1 line-clamp-2" style="font-size: 0.88rem; line-height: 1.3;">
                                    <?= esc($claim['item_title']) ?>
                                </h2>
                            </a>

                            <div class="text-muted" style="font-size: 0.72rem;">
                                <?= $activeTab === 'masuk' ? 'Pemohon:' : 'Pemilik:' ?>
                                <strong class="text-dark"><?= esc($counterpartName) ?></strong>
                                &bull; <?= ! empty($claim['created_at']) ? esc(date('d M, H:i', strtotime($claim['created_at']))) : '' ?>
                            </div>
                        </div>
                    </div>

                    <!-- Rincian Barang Tawaran (khusus tipe Tukar) -->
                    <?php if (! $isHibah && ! empty($claim['barter_offer_title'])): ?>
                        <div class="barter-offer-box d-flex align-items-center gap-2 mt-2">
                            <?php if ($hasOfferImg): ?>
                                <a href="<?= base_url($claim['barter_offer_photo']) ?>" target="_blank" rel="noopener noreferrer">
                                    <img src="<?= base_url($claim['barter_offer_photo']) ?>" alt="<?= esc($claim['barter_offer_title']) ?>" class="barter-offer-thumb">
                                </a>
                            <?php else: ?>
                                <div class="barter-offer-thumb d-flex align-items-center justify-content-center bg-warning-subtle text-dark">
                                    <i class="bi bi-arrow-left-right"></i>
                                </div>
                            <?php endif; ?>
                            <div class="min-w-0">
                                <div class="text-muted" style="font-size: 0.68rem;">Ditawarkan untuk ditukar:</div>
                                <div class="fw-semibold small text-truncate"><?= esc($claim['barter_offer_title']) ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Catatan / Pesan -->
                    <?php if (! empty($claim['notes'])): ?>
                        <div class="bg-light rounded-3 p-2 mt-2 small text-body" style="white-space: pre-line; font-size: 0.78rem;">
                            "<?= esc($claim['notes']) ?>"
                        </div>
                    <?php endif; ?>

                    <!-- Tombol Aksi sesuai Peran & Status -->
                    <?php if ($activeTab === 'masuk' && $claim['status'] === 'pending'): ?>
                        <div class="d-flex gap-2 mt-3 pt-2 border-top">
                            <form action="<?= base_url('klaim/' . $claim['id'] . '/tolak') ?>" method="post" class="flex-fill">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-pill fw-semibold">
                                    <i class="bi bi-x-lg me-1"></i> Tolak
                                </button>
                            </form>
                            <form action="<?= base_url('klaim/' . $claim['id'] . '/terima') ?>" method="post" class="flex-fill">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-success btn-sm w-100 rounded-pill fw-semibold">
                                    <i class="bi bi-check-lg me-1"></i> Terima
                                </button>
                            </form>
                        </div>
                    <?php elseif ($activeTab === 'keluar' && $claim['status'] === 'pending'): ?>
                        <div class="d-flex justify-content-end mt-3 pt-2 border-top">
                            <form action="<?= base_url('klaim/' . $claim['id'] . '/batal') ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3" style="font-size: 0.75rem;">
                                    Batalkan Pengajuan
                                </button>
                            </form>
                        </div>
                    <?php elseif ($claim['status'] === 'accepted'): ?>
                        <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top align-items-center justify-content-between">
                            <?php if ($waUrl): ?>
                                <a href="<?= esc($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
                                    <i class="bi bi-whatsapp me-1"></i> Hubungi <?= $activeTab === 'masuk' ? 'Pemohon' : 'Pemilik' ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted" style="font-size: 0.72rem;">
                                    <i class="bi bi-info-circle me-1"></i>Nomor WhatsApp belum dilengkapi.
                                </span>
                            <?php endif; ?>

                            <?php if ($activeTab === 'keluar' && $claim['item_status'] === 'reserved'): ?>
                                <form action="<?= base_url('klaim/' . $claim['id'] . '/batal') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3" style="font-size: 0.74rem;">
                                        Batalkan
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>