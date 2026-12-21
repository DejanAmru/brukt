<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\ItemModel;
use App\Models\ClaimModel;

class ProfileController extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $user = $this->getCurrentUser();
        if (! $user) {
            return redirect()->to('/masuk');
        }

        $itemModel  = new ItemModel();
        $claimModel = new ClaimModel();
        $userId = (int) session()->get('user_id');
        $db     = \Config\Database::connect();
        $row    = $db->table('users')->select('role')->where('id', $userId)->get()->getRowArray();
        $isAdmin = ($row['role'] ?? 'user') === 'admin';
        session()->set('user_role', $row['role'] ?? 'user');

        $openReportsCount = $isAdmin
            ? (int) $db->table('reports')->where('status', 'open')->countAllResults()
            : 0;

        return view('profile/index', [
            'title'           => 'Akun Saya — Brukt',
            'user'            => $user,
            'stats'           => $itemModel->getOwnerStats((int) $user['id']),
            'isAdmin'          => $isAdmin,
            'openReportsCount' => $openReportsCount,
            'ratingSummary' => (new \App\Models\ReviewModel())->getUserRatingSummary((int) session()->get('user_id')),
            'incomingPending' => $claimModel->countPendingIncoming((int) $user['id']),
        ]);
    }

    public function edit()
    {
        $user = $this->getCurrentUser();
        if (! $user) {
            return redirect()->to('/masuk');
        }

        return view('profile/edit', [
            'title' => 'Edit Profil — Brukt',
            'user'  => $user,
        ]);
    }

    public function update()
    {
        $user = $this->getCurrentUser();
        if (! $user) {
            return redirect()->to('/masuk');
        }

        $rules = [
            'name'    => 'required|min_length[3]|max_length[100]',
            'phone'   => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'address' => 'permit_empty|max_length[255]',
        ];

        $messages = [
            'name' => [
                'required'   => 'Nama lengkap wajib diisi.',
                'min_length' => 'Nama minimal 3 karakter.',
                'max_length' => 'Nama maksimal 100 karakter.',
            ],
            'phone' => [
                'regex_match' => 'Format nomor HP/WhatsApp tidak valid (8–20 karakter).',
            ],
            'address' => [
                'max_length' => 'Alamat/domisili maksimal 255 karakter.',
            ],
            'avatar' => [
                'uploaded' => 'File foto profil gagal diunggah.',
                'max_size' => 'Ukuran foto profil maksimal 2 MB.',
                'is_image' => 'File yang dipilih harus berupa gambar.',
                'mime_in'  => 'Format foto harus JPG, PNG, atau WEBP.',
            ],
        ];

        $avatarFile = $this->request->getFile('avatar');
        $hasNewAvatar = $avatarFile && $avatarFile->getError() !== UPLOAD_ERR_NO_FILE;

        if ($hasNewAvatar) {
            $rules['avatar'] = 'uploaded[avatar]|max_size[avatar,2048]|is_image[avatar]|mime_in[avatar,image/jpg,image/jpeg,image/png,image/webp]';
        }

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $name    = trim((string) $this->request->getPost('name'));
        $phone   = trim((string) $this->request->getPost('phone'));
        $address = trim((string) $this->request->getPost('address'));

        $updateData = [
            'name'    => $name,
            'phone'   => $phone !== '' ? $phone : null,
            'address' => $address !== '' ? $address : null,
        ];

        if ($hasNewAvatar && $avatarFile->isValid() && ! $avatarFile->hasMoved()) {
            $uploadDir = FCPATH . 'uploads/avatars';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $newFileName = $avatarFile->getRandomName();
            $avatarFile->move($uploadDir, $newFileName);

            // Hapus foto lama jika ada
            if (! empty($user['avatar']) && str_starts_with($user['avatar'], 'uploads/avatars/')) {
                $oldPath = FCPATH . $user['avatar'];
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            $updateData['avatar'] = 'uploads/avatars/' . $newFileName;
        }

        $this->userModel->update($user['id'], $updateData);
        session()->set('user_name', $name);

        return redirect()->to('/akun')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    public function password()
    {
        $user = $this->getCurrentUser();
        if (! $user) {
            return redirect()->to('/masuk');
        }

        return view('profile/password', [
            'title' => 'Ubah Kata Sandi — Brukt',
        ]);
    }

    public function updatePassword()
    {
        $user = $this->getCurrentUser();
        if (! $user) {
            return redirect()->to('/masuk');
        }

        $rules = [
            'current_password'     => 'required',
            'new_password'         => 'required|min_length[8]',
            'new_password_confirm' => 'required|matches[new_password]',
        ];

        $messages = [
            'current_password' => [
                'required' => 'Kata sandi saat ini wajib diisi.',
            ],
            'new_password' => [
                'required'   => 'Kata sandi baru wajib diisi.',
                'min_length' => 'Kata sandi baru minimal 8 karakter.',
            ],
            'new_password_confirm' => [
                'required' => 'Konfirmasi kata sandi baru wajib diisi.',
                'matches'  => 'Konfirmasi kata sandi baru tidak cocok.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()
                ->with('errors', $this->validator->getErrors());
        }

        $currentPassword = (string) $this->request->getPost('current_password');
        if (! password_verify($currentPassword, $user['password_hash'])) {
            return redirect()->back()
                ->with('error', 'Kata sandi saat ini tidak sesuai.');
        }

        $newPassword = (string) $this->request->getPost('new_password');
        $this->userModel->update($user['id'], [
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);

        session()->regenerate(true);

        return redirect()->to('/akun')
            ->with('success', 'Kata sandi berhasil diubah.');
    }

    private function getCurrentUser(): ?array
    {
        $userId = (int) session()->get('user_id');
        if ($userId <= 0) {
            return null;
        }

        return $this->userModel->find($userId);
    }
}