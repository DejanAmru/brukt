<?php

namespace App\Controllers;

use App\Models\UserModel;

class AuthController extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function login()
    {
        return view('auth/login', [
            'title' => 'Masuk — Brukt',
        ]);
    }

    public function attemptLogin()
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required',
        ];

        $messages = [
            'email' => [
                'required'    => 'Email wajib diisi.',
                'valid_email' => 'Format email tidak valid.',
            ],
            'password' => [
                'required' => 'Kata sandi wajib diisi.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $user = $this->userModel->where('email', $email)->first();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Email atau kata sandi tidak cocok.');
        }

        if (isset($user['is_active']) && (int) $user['is_active'] !== 1) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Akun Anda sedang dinonaktifkan oleh admin.');
        }

        $redirectUrl = session()->get('redirect_url');
        $target = ($redirectUrl && str_starts_with($redirectUrl, base_url()))
            ? $redirectUrl
            : base_url('beranda');

        $this->setUserSession($user);
        session()->remove('redirect_url');

        return redirect()->to($target)
            ->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
    }

    public function register()
    {
        return view('auth/register', [
            'title' => 'Daftar Akun — Brukt',
        ]);
    }

    public function attemptRegister()
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[100]',
            'email'            => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'            => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ];

        $messages = [
            'name' => [
                'required'   => 'Nama lengkap wajib diisi.',
                'min_length' => 'Nama minimal 3 karakter.',
                'max_length' => 'Nama maksimal 100 karakter.',
            ],
            'email' => [
                'required'    => 'Email wajib diisi.',
                'valid_email' => 'Format email tidak valid.',
                'is_unique'   => 'Email ini sudah terdaftar. Silakan masuk.',
            ],
            'phone' => [
                'regex_match' => 'Nomor HP/WhatsApp hanya boleh berisi angka, +, -, atau spasi (8–20 karakter).',
            ],
            'password' => [
                'required'   => 'Kata sandi wajib diisi.',
                'min_length' => 'Kata sandi minimal 8 karakter.',
            ],
            'password_confirm' => [
                'required' => 'Konfirmasi kata sandi wajib diisi.',
                'matches'  => 'Konfirmasi kata sandi tidak sama.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $phone = trim((string) $this->request->getPost('phone'));
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $name  = trim((string) $this->request->getPost('name'));

        $userId = $this->userModel->insert([
            'name'          => $name,
            'email'         => $email,
            'phone'         => $phone !== '' ? $phone : null,
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);

        if (! $userId) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Pendaftaran gagal disimpan. Silakan coba lagi.');
        }

        $this->setUserSession([
            'id'    => $userId,
            'name'  => $name,
            'email' => $email,
            'role'  => 'user',
        ]);

        return redirect()->to('/beranda')
            ->with('success', 'Akun berhasil dibuat. Selamat datang di Brukt!');
    }

    public function logout()
    {
        session()->remove(['user_id', 'user_name', 'user_email', 'user_role', 'isLoggedIn', 'redirect_url']);
        session()->regenerate(true);

        return redirect()->to('/masuk')
            ->with('success', 'Anda telah keluar dari akun.');
    }

    private function setUserSession(array $user): void
    {
        session()->regenerate(true);
        session()->set([
            'user_id'    => $user['id'],
            'user_name'  => $user['name'],
            'user_email' => $user['email'],
            'user_role'  => $user['role'] ?? 'user',
            'isLoggedIn' => true,
        ]);
    }
}