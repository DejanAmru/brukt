<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $errors         = session()->getFlashdata('report_errors') ?? [];
    $selectedReason = old('reason', '');
    $isItem         = $targetType === 'item';
?>

<div class="p-3">
    <!-- Header -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= esc($backUrl) ?>"
           class="btn btn-light btn-sm rounded-circle border"
           aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div class="min-w-0">
            <h1 class="h6 fw-bold mb-0"><?= $isItem ? 'Laporkan Barang' : 'Laporkan Pengguna' ?></h1>
            <div class="text-muted" style="font-size: 0.74rem;">
                Bantu jaga komunitas Brukt tetap aman dan tepercaya
            </div>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <!-- Preview Target Laporan -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="text-muted mb-2" style="font-size: 0.72rem;">
            <?= $isItem ? 'Barang yang dilaporkan' : 'Pengguna yang dilaporkan' ?>
        </div>

        <?php if ($isItem && $item): ?>
            <?php $hasPhoto = ! empty($item['photo_path']) && is_file(FCPATH . $item['photo_path']); ?>
            <div class="d-flex align-items-center gap-3">
                <?php if ($hasPhoto): ?>
                    <img src="<?= base_url($item['photo_path']) ?>"
                         alt="<?= esc($item['title']) ?>"
                         class="rounded-3 object-fit-cover flex-shrink-0"
                         style="width: 56px; height: 56px;">
                <?php else: ?>
                    <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 56px; height: 56px;">
                        <i class="bi bi-box-seam text-muted fs-4"></i>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="fw-semibold small text-truncate"><?= esc($item['title']) ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        <?= esc($item['type'] === 'tukar' ? 'Tukar Barang' : 'Hibah') ?>
                        <?php if (! empty($item['area_name'])): ?>
                            · <?= esc($item['area_name']) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php elseif (! $isItem && $targetUser): ?>
            <?php
                $initial   = strtoupper(substr(trim((string) $targetUser['name']), 0, 1));
                $hasAvatar = ! empty($targetUser['avatar']) && is_file(FCPATH . $targetUser['avatar']);
            ?>
            <div class="d-flex align-items-center gap-3">
                <?php if ($hasAvatar): ?>
                    <img src="<?= base_url($targetUser['avatar']) ?>"
                         alt="<?= esc($targetUser['name']) ?>"
                         class="rounded-circle object-fit-cover flex-shrink-0"
                         style="width: 48px; height: 48px;">
                <?php else: ?>
                    <div class="rounded-circle bg-success-subtle text-success fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width: 48px; height: 48px;">
                        <?= esc($initial) ?>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="fw-semibold small text-truncate"><?= esc($targetUser['name']) ?></div>
                    <div class="text-muted" style="font-size: 0.72rem;">Anggota Brukt</div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Form Laporan -->
    <form action="<?= esc($formAction) ?>" method="post" class="card border-0 shadow-sm rounded-4 p-3">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label small fw-semibold mb-2">
                Pilih Alasan Laporan <span class="text-danger">*</span>
            </label>

            <div class="d-flex flex-column gap-2">
                <?php foreach ($reasons as $key => $label): ?>
                    <label class="border rounded-3 p-2 px-3 d-flex align-items-center gap-2 small mb-0" style="cursor: pointer;">
                        <input
                            type="radio"
                            name="reason"
                            value="<?= esc($key) ?>"
                            class="form-check-input mt-0"
                            <?= $selectedReason === $key ? 'checked' : '' ?>
                            required
                        >
                        <span><?= esc($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <?php if (isset($errors['reason'])): ?>
                <div class="text-danger mt-1" style="font-size: 0.75rem;">
                    <?= esc($errors['reason']) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="reportDescription" class="form-label small fw-semibold mb-1">
                Keterangan Tambahan
                <span id="descRequiredMark" class="text-danger <?= $selectedReason === 'lainnya' ? '' : 'd-none' ?>">*</span>
                <span id="descOptionalLabel" class="text-muted fw-normal <?= $selectedReason === 'lainnya' ? 'd-none' : '' ?>">(opsional)</span>
            </label>
            <textarea
                name="description"
                id="reportDescription"
                rows="3"
                maxlength="1000"
                class="form-control form-control-sm rounded-3 <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                placeholder="Ceritakan singkat kronologi atau detail pelanggaran (minimal 10 karakter jika memilih Lainnya)."
            ><?= esc(old('description', '')) ?></textarea>
            <?php if (isset($errors['description'])): ?>
                <div class="invalid-feedback"><?= esc($errors['description']) ?></div>
            <?php endif; ?>
        </div>

        <div class="alert alert-light border py-2 px-3 text-muted rounded-3 mb-3" style="font-size: 0.73rem;">
            <i class="bi bi-shield-check text-success me-1"></i>
            Identitas pelapor dirahasiakan dan tidak dikirimkan ke pihak yang dilaporkan.
        </div>

        <div class="d-flex gap-2">
            <a href="<?= esc($backUrl) ?>" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold">
                Batal
            </a>
            <button type="submit" class="btn btn-danger btn-sm rounded-pill flex-fill fw-semibold py-2">
                <i class="bi bi-flag me-1"></i> Kirim Laporan
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const radios = document.querySelectorAll('input[name="reason"]');
    const reqMark = document.getElementById('descRequiredMark');
    const optLabel = document.getElementById('descOptionalLabel');
    const textarea = document.getElementById('reportDescription');

    function syncOtherRequirement() {
        const checked = document.querySelector('input[name="reason"]:checked');
        const isOther = checked && checked.value === 'lainnya';
        reqMark.classList.toggle('d-none', !isOther);
        optLabel.classList.toggle('d-none', isOther);
        textarea.required = isOther;
    }

    radios.forEach((radio) => radio.addEventListener('change', syncOtherRequirement));
    syncOtherRequirement();
})();
</script>
<?= $this->endSection() ?>