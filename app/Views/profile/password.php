<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $errors = session()->getFlashdata('errors') ?? []; ?>

<div class="p-3">
    <!-- Header Sub-halaman -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= base_url('akun') ?>" class="btn btn-light btn-sm rounded-circle" aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1 class="h6 fw-bold mb-0">Ubah Kata Sandi</h1>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 p-3">
        <form action="<?= base_url('akun/sandi') ?>" method="post" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="current_password" class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                <div class="input-group">
                    <input
                        type="password"
                        class="form-control rounded-start-3 <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                        id="current_password"
                        name="current_password"
                        required
                    >
                    <button class="btn btn-outline-secondary rounded-end-3" type="button" data-toggle-password="current_password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <?php if (isset($errors['current_password'])): ?>
                    <div class="invalid-feedback d-block"><?= esc($errors['current_password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="new_password" class="form-label small fw-semibold">Kata Sandi Baru</label>
                <div class="input-group">
                    <input
                        type="password"
                        class="form-control rounded-start-3 <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                        id="new_password"
                        name="new_password"
                        placeholder="Minimal 8 karakter"
                        required
                    >
                    <button class="btn btn-outline-secondary rounded-end-3" type="button" data-toggle-password="new_password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <?php if (isset($errors['new_password'])): ?>
                    <div class="invalid-feedback d-block"><?= esc($errors['new_password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-4">
                <label for="new_password_confirm" class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                <div class="input-group">
                    <input
                        type="password"
                        class="form-control rounded-start-3 <?= isset($errors['new_password_confirm']) ? 'is-invalid' : '' ?>"
                        id="new_password_confirm"
                        name="new_password_confirm"
                        placeholder="Ulangi kata sandi baru"
                        required
                    >
                    <button class="btn btn-outline-secondary rounded-end-3" type="button" data-toggle-password="new_password_confirm">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <?php if (isset($errors['new_password_confirm'])): ?>
                    <div class="invalid-feedback d-block"><?= esc($errors['new_password_confirm']) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-semibold">
                Perbarui Kata Sandi
            </button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.getAttribute('data-toggle-password'));
            const icon = btn.querySelector('i');
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            icon.classList.toggle('bi-eye', !isHidden);
            icon.classList.toggle('bi-eye-slash', isHidden);
        });
    });
</script>
<?= $this->endSection() ?>