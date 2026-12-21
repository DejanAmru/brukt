<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $errors    = session()->getFlashdata('errors') ?? [];
    $initial   = strtoupper(substr(trim((string) $user['name']), 0, 1));
    $hasAvatar = ! empty($user['avatar']) && is_file(FCPATH . $user['avatar']);
?>

<div class="p-3">
    <!-- Header Sub-halaman -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= base_url('akun') ?>" class="btn btn-light btn-sm rounded-circle" aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1 class="h6 fw-bold mb-0">Edit Profil</h1>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-3">
        <form action="<?= base_url('akun/edit') ?>" method="post" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <!-- Foto Profil & Pratinjau -->
            <div class="text-center mb-4">
                <div class="d-inline-block position-relative mb-2">
                    <?php if ($hasAvatar): ?>
                        <img id="avatarPreviewImg" src="<?= base_url($user['avatar']) ?>" alt="Foto Profil" class="profile-avatar-lg">
                    <?php else: ?>
                        <div id="avatarPreviewFallback" class="profile-avatar-lg profile-avatar-fallback fs-1"><?= esc($initial) ?></div>
                        <img id="avatarPreviewImg" src="" alt="Foto Profil" class="profile-avatar-lg d-none">
                    <?php endif; ?>
                </div>

                <div>
                    <label for="avatar" class="btn btn-outline-success btn-sm rounded-pill px-3">
                        <i class="bi bi-camera me-1"></i> Ganti Foto
                    </label>
                    <input
                        type="file"
                        id="avatar"
                        name="avatar"
                        class="d-none"
                        accept="image/jpeg,image/png,image/webp"
                    >
                    <div class="form-text small">JPG, PNG, atau WEBP maksimal 2 MB.</div>
                    <?php if (isset($errors['avatar'])): ?>
                        <div class="text-danger small mt-1"><?= esc($errors['avatar']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mb-3">
                <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                <input
                    type="text"
                    class="form-control rounded-3 <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                    id="name"
                    name="name"
                    value="<?= esc(old('name', $user['name'])) ?>"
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
                    class="form-control rounded-3 bg-light text-muted"
                    id="email"
                    value="<?= esc($user['email']) ?>"
                    disabled
                >
                <div class="form-text small">Email tidak dapat diubah.</div>
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label small fw-semibold">No. WhatsApp / HP</label>
                <input
                    type="tel"
                    class="form-control rounded-3 <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                    id="phone"
                    name="phone"
                    value="<?= esc(old('phone', $user['phone'] ?? '')) ?>"
                    placeholder="0812xxxxxxxx"
                >
                <?php if (isset($errors['phone'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['phone']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-4">
                <label for="address" class="form-label small fw-semibold">Domisili / Area Serah Terima</label>
                <textarea
                    class="form-control rounded-3 <?= isset($errors['address']) ? 'is-invalid' : '' ?>"
                    id="address"
                    name="address"
                    rows="2"
                    placeholder="Contoh: Kec. Tebet, Jakarta Selatan"
                ><?= esc(old('address', $user['address'] ?? '')) ?></textarea>
                <?php if (isset($errors['address'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['address']) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-semibold">
                Simpan Perubahan
            </button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const avatarInput = document.getElementById('avatar');
    const previewImg = document.getElementById('avatarPreviewImg');
    const fallbackEl = document.getElementById('avatarPreviewFallback');

    avatarInput.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function (ev) {
            previewImg.src = ev.target.result;
            previewImg.classList.remove('d-none');
            if (fallbackEl) fallbackEl.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    });
</script>
<?= $this->endSection() ?>