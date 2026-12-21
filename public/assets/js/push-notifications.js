(function () {
    const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.getAttribute('content') || '';

    const isLoggedIn  = meta('user-logged-in') === '1';
    const vapidKey    = meta('vapid-public-key');
    const swUrl       = meta('sw-url') || '/sw.js';
    const baseAppUrl  = (meta('app-base-url') || '').replace(/\/$/, '');
    const csrfHeader  = meta('csrf-header') || 'X-CSRF-TOKEN';

    const btnEnable   = document.getElementById('btnEnablePush');
    const btnDisable  = document.getElementById('btnDisablePush');
    const btnTest     = document.getElementById('btnTestPush');
    const statusBadge = document.getElementById('notifStatusBadge');
    const statusText  = document.getElementById('notifStatusText');
    const feedbackBox = document.getElementById('notifFeedback');
    const activeDot   = document.getElementById('notifActiveDot');

    let swRegistration = null;

    function getCsrfToken() {
        return meta('csrf-token');
    }

    function updateCsrfToken(newHash) {
        if (!newHash) return;
        const el = document.querySelector('meta[name="csrf-token"]');
        if (el) el.setAttribute('content', newHash);
    }

    function showFeedback(message, type) {
        if (!feedbackBox) return;
        feedbackBox.textContent = message;
        feedbackBox.className = `alert alert-${type} py-2 px-3 small rounded-3 mt-2 mb-0`;
    }

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; i++) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    async function postJson(path, body) {
        const response = await fetch(`${baseAppUrl}/${path}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                [csrfHeader]: getCsrfToken(),
            },
            body: JSON.stringify(body || {}),
        });

        let data = {};
        try {
            data = await response.json();
        } catch (err) {
            data = { success: false, message: 'Respon server tidak valid.' };
        }

        if (data.csrf_hash) {
            updateCsrfToken(data.csrf_hash);
        }

        return { ok: response.ok, data };
    }

    function setUiState(state, detailText) {
        if (!statusBadge || !statusText) return;

        const map = {
            active:      { label: 'Aktif', className: 'bg-success-subtle text-success' },
            inactive:    { label: 'Belum Aktif', className: 'bg-secondary-subtle text-secondary' },
            blocked:     { label: 'Diblokir', className: 'bg-danger-subtle text-danger' },
            unsupported: { label: 'Tidak Didukung', className: 'bg-warning-subtle text-dark' },
            unconfigured:{ label: 'Belum Disetup', className: 'bg-warning-subtle text-dark' },
        };

        const info = map[state] || map.inactive;
        statusBadge.textContent = info.label;
        statusBadge.className = `badge rounded-pill ${info.className}`;
        statusText.textContent = detailText;

        if (activeDot) {
            activeDot.classList.toggle('d-none', state !== 'active');
        }
        if (btnEnable) {
            btnEnable.classList.toggle('d-none', state === 'active' || state === 'blocked' || state === 'unsupported' || state === 'unconfigured');
        }
        if (btnDisable) {
            btnDisable.classList.toggle('d-none', state !== 'active');
        }
        if (btnTest) {
            btnTest.classList.toggle('d-none', state !== 'active');
        }
    }

    async function refreshState(syncServer) {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            setUiState('unsupported', 'Browser ini tidak mendukung Push Notification.');
            return;
        }

        if (!vapidKey) {
            setUiState('unconfigured', 'Kunci VAPID belum diatur pada file .env server.');
            return;
        }

        if (Notification.permission === 'denied') {
            setUiState('blocked', 'Izin notifikasi diblokir. Ubah lewat ikon pengaturan situs di address bar browser.');
            return;
        }

        try {
            if (!swRegistration) {
                swRegistration = await navigator.serviceWorker.register(swUrl);
                await navigator.serviceWorker.ready;
            }

            const existingSub = await swRegistration.pushManager.getSubscription();
            if (existingSub && Notification.permission === 'granted') {
                setUiState('active', 'Perangkat ini siap menerima info klaim & serah terima secara real-time.');
                // Sinkronkan pemilik subscription (penting saat ganti akun di browser yang sama)
                if (syncServer && isLoggedIn) {
                    await postJson('push/subscribe', existingSub.toJSON());
                }
            } else {
                setUiState('inactive', 'Aktifkan untuk menerima notifikasi saat ada klaim baru, persetujuan, atau konfirmasi serah terima.');
            }
        } catch (err) {
            setUiState('inactive', 'Gagal menyiapkan Service Worker: ' + err.message);
        }
    }

    async function enablePush() {
        if (!btnEnable) return;
        btnEnable.disabled = true;

        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                await refreshState(false);
                showFeedback('Izin notifikasi tidak diberikan.', 'warning');
                return;
            }

            if (!swRegistration) {
                swRegistration = await navigator.serviceWorker.register(swUrl);
                await navigator.serviceWorker.ready;
            }

            let sub = await swRegistration.pushManager.getSubscription();
            if (!sub) {
                sub = await swRegistration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(vapidKey),
                });
            }

            const { ok, data } = await postJson('push/subscribe', sub.toJSON());
            if (!ok || !data.success) {
                showFeedback(data.message || 'Gagal menyimpan langganan notifikasi.', 'danger');
            } else {
                showFeedback(data.message, 'success');
            }
            await refreshState(false);
        } catch (err) {
            showFeedback('Gagal mengaktifkan notifikasi: ' + err.message, 'danger');
        } finally {
            btnEnable.disabled = false;
        }
    }

    async function disablePush() {
        if (!btnDisable || !swRegistration) return;
        btnDisable.disabled = true;

        try {
            const sub = await swRegistration.pushManager.getSubscription();
            if (sub) {
                const endpoint = sub.endpoint;
                await sub.unsubscribe();
                const { data } = await postJson('push/unsubscribe', { endpoint });
                showFeedback(data.message || 'Notifikasi dinonaktifkan.', 'secondary');
            }
            await refreshState(false);
        } catch (err) {
            showFeedback('Gagal menonaktifkan: ' + err.message, 'danger');
        } finally {
            btnDisable.disabled = false;
        }
    }

    async function sendTestPush() {
        if (!btnTest) return;
        btnTest.disabled = true;

        try {
            const { ok, data } = await postJson('push/test', {});
            showFeedback(data.message || (ok ? 'Terkirim.' : 'Gagal mengirim tes.'), ok ? 'success' : 'danger');
        } catch (err) {
            showFeedback('Terjadi kesalahan: ' + err.message, 'danger');
        } finally {
            btnTest.disabled = false;
        }
    }

    if (btnEnable) btnEnable.addEventListener('click', enablePush);
    if (btnDisable) btnDisable.addEventListener('click', disablePush);
    if (btnTest) btnTest.addEventListener('click', sendTestPush);

    const notifModal = document.getElementById('notifModal');
    if (notifModal) {
        notifModal.addEventListener('show.bs.modal', function () {
            if (feedbackBox) feedbackBox.className = 'd-none';
            refreshState(false);
        });
    }

    if (isLoggedIn) {
        refreshState(true);
    } else if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(swUrl).catch(function () {});
    }
})();