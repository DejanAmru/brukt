<?= $this->extend('layouts/blank') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column justify-content-between min-vh-100 p-4">
    <!-- Baris Atas: Tombol Lewati -->
    <div class="d-flex justify-content-between align-items-center">
        <span class="brand-logo d-flex align-items-center gap-1 fs-5">
            <i class="bi bi-box2-heart-fill"></i> Brukt
        </span>
        <a href="<?= base_url('onboarding/selesai') ?>" class="btn btn-link text-muted text-decoration-none small fw-semibold px-0">
            Lewati
        </a>
    </div>

    <!-- Carousel 3 Slide -->
    <div id="onboardingCarousel" class="carousel slide my-auto" data-bs-ride="false" data-bs-wrap="false">
        <div class="carousel-inner text-center px-2">
            <!-- Slide 1 -->
            <div class="carousel-item active">
                <div class="onboarding-icon-circle">
                    <i class="bi bi-gift"></i>
                </div>
                <h2 class="h4 fw-bold mb-2">Hibahkan Barang Layak Pakai</h2>
                <p class="text-muted small mb-0">
                    Punya barang tak terpakai di rumah? Bagikan ke warga sekitar agar kembali bermanfaat dan mengurangi limbah.
                </p>
            </div>

            <!-- Slide 2 -->
            <div class="carousel-item">
                <div class="onboarding-icon-circle">
                    <i class="bi bi-arrow-left-right"></i>
                </div>
                <h2 class="h4 fw-bold mb-2">Tukar Kebutuhan Secara Lokal</h2>
                <p class="text-muted small mb-0">
                    Ajukan penukaran barang secara langsung dengan pengguna di radius terdekat tanpa biaya perantara.
                </p>
            </div>

            <!-- Slide 3 -->
            <div class="carousel-item">
                <div class="onboarding-icon-circle">
                    <i class="bi bi-geo-alt"></i>
                </div>
                <h2 class="h4 fw-bold mb-2">Atur Jadwal Serah Terima Aman</h2>
                <p class="text-muted small mb-0">
                    Tentukan waktu dan titik temu publik dengan mudah, lalu konfirmasi serah terima langsung di aplikasi.
                </p>
            </div>
        </div>

        <!-- Indikator Titik -->
        <div class="carousel-indicators onboarding-indicators position-static mt-4 mb-0">
            <button type="button" data-bs-target="#onboardingCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#onboardingCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#onboardingCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>
    </div>

    <!-- Tombol Aksi Bawah -->
    <div class="pt-3">
        <button id="btn-next" type="button" class="btn btn-success w-100 rounded-pill py-2 fw-semibold">
            Lanjut <i class="bi bi-arrow-right ms-1"></i>
        </button>

        <div id="final-actions" class="d-none d-grid gap-2">
            <a href="<?= base_url('onboarding/selesai') ?>" class="btn btn-success rounded-pill py-2 fw-semibold">
                Mulai Jelajahi
            </a>
            <a href="<?= base_url('masuk') ?>" class="btn btn-outline-success rounded-pill py-2 fw-semibold">
                Sudah Punya Akun? Masuk
            </a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const carouselEl = document.getElementById('onboardingCarousel');
    const carousel = new bootstrap.Carousel(carouselEl, { interval: false, wrap: false });
    const btnNext = document.getElementById('btn-next');
    const finalActions = document.getElementById('final-actions');
    const totalSlides = carouselEl.querySelectorAll('.carousel-item').length;

    btnNext.addEventListener('click', function () {
        carousel.next();
    });

    carouselEl.addEventListener('slid.bs.carousel', function (event) {
        const isLast = event.to === totalSlides - 1;
        btnNext.classList.toggle('d-none', isLast);
        finalActions.classList.toggle('d-none', !isLast);
    });
</script>
<?= $this->endSection() ?>