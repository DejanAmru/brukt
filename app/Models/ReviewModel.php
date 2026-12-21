<?php

namespace App\Models;

use CodeIgniter\Model;

class ReviewModel extends Model
{
    protected $table            = 'reviews';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'transaction_id',
        'item_id',
        'reviewer_id',
        'reviewee_id',
        'rating',
        'comment',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public const RATING_LABELS = [
        1 => 'Sangat Buruk',
        2 => 'Kurang Baik',
        3 => 'Cukup Baik',
        4 => 'Baik',
        5 => 'Sangat Baik',
    ];

    public function findByTransactionAndReviewer(int $transactionId, int $reviewerId): ?array
    {
        return $this->where('transaction_id', $transactionId)
            ->where('reviewer_id', $reviewerId)
            ->first();
    }

    /**
     * Ambil ulasan pada satu transaksi keyed by reviewer_id.
     *
     * @return array<int, array>
     */
    public function getPairForTransaction(int $transactionId): array
    {
        $rows = $this->select(
            'reviews.*, reviewer.name AS reviewer_name, reviewer.avatar AS reviewer_avatar'
        )
            ->join('users AS reviewer', 'reviewer.id = reviews.reviewer_id', 'left')
            ->where('reviews.transaction_id', $transactionId)
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['reviewer_id']] = $row;
        }

        return $map;
    }

    /**
     * Ringkasan rata-rata rating & distribusi bintang 1–5 milik seorang pengguna.
     */
    public function getUserRatingSummary(int $userId): array
    {
        $rows = $this->select('rating, COUNT(id) AS total')
            ->where('reviewee_id', $userId)
            ->groupBy('rating')
            ->findAll();

        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $count     = 0;
        $weighted  = 0;

        foreach ($rows as $row) {
            $star = (int) $row['rating'];
            $num  = (int) $row['total'];
            if ($star >= 1 && $star <= 5) {
                $breakdown[$star] = $num;
                $count           += $num;
                $weighted        += $star * $num;
            }
        }

        return [
            'average'   => $count > 0 ? round($weighted / $count, 1) : 0.0,
            'count'     => $count,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Daftar ulasan yang diterima oleh seorang pengguna.
     */
    public function getReceivedByUser(int $userId, int $limit = 0): array
    {
        $builder = $this->select(
            'reviews.*, '
            . 'reviewer.name AS reviewer_name, reviewer.avatar AS reviewer_avatar, '
            . 'items.title AS item_title'
        )
            ->join('users AS reviewer', 'reviewer.id = reviews.reviewer_id', 'left')
            ->join('items', 'items.id = reviews.item_id', 'left')
            ->where('reviews.reviewee_id', $userId)
            ->orderBy('reviews.created_at', 'DESC')
            ->orderBy('reviews.id', 'DESC');

        if ($limit > 0) {
            $builder->limit($limit);
        }

        return $builder->findAll();
    }

    /**
     * Daftar ulasan yang pernah ditulis oleh pengguna.
     */
    public function getGivenByUser(int $userId): array
    {
        return $this->select(
            'reviews.*, '
            . 'reviewee.name AS reviewee_name, reviewee.avatar AS reviewee_avatar, '
            . 'items.title AS item_title'
        )
            ->join('users AS reviewee', 'reviewee.id = reviews.reviewee_id', 'left')
            ->join('items', 'items.id = reviews.item_id', 'left')
            ->where('reviews.reviewer_id', $userId)
            ->orderBy('reviews.created_at', 'DESC')
            ->orderBy('reviews.id', 'DESC')
            ->findAll();
    }

    /**
     * Ambil daftar transaction_id yang sudah diulas oleh pengguna (untuk penanda di /riwayat).
     *
     * @param int[] $transactionIds
     * @return int[]
     */
    public function getReviewedTransactionIdsByUser(int $userId, array $transactionIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $transactionIds))));
        if (empty($ids)) {
            return [];
        }

        $rows = $this->select('transaction_id')
            ->where('reviewer_id', $userId)
            ->whereIn('transaction_id', $ids)
            ->findAll();

        return array_map(static fn ($r) => (int) $r['transaction_id'], $rows);
    }
}