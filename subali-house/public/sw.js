// public/sw.js (Service Worker for Web Push)
self.addEventListener('push', function(event) {
    if (event.data) {
        const data = event.data.json();
        const options = {
            body: data.message || data.body,
            icon: '/icon.png',
            badge: '/badge.png',
            vibrate: [200, 100, 200],
            data: {
                url: data.url || '/',
                action: data.action
            },
            actions: [
                {
                    action: 'view',
                    title: 'Lihat Detail'
                },
                {
                    action: 'close',
                    title: 'Tutup'
                }
            ]
        };

        event.waitUntil(
            self.registration.showNotification(data.title || 'Kos IoT', options)
        );
    }
});

self.addEventListener('notificationclick', function(event) {
    event.notification.close();

    if (event.action === 'view') {
        event.waitUntil(
            clients.openWindow(event.notification.data.url)
        );
    }
});
