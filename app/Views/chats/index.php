<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-3">
    <!-- Header -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= base_url('aktivitas') ?>"
           class="btn btn-light btn-sm rounded-circle border"
           aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1 class="h6 fw-bold mb-0">Obrolan</h1>
            <div class="text-muted" style="font-size: 0.74rem;">
                Koordinasi langsung terkait pengajuan hibah & tukar barang
            </div>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($conversations)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
            <i class="bi bi-chat-dots text-success fs-1 mb-2"></i>
            <div class="fw-semibold small mb-1">Belum ada obrolan</div>
            <p class="text-muted mb-3" style="font-size: 0.76rem;">
                Percakapan muncul otomatis saat Anda mengajukan klaim atau menerima pengajuan barang.
            </p>
            <a href="<?= base_url('beranda') ?>" class="btn btn-success btn-sm rounded-pill px-4 fw-semibold">
                Jelajahi Barang
            </a>
        </div>
    <?php else: ?>
        <?php
            $statusBadge = [
                'pending'   => ['label' => 'Menunggu',   'class' => 'bg-warning-subtle text-dark'],
                'accepted'  => ['label' => 'Diterima',   'class' => 'bg-success-subtle text-success'],
                'rejected'  => ['label' => 'Ditolak',    'class' => 'bg-danger-subtle text-danger'],
                'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-secondary-subtle text-secondary'],
            ];
        ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($conversations as $conv): ?>
                <?php
                    $hasPhoto  = ! empty($conv['item_photo']) && is_file(FCPATH . $conv['item_photo']);
                    $badge     = $statusBadge[$conv['claim_status']] ?? $statusBadge['pending'];
                    $lastMsg   = $conv['last_message'];
                    $unread    = (int) $conv['unread_count'];
                    $timeLabel = ! empty($conv['sort_time'])
                        ? date('d M, H:i', strtotime($conv['sort_time']))
                        : '';
                ?>
                <a href="<?= esc(base_url('klaim/' . $conv['claim_id'] . '/obrolan')) ?>"
                   class="card border-0 shadow-sm rounded-4 p-3 text-decoration-none text-dark">
                    <div class="d-flex align-items-center gap-3">
                        <?php if ($hasPhoto): ?>
                            <img src="<?= base_url($conv['item_photo']) ?>"
                                 alt="<?= esc($conv['item_title']) ?>"
                                 class="rounded-3 object-fit-cover flex-shrink-0"
                                 style="width: 52px; height: 52px;">
                        <?php else: ?>
                            <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 52px; height: 52px;">
                                <i class="bi bi-box-seam text-muted fs-5"></i>
                            </div>
                        <?php endif; ?>

                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="fw-semibold small text-truncate">
                                    <?= esc($conv['counterparty_name']) ?>
                                </div>
                                <span class="text-muted flex-shrink-0" style="font-size: 0.68rem;">
                                    <?= esc($timeLabel) ?>
                                </span>
                            </div>

                            <div class="d-flex align-items-center gap-1 mt-0 mb-1">
                                <span class="text-success text-truncate fw-semibold" style="font-size: 0.7rem;">
                                    <?= esc($conv['item_title']) ?>
                                </span>
                                <span class="badge rounded-pill flex-shrink-0 <?= esc($badge['class']) ?>" style="font-size: 0.6rem;">
                                    <?= esc($badge['label']) ?>
                                </span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                    <?php if ($lastMsg): ?>
                                        <?= (int) $lastMsg['sender_id'] === (int) session()->get('user_id') ? 'Anda: ' : '' ?>
                                        <?= esc(preg_replace('/\s+/', ' ', (string) $lastMsg['body'])) ?>
                                    <?php else: ?>
                                        <em>Ketuk untuk mulai mengobrol...</em>
                                    <?php endif; ?>
                                </div>
                                <?php if ($unread > 0): ?>
                                    <span class="badge bg-success text-white rounded-pill flex-shrink-0" style="font-size: 0.66rem;">
                                        <?= $unread ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>