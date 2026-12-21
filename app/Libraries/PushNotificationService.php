<?php

namespace App\Libraries;

use App\Models\PushSubscriptionModel;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushNotificationService
{
    protected PushSubscriptionModel $subModel;
    protected string $publicKey;
    protected string $privateKey;
    protected string $subject;

    public function __construct()
    {
        $this->subModel   = new PushSubscriptionModel();
        $this->publicKey  = trim((string) env('VAPID_PUBLIC_KEY', ''));
        $this->privateKey = trim((string) env('VAPID_PRIVATE_KEY', ''));
        $this->subject    = trim((string) env('VAPID_SUBJECT', 'mailto:admin@brukt.local'));
    }

    public function isConfigured(): bool
    {
        return class_exists(WebPush::class)
            && $this->publicKey !== ''
            && $this->privateKey !== '';
    }

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }

    /**
     * Kirim push notification ke semua perangkat aktif milik user tertentu.
     */
    public function sendToUser(
        int $userId,
        string $title,
        string $body,
        string $url = 'aktivitas',
        string $tag = 'brukt-notif'
    ): array {
        $result = [
            'sent'    => 0,
            'failed'  => 0,
            'expired' => 0,
            'error'   => null,
        ];

        if (! $this->isConfigured()) {
            $result['error'] = 'VAPID keys belum diatur di .env atau minishlink/web-push belum terpasang.';
            return $result;
        }

        $subs = $this->subModel->getByUserId($userId);
        if (empty($subs)) {
            return $result;
        }

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject'    => $this->subject,
                    'publicKey'  => $this->publicKey,
                    'privateKey' => $this->privateKey,
                ],
            ]);
            $webPush->setReuseVAPIDHeaders(true);

            $payload = json_encode([
                'title' => $title,
                'body'  => $body,
                'url'   => base_url(ltrim($url, '/')),
                'tag'   => $tag,
                'icon'  => base_url('assets/icons/brukt-icon.svg'),
                'badge' => base_url('assets/icons/brukt-icon.svg'),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            foreach ($subs as $sub) {
                $subscription = Subscription::create([
                    'endpoint' => $sub['endpoint'],
                    'keys'     => [
                        'p256dh' => $sub['p256dh'],
                        'auth'   => $sub['auth'],
                    ],
                ]);
                $webPush->queueNotification($subscription, $payload);
            }

            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    $result['sent']++;
                    continue;
                }

                $result['failed']++;
                if ($report->isSubscriptionExpired()) {
                    $result['expired']++;
                    $this->subModel->deleteByEndpoint($report->getEndpoint());
                } else {
                    log_message('warning', 'WebPush gagal ke endpoint: ' . $report->getReason());
                }
            }
        } catch (\Throwable $e) {
            $result['error'] = $e->getMessage();
            log_message('error', 'WebPush exception: ' . $e->getMessage());
        }

        return $result;
    }
}