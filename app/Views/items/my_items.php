<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $statusMap = [
        'available' => ['label' => 'Tersedia', 'class' => 'bg-success-subtle text-success'],
        'reserved'  => ['label' => 'Dipesan', 'class' => 'bg-warning-subtle text-dark'],
        'completed' => ['label' => 'Tersalurkan', 'class' => 'bg-secondary-subtle text-secondary'],
    ];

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
?>

<div class="p-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('akun') ?>" class="btn btn-light btn-sm rounded-circle" aria-label="Kembali ke akun">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h1 class="h6 fw-bold mb-0">Barang Saya</h1>
                <div class="text-muted" style="font-size: 0.74rem;">Kelola postingan & status barang</div>
            </div>
        </div>

        <a href="<?= base_url('barang/tambah') ?>" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-plus-lg me-1"></i>Posting
        </a>
    </div>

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

    <!-- Tab Filter Status -->
    <div class="chip-scroll mb-3">
        <a href="<?= base_url('barang-saya') ?>" class="chip-item <?= $activeStatus === '' ? 'active' : '' ?>">
            Semua (<?= (int) ($stats['total'] ?? 0) ?>)
        </a>
        <a href="<?= base_url('barang-saya?status=available') ?>" class="chip-item <?= $activeStatus === 'available' ? 'active' : '' ?>">
            Tersedia (<?= (int) ($stats['available'] ?? 0) ?>)
        </a>
        <a href="<?= base_url('barang-saya?status=reserved') ?>" class="chip-item <?= $activeStatus === 'reserved' ? 'active' : '' ?>">
            Dipesan (<?= (int) ($stats['reserved'] ?? 0) ?>)
        </a>
        <a href="<?= base_url('barang-saya?status=completed') ?>" class="chip-item <?= $activeStatus === 'completed' ? 'active' : '' ?>">
            Tersalurkan (<?= (int) ($stats['completed'] ?? 0) ?>)
        </a>
    </div>

    <!-- Daftar Barang -->
    <?php if (empty($items)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center my-3">
            <div class="text-success opacity-75 mb-2" style="font-size: 2.5rem;">
                <i class="bi bi-box-seam"></i>
            </div>
            <h2 class="h6 fw-bold mb-1">
                <?= $activeStatus === '' ? 'Belum ada barang yang diposting' : 'Tidak ada barang dengan status ini' ?>
            </h2>
            <p class="text-muted small mb-3">
                <?= $activeStatus === '' ? 'Mulai bagikan barang layak pakai di sekitarmu sekarang.' : 'Coba pilih tab status lain untuk melihat postingan Anda.' ?>
            </p>
            <div class="d-flex justify-content-center gap-2">
                <?php if ($activeStatus !== ''): ?>
                    <a href="<?= base_url('barang-saya') ?>" class="btn btn-outline-success btn-sm rounded-pill px-3">
                        Lihat Semua
                    </a>
                <?php endif; ?>
                <a href="<?= base_url('barang/tambah') ?>" class="btn btn-success btn-sm rounded-pill px-3">
                    <i class="bi bi-plus-lg me-1"></i> Posting Barang
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($items as $item): ?>
                <?php
                    $isHibah    = ($item['type'] ?? 'hibah') === 'hibah';
                    $hasPhoto   = ! empty($item['photo_path']) && is_file(FCPATH . $item['photo_path']);
                    $iconClass  = $categoryIcons[$item['category'] ?? ''] ?? 'bi-box-seam';
                    $statusInfo = $statusMap[$item['status'] ?? 'available'] ?? $statusMap['available'];
                ?>
                <div class="card border-0 shadow-sm rounded-4 p-3">
                    <div class="d-flex gap-3">
                        <!-- Thumbnail -->
                        <a href="<?= base_url('barang/' . $item['id']) ?>" class="text-decoration-none">
                            <?php if ($hasPhoto): ?>
                                <img src="<?= base_url($item['photo_path']) ?>" alt="<?= esc($item['title']) ?>" class="my-item-thumb">
                            <?php else: ?>
                                <div class="my-item-thumb-fallback">
                                    <i class="bi <?= esc($iconClass) ?>"></i>
                                </div>
                            <?php endif; ?>
                        </a>

                        <!-- Info Barang -->
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap gap-1 mb-1">
                                <span class="badge rounded-pill <?= $isHibah ? 'bg-success text-white' : 'bg-warning text-dark' ?>" style="font-size: 0.65rem;">
                                    <?= $isHibah ? 'Hibah' : 'Tukar' ?>
                                </span>
                                <span class="badge rounded-pill <?= esc($statusInfo['class']) ?>" style="font-size: 0.65rem;">
                                    <?= esc($statusInfo['label']) ?>
                                </span>
                            </div>

                            <a href="<?= base_url('barang/' . $item['id']) ?>" class="text-decoration-none text-dark">
                                <h2 class="fw-semibold mb-1 line-clamp-2" style="font-size: 0.88rem; line-height: 1.3;">
                                    <?= esc($item['title']) ?>
                                </h2>
                            </a>

                            <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                                <i class="bi bi-geo-alt-fill text-success me-1"></i><?= esc($item['area_name']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Bar Aksi: Ubah Status Cepat, Edit, Hapus -->
                    <div class="d-flex align-items-center gap-2 mt-3 pt-2 border-top">
                        <form action="<?= base_url('barang/' . $item['id'] . '/status') ?>" method="post" class="flex-grow-1">
                            <?= csrf_field() ?>
                            <select
                                name="status"
                                class="form-select form-select-sm rounded-pill"
                                style="font-size: 0.75rem;"
                                aria-label="Ubah status barang"
                                onchange="this.form.submit()"
                            >
                                <option value="available" <?= $item['status'] === 'available' ? 'selected' : '' ?>>Status: Tersedia</option>
                                <option value="reserved" <?= $item['status'] === 'reserved' ? 'selected' : '' ?>>Status: Dipesan</option>
                                <option value="completed" <?= $item['status'] === 'completed' ? 'selected' : '' ?>>Status: Tersalurkan</option>
                            </select>
                        </form>

                        <a href="<?= base_url('barang/' . $item['id'] . '/edit') ?>"
                           class="btn btn-outline-success btn-sm rounded-pill px-3"
                           style="font-size: 0.75rem;"
                           aria-label="Edit barang">
                            <i class="bi bi-pencil-square"></i> Edit
                        </a>

                        <button
                            type="button"
                            class="btn btn-outline-danger btn-sm rounded-pill px-2"
                            data-bs-toggle="modal"
                            data-bs-target="#deleteItemModal"
                            data-delete-url="<?= esc(base_url('barang/' . $item['id'] . '/hapus')) ?>"
                            data-item-title="<?= esc($item['title']) ?>"
                            aria-label="Hapus barang"
                        >
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Konfirmasi Hapus (dipakai ulang untuk semua item) -->
<div class="modal fade" id="deleteItemModal" tabindex="-1" aria-labelledby="deleteItemLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h3 class="modal-title h6 fw-bold" id="deleteItemLabel">Hapus Barang?</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small text-muted">
                Barang <strong id="deleteItemTitle" class="text-dark"></strong> akan dihapus dari katalog publik Brukt.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <form id="deleteItemForm" method="post" action="">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3">Ya, Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const deleteModal = document.getElementById('deleteItemModal');
    if (deleteModal) {
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            deleteModal.querySelector('#deleteItemForm').setAttribute('action', trigger.getAttribute('data-delete-url'));
            deleteModal.querySelector('#deleteItemTitle').textContent = trigger.getAttribute('data-item-title');
        });
    }
</script>
<?= $this->endSection() ?>