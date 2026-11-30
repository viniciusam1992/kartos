self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('notificationclick', function (event) {
    var notification = event.notification;
    var url = (notification && notification.data && notification.data.url) || '/';
    notification.close();

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windowClients) {
            var target = null;
            for (var i = 0; i < windowClients.length; i++) {
                if (windowClients[i].visibilityState === 'visible') {
                    target = windowClients[i];
                    break;
                }
            }
            if (!target && windowClients.length > 0) {
                target = windowClients[0];
            }
            if (target) {
                return target.navigate(url).then(function () {
                    return target.focus();
                }).catch(function () {
                    return self.clients.openWindow(url);
                });
            }
            return self.clients.openWindow(url);
        })
    );
});
