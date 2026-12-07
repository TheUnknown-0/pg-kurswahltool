<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Context;

/**
 * Liefert den Planer mit den Startdaten eines Schülers aus – für den Schüler selbst oder
 * nur lesend für den Admin. Außerdem den Planer zum Ausprobieren ohne Anmeldung (renderProbe).
 */
final class PlanerPage
{
    /**
     * @param array<string, mixed> $student Zeile aus users (id, login, display_name)
     * @param array{adminView?: bool, adminEdit?: bool, recheck?: bool} $opt
     */
    public static function render(Context $ctx, array $student, array $opt = []): string
    {
        $id = (int) $student['id'];
        $adminView = $opt['adminView'] ?? false;
        // Bearbeiten durch die Schule: wie die Admin-Ansicht, aber änderbar (auch nach Abgabe oder Fristende)
        $adminEdit = $adminView && ($opt['adminEdit'] ?? false);
        $verlauf = new Verlauf($ctx->db);
        $abgabe = $verlauf->letzteAbgabe($id);
        $pdf = $ctx->db->fetchOne(
            'SELECT name, klasse, jahrgang, schueler_id, abitur_jahrgang_id, pdf_created_at, filename
             FROM school_pdfs WHERE user_id = ? AND active = 1',
            [$id],
        );
        $sel = $ctx->db->fetchOne('SELECT state, version, updated_at, summary FROM selections WHERE user_id = ?', [$id]);
        $lock = (new Deadline($ctx->db))->stateFor($id);
        // Vorführkonto: Name, Klasse und Jahrgang aus den Admin-Einstellungen statt aus einer Schul-PDF
        $demo = ($student['role'] ?? '') === 'demo'
            ? json_decode((string) $ctx->db->fetchValue('SELECT demo_profile FROM users WHERE id = ?', [$id]), true)
            : null;
        $jg = $pdf['jahrgang'] ?? (is_array($demo) ? ($demo['jahrgang'] ?? null) : null);

        $boot = [
            'login' => $student['login'],
            'displayName' => $student['display_name'],
            'csrf' => $ctx->csrf->token(),
            'profile' => $pdf === null ? null : [
                'name' => $pdf['name'],
                'klasse' => $pdf['klasse'],
                'jahrgang' => $pdf['jahrgang'],
                'schuelerId' => $pdf['schueler_id'],
                'jahrgangId' => $pdf['abitur_jahrgang_id'],
                'pdfCreatedAt' => $pdf['pdf_created_at'],
                'filename' => $pdf['filename'],
            ],
            'state' => $sel === null ? null : json_decode((string) $sel['state'], true),
            'version' => $sel === null ? 0 : (int) $sel['version'],
            'savedAt' => $sel['updated_at'] ?? null,
            // Ältere Speicherstände ohne Kurzfassung ergänzt der Planer beim nächsten Öffnen
            'needsSummary' => $sel !== null && $sel['summary'] === null,
            'lock' => $lock,
            // Pflichtkurse des Jahrgangs aus der Schul-PDF; ohne PDF die Vorlage
            // Ein Vorführkonto legt keinen Jahrgang fest (peek), es zeigt nur dessen aktuelle Einstellungen
            'pflicht' => $pdf === null && is_array($demo) ? (new Pflicht($ctx->db))->peek((string) $jg) : (new Pflicht($ctx->db))->forJahrgang($jg),
            'angebot' => $pdf === null && is_array($demo) ? (new Kursangebot($ctx->db))->peek((string) $jg) : (new Kursangebot($ctx->db))->forJahrgang($jg),
            // Ältere Vorführkonten haben noch keine Schüler-ID: Beispielnummer, damit das Formular vollständig ist
            'demo' => is_array($demo) ? $demo + ['schuelerId' => '1234567'] : null,
            'adminView' => $adminView,
            'adminEdit' => $adminEdit,
            'recheck' => $adminView && ($opt['recheck'] ?? false),
            'userId' => $adminView ? $id : null,
            'readOnly' => $adminView ? !$adminEdit : $lock['locked'],
            'stateUrl' => $adminEdit ? "admin/students/{$id}/state" : 'api/state',
            'editUrl' => $adminView && !$adminEdit && $lock['archived'] === null && $ctx->auth->canWrite() ? "admin/students/{$id}/bearbeiten" : null,
            'historyUrl' => $adminView ? "admin/students/{$id}/verlauf" : null,
            // Prüfcode der gültigen Abgabe und Link zur Bestätigung
            'receipt' => $lock['submittedAt'] !== null && $abgabe !== null ? [
                'code' => $abgabe['code'],
                'url' => $adminView ? "admin/students/{$id}/bestaetigung?eintrag={$abgabe['id']}" : 'api/bestaetigung',
            ] : null,
            // Hat die Schule die Wahl zuletzt geändert, sieht der Schüler einen Hinweis
            'schoolChange' => $adminView ? null : $verlauf->letzteSchulAenderung($id),
            'hinweise' => $adminView ? [] : $ctx->db->fetchAll('SELECT id, text, created_at FROM hinweise WHERE user_id = ? AND gelesen_at IS NULL ORDER BY id', [$id]),
            'pdfUrl' => $adminView ? "admin/students/{$id}/pdf" : 'api/pdf',
            'adminUrl' => $adminView ? 'admin' : null,
        ];

        $html = self::page($ctx, $boot);
        // Admin-Ansicht eines Schülers ohne öffentliche Kopfzeile
        $html = $adminView
            ? str_replace('<!--PUBLIC-HEADER-->', '', $html)
            : str_replace('<body>', '<body class="has-pub">', PublicHeader::inject($ctx, $html, ''));
        header('Cache-Control: no-store');

        return $html;
    }

    /**
     * Planer zum Ausprobieren ohne Anmeldung: nur Kursangebot und Pflichtkurse des Jahrgangs, kein Konto,
     * kein CSRF-Token, kein Stand. Gelesen wird mit peek(), damit kein Jahrgang festgeschrieben wird.
     *
     * @param list<string> $jahrgaenge Auswahl im Planer
     */
    public static function renderProbe(Context $ctx, string $jahrgang, array $jahrgaenge, ?string $klasse10 = null): string
    {
        $boot = [
            'probe' => true,
            'jahrgang' => $jahrgang,
            'jahrgaenge' => array_values($jahrgaenge),
            'jahrgangKlasse10' => $klasse10,
            'pflicht' => (new Pflicht($ctx->db))->peek($jahrgang),
            'angebot' => (new Kursangebot($ctx->db))->peek($jahrgang),
        ];

        $html = self::page($ctx, $boot);
        // Die Formularvorlage braucht nur, wer ein Kurswahlformular erstellen kann
        $html = str_replace('<script src="assets/form-template.js"></script>' . "\n", '', $html);
        $html = str_replace('<script src="assets/form-template.js"></script>', '', $html);
        $html = str_replace('<title>Kurswahl-Planer – ', '<title>Planer ausprobieren – ', $html);
        $html = str_replace('<h1>Kurswahl-Planer</h1>', '<h1>Kurswahl-Planer zum Ausprobieren</h1>', $html);
        $html = str_replace('<body>', '<body class="has-pub kw-probe">', PublicHeader::inject($ctx, $html, 'ausprobieren'));
        header('Cache-Control: private, no-store');

        return $html;
    }

    /** planer.html mit Basis-URL, Startdaten und Versionsnummer */
    private static function page(Context $ctx, array $boot): string
    {
        $html = (string) file_get_contents(dirname(__DIR__, 2) . '/public/planer.html');
        $json = json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        $html = str_replace('<meta charset="utf-8">', '<meta charset="utf-8">' . "\n" . '<base href="' . e($ctx->url('/')) . '">', $html);
        $html = str_replace('<script src="assets/kursangebot.js">',
            '<script type="application/json" id="kw-boot">' . $json . "</script>\n" . '<script src="assets/kursangebot.js">', $html);
        // Versionsnummer für alle; der Admin kommt per Klick zum Changelog
        $v = 'Version ' . e(AppVersion::current());
        $badge = $ctx->auth->isAdmin()
            ? '<a class="version" href="' . e($ctx->url('/admin#changelog')) . '" title="Changelog anzeigen">' . $v . '</a>'
            : '<span class="version">' . $v . '</span>';
        $sub = '<p class="subtitle">Qualifikationsphase am Paulsen-Gymnasium Berlin</p>';

        return str_replace($sub, $sub . "\n        " . $badge, $html);
    }
}
