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
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h6 fw-bold mb-0">Aktivitas Klaim</h1>
            <div class="text-muted" style="font-size: 0.74rem;">Kelola pengajuan & serah terima barang</div>
        </div>
        <a href="<?= base_url('riwayat') ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold" style="font-size: 0.75rem;">
            <i class="bi bi-clock-history me-1"></i>Riwayat
        </a>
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

    <?php $unreadChat = (int) ($unreadChatMap[(int) $claim['id']] ?? 0); ?>
<a href="<?= esc(base_url('klaim/' . $claim['id'] . '/obrolan')) ?>"
   class="btn btn-outline-success btn-sm rounded-pill py-0 px-2 fw-semibold d-inline-flex align-items-center gap-1"
   style="font-size: 0.72rem;">
    <i class="bi bi-chat-dots"></i>
    Obrolan
    <?php if ($unreadChat > 0): ?>
        <span class="badge bg-danger text-white rounded-pill" style="font-size: 0.6rem;">
            <?= $unreadChat ?>
        </span>
    <?php endif; ?>
</a>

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
                        <?php
                            $donorDone    = ! empty($claim['donor_confirmed_at']);
                            $receiverDone = ! empty($claim['receiver_confirmed_at']);
                            $isCompleted  = ! empty($claim['completed_at']) && ($claim['tx_status'] ?? '') === 'completed';
                            $myConfirmed  = $activeTab === 'masuk' ? $donorDone : $receiverDone;
                            $hasTx        = ! empty($claim['tx_id']);
                        ?>
                        <div class="handover-box mt-2">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold" style="font-size: 0.74rem;">
                                    <i class="bi bi-shield-check text-success me-1"></i>Status Serah Terima
                                </span>
                                <?php if ($isCompleted): ?>
                                    <span class="badge bg-success rounded-pill" style="font-size: 0.65rem;">Selesai</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-dark rounded-pill" style="font-size: 0.65rem;">Berlangsung</span>
                                <?php endif; ?>
                            </div>

                            <?php
                            $meetup = $meetupMap[(int) $claim['id']] ?? null;
                            $meetupBadgeMap = [
                                'proposed'    => ['label' => 'Menunggu Konfirmasi', 'class' => 'bg-warning-subtle text-dark'],
                                'rescheduled' => ['label' => 'Dijadwalkan Ulang', 'class' => 'bg-warning-subtle text-dark'],
                                'confirmed'   => ['label' => 'Terkonfirmasi', 'class' => 'bg-success-subtle text-success'],
                            ];
                            $meetupBadge = $meetup
                                ? ($meetupBadgeMap[$meetup['status']] ?? $meetupBadgeMap['proposed'])
                                : null;
                            $mapsUrl = ($meetup && $meetup['latitude'] !== null && $meetup['longitude'] !== null)
                                ? 'https://www.google.com/maps?q=' . $meetup['latitude'] . ',' . $meetup['longitude']
                                : null;
                        ?>
                        <div class="bg-light rounded-3 p-2 mt-2 border">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold" style="font-size: 0.74rem;">
                                    <i class="bi bi-calendar-event text-success me-1"></i>Jadwal & Titik Temu
                                </span>
                                <?php if ($meetupBadge): ?>
                                    <span class="badge rounded-pill <?= esc($meetupBadge['class']) ?>" style="font-size: 0.64rem;">
                                        <?= esc($meetupBadge['label']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($meetup): ?>
                                <div class="fw-semibold text-dark" style="font-size: 0.78rem;">
                                    <?= esc($meetup['meeting_point_name']) ?>
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    <i class="bi bi-clock me-1"></i><?= esc(date('d M Y, H:i', strtotime($meetup['scheduled_at']))) ?>
                                </div>
                                <?php if (! empty($meetup['meeting_point_address'])): ?>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        <i class="bi bi-geo-alt me-1"></i><?= esc($meetup['meeting_point_address']) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex flex-wrap gap-1 mt-2">
                                    <?php if (! $isCompleted && $meetup['status'] !== 'confirmed'): ?>
                                        <form action="<?= esc(base_url('klaim/' . $claim['id'] . '/jadwal/konfirmasi')) ?>" method="post">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-success btn-sm rounded-pill py-0 px-2 fw-semibold" style="font-size: 0.7rem;">
                                                <i class="bi bi-check2 me-1"></i>Setujui Jadwal
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (! $isCompleted): ?>
                                        <a href="<?= esc(base_url('klaim/' . $claim['id'] . '/jadwal')) ?>"
                                           class="btn btn-outline-success btn-sm rounded-pill py-0 px-2"
                                           style="font-size: 0.7rem;">
                                            <i class="bi bi-pencil me-1"></i>Ubah
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($mapsUrl): ?>
                                        <a href="<?= esc($mapsUrl) ?>" target="_blank" rel="noopener noreferrer"
                                           class="btn btn-outline-secondary btn-sm rounded-pill py-0 px-2"
                                           style="font-size: 0.7rem;">
                                            <i class="bi bi-map me-1"></i>Peta
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php elseif (! $isCompleted): ?>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="text-muted" style="font-size: 0.72rem;">Belum ada jadwal disepakati.</span>
                                    <a href="<?= esc(base_url('klaim/' . $claim['id'] . '/jadwal')) ?>"
                                       class="btn btn-outline-success btn-sm rounded-pill py-0 px-2 fw-semibold"
                                       style="font-size: 0.7rem;">
                                        <i class="bi bi-plus-lg me-1"></i>Atur Jadwal
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="text-muted" style="font-size: 0.72rem;">Tidak ada catatan jadwal temu.</div>
                            <?php endif; ?>
                        </div>

                            <div class="d-flex flex-wrap gap-2" style="font-size: 0.72rem;">
                                <span class="<?= $donorDone ? 'text-success fw-semibold' : 'text-muted' ?>">
                                    <i class="bi <?= $donorDone ? 'bi-check-circle-fill' : 'bi-circle' ?> me-1"></i>
                                    Pemilik <?= $donorDone ? 'Sudah' : 'Belum' ?>
                                </span>
                                <span class="<?= $receiverDone ? 'text-success fw-semibold' : 'text-muted' ?>">
                                    <i class="bi <?= $receiverDone ? 'bi-check-circle-fill' : 'bi-circle' ?> me-1"></i>
                                    Penerima <?= $receiverDone ? 'Sudah' : 'Belum' ?>
                                </span>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top align-items-center justify-content-between">
                            <?php if ($isCompleted && $hasTx): ?>
                                <a href="<?= base_url('riwayat/' . $claim['tx_id']) ?>" class="btn btn-outline-success btn-sm w-100 rounded-pill fw-semibold">
                                    <i class="bi bi-receipt me-1"></i> Lihat Bukti Serah Terima
                                </a>
                            <?php else: ?>
                                <div class="d-flex flex-wrap gap-2 w-100">
                                    <?php if (! $myConfirmed): ?>
                                        <button
                                            type="button"
                                            class="btn btn-success btn-sm rounded-pill flex-fill fw-semibold"
                                            data-bs-toggle="modal"
                                            data-bs-target="#confirmHandoverModal"
                                            data-confirm-url="<?= esc(base_url('klaim/' . $claim['id'] . '/konfirmasi')) ?>"
                                            data-item-title="<?= esc($claim['item_title']) ?>"
                                        >
                                            <i class="bi bi-check2-circle me-1"></i> Konfirmasi Serah Terima
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= $hasTx ? base_url('riwayat/' . $claim['tx_id']) : '#' ?>"
                                           class="btn btn-outline-success btn-sm rounded-pill flex-fill fw-semibold">
                                            <i class="bi bi-hourglass-split me-1"></i> Menunggu Pihak Lain
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($waUrl): ?>
                                        <a href="<?= esc($waUrl) ?>" target="_blank" rel="noopener noreferrer"
                                        class="btn btn-outline-success btn-sm rounded-pill px-3"
                                        aria-label="Hubungi via WhatsApp">
                                            <i class="bi bi-whatsapp"></i>
                                        </a>
                                    <?php endif; ?>

                                    <button
                                        type="button"
                                        class="btn btn-outline-danger btn-sm rounded-pill px-2"
                                        data-bs-toggle="modal"
                                        data-bs-target="#cancelHandoverModal"
                                        data-cancel-url="<?= esc(base_url('klaim/' . $claim['id'] . '/batalkan-serah-terima')) ?>"
                                        data-item-title="<?= esc($claim['item_title']) ?>"
                                        title="Batalkan serah terima"
                                        aria-label="Batalkan serah terima"
                                    >
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<!-- Modal Konfirmasi Serah Terima -->
<div class="modal fade" id="confirmHandoverModal" tabindex="-1" aria-labelledby="confirmHandoverLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h3 class="modal-title h6 fw-bold" id="confirmHandoverLabel">Konfirmasi Serah Terima?</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small text-muted">
                Pastikan barang <strong id="confirmHandoverTitle" class="text-dark"></strong> sudah benar-benar diserahkan atau diterima secara langsung. Status barang akan berubah menjadi <strong>Tersalurkan</strong> setelah kedua pihak mengonfirmasi.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Belum</button>
                <form id="confirmHandoverForm" method="post" action="">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-semibold">Ya, Sudah Serah Terima</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Batalkan Serah Terima -->
<div class="modal fade" id="cancelHandoverModal" tabindex="-1" aria-labelledby="cancelHandoverLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h3 class="modal-title h6 fw-bold" id="cancelHandoverLabel">Batalkan Serah Terima?</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small text-muted">
                Serah terima untuk <strong id="cancelHandoverTitle" class="text-dark"></strong> akan dibatalkan dan barang kembali tersedia di katalog publik.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Kembali</button>
                <form id="cancelHandoverForm" method="post" action="">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3">Ya, Batalkan</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const confirmModal = document.getElementById('confirmHandoverModal');
    if (confirmModal) {
        confirmModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            confirmModal.querySelector('#confirmHandoverForm').setAttribute('action', btn.getAttribute('data-confirm-url'));
            confirmModal.querySelector('#confirmHandoverTitle').textContent = btn.getAttribute('data-item-title');
        });
    }

    const cancelModal = document.getElementById('cancelHandoverModal');
    if (cancelModal) {
        cancelModal.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            cancelModal.querySelector('#cancelHandoverForm').setAttribute('action', btn.getAttribute('data-cancel-url'));
            cancelModal.querySelector('#cancelHandoverTitle').textContent = btn.getAttribute('data-item-title');
        });
    }
</script>
<?= $this->endSection() ?>
