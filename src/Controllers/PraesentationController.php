<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\Termine;

/**
 * Präsentation „Auf Kurs zum Abitur“ für den Infoabend, nur für Admins.
 *
 * Die Dateien in templates/praesentation/ erzeugt tools/praesentation/build.py. Sie liegen bewusst nicht unter
 * public/, damit sie nur nach Anmeldung abrufbar sind. index() setzt Adresse des Planers und Termine vor;
 * Angaben, die im Browser geändert wurden (localStorage), haben dort weiter Vorrang.
 */
final class PraesentationController extends Controller
{
    /** Ausgelieferte Skripte (feste Liste, nie ein Dateiname aus der Anfrage als Pfad) */
    private const ASSETS = [
        'app.js' => 'text/javascript; charset=utf-8',
        'qrcode.js' => 'text/javascript; charset=utf-8',
    ];

    private const TAGE = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];

    public function index(): string
    {
        $this->ctx->auth->requireAdmin();
        $html = (string) file_get_contents($this->dir() . '/index.html');

        $html = (string) preg_replace_callback(
            '~(<script id="praes-config" type="application/json">)(.*?)(</script>)~s',
            fn (array $m): string => $m[1] . $this->config((string) $m[2]) . $m[3],
            $html,
            1,
        );
        $html = str_replace(
            ['__ASSET_BASE__', '__ADMIN_URL__'],
            [e($this->ctx->url('/admin/praesentation/')), e($this->ctx->url('/admin'))],
            $html,
        );
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: private, no-store');

        return $html;
    }

    public function asset(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $name = (string) ($p['datei'] ?? '');
        if (!isset(self::ASSETS[$name])) {
            throw new HttpException(404);
        }
        header('Content-Type: ' . self::ASSETS[$name]);
        header('Cache-Control: private, no-store');

        return (string) file_get_contents($this->dir() . '/' . $name);
    }

    private function dir(): string
    {
        return dirname(__DIR__, 2) . '/templates/praesentation';
    }

    /** Voreinstellungen der Quelle mit Adresse und Terminen der App; JSON sicher für einen <script>-Block. */
    private function config(string $json): string
    {
        $cfg = json_decode($json, true);
        if (!is_array($cfg)) {
            $cfg = [];
        }
        $cfg['planerUrl'] = $this->absoluteBase();

        $termine = array_map(fn (array $t): array => [$this->datum($t['datum'], $t['zeit']), $t['text']],
            (new Termine($this->ctx->db))->oeffentlich());
        if ($termine !== []) {
            $cfg['termine'] = $termine;
        }

        return (string) json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
            | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /** z. B. „Di., 12.01.2027, 18:00 Uhr“ */
    private function datum(string $datum, string $zeit): string
    {
        $ts = (int) strtotime($datum);
        $out = self::TAGE[(int) date('w', $ts)] . ', ' . date('d.m.Y', $ts);

        return $zeit !== '' ? $out . ', ' . $zeit . ' Uhr' : $out;
    }

    /** Absolute Adresse der Anwendung ohne Schrägstrich am Ende, z. B. https://kurswahl.example.de */
    private function absoluteBase(): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (in_array($remote, $this->ctx->config['app']['trusted_proxies'], true)) {
            $proto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
            if ($proto === 'https' || $proto === 'http') {
                $https = $proto === 'https';
            }
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$|^\[[0-9A-Fa-f:.]+\](:\d{1,5})?$/', $host) !== 1) {
            $host = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
        }

        return rtrim(($https ? 'https' : 'http') . '://' . $host . $this->ctx->url('/'), '/');
    }
}
