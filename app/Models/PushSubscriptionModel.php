<?php

namespace App\Models;

use CodeIgniter\Model;

class PushSubscriptionModel extends Model
{
    protected $table            = 'push_subscriptions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'endpoint',
        'p256dh',
        'auth',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Simpan atau perbarui subscription berdasarkan endpoint.
     * Jika browser yang sama ganti akun login, user_id otomatis berpindah ke akun aktif.
     */
    public function upsertSubscription(int $userId, string $endpoint, string $p256dh, string $auth): bool
    {
        $existing = $this->where('endpoint', $endpoint)->first();

        if ($existing) {
            return (bool) $this->update((int) $existing['id'], [
                'user_id' => $userId,
                'p256dh'  => $p256dh,
                'auth'    => $auth,
            ]);
        }

        return (bool) $this->insert([
            'user_id'  => $userId,
            'endpoint' => $endpoint,
            'p256dh'   => $p256dh,
            'auth'     => $auth,
        ]);
    }

    public function getByUserId(int $userId): array
    {
        return $this->where('user_id', $userId)->findAll();
    }

    public function countByUserId(int $userId): int
    {
        return (int) $this->where('user_id', $userId)->countAllResults();
    }

    public function deleteByEndpoint(string $endpoint, ?int $userId = null): bool
    {
        $builder = $this->where('endpoint', $endpoint);
        if ($userId !== null) {
            $builder->where('user_id', $userId);
        }

        return (bool) $builder->delete();
    }
}