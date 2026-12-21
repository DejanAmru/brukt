<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $avg   = (float) ($summary['average'] ?? 0);
    $count = (int) ($summary['count'] ?? 0);
    $dist  = $summary['breakdown'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
?>

<div class="p-3">
    <!-- Header -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= base_url('akun') ?>"
           class="btn btn-light btn-sm rounded-circle border"
           aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1 class="h6 fw-bold mb-0">Ulasan & Rating</h1>
            <div class="text-muted" style="font-size: 0.74rem;">
                Reputasi transaksi Anda di komunitas Brukt
            </div>
        </div>
    </div>

    <!-- Ringkasan Rating -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="row align-items-center g-3">
            <div class="col-5 text-center border-end">
                <div class="display-6 fw-bold text-dark lh-1 mb-1">
                    <?= $count > 0 ? esc(number_format($avg, 1)) : '—' ?>
                </div>
                <div class="text-warning small mb-1">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <?php if ($count > 0 && $avg >= $s): ?>
                            <i class="bi bi-star-fill"></i>
                        <?php elseif ($count > 0 && $avg >= ($s - 0.5)): ?>
                            <i class="bi bi-star-half"></i>
                        <?php else: ?>
                            <i class="bi bi-star text-muted opacity-50"></i>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    <?= $count ?> ulasan
                </div>
            </div>
            <div class="col-7">
                <?php for ($s = 5; $s >= 1; $s--): ?>
                    <?php
                        $starCnt = (int) ($dist[$s] ?? 0);
                        $pct     = $count > 0 ? round(($starCnt / $count) * 100) : 0;
                    ?>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="text-muted flex-shrink-0" style="font-size: 0.7rem; width: 1.5rem;">
                            <?= $s ?><i class="bi bi-star-fill text-warning ms-1" style="font-size: 0.62rem;"></i>
                        </span>
                        <div class="progress flex-grow-1" style="height: 6px;">
                            <div class="progress-bar bg-warning rounded-pill" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <span class="text-muted text-end flex-shrink-0" style="font-size: 0.68rem; width: 1.3rem;">
                            <?= $starCnt ?>
                        </span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- Tab Diterima / Diberikan -->
    <div class="d-flex gap-2 mb-3">
        <a href="<?= base_url('ulasan?tab=diterima') ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $activeTab === 'diterima' ? 'btn-success' : 'btn-light border text-muted' ?>">
            Diterima
        </a>
        <a href="<?= base_url('ulasan?tab=diberikan') ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $activeTab === 'diberikan' ? 'btn-success' : 'btn-light border text-muted' ?>">
            Diberikan
        </a>
    </div>

    <!-- Daftar Ulasan -->
    <?php if (empty($reviews)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
            <i class="bi bi-star text-warning fs-1 mb-2"></i>
            <div class="fw-semibold small mb-1">
                <?= $activeTab === 'diterima' ? 'Belum ada ulasan masuk' : 'Belum ada ulasan yang dikirim' ?>
            </div>
            <p class="text-muted mb-0" style="font-size: 0.76rem;">
                Ulasan dapat diberikan melalui halaman detail transaksi yang sudah selesai di menu Riwayat.
            </p>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($reviews as $review): ?>
                <?php
                    $isReceived = $activeTab === 'diterima';
                    $personName = $isReceived
                        ? ($review['reviewer_name'] ?? 'Pengguna')
                        : ($review['reviewee_name'] ?? 'Pengguna');
                    $personAv   = $isReceived
                        ? ($review['reviewer_avatar'] ?? null)
                        : ($review['reviewee_avatar'] ?? null);
                    $hasAv      = ! empty($personAv) && is_file(FCPATH . $personAv);
                    $initial    = strtoupper(substr(trim((string) $personName), 0, 1));
                    $ratingVal  = (int) $review['rating'];
                    $dateLabel  = ! empty($review['created_at'])
                        ? date('d M Y', strtotime($review['created_at']))
                        : '-';
                ?>
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <?php if ($hasAv): ?>
                                <img src="<?= base_url($personAv) ?>"
                                     alt="<?= esc($personName) ?>"
                                     class="rounded-circle object-fit-cover flex-shrink-0"
                                     style="width: 36px; height: 36px;">
                            <?php else: ?>
                                <div class="rounded-circle bg-success-subtle text-success fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                                     style="width: 36px; height: 36px; font-size: 0.85rem;">
                                    <?= esc($initial) ?>
                                </div>
                            <?php endif; ?>
                            <div class="min-w-0">
                                <div class="fw-semibold small text-truncate">
                                    <?= $isReceived ? '' : 'Untuk: ' ?><?= esc($personName) ?>
                                </div>
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    <?= esc($dateLabel) ?>
                                    <?php if (! empty($review['item_title'])): ?>
                                        · <?= esc($review['item_title']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="text-warning flex-shrink-0" style="font-size: 0.74rem;" aria-label="<?= $ratingVal ?> dari 5 bintang">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="bi <?= $s <= $ratingVal ? 'bi-star-fill' : 'bi-star text-muted opacity-50' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <?php if (! empty($review['comment'])): ?>
                        <div class="bg-light border rounded-3 p-2 text-secondary" style="font-size: 0.78rem;">
                            <?= nl2br(esc($review['comment'])) ?>
                        </div>
                    <?php else: ?>
                        <div class="text-muted fst-italic" style="font-size: 0.74rem;">
                            Tidak ada komentar tertulis.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>