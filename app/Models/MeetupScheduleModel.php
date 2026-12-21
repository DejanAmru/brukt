<?php

namespace App\Models;

use CodeIgniter\Model;

class MeetupScheduleModel extends Model
{
    protected $table            = 'meetup_schedules';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'claim_id',
        'meeting_point_name',
        'meeting_point_address',
        'latitude',
        'longitude',
        'scheduled_at',
        'status',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function findByClaimId(int $claimId): ?array
    {
        return $this->where('claim_id', $claimId)
            ->orderBy('id', 'DESC')
            ->first();
    }

    /**
     * Ambil map jadwal temu keyed by claim_id agar tidak mengganggu query ClaimModel.
     *
     * @param int[] $claimIds
     * @return array<int, array>
     */
    public function getMapByClaimIds(array $claimIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $claimIds))));
        if (empty($ids)) {
            return [];
        }

        $rows = $this->whereIn('claim_id', $ids)
            ->orderBy('id', 'ASC')
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['claim_id']] = $row;
        }

        return $map;
    }
}