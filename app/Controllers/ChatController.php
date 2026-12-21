<?php

namespace App\Controllers;

use App\Libraries\PushNotificationService;
use App\Models\ClaimModel;
use App\Models\ItemModel;
use App\Models\MessageModel;
use App\Models\UserModel;

class ChatController extends BaseController
{
    protected MessageModel $messageModel;
    protected ClaimModel $claimModel;
    protected ItemModel $itemModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->messageModel = new MessageModel();
        $this->claimModel   = new ClaimModel();
        $this->itemModel    = new ItemModel();
        $this->userModel    = new UserModel();
    }

    /**
     * Cek akses pemilik atau pemohon terhadap klaim.
     */
    private function resolveContext(int $claimId): ?array
    {
        $userId = (int) session()->get('user_id');
        $claim  = $this->claimModel->getWithItem($claimId);

        if (! $claim) {
            return null;
        }

        $isOwner   = (int) $claim['owner_id'] === $userId;
        $isClaimer = (int) $claim['claimer_id'] === $userId;

        if (! $isOwner && ! $isClaimer) {
            return null;
        }

        $counterpartyId = $isOwner ? (int) $claim['claimer_id'] : (int) $claim['owner_id'];
        $counterparty   = $this->userModel->find($counterpartyId);
        $item           = $this->itemModel->find((int) $claim['item_id']);
        $canSend        = in_array($claim['status'], ['pending', 'accepted'], true)
            && $claim['item_status'] !== 'removed';

        return [
            'userId'       => $userId,
            'claim'        => $claim,
            'item'         => $item,
            'isOwner'      => $isOwner,
            'redirectTab'  => $isOwner ? 'masuk' : 'keluar',
            'counterparty' => $counterparty,
            'targetUserId' => $counterpartyId,
            'canSend'      => $canSend,
        ];
    }

    private function formatMessage(array $msg, int $currentUserId): array
    {
        $ts = ! empty($msg['created_at']) ? strtotime($msg['created_at']) : time();

        return [
            'id'         => (int) $msg['id'],
            'sender_id'  => (int) $msg['sender_id'],
            'body'       => (string) $msg['body'],
            'is_mine'    => (int) $msg['sender_id'] === $currentUserId,
            'time_label' => date('H:i', $ts),
            'date_label' => date('d M Y', $ts),
        ];
    }

    /**
     * Halaman daftar percakapan (/obrolan).
     */
    public function index()
    {
        $userId = (int) session()->get('user_id');

        return view('chats/index', [
            'title'         => 'Obrolan — Brukt',
            'conversations' => $this->messageModel->getConversationsForUser($userId),
        ]);
    }

    /**
     * Ruang obrolan untuk satu klaim (/klaim/{claimId}/obrolan).
     */
    public function room(int $claimId)
    {
        $ctx = $this->resolveContext($claimId);
        if (! $ctx) {
            return redirect()->to('/obrolan')
                ->with('error', 'Ruang obrolan tidak ditemukan atau Anda tidak memiliki akses.');
        }

        // Tandai pesan lawan bicara sebagai sudah dibaca
        $this->messageModel->markAsRead($claimId, $ctx['userId']);

        $rawMessages = $this->messageModel->getMessagesForClaim($claimId);
        $messages    = array_map(
            fn ($m) => $this->formatMessage($m, $ctx['userId']),
            $rawMessages
        );
        $lastMessageId = ! empty($messages) ? end($messages)['id'] : 0;

        return view('chats/room', [
            'title'         => 'Obrolan — ' . $ctx['claim']['item_title'],
            'claim'         => $ctx['claim'],
            'item'          => $ctx['item'],
            'counterparty'  => $ctx['counterparty'],
            'isOwner'       => $ctx['isOwner'],
            'redirectTab'   => $ctx['redirectTab'],
            'canSend'       => $ctx['canSend'],
            'messages'      => $messages,
            'lastMessageId' => $lastMessageId,
        ]);
    }

    /**
     * Endpoint polling pesan baru (GET /klaim/{claimId}/obrolan/pesan?after_id=X).
     */
    public function messages(int $claimId)
    {
        $ctx = $this->resolveContext($claimId);
        if (! $ctx) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses obrolan ditolak.',
            ]);
        }

        $afterId = max(0, (int) $this->request->getGet('after_id'));
        $rows    = $this->messageModel->getMessagesForClaim($claimId, $afterId);

        $hasIncoming = false;
        foreach ($rows as $row) {
            if ((int) $row['sender_id'] !== $ctx['userId']) {
                $hasIncoming = true;
                break;
            }
        }

        if ($hasIncoming) {
            $this->messageModel->markAsRead($claimId, $ctx['userId']);
        }

        $formatted = array_map(
            fn ($m) => $this->formatMessage($m, $ctx['userId']),
            $rows
        );

        return $this->response->setJSON([
            'success'  => true,
            'messages' => $formatted,
        ]);
    }

    /**
     * Kirim pesan baru (POST /klaim/{claimId}/obrolan/kirim).
     */
    public function send(int $claimId)
    {
        $ctx = $this->resolveContext($claimId);
        if (! $ctx) {
            return $this->response->setStatusCode(403)->setJSON([
                'success'   => false,
                'message'   => 'Akses obrolan ditolak.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if (! $ctx['canSend']) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'   => false,
                'message'   => 'Obrolan ini sudah ditutup karena pengajuan telah ditolak atau dibatalkan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $payload = $this->request->getJSON(true);
        $rawBody = is_array($payload)
            ? (string) ($payload['body'] ?? '')
            : (string) $this->request->getPost('body');

        $body = trim($rawBody);
        $len  = mb_strlen($body);

        if ($len === 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'   => false,
                'message'   => 'Pesan tidak boleh kosong.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($len > 1000) {
            return $this->response->setStatusCode(422)->setJSON([
                'success'   => false,
                'message'   => 'Pesan maksimal 1000 karakter.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $messageId = $this->messageModel->insert([
            'claim_id'  => $claimId,
            'sender_id' => $ctx['userId'],
            'body'      => $body,
            'is_read'   => 0,
        ]);

        if (! $messageId) {
            return $this->response->setStatusCode(500)->setJSON([
                'success'   => false,
                'message'   => 'Pesan gagal dikirim. Silakan coba lagi.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $saved = $this->messageModel->find($messageId);

        // Kirim Push Notification ke lawan bicara
        $senderName = (string) (session()->get('user_name') ?: ($ctx['isOwner'] ? 'Pemilik barang' : 'Pemohon'));
        $singleLine = (string) preg_replace('/\s+/', ' ', $body);
        $preview    = mb_strimwidth($singleLine, 0, 90, '...');

        (new PushNotificationService())->sendToUser(
            $ctx['targetUserId'],
            'Pesan dari ' . $senderName,
            $preview . ' (' . $ctx['claim']['item_title'] . ')',
            'klaim/' . $claimId . '/obrolan',
            'chat-' . $claimId
        );

        return $this->response->setJSON([
            'success'   => true,
            'message'   => $this->formatMessage($saved, $ctx['userId']),
            'csrf_hash' => csrf_hash(),
        ]);
    }
}