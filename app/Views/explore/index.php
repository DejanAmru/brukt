<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $q        = $filters['q'] ?? '';
    $type     = $filters['type'] ?? '';
    $category = $filters['category'] ?? '';
    $radius   = (int) ($filters['radius'] ?? 0);
    $latParam = $filters['lat'] ?? '';
    $lngParam = $filters['lng'] ?? '';

    $buildExploreUrl = static function (array $overrides = []) use ($q, $type, $category, $radius, $latParam, $lngParam): string {
        $params = array_merge([
            'q'        => $q,
            'type'     => $type,
            'category' => $category,
            'radius'   => $radius > 0 ? $radius : '',
            'lat'      => $latParam,
            'lng'      => $lngParam,
        ], $overrides);

        $params = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
        $query  = http_build_query($params);

        return base_url('jelajahi') . ($query !== '' ? '?' . $query : '');
    };

    $categoryIcons = [
        'Elektronik'        => 'bi-laptop',
        'Perabotan'         => 'bi-lamp',
        'Pakaian'           => 'bi-bag',
        'Buku & Hobi'       => 'bi-book',
        'Dapur'             => 'bi-cup-hot',
        'Perlengkapan Bayi' => 'bi-balloon-heart',
        'Olahraga'          => 'bi-bicycle',
        'Lainnya'           => 'bi-box-seam',
    ];

    $formatDistance = static function (?float $km): string {
        if ($km === null) {
            return '';
        }
        if ($km < 1) {
            return (int) round($km * 1000) . ' m';
        }
        return number_format($km, 1, ',', '.') . ' km';
    };

    $hasActiveFilter = $q !== '' || $type !== '' || $category !== '' || $radius > 0;
?>

<div class="p-3">
    <!-- Header & Kontrol Lokasi -->
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h6 fw-bold mb-0">Jelajahi Sekitar</h1>
            <div class="text-muted" style="font-size: 0.74rem;">
                <?= $hasLocation ? 'Diurutkan dari lokasi terdekat' : 'Temukan barang di peta lokal' ?>
            </div>
        </div>

        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            <button type="button" id="btnUseLocation" class="btn <?= $hasLocation ? 'btn-success' : 'btn-outline-success' ?> btn-sm rounded-pill px-3 fw-semibold" style="font-size: 0.75rem;">
                <i class="bi bi-crosshair me-1"></i><?= $hasLocation ? 'Perbarui' : 'Lokasi Saya' ?>
            </button>
            <?php if ($hasLocation): ?>
                <a href="<?= esc($buildExploreUrl(['lat' => '', 'lng' => '', 'radius' => ''])) ?>"
                   class="btn btn-light border btn-sm rounded-circle"
                   title="Matikan filter lokasi"
                   aria-label="Matikan filter lokasi">
                    <i class="bi bi-x-lg" style="font-size: 0.72rem;"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div id="exploreGeoStatus" class="alert alert-warning py-2 px-3 small rounded-3 mb-2 d-none" role="alert"></div>

    <!-- Form Pencarian -->
    <form action="<?= base_url('jelajahi') ?>" method="get" class="mb-2">
        <?php if ($type !== ''): ?><input type="hidden" name="type" value="<?= esc($type) ?>"><?php endif; ?>
        <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= esc($category) ?>"><?php endif; ?>
        <?php if ($radius > 0): ?><input type="hidden" name="radius" value="<?= $radius ?>"><?php endif; ?>
        <?php if ($hasLocation): ?>
            <input type="hidden" name="lat" value="<?= esc($latParam) ?>">
            <input type="hidden" name="lng" value="<?= esc($lngParam) ?>">
        <?php endif; ?>

        <div class="input-group shadow-sm rounded-pill overflow-hidden bg-white border">
            <span class="input-group-text bg-white border-0 ps-3 text-muted">
                <i class="bi bi-search"></i>
            </span>
            <input
                type="search"
                name="q"
                value="<?= esc($q) ?>"
                class="form-control border-0 shadow-none small"
                placeholder="Cari barang atau area di peta..."
                aria-label="Cari barang di peta"
            >
            <?php if ($q !== ''): ?>
                <a href="<?= esc($buildExploreUrl(['q' => ''])) ?>" class="btn bg-white border-0 text-muted px-2" aria-label="Hapus pencarian">
                    <i class="bi bi-x-lg small"></i>
                </a>
            <?php endif; ?>
            <button type="submit" class="btn btn-success rounded-pill m-1 px-3 btn-sm fw-semibold">
                Cari
            </button>
        </div>
    </form>

    <!-- Filter Tipe -->
    <div class="d-flex gap-2 mb-2">
        <a href="<?= esc($buildExploreUrl(['type' => ''])) ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $type === '' ? 'btn-success' : 'btn-light border text-muted' ?>">
            Semua
        </a>
        <a href="<?= esc($buildExploreUrl(['type' => 'hibah'])) ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $type === 'hibah' ? 'btn-success' : 'btn-light border text-muted' ?>">
            <i class="bi bi-gift me-1"></i>Hibah
        </a>
        <a href="<?= esc($buildExploreUrl(['type' => 'tukar'])) ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $type === 'tukar' ? 'btn-warning text-dark' : 'btn-light border text-muted' ?>">
            <i class="bi bi-arrow-left-right me-1"></i>Tukar
        </a>
    </div>

    <!-- Filter Radius Jarak -->
    <div class="chip-scroll mb-2">
        <a href="<?= esc($buildExploreUrl(['radius' => ''])) ?>"
           class="chip-item <?= $radius === 0 ? 'active' : '' ?>">
            <i class="bi bi-globe-asia-australia me-1"></i>Semua Jarak
        </a>
        <?php foreach ($radii as $r): ?>
            <?php if ($hasLocation): ?>
                <a href="<?= esc($buildExploreUrl(['radius' => $r])) ?>"
                   class="chip-item <?= $radius === $r ? 'active' : '' ?>">
                    &le; <?= $r ?> km
                </a>
            <?php else: ?>
                <button type="button"
                        class="chip-item js-radius-prompt"
                        data-radius="<?= $r ?>">
                    &le; <?= $r ?> km
                </button>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <!-- Filter Kategori -->
    <div class="chip-scroll mb-3">
        <a href="<?= esc($buildExploreUrl(['category' => ''])) ?>"
           class="chip-item <?= $category === '' ? 'active' : '' ?>">
            Semua Kategori
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= esc($buildExploreUrl(['category' => $cat])) ?>"
               class="chip-item <?= $category === $cat ? 'active' : '' ?>">
                <?= esc($cat) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Peta Interaktif Leaflet -->
    <div class="card border-0 shadow-sm rounded-4 p-2 mb-3">
        <div id="exploreMap" class="explore-map"></div>

        <div class="d-flex justify-content-between align-items-center px-1 pt-2">
            <div class="d-flex align-items-center gap-3 text-muted" style="font-size: 0.72rem;">
                <span><span class="d-inline-block rounded-circle bg-success me-1" style="width: 9px; height: 9px;"></span>Hibah</span>
                <span><span class="d-inline-block rounded-circle bg-warning me-1" style="width: 9px; height: 9px;"></span>Tukar</span>
                <?php if ($hasLocation): ?>
                    <span><span class="d-inline-block rounded-circle bg-primary me-1" style="width: 9px; height: 9px;"></span>Anda</span>
                <?php endif; ?>
            </div>

            <button type="button" id="btnFitAll" class="btn btn-light border btn-sm rounded-pill py-0 px-2" style="font-size: 0.72rem;">
                <i class="bi bi-arrows-fullscreen me-1"></i>Pusatkan
            </button>
        </div>
    </div>

    <!-- Bar Info Jumlah Hasil -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="small text-muted">
            Ditemukan <strong class="text-dark"><?= count($items) ?></strong> barang
            <?= $radius > 0 ? ' dalam radius ' . $radius . ' km' : '' ?>
        </div>
        <?php if ($hasActiveFilter): ?>
            <a href="<?= esc($buildExploreUrl(['q' => '', 'type' => '', 'category' => '', 'radius' => ''])) ?>"
               class="small text-success text-decoration-none fw-semibold">
                Reset Filter
            </a>
        <?php endif; ?>
    </div>

    <!-- Daftar Barang Tersinkronisasi dengan Peta -->
    <?php if (empty($items)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center my-2">
            <div class="text-success opacity-75 mb-2" style="font-size: 2.3rem;">
                <i class="bi bi-geo-alt"></i>
            </div>
            <h2 class="h6 fw-bold mb-1">Tidak ada barang di area ini</h2>
            <p class="text-muted small mb-3">
                <?= $radius > 0 ? 'Coba perbesar radius jarak atau pilih "Semua Jarak".' : 'Coba ubah kata kunci atau filter kategori.' ?>
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="<?= base_url('jelajahi') ?>" class="btn btn-outline-success btn-sm rounded-pill px-3">
                    Tampilkan Semua
                </a>
                <a href="<?= base_url('barang/tambah') ?>" class="btn btn-success btn-sm rounded-pill px-3">
                    <i class="bi bi-plus-lg me-1"></i> Posting Barang
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($items as $item): ?>
                <?php
                    $isHibah   = ($item['type'] ?? 'hibah') === 'hibah';
                    $hasPhoto  = ! empty($item['photo_path']) && is_file(FCPATH . $item['photo_path']);
                    $iconClass = $categoryIcons[$item['category'] ?? ''] ?? 'bi-box-seam';
                    $distLabel = $formatDistance($item['distance_km'] ?? null);
                ?>
                <div class="card border-0 shadow-sm rounded-4 p-2 explore-item-card" id="item-card-<?= (int) $item['id'] ?>">
                    <div class="d-flex gap-2 align-items-start">
                        <a href="<?= base_url('barang/' . $item['id']) ?>" class="text-decoration-none">
                            <?php if ($hasPhoto): ?>
                                <img src="<?= base_url($item['photo_path']) ?>" alt="<?= esc($item['title']) ?>" class="explore-item-thumb" loading="lazy">
                            <?php else: ?>
                                <div class="explore-item-thumb-fallback">
                                    <i class="bi <?= esc($iconClass) ?>"></i>
                                </div>
                            <?php endif; ?>
                        </a>

                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                <span class="badge rounded-pill <?= $isHibah ? 'bg-success text-white' : 'bg-warning text-dark' ?>" style="font-size: 0.63rem;">
                                    <?= $isHibah ? 'Hibah' : 'Tukar' ?>
                                </span>
                                <?php if ($distLabel !== ''): ?>
                                    <span class="badge rounded-pill bg-primary-subtle text-primary" style="font-size: 0.63rem;">
                                        <i class="bi bi-signpost-2 me-1"></i><?= esc($distLabel) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="text-muted text-truncate" style="font-size: 0.68rem;">
                                    <?= esc($item['category']) ?>
                                </span>
                            </div>

                            <a href="<?= base_url('barang/' . $item['id']) ?>" class="text-decoration-none text-dark">
                                <h2 class="fw-semibold mb-1 line-clamp-2" style="font-size: 0.86rem; line-height: 1.3;">
                                    <?= esc($item['title']) ?>
                                </h2>
                            </a>

                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                                    <i class="bi bi-geo-alt-fill text-success me-1"></i><?= esc($item['area_name']) ?>
                                </div>

                                <button type="button"
                                        class="btn btn-outline-success btn-sm rounded-pill py-0 px-2 flex-shrink-0 js-focus-pin"
                                        data-item-id="<?= (int) $item['id'] ?>"
                                        style="font-size: 0.7rem;">
                                    <i class="bi bi-pin-map me-1"></i>Pin
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    const mapItems    = <?= json_encode($mapItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const hasLocation = <?= json_encode($hasLocation) ?>;
    const userLat     = <?= json_encode($userLat) ?>;
    const userLng     = <?= json_encode($userLng) ?>;
    const radiusKm    = <?= json_encode($radius) ?>;
    const baseUrl     = <?= json_encode(base_url('jelajahi')) ?>;

    const categoryIcons = {
        'Elektronik': 'bi-laptop',
        'Perabotan': 'bi-lamp',
        'Pakaian': 'bi-bag',
        'Buku & Hobi': 'bi-book',
        'Dapur': 'bi-cup-hot',
        'Perlengkapan Bayi': 'bi-balloon-heart',
        'Olahraga': 'bi-bicycle',
        'Lainnya': 'bi-box-seam'
    };

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function formatDistanceJs(km) {
        if (km === null || km === undefined) return '';
        if (km < 1) return Math.round(km * 1000) + ' m';
        return Number(km).toFixed(1).replace('.', ',') + ' km';
    }

    // 1. Inisialisasi Peta
    const defaultCenter = hasLocation ? [userLat, userLng] : [-6.2088, 106.8456];
    const exploreMap = L.map('exploreMap').setView(defaultCenter, hasLocation ? 13 : 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(exploreMap);

    const boundsGroup = L.featureGroup().addTo(exploreMap);
    const markersById = {};

    // Penanda Lokasi User & Lingkaran Radius
    if (hasLocation) {
        const userIcon = L.divIcon({
            className: 'brukt-pin-wrap',
            html: '<div class="brukt-pin-user"></div>',
            iconSize: [16, 16],
            iconAnchor: [8, 8]
        });

        L.marker([userLat, userLng], { icon: userIcon, zIndexOffset: 1000 })
            .addTo(boundsGroup)
            .bindPopup('<strong>Lokasi Anda</strong>');

        if (radiusKm > 0) {
            L.circle([userLat, userLng], {
                color: '#0d6efd',
                weight: 1.5,
                fillColor: '#0d6efd',
                fillOpacity: 0.08,
                radius: radiusKm * 1000
            }).addTo(boundsGroup);
        }
    }

    // 2. Render Pin Barang
    mapItems.forEach(function (item) {
        const isHibah = item.type === 'hibah';
        const pinIcon = L.divIcon({
            className: 'brukt-pin-wrap',
            html: `<div class="brukt-pin ${isHibah ? 'brukt-pin-hibah' : 'brukt-pin-tukar'}">
                       <i class="bi ${isHibah ? 'bi-gift-fill' : 'bi-arrow-left-right'}"></i>
                   </div>`,
            iconSize: [30, 30],
            iconAnchor: [15, 30],
            popupAnchor: [0, -28]
        });

        const iconClass = categoryIcons[item.category] || 'bi-box-seam';
        const mediaHtml = item.photo_url
            ? `<img src="${escapeHtml(item.photo_url)}" alt="${escapeHtml(item.title)}" class="map-popup-thumb">`
            : `<div class="map-popup-fallback"><i class="bi ${iconClass}"></i></div>`;

        const distText = formatDistanceJs(item.distance_km);
        const distBadge = distText
            ? `<span class="badge bg-primary-subtle text-primary rounded-pill ms-1" style="font-size: 0.62rem;">${escapeHtml(distText)}</span>`
            : '';

        const popupHtml = `
            <div>
                ${mediaHtml}
                <div class="mb-1">
                    <span class="badge rounded-pill ${isHibah ? 'bg-success text-white' : 'bg-warning text-dark'}" style="font-size: 0.62rem;">
                        ${isHibah ? 'Hibah' : 'Tukar'}
                    </span>
                    ${distBadge}
                </div>
                <div class="fw-bold small mb-1" style="line-height: 1.25;">${escapeHtml(item.title)}</div>
                <div class="text-muted mb-2" style="font-size: 0.72rem;">
                    <i class="bi bi-geo-alt-fill text-success me-1"></i>${escapeHtml(item.area_name)}
                </div>
                <a href="${escapeHtml(item.detail_url)}" class="btn btn-success btn-sm w-100 rounded-pill py-1 text-white text-decoration-none" style="font-size: 0.74rem;">
                    Lihat Detail
                </a>
            </div>
        `;

        const marker = L.marker([item.lat, item.lng], { icon: pinIcon })
            .addTo(boundsGroup)
            .bindPopup(popupHtml);

        marker.on('click', function () {
            highlightCard(item.id, false);
        });

        markersById[item.id] = marker;
    });

    function fitAllBounds() {
        const layers = boundsGroup.getLayers();
        if (layers.length === 0) {
            exploreMap.setView(defaultCenter, 12);
            return;
        }
        exploreMap.fitBounds(boundsGroup.getBounds(), {
            padding: [34, 34],
            maxZoom: 15
        });
    }

    fitAllBounds();
    document.getElementById('btnFitAll').addEventListener('click', fitAllBounds);

    // 3. Sinkronisasi Daftar <-> Pin Peta
    function highlightCard(itemId, scrollToCard) {
        document.querySelectorAll('.explore-item-card.is-highlighted').forEach(function (el) {
            el.classList.remove('is-highlighted');
        });
        const card = document.getElementById('item-card-' + itemId);
        if (card) {
            card.classList.add('is-highlighted');
            if (scrollToCard) {
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }

    document.querySelectorAll('.js-focus-pin').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = Number(btn.getAttribute('data-item-id'));
            const marker = markersById[id];
            if (!marker) return;

            document.getElementById('exploreMap').scrollIntoView({ behavior: 'smooth', block: 'center' });
            exploreMap.flyTo(marker.getLatLng(), Math.max(exploreMap.getZoom(), 14), { duration: 0.5 });
            setTimeout(function () {
                marker.openPopup();
            }, 350);
            highlightCard(id, false);
        });
    });

    // 4. Deteksi Lokasi GPS & Redirect dengan Query Parameter
    const geoStatusEl = document.getElementById('exploreGeoStatus');
    const btnUseLoc   = document.getElementById('btnUseLocation');

    function showGeoMessage(msg, type) {
        geoStatusEl.textContent = msg;
        geoStatusEl.className = 'alert alert-' + type + ' py-2 px-3 small rounded-3 mb-2';
    }

    function requestLocationAndReload(targetRadius) {
        if (!navigator.geolocation) {
            showGeoMessage('Browser ini tidak mendukung deteksi lokasi GPS.', 'danger');
            return;
        }

        btnUseLoc.disabled = true;
        showGeoMessage('Mengambil titik lokasi Anda...', 'info');

        navigator.geolocation.getCurrentPosition(
            function (position) {
                const params = new URLSearchParams(window.location.search);
                params.set('lat', position.coords.latitude.toFixed(6));
                params.set('lng', position.coords.longitude.toFixed(6));

                if (targetRadius !== null && targetRadius > 0) {
                    params.set('radius', String(targetRadius));
                }

                window.location.href = baseUrl + '?' + params.toString();
            },
            function () {
                btnUseLoc.disabled = false;
                showGeoMessage('Izin lokasi ditolak atau GPS tidak aktif. Aktifkan izin lokasi browser untuk mengurutkan jarak terdekat.', 'warning');
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    }

    btnUseLoc.addEventListener('click', function () {
        requestLocationAndReload(radiusKm > 0 ? radiusKm : null);
    });

    document.querySelectorAll('.js-radius-prompt').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const r = Number(btn.getAttribute('data-radius')) || 0;
            requestLocationAndReload(r);
        });
    });
</script>
<?= $this->endSection() ?>