<?php
// Active le typage strict dans le point d'entrée natif.
declare(strict_types=1);

// Charge les variables locales depuis .env sans dépendance externe.
$environmentFile = dirname(__DIR__) . '/.env';
if (is_file($environmentFile)) {
    foreach (file($environmentFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $environmentLine) {
        $environmentLine = trim($environmentLine);
        if ($environmentLine === '' || str_starts_with($environmentLine, '#') || !str_contains($environmentLine, '=')) {
            continue;
        }
        [$environmentName, $environmentValue] = explode('=', $environmentLine, 2);
        $environmentValue = trim($environmentValue, " \t\n\r\0\x0B\"'");
        if (getenv(trim($environmentName)) === false) {
            putenv(trim($environmentName) . '=' . $environmentValue);
        }
    }
}

// Démarre une session HTTP avec des cookies inaccessibles au JavaScript.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

// Envoie des protections HTTP de base sans activer de politiques fragiles.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Charge les fonctions partagées puis enregistre l'autoload minimal des classes.
require_once __DIR__ . '/helpers.php';
spl_autoload_register(static function (string $className): void {
    $namespacePrefix = 'Native\\';
    if (!str_starts_with($className, $namespacePrefix)) {
        return;
    }
    $relativeClass = substr($className, strlen($namespacePrefix));
    $classFile = __DIR__ . '/' . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';
    if (is_file($classFile)) {
        require $classFile;
    }
});
