<?php

declare(strict_types=1);

/**
 * Legt das Admin-Konto an, falls es noch nicht existiert (aus ADMIN_LOGIN / ADMIN_PASSWORD).
 * Ein bestehendes Konto wird nicht verändert: Hat der Admin ein eigenes Passwort gewählt, gilt das
 * Startpasswort aus der .env nicht mehr. Wiederherstellen kann es nur bin/reset-admin.php auf dem Server
 * (--reset ruft dieses Skript auf und bleibt für ältere Anleitungen erhalten).
 *
 * Das neue Konto hat kein Änderungsdatum (pw_changed_at), deshalb verlangt die erste Anmeldung ein eigenes Passwort.
 *
 * Aufruf: php bin/create-admin.php [--reset]
 */

if (in_array('--reset', $argv, true)) {
    require __DIR__ . '/reset-admin.php';

    return;
}

[$config, $db] = require dirname(__DIR__) . '/src/bootstrap.php';

$login = strtolower(trim((string) (getenv('ADMIN_LOGIN') ?: 'admin')));
$password = (string) getenv('ADMIN_PASSWORD');

if ($db->fetchOne('SELECT id FROM users WHERE login = ?', [$login]) !== null) {
    echo "Admin-Konto {$login} existiert bereits.\n";
    exit(0);
}
if (strlen($password) < 10) {
    fwrite(STDERR, "ADMIN_PASSWORD fehlt oder ist kürzer als 10 Zeichen – kein Admin-Konto angelegt.\n");
    exit(0);
}
$db->run("INSERT INTO users (login, password_hash, role, display_name) VALUES (?, ?, 'admin', 'Administration')", [$login, password_hash($password, PASSWORD_DEFAULT)]);
echo "Admin-Konto {$login} angelegt. Die erste Anmeldung verlangt ein eigenes Passwort.\n";
