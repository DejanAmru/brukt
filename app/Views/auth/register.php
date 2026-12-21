<?= $this->extend('layouts/blank') ?>

<?= $this->section('content') ?>
<?php $errors = session()->getFlashdata('errors') ?? []; ?>

<div class="d-flex flex-column justify-content-between min-vh-100 p-4">
    <div>
        <!-- Navigasi Atas -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="<?= base_url('masuk') ?>" class="btn btn-light btn-sm rounded-circle" aria-label="Kembali ke masuk">
                <i class="bi bi-arrow-left"></i>
            </a>
            <span class="brand-logo d-flex align-items-center gap-1 fs-5">
                <i class="bi bi-box2-heart-fill"></i> Brukt
            </span>
            <div style="width: 32px;"></div>
        </div>

        <!-- Header -->
        <div class="text-center mb-4">
            <h1 class="h4 fw-bold mb-1">Buat Akun Brukt</h1>
            <p class="text-muted small mb-0">Gratis dan hanya butuh satu menit untuk mulai berbagi.</p>
        </div>

        <!-- Flash Error Umum -->
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger py-2 px-3 small rounded-3" role="alert">
                <i class="bi bi-exclamation-circle me-1"></i>
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <!-- Form Daftar -->
        <form action="<?= base_url('daftar') ?>" method="post" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                <input
                    type="text"
                    class="form-control rounded-3 <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                    id="name"
                    name="name"
                    value="<?= esc(old('name')) ?>"
                    placeholder="Contoh: Budi Santoso"
                    autocomplete="name"
                    required
                >
                <?php if (isset($errors['name'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['name']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Email</label>
                <input
                    type="email"
                    class="form-control rounded-3 <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                    id="email"
                    name="email"
                    value="<?= esc(old('email')) ?>"
                    placeholder="nama@email.com"
                    autocomplete="email"
                    required
                >
                <?php if (isset($errors['email'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label small fw-semibold">
                    No. WhatsApp / HP <span class="text-muted fw-normal">(opsional)</span>
                </label>
                <input
                    type="tel"
                    class="form-control rounded-3 <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                    id="phone"
                    name="phone"
                    value="<?= esc(old('phone')) ?>"
                    placeholder="0812xxxxxxxx"
                    autocomplete="tel"
                >
                <?php if (isset($errors['phone'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['phone']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
                <div class="input-group">
                    <input
                        type="password"
                        class="form-control rounded-start-3 <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        autocomplete="new-password"
                        required
                    >
                    <button
                        class="btn btn-outline-secondary rounded-end-3"
                        type="button"
                        data-toggle-password="password"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                    >
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback d-block"><?= esc($errors['password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-4">
                <label for="password_confirm" class="form-label small fw-semibold">Konfirmasi Kata Sandi</label>
                <div class="input-group">
                    <input
                        type="password"
                        class="form-control rounded-start-3 <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                        id="password_confirm"
                        name="password_confirm"
                        placeholder="Ulangi kata sandi"
                        autocomplete="new-password"
                        required
                    >
                    <button
                        class="btn btn-outline-secondary rounded-end-3"
                        type="button"
                        data-toggle-password="password_confirm"
                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                    >
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <?php if (isset($errors['password_confirm'])): ?>
                    <div class="invalid-feedback d-block"><?= esc($errors['password_confirm']) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-semibold">
                Daftar Akun
            </button>
        </form>
    </div>

    <!-- Footer Link -->
    <div class="text-center pt-4">
        <p class="small text-muted mb-0">
            Sudah punya akun?
            <a href="<?= base_url('masuk') ?>" class="text-success fw-semibold text-decoration-none">Masuk di sini</a>
        </p>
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