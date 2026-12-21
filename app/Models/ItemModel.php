<?php

namespace App\Models;

use CodeIgniter\Model;

class ItemModel extends Model
{
    protected $table            = 'items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'title',
        'description',
        'category',
        'type',
        'condition_label',
        'photo_path',
        'area_name',
        'latitude',
        'longitude',
        'status',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Daftar kategori & kondisi terpusat agar konsisten di Beranda & Form Posting
    public const CATEGORIES = [
        'Elektronik',
        'Perabotan',
        'Pakaian',
        'Buku & Hobi',
        'Dapur',
        'Perlengkapan Bayi',
        'Olahraga',
        'Lainnya',
    ];

    public const CONDITIONS = [
        'Seperti Baru',
        'Sangat Baik',
        'Layak Pakai',
        'Perlu Sedikit Perbaikan',
    ];

    /**
     * Ambil daftar barang aktif untuk katalog beranda dengan filter & paginasi.
     */
    public function getCatalog(array $filters = [], int $perPage = 10): array
    {
        $builder = $this->select('items.*, users.name AS owner_name, users.avatar AS owner_avatar')
            ->join('users', 'users.id = items.user_id', 'left')
            ->where('items.status', 'available');

        $keyword = trim((string) ($filters['q'] ?? ''));
        if ($keyword !== '') {
            $builder->groupStart()
                ->like('items.title', $keyword)
                ->orLike('items.description', $keyword)
                ->orLike('items.area_name', $keyword)
                ->groupEnd();
        }

        $type = (string) ($filters['type'] ?? '');
        if (in_array($type, ['hibah', 'tukar'], true)) {
            $builder->where('items.type', $type);
        }

        $category = (string) ($filters['category'] ?? '');
        if ($category !== '' && in_array($category, self::CATEGORIES, true)) {
            $builder->where('items.category', $category);
        }

        $sort = (string) ($filters['sort'] ?? 'terbaru');
        if ($sort === 'terlama') {
            $builder->orderBy('items.created_at', 'ASC');
        } else {
            $builder->orderBy('items.created_at', 'DESC');
        }

        return $builder->paginate($perPage, 'catalog');
    }

    /**
     * Ambil detail satu barang lengkap dengan data pemiliknya.
     */
    public function getDetailById(int $id): ?array
    {
        return $this->select('items.*, users.name AS owner_name, users.avatar AS owner_avatar, users.phone AS owner_phone, users.created_at AS owner_joined_at')
            ->join('users', 'users.id = items.user_id', 'left')
            ->where('items.id', $id)
            ->first();
    }

    /**
     * Ambil daftar barang milik pengguna tertentu (selain yang sudah dihapus).
     */
    public function getByOwner(int $userId, string $status = ''): array
    {
        $builder = $this->where('user_id', $userId)
            ->where('status !=', 'removed');

        if (in_array($status, ['available', 'reserved', 'completed'], true)) {
            $builder->where('status', $status);
        }

        return $builder->orderBy('updated_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /**
     * Hitung ringkasan jumlah barang milik pengguna berdasarkan status.
     */
    public function getOwnerStats(int $userId): array
    {
        $rows = $this->select('status, COUNT(*) AS total')
            ->where('user_id', $userId)
            ->where('status !=', 'removed')
            ->groupBy('status')
            ->findAll();

        $stats = [
            'available' => 0,
            'reserved'  => 0,
            'completed' => 0,
            'total'     => 0,
        ];

        foreach ($rows as $row) {
            $st = (string) $row['status'];
            if (array_key_exists($st, $stats)) {
                $stats[$st] = (int) $row['total'];
                $stats['total'] += (int) $row['total'];
            }
        }

        return $stats;
    }

    /**
     * Ambil daftar barang aktif untuk halaman Peta & Jelajah beserta jarak (jika koordinat user tersedia).
     */
    public function getExploreItems(
        array $filters = [],
        ?float $userLat = null,
        ?float $userLng = null,
        int $radiusKm = 0
    ): array {
        $builder = $this->select('items.*, users.name AS owner_name, users.avatar AS owner_avatar')
            ->join('users', 'users.id = items.user_id', 'left')
            ->where('items.status', 'available');

        $keyword = trim((string) ($filters['q'] ?? ''));
        if ($keyword !== '') {
            $builder->groupStart()
                ->like('items.title', $keyword)
                ->orLike('items.description', $keyword)
                ->orLike('items.area_name', $keyword)
                ->groupEnd();
        }

        $type = (string) ($filters['type'] ?? '');
        if (in_array($type, ['hibah', 'tukar'], true)) {
            $builder->where('items.type', $type);
        }

        $category = (string) ($filters['category'] ?? '');
        if ($category !== '' && in_array($category, self::CATEGORIES, true)) {
            $builder->where('items.category', $category);
        }

        $rows = $builder->orderBy('items.created_at', 'DESC')->findAll();

        $hasUserLocation = $userLat !== null && $userLng !== null;
        if (! $hasUserLocation) {
            foreach ($rows as &$row) {
                $row['distance_km'] = null;
            }
            unset($row);

            return $rows;
        }

        $result = [];
        foreach ($rows as $row) {
            $distance = $this->calculateDistanceKm(
                $userLat,
                $userLng,
                (float) $row['latitude'],
                (float) $row['longitude']
            );

            if ($radiusKm > 0 && $distance > $radiusKm) {
                continue;
            }

            $row['distance_km'] = $distance;
            $result[]           = $row;
        }

        usort($result, static function (array $a, array $b): int {
            $cmp = ($a['distance_km'] ?? 0) <=> ($b['distance_km'] ?? 0);
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
        });

        return $result;
    }

    /**
     * Hitung jarak garis lurus antar dua titik koordinat (km) menggunakan rumus Haversine.
     */
    private function calculateDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));

        return $earthRadius * $c;
    }
}