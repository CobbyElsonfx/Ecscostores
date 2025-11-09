// Escostores Service Worker
// Provides offline functionality and caching for PWA

const CACHE_NAME = 'escostores-v1';
const RUNTIME_CACHE = 'escostores-runtime-v1';

// Get base path for relative URLs
const getBasePath = () => {
  // Get the path where the service worker is located
  const swPath = self.location.pathname;
  const basePath = swPath.substring(0, swPath.lastIndexOf('/') + 1);
  return basePath === '/' ? '' : basePath;
};

const BASE_PATH = getBasePath();

// Helper function to build asset paths
const assetPath = (path) => {
  // Remove leading slash from path
  const cleanPath = path.startsWith('/') ? path.substring(1) : path;
  // If BASE_PATH is empty (root), add leading slash. Otherwise use BASE_PATH which already has trailing slash
  return BASE_PATH === '' ? '/' + cleanPath : BASE_PATH + cleanPath;
};

// Static assets to cache on install (only static files, not PHP pages)
const PRECACHE_ASSETS = [
  assetPath('assets/css/dark-theme.css'),
  assetPath('assets/css/font-awesome.min.css'),
  assetPath('assets/js/jquery.min.js')
].filter(url => url); // Remove empty strings

// Install event - cache static assets
self.addEventListener('install', (event) => {
  console.log('[Service Worker] Installing...');
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => {
        console.log('[Service Worker] Caching static assets');
        // Cache assets individually to handle failures gracefully
        return Promise.allSettled(
          PRECACHE_ASSETS.map(url => {
            return fetch(new Request(url, {cache: 'reload'}))
              .then(response => {
                if (response.ok) {
                  return cache.put(url, response);
                } else {
                  console.warn('[Service Worker] Failed to cache:', url, response.status);
                }
              })
              .catch(error => {
                console.warn('[Service Worker] Failed to cache:', url, error.message);
                // Don't throw - continue with other assets
              });
          })
        );
      })
      .then(() => {
        console.log('[Service Worker] Installation complete');
        return self.skipWaiting(); // Activate immediately
      })
      .catch((error) => {
        console.error('[Service Worker] Installation failed:', error);
        // Still activate even if caching fails
        return self.skipWaiting();
      })
  );
});

// Activate event - clean up old caches
self.addEventListener('activate', (event) => {
  console.log('[Service Worker] Activating...');
  event.waitUntil(
    caches.keys()
      .then((cacheNames) => {
        return Promise.all(
          cacheNames.map((cacheName) => {
            if (cacheName !== CACHE_NAME && cacheName !== RUNTIME_CACHE) {
              console.log('[Service Worker] Deleting old cache:', cacheName);
              return caches.delete(cacheName);
            }
          })
        );
      })
      .then(() => {
        console.log('[Service Worker] Activation complete');
        return self.clients.claim(); // Take control of all pages
      })
  );
});

// Fetch event - serve from cache, fallback to network
self.addEventListener('fetch', (event) => {
  // Skip non-GET requests
  if (event.request.method !== 'GET') {
    return;
  }

  const url = new URL(event.request.url);
  
  // Skip admin and API routes - always use network
  if (
    url.pathname.startsWith('/api/') ||
    url.pathname.startsWith('/admin/') ||
    url.pathname.includes('admin_')
  ) {
    return; // Let these pass through without caching
  }

  // For PHP pages (dynamic content), use network-first strategy
  if (url.pathname.endsWith('.php') || url.pathname === '/' || !url.pathname.match(/\.(css|js|jpg|jpeg|png|gif|svg|woff|woff2|ttf|eot|json|ico)$/i)) {
    event.respondWith(
      fetch(event.request)
        .then((response) => {
          // Only cache successful responses with cacheable URLs
          const requestUrl = new URL(event.request.url);
          const isCacheable = requestUrl.protocol === 'http:' || requestUrl.protocol === 'https:';
          
          if (response.status === 200 && response.type === 'basic' && isCacheable) {
            const responseClone = response.clone();
            caches.open(RUNTIME_CACHE)
              .then((cache) => {
                cache.put(event.request, responseClone).catch((error) => {
                  // Silently fail if caching fails
                  console.warn('[Service Worker] Failed to cache request:', event.request.url, error.message);
                });
              });
          }
          return response;
        })
        .catch(() => {
          // Network failed, try cache
          return caches.match(event.request)
            .then((cachedResponse) => {
              if (cachedResponse) {
                return cachedResponse;
              }
              // Return offline response
              return new Response('Offline - Please check your internet connection', {
                status: 503,
                headers: { 'Content-Type': 'text/plain' }
              });
            });
        })
    );
    return;
  }

  // For static assets (CSS, JS, images, fonts), use cache-first strategy
  event.respondWith(
    caches.match(event.request)
      .then((cachedResponse) => {
        if (cachedResponse) {
          return cachedResponse;
        }
        
        // Not in cache, fetch from network
        return fetch(event.request)
          .then((response) => {
            // Don't cache if not a valid response
            if (!response || response.status !== 200 || response.type !== 'basic') {
              return response;
            }
            
            // Check if request URL is cacheable (must be http/https, not chrome-extension://, etc.)
            const requestUrl = new URL(event.request.url);
            const isCacheable = requestUrl.protocol === 'http:' || requestUrl.protocol === 'https:';
            
            if (isCacheable) {
              // Cache the response
              const responseToCache = response.clone();
              caches.open(RUNTIME_CACHE)
                .then((cache) => {
                  cache.put(event.request, responseToCache).catch((error) => {
                    // Silently fail if caching fails (e.g., chrome-extension URLs)
                    console.warn('[Service Worker] Failed to cache request:', event.request.url, error.message);
                  });
                });
            }
            
            return response;
          })
          .catch(() => {
            // Network failed and not in cache
            return new Response('Resource not available offline', {
              status: 503,
              headers: { 'Content-Type': 'text/plain' }
            });
          });
      })
  );
});

// Handle push notifications (optional - for future use)
self.addEventListener('push', (event) => {
  console.log('[Service Worker] Push notification received');
  const options = {
    body: event.data ? event.data.text() : 'New update available',
            icon: '/favicon.png',
            badge: '/favicon.png',
    vibrate: [200, 100, 200],
    tag: 'escostores-notification',
    requireInteraction: false
  };
  
  event.waitUntil(
    self.registration.showNotification('Escostores', options)
  );
});

// Handle notification clicks
self.addEventListener('notificationclick', (event) => {
  console.log('[Service Worker] Notification clicked');
  event.notification.close();
  
  event.waitUntil(
    clients.openWindow(assetPath('index.php'))
  );
});

// Background sync (optional - for future use)
self.addEventListener('sync', (event) => {
  console.log('[Service Worker] Background sync:', event.tag);
  if (event.tag === 'sync-orders') {
    event.waitUntil(syncOrders());
  }
});

function syncOrders() {
  // Placeholder for background sync functionality
  return Promise.resolve();
}

