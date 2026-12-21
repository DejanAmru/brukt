<?php

namespace App\Controllers;

use App\Models\ClaimModel;
use App\Models\ItemModel;
use App\Libraries\PushNotificationService;
use App\Models\TransactionModel;
use App\Models\MessageModel;
use App\Models\MeetupScheduleModel;

class ClaimController extends BaseController
{
    protected ClaimModel $claimModel;
    protected ItemModel $itemModel;

    public function __construct()
    {
        $this->claimModel = new ClaimModel();
        $this->itemModel  = new ItemModel();
    }

    /**
     * Halaman Aktivitas: Tab Klaim Masuk & Pengajuan Saya.
     */
    public function index()
    {
        $userId = (int) session()->get('user_id');
        $tab    = (string) $this->request->getGet('tab');
        $status = (string) $this->request->getGet('status');

        if (! in_array($tab, ['masuk', 'keluar'], true)) {
            $tab = 'masuk';
        }

        if (! in_array($status, ['pending', 'accepted', 'rejected', 'cancelled'], true)) {
            $status = '';
        }

        $incomingPending = $this->claimModel->countPendingIncoming($userId);
        $claims          = $tab === 'masuk'
            ? $this->claimModel->getIncomingForOwner($userId, $status)
            : $this->claimModel->getOutgoingForClaimer($userId, $status);

        $claimIds  = array_map(static fn ($c) => (int) $c['id'], $claims);
        $meetupMap = (new MeetupScheduleModel())->getMapByClaimIds($claimIds);
        $unreadChatMap = (new MessageModel())->getUnreadMapByClaimIds($claimIds, $userId);

        return view('claims/index', [
            'title'           => 'Aktivitas Klaim — Brukt',
            'activeTab'       => $tab,
            'activeStatus'    => $status,
            'claims'          => $claims,
            'meetupMap'       => $meetupMap,
            'unreadChatMap'   => $unreadChatMap,
            'incomingPending' => $incomingPending,
        ]);
    }

    /**
     * Ajukan klaim hibah atau penawaran tukar barang.
     */
    public function store(int $itemId)
    {
        $userId = (int) session()->get('user_id');
        $item   = $this->itemModel->find($itemId);

        if (! $item || $item['status'] === 'removed') {
            return redirect()->to('/beranda')
                ->with('error', 'Barang tidak ditemukan.');
        }

        if ((int) $item['user_id'] === $userId) {
            return redirect()->to('/barang/' . $itemId)
                ->with('error', 'Anda tidak dapat mengklaim barang milik sendiri.');
        }

        if ($item['status'] !== 'available') {
            return redirect()->to('/barang/' . $itemId)
                ->with('error', 'Barang ini sudah dipesan atau tidak tersedia lagi.');
        }

        $existing = $this->claimModel->findActiveByUser($itemId, $userId);
        if ($existing) {
            return redirect()->to('/barang/' . $itemId)
                ->with('error', 'Anda sudah memiliki pengajuan aktif untuk barang ini.');
        }

        $isTukar = $item['type'] === 'tukar';

        $rules = [
            'notes' => 'required|min_length[5]|max_length[1000]',
        ];

        $messages = [
            'notes' => [
                'required'   => 'Tuliskan pesan singkat atau rencana pengambilan barang.',
                'min_length' => 'Pesan minimal 5 karakter.',
                'max_length' => 'Pesan maksimal 1000 karakter.',
            ],
            'barter_offer_title' => [
                'required'   => 'Nama barang yang Anda tawarkan untuk ditukar wajib diisi.',
                'min_length' => 'Nama barang tawaran minimal 3 karakter.',
                'max_length' => 'Nama barang tawaran maksimal 150 karakter.',
            ],
            'barter_offer_photo' => [
                'uploaded' => 'Foto barang tawaran gagal diunggah.',
                'max_size' => 'Ukuran foto tawaran maksimal 3 MB.',
                'is_image' => 'File foto tawaran harus berupa gambar.',
                'mime_in'  => 'Format foto harus JPG, PNG, atau WEBP.',
            ],
        ];

        $photoFile   = $this->request->getFile('barter_offer_photo');
        $hasNewPhoto = $isTukar && $photoFile && $photoFile->getError() !== UPLOAD_ERR_NO_FILE;

        if ($isTukar) {
            $rules['barter_offer_title'] = 'required|min_length[3]|max_length[150]';
            if ($hasNewPhoto) {
                $rules['barter_offer_photo'] = 'uploaded[barter_offer_photo]|max_size[barter_offer_photo,3072]|is_image[barter_offer_photo]|mime_in[barter_offer_photo,image/jpg,image/jpeg,image/png,image/webp]';
            }
        }

        if (! $this->validate($rules, $messages)) {
            return redirect()->to('/barang/' . $itemId)
                ->withInput()
                ->with('claim_errors', $this->validator->getErrors());
        }

        $barterPhotoPath = null;
        if ($hasNewPhoto) {
            if (! $photoFile->isValid() || $photoFile->hasMoved()) {
                return redirect()->to('/barang/' . $itemId)
                    ->withInput()
                    ->with('error', 'Foto barang tawaran gagal diproses. Silakan coba lagi.');
            }

            $uploadDir = FCPATH . 'uploads/barter';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $newFileName = $photoFile->getRandomName();
            $photoFile->move($uploadDir, $newFileName);
            $barterPhotoPath = 'uploads/barter/' . $newFileName;
        }

        $claimId = $this->claimModel->insert([
            'item_id'            => $itemId,
            'claimer_id'         => $userId,
            'claim_type'         => $item['type'],
            'barter_offer_title' => $isTukar ? trim((string) $this->request->getPost('barter_offer_title')) : null,
            'barter_offer_photo' => $barterPhotoPath,
            'notes'              => trim((string) $this->request->getPost('notes')),
            'status'             => 'pending',
        ]);

        if (! $claimId) {
            if ($barterPhotoPath && is_file(FCPATH . $barterPhotoPath)) {
                @unlink(FCPATH . $barterPhotoPath);
            }

            return redirect()->to('/barang/' . $itemId)
                ->withInput()
                ->with('error', 'Pengajuan gagal dikirim. Silakan coba lagi.');
        }

        (new PushNotificationService())->sendToUser(
            (int) $item['user_id'],
            $isTukar ? 'Penawaran Tukar Baru' : 'Klaim Hibah Baru',
            'Ada pengajuan baru untuk "' . $item['title'] . '".',
            'aktivitas?tab=masuk&status=pending',
            'claim-' . $claimId
        );

        return redirect()->to('/aktivitas?tab=keluar')
            ->with('success', $isTukar
                ? 'Penawaran tukar berhasil dikirim! Tunggu persetujuan pemilik barang.'
                : 'Klaim hibah berhasil dikirim! Tunggu persetujuan pemilik barang.'
            );
    }

    /**
     * Pemilik menerima pengajuan klaim.
     */
    public function accept(int $claimId)
    {
        $userId = (int) session()->get('user_id');
        $claim  = $this->claimModel->getWithItem($claimId);

        if (! $claim || (int) $claim['owner_id'] !== $userId) {
            return redirect()->to('/aktivitas?tab=masuk')
                ->with('error', 'Pengajuan tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($claim['status'] !== 'pending') {
            return redirect()->to('/aktivitas?tab=masuk')
                ->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        if ($claim['item_status'] !== 'available') {
            return redirect()->to('/aktivitas?tab=masuk')
                ->with('error', 'Barang ini sudah dipesan atau tidak tersedia lagi.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // 1. Terima klaim yang dipilih
        $this->claimModel->update($claimId, ['status' => 'accepted']);

        // 2. Otomatis tolak klaim pending lain untuk barang yang sama
        $this->claimModel
            ->where('item_id', (int) $claim['item_id'])
            ->where('id !=', $claimId)
            ->where('status', 'pending')
            ->set(['status' => 'rejected'])
            ->update();

        // 3. Tandai barang sebagai dipesan (reserved)
        $this->itemModel->update((int) $claim['item_id'], ['status' => 'reserved']);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/aktivitas?tab=masuk')
                ->with('error', 'Gagal memproses persetujuan klaim. Silakan coba lagi.');
        }

        (new PushNotificationService())->sendToUser(
            (int) $claim['claimer_id'],
            'Pengajuan Diterima!',
            'Pemilik menyetujui pengajuan Anda untuk "' . $claim['item_title'] . '".',
            'aktivitas?tab=keluar&status=accepted',
            'claim-' . $claimId
        );

        return redirect()->to('/aktivitas?tab=masuk')
            ->with('success', 'Pengajuan diterima! Status barang diubah menjadi Dipesan. Silakan koordinasi serah terima.');
    }

    /**
     * Pemilik menolak pengajuan klaim.
     */
    public function reject(int $claimId)
    {
        $userId = (int) session()->get('user_id');
        $claim  = $this->claimModel->getWithItem($claimId);

        if (! $claim || (int) $claim['owner_id'] !== $userId) {
            return redirect()->to('/aktivitas?tab=masuk')
                ->with('error', 'Pengajuan tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($claim['status'] !== 'pending') {
            return redirect()->to('/aktivitas?tab=masuk')
                ->with('error', 'Pengajuan ini tidak dapat ditolak lagi.');
        }

        $this->claimModel->update($claimId, ['status' => 'rejected']);

        (new PushNotificationService())->sendToUser(
            (int) $claim['claimer_id'],
            'Pengajuan Ditolak',
            'Maaf, pengajuan Anda untuk "' . $claim['item_title'] . '" belum dapat diterima.',
            'aktivitas?tab=keluar&status=rejected',
            'claim-' . $claimId
        );

        return redirect()->to('/aktivitas?tab=masuk')
            ->with('success', 'Pengajuan klaim telah ditolak.');
    }

    /**
     * Pemohon membatalkan pengajuan klaimnya.
     */
    public function cancel(int $claimId)
    {
        $userId = (int) session()->get('user_id');
        $claim  = $this->claimModel->getWithItem($claimId);

        if (! $claim || (int) $claim['claimer_id'] !== $userId) {
            return redirect()->to('/aktivitas?tab=keluar')
                ->with('error', 'Pengajuan tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if (! in_array($claim['status'], ['pending', 'accepted'], true)) {
            return redirect()->to('/aktivitas?tab=keluar')
                ->with('error', 'Pengajuan ini sudah tidak aktif.');
        }

        $txModel  = new TransactionModel();
        $existing = $txModel->findByClaimId($claimId);

        if (($existing && ! empty($existing['completed_at'])) || ($claim['status'] === 'accepted' && $claim['item_status'] === 'completed')) {
            return redirect()->to('/aktivitas?tab=keluar')
                ->with('error', 'Transaksi yang sudah selesai tidak dapat dibatalkan.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->claimModel->update($claimId, ['status' => 'cancelled']);

        if ($claim['status'] === 'accepted') {
            if ($existing) {
                $txModel->update((int) $existing['id'], ['status' => 'cancelled', 'completed_at' => null]);
            }

            if ($claim['item_status'] === 'reserved') {
                $this->itemModel->update((int) $claim['item_id'], ['status' => 'available']);
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/aktivitas?tab=keluar')
                ->with('error', 'Gagal membatalkan pengajuan. Silakan coba lagi.');
        }

        (new PushNotificationService())->sendToUser(
            (int) $claim['owner_id'],
            'Pengajuan Dibatalkan',
            'Pemohon membatalkan pengajuan untuk "' . $claim['item_title'] . '".',
            'aktivitas?tab=masuk',
            'claim-' . $claimId
        );

        return redirect()->to('/aktivitas?tab=keluar')
            ->with('success', 'Pengajuan klaim telah dibatalkan.');
    }
}