<?php

declare(strict_types=1);

/**
 * Bootstrap: Autoloader, Konfiguration, Kern-Dienste.
 * Gibt den fertig aufgebauten App-Kontext zurück (bzw. nur die Datenbank für CLI-Skripte).
 */

use App\Core\Auth;
use App\Core\Context;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\View;

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/helpers.php';

$config = require dirname(__DIR__) . '/config/config.php';

date_default_timezone_set('Europe/Berlin');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', ($config['app']['env'] ?? 'production') === 'development' ? '1' : '0');
ini_set('log_errors', '1');

$db = new Database($config['db']['host'], $config['db']['name'], $config['db']['user'], $config['db']['pass']);

if (PHP_SAPI === 'cli') {
    return [$config, $db];
}

$session = new Session();
// Health-Checks (Docker, alle paar Sekunden) brauchen keine Session; sonst entstünde bei jedem Aufruf eine neue Session-Datei
$reqPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!preg_match('#/(healthz|readyz)$#', $reqPath)) {
    $session->start((bool) $config['app']['secure_cookies']);
}

$csrf = new Csrf($session);
$auth = new Auth($session, $db);
$view = new View(dirname(__DIR__) . '/templates');

$ctx = new Context($config, $db, $session, $csrf, $auth, $view);
$view->share('ctx', $ctx);
$view->share('auth', $auth);
$view->share('csrf', $csrf);

return $ctx;
