<?php

namespace App\Controllers;

use App\Libraries\PushNotificationService;
use App\Models\MeetupScheduleModel;
use App\Models\ReportModel;
use CodeIgniter\Database\BaseConnection;

class AdminController extends BaseController
{
    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function baseViewData(string $tab, string $title): array
    {
        $openReportsCount = (int) $this->db->table('reports')
            ->where('status', 'open')
            ->countAllResults();

        return [
            'title'            => $title . ' — Admin Brukt',
            'activeAdminTab'   => $tab,
            'openReportsCount' => $openReportsCount,
        ];
    }

    /**
     * Ringkasan statistik aplikasi (/admin).
     */
    public function dashboard()
    {
        $stats = [
            'users_total'     => (int) $this->db->table('users')->countAllResults(),
            'users_active'    => (int) $this->db->table('users')->where('is_active', 1)->countAllResults(),
            'items_total'     => (int) $this->db->table('items')->countAllResults(),
            'items_available' => (int) $this->db->table('items')->where('status', 'available')->countAllResults(),
            'items_removed'   => (int) $this->db->table('items')->where('status', 'removed')->countAllResults(),
            'claims_pending'  => (int) $this->db->table('claims')->where('status', 'pending')->countAllResults(),
            'tx_total'        => (int) $this->db->table('transactions')->countAllResults(),
            'tx_completed'    => (int) $this->db->table('transactions')
                ->where('status !=', 'cancelled')
                ->where('completed_at IS NOT NULL', null, false)
                ->countAllResults(),
            'tx_ongoing'      => (int) $this->db->table('transactions')
                ->where('status !=', 'cancelled')
                ->where('completed_at IS NULL', null, false)
                ->countAllResults(),
            'reports_open'    => (int) $this->db->table('reports')->where('status', 'open')->countAllResults(),
            'reports_review'  => (int) $this->db->table('reports')->where('status', 'reviewed')->countAllResults(),
            'reports_done'    => (int) $this->db->table('reports')->where('status', 'resolved')->countAllResults(),
            'reviews_total'   => (int) $this->db->table('reviews')->countAllResults(),
        ];

        $avgRow = $this->db->table('reviews')->selectAvg('rating', 'avg_rating')->get()->getRowArray();
        $stats['rating_avg'] = ! empty($avgRow['avg_rating']) ? round((float) $avgRow['avg_rating'], 1) : 0.0;

        $recentReports = $this->db->table('reports')
            ->select(
                'reports.*, '
                . 'reporter.name AS reporter_name, '
                . 'reported.name AS reported_name, '
                . 'items.title AS item_title'
            )
            ->join('users AS reporter', 'reporter.id = reports.reporter_id', 'left')
            ->join('users AS reported', 'reported.id = reports.reported_user_id', 'left')
            ->join('items', 'items.id = reports.item_id', 'left')
            ->where('reports.status', 'open')
            ->orderBy('reports.created_at', 'DESC')
            ->orderBy('reports.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $recentItems = $this->db->table('items')
            ->select('items.id, items.title, items.type, items.status, items.area_name, items.created_at, users.name AS owner_name')
            ->join('users', 'users.id = items.user_id', 'left')
            ->orderBy('items.created_at', 'DESC')
            ->orderBy('items.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('admin/dashboard', array_merge(
            $this->baseViewData('dashboard', 'Ringkasan'),
            [
                'stats'         => $stats,
                'recentReports' => $recentReports,
                'recentItems'   => $recentItems,
            ]
        ));
    }

    /**
     * Moderasi laporan barang & pengguna (/admin/laporan).
     */
    public function reports()
    {
        $status = (string) $this->request->getGet('status');
        $type   = (string) $this->request->getGet('type');

        if (! in_array($status, ['open', 'reviewed', 'resolved'], true)) {
            $status = '';
        }
        if (! in_array($type, ['item', 'user'], true)) {
            $type = '';
        }

        $builder = $this->db->table('reports')
            ->select(
                'reports.*, '
                . 'reporter.name AS reporter_name, reporter.email AS reporter_email, '
                . 'reported.name AS reported_name, reported.is_active AS reported_is_active, '
                . 'items.title AS item_title, items.status AS item_status, items.photo_path AS item_photo'
            )
            ->join('users AS reporter', 'reporter.id = reports.reporter_id', 'left')
            ->join('users AS reported', 'reported.id = reports.reported_user_id', 'left')
            ->join('items', 'items.id = reports.item_id', 'left');

        if ($status !== '') {
            $builder->where('reports.status', $status);
        }
        if ($type === 'item') {
            $builder->where('reports.item_id IS NOT NULL', null, false);
        } elseif ($type === 'user') {
            $builder->where('reports.item_id IS NULL', null, false);
        }

        $reports = $builder
            ->orderBy("FIELD(reports.status, 'open', 'reviewed', 'resolved')", '', false)
            ->orderBy('reports.created_at', 'DESC')
            ->orderBy('reports.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/reports', array_merge(
            $this->baseViewData('reports', 'Laporan'),
            [
                'reports'      => $reports,
                'activeStatus' => $status,
                'activeType'   => $type,
            ]
        ));
    }

    /**
     * Perbarui status laporan (opsional sekaligus menyembunyikan barang yang dilaporkan).
     */
    public function updateReportStatus(int $reportId)
    {
        $newStatus = (string) $this->request->getPost('status');
        $hideItem  = (string) $this->request->getPost('hide_item') === '1';

        if (! in_array($newStatus, ['open', 'reviewed', 'resolved'], true)) {
            return redirect()->back()->with('error', 'Status laporan tidak valid.');
        }

        $report = $this->db->table('reports')->where('id', $reportId)->get()->getRowArray();
        if (! $report) {
            return redirect()->back()->with('error', 'Data laporan tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('reports')
            ->where('id', $reportId)
            ->update([
                'status'     => $newStatus,
                'updated_at' => $now,
            ]);

        $extraMessage = '';
        if ($hideItem && ! empty($report['item_id'])) {
            $item = $this->db->table('items')->where('id', (int) $report['item_id'])->get()->getRowArray();
            if ($item && $item['status'] !== 'completed' && $item['status'] !== 'removed') {
                $this->db->table('items')
                    ->where('id', (int) $item['id'])
                    ->update([
                        'status'     => 'removed',
                        'updated_at' => $now,
                    ]);
                $extraMessage = ' Barang terkait turut disembunyikan dari katalog.';
            }
        }

        // Beri tahu pelapor jika status bergerak ke ditinjau / selesai
        if ($report['status'] !== $newStatus && in_array($newStatus, ['reviewed', 'resolved'], true)) {
            $statusLabel = ReportModel::getStatusMeta($newStatus)['label'];
            (new PushNotificationService())->sendToUser(
                (int) $report['reporter_id'],
                'Pembaruan Laporan #' . $reportId,
                'Status laporan Anda kini: ' . $statusLabel . '.',
                'laporan',
                'report-' . $reportId
            );
        }

        return redirect()->back()
            ->with('success', 'Status laporan #' . $reportId . ' diperbarui.' . $extraMessage);
    }

    /**
     * Kelola katalog barang (/admin/barang).
     */
    public function items()
    {
        $q      = trim((string) $this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');
        $type   = (string) $this->request->getGet('type');

        if (! in_array($status, ['available', 'completed', 'removed'], true)) {
            $status = '';
        }
        if (! in_array($type, ['hibah', 'tukar'], true)) {
            $type = '';
        }

        $builder = $this->db->table('items')
            ->select('items.*, users.name AS owner_name, users.email AS owner_email')
            ->join('users', 'users.id = items.user_id', 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('items.title', $q)
                ->orLike('items.area_name', $q)
                ->orLike('users.name', $q)
                ->groupEnd();
        }
        if ($status !== '') {
            $builder->where('items.status', $status);
        }
        if ($type !== '') {
            $builder->where('items.type', $type);
        }

        $items = $builder
            ->orderBy('items.created_at', 'DESC')
            ->orderBy('items.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        $reportCounts = [];
        $itemIds      = array_map(static fn ($i) => (int) $i['id'], $items);
        if (! empty($itemIds)) {
            $rows = $this->db->table('reports')
                ->select('item_id, COUNT(id) AS total')
                ->whereIn('item_id', $itemIds)
                ->where('status', 'open')
                ->groupBy('item_id')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $reportCounts[(int) $row['item_id']] = (int) $row['total'];
            }
        }

        return view('admin/items', array_merge(
            $this->baseViewData('items', 'Barang'),
            [
                'items'        => $items,
                'reportCounts' => $reportCounts,
                'query'        => $q,
                'activeStatus' => $status,
                'activeType'   => $type,
            ]
        ));
    }

    /**
     * Sembunyikan atau pulihkan barang di katalog publik.
     */
    public function updateItemStatus(int $itemId)
    {
        $newStatus = (string) $this->request->getPost('status');
        if (! in_array($newStatus, ['available', 'removed'], true)) {
            return redirect()->back()->with('error', 'Status barang tidak valid.');
        }

        $item = $this->db->table('items')->where('id', $itemId)->get()->getRowArray();
        if (! $item) {
            return redirect()->back()->with('error', 'Barang tidak ditemukan.');
        }

        if ($item['status'] === 'completed') {
            return redirect()->back()
                ->with('error', 'Barang yang sudah selesai diserahterimakan tidak dapat diubah statusnya.');
        }

        $this->db->table('items')
            ->where('id', $itemId)
            ->update([
                'status'     => $newStatus,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->back()->with(
            'success',
            $newStatus === 'removed'
                ? 'Barang "' . $item['title'] . '" disembunyikan dari katalog publik.'
                : 'Barang "' . $item['title'] . '" dipulihkan kembali ke katalog.'
        );
    }

    /**
     * Kelola akun pengguna (/admin/pengguna).
     */
    public function users()
    {
        $q      = trim((string) $this->request->getGet('q'));
        $role   = (string) $this->request->getGet('role');
        $active = (string) $this->request->getGet('status');

        if (! in_array($role, ['user', 'admin'], true)) {
            $role = '';
        }
        if (! in_array($active, ['active', 'inactive'], true)) {
            $active = '';
        }

        $builder = $this->db->table('users')
            ->select('id, name, email, role, is_active, avatar, created_at');

        if ($q !== '') {
            $builder->groupStart()
                ->like('name', $q)
                ->orLike('email', $q)
                ->groupEnd();
        }
        if ($role !== '') {
            $builder->where('role', $role);
        }
        if ($active === 'active') {
            $builder->where('is_active', 1);
        } elseif ($active === 'inactive') {
            $builder->where('is_active', 0);
        }

        $users = $builder
            ->orderBy('role', 'DESC')
            ->orderBy('created_at', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        $itemCounts   = [];
        $reportCounts = [];
        $userIds      = array_map(static fn ($u) => (int) $u['id'], $users);

        if (! empty($userIds)) {
            $itemRows = $this->db->table('items')
                ->select('user_id, COUNT(id) AS total')
                ->whereIn('user_id', $userIds)
                ->groupBy('user_id')
                ->get()
                ->getResultArray();
            foreach ($itemRows as $r) {
                $itemCounts[(int) $r['user_id']] = (int) $r['total'];
            }

            $repRows = $this->db->table('reports')
                ->select('reported_user_id, COUNT(id) AS total')
                ->whereIn('reported_user_id', $userIds)
                ->where('status', 'open')
                ->groupBy('reported_user_id')
                ->get()
                ->getResultArray();
            foreach ($repRows as $r) {
                $reportCounts[(int) $r['reported_user_id']] = (int) $r['total'];
            }
        }

        return view('admin/users', array_merge(
            $this->baseViewData('users', 'Pengguna'),
            [
                'users'        => $users,
                'itemCounts'   => $itemCounts,
                'reportCounts' => $reportCounts,
                'currentId'    => (int) session()->get('user_id'),
                'query'        => $q,
                'activeRole'   => $role,
                'activeStatus' => $active,
            ]
        ));
    }

    /**
     * Ubah role pengguna antara user dan admin (dilindungi agar tidak kehilangan admin terakhir).
     */
    public function updateUserRole(int $targetUserId)
    {
        $currentId = (int) session()->get('user_id');
        $newRole   = (string) $this->request->getPost('role');

        if (! in_array($newRole, ['user', 'admin'], true)) {
            return redirect()->back()->with('error', 'Role tidak valid.');
        }

        if ($targetUserId === $currentId) {
            return redirect()->back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        $target = $this->db->table('users')->where('id', $targetUserId)->get()->getRowArray();
        if (! $target) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        if ($target['role'] === 'admin' && $newRole === 'user') {
            $adminCount = (int) $this->db->table('users')->where('role', 'admin')->countAllResults();
            if ($adminCount <= 1) {
                return redirect()->back()->with('error', 'Tidak dapat menurunkan role admin terakhir.');
            }
        }

        $this->db->table('users')
            ->where('id', $targetUserId)
            ->update([
                'role'       => $newRole,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->back()->with(
            'success',
            'Role "' . $target['name'] . '" diubah menjadi ' . strtoupper($newRole) . '.'
        );
    }

    /**
     * Aktifkan atau nonaktifkan akun pengguna.
     */
    public function toggleUserStatus(int $targetUserId)
    {
        $currentId = (int) session()->get('user_id');

        if ($targetUserId === $currentId) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $target = $this->db->table('users')->where('id', $targetUserId)->get()->getRowArray();
        if (! $target) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $newActive = (int) ($target['is_active'] ?? 1) === 1 ? 0 : 1;

        $this->db->table('users')
            ->where('id', $targetUserId)
            ->update([
                'is_active'  => $newActive,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->back()->with(
            'success',
            $newActive === 1
                ? 'Akun "' . $target['name'] . '" berhasil diaktifkan kembali.'
                : 'Akun "' . $target['name'] . '" berhasil dinonaktifkan.'
        );
    }

    /**
     * Pantau seluruh transaksi serah terima (/admin/transaksi).
     */
    public function transactions()
    {
        $filter = (string) $this->request->getGet('status');
        if (! in_array($filter, ['ongoing', 'completed', 'cancelled'], true)) {
            $filter = '';
        }

        $builder = $this->db->table('transactions')
            ->select(
                'transactions.*, '
                . 'items.title AS item_title, items.type AS item_type, '
                . 'donor.name AS donor_name, '
                . 'receiver.name AS receiver_name'
            )
            ->join('claims', 'claims.id = transactions.claim_id', 'left')
            ->join('items', 'items.id = claims.item_id', 'left')
            ->join('users AS donor', 'donor.id = transactions.donor_id', 'left')
            ->join('users AS receiver', 'receiver.id = transactions.receiver_id', 'left');

        if ($filter === 'completed') {
            $builder->where('transactions.status !=', 'cancelled')
                ->where('transactions.completed_at IS NOT NULL', null, false);
        } elseif ($filter === 'ongoing') {
            $builder->where('transactions.status !=', 'cancelled')
                ->where('transactions.completed_at IS NULL', null, false);
        } elseif ($filter === 'cancelled') {
            $builder->where('transactions.status', 'cancelled');
        }

        $transactions = $builder
            ->orderBy('transactions.created_at', 'DESC')
            ->orderBy('transactions.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        $claimIds  = array_map(static fn ($t) => (int) $t['claim_id'], $transactions);
        $meetupMap = (new MeetupScheduleModel())->getMapByClaimIds($claimIds);

        return view('admin/transactions', array_merge(
            $this->baseViewData('transactions', 'Transaksi'),
            [
                'transactions' => $transactions,
                'meetupMap'    => $meetupMap,
                'activeStatus' => $filter,
            ]
        ));
    }
}