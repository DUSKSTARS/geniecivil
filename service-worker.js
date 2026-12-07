// Définit un cache réduit aux ressources publiques nécessaires à l'affichage hors ligne.
const CACHE_NAME = "gc-native-shell-v4";

// Liste les ressources publiques que le navigateur peut garder en cache.
const SHELL_URLS = [
    "./offline.html",
    "./manifest.webmanifest",
    "./assets/app.css",
    "./assets/app.js",
    "./assets/vendor/bootstrap.min.css",
    "./assets/vendor/bootstrap.bundle.min.js",
    "./assets/vendor/chart.umd.min.js"
];
const SHELL_PATHS = [
    "/offline.html",
    "/manifest.webmanifest",
    "/assets/app.css",
    "/assets/app.js",
    "/assets/vendor/bootstrap.min.css",
    "/assets/vendor/bootstrap.bundle.min.js",
    "/assets/vendor/chart.umd.min.js"
];

// Précharge les ressources de base au premier enregistrement du service worker.
self.addEventListener("install", (event) => {
    event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(SHELL_URLS)));
    self.skipWaiting();
});

// Supprime les anciennes versions du cache de la coque publique.
self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)))
        )
    );
    self.clients.claim();
});

// Ne met jamais en cache les pages métier ou les réponses contenant une session.
self.addEventListener("fetch", (event) => {
    const request = event.request;
    const requestUrl = new URL(request.url);

    // Ignore les méthodes d'écriture et les ressources d'autres sites.
    if (request.method !== "GET" || requestUrl.origin !== self.location.origin) {
        return;
    }

    // Fournit une page statique si le réseau est indisponible pendant une navigation.
    if (request.mode === "navigate") {
        event.respondWith(fetch(request).catch(() => caches.match("./offline.html")));
        return;
    }

    // Utilise le cache pour les ressources publiques nécessaires à l'interface hors ligne.
    if (SHELL_PATHS.some((path) => requestUrl.pathname.endsWith(path))) {
        event.respondWith(caches.match(request).then((cached) => cached || fetch(request)));
    }
});
