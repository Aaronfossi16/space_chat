// Space Chat Service Worker — Push Notifications
self.addEventListener('push', e => {
    const data = e.data?.json() || { title: 'Space Chat', body: 'New event' };
    self.registration.showNotification(data.title, {
        body: data.body,
        icon: '/PHP/space_chat/assets/img/icon.png',
        badge: '/PHP/space_chat/assets/img/icon.png',
        vibrate: [200, 100, 200],
        tag: data.tag || 'spacechat'
    });
});

self.addEventListener('notificationclick', e => {
    e.notification.close();
    e.waitUntil(clients.openWindow('/PHP/space_chat/app.php'));
});
