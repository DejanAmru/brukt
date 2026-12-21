<?php

namespace App\Models;

use CodeIgniter\Model;

class ClaimModel extends Model
{
    protected $table            = 'claims';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'item_id',
        'claimer_id',
        'claim_type',
        'barter_offer_title',
        'barter_offer_photo',
        'notes',
        'status',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Cek apakah pengguna sudah punya klaim aktif (pending/accepted) pada barang tertentu.
     */
    public function findActiveByUser(int $itemId, int $userId): ?array
    {
        return $this->where('item_id', $itemId)
            ->where('claimer_id', $userId)
            ->whereIn('status', ['pending', 'accepted'])
            ->orderBy('id', 'DESC')
            ->first();
    }

    /**
     * Ambil daftar klaim masuk untuk semua barang milik pengguna (sebagai pemilik/donor).
     */    
    public function getIncomingForOwner(int $ownerId, string $status = ''): array
    {
        $builder = $this->select(
            'claims.*, items.title AS item_title, items.photo_path AS item_photo, items.area_name AS item_area, '
            . 'items.status AS item_status, items.type AS item_type, '
            . 'users.name AS claimer_name, users.avatar AS claimer_avatar, users.phone AS claimer_phone, '
            . 'transactions.id AS tx_id, transactions.status AS tx_status, '
            . 'transactions.donor_confirmed_at, transactions.receiver_confirmed_at, transactions.completed_at'
        )
            ->join('items', 'items.id = claims.item_id', 'inner')
            ->join('users', 'users.id = claims.claimer_id', 'left')
            ->join('transactions', 'transactions.claim_id = claims.id', 'left')
            ->where('items.user_id', $ownerId);

        if (in_array($status, ['pending', 'accepted', 'rejected', 'cancelled'], true)) {
            $builder->where('claims.status', $status);
        }

        return $builder->orderBy('claims.created_at', 'DESC')
            ->orderBy('claims.id', 'DESC')
            ->findAll();
    }

    /**
     * Ambil daftar pengajuan klaim keluar yang dibuat oleh pengguna (sebagai pemohon).
     */
    public function getOutgoingForClaimer(int $claimerId, string $status = ''): array
    {
        $builder = $this->select(
            'claims.*, items.title AS item_title, items.photo_path AS item_photo, items.area_name AS item_area, '
            . 'items.status AS item_status, items.type AS item_type, items.user_id AS owner_id, '
            . 'users.name AS owner_name, users.avatar AS owner_avatar, users.phone AS owner_phone, '
            . 'transactions.id AS tx_id, transactions.status AS tx_status, '
            . 'transactions.donor_confirmed_at, transactions.receiver_confirmed_at, transactions.completed_at'
        )
            ->join('items', 'items.id = claims.item_id', 'inner')
            ->join('users', 'users.id = items.user_id', 'left')
            ->join('transactions', 'transactions.claim_id = claims.id', 'left')
            ->where('claims.claimer_id', $claimerId);

        if (in_array($status, ['pending', 'accepted', 'rejected', 'cancelled'], true)) {
            $builder->where('claims.status', $status);
        }

        return $builder->orderBy('claims.created_at', 'DESC')
            ->orderBy('claims.id', 'DESC')
            ->findAll();
    }
    /**
     * Hitung jumlah klaim masuk berstatus pending untuk pemilik.
     */
    public function countPendingIncoming(int $ownerId): int
    {
        return (int) $this->join('items', 'items.id = claims.item_id', 'inner')
            ->where('items.user_id', $ownerId)
            ->where('claims.status', 'pending')
            ->countAllResults();
    }

    /**
     * Hitung jumlah klaim pending untuk satu barang tertentu.
     */
    public function countPendingByItem(int $itemId): int
    {
        return (int) $this->where('item_id', $itemId)
            ->where('status', 'pending')
            ->countAllResults();
    }

    /**
     * Ambil detail satu klaim lengkap dengan data barangnya.
     */
    public function getWithItem(int $claimId): ?array
    {
        return $this->select('claims.*, items.user_id AS owner_id, items.title AS item_title, items.status AS item_status')
            ->join('items', 'items.id = claims.item_id', 'inner')
            ->where('claims.id', $claimId)
            ->first();
    }
}