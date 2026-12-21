<?php

namespace App\Models;

use CodeIgniter\Model;

class ReportModel extends Model
{
    protected $table            = 'reports';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'reporter_id',
        'item_id',
        'reported_user_id',
        'reason',
        'description',
        'status',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public const ITEM_REASONS = [
        'barang_terlarang'   => 'Barang terlarang atau berbahaya',
        'foto_tidak_sesuai'  => 'Foto atau deskripsi menyesatkan',
        'indikasi_jual_beli' => 'Mengandung jual beli / meminta uang',
        'spam_duplikat'      => 'Spam atau postingan duplikat',
        'lainnya'            => 'Alasan lainnya',
    ];

    public const USER_REASONS = [
        'tidak_hadir'       => 'Tidak hadir / ingkar janji temu',
        'indikasi_penipuan' => 'Indikasi penipuan atau meminta transfer',
        'komunikasi_kasar'  => 'Perilaku atau pesan tidak pantas',
        'akun_palsu'        => 'Akun mencurigakan / palsu',
        'lainnya'           => 'Alasan lainnya',
    ];

    public const STATUS_META = [
        'open'     => ['label' => 'Menunggu Tinjauan', 'class' => 'bg-warning-subtle text-dark'],
        'reviewed' => ['label' => 'Sedang Ditinjau',   'class' => 'bg-info-subtle text-info-emphasis'],
        'resolved' => ['label' => 'Selesai',           'class' => 'bg-success-subtle text-success'],
    ];

    public static function getReasonLabel(string $reason): string
    {
        return self::ITEM_REASONS[$reason]
            ?? self::USER_REASONS[$reason]
            ?? $reason;
    }

    public static function getStatusMeta(string $status): array
    {
        return self::STATUS_META[$status] ?? self::STATUS_META['open'];
    }

    public function findOpenItemReport(int $reporterId, int $itemId): ?array
    {
        return $this->where('reporter_id', $reporterId)
            ->where('item_id', $itemId)
            ->where('status', 'open')
            ->first();
    }

    public function findOpenUserReport(int $reporterId, int $reportedUserId): ?array
    {
        return $this->where('reporter_id', $reporterId)
            ->where('reported_user_id', $reportedUserId)
            ->where('item_id IS NULL', null, false)
            ->where('status', 'open')
            ->first();
    }

    /**
     * Daftar laporan milik pengguna beserta info barang/pengguna (LEFT JOIN agar tetap tampil meski target dihapus).
     */
    public function getByReporter(int $userId, string $status = ''): array
    {
        $builder = $this->select(
            'reports.*, '
            . 'items.title AS item_title, items.photo_path AS item_photo, items.status AS item_status, '
            . 'reported.name AS reported_user_name, reported.avatar AS reported_user_avatar'
        )
            ->join('items', 'items.id = reports.item_id', 'left')
            ->join('users AS reported', 'reported.id = reports.reported_user_id', 'left')
            ->where('reports.reporter_id', $userId);

        if (in_array($status, ['open', 'reviewed', 'resolved'], true)) {
            $builder->where('reports.status', $status);
        }

        return $builder->orderBy('reports.created_at', 'DESC')
            ->orderBy('reports.id', 'DESC')
            ->findAll();
    }
}   