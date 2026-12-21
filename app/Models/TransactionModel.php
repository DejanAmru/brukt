<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionModel extends Model
{
    protected $table            = 'transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'claim_id',
        'item_id',
        'donor_id',
        'receiver_id',
        'status',
        'donor_confirmed_at',
        'receiver_confirmed_at',
        'completed_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Cari data transaksi berdasarkan claim_id.
     */
    public function findByClaimId(int $claimId): ?array
    {
        return $this->where('claim_id', $claimId)
            ->orderBy('id', 'DESC')
            ->first();
    }

    /**
     * Ambil daftar riwayat transaksi milik pengguna (sebagai donor maupun penerima).
     */
    public function getHistoryForUser(int $userId, string $filter = ''): array
    {
        $builder = $this->select(
            'transactions.*, '
            . 'items.title AS item_title, items.photo_path AS item_photo, items.area_name AS item_area, items.type AS item_type, '
            . 'claims.claim_type, claims.barter_offer_title, claims.barter_offer_photo, '
            . 'donor.name AS donor_name, receiver.name AS receiver_name'
        )
            ->join('items', 'items.id = transactions.item_id', 'inner')
            ->join('claims', 'claims.id = transactions.claim_id', 'inner')
            ->join('users AS donor', 'donor.id = transactions.donor_id', 'left')
            ->join('users AS receiver', 'receiver.id = transactions.receiver_id', 'left')
            ->groupStart()
                ->where('transactions.donor_id', $userId)
                ->orWhere('transactions.receiver_id', $userId)
            ->groupEnd();

        if ($filter === 'completed') {
            $builder->where('transactions.status', 'completed')
                ->where('transactions.completed_at IS NOT NULL', null, false);
        } elseif ($filter === 'ongoing') {
            $builder->where('transactions.status !=', 'cancelled')
                ->where('transactions.completed_at IS NULL', null, false);
        } elseif ($filter === 'cancelled') {
            $builder->where('transactions.status', 'cancelled');
        }

        return $builder->orderBy('transactions.updated_at', 'DESC')
            ->orderBy('transactions.id', 'DESC')
            ->findAll();
    }

    /**
     * Ambil detail satu transaksi beserta barang, klaim, donor, dan penerima (hanya untuk pihak terkait).
     */
    public function getDetailForUser(int $transactionId, int $userId): ?array
    {
        return $this->select(
            'transactions.*, '
            . 'items.title AS item_title, items.photo_path AS item_photo, items.area_name AS item_area, '
            . 'items.category AS item_category, items.condition_label AS item_condition, items.status AS item_status, '
            . 'claims.claim_type, claims.barter_offer_title, claims.barter_offer_photo, claims.notes AS claim_notes, claims.created_at AS claim_created_at, '
            . 'donor.name AS donor_name, donor.phone AS donor_phone, donor.avatar AS donor_avatar, '
            . 'receiver.name AS receiver_name, receiver.phone AS receiver_phone, receiver.avatar AS receiver_avatar'
        )
            ->join('items', 'items.id = transactions.item_id', 'inner')
            ->join('claims', 'claims.id = transactions.claim_id', 'inner')
            ->join('users AS donor', 'donor.id = transactions.donor_id', 'left')
            ->join('users AS receiver', 'receiver.id = transactions.receiver_id', 'left')
            ->where('transactions.id', $transactionId)
            ->groupStart()
                ->where('transactions.donor_id', $userId)
                ->orWhere('transactions.receiver_id', $userId)
            ->groupEnd()
            ->first();
    }

    /**
     * Ringkasan statistik transaksi pengguna.
     */
    public function getUserStats(int $userId): array
    {
        $rows = $this->select('donor_id, receiver_id, status, completed_at')
            ->groupStart()
                ->where('donor_id', $userId)
                ->orWhere('receiver_id', $userId)
            ->groupEnd()
            ->findAll();

        $stats = [
            'given'     => 0,
            'received'  => 0,
            'ongoing'   => 0,
            'cancelled' => 0,
            'total'     => count($rows),
        ];

        foreach ($rows as $row) {
            if ($row['status'] === 'cancelled') {
                $stats['cancelled']++;
                continue;
            }

            if (empty($row['completed_at'])) {
                $stats['ongoing']++;
                continue;
            }

            if ((int) $row['donor_id'] === $userId) {
                $stats['given']++;
            } else {
                $stats['received']++;
            }
        }

        return $stats;
    }
}