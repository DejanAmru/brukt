<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('isLoggedIn')) {
            return redirect()->to('/masuk')
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses panel admin.');
        }

        $userId = (int) session()->get('user_id');
        $db     = \Config\Database::connect();
        $user   = $db->table('users')
            ->select('id, role, is_active')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        if (! $user || (int) ($user['is_active'] ?? 1) !== 1) {
            session()->destroy();
            return redirect()->to('/masuk')
                ->with('error', 'Akun Anda sedang dinonaktifkan atau tidak ditemukan.');
        }

        // Sinkronkan session agar tampilan tab Admin selalu sesuai kondisi DB
        session()->set('user_role', $user['role'] ?? 'user');

        if (($user['role'] ?? 'user') !== 'admin') {
            return redirect()->to('/beranda')
                ->with('error', 'Halaman ini hanya dapat diakses oleh admin.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada aksi tambahan
    }
}