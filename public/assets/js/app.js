(function () {
    const appBase = document.querySelector('meta[name="app-base"]')?.content || '';
    const sidebar = document.getElementById('sidebar');
    const topbar = document.querySelector('.topbar');
    const content = document.querySelector('.main-content');
    const toggle = document.getElementById('sidebarToggle');

    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');
            if (topbar) topbar.classList.toggle('sidebar-collapsed');
            if (content) content.classList.toggle('sidebar-collapsed');
        });
    }

    document.querySelectorAll('[data-confirm]').forEach(function (element) {
        element.addEventListener('click', function (event) {
            if (!window.confirm(element.dataset.confirm)) event.preventDefault();
        });
    });

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(appBase + '/service-worker.js').then(function (registration) {
                registration.update();
            }).catch(function () {});
        });
    }

    function updateConnectionStatus() {
        let status = document.getElementById('connection-status');
        if (!status) {
            status = document.createElement('span');
            status.id = 'connection-status';
            status.className = 'connection-status';
            document.querySelector('.topbar-actions')?.prepend(status);
        }
        status.textContent = navigator.onLine ? 'Online' : 'Offline';
        status.className = 'connection-status ' + (navigator.onLine ? 'online' : 'offline');
        if (!navigator.onLine) status.title = 'Transactions remain queued until connectivity returns';
    }

    updateConnectionStatus();
    window.addEventListener('online', updateConnectionStatus);
    window.addEventListener('offline', updateConnectionStatus);

    const queueKey = 'tricoreOfflineTransactions';

    window.queueOfflineTransaction = function (transactionType, payload) {
        const transactionUuid = (typeof crypto.randomUUID === 'function')
            ? crypto.randomUUID()
            : ([1e7]+-1e3+-4e3+-8e3+-1e11).replace(/[018]/g, function (c) {
                return (c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16);
            });
        const queue = JSON.parse(localStorage.getItem(queueKey) || '[]');
        queue.push({ transaction_uuid: transactionUuid, transaction_type: transactionType, payload: payload });
        localStorage.setItem(queueKey, JSON.stringify(queue));
        updateConnectionStatus();
        syncOfflineTransactions();
        return transactionUuid;
    };

    async function syncOfflineTransactions() {
        if (!navigator.onLine) return;
        const queue = JSON.parse(localStorage.getItem(queueKey) || '[]');
        if (!queue.length) return;
        let csrfToken = document.querySelector('input[name="csrf_token"]')?.value
            || document.querySelector('meta[name="csrf-token"]')?.content;
        if (!csrfToken) {
            try {
                const page = await fetch(window.location.href, { credentials: 'same-origin' });
                const html = await page.text();
                csrfToken = html.match(/name="csrf_token" value="([^"]+)"/)?.[1];
            } catch (_) {
                return;
            }
        }
        if (!csrfToken) return;

        const remaining = [];
        for (const item of queue) {
            try {
                const response = await fetch(appBase + '/api/offline-sync.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify(item)
                });
                if (!response.ok) remaining.push(item);
            } catch (_) {
                remaining.push(item);
            }
        }
        localStorage.setItem(queueKey, JSON.stringify(remaining));
        const status = document.getElementById('connection-status');
        if (status) {
            status.textContent = remaining.length ? 'Sync Failed' : 'Online';
            status.className = 'connection-status ' + (remaining.length ? 'offline' : 'online');
        }
    }

    window.addEventListener('online', syncOfflineTransactions);
})();
