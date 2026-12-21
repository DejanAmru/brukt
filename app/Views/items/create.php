<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $errors      = session()->getFlashdata('errors') ?? [];
    $selectedTyp = old('type', 'hibah');
    $oldLat      = old('latitude', '-6.208800');
    $oldLng      = old('longitude', '106.845600');
?>

<div class="p-3">
    <!-- Header Sub-halaman -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= base_url('beranda') ?>" class="btn btn-light btn-sm rounded-circle" aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1 class="h6 fw-bold mb-0">Posting Barang</h1>
            <div class="text-muted" style="font-size: 0.74rem;">Hibahkan atau tukar barang layak pakai di sekitarmu</div>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('barang/tambah') ?>" method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <!-- Bagian 1: Foto Barang -->
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
            <label class="form-label small fw-bold mb-2">
                Foto Barang <span class="text-danger">*</span>
            </label>

            <label for="photo" class="photo-dropzone <?= isset($errors['photo']) ? 'border-danger' : '' ?>">
                <div id="photoPlaceholder" class="text-center p-3">
                    <i class="bi bi-camera text-success fs-1 d-block mb-1"></i>
                    <div class="small fw-semibold text-dark">Ketuk untuk pilih foto barang</div>
                    <div class="text-muted" style="font-size: 0.72rem;">JPG, PNG, atau WEBP &bull; Maks. 3 MB</div>
                </div>
                <img id="photoPreview" src="" alt="Pratinjau foto barang" class="d-none">
            </label>

            <input
                type="file"
                id="photo"
                name="photo"
                class="d-none"
                accept="image/jpeg,image/png,image/webp"
                required
            >

            <?php if (isset($errors['photo'])): ?>
                <div class="text-danger small mt-2"><?= esc($errors['photo']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Bagian 2: Informasi Barang -->
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
            <div class="mb-3">
                <label class="form-label small fw-bold d-block">Tipe Penawaran <span class="text-danger">*</span></label>
                <div class="row g-2">
                    <div class="col-6">
                        <input type="radio" class="btn-check" name="type" id="typeHibah" value="hibah" <?= $selectedTyp === 'hibah' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-success w-100 rounded-3 py-2 small fw-semibold" for="typeHibah">
                            <i class="bi bi-gift me-1"></i> Hibah (Gratis)
                        </label>
                    </div>
                    <div class="col-6">
                        <input type="radio" class="btn-check" name="type" id="typeTukar" value="tukar" <?= $selectedTyp === 'tukar' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-warning text-dark w-100 rounded-3 py-2 small fw-semibold" for="typeTukar">
                            <i class="bi bi-arrow-left-right me-1"></i> Tukar Barang
                        </label>
                    </div>
                </div>
                <?php if (isset($errors['type'])): ?>
                    <div class="text-danger small mt-1"><?= esc($errors['type']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="title" class="form-label small fw-semibold">Judul Barang <span class="text-danger">*</span></label>
                <input
                    type="text"
                    class="form-control rounded-3 <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                    id="title"
                    name="title"
                    value="<?= esc(old('title')) ?>"
                    placeholder="Contoh: Meja Belajar Lipat Kayu Pinus"
                    maxlength="150"
                    required
                >
                <?php if (isset($errors['title'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['title']) ?></div>
                <?php endif; ?>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label for="category" class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                    <select
                        class="form-select rounded-3 small <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                        id="category"
                        name="category"
                        required
                    >
                        <option value="">Pilih kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc($cat) ?>" <?= old('category') === $cat ? 'selected' : '' ?>>
                                <?= esc($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['category'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['category']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-6">
                    <label for="condition_label" class="form-label small fw-semibold">Kondisi <span class="text-danger">*</span></label>
                    <select
                        class="form-select rounded-3 small <?= isset($errors['condition_label']) ? 'is-invalid' : '' ?>"
                        id="condition_label"
                        name="condition_label"
                        required
                    >
                        <?php foreach ($conditions as $cond): ?>
                            <option value="<?= esc($cond) ?>" <?= old('condition_label', 'Layak Pakai') === $cond ? 'selected' : '' ?>>
                                <?= esc($cond) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['condition_label'])): ?>
                        <div class="invalid-feedback"><?= esc($errors['condition_label']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <label for="description" class="form-label small fw-semibold">Deskripsi & Catatan Serah Terima <span class="text-danger">*</span></label>
                <textarea
                    class="form-control rounded-3 <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="Jelaskan kondisi detail, ukuran, kekurangan (jika ada), atau barang tukar yang diharapkan..."
                    required
                ><?= esc(old('description')) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['description']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bagian 3: Lokasi & Peta Leaflet -->
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label small fw-bold mb-0">
                    Area Serah Terima <span class="text-danger">*</span>
                </label>
                <button type="button" id="btnLocateMe" class="btn btn-outline-success btn-sm rounded-pill py-1 px-2" style="font-size: 0.72rem;">
                    <i class="bi bi-crosshair me-1"></i> Lokasi Saya
                </button>
            </div>

            <div class="mb-2">
                <input
                    type="text"
                    class="form-control rounded-3 <?= isset($errors['area_name']) ? 'is-invalid' : '' ?>"
                    id="area_name"
                    name="area_name"
                    value="<?= esc(old('area_name')) ?>"
                    placeholder="Contoh: Tebet, Jakarta Selatan"
                    maxlength="100"
                    required
                >
                <?php if (isset($errors['area_name'])): ?>
                    <div class="invalid-feedback"><?= esc($errors['area_name']) ?></div>
                <?php endif; ?>
            </div>

            <div id="pickerMap" class="brukt-map mb-2"></div>

            <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.72rem;">
                <span><i class="bi bi-info-circle me-1"></i>Ketuk peta atau geser pin ke area temu.</span>
                <span id="coordDisplay" class="font-monospace"><?= esc($oldLat) ?>, <?= esc($oldLng) ?></span>
            </div>
            <div id="geoStatus" class="small mt-1 d-none"></div>

            <input type="hidden" id="latitude" name="latitude" value="<?= esc($oldLat) ?>">
            <input type="hidden" id="longitude" name="longitude" value="<?= esc($oldLng) ?>">

            <?php if (isset($errors['latitude']) || isset($errors['longitude'])): ?>
                <div class="text-danger small mt-1">
                    <?= esc($errors['latitude'] ?? $errors['longitude']) ?>
                </div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-semibold shadow-sm">
            <i class="bi bi-send me-1"></i> Publikasikan Barang
        </button>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    // 1. Pratinjau Foto Barang
    const photoInput       = document.getElementById('photo');
    const photoPreview     = document.getElementById('photoPreview');
    const photoPlaceholder = document.getElementById('photoPlaceholder');

    photoInput.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function (ev) {
            photoPreview.src = ev.target.result;
            photoPreview.classList.remove('d-none');
            photoPlaceholder.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    });

    // 2. Peta Interaktif Leaflet
    const latInput     = document.getElementById('latitude');
    const lngInput     = document.getElementById('longitude');
    const coordDisplay = document.getElementById('coordDisplay');
    const areaInput    = document.getElementById('area_name');
    const btnLocate    = document.getElementById('btnLocateMe');
    const geoStatus    = document.getElementById('geoStatus');

    const initLat = parseFloat(latInput.value) || -6.2088;
    const initLng = parseFloat(lngInput.value) || 106.8456;

    const map = L.map('pickerMap').setView([initLat, initLng], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);

    function updateCoords(lat, lng) {
        const fixedLat = Number(lat).toFixed(6);
        const fixedLng = Number(lng).toFixed(6);
        latInput.value = fixedLat;
        lngInput.value = fixedLng;
        coordDisplay.textContent = fixedLat + ', ' + fixedLng;
    }

    marker.on('dragend', function (e) {
        const pos = e.target.getLatLng();
        updateCoords(pos.lat, pos.lng);
    });

    map.on('click', function (e) {
        marker.setLatLng(e.latlng);
        updateCoords(e.latlng.lat, e.latlng.lng);
    });

    // 3. Tombol Deteksi Lokasi GPS (plus saran nama area otomatis jika kolom masih kosong)
    btnLocate.addEventListener('click', function () {
        if (!navigator.geolocation) {
            geoStatus.textContent = 'Browser ini tidak mendukung deteksi lokasi.';
            geoStatus.className = 'small text-danger mt-1';
            return;
        }

        btnLocate.disabled = true;
        geoStatus.textContent = 'Mencari titik lokasi Anda...';
        geoStatus.className = 'small text-muted mt-1';

        navigator.geolocation.getCurrentPosition(
            async function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                map.setView([lat, lng], 15);
                marker.setLatLng([lat, lng]);
                updateCoords(lat, lng);

                geoStatus.textContent = 'Titik lokasi berhasil diperbarui.';
                geoStatus.className = 'small text-success mt-1';
                btnLocate.disabled = false;

                // Isi otomatis nama area jika masih kosong (best-effort)
                if (areaInput.value.trim() === '') {
                    try {
                        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`);
                        if (res.ok) {
                            const data = await res.json();
                            const addr = data.address || {};
                            const parts = [
                                addr.suburb || addr.village || addr.neighbourhood || addr.town,
                                addr.city || addr.county || addr.state_district
                            ].filter(Boolean);
                            if (parts.length > 0) {
                                areaInput.value = parts.join(', ');
                            }
                        }
                    } catch (_) {
                        // Biarkan pengguna mengisi manual jika gagal
                    }
                }
            },
            function () {
                geoStatus.textContent = 'Izin lokasi ditolak atau GPS tidak aktif. Silakan ketuk peta secara manual.';
                geoStatus.className = 'small text-danger mt-1';
                btnLocate.disabled = false;
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });
</script>
<?= $this->endSection() ?>