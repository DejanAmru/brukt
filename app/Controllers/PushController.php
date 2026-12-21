<?php

namespace App\Controllers;

use App\Libraries\PushNotificationService;
use App\Models\PushSubscriptionModel;

class PushController extends BaseController
{
    protected PushSubscriptionModel $subModel;
    protected PushNotificationService $pushService;

    public function __construct()
    {
        $this->subModel    = new PushSubscriptionModel();
        $this->pushService = new PushNotificationService();
    }

    public function status()
    {
        $userId = (int) session()->get('user_id');

        return $this->response->setJSON([
            'configured'         => $this->pushService->isConfigured(),
            'public_key'         => $this->pushService->getPublicKey(),
            'subscription_count' => $this->subModel->countByUserId($userId),
            'csrf_hash'          => csrf_hash(),
        ]);
    }

    public function subscribe()
    {
        $userId  = (int) session()->get('user_id');
        $payload = $this->request->getJSON(true) ?? [];

        $endpoint = trim((string) ($payload['endpoint'] ?? ''));
        $p256dh   = trim((string) ($payload['keys']['p256dh'] ?? ''));
        $auth     = trim((string) ($payload['keys']['auth'] ?? ''));

        if (
            $endpoint === ''
            || ! filter_var($endpoint, FILTER_VALIDATE_URL)
            || $p256dh === '' || strlen($p256dh) > 255
            || $auth === '' || strlen($auth) > 255
        ) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'   => false,
                'message'   => 'Data langganan push tidak valid.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $saved = $this->subModel->upsertSubscription($userId, $endpoint, $p256dh, $auth);

        return $this->response->setJSON([
            'success'   => $saved,
            'message'   => $saved
                ? 'Notifikasi push berhasil diaktifkan di perangkat ini.'
                : 'Gagal menyimpan langganan notifikasi.',
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function unsubscribe()
    {
        $userId   = (int) session()->get('user_id');
        $payload  = $this->request->getJSON(true) ?? [];
        $endpoint = trim((string) ($payload['endpoint'] ?? ''));

        if ($endpoint !== '') {
            $this->subModel->deleteByEndpoint($endpoint, $userId);
        }

        return $this->response->setJSON([
            'success'   => true,
            'message'   => 'Notifikasi push dinonaktifkan untuk perangkat ini.',
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function test()
    {
        $userId = (int) session()->get('user_id');

        if (! $this->pushService->isConfigured()) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'   => false,
                'message'   => 'VAPID keys belum diisi di .env atau package minishlink/web-push belum terpasang.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($this->subModel->countByUserId($userId) === 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'   => false,
                'message'   => 'Perangkat Anda belum terdaftar. Aktifkan notifikasi terlebih dahulu.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $res = $this->pushService->sendToUser(
            $userId,
            'Notifikasi Brukt Aktif!',
            'Push notification berhasil dikirim ke perangkat Anda.',
            'aktivitas',
            'brukt-test'
        );

        if ($res['sent'] > 0) {
            return $this->response->setJSON([
                'success'   => true,
                'message'   => 'Notifikasi tes terkirim (' . $res['sent'] . ' perangkat).',
                'result'    => $res,
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'success'   => false,
            'message'   => $res['error'] ?: 'Notifikasi gagal terkirim. Coba nonaktifkan lalu aktifkan ulang.',
            'result'    => $res,
            'csrf_hash' => csrf_hash(),
        ]);
    }
}