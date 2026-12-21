<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $otherName   = $counterparty['name'] ?? ($isOwner ? 'Pemohon' : 'Pemilik Barang');
    $otherAvatar = $counterparty['avatar'] ?? null;
    $hasAvatar   = ! empty($otherAvatar) && is_file(FCPATH . $otherAvatar);
    $initial     = strtoupper(substr(trim((string) $otherName), 0, 1));
    $hasPhoto    = ! empty($item['photo_path']) && is_file(FCPATH . $item['photo_path']);

    $statusBadge = [
        'pending'   => ['label' => 'Menunggu',   'class' => 'bg-warning-subtle text-dark'],
        'accepted'  => ['label' => 'Diterima',   'class' => 'bg-success-subtle text-success'],
        'rejected'  => ['label' => 'Ditolak',    'class' => 'bg-danger-subtle text-danger'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-secondary-subtle text-secondary'],
    ];
    $badge = $statusBadge[$claim['status']] ?? $statusBadge['pending'];
?>

<div class="p-3">
    <!-- Header Lawan Bicara -->
    <div class="card border-0 shadow-sm rounded-4 p-2 px-3 mb-2">
        <div class="d-flex align-items-center gap-2">
            <a href="<?= esc(base_url('obrolan')) ?>"
               class="btn btn-light btn-sm rounded-circle border flex-shrink-0"
               aria-label="Kembali">
                <i class="bi bi-arrow-left"></i>
            </a>

            <?php if ($hasAvatar): ?>
                <img src="<?= base_url($otherAvatar) ?>"
                     alt="<?= esc($otherName) ?>"
                     class="rounded-circle object-fit-cover flex-shrink-0"
                     style="width: 36px; height: 36px;">
            <?php else: ?>
                <div class="rounded-circle bg-success-subtle text-success fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 36px; height: 36px; font-size: 0.9rem;">
                    <?= esc($initial) ?>
                </div>
            <?php endif; ?>

            <div class="flex-grow-1 min-w-0">
                <div class="fw-bold small text-truncate"><?= esc($otherName) ?></div>
                <div class="text-muted" style="font-size: 0.68rem;">
                    <?= $isOwner ? 'Pemohon Barang' : 'Pemilik Barang' ?>
                </div>
            </div>

            <a href="<?= esc(base_url('aktivitas?tab=' . $redirectTab)) ?>"
               class="btn btn-outline-success btn-sm rounded-pill py-0 px-2 flex-shrink-0"
               style="font-size: 0.7rem;">
                Klaim
            </a>
        </div>

        <!-- Ringkasan Barang -->
        <a href="<?= esc(base_url('barang/' . $claim['item_id'])) ?>"
           class="d-flex align-items-center gap-2 bg-light border rounded-3 p-2 mt-2 text-decoration-none text-dark">
            <?php if ($hasPhoto): ?>
                <img src="<?= base_url($item['photo_path']) ?>"
                     alt="<?= esc($claim['item_title']) ?>"
                     class="rounded-2 object-fit-cover flex-shrink-0"
                     style="width: 36px; height: 36px;">
            <?php else: ?>
                <div class="rounded-2 bg-white border d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 36px; height: 36px;">
                    <i class="bi bi-box-seam text-muted"></i>
                </div>
            <?php endif; ?>

            <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold text-truncate" style="font-size: 0.76rem;">
                    <?= esc($claim['item_title']) ?>
                </div>
                <span class="badge rounded-pill <?= esc($badge['class']) ?>" style="font-size: 0.62rem;">
                    <?= esc($badge['label']) ?>
                </span>
            </div>
            <i class="bi bi-chevron-right text-muted small"></i>
        </a>
    </div>

    <!-- Area Percakapan -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div id="chatMessages"
             class="p-3 d-flex flex-column gap-2"
             style="height: 54vh; min-height: 280px; max-height: 460px; overflow-y: auto; background: #f8fafc;">
            <?php if (empty($messages)): ?>
                <div id="chatEmptyState" class="text-center text-muted my-auto py-4">
                    <i class="bi bi-chat-square-text fs-2 text-success d-block mb-1"></i>
                    <div class="small fw-semibold">Belum ada pesan</div>
                    <div style="font-size: 0.74rem;">Mulai diskusi soal kondisi barang atau waktu pengambilan.</div>
                </div>
            <?php else: ?>
                <?php $prevDate = ''; ?>
                <?php foreach ($messages as $msg): ?>
                    <?php if ($msg['date_label'] !== $prevDate): ?>
                        <?php $prevDate = $msg['date_label']; ?>
                        <div class="text-center my-1">
                            <span class="badge bg-white text-muted border fw-normal rounded-pill px-2 py-1" style="font-size: 0.64rem;">
                                <?= esc($msg['date_label']) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex <?= $msg['is_mine'] ? 'justify-content-end' : 'justify-content-start' ?>"
                         data-msg-id="<?= (int) $msg['id'] ?>">
                        <div class="px-3 py-2 rounded-4 shadow-sm <?= $msg['is_mine'] ? 'bg-success text-white' : 'bg-white border text-dark' ?>"
                             style="max-width: 82%;">
                            <div style="font-size: 0.84rem; white-space: pre-wrap; word-break: break-word;"><?= esc($msg['body']) ?></div>
                            <div class="text-end mt-1 <?= $msg['is_mine'] ? 'text-white-50' : 'text-muted' ?>" style="font-size: 0.62rem;">
                                <?= esc($msg['time_label']) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Form Kirim Pesan -->
        <div class="p-2 bg-white border-top">
            <?php if ($canSend): ?>
                <div id="chatError" class="alert alert-danger py-1 px-2 small rounded-3 mb-2 d-none" style="font-size: 0.74rem;"></div>
                <form id="chatForm" class="d-flex align-items-end gap-2">
                    <textarea
                        id="chatInput"
                        rows="1"
                        maxlength="1000"
                        class="form-control form-control-sm rounded-4 py-2 px-3"
                        placeholder="Tulis pesan... (Ctrl+Enter untuk kirim)"
                        style="resize: none; max-height: 96px;"
                        required
                    ></textarea>
                    <button type="submit"
                            id="chatSendBtn"
                            class="btn btn-success rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center"
                            style="width: 38px; height: 38px;"
                            aria-label="Kirim pesan">
                        <i class="bi bi-send-fill" style="font-size: 0.85rem;"></i>
                    </button>
                </form>
            <?php else: ?>
                <div class="text-center text-muted py-1" style="font-size: 0.74rem;">
                    <i class="bi bi-lock me-1"></i>Obrolan ditutup karena pengajuan ini sudah tidak aktif.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const messagesBox = document.getElementById('chatMessages');
    const chatForm    = document.getElementById('chatForm');
    const chatInput   = document.getElementById('chatInput');
    const sendBtn     = document.getElementById('chatSendBtn');
    const errorBox    = document.getElementById('chatError');

    const pollUrl = <?= json_encode(base_url('klaim/' . $claim['id'] . '/obrolan/pesan')) ?>;
    const sendUrl = <?= json_encode(base_url('klaim/' . $claim['id'] . '/obrolan/kirim')) ?>;

    let lastId   = <?= (int) $lastMessageId ?>;
    let lastDate = <?= json_encode(! empty($messages) ? end($messages)['date_label'] : '') ?>;
    let polling  = false;

    const getMeta = (name) => document.querySelector(`meta[name="${name}"]`)?.getAttribute('content') || '';

    function updateCsrfToken(newHash) {
        if (!newHash) return;
        const el = document.querySelector('meta[name="csrf-token"]');
        if (el) el.setAttribute('content', newHash);
    }

    function showError(text) {
        if (!errorBox) return;
        errorBox.textContent = text;
        errorBox.classList.remove('d-none');
    }

    function hideError() {
        if (!errorBox) return;
        errorBox.classList.add('d-none');
        errorBox.textContent = '';
    }

    function isNearBottom() {
        return (messagesBox.scrollHeight - messagesBox.scrollTop - messagesBox.clientHeight) < 80;
    }

    function scrollToBottom() {
        messagesBox.scrollTop = messagesBox.scrollHeight;
    }

    function appendMessage(msg, forceScroll) {
        if (!msg || messagesBox.querySelector(`[data-msg-id="${msg.id}"]`)) {
            return;
        }

        const emptyState = document.getElementById('chatEmptyState');
        if (emptyState) emptyState.remove();

        const shouldScroll = forceScroll || isNearBottom();

        if (msg.date_label && msg.date_label !== lastDate) {
            lastDate = msg.date_label;
            const dateWrap = document.createElement('div');
            dateWrap.className = 'text-center my-1';
            const dateBadge = document.createElement('span');
            dateBadge.className = 'badge bg-white text-muted border fw-normal rounded-pill px-2 py-1';
            dateBadge.style.fontSize = '0.64rem';
            dateBadge.textContent = msg.date_label;
            dateWrap.appendChild(dateBadge);
            messagesBox.appendChild(dateWrap);
        }

        const row = document.createElement('div');
        row.className = `d-flex ${msg.is_mine ? 'justify-content-end' : 'justify-content-start'}`;
        row.setAttribute('data-msg-id', msg.id);

        const bubble = document.createElement('div');
        bubble.className = `px-3 py-2 rounded-4 shadow-sm ${msg.is_mine ? 'bg-success text-white' : 'bg-white border text-dark'}`;
        bubble.style.maxWidth = '82%';

        const text = document.createElement('div');
        text.style.fontSize = '0.84rem';
        text.style.whiteSpace = 'pre-wrap';
        text.style.wordBreak = 'break-word';
        text.textContent = msg.body;

        const time = document.createElement('div');
        time.className = `text-end mt-1 ${msg.is_mine ? 'text-white-50' : 'text-muted'}`;
        time.style.fontSize = '0.62rem';
        time.textContent = msg.time_label;

        bubble.appendChild(text);
        bubble.appendChild(time);
        row.appendChild(bubble);
        messagesBox.appendChild(row);

        if (Number(msg.id) > lastId) {
            lastId = Number(msg.id);
        }

        if (shouldScroll) {
            scrollToBottom();
        }
    }

    async function pollMessages() {
        if (polling || document.hidden) return;
        polling = true;

        try {
            const res = await fetch(`${pollUrl}?after_id=${lastId}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) return;

            const data = await res.json();
            if (data.success && Array.isArray(data.messages)) {
                data.messages.forEach((msg) => appendMessage(msg, false));
            }
        } catch (err) {
            // Abaikan error jaringan sesaat saat polling
        } finally {
            polling = false;
        }
    }

    if (chatForm && chatInput && sendBtn) {
        chatInput.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 96) + 'px';
        });

        chatInput.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                chatForm.requestSubmit();
            }
        });

        chatForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            hideError();

            const body = chatInput.value.trim();
            if (!body) return;

            sendBtn.disabled = true;
            const csrfHeader = getMeta('csrf-header') || 'X-CSRF-TOKEN';

            try {
                const res = await fetch(sendUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        [csrfHeader]: getMeta('csrf-token'),
                    },
                    body: JSON.stringify({ body }),
                });

                const data = await res.json();
                if (data.csrf_hash) {
                    updateCsrfToken(data.csrf_hash);
                }

                if (!res.ok || !data.success) {
                    showError(data.message || 'Gagal mengirim pesan.');
                    return;
                }

                chatInput.value = '';
                chatInput.style.height = 'auto';
                appendMessage(data.message, true);
                chatInput.focus();
            } catch (err) {
                showError('Koneksi bermasalah. Pesan belum terkirim.');
            } finally {
                sendBtn.disabled = false;
            }
        });
    }

    // Scroll ke pesan terbaru saat ruang obrolan dibuka
    scrollToBottom();

    // Cek pesan baru tiap 4 detik saat tab aktif
    setInterval(pollMessages, 4000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) pollMessages();
    });
})();
</script>
<?= $this->endSection() ?>