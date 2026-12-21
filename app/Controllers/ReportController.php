<?php

namespace App\Controllers;

use App\Models\ItemModel;
use App\Models\ReportModel;
use App\Models\UserModel;

class ReportController extends BaseController
{
    protected ReportModel $reportModel;
    protected ItemModel $itemModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->reportModel = new ReportModel();
        $this->itemModel   = new ItemModel();
        $this->userModel   = new UserModel();
    }

    /**
     * Halaman Riwayat Laporan Saya (/laporan).
     */
    public function index()
    {
        $userId = (int) session()->get('user_id');
        $status = (string) $this->request->getGet('status');

        if (! in_array($status, ['open', 'reviewed', 'resolved'], true)) {
            $status = '';
        }

        return view('reports/index', [
            'title'        => 'Laporan Saya — Brukt',
            'reports'      => $this->reportModel->getByReporter($userId, $status),
            'activeStatus' => $status,
        ]);
    }

    /**
     * Form laporkan barang (/laporan/barang/{itemId}).
     */
    public function createItem(int $itemId)
    {
        $userId = (int) session()->get('user_id');
        $item   = $this->itemModel->find($itemId);

        if (! $item || $item['status'] === 'removed') {
            return redirect()->to('/beranda')
                ->with('error', 'Barang tidak ditemukan.');
        }

        if ((int) $item['user_id'] === $userId) {
            return redirect()->to('/barang/' . $itemId)
                ->with('error', 'Anda tidak dapat melaporkan barang milik sendiri.');
        }

        if ($this->reportModel->findOpenItemReport($userId, $itemId)) {
            return redirect()->to('/laporan')
                ->with('error', 'Anda sudah memiliki laporan aktif yang sedang menunggu tinjauan untuk barang ini.');
        }

        return view('reports/create', [
            'title'      => 'Laporkan Barang — Brukt',
            'targetType' => 'item',
            'item'       => $item,
            'targetUser' => null,
            'reasons'    => ReportModel::ITEM_REASONS,
            'formAction' => base_url('laporan/barang/' . $itemId),
            'backUrl'    => base_url('barang/' . $itemId),
        ]);
    }

    /**
     * Simpan laporan barang.
     */
    public function storeItem(int $itemId)
    {
        $userId = (int) session()->get('user_id');
        $item   = $this->itemModel->find($itemId);

        if (! $item || $item['status'] === 'removed') {
            return redirect()->to('/beranda')
                ->with('error', 'Barang tidak ditemukan.');
        }

        if ((int) $item['user_id'] === $userId) {
            return redirect()->to('/barang/' . $itemId)
                ->with('error', 'Anda tidak dapat melaporkan barang milik sendiri.');
        }

        if ($this->reportModel->findOpenItemReport($userId, $itemId)) {
            return redirect()->to('/laporan')
                ->with('error', 'Anda sudah memiliki laporan aktif untuk barang ini.');
        }

        if (! $this->validateReportInput(ReportModel::ITEM_REASONS)) {
            return redirect()->to('/laporan/barang/' . $itemId)
                ->withInput()
                ->with('report_errors', $this->validator->getErrors());
        }

        $description = trim((string) $this->request->getPost('description'));

        $inserted = $this->reportModel->insert([
            'reporter_id'      => $userId,
            'item_id'          => $itemId,
            'reported_user_id' => (int) $item['user_id'],
            'reason'           => (string) $this->request->getPost('reason'),
            'description'      => $description !== '' ? $description : null,
            'status'           => 'open',
        ]);

        if (! $inserted) {
            return redirect()->to('/laporan/barang/' . $itemId)
                ->withInput()
                ->with('error', 'Gagal mengirim laporan. Silakan coba lagi.');
        }

        return redirect()->to('/laporan')
            ->with('success', 'Laporan barang berhasil dikirim dan menunggu peninjauan.');
    }

    /**
     * Form laporkan pengguna (/laporan/pengguna/{reportedUserId}).
     */
    public function createUser(int $reportedUserId)
    {
        $userId = (int) session()->get('user_id');

        if ($reportedUserId === $userId) {
            return redirect()->to('/akun')
                ->with('error', 'Anda tidak dapat melaporkan akun sendiri.');
        }

        $targetUser = $this->userModel->find($reportedUserId);
        if (! $targetUser) {
            return redirect()->to('/beranda')
                ->with('error', 'Pengguna tidak ditemukan.');
        }

        if ($this->reportModel->findOpenUserReport($userId, $reportedUserId)) {
            return redirect()->to('/laporan')
                ->with('error', 'Anda sudah memiliki laporan aktif yang sedang menunggu tinjauan untuk pengguna ini.');
        }

        return view('reports/create', [
            'title'      => 'Laporkan Pengguna — Brukt',
            'targetType' => 'user',
            'item'       => null,
            'targetUser' => $targetUser,
            'reasons'    => ReportModel::USER_REASONS,
            'formAction' => base_url('laporan/pengguna/' . $reportedUserId),
            'backUrl'    => base_url('riwayat'),
        ]);
    }

    /**
     * Simpan laporan pengguna.
     */
    public function storeUser(int $reportedUserId)
    {
        $userId = (int) session()->get('user_id');

        if ($reportedUserId === $userId) {
            return redirect()->to('/akun')
                ->with('error', 'Anda tidak dapat melaporkan akun sendiri.');
        }

        $targetUser = $this->userModel->find($reportedUserId);
        if (! $targetUser) {
            return redirect()->to('/beranda')
                ->with('error', 'Pengguna tidak ditemukan.');
        }

        if ($this->reportModel->findOpenUserReport($userId, $reportedUserId)) {
            return redirect()->to('/laporan')
                ->with('error', 'Anda sudah memiliki laporan aktif untuk pengguna ini.');
        }

        if (! $this->validateReportInput(ReportModel::USER_REASONS)) {
            return redirect()->to('/laporan/pengguna/' . $reportedUserId)
                ->withInput()
                ->with('report_errors', $this->validator->getErrors());
        }

        $description = trim((string) $this->request->getPost('description'));

        $inserted = $this->reportModel->insert([
            'reporter_id'      => $userId,
            'item_id'          => null,
            'reported_user_id' => $reportedUserId,
            'reason'           => (string) $this->request->getPost('reason'),
            'description'      => $description !== '' ? $description : null,
            'status'           => 'open',
        ]);

        if (! $inserted) {
            return redirect()->to('/laporan/pengguna/' . $reportedUserId)
                ->withInput()
                ->with('error', 'Gagal mengirim laporan. Silakan coba lagi.');
        }

        return redirect()->to('/laporan')
            ->with('success', 'Laporan pengguna berhasil dikirim dan menunggu peninjauan.');
    }

    /**
     * Batalkan / tarik kembali laporan milik sendiri selama masih berstatus open.
     */
    public function delete(int $reportId)
    {
        $userId = (int) session()->get('user_id');
        $report = $this->reportModel->find($reportId);

        if (! $report || (int) $report['reporter_id'] !== $userId) {
            return redirect()->to('/laporan')
                ->with('error', 'Laporan tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($report['status'] !== 'open') {
            return redirect()->to('/laporan')
                ->with('error', 'Laporan yang sudah ditinjau atau selesai tidak dapat dibatalkan.');
        }

        $this->reportModel->delete($reportId);

        return redirect()->to('/laporan')
            ->with('success', 'Laporan berhasil dibatalkan.');
    }

    private function validateReportInput(array $allowedReasons): bool
    {
        $reasonList = implode(',', array_keys($allowedReasons));
        $isOther    = (string) $this->request->getPost('reason') === 'lainnya';

        $rules = [
            'reason'      => 'required|in_list[' . $reasonList . ']',
            'description' => $isOther
                ? 'required|min_length[10]|max_length[1000]'
                : 'permit_empty|max_length[1000]',
        ];

        $messages = [
            'reason' => [
                'required' => 'Pilih salah satu alasan laporan.',
                'in_list'  => 'Alasan laporan tidak valid.',
            ],
            'description' => [
                'required'   => 'Tuliskan penjelasan singkat karena Anda memilih "Alasan lainnya".',
                'min_length' => 'Penjelasan minimal 10 karakter.',
                'max_length' => 'Penjelasan maksimal 1000 karakter.',
            ],
        ];

        return $this->validate($rules, $messages);
    }
}