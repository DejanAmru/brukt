<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $errors    = session()->getFlashdata('meetup_errors') ?? [];
    $isEdit    = ! empty($meetup);
    $nameVal   = old('meeting_point_name', $meetup['meeting_point_name'] ?? '');
    $addrVal   = old('meeting_point_address', $meetup['meeting_point_address'] ?? '');
    $timeVal   = old('scheduled_at', $scheduledValue ?? '');
    $latVal    = old('latitude', ($hasPin ? (string) $defaultLat : ''));
    $lngVal    = old('longitude', ($hasPin ? (string) $defaultLng : ''));
    $minDate   = date('Y-m-d\TH:i');
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="p-3">
    <!-- Header -->
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="<?= esc(base_url('aktivitas?tab=' . $redirectTab . '&status=accepted')) ?>"
           class="btn btn-light btn-sm rounded-circle border"
           aria-label="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div class="min-w-0">
            <h1 class="h6 fw-bold mb-0"><?= $isEdit ? 'Ubah Jadwal Temu' : 'Atur Jadwal Temu' ?></h1>
            <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                <?= esc($claim['item_title']) ?>
            </div>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <form action="<?= esc(base_url('klaim/' . $claim['id'] . '/jadwal')) ?>" method="post" class="card border-0 shadow-sm rounded-4 p-3">
        <?= csrf_field() ?>

        <!-- Nama Titik Temu -->
        <div class="mb-3">
            <label for="meeting_point_name" class="form-label small fw-semibold mb-1">
                Nama Titik Temu <span class="text-danger">*</span>
            </label>
            <input
                type="text"
                name="meeting_point_name"
                id="meeting_point_name"
                class="form-control form-control-sm rounded-3 <?= isset($errors['meeting_point_name']) ? 'is-invalid' : '' ?>"
                placeholder="Mis. Taman Kota, Indomaret Stasiun, Lobi Kampus"
                maxlength="150"
                value="<?= esc($nameVal) ?>"
                required
            >
            <?php if (isset($errors['meeting_point_name'])): ?>
                <div class="invalid-feedback"><?= esc($errors['meeting_point_name']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Tanggal & Waktu -->
        <div class="mb-3">
            <label for="scheduled_at" class="form-label small fw-semibold mb-1">
                Tanggal & Waktu Pertemuan <span class="text-danger">*</span>
            </label>
            <input
                type="datetime-local"
                name="scheduled_at"
                id="scheduled_at"
                class="form-control form-control-sm rounded-3 <?= isset($errors['scheduled_at']) ? 'is-invalid' : '' ?>"
                min="<?= esc($minDate) ?>"
                value="<?= esc($timeVal) ?>"
                required
            >
            <?php if (isset($errors['scheduled_at'])): ?>
                <div class="invalid-feedback"><?= esc($errors['scheduled_at']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Alamat / Patokan -->
        <div class="mb-3">
            <label for="meeting_point_address" class="form-label small fw-semibold mb-1">
                Alamat Lengkap / Patokan <span class="text-muted fw-normal">(opsional)</span>
            </label>
            <textarea
                name="meeting_point_address"
                id="meeting_point_address"
                rows="2"
                maxlength="1000"
                class="form-control form-control-sm rounded-3 <?= isset($errors['meeting_point_address']) ? 'is-invalid' : '' ?>"
                placeholder="Mis. Dekat pos satpam pintu timur / area parkir motor"
            ><?= esc($addrVal) ?></textarea>
            <?php if (isset($errors['meeting_point_address'])): ?>
                <div class="invalid-feedback"><?= esc($errors['meeting_point_address']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Peta Titik Temu -->
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label small fw-semibold mb-0">
                    Pin Peta Lokasi <span class="text-muted fw-normal">(opsional)</span>
                </label>
                <div class="d-flex gap-1">
                    <button type="button" id="btnUseMyLocation" class="btn btn-outline-success btn-sm rounded-pill py-0 px-2" style="font-size: 0.7rem;">
                        <i class="bi bi-crosshair me-1"></i>Lokasi Saya
                    </button>
                    <button type="button" id="btnClearPin" class="btn btn-outline-secondary btn-sm rounded-pill py-0 px-2 <?= $hasPin ? '' : 'd-none' ?>" style="font-size: 0.7rem;">
                        Hapus Pin
                    </button>
                </div>
            </div>

            <div id="meetupMap" class="rounded-3 border" style="height: 240px; width: 100%;"></div>
            <div id="coordPreview" class="text-muted mt-1" style="font-size: 0.72rem;">
                <?= $hasPin
                    ? 'Koordinat dipilih: ' . esc($latVal) . ', ' . esc($lngVal) . ' (geser pin atau ketuk peta untuk mengubah)'
                    : 'Ketuk area pada peta untuk menempatkan pin titik temu.' ?>
            </div>

            <input type="hidden" name="latitude" id="meetupLat" value="<?= esc($latVal) ?>">
            <input type="hidden" name="longitude" id="meetupLng" value="<?= esc($lngVal) ?>">
        </div>

        <?php if ($isEdit): ?>
            <div class="alert alert-warning py-2 px-3 small rounded-3 mb-3">
                <i class="bi bi-info-circle me-1"></i>
                Menyimpan perubahan akan mengubah status jadwal menjadi <strong>Dijadwalkan Ulang</strong> agar pihak lain dapat mengonfirmasi ulang.
            </div>
        <?php endif; ?>

        <div class="d-flex gap-2">
            <a href="<?= esc(base_url('aktivitas?tab=' . $redirectTab . '&status=accepted')) ?>"
               class="btn btn-light btn-sm rounded-pill px-3 fw-semibold">
                Batal
            </a>
            <button type="submit" class="btn btn-success btn-sm rounded-pill flex-fill fw-semibold py-2">
                <i class="bi bi-calendar-check me-1"></i>
                <?= $isEdit ? 'Simpan Perubahan Jadwal' : 'Kirim Usulan Jadwal' ?>
            </button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const initialLat = <?= json_encode($defaultLat) ?>;
    const initialLng = <?= json_encode($defaultLng) ?>;
    const hasInitialPin = <?= json_encode($hasPin) ?>;

    const latInput = document.getElementById('meetupLat');
    const lngInput = document.getElementById('meetupLng');
    const preview  = document.getElementById('coordPreview');
    const btnLoc   = document.getElementById('btnUseMyLocation');
    const btnClear = document.getElementById('btnClearPin');

    const map = L.map('meetupMap').setView([initialLat, initialLng], hasInitialPin ? 15 : 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let marker = null;

    function updateCoords(lat, lng) {
        const fLat = Number(lat).toFixed(6);
        const fLng = Number(lng).toFixed(6);
        latInput.value = fLat;
        lngInput.value = fLng;
        preview.textContent = `Koordinat dipilih: ${fLat}, ${fLng} (geser pin atau ketuk peta untuk mengubah)`;
        btnClear.classList.remove('d-none');
    }

    function placeMarker(lat, lng, pan = false) {
        if (!marker) {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', function () {
                const pos = marker.getLatLng();
                updateCoords(pos.lat, pos.lng);
            });
        } else {
            marker.setLatLng([lat, lng]);
        }

        if (pan) {
            map.setView([lat, lng], 16);
        }

        updateCoords(lat, lng);
    }

    if (hasInitialPin) {
        placeMarker(initialLat, initialLng, false);
    }

    map.on('click', function (e) {
        placeMarker(e.latlng.lat, e.latlng.lng, false);
    });

    btnClear.addEventListener('click', function () {
        if (marker) {
            map.removeLayer(marker);
            marker = null;
        }
        latInput.value = '';
        lngInput.value = '';
        preview.textContent = 'Ketuk area pada peta untuk menempatkan pin titik temu.';
        btnClear.classList.add('d-none');
    });

    btnLoc.addEventListener('click', function () {
        if (!navigator.geolocation) {
            preview.textContent = 'Browser tidak mendukung fitur lokasi otomatis.';
            return;
        }

        btnLoc.disabled = true;
        preview.textContent = 'Mengambil posisi perangkat...';

        navigator.geolocation.getCurrentPosition(
            function (pos) {
                placeMarker(pos.coords.latitude, pos.coords.longitude, true);
                btnLoc.disabled = false;
            },
            function () {
                preview.textContent = 'Gagal mengakses lokasi. Pastikan izin lokasi aktif atau ketuk peta secara manual.';
                btnLoc.disabled = false;
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });
})();
</script>
<?= $this->endSection() ?>