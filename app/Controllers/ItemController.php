<?php

namespace App\Controllers;

use App\Models\ItemModel;
use App\Models\ClaimModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class ItemController extends BaseController
{
    protected ItemModel $itemModel;

    public function __construct()
    {
        $this->itemModel = new ItemModel();
    }

    /**
     * Form tambah/posting barang baru (wajib login).
     */
    public function create()
    {
        return view('items/create', [
            'title'      => 'Posting Barang — Brukt',
            'categories' => ItemModel::CATEGORIES,
            'conditions' => ItemModel::CONDITIONS,
        ]);
    }

    /**
     * Simpan barang baru beserta foto & koordinat lokasi.
     */
    public function store()
    {
        $categoryList  = implode(',', ItemModel::CATEGORIES);
        $conditionList = implode(',', ItemModel::CONDITIONS);

        $rules = [
            'title'           => 'required|min_length[5]|max_length[150]',
            'type'            => 'required|in_list[hibah,tukar]',
            'category'        => "required|in_list[{$categoryList}]",
            'condition_label' => "required|in_list[{$conditionList}]",
            'description'     => 'required|min_length[15]|max_length[2000]',
            'area_name'       => 'required|min_length[3]|max_length[100]',
            'latitude'        => 'required|numeric|greater_than_equal_to[-90]|less_than_equal_to[90]',
            'longitude'       => 'required|numeric|greater_than_equal_to[-180]|less_than_equal_to[180]',
            'photo'           => 'uploaded[photo]|max_size[photo,3072]|is_image[photo]|mime_in[photo,image/jpg,image/jpeg,image/png,image/webp]',
        ];

        $messages = [
            'title' => [
                'required'   => 'Judul barang wajib diisi.',
                'min_length' => 'Judul barang minimal 5 karakter.',
                'max_length' => 'Judul barang maksimal 150 karakter.',
            ],
            'type' => [
                'required' => 'Pilih tipe penawaran (Hibah atau Tukar).',
                'in_list'  => 'Tipe penawaran tidak valid.',
            ],
            'category' => [
                'required' => 'Kategori wajib dipilih.',
                'in_list'  => 'Kategori tidak valid.',
            ],
            'condition_label' => [
                'required' => 'Kondisi barang wajib dipilih.',
                'in_list'  => 'Kondisi barang tidak valid.',
            ],
            'description' => [
                'required'   => 'Deskripsi barang wajib diisi.',
                'min_length' => 'Deskripsi minimal 15 karakter agar calon penerima jelas.',
                'max_length' => 'Deskripsi maksimal 2000 karakter.',
            ],
            'area_name' => [
                'required'   => 'Nama area/kecamatan wajib diisi.',
                'min_length' => 'Nama area minimal 3 karakter.',
                'max_length' => 'Nama area maksimal 100 karakter.',
            ],
            'latitude' => [
                'required' => 'Silakan tandai titik lokasi pada peta.',
                'numeric'  => 'Koordinat lintang tidak valid.',
            ],
            'longitude' => [
                'required' => 'Silakan tandai titik lokasi pada peta.',
                'numeric'  => 'Koordinat bujur tidak valid.',
            ],
            'photo' => [
                'uploaded' => 'Foto barang wajib diunggah.',
                'max_size' => 'Ukuran foto maksimal 3 MB.',
                'is_image' => 'File yang diunggah harus berupa gambar.',
                'mime_in'  => 'Format foto harus JPG, PNG, atau WEBP.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $photoFile = $this->request->getFile('photo');
        $uploadDir = FCPATH . 'uploads/items';

        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (! $photoFile->isValid() || $photoFile->hasMoved()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Foto gagal diproses. Silakan unggah ulang.');
        }

        $newFileName = $photoFile->getRandomName();
        $photoFile->move($uploadDir, $newFileName);

        $itemId = $this->itemModel->insert([
            'user_id'         => (int) session()->get('user_id'),
            'title'           => trim((string) $this->request->getPost('title')),
            'description'     => trim((string) $this->request->getPost('description')),
            'category'        => (string) $this->request->getPost('category'),
            'type'            => (string) $this->request->getPost('type'),
            'condition_label' => (string) $this->request->getPost('condition_label'),
            'photo_path'      => 'uploads/items/' . $newFileName,
            'area_name'       => trim((string) $this->request->getPost('area_name')),
            'latitude'        => (float) $this->request->getPost('latitude'),
            'longitude'       => (float) $this->request->getPost('longitude'),
            'status'          => 'available',
        ]);

        if (! $itemId) {
            // Hapus file jika insert DB gagal
            $savedPath = $uploadDir . DIRECTORY_SEPARATOR . $newFileName;
            if (is_file($savedPath)) {
                @unlink($savedPath);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Barang gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->to('/barang/' . $itemId)
            ->with('success', 'Barang berhasil dipublikasikan ke katalog Brukt!');
    }

    /**
     * Halaman detail barang (dapat diakses publik).
     */
    public function show(int $id)
    {
        $item = $this->itemModel->getDetailById($id);

        if (! $item) {
            throw PageNotFoundException::forPageNotFound('Barang tidak ditemukan.');
        }

        $currentUserId = (int) session()->get('user_id');
        $isLoggedIn    = (bool) session()->get('isLoggedIn');
        $isOwner       = $isLoggedIn && $currentUserId === (int) $item['user_id'];

        if ($item['status'] === 'removed' && ! $isOwner) {
            throw PageNotFoundException::forPageNotFound('Barang sudah tidak tersedia.');
        }

        $claimModel         = new ClaimModel();
        $existingClaim      = null;
        $pendingClaimsCount = 0;

        if ($isLoggedIn) {
            if ($isOwner) {
                $pendingClaimsCount = $claimModel->countPendingByItem($id);
            } else {
                $existingClaim = $claimModel->findActiveByUser($id, $currentUserId);
            }
        }

        return view('items/show', [
            'title'              => $item['title'] . ' — Brukt',
            'item'               => $item,
            'isOwner'            => $isOwner,
            'ownerRating'        => (new \App\Models\ReviewModel())->getUserRatingSummary((int) $item['user_id']),
            'existingClaim'      => $existingClaim,
            'pendingClaimsCount' => $pendingClaimsCount,
        ]);
    }

    /**
     * Halaman daftar barang milik pengguna yang sedang login.
     */
    public function myItems()
    {
        $userId = (int) session()->get('user_id');
        $status = (string) $this->request->getGet('status');

        if (! in_array($status, ['available', 'reserved', 'completed'], true)) {
            $status = '';
        }

        return view('items/my_items', [
            'title'        => 'Barang Saya — Brukt',
            'items'        => $this->itemModel->getByOwner($userId, $status),
            'stats'        => $this->itemModel->getOwnerStats($userId),
            'activeStatus' => $status,
        ]);
    }

    /**
     * Form edit barang (khusus pemilik).
     */
    public function edit(int $id)
    {
        $item = $this->findOwnedItem($id);
        if (! $item) {
            return redirect()->to('/barang-saya')
                ->with('error', 'Barang tidak ditemukan atau Anda tidak memiliki akses.');
        }

        return view('items/edit', [
            'title'      => 'Edit Barang — Brukt',
            'item'       => $item,
            'categories' => ItemModel::CATEGORIES,
            'conditions' => ItemModel::CONDITIONS,
        ]);
    }

    /**
     * Simpan perubahan barang (foto bersifat opsional saat edit).
     */
    public function update(int $id)
    {
        $item = $this->findOwnedItem($id);
        if (! $item) {
            return redirect()->to('/barang-saya')
                ->with('error', 'Barang tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $categoryList  = implode(',', ItemModel::CATEGORIES);
        $conditionList = implode(',', ItemModel::CONDITIONS);

        $rules = [
            'title'           => 'required|min_length[5]|max_length[150]',
            'type'            => 'required|in_list[hibah,tukar]',
            'category'        => "required|in_list[{$categoryList}]",
            'condition_label' => "required|in_list[{$conditionList}]",
            'status'          => 'required|in_list[available,reserved,completed]',
            'description'     => 'required|min_length[15]|max_length[2000]',
            'area_name'       => 'required|min_length[3]|max_length[100]',
            'latitude'        => 'required|numeric|greater_than_equal_to[-90]|less_than_equal_to[90]',
            'longitude'       => 'required|numeric|greater_than_equal_to[-180]|less_than_equal_to[180]',
        ];

        $messages = [
            'title' => [
                'required'   => 'Judul barang wajib diisi.',
                'min_length' => 'Judul barang minimal 5 karakter.',
                'max_length' => 'Judul barang maksimal 150 karakter.',
            ],
            'type' => [
                'required' => 'Pilih tipe penawaran (Hibah atau Tukar).',
                'in_list'  => 'Tipe penawaran tidak valid.',
            ],
            'category' => [
                'required' => 'Kategori wajib dipilih.',
                'in_list'  => 'Kategori tidak valid.',
            ],
            'condition_label' => [
                'required' => 'Kondisi barang wajib dipilih.',
                'in_list'  => 'Kondisi barang tidak valid.',
            ],
            'status' => [
                'required' => 'Status barang wajib dipilih.',
                'in_list'  => 'Status barang tidak valid.',
            ],
            'description' => [
                'required'   => 'Deskripsi barang wajib diisi.',
                'min_length' => 'Deskripsi minimal 15 karakter agar calon penerima jelas.',
                'max_length' => 'Deskripsi maksimal 2000 karakter.',
            ],
            'area_name' => [
                'required'   => 'Nama area/kecamatan wajib diisi.',
                'min_length' => 'Nama area minimal 3 karakter.',
                'max_length' => 'Nama area maksimal 100 karakter.',
            ],
            'latitude' => [
                'required' => 'Silakan tandai titik lokasi pada peta.',
                'numeric'  => 'Koordinat lintang tidak valid.',
            ],
            'longitude' => [
                'required' => 'Silakan tandai titik lokasi pada peta.',
                'numeric'  => 'Koordinat bujur tidak valid.',
            ],
            'photo' => [
                'uploaded' => 'Foto barang gagal diunggah atau ukuran melebihi batas server.',
                'max_size' => 'Ukuran foto maksimal 3 MB.',
                'is_image' => 'File yang diunggah harus berupa gambar.',
                'mime_in'  => 'Format foto harus JPG, PNG, atau WEBP.',
            ],
        ];

        $photoFile   = $this->request->getFile('photo');
        $hasNewPhoto = $photoFile && $photoFile->getError() !== UPLOAD_ERR_NO_FILE;

        if ($hasNewPhoto) {
            $rules['photo'] = 'uploaded[photo]|max_size[photo,3072]|is_image[photo]|mime_in[photo,image/jpg,image/jpeg,image/png,image/webp]';
        }

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $updateData = [
            'title'           => trim((string) $this->request->getPost('title')),
            'type'            => (string) $this->request->getPost('type'),
            'category'        => (string) $this->request->getPost('category'),
            'condition_label' => (string) $this->request->getPost('condition_label'),
            'status'          => (string) $this->request->getPost('status'),
            'description'     => trim((string) $this->request->getPost('description')),
            'area_name'       => trim((string) $this->request->getPost('area_name')),
            'latitude'        => (float) $this->request->getPost('latitude'),
            'longitude'       => (float) $this->request->getPost('longitude'),
        ];

        $newPhotoPath = null;
        if ($hasNewPhoto) {
            if (! $photoFile->isValid() || $photoFile->hasMoved()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Foto baru gagal diproses. Silakan unggah ulang.');
            }

            $uploadDir = FCPATH . 'uploads/items';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $newFileName = $photoFile->getRandomName();
            $photoFile->move($uploadDir, $newFileName);
            $newPhotoPath             = 'uploads/items/' . $newFileName;
            $updateData['photo_path'] = $newPhotoPath;
        }

        if (! $this->itemModel->update($id, $updateData)) {
            if ($newPhotoPath && is_file(FCPATH . $newPhotoPath)) {
                @unlink(FCPATH . $newPhotoPath);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Perubahan gagal disimpan. Silakan coba lagi.');
        }

        // Hapus foto lama setelah database berhasil diperbarui
        if (
            $newPhotoPath
            && ! empty($item['photo_path'])
            && str_starts_with($item['photo_path'], 'uploads/items/')
        ) {
            $oldPath = FCPATH . $item['photo_path'];
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return redirect()->to('/barang-saya')
            ->with('success', 'Perubahan barang berhasil disimpan.');
    }

    /**
     * Ubah status ketersediaan barang secara cepat dari halaman Barang Saya.
     */
    public function updateStatus(int $id)
    {
        $item = $this->findOwnedItem($id);
        if (! $item) {
            return redirect()->to('/barang-saya')
                ->with('error', 'Barang tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $newStatus = (string) $this->request->getPost('status');
        $labels    = [
            'available' => 'Tersedia',
            'reserved'  => 'Dipesan',
            'completed' => 'Tersalurkan',
        ];

        if (! array_key_exists($newStatus, $labels)) {
            return redirect()->to('/barang-saya')
                ->with('error', 'Pilihan status tidak valid.');
        }

        $this->itemModel->update($id, ['status' => $newStatus]);

        return redirect()->back()
            ->with('success', 'Status "' . $item['title'] . '" diubah menjadi ' . $labels[$newStatus] . '.');
    }

    /**
     * Hapus barang dari katalog (soft delete via status = 'removed').
     */
    public function delete(int $id)
    {
        $item = $this->findOwnedItem($id);
        if (! $item) {
            return redirect()->to('/barang-saya')
                ->with('error', 'Barang tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $this->itemModel->update($id, ['status' => 'removed']);

        return redirect()->to('/barang-saya')
            ->with('success', 'Barang "' . $item['title'] . '" telah dihapus dari katalog.');
    }

    /**
     * Pastikan barang ada, belum dihapus, dan dimiliki pengguna saat ini.
     */
    private function findOwnedItem(int $id): ?array
    {
        $item = $this->itemModel->find($id);
        if (! $item || $item['status'] === 'removed') {
            return null;
        }

        if ((int) $item['user_id'] !== (int) session()->get('user_id')) {
            return null;
        }

        return $item;
    }
}