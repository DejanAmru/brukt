<?= $this->extend('layouts/blank') ?>

<?= $this->section('content') ?>
<div class="splash-screen d-flex flex-column justify-content-between align-items-center text-center p-4">
    <div></div>

    <div class="d-flex flex-column align-items-center">
        <div class="splash-logo-box mb-3 shadow-sm">
            <i class="bi bi-box2-heart-fill"></i>
        </div>
        <h1 class="h2 fw-bold mb-1" style="letter-spacing: -0.5px;">Brukt</h1>
        <p class="small opacity-75 mb-0">Bagikan barang, perpanjang manfaatnya.</p>
    </div>

    <div class="pb-3">
        <div class="spinner-border spinner-border-sm text-light opacity-75" role="status">
            <span class="visually-hidden">Memuat...</span>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    setTimeout(function () {
        window.location.replace('<?= esc($redirectUrl, 'js') ?>');
    }, 1800);
</script>
<?= $this->endSection() ?>