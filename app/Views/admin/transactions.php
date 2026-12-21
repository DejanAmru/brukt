<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-3">
    <?= view('admin/_nav', ['activeAdminTab' => $activeAdminTab, 'openReportsCount' => $openReportsCount]) ?>

    <?php
        $filters = [
            ''          => 'Semua',
            'ongoing'   => 'Berjalan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    ?>
    <div class="d-flex gap-2 overflow-auto pb-2 mb-2">
        <?php foreach ($filters as $val => $label): ?>
            <?php
                $url = $val === '' ? base_url('admin/transaksi') : base_url('admin/transaksi?status=' . $val);
            ?>
            <a href="<?= esc($url) ?>"
               class="btn btn-sm rounded-pill px-3 flex-shrink-0 <?= $activeStatus === $val ? 'btn-success' : 'btn-light border text-muted' ?>"
               style="font-size: 0.74rem;">
                <?= esc($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($transactions)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
            <i class="bi bi-arrow-left-right text-muted fs-1 mb-2"></i>
            <div class="fw-semibold small">Belum ada transaksi sesuai filter</div>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($transactions as $tx): ?>
                <?php
                    $isCancelled = $tx['status'] === 'cancelled';
                    $isCompleted = ! $isCancelled && ! empty($tx['completed_at']);
                    $donorOk     = ! empty($tx['donor_confirmed_at']);
                    $receiverOk  = ! empty($tx['receiver_confirmed_at']);
                    $meetup      = $meetupMap[(int) $tx['claim_id']] ?? null;

                    $stBadge = $isCompleted
                        ? ['label' => 'Selesai',    'class' => 'bg-success-subtle text-success']
                        : ($isCancelled
                            ? ['label' => 'Dibatalkan', 'class' => 'bg-danger-subtle text-danger']
                            : ['label' => 'Berjalan',   'class' => 'bg-warning-subtle text-dark']);
                ?>
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                        <span class="badge bg-light text-dark border rounded-pill" style="font-size: 0.64rem;">
                            #<?= (int) $tx['id'] ?> · <?= esc(($tx['item_type'] ?? 'hibah') === 'tukar' ? 'Tukar' : 'Hibah') ?>
                        </span>
                        <span class="badge rounded-pill <?= esc($stBadge['class']) ?>" style="font-size: 0.64rem;">
                            <?= esc($stBadge['label']) ?>
                        </span>
                    </div>

                    <div class="fw-bold small mb-1"><?= esc($tx['item_title'] ?? 'Barang telah dihapus') ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        <?= esc($tx['donor_name'] ?? 'Donor') ?> <i class="bi bi-arrow-right mx-1"></i> <?= esc($tx['receiver_name'] ?? 'Penerima') ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-2" style="font-size: 0.68rem;">
                        <span class="<?= $donorOk ? 'text-success fw-semibold' : 'text-muted' ?>">
                            <i class="bi <?= $donorOk ? 'bi-check-circle-fill' : 'bi-circle' ?> me-1"></i>Donor
                        </span>
                        <span class="<?= $receiverOk ? 'text-success fw-semibold' : 'text-muted' ?>">
                            <i class="bi <?= $receiverOk ? 'bi-check-circle-fill' : 'bi-circle' ?> me-1"></i>Penerima
                        </span>
                        <?php if ($meetup): ?>
                            <span class="text-muted">
                                · <i class="bi bi-calendar-event me-1"></i><?= esc($meetup['meeting_point_name']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>