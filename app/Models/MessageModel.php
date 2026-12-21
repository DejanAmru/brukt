<?php

namespace App\Models;

use CodeIgniter\Model;

class MessageModel extends Model
{
    protected $table            = 'messages';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'claim_id',
        'sender_id',
        'body',
        'is_read',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil pesan untuk satu klaim (opsional hanya yang id > $afterId untuk polling).
     */
    public function getMessagesForClaim(int $claimId, int $afterId = 0): array
    {
        $builder = $this->where('claim_id', $claimId);

        if ($afterId > 0) {
            $builder->where('id >', $afterId);
        }

        return $builder->orderBy('id', 'ASC')->findAll();
    }

    /**
     * Tandai pesan dari lawan bicara sebagai sudah dibaca.
     */
    public function markAsRead(int $claimId, int $currentUserId): void
    {
        $this->where('claim_id', $claimId)
            ->where('sender_id !=', $currentUserId)
            ->where('is_read', 0)
            ->set(['is_read' => 1])
            ->update();
    }

    /**
     * Peta jumlah pesan belum dibaca keyed by claim_id (untuk badge di /aktivitas).
     *
     * @param int[] $claimIds
     * @return array<int, int>
     */
    public function getUnreadMapByClaimIds(array $claimIds, int $currentUserId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $claimIds))));
        if (empty($ids)) {
            return [];
        }

        $rows = $this->select('claim_id, COUNT(id) AS unread_count')
            ->whereIn('claim_id', $ids)
            ->where('sender_id !=', $currentUserId)
            ->where('is_read', 0)
            ->groupBy('claim_id')
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['claim_id']] = (int) $row['unread_count'];
        }

        return $map;
    }

    /**
     * Total pesan belum dibaca milik user (sebagai pemilik barang maupun pemohon).
     */
    public function countUnreadForUser(int $userId): int
    {
        return (int) $this->join('claims', 'claims.id = messages.claim_id', 'inner')
            ->join('items', 'items.id = claims.item_id', 'inner')
            ->groupStart()
                ->where('claims.claimer_id', $userId)
                ->orWhere('items.user_id', $userId)
            ->groupEnd()
            ->where('messages.sender_id !=', $userId)
            ->where('messages.is_read', 0)
            ->countAllResults();
    }

    /**
     * Daftar percakapan milik user (aman terhadap ONLY_FULL_GROUP_BY MySQL 8).
     */
    public function getConversationsForUser(int $userId): array
    {
        $db = \Config\Database::connect();

        $claims = $db->table('claims')
            ->select(
                'claims.id, claims.item_id, claims.claimer_id, claims.status, claims.updated_at, claims.created_at, '
                . 'items.user_id AS owner_id, items.title AS item_title, items.photo_path AS item_photo, items.status AS item_status, '
                . 'owner.name AS owner_name, owner.avatar AS owner_avatar, '
                . 'claimer.name AS claimer_name, claimer.avatar AS claimer_avatar'
            )
            ->join('items', 'items.id = claims.item_id', 'inner')
            ->join('users AS owner', 'owner.id = items.user_id', 'left')
            ->join('users AS claimer', 'claimer.id = claims.claimer_id', 'left')
            ->groupStart()
                ->where('claims.claimer_id', $userId)
                ->orWhere('items.user_id', $userId)
            ->groupEnd()
            ->get()
            ->getResultArray();

        if (empty($claims)) {
            return [];
        }

        $claimIds = array_map(static fn ($c) => (int) $c['id'], $claims);

        // Ambil pesan terakhir tiap klaim tanpa bentrok ONLY_FULL_GROUP_BY
        $lastRows = $this->select('claim_id, MAX(id) AS last_id')
            ->whereIn('claim_id', $claimIds)
            ->groupBy('claim_id')
            ->findAll();

        $lastIds = array_map(static fn ($r) => (int) $r['last_id'], $lastRows);
        $lastMap = [];
        if (! empty($lastIds)) {
            foreach ($this->whereIn('id', $lastIds)->findAll() as $msg) {
                $lastMap[(int) $msg['claim_id']] = $msg;
            }
        }

        $unreadMap = $this->getUnreadMapByClaimIds($claimIds, $userId);

        $conversations = [];
        foreach ($claims as $claim) {
            $cid     = (int) $claim['id'];
            $lastMsg = $lastMap[$cid] ?? null;

            // Tampilkan klaim aktif (pending/accepted) atau klaim lama yang sudah punya riwayat chat
            if (! $lastMsg && ! in_array($claim['status'], ['pending', 'accepted'], true)) {
                continue;
            }

            $isOwner = (int) $claim['owner_id'] === $userId;

            $conversations[] = [
                'claim_id'            => $cid,
                'claim_status'        => $claim['status'],
                'item_id'             => (int) $claim['item_id'],
                'item_title'          => $claim['item_title'],
                'item_photo'          => $claim['item_photo'],
                'counterparty_name'   => $isOwner ? ($claim['claimer_name'] ?? 'Pengguna') : ($claim['owner_name'] ?? 'Pengguna'),
                'counterparty_avatar' => $isOwner ? ($claim['claimer_avatar'] ?? null) : ($claim['owner_avatar'] ?? null),
                'counterparty_role'   => $isOwner ? 'Pemohon' : 'Pemilik Barang',
                'last_message'        => $lastMsg,
                'unread_count'        => $unreadMap[$cid] ?? 0,
                'sort_time'           => $lastMsg['created_at'] ?? $claim['updated_at'] ?? $claim['created_at'] ?? '',
            ];
        }

        usort($conversations, static fn ($a, $b) => strcmp($b['sort_time'], $a['sort_time']));

        return $conversations;
    }
}