<?php

declare(strict_types=1);

/**
 * Zentrale Konfiguration — liest Umgebungsvariablen mit sinnvollen Defaults.
 */

$env = static fn (string $key, ?string $default = null): ?string => (
    ($v = getenv($key)) !== false && $v !== '' ? $v : $default
);

$root = dirname(__DIR__);
$trusted = array_values(array_filter(array_map('trim', explode(',', (string) $env('TRUSTED_PROXIES', '')))));
// HTTPS direkt oder über einen eigenen Reverse-Proxy, der X-Forwarded-Proto setzt (nur von TRUSTED_PROXIES geglaubt)
$https = (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? 'off') !== 'off')
    || (in_array((string) ($_SERVER['REMOTE_ADDR'] ?? ''), $trusted, true)
        && strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https');

return [
    'app' => [
        'env' => $env('APP_ENV', 'production'),
        'base_url' => rtrim($env('BASE_URL', '/'), '/'),
        'https' => $https,
        // Secure-Cookie-Flag automatisch bei HTTPS, per Env erzwingbar.
        'secure_cookies' => $env('SECURE_COOKIES') === '1' || $https,
        'trusted_proxies' => $trusted,
        // Abmelden nach so vielen Minuten ohne Aktivität (0 = nie)
        'idle_minutes' => max(0, (int) $env('SESSION_IDLE_MINUTES', '60')),
    ],
    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1'),
        'name' => $env('DB_NAME', 'kurswahl'),
        'user' => $env('DB_USER', 'kurswahl'),
        'pass' => $env('DB_PASS', ''),
    ],
    'import' => [
        // Hochgeladene Dateien warten hier auf den Worker
        'queue_dir' => $env('QUEUE_DIR', $root . '/uploads/queue'),
        // Import-Ordner: PDFs oder ZIP-/7z-Archive hier ablegen, der Worker liest sie ein
        'folder' => $env('IMPORT_DIR', $root . '/import'),
        'interval_seconds' => (int) $env('IMPORT_INTERVAL', '15'),
        'max_upload_bytes' => 200 * 1024 * 1024,
    ],
    'retention' => [
        // Import- und Admin-Protokoll so viele Tage aufheben
        'log_days' => (int) $env('LOG_RETENTION_DAYS', '365'),
        // Eingelesene Dateien in import/verarbeitet und import/fehler so viele Tage aufheben
        'import_days' => (int) $env('IMPORT_RETENTION_DAYS', '30'),
        // Nur für die Datenschutzseite: so viele tägliche Sicherungen behält der Backup-Dienst
        'backup_keep' => (int) $env('BACKUP_KEEP', '14'),
    ],
    'update' => [
        // Update-Prüfung täglich durch den Worker und per Knopf; UPDATE_CHECK=0 schaltet sie ab
        'enabled' => $env('UPDATE_CHECK', '1') !== '0',
        // Hier liegen VERSION und CHANGELOG.md des neuesten Stands
        'url' => $env('UPDATE_URL', 'https://raw.githubusercontent.com/TheUnknown-0/pg-kurswahltool/main'),
    ],
];
