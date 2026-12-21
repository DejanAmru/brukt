<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="p-3">
    <!-- Notifikasi Flash (Berhasil Daftar / Masuk) -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle me-1"></i>
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- Kartu Sambutan -->
    <div class="card border-0 shadow-sm rounded-4 p-3">
        <span class="badge bg-success-subtle text-success rounded-pill align-self-start mb-2 px-3 py-1">
            App Shell Siap
        </span>
        <h1 class="h5 fw-bold mb-1">Selamat datang di Brukt</h1>
        <p class="text-muted small mb-0">
            Bagikan barang layak pakai di sekitarmu atau tukar dengan kebutuhan lain secara lokal.
        </p>
    </div>

    <!-- Status Autentikasi Sementara -->
    <?php if (session()->get('isLoggedIn')): ?>
        <div class="card border-0 shadow-sm rounded-4 p-3 mt-3">
            <p class="small mb-2">
                Masuk sebagai: <strong><?= esc(session()->get('user_name')) ?></strong>
                <span class="text-muted">(<?= esc(session()->get('user_email')) ?>)</span>
            </p>
            <form action="<?= base_url('keluar') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </button>
            </form>
        </div>
    <?php else: ?>
        <div class="d-flex gap-2 mt-3">
            <a href="<?= base_url('masuk') ?>" class="btn btn-success btn-sm rounded-pill px-4">Masuk</a>
            <a href="<?= base_url('daftar') ?>" class="btn btn-outline-success btn-sm rounded-pill px-4">Daftar</a>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>