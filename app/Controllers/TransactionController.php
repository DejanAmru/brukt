<?php

namespace App\Controllers;

use App\Models\ClaimModel;
use App\Libraries\PushNotificationService;
use App\Models\ItemModel;
use App\Models\TransactionModel;
use App\Models\ReviewModel;
use App\Models\MeetupScheduleModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class TransactionController extends BaseController
{
    protected TransactionModel $transactionModel;
    protected ClaimModel $claimModel;
    protected ItemModel $itemModel;

    public function __construct()
    {
        $this->transactionModel = new TransactionModel();
        $this->claimModel       = new ClaimModel();
        $this->itemModel        = new ItemModel();
    }

    /**
     * Halaman Riwayat Transaksi (/riwayat).
     */
    public function index()
    {
        $userId = (int) session()->get('user_id');
        $filter = (string) $this->request->getGet('status');

        if (! in_array($filter, ['completed', 'ongoing', 'cancelled'], true)) {
            $filter = '';
        }

        return view('transactions/index', [
            'title'        => 'Riwayat Transaksi — Brukt',
            'transactions' => $this->transactionModel->getHistoryForUser($userId, $filter),
            'stats'        => $this->transactionModel->getUserStats($userId),
            'activeFilter' => $filter,
            'currentUser'  => $userId,
        ]);
    }

    /**
     * Halaman Detail & Bukti Serah Terima (/riwayat/{id}).
     */
    public function show(int $id)
    {
        $userId = (int) session()->get('user_id');
        $tx     = $this->transactionModel->getDetailForUser($id, $userId);

        if (! $tx) {
            throw PageNotFoundException::forPageNotFound('Data transaksi tidak ditemukan.');
        }

        $reviewModel    = new ReviewModel();
        $pair           = $reviewModel->getPairForTransaction($id);
        $counterpartyId = (int) $tx['donor_id'] === $userId ? (int) $tx['receiver_id'] : (int) $tx['donor_id'];

        return view('transactions/show', [
            'title'       => 'Detail Serah Terima — Brukt',
            'tx'          => $tx,
            'meetup'      => (new MeetupScheduleModel())->findByClaimId((int) $tx['claim_id']),
            'isDonor'     => (int) $tx['donor_id'] === $userId,
            'myReview'    => $pair[$userId] ?? null,
            'theirReview' => $pair[$counterpartyId] ?? null,
        ]);
    }

    /**
     * Konfirmasi serah terima dua arah (oleh pemilik atau penerima).
     */
    public function confirm(int $claimId)
    {
        $userId = (int) session()->get('user_id');
        $claim  = $this->claimModel->getWithItem($claimId);

        if (! $claim) {
            return redirect()->to('/aktivitas')
                ->with('error', 'Data klaim tidak ditemukan.');
        }

        $isDonor    = (int) $claim['owner_id'] === $userId;
        $isReceiver = (int) $claim['claimer_id'] === $userId;

        if (! $isDonor && ! $isReceiver) {
            return redirect()->to('/aktivitas')
                ->with('error', 'Anda tidak memiliki akses ke transaksi ini.');
        }

        $redirectTab = $isDonor ? 'masuk' : 'keluar';

        if ($claim['status'] !== 'accepted') {
            return redirect()->to('/aktivitas?tab=' . $redirectTab)
                ->with('error', 'Hanya klaim yang sudah diterima yang dapat dikonfirmasi.');
        }

        $existing = $this->transactionModel->findByClaimId($claimId);

        if ($existing && $existing['status'] === 'cancelled') {
            return redirect()->to('/aktivitas?tab=' . $redirectTab)
                ->with('error', 'Transaksi ini sudah dibatalkan.');
        }

        if ($existing && ! empty($existing['completed_at'])) {
            return redirect()->to('/riwayat/' . $existing['id'])
                ->with('success', 'Serah terima barang ini sudah selesai dikonfirmasi kedua pihak.');
        }

        // Cegah konfirmasi ganda dari pihak yang sama
        if ($existing && $isDonor && ! empty($existing['donor_confirmed_at'])) {
            return redirect()->back()
                ->with('success', 'Konfirmasi Anda sudah tercatat. Menunggu konfirmasi dari penerima.');
        }

        if ($existing && $isReceiver && ! empty($existing['receiver_confirmed_at'])) {
            return redirect()->back()
                ->with('success', 'Konfirmasi Anda sudah tercatat. Menunggu konfirmasi dari pemilik barang.');
        }

        $now = date('Y-m-d H:i:s');
        $db  = \Config\Database::connect();
        $db->transStart();

        $txId        = null;
        $isCompleted = false;

        if (! $existing) {
            $txId = $this->transactionModel->insert([
                'claim_id'              => $claimId,
                'item_id'               => (int) $claim['item_id'],
                'donor_id'              => (int) $claim['owner_id'],
                'receiver_id'           => (int) $claim['claimer_id'],
                'status'                => 'completed',
                'donor_confirmed_at'    => $isDonor ? $now : null,
                'receiver_confirmed_at' => $isReceiver ? $now : null,
                'completed_at'          => null,
            ]);
        } else {
            $txId = (int) $existing['id'];

            $donorConfirmed    = $isDonor ? $now : $existing['donor_confirmed_at'];
            $receiverConfirmed = $isReceiver ? $now : $existing['receiver_confirmed_at'];
            $isCompleted       = ! empty($donorConfirmed) && ! empty($receiverConfirmed);

            $this->transactionModel->update($txId, [
                'donor_confirmed_at'    => $donorConfirmed,
                'receiver_confirmed_at' => $receiverConfirmed,
                'completed_at'          => $isCompleted ? $now : null,
                'status'                => 'completed',
            ]);

            if ($isCompleted) {
                $this->itemModel->update((int) $claim['item_id'], ['status' => 'completed']);
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()
                ->with('error', 'Konfirmasi gagal disimpan. Silakan coba lagi.');
        }

        $targetUserId = $isDonor ? (int) $claim['claimer_id'] : (int) $claim['owner_id'];
        (new PushNotificationService())->sendToUser(
            $targetUserId,
            $isCompleted ? 'Serah Terima Selesai!' : 'Menunggu Konfirmasi Anda',
            $isCompleted
                ? 'Serah terima "' . $claim['item_title'] . '" sudah dikonfirmasi kedua pihak.'
                : ($isDonor ? 'Pemilik' : 'Penerima') . ' telah mengonfirmasi serah terima "' . $claim['item_title'] . '".',
            'riwayat/' . $txId,
            'tx-' . $txId
        );

        if ($isCompleted) {
            return redirect()->to('/riwayat/' . $txId)
                ->with('success', 'Serah terima selesai! Kedua pihak telah mengonfirmasi dan status barang kini Tersalurkan.');
        }

        $waitingParty = $isDonor ? 'penerima' : 'pemilik barang';

        return redirect()->to('/riwayat/' . $txId)
            ->with('success', 'Konfirmasi Anda berhasil dicatat. Menunggu konfirmasi dari ' . $waitingParty . ' untuk menyelesaikan transaksi.');
    }

    /**
     * Batalkan serah terima yang sudah diterima (sebelum selesai) oleh pemilik maupun penerima.
     */
    public function cancelAccepted(int $claimId)
    {
        $userId = (int) session()->get('user_id');
        $claim  = $this->claimModel->getWithItem($claimId);

        if (! $claim) {
            return redirect()->to('/aktivitas')
                ->with('error', 'Data klaim tidak ditemukan.');
        }

        $isDonor    = (int) $claim['owner_id'] === $userId;
        $isReceiver = (int) $claim['claimer_id'] === $userId;

        if (! $isDonor && ! $isReceiver) {
            return redirect()->to('/aktivitas')
                ->with('error', 'Anda tidak memiliki akses ke transaksi ini.');
        }

        $redirectTab = $isDonor ? 'masuk' : 'keluar';

        if ($claim['status'] !== 'accepted') {
            return redirect()->to('/aktivitas?tab=' . $redirectTab)
                ->with('error', 'Pengajuan ini tidak dalam tahap serah terima.');
        }

        $existing = $this->transactionModel->findByClaimId($claimId);
        if (($existing && ! empty($existing['completed_at'])) || $claim['item_status'] === 'completed') {
            return redirect()->to('/aktivitas?tab=' . $redirectTab)
                ->with('error', 'Transaksi yang sudah selesai tidak dapat dibatalkan.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->claimModel->update($claimId, ['status' => 'cancelled']);

        if ($existing) {
            $this->transactionModel->update((int) $existing['id'], [
                'status'       => 'cancelled',
                'completed_at' => null,
            ]);
        } else {
            $this->transactionModel->insert([
                'claim_id'              => $claimId,
                'item_id'               => (int) $claim['item_id'],
                'donor_id'              => (int) $claim['owner_id'],
                'receiver_id'           => (int) $claim['claimer_id'],
                'status'                => 'cancelled',
                'donor_confirmed_at'    => null,
                'receiver_confirmed_at' => null,
                'completed_at'          => null,
            ]);
        }

        if ($claim['item_status'] === 'reserved') {
            $this->itemModel->update((int) $claim['item_id'], ['status' => 'available']);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()
                ->with('error', 'Gagal membatalkan serah terima. Silakan coba lagi.');
        }

        $targetUserId = $isDonor ? (int) $claim['claimer_id'] : (int) $claim['owner_id'];
        (new PushNotificationService())->sendToUser(
            $targetUserId,
            'Serah Terima Dibatalkan',
            'Proses serah terima "' . $claim['item_title'] . '" dibatalkan. Barang kembali tersedia.',
            'aktivitas?tab=' . ($isDonor ? 'keluar' : 'masuk'),
            'claim-' . $claimId
        );

        return redirect()->to('/aktivitas?tab=' . $redirectTab)
            ->with('success', 'Serah terima dibatalkan. Barang kembali berstatus Tersedia di katalog.');
    }
}