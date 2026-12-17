<?php

declare(strict_types=1);

/**
 * Stellt das Startpasswort des Admin-Kontos wieder her (ADMIN_LOGIN / ADMIN_PASSWORD aus der .env).
 *
 * Sobald der Admin ein eigenes Passwort gewählt hat, gilt das Startpasswort nicht mehr. Dieses Skript ist der
 * einzige Weg zurück, zum Beispiel wenn das eigene Passwort vergessen wurde. Es läuft nur auf der Kommandozeile
 * des Servers, über den Browser ist es nicht erreichbar.
 *
 * Danach: Das Konto ist auf allen Geräten abgemeldet, und die nächste Anmeldung mit dem Startpasswort verlangt
 * sofort wieder ein eigenes Passwort.
 *
 * Aufruf auf dem Server: bin/reset-admin.sh   (oder im Container: php bin/reset-admin.php)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

[$config, $db] = require dirname(__DIR__) . '/src/bootstrap.php';

$login = strtolower(trim((string) (getenv('ADMIN_LOGIN') ?: 'admin')));
$password = (string) getenv('ADMIN_PASSWORD');

if (strlen($password) < 10) {
    fwrite(STDERR, "ADMIN_PASSWORD fehlt oder ist kürzer als 10 Zeichen. Bitte in der .env setzen und den Container neu starten.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = $db->fetchOne('SELECT id FROM users WHERE login = ?', [$login]);
if ($existing === null) {
    $db->run("INSERT INTO users (login, password_hash, role, display_name) VALUES (?, ?, 'admin', 'Administration')", [$login, $hash]);
    $was = 'angelegt';
} else {
    // pw_changed_at = NULL: wieder Startpasswort, also Wechsel bei der nächsten Anmeldung. session_epoch beendet alle Sitzungen.
    $db->run(
        "UPDATE users SET password_hash = ?, role = 'admin', pw_changed_at = NULL, session_epoch = session_epoch + 1 WHERE id = ?",
        [$hash, $existing['id']],
    );
    $was = 'wiederhergestellt';
}
// Eine Sperre nach zu vielen Fehlversuchen soll die Anmeldung jetzt nicht mehr aufhalten
$db->run('DELETE FROM login_attempts WHERE username = ?', [$login]);
$db->run(
    "INSERT INTO admin_log (admin_login, action, details, ip_address) VALUES ('(Server)', 'admin_konto', ?, '')",
    ["{$login}: Startpasswort aus der .env {$was}"],
);

echo "Startpasswort für {$login} {$was}. Die nächste Anmeldung verlangt sofort ein eigenes Passwort.\n";
