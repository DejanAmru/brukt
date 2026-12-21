<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $errors      = session()->getFlashdata('review_errors') ?? [];
    $oldRating   = (int) old('rating', 0);
    $hasAvatar   = ! empty($revieweeAvatar) && is_file(FCPATH . $revieweeAvatar);
    $initial     = strtoupper(substr(trim((string) $revieweeName), 0, 1));
    $hasItemImg  = ! empty($tx['item_photo']) && is_file(FCPATH . $tx['item_photo']);
    $commentVal  = (string) old('comment', '');
?>

<style>
    .star-rating {
        display: inline-flex;
        flex-direction: row-reverse;
        justify-content: center;
        gap: 0.35rem;
    }
    .star-rating input {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
    }
    .star-rating label {
        font-size: 2.15rem;
        color: #cbd5e1;
        cursor: pointer;
        transition: color 0.12s ease, transform 0.12s ease;
        line-height: 1;
    }
    .star-rating label:hover,
    .star-rating label:hover ~ label,
    .star-rating input:checked ~ label {
        color: #f59e0b;
    }
    .star-rating label:hover {
        transform: scale(1.08);
    }
    .star-rating input:focus-visible + label {
        outline: 2px solid #198754;
        border-radius: 0.25rem;
    }
</style>

<div class="p-3">
    <!-- Header -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= esc(base_url('riwayat/' . $tx['id'])) ?>"
           class="btn btn-light btn-sm rounded-circle border"
           aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div class="min-w-0">
            <h1 class="h6 fw-bold mb-0">Beri Ulasan & Rating</h1>
            <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                <?= esc($tx['item_title']) ?>
            </div>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <!-- Info Lawan Transaksi & Barang -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <div class="d-flex align-items-center gap-3 mb-2">
            <?php if ($hasAvatar): ?>
                <img src="<?= base_url($revieweeAvatar) ?>"
                     alt="<?= esc($revieweeName) ?>"
                     class="rounded-circle object-fit-cover flex-shrink-0"
                     style="width: 48px; height: 48px;">
            <?php else: ?>
                <div class="rounded-circle bg-success-subtle text-success fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 48px; height: 48px;">
                    <?= esc($initial) ?>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <div class="fw-bold small text-truncate"><?= esc($revieweeName) ?></div>
                <div class="text-muted" style="font-size: 0.73rem;">
                    <?= esc($revieweeRole) ?> · Transaksi <?= esc($tx['claim_type'] === 'tukar' ? 'Tukar Barang' : 'Hibah') ?>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 bg-light border rounded-3 p-2">
            <?php if ($hasItemImg): ?>
                <img src="<?= base_url($tx['item_photo']) ?>"
                     alt="<?= esc($tx['item_title']) ?>"
                     class="rounded-2 object-fit-cover flex-shrink-0"
                     style="width: 38px; height: 38px;">
            <?php else: ?>
                <div class="rounded-2 bg-white border d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 38px; height: 38px;">
                    <i class="bi bi-box-seam text-muted"></i>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <div class="fw-semibold text-truncate" style="font-size: 0.78rem;"><?= esc($tx['item_title']) ?></div>
                <div class="text-muted" style="font-size: 0.7rem;">
                    Selesai pada <?= esc(date('d M Y, H:i', strtotime($tx['completed_at']))) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Ulasan -->
    <form action="<?= esc(base_url('riwayat/' . $tx['id'] . '/ulasan')) ?>" method="post" class="card border-0 shadow-sm rounded-4 p-3">
        <?= csrf_field() ?>

        <div class="text-center mb-3">
            <label class="form-label small fw-semibold d-block mb-2">
                Bagaimana pengalaman serah terima Anda? <span class="text-danger">*</span>
            </label>

            <div class="star-rating" role="radiogroup" aria-label="Pilih rating bintang">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input
                        type="radio"
                        name="rating"
                        id="star<?= $i ?>"
                        value="<?= $i ?>"
                        <?= $oldRating === $i ? 'checked' : '' ?>
                        required
                    >
                    <label for="star<?= $i ?>" title="<?= $i ?> bintang — <?= esc($ratingLabels[$i]) ?>">
                        <i class="bi bi-star-fill"></i>
                    </label>
                <?php endfor; ?>
            </div>

            <div id="ratingLabel" class="small fw-semibold text-success mt-2" style="min-height: 1.25rem;">
                <?= $oldRating >= 1 && $oldRating <= 5 ? esc($ratingLabels[$oldRating]) : 'Ketuk bintang untuk memberi nilai' ?>
            </div>

            <?php if (isset($errors['rating'])): ?>
                <div class="text-danger small mt-1"><?= esc($errors['rating']) ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="reviewComment" class="form-label small fw-semibold mb-0">
                    Komentar Ulasan <span class="text-muted fw-normal">(opsional)</span>
                </label>
                <span id="commentCounter" class="text-muted" style="font-size: 0.7rem;">
                    <?= mb_strlen($commentVal) ?>/500
                </span>
            </div>
            <textarea
                name="comment"
                id="reviewComment"
                rows="3"
                maxlength="500"
                class="form-control form-control-sm rounded-3 <?= isset($errors['comment']) ? 'is-invalid' : '' ?>"
                placeholder="Ceritakan singkat ketepatan waktu, kondisi barang, atau keramahan lawan transaksi."
            ><?= esc($commentVal) ?></textarea>
            <?php if (isset($errors['comment'])): ?>
                <div class="invalid-feedback"><?= esc($errors['comment']) ?></div>
            <?php endif; ?>
        </div>

        <div class="alert alert-light border py-2 px-3 text-muted rounded-3 mb-3" style="font-size: 0.73rem;">
            <i class="bi bi-info-circle text-success me-1"></i>
            Ulasan bersifat permanen dan tampil pada reputasi profil pengguna setelah dikirim.
        </div>

        <div class="d-flex gap-2">
            <a href="<?= esc(base_url('riwayat/' . $tx['id'])) ?>" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold">
                Batal
            </a>
            <button type="submit" class="btn btn-success btn-sm rounded-pill flex-fill fw-semibold py-2">
                <i class="bi bi-send me-1"></i> Kirim Ulasan
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const labels   = <?= json_encode($ratingLabels) ?>;
    const labelEl  = document.getElementById('ratingLabel');
    const radios   = document.querySelectorAll('input[name="rating"]');
    const textarea = document.getElementById('reviewComment');
    const counter  = document.getElementById('commentCounter');

    radios.forEach((radio) => {
        radio.addEventListener('change', function () {
            const val = Number(this.value);
            if (labelEl && labels[val]) {
                labelEl.textContent = `${val}/5 — ${labels[val]}`;
            }
        });
    });

    if (textarea && counter) {
        const updateCounter = () => {
            counter.textContent = `${textarea.value.length}/500`;
        };
        textarea.addEventListener('input', updateCounter);
        updateCounter();
    }
})();
</script>
<?= $this->endSection() ?>