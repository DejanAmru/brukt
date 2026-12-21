<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $isHibah      = ($tx['claim_type'] ?? 'hibah') === 'hibah';
    $isCancelled  = $tx['status'] === 'cancelled';
    $donorDone    = ! empty($tx['donor_confirmed_at']);
    $receiverDone = ! empty($tx['receiver_confirmed_at']);
    $isCompleted  = ! $isCancelled && ! empty($tx['completed_at']);
    $myConfirmed  = $isDonor ? $donorDone : $receiverDone;

    $hasItemPhoto  = ! empty($tx['item_photo']) && is_file(FCPATH . $tx['item_photo']);
    $hasOfferPhoto = ! empty($tx['barter_offer_photo']) && is_file(FCPATH . $tx['barter_offer_photo']);

    $counterpartName  = $isDonor ? ($tx['receiver_name'] ?? 'Penerima') : ($tx['donor_name'] ?? 'Pemilik');
    $counterpartPhone = $isDonor ? ($tx['receiver_phone'] ?? null) : ($tx['donor_phone'] ?? null);
    $counterpartyId   = $isDonor ? (int) $tx['receiver_id'] : (int) $tx['donor_id'];
    $counterpartyRole = $isDonor ? 'penerima' : 'pemilik barang';

    $myRev    = $myReview ?? null;
    $theirRev = $theirReview ?? null;

    $waUrl = null;
    if (! $isCancelled && ! $isCompleted && $counterpartPhone) {
        $digits = preg_replace('/[^0-9]/', '', $counterpartPhone);
        if ($digits) {
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            }
            $waUrl = 'https://wa.me/' . $digits . '?text=' . rawurlencode('Halo, terkait konfirmasi serah terima "' . $tx['item_title'] . '" di Brukt.');
        }
    }
?>

<div class="p-3">
    <!-- Navigasi Atas -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= base_url('riwayat') ?>" class="btn btn-light btn-sm rounded-circle" aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <span class="small fw-semibold text-muted">Transaksi #<?= (int) $tx['id'] ?></span>
        <div style="width: 32px;"></div>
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

    <!-- Banner Status Utama -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3 text-center">
        <?php if ($isCompleted): ?>
            <div class="text-success mb-1" style="font-size: 2.4rem;">
                <i class="bi bi-patch-check-fill"></i>
            </div>
            <h1 class="h6 fw-bold mb-1">Serah Terima Selesai</h1>
            <p class="text-muted small mb-0">
                Diselesaikan pada <?= esc(date('d M Y, H:i', strtotime($tx['completed_at']))) ?> WIB
            </p>
        <?php elseif ($isCancelled): ?>
            <div class="text-danger mb-1" style="font-size: 2.4rem;">
                <i class="bi bi-x-circle-fill"></i>
            </div>
            <h1 class="h6 fw-bold mb-1">Transaksi Dibatalkan</h1>
            <p class="text-muted small mb-0">Serah terima dibatalkan sebelum diselesaikan kedua pihak.</p>
        <?php else: ?>
            <div class="text-warning mb-1" style="font-size: 2.4rem;">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <h1 class="h6 fw-bold mb-1">Menunggu Konfirmasi Dua Arah</h1>
            <p class="text-muted small mb-0">
                <?= $myConfirmed
                    ? 'Anda sudah mengonfirmasi. Menunggu ' . esc($counterpartName) . ' mengonfirmasi.'
                    : 'Konfirmasi setelah serah terima barang dilakukan secara langsung.' ?>
            </p>
        <?php endif; ?>
    </div>

    <!-- Ringkasan Barang -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="d-flex gap-3">
            <a href="<?= base_url('barang/' . $tx['item_id']) ?>" class="text-decoration-none">
                <?php if ($hasItemPhoto): ?>
                    <img src="<?= base_url($tx['item_photo']) ?>" alt="<?= esc($tx['item_title']) ?>" class="claim-item-thumb">
                <?php else: ?>
                    <div class="claim-item-thumb-fallback">
                        <i class="bi bi-box-seam"></i>
                    </div>
                <?php endif; ?>
            </a>

            <div class="flex-grow-1 min-w-0">
                <span class="badge rounded-pill <?= $isHibah ? 'bg-success text-white' : 'bg-warning text-dark' ?> mb-1" style="font-size: 0.64rem;">
                    <?= $isHibah ? 'Hibah Gratis' : 'Tukar Barang' ?>
                </span>
                <a href="<?= base_url('barang/' . $tx['item_id']) ?>" class="text-decoration-none text-dark">
                    <h2 class="fw-bold mb-1 line-clamp-2" style="font-size: 0.9rem; line-height: 1.3;">
                        <?= esc($tx['item_title']) ?>
                    </h2>
                </a>
                <div class="text-muted" style="font-size: 0.72rem;">
                    <i class="bi bi-geo-alt-fill text-success me-1"></i><?= esc($tx['item_area']) ?>
                </div>
            </div>
        </div>

        <?php if (! $isHibah && ! empty($tx['barter_offer_title'])): ?>
            <div class="barter-offer-box d-flex align-items-center gap-2 mt-3">
                <?php if ($hasOfferPhoto): ?>
                    <a href="<?= base_url($tx['barter_offer_photo']) ?>" target="_blank" rel="noopener noreferrer">
                        <img src="<?= base_url($tx['barter_offer_photo']) ?>" alt="<?= esc($tx['barter_offer_title']) ?>" class="barter-offer-thumb">
                    </a>
                <?php else: ?>
                    <div class="barter-offer-thumb d-flex align-items-center justify-content-center bg-warning-subtle text-dark">
                        <i class="bi bi-arrow-left-right"></i>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="text-muted" style="font-size: 0.68rem;">Ditukar dengan:</div>
                    <div class="fw-semibold small text-truncate"><?= esc($tx['barter_offer_title']) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-2 mt-3 pt-2 border-top small">
            <div class="col-6">
                <div class="text-muted" style="font-size: 0.7rem;">Pemilik (Donor)</div>
                <div class="fw-semibold text-truncate">
                    <?= esc($tx['donor_name'] ?? 'Pemilik') ?>
                    <?= $isDonor ? '<span class="text-success">(Anda)</span>' : '' ?>
                </div>
            </div>
            <div class="col-6">
                <div class="text-muted" style="font-size: 0.7rem;">Penerima</div>
                <div class="fw-semibold text-truncate">
                    <?= esc($tx['receiver_name'] ?? 'Penerima') ?>
                    <?= ! $isDonor ? '<span class="text-success">(Anda)</span>' : '' ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Linimasa Konfirmasi -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <h2 class="small fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.4px;">Progres Serah Terima</h2>

        <div class="tx-timeline">
            <div class="tx-step is-done">
                <div class="tx-step-dot"><i class="bi bi-check"></i></div>
                <div class="small fw-semibold">Pengajuan Klaim Disetujui</div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    <?= ! empty($tx['claim_created_at']) ? esc(date('d M Y, H:i', strtotime($tx['claim_created_at']))) : 'Tercatat' ?>
                </div>
            </div>

            <div class="tx-step <?= $donorDone ? 'is-done' : '' ?>">
                <div class="tx-step-dot"><i class="bi <?= $donorDone ? 'bi-check' : 'bi-clock' ?>"></i></div>
                <div class="small fw-semibold">Konfirmasi Pemilik (<?= esc($tx['donor_name'] ?? 'Pemilik') ?>)</div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    <?= $donorDone ? esc(date('d M Y, H:i', strtotime($tx['donor_confirmed_at']))) . ' WIB' : 'Menunggu konfirmasi' ?>
                </div>
            </div>

            <div class="tx-step <?= $receiverDone ? 'is-done' : '' ?>">
                <div class="tx-step-dot"><i class="bi <?= $receiverDone ? 'bi-check' : 'bi-clock' ?>"></i></div>
                <div class="small fw-semibold">Konfirmasi Penerima (<?= esc($tx['receiver_name'] ?? 'Penerima') ?>)</div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    <?= $receiverDone ? esc(date('d M Y, H:i', strtotime($tx['receiver_confirmed_at']))) . ' WIB' : 'Menunggu konfirmasi' ?>
                </div>
            </div>

            <div class="tx-step <?= $isCompleted ? 'is-done' : ($isCancelled ? 'is-cancelled' : '') ?>">
                <div class="tx-step-dot">
                    <i class="bi <?= $isCompleted ? 'bi-check' : ($isCancelled ? 'bi-x' : 'bi-flag') ?>"></i>
                </div>
                <div class="small fw-semibold">
                    <?= $isCancelled ? 'Transaksi Dibatalkan' : 'Selesai & Barang Tersalurkan' ?>
                </div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    <?php if ($isCompleted): ?>
                        <?= esc(date('d M Y, H:i', strtotime($tx['completed_at']))) ?> WIB
                    <?php elseif ($isCancelled): ?>
                        Barang dikembalikan ke katalog publik
                    <?php else: ?>
                        Otomatis selesai setelah kedua pihak mengonfirmasi
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Jadwal & Titik Temu -->
    <?php if (! empty($meetup)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-calendar-event text-success me-1"></i> Jadwal & Titik Temu
                </h2>
                <span class="badge rounded-pill <?= $meetup['status'] === 'confirmed' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-dark' ?>" style="font-size: 0.68rem;">
                    <?= $meetup['status'] === 'confirmed' ? 'Terkonfirmasi' : ($meetup['status'] === 'rescheduled' ? 'Dijadwalkan Ulang' : 'Menunggu Konfirmasi') ?>
                </span>
            </div>
            <div class="fw-semibold small"><?= esc($meetup['meeting_point_name']) ?></div>
            <div class="text-muted small">
                <i class="bi bi-clock me-1"></i><?= esc(date('d M Y, H:i', strtotime($meetup['scheduled_at']))) ?>
            </div>
            <?php if (! empty($meetup['meeting_point_address'])): ?>
                <div class="text-muted small mt-1">
                    <i class="bi bi-geo-alt me-1"></i><?= esc($meetup['meeting_point_address']) ?>
                </div>
            <?php endif; ?>
            <?php if ($meetup['latitude'] !== null && $meetup['longitude'] !== null): ?>
                <a href="<?= esc('https://www.google.com/maps?q=' . $meetup['latitude'] . ',' . $meetup['longitude']) ?>"
                   target="_blank" rel="noopener noreferrer"
                   class="btn btn-outline-success btn-sm rounded-pill mt-2 align-self-start px-3">
                    <i class="bi bi-map me-1"></i> Buka di Google Maps
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Panel Aksi jika Masih Berlangsung -->
    <?php if (! $isCompleted && ! $isCancelled): ?>
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
            <div class="d-grid gap-2">
                <?php if (! $myConfirmed): ?>
                    <form action="<?= base_url('klaim/' . $tx['claim_id'] . '/konfirmasi') ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Konfirmasi Serah Terima Sekarang
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($waUrl): ?>
                    <a href="<?= esc($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success w-100 rounded-pill py-2 fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> Hubungi <?= esc($counterpartName) ?>
                    </a>
                <?php endif; ?>

                <form action="<?= base_url('klaim/' . $tx['claim_id'] . '/batalkan-serah-terima') ?>" method="post" onsubmit="return confirm('Batalkan serah terima ini? Barang akan kembali tersedia di katalog.');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-pill py-2">
                        Batalkan Serah Terima
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Ulasan & Rating (tampil setelah transaksi selesai) -->
    <?php if ($tx['status'] === 'completed' && ! empty($tx['completed_at'])): ?>
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-star-fill text-warning me-1"></i> Ulasan & Rating
                </h2>
                <?php if (! empty($myRev)): ?>
                    <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.66rem;">
                        Sudah Diulas
                    </span>
                <?php endif; ?>
            </div>

            <?php if (empty($myRev)): ?>
                <p class="text-muted small mb-2">
                    Transaksi sudah selesai. Bagikan pengalaman Anda untuk membantu anggota Brukt lainnya.
                </p>
                <a href="<?= esc(base_url('riwayat/' . $tx['id'] . '/ulasan')) ?>"
                   class="btn btn-success btn-sm rounded-pill w-100 fw-semibold py-2">
                    <i class="bi bi-star me-1"></i> Beri Ulasan & Rating
                </a>
            <?php else: ?>
                <div class="bg-light border rounded-3 p-2 mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-semibold" style="font-size: 0.74rem;">Ulasan Anda</span>
                        <span class="text-warning" style="font-size: 0.72rem;">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="bi <?= $s <= (int) $myRev['rating'] ? 'bi-star-fill' : 'bi-star text-muted opacity-50' ?>"></i>
                            <?php endfor; ?>
                        </span>
                    </div>
                    <?php if (! empty($myRev['comment'])): ?>
                        <div class="text-secondary" style="font-size: 0.76rem;">
                            <?= nl2br(esc($myRev['comment'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (! empty($theirRev)): ?>
                <div class="bg-light border rounded-3 p-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-semibold" style="font-size: 0.74rem;">
                            Ulasan dari <?= esc($theirRev['reviewer_name'] ?? 'Lawan Transaksi') ?>
                        </span>
                        <span class="text-warning" style="font-size: 0.72rem;">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="bi <?= $s <= (int) $theirRev['rating'] ? 'bi-star-fill' : 'bi-star text-muted opacity-50' ?>"></i>
                            <?php endfor; ?>
                        </span>
                    </div>
                    <?php if (! empty($theirRev['comment'])): ?>
                        <div class="text-secondary" style="font-size: 0.76rem;">
                            <?= nl2br(esc($theirRev['comment'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Tautan Laporkan Lawan Transaksi -->
    <div class="text-center mt-2 mb-3">
        <a href="<?= esc(base_url('laporan/pengguna/' . $counterpartyId)) ?>"
           class="btn btn-link btn-sm text-danger text-decoration-none"
           style="font-size: 0.76rem;">
            <i class="bi bi-flag me-1"></i>Laporkan <?= esc($counterpartyRole) ?> ini
        </a>
    </div>
</div>
<?= $this->endSection() ?>