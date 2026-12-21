<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $q        = $filters['q'] ?? '';
    $type     = $filters['type'] ?? '';
    $category = $filters['category'] ?? '';
    $sort     = $filters['sort'] ?? 'terbaru';

    // Helper kecil pembuat URL filter agar kombinasi filter tetap terjaga
    $buildFilterUrl = static function (array $overrides = []) use ($q, $type, $category, $sort): string {
        $params = array_merge([
            'q'        => $q,
            'type'     => $type,
            'category' => $category,
            'sort'     => $sort === 'terbaru' ? '' : $sort,
        ], $overrides);

        $params = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
        $query  = http_build_query($params);

        return base_url('beranda') . ($query !== '' ? '?' . $query : '');
    };

    // Ikon fallback per kategori saat barang belum punya foto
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

    // Format waktu relatif sederhana dalam Bahasa Indonesia
    $timeAgo = static function (?string $datetime): string {
        if (! $datetime) {
            return '';
        }
        $diff = time() - strtotime($datetime);
        if ($diff < 60) {
            return 'Baru saja';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' menit lalu';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' jam lalu';
        }
        if ($diff < 604800) {
            return floor($diff / 86400) . ' hari lalu';
        }
        return date('d M Y', strtotime($datetime));
    };

    $hasActiveFilter = $q !== '' || $type !== '' || $category !== '';
?>

<div class="p-3">
    <!-- Flash Alert -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle me-1"></i>
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small rounded-3 mb-3" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- Sapaan Ringkas -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <?php if (session()->get('isLoggedIn')): ?>
                <div class="text-muted" style="font-size: 0.78rem;">Halo, <?= esc(session()->get('user_name')) ?></div>
                <h1 class="h6 fw-bold mb-0">Temukan barang bermanfaat di sekitarmu</h1>
            <?php else: ?>
                <div class="text-muted" style="font-size: 0.78rem;">Selamat datang di Brukt</div>
                <h1 class="h6 fw-bold mb-0">Hibah & tukar barang layak pakai</h1>
            <?php endif; ?>
        </div>

        <?php if (! session()->get('isLoggedIn')): ?>
            <a href="<?= base_url('masuk') ?>" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
                Masuk
            </a>
        <?php endif; ?>
    </div>

    <!-- Form Pencarian -->
    <form action="<?= base_url('beranda') ?>" method="get" class="mb-3">
        <?php if ($type !== ''): ?>
            <input type="hidden" name="type" value="<?= esc($type) ?>">
        <?php endif; ?>
        <?php if ($category !== ''): ?>
            <input type="hidden" name="category" value="<?= esc($category) ?>">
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
                placeholder="Cari barang atau area (misal: rak, Tebet)..."
                aria-label="Cari barang"
            >
            <?php if ($q !== ''): ?>
                <a href="<?= esc($buildFilterUrl(['q' => ''])) ?>" class="btn bg-white border-0 text-muted px-2" aria-label="Hapus pencarian">
                    <i class="bi bi-x-lg small"></i>
                </a>
            <?php endif; ?>
            <button type="submit" class="btn btn-success rounded-pill m-1 px-3 btn-sm fw-semibold">
                Cari
            </button>
        </div>
    </form>

    <!-- Tab Filter Tipe: Semua / Hibah / Tukar -->
    <div class="d-flex gap-2 mb-2">
        <a href="<?= esc($buildFilterUrl(['type' => ''])) ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $type === '' ? 'btn-success' : 'btn-light border text-muted' ?>">
            Semua
        </a>
        <a href="<?= esc($buildFilterUrl(['type' => 'hibah'])) ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $type === 'hibah' ? 'btn-success' : 'btn-light border text-muted' ?>">
            <i class="bi bi-gift me-1"></i>Hibah
        </a>
        <a href="<?= esc($buildFilterUrl(['type' => 'tukar'])) ?>"
           class="btn btn-sm rounded-pill flex-fill fw-semibold <?= $type === 'tukar' ? 'btn-warning text-dark' : 'btn-light border text-muted' ?>">
            <i class="bi bi-arrow-left-right me-1"></i>Tukar
        </a>
    </div>

    <!-- Chip Filter Kategori (Scroll Horizontal) -->
    <div class="chip-scroll mb-3">
        <a href="<?= esc($buildFilterUrl(['category' => ''])) ?>"
           class="chip-item <?= $category === '' ? 'active' : '' ?>">
            Semua Kategori
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= esc($buildFilterUrl(['category' => $cat])) ?>"
               class="chip-item <?= $category === $cat ? 'active' : '' ?>">
                <?= esc($cat) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Bar Info Hasil & Urutkan -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="small text-muted">
            <?php if ($hasActiveFilter): ?>
                Menampilkan <strong><?= count($items) ?></strong> hasil
                <a href="<?= base_url('beranda') ?>" class="text-success text-decoration-none ms-1 fw-semibold">Reset</a>
            <?php else: ?>
                Barang tersedia terbaru
            <?php endif; ?>
        </div>

        <div class="btn-group btn-group-sm" role="group" aria-label="Urutkan">
            <a href="<?= esc($buildFilterUrl(['sort' => 'terbaru'])) ?>"
               class="btn <?= $sort !== 'terlama' ? 'btn-outline-success active' : 'btn-outline-secondary' ?> py-0 px-2"
               style="font-size: 0.72rem;">
                Terbaru
            </a>
            <a href="<?= esc($buildFilterUrl(['sort' => 'terlama'])) ?>"
               class="btn <?= $sort === 'terlama' ? 'btn-outline-success active' : 'btn-outline-secondary' ?> py-0 px-2"
               style="font-size: 0.72rem;">
                Terlama
            </a>
        </div>
    </div>

    <!-- Grid Katalog Barang -->
    <?php if (empty($items)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center my-3">
            <div class="text-success opacity-75 mb-2" style="font-size: 2.5rem;">
                <i class="bi bi-inbox"></i>
            </div>
            <h2 class="h6 fw-bold mb-1">Belum ada barang yang cocok</h2>
            <p class="text-muted small mb-3">
                <?php if ($hasActiveFilter): ?>
                    Coba ubah kata kunci pencarian atau reset filter kategori.
                <?php else: ?>
                    Jadilah yang pertama membagikan barang layak pakai di sekitarmu.
                <?php endif; ?>
            </p>
            <div class="d-flex justify-content-center gap-2">
                <?php if ($hasActiveFilter): ?>
                    <a href="<?= base_url('beranda') ?>" class="btn btn-outline-success btn-sm rounded-pill px-3">
                        Reset Filter
                    </a>
                <?php endif; ?>
                <a href="<?= base_url('barang/tambah') ?>" class="btn btn-success btn-sm rounded-pill px-3">
                    <i class="bi bi-plus-lg me-1"></i> Posting Barang
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row row-cols-2 g-2 g-sm-3">
            <?php foreach ($items as $item): ?>
                <?php
                    $isHibah   = ($item['type'] ?? 'hibah') === 'hibah';
                    $hasPhoto  = ! empty($item['photo_path']) && is_file(FCPATH . $item['photo_path']);
                    $iconClass = $categoryIcons[$item['category'] ?? ''] ?? 'bi-box-seam';
                ?>
                <div class="col">
                    <a href="<?= base_url('barang/' . $item['id']) ?>" class="text-decoration-none text-dark d-block h-100">
                        <div class="card item-card shadow-sm h-100 bg-white">
                            <!-- Foto / Fallback -->
                            <div class="item-thumb-wrap">
                                <?php if ($hasPhoto): ?>
                                    <img src="<?= base_url($item['photo_path']) ?>" alt="<?= esc($item['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="item-thumb-fallback">
                                        <i class="bi <?= esc($iconClass) ?>"></i>
                                    </div>
                                <?php endif; ?>

                                <span class="item-type-badge <?= $isHibah ? 'bg-success text-white' : 'bg-warning text-dark' ?>">
                                    <?= $isHibah ? 'Hibah' : 'Tukar' ?>
                                </span>
                            </div>

                            <!-- Info Ringkas -->
                            <div class="card-body p-2 d-flex flex-column">
                                <div class="text-muted mb-1 text-truncate" style="font-size: 0.7rem;">
                                    <?= esc($item['category']) ?> &bull; <?= esc($item['condition_label']) ?>
                                </div>

                                <h2 class="fw-semibold mb-2 line-clamp-2" style="font-size: 0.85rem; line-height: 1.3;">
                                    <?= esc($item['title']) ?>
                                </h2>

                                <div class="mt-auto pt-1 border-top">
                                    <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                                        <i class="bi bi-geo-alt-fill text-success me-1"></i><?= esc($item['area_name']) ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center text-muted mt-1" style="font-size: 0.68rem;">
                                        <span class="text-truncate me-1"><?= esc($item['owner_name'] ?? 'Pengguna') ?></span>
                                        <span class="flex-shrink-0"><?= esc($timeAgo($item['created_at'] ?? null)) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Paginasi Sederhana -->
        <?php if ($pager && $pager->getPageCount('catalog') > 1): ?>
            <?php
                $prevUri     = $pager->getPreviousPageURI('catalog');
                $nextUri     = $pager->getNextPageURI('catalog');
                $currentPage = $pager->getCurrentPage('catalog');
                $pageCount   = $pager->getPageCount('catalog');
            ?>
            <div class="d-flex justify-content-between align-items-center mt-3 pt-2">
                <a href="<?= $prevUri ? esc($prevUri) : '#' ?>"
                    class="btn btn-outline-success btn-sm rounded-pill px-3 <?= $prevUri ? '' : 'disabled' ?>">
                    <i class="bi bi-chevron-left"></i> Sebelumnya
                </a>
                <span class="small text-muted">Hal. <?= $currentPage ?> / <?= $pageCount ?></span>
                <a href="<?= $nextUri ? esc($nextUri) : '#' ?>"
                    class="btn btn-outline-success btn-sm rounded-pill px-3 <?= $nextUri ? '' : 'disabled' ?>">
                    Berikutnya <i class="bi bi-chevron-right"></i>
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>