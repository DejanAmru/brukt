<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run()
    {
        // Ambil 1 akun pengguna pertama dari tabel users agar relasi user_id valid
        $user = $this->db->table('users')
            ->select('id')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if (! $user) {
            echo "Belum ada data di tabel users. Silakan daftar minimal 1 akun terlebih dahulu.\n";
            return;
        }

        $userId = (int) $user['id'];
        $now    = time();

        $samples = [
            [
                'user_id'         => $userId,
                'title'           => 'Rak Buku Kayu 3 Susun Minimalis',
                'description'     => 'Rak buku bekas kamar kos, masih kokoh dan bersih. Cocok untuk buku kuliah atau pajangan. Diambil sendiri di area Tebet.',
                'category'        => 'Perabotan',
                'type'            => 'hibah',
                'condition_label' => 'Sangat Baik',
                'photo_path'      => '',
                'area_name'       => 'Tebet, Jakarta Selatan',
                'latitude'        => -6.22970000,
                'longitude'       => 106.85670000,
                'status'          => 'available',
                'created_at'      => date('Y-m-d H:i:s', $now - 1800),
                'updated_at'      => date('Y-m-d H:i:s', $now - 1800),
            ],
            [
                'user_id'         => $userId,
                'title'           => 'Keyboard Mekanikal TKL Switch Brown',
                'description'     => 'Semua tombol normal, kabel USB-C lengkap. Ingin ditukar dengan mouse wireless atau lampu meja belajar.',
                'category'        => 'Elektronik',
                'type'            => 'tukar',
                'condition_label' => 'Seperti Baru',
                'photo_path'      => '',
                'area_name'       => 'Kemang, Jakarta Selatan',
                'latitude'        => -6.26070000,
                'longitude'       => 106.81330000,
                'status'          => 'available',
                'created_at'      => date('Y-m-d H:i:s', $now - 7200),
                'updated_at'      => date('Y-m-d H:i:s', $now - 7200),
            ],
            [
                'user_id'         => $userId,
                'title'           => 'Paket 5 Novel Fiksi & Pengembangan Diri',
                'description'     => 'Koleksi buku bacaan pribadi dalam kondisi rapi tanpa coretan. Dihibahkan untuk yang hobi membaca.',
                'category'        => 'Buku & Hobi',
                'type'            => 'hibah',
                'condition_label' => 'Sangat Baik',
                'photo_path'      => '',
                'area_name'       => 'Menteng, Jakarta Pusat',
                'latitude'        => -6.19500000,
                'longitude'       => 106.83220000,
                'status'          => 'available',
                'created_at'      => date('Y-m-d H:i:s', $now - 18000),
                'updated_at'      => date('Y-m-d H:i:s', $now - 18000),
            ],
            [
                'user_id'         => $userId,
                'title'           => 'Set Panci & Wajan Anti Lengket 22cm',
                'description'     => 'Jarang dipakai karena sudah punya set baru. Masih sangat layak pakai untuk anak kos.',
                'category'        => 'Dapur',
                'type'            => 'hibah',
                'condition_label' => 'Layak Pakai',
                'photo_path'      => '',
                'area_name'       => 'Rawamangun, Jakarta Timur',
                'latitude'        => -6.19770000,
                'longitude'       => 106.88320000,
                'status'          => 'available',
                'created_at'      => date('Y-m-d H:i:s', $now - 43200),
                'updated_at'      => date('Y-m-d H:i:s', $now - 43200),
            ],
            [
                'user_id'         => $userId,
                'title'           => 'Raket Badminton Yonex + Tas Sarung',
                'description'     => 'Senar baru diganti bulan lalu, grip masih empuk. Mau tukar dengan matras yoga atau dumbbell 3–5 kg.',
                'category'        => 'Olahraga',
                'type'            => 'tukar',
                'condition_label' => 'Sangat Baik',
                'photo_path'      => '',
                'area_name'       => 'Bintaro, Tangerang Selatan',
                'latitude'        => -6.27150000,
                'longitude'       => 106.74290000,
                'status'          => 'available',
                'created_at'      => date('Y-m-d H:i:s', $now - 86400),
                'updated_at'      => date('Y-m-d H:i:s', $now - 86400),
            ],
            [
                'user_id'         => $userId,
                'title'           => 'Jaket Denim Ukuran L Warna Biru Muda',
                'description'     => 'Sudah kekecilan, tidak ada sobek dan kancing lengkap semua. Siap pakai.',
                'category'        => 'Pakaian',
                'type'            => 'hibah',
                'condition_label' => 'Layak Pakai',
                'photo_path'      => '',
                'area_name'       => 'Margonda, Depok',
                'latitude'        => -6.37260000,
                'longitude'       => 106.83260000,
                'status'          => 'available',
                'created_at'      => date('Y-m-d H:i:s', $now - 172800),
                'updated_at'      => date('Y-m-d H:i:s', $now - 172800),
            ],
        ];

        $this->db->table('items')->insertBatch($samples);
        echo "Berhasil menambahkan " . count($samples) . " data barang contoh.\n";
    }
}