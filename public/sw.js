/* The site has no offline mode. This worker replaces the one that cached pages for
   returning visitors: it deletes their saved copies, then removes itself.
   Keep the file: browsers that still have the old worker look for its update here. */
self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.map((key) => caches.delete(key))))
            .then(() => self.registration.unregister()),
    );
});
