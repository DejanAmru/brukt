<?php

namespace App\Controllers;

use App\Libraries\PushNotificationService;
use App\Models\ClaimModel;
use App\Models\ItemModel;
use App\Models\MeetupScheduleModel;
use App\Models\TransactionModel;
use CodeIgniter\HTTP\RedirectResponse;

class MeetupController extends BaseController
{
    protected MeetupScheduleModel $meetupModel;
    protected ClaimModel $claimModel;
    protected ItemModel $itemModel;
    protected TransactionModel $transactionModel;

    public function __construct()
    {
        $this->meetupModel      = new MeetupScheduleModel();
        $this->claimModel       = new ClaimModel();
        $this->itemModel        = new ItemModel();
        $this->transactionModel = new TransactionModel();
    }

    /**
     * Validasi akses pemilik / penerima terhadap klaim yang berstatus accepted & belum selesai.
     */
    private function authorizeClaim(int $claimId): array|RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $claim  = $this->claimModel->getWithItem($claimId);

        if (! $claim) {
            return redirect()->to('/aktivitas')
                ->with('error', 'Data klaim tidak ditemukan.');
        }

        $isDonor    = (int) $claim['owner_id'] === $userId;
        $isReceiver = (int) $claim['claimer_id'] === $userId;

        if (! $isDonor && ! $isReceiver) {
            return redirect()->to('/aktivitas')
                ->with('error', 'Anda tidak memiliki akses ke jadwal serah terima ini.');
        }

        $redirectTab = $isDonor ? 'masuk' : 'keluar';

        if ($claim['status'] !== 'accepted') {
            return redirect()->to('/aktivitas?tab=' . $redirectTab)
                ->with('error', 'Jadwal temu hanya dapat diatur untuk pengajuan yang sudah diterima.');
        }

        $tx = $this->transactionModel->findByClaimId($claimId);
        if ($tx && $tx['status'] === 'cancelled') {
            return redirect()->to('/aktivitas?tab=' . $redirectTab)
                ->with('error', 'Transaksi ini sudah dibatalkan.');
        }

        if (($tx && ! empty($tx['completed_at'])) || $claim['item_status'] === 'completed') {
            return redirect()->to('/aktivitas?tab=' . $redirectTab)
                ->with('error', 'Serah terima sudah selesai sehingga jadwal tidak dapat diubah.');
        }

        return [
            'userId'      => $userId,
            'claim'       => $claim,
            'isDonor'     => $isDonor,
            'redirectTab' => $redirectTab,
            'targetUser'  => $isDonor ? (int) $claim['claimer_id'] : (int) $claim['owner_id'],
            'targetTab'   => $isDonor ? 'keluar' : 'masuk',
            'roleLabel'   => $isDonor ? 'Pemilik' : 'Penerima',
        ];
    }

    /**
     * Halaman form atur / ubah jadwal & titik temu dengan Leaflet.js.
     */
    public function form(int $claimId)
    {
        $auth = $this->authorizeClaim($claimId);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $meetup = $this->meetupModel->findByClaimId($claimId);
        $item   = $this->itemModel->find((int) $auth['claim']['item_id']);

        $defaultLat = -6.2088;
        $defaultLng = 106.8456;
        $hasPin     = false;

        $oldLat = old('latitude');
        $oldLng = old('longitude');

        if ($oldLat !== null && $oldLat !== '' && $oldLng !== null && $oldLng !== '' && is_numeric($oldLat) && is_numeric($oldLng)) {
            $defaultLat = (float) $oldLat;
            $defaultLng = (float) $oldLng;
            $hasPin     = true;
        } elseif ($meetup && $meetup['latitude'] !== null && $meetup['longitude'] !== null) {
            $defaultLat = (float) $meetup['latitude'];
            $defaultLng = (float) $meetup['longitude'];
            $hasPin     = true;
        } elseif ($item && ! empty($item['latitude']) && ! empty($item['longitude'])) {
            $defaultLat = (float) $item['latitude'];
            $defaultLng = (float) $item['longitude'];
        }

        $scheduledValue = '';
        if (! empty($meetup['scheduled_at'])) {
            $scheduledValue = date('Y-m-d\TH:i', strtotime($meetup['scheduled_at']));
        }

        return view('meetups/form', [
            'title'          => ($meetup ? 'Ubah' : 'Atur') . ' Jadwal Temu — Brukt',
            'claim'          => $auth['claim'],
            'item'           => $item,
            'meetup'         => $meetup,
            'redirectTab'    => $auth['redirectTab'],
            'defaultLat'     => $defaultLat,
            'defaultLng'     => $defaultLng,
            'hasPin'         => $hasPin,
            'scheduledValue' => $scheduledValue,
        ]);
    }

    /**
     * Simpan jadwal temu baru (proposed) atau perbarui jadwal (rescheduled).
     */
    public function save(int $claimId)
    {
        $auth = $this->authorizeClaim($claimId);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $rules = [
            'meeting_point_name'    => 'required|min_length[3]|max_length[150]',
            'meeting_point_address' => 'permit_empty|max_length[1000]',
            'scheduled_at'          => 'required',
        ];

        $messages = [
            'meeting_point_name' => [
                'required'   => 'Nama titik temu wajib diisi.',
                'min_length' => 'Nama titik temu minimal 3 karakter.',
                'max_length' => 'Nama titik temu maksimal 150 karakter.',
            ],
            'meeting_point_address' => [
                'max_length' => 'Alamat atau catatan lokasi maksimal 1000 karakter.',
            ],
            'scheduled_at' => [
                'required' => 'Tanggal dan waktu pertemuan wajib dipilih.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('meetup_errors', $this->validator->getErrors());
        }

        $rawDate = trim((string) $this->request->getPost('scheduled_at'));
        $dt      = \DateTime::createFromFormat('Y-m-d\TH:i', $rawDate)
            ?: \DateTime::createFromFormat('Y-m-d\TH:i:s', $rawDate);

        if (! $dt) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Format tanggal dan waktu pertemuan tidak valid.');
        }

        $dtErrors = \DateTime::getLastErrors();
        if (is_array($dtErrors) && ($dtErrors['warning_count'] > 0 || $dtErrors['error_count'] > 0)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Tanggal atau waktu pertemuan tidak valid.');
        }

        if ($dt->getTimestamp() < (time() - 300)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Waktu pertemuan tidak boleh berada di masa lalu.');
        }

        $rawLat = trim((string) $this->request->getPost('latitude'));
        $rawLng = trim((string) $this->request->getPost('longitude'));
        $lat    = null;
        $lng    = null;

        if ($rawLat !== '' || $rawLng !== '') {
            if (! is_numeric($rawLat) || ! is_numeric($rawLng)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Koordinat titik temu tidak valid.');
            }

            $latVal = (float) $rawLat;
            $lngVal = (float) $rawLng;

            if ($latVal < -90 || $latVal > 90 || $lngVal < -180 || $lngVal > 180) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Koordinat titik temu berada di luar batas yang valid.');
            }

            $lat = round($latVal, 8);
            $lng = round($lngVal, 8);
        }

        $existing = $this->meetupModel->findByClaimId($claimId);
        $name     = trim((string) $this->request->getPost('meeting_point_name'));
        $address  = trim((string) $this->request->getPost('meeting_point_address'));
        $payload  = [
            'claim_id'              => $claimId,
            'meeting_point_name'    => $name,
            'meeting_point_address' => $address !== '' ? $address : null,
            'latitude'              => $lat,
            'longitude'             => $lng,
            'scheduled_at'          => $dt->format('Y-m-d H:i:s'),
            'status'                => $existing ? 'rescheduled' : 'proposed',
        ];

        $saved = $existing
            ? $this->meetupModel->update((int) $existing['id'], $payload)
            : $this->meetupModel->insert($payload);

        if (! $saved) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan jadwal temu. Silakan coba lagi.');
        }

        $formattedTime = $dt->format('d M Y, H:i');
        $notifTitle    = $existing ? 'Jadwal Temu Diperbarui' : 'Usulan Jadwal Temu Baru';
        $notifBody     = $auth['roleLabel']
            . ($existing ? ' menjadwalkan ulang ' : ' mengusulkan ')
            . 'serah terima "' . $auth['claim']['item_title'] . '" di ' . $name . ' (' . $formattedTime . ').';

        (new PushNotificationService())->sendToUser(
            $auth['targetUser'],
            $notifTitle,
            $notifBody,
            'aktivitas?tab=' . $auth['targetTab'] . '&status=accepted',
            'meetup-' . $claimId
        );

        return redirect()->to('/aktivitas?tab=' . $auth['redirectTab'] . '&status=accepted')
            ->with('success', $existing
                ? 'Jadwal temu berhasil diperbarui. Menunggu konfirmasi.'
                : 'Usulan jadwal temu berhasil dikirim!'
            );
    }

    /**
     * Konfirmasi kesepakatan jadwal & titik temu.
     */
    public function confirm(int $claimId)
    {
        $auth = $this->authorizeClaim($claimId);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $meetup = $this->meetupModel->findByClaimId($claimId);
        if (! $meetup) {
            return redirect()->to('/aktivitas?tab=' . $auth['redirectTab'] . '&status=accepted')
                ->with('error', 'Belum ada jadwal temu yang diajukan untuk klaim ini.');
        }

        if ($meetup['status'] === 'confirmed') {
            return redirect()->to('/aktivitas?tab=' . $auth['redirectTab'] . '&status=accepted')
                ->with('success', 'Jadwal temu ini sudah terkonfirmasi sebelumnya.');
        }

        $this->meetupModel->update((int) $meetup['id'], ['status' => 'confirmed']);

        $formattedTime = date('d M Y, H:i', strtotime($meetup['scheduled_at']));
        (new PushNotificationService())->sendToUser(
            $auth['targetUser'],
            'Jadwal Temu Dikonfirmasi!',
            $auth['roleLabel'] . ' menyetujui serah terima "' . $auth['claim']['item_title'] . '" di '
                . $meetup['meeting_point_name'] . ' (' . $formattedTime . ').',
            'aktivitas?tab=' . $auth['targetTab'] . '&status=accepted',
            'meetup-' . $claimId
        );

        return redirect()->to('/aktivitas?tab=' . $auth['redirectTab'] . '&status=accepted')
            ->with('success', 'Jadwal & titik temu berhasil dikonfirmasi!');
    }
}