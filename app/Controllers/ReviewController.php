<?php

namespace App\Controllers;

use App\Libraries\PushNotificationService;
use App\Models\ReviewModel;
use App\Models\TransactionModel;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class ReviewController extends BaseController
{
    protected ReviewModel $reviewModel;
    protected TransactionModel $transactionModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->reviewModel      = new ReviewModel();
        $this->transactionModel = new TransactionModel();
        $this->userModel        = new UserModel();
    }

    /**
     * Validasi akses dan status transaksi selesai sebelum membuat ulasan.
     */
    private function resolveCompletedTransaction(int $txId): array|RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $tx     = $this->transactionModel->getDetailForUser($txId, $userId);

        if (! $tx) {
            return redirect()->to('/riwayat')
                ->with('error', 'Data transaksi tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($tx['status'] !== 'completed' || empty($tx['completed_at'])) {
            return redirect()->to('/riwayat/' . $txId)
                ->with('error', 'Ulasan hanya dapat diberikan setelah serah terima selesai dikonfirmasi kedua pihak.');
        }

        $isDonor = (int) $tx['donor_id'] === $userId;

        return [
            'userId'         => $userId,
            'tx'             => $tx,
            'isDonor'        => $isDonor,
            'revieweeId'     => $isDonor ? (int) $tx['receiver_id'] : (int) $tx['donor_id'],
            'revieweeName'   => $isDonor ? ($tx['receiver_name'] ?? 'Penerima') : ($tx['donor_name'] ?? 'Pemilik Barang'),
            'revieweeAvatar' => $isDonor ? ($tx['receiver_avatar'] ?? null) : ($tx['donor_avatar'] ?? null),
            'revieweeRole'   => $isDonor ? 'Penerima' : 'Pemilik Barang',
        ];
    }

    /**
     * Halaman Ulasan & Rating Saya (/ulasan).
     */
    public function index()
    {
        $userId = (int) session()->get('user_id');
        $tab    = (string) $this->request->getGet('tab');

        if (! in_array($tab, ['diterima', 'diberikan'], true)) {
            $tab = 'diterima';
        }

        $reviews = $tab === 'diterima'
            ? $this->reviewModel->getReceivedByUser($userId)
            : $this->reviewModel->getGivenByUser($userId);

        return view('reviews/index', [
            'title'     => 'Ulasan & Rating Saya — Brukt',
            'activeTab' => $tab,
            'summary'   => $this->reviewModel->getUserRatingSummary($userId),
            'reviews'   => $reviews,
        ]);
    }

    /**
     * Halaman reputasi & ulasan publik seorang pengguna (/ulasan/pengguna/{userId}).
     */
    public function user(int $targetUserId)
    {
        $targetUser = $this->userModel->find($targetUserId);

        if (! $targetUser) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        // Hanya kirim data publik (jangan pernah ekspos email/telepon/alamat)
        $publicUser = [
            'id'         => (int) $targetUser['id'],
            'name'       => (string) $targetUser['name'],
            'avatar'     => $targetUser['avatar'] ?? null,
            'created_at' => $targetUser['created_at'] ?? null,
        ];

        return view('reviews/user', [
            'title'      => 'Ulasan ' . $publicUser['name'] . ' — Brukt',
            'targetUser' => $publicUser,
            'summary'    => $this->reviewModel->getUserRatingSummary($targetUserId),
            'reviews'    => $this->reviewModel->getReceivedByUser($targetUserId),
        ]);
    }

    /**
     * Form beri ulasan setelah transaksi selesai (/riwayat/{txId}/ulasan).
     */
    public function create(int $txId)
    {
        $ctx = $this->resolveCompletedTransaction($txId);
        if ($ctx instanceof RedirectResponse) {
            return $ctx;
        }

        if ($this->reviewModel->findByTransactionAndReviewer($txId, $ctx['userId'])) {
            return redirect()->to('/riwayat/' . $txId)
                ->with('error', 'Anda sudah memberikan ulasan untuk transaksi ini.');
        }

        return view('reviews/create', [
            'title'          => 'Beri Ulasan — Brukt',
            'tx'             => $ctx['tx'],
            'revieweeName'   => $ctx['revieweeName'],
            'revieweeAvatar' => $ctx['revieweeAvatar'],
            'revieweeRole'   => $ctx['revieweeRole'],
            'ratingLabels'   => ReviewModel::RATING_LABELS,
        ]);
    }

    /**
     * Simpan ulasan & rating transaksi.
     */
    public function store(int $txId)
    {
        $ctx = $this->resolveCompletedTransaction($txId);
        if ($ctx instanceof RedirectResponse) {
            return $ctx;
        }

        if ($this->reviewModel->findByTransactionAndReviewer($txId, $ctx['userId'])) {
            return redirect()->to('/riwayat/' . $txId)
                ->with('error', 'Anda sudah memberikan ulasan untuk transaksi ini.');
        }

        $rules = [
            'rating'  => 'required|in_list[1,2,3,4,5]',
            'comment' => 'permit_empty|max_length[500]',
        ];

        $messages = [
            'rating' => [
                'required' => 'Pilih jumlah bintang (1 sampai 5).',
                'in_list'  => 'Nilai rating harus berupa angka 1 sampai 5.',
            ],
            'comment' => [
                'max_length' => 'Komentar ulasan maksimal 500 karakter.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->to('/riwayat/' . $txId . '/ulasan')
                ->withInput()
                ->with('review_errors', $this->validator->getErrors());
        }

        $rating  = (int) $this->request->getPost('rating');
        $comment = trim((string) $this->request->getPost('comment'));

        try {
            $inserted = $this->reviewModel->insert([
                'transaction_id' => $txId,
                'item_id'        => (int) $ctx['tx']['item_id'],
                'reviewer_id'    => $ctx['userId'],
                'reviewee_id'    => $ctx['revieweeId'],
                'rating'         => $rating,
                'comment'        => $comment !== '' ? $comment : null,
            ]);
        } catch (DatabaseException $e) {
            if ($this->reviewModel->findByTransactionAndReviewer($txId, $ctx['userId'])) {
                return redirect()->to('/riwayat/' . $txId)
                    ->with('error', 'Anda sudah memberikan ulasan untuk transaksi ini.');
            }
            $inserted = false;
        }

        if (! $inserted) {
            return redirect()->to('/riwayat/' . $txId . '/ulasan')
                ->withInput()
                ->with('error', 'Gagal menyimpan ulasan. Silakan coba lagi.');
        }

        $reviewerName = (string) (session()->get('user_name') ?: ($ctx['isDonor'] ? 'Pemilik barang' : 'Penerima'));
        (new PushNotificationService())->sendToUser(
            $ctx['revieweeId'],
            'Ulasan Baru (' . $rating . '★)',
            $reviewerName . ' memberi ulasan untuk transaksi "' . $ctx['tx']['item_title'] . '".',
            'riwayat/' . $txId,
            'review-' . $txId . '-' . $ctx['userId']
        );

        return redirect()->to('/riwayat/' . $txId)
            ->with('success', 'Terima kasih! Ulasan dan rating Anda berhasil dikirim.');
    }
}