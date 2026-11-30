self.addEventListener('push', function (event) {
    let data = {};

    if (event.data) {
        data = event.data.json();
    }

    const title = data.title || 'Centro de Salud San Juan';

    const options = {
        body: data.body || 'Tienes un nuevo aviso.',
        icon: '/images/centro-salud-san-juan.svg',
        badge: '/images/centro-salud-san-juan.svg',
        data: {
            url: data.url || '/mis-citas'
        },
        vibrate: [200, 100, 200]
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const url = event.notification.data.url || '/mis-citas';

    event.waitUntil(
        clients.openWindow(url)
    );
});
