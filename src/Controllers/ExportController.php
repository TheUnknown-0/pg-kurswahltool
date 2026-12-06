<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\AdminLog;
use App\Services\Download;
use App\Services\Schuelerfilter;
use App\Services\SchoolPdfPatcher;
use App\Services\SevenZip;

/**
 * Exporte für die Schule: ausgefüllte Kurswahlformulare (einzeln oder als 7z-Archiv) und die Wahlen als CSV,
 * für alle Schüler, für einen Filter der Schülerliste (Jahrgang, Klasse, Status) oder für eine Auswahl.
 */
final class ExportController extends Controller
{
    /** Formulare als 7z; Filter wie in der Schülerliste (?jg=, ?klasse=, ?filter=, ältere Links: ?nur=abgegeben) */
    public function forms(): string
    {
        $this->ctx->auth->requireAdmin();
        $in = self::input($_GET);
        [$where, $params] = Schuelerfilter::where($in);

        return $this->formsArchive($where, $params, Schuelerfilter::describe($in));
    }

    /**
     * Fachwahlbögen für den Import in die Berliner LUSD (Unterricht > Abiturplanung > Fachwahlexport/Import):
     * ein ZIP je Abiturjahrgang, nur ausgefüllte Bögen, keine weiteren Dateien (die LUSD nimmt nur .zip an).
     * Standard: nur abgegebene Wahlen; ?alle=1 nimmt jede gespeicherte Wahl.
     */
    public function lusd(): string
    {
        $this->ctx->auth->requireAdmin();
        $jg = trim((string) ($_GET['jg'] ?? ''));
        if ($jg === '' || $jg === Schuelerfilter::OHNE) {
            $this->ctx->session->flash('error', 'Für den LUSD-Export bitte einen Abiturjahrgang wählen: Die LUSD importiert die Bögen je Jahrgang.');

            return $this->redirect('/admin#export');
        }
        $in = ['jg' => $jg];
        if (($_GET['alle'] ?? '') !== '1') {
            $in['filter'] = 'abgegeben';
        }
        [$where, $params] = Schuelerfilter::where($in);

        return $this->formsArchive($where, $params, Schuelerfilter::describe($in), true);
    }

    /** Wahlen als CSV; Filter wie bei forms() */
    public function csv(): string
    {
        $this->ctx->auth->requireAdmin();
        $in = self::input($_GET);
        [$where, $params] = Schuelerfilter::where($in);

        return $this->csvDownload($where, $params, Schuelerfilter::describe($in));
    }

    /** Ausgefülltes Formular eines Schülers: seine Original-PDF mit den Kreuzen seiner gespeicherten Wahl. */
    public function studentForm(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $row = $this->formRows("u.role = 'student' AND u.id = ?", [(int) $p['id']])[0] ?? null;
        if ($row === null || $row['pdf'] === null) {
            throw new HttpException(404, 'Für dieses Konto liegt keine Kurswahl-PDF vor.');
        }
        try {
            [$bytes] = $this->filledPdf($row);
        } catch (\Throwable $e) {
            error_log(sprintf('[Kurswahl] Formular %s: %s', $row['login'], $e->getMessage()));
            throw new HttpException(422, "Das Formular von {$row['login']} konnte nicht erstellt werden: {$e->getMessage()}");
        }
        AdminLog::add($this->ctx, 'formular', $row['login']);
        header('Content-Type: application/pdf');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: ' . Download::attachment((string) $row['filename']));

        return $bytes;
    }

    /** Wahl eines einzelnen Schülers als CSV (gleiche Spalten wie der Gesamt-Export). */
    public function studentCsv(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $student = $this->studentOr404((int) $p['id']);

        return $this->csvDownload("u.role = 'student' AND u.id = ?", [(int) $student['id']], $student['login'], 'Kurswahl_' . $student['login']);
    }

    /** Filter aus der Anfrage; der ältere Parameter nur=abgegeben entspricht filter=abgegeben */
    public static function input(array $src): array
    {
        $in = Schuelerfilter::params($src);
        if (($src['nur'] ?? '') === 'abgegeben' && !isset($in['filter'])) {
            $in['filter'] = 'abgegeben';
        }

        return $in;
    }

    /**
     * Alle Formulare als 7z-Archiv (gepackt mit 7-Zip): jede Original-PDF mit den Kreuzen der gespeicherten Wahl, unter dem
     * Original-Dateinamen. Ohne gespeicherte Wahl bleibt die PDF unausgefüllt (siehe Hinweise.txt).
     * $lusd: ZIP für die Berliner LUSD, nur ausgefüllte Bögen und keine Hinweise.txt (die LUSD erwartet nur PDFs).
     */
    public function formsArchive(string $where, array $params, string $desc, bool $lusd = false): string
    {
        // LUSD: nur ausgefüllte Bögen. Vorher prüfen, solange die Session noch Meldungen speichern kann
        if ($lusd && array_filter($this->formRows($where . ' AND p.id IS NOT NULL', $params, false),
            static fn (array $r): bool => is_array(json_decode((string) $r['summary'], true)['checks'] ?? null)) === []) {
            $this->ctx->session->flash('error', "Keine ausgefüllten Bögen für den LUSD-Export ({$desc}). Die Schüler müssen ihre Wahl zuerst im Planer speichern (und abgeben).");

            return $this->redirect('/admin#export');
        }
        // Die PDFs einzeln nachladen statt alle auf einmal mit der Liste: halbiert den Speicherbedarf des Exports
        $rows = $this->formRows($where . ' AND p.id IS NOT NULL', $params, false);
        // Jede ausgefüllte PDF sofort in ein temporäres Verzeichnis schreiben: bei vielen hundert Formularen
        // hielte der Export sonst alle gleichzeitig im Speicher (memory_limit)
        $dir = sys_get_temp_dir() . '/kw-export-' . bin2hex(random_bytes(8));
        $tmp = $dir . '.7z';
        if (!mkdir($dir, 0700)) {
            throw new \RuntimeException('Temporäres Verzeichnis für den Export lässt sich nicht anlegen.');
        }
        // Die Session nicht über den ganzen Export sperren (sonst hängen andere Tabs des Admins)
        $this->ctx->session->close();
        $used = [];
        $notes = [];
        try {
            foreach ($rows as $r) {
                $r['pdf'] = $this->ctx->db->fetchValue('SELECT pdf FROM school_pdfs WHERE id = ?', [$r['pdf_id']]);
                try {
                    [$bytes, $note] = $this->filledPdf($r);
                } catch (\Throwable $e) {
                    $notes[] = "{$r['login']}: nicht exportiert – {$e->getMessage()}";
                    continue;
                }
                if ($note !== null) {
                    $notes[] = "{$r['login']}: {$note}";
                    if ($lusd) {
                        // Unausgefüllte Bögen gehören nicht in den LUSD-Import
                        continue;
                    }
                }
                // Nur der Dateiname zählt; Pfadteile und Steuerzeichen gehören nicht ins Archiv
                $name = preg_replace('/[\x00-\x1F\/\\\\]+/', '_', basename(str_replace('\\', '/', (string) $r['filename']))) ?: 'formular.pdf';
                $base = preg_replace('/\.pdf$/i', '', $name);
                for ($i = 2; isset($used[strtolower($name)]) || strtolower($name) === 'hinweise.txt'; $i++) {
                    $name = "{$base}-{$i}.pdf";
                }
                $used[strtolower($name)] = true;
                file_put_contents($dir . '/' . $name, $bytes);
                unset($bytes, $r);
            }
            if ($used === [] && $notes === []) {
                $notes[] = 'Keine Formulare vorhanden.';
            }
            if ($lusd && $used === []) {
                throw new \App\Core\HttpException(422, 'Keiner der Bögen ließ sich ausfüllen. Die Gründe nennt Hinweise.txt im Export „Formulare (7z)“.');
            }
            if ($notes !== [] && !$lusd) {
                file_put_contents($dir . '/Hinweise.txt', "Hinweise zum Export vom " . date('d.m.Y H:i') . " ({$desc})\r\n\r\n" . implode("\r\n", $notes) . "\r\n");
            }
            if ($lusd) {
                $tmp = $dir . '.zip';
                SevenZip::createFromDir($tmp, $dir, 'zip');
                AdminLog::add($this->ctx, 'export', "LUSD-Fachwahlbögen (zip, {$desc}): " . count($used) . ' PDFs' . ($notes !== [] ? ', ' . count($notes) . ' ohne Wahl ausgelassen' : ''));
                header('Content-Type: application/zip');
                header('Content-Length: ' . filesize($tmp));
                header('Content-Disposition: ' . Download::attachment('LUSD_Fachwahlen_' . self::slug($desc) . date('Y-m-d_Hi') . '.zip'));
            } else {
                SevenZip::createFromDir($tmp, $dir);
                AdminLog::add($this->ctx, 'export', "Formulare (7z, {$desc}): " . count($used) . ' PDFs');
                header('Content-Type: application/x-7z-compressed');
                header('Content-Length: ' . filesize($tmp));
                header('Content-Disposition: ' . Download::attachment('Kurswahlformulare_' . self::slug($desc) . date('Y-m-d_Hi') . '.7z'));
            }
            readfile($tmp);
        } finally {
            foreach (glob($dir . '/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
            @unlink($tmp);
        }

        return '';
    }

    /** CSV der Wahlen (Excel-tauglich: UTF-8 mit BOM, Semikolon) als Download */
    public function csvDownload(string $where, array $params, string $desc, ?string $name = null): string
    {
        $count = 0;
        $csv = $this->choicesCsv($where, $params, $count);
        AdminLog::add($this->ctx, 'export', "Wahlen (CSV, {$desc}): {$count} Konten");
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: ' . Download::attachment(rtrim($name ?? 'Kurswahlen_' . self::slug($desc), '_') . '_' . date('Y-m-d_Hi') . '.csv'));

        return $csv;
    }

    /** Teil des Dateinamens aus der Filterbeschreibung, leer für „alle“ */
    private static function slug(string $desc): string
    {
        if ($desc === 'alle') {
            return '';
        }
        $s = trim((string) preg_replace('/[^A-Za-z0-9äöüÄÖÜß.-]+/u', '_', str_replace(['„', '“'], '', $desc)), '_');

        return $s === '' ? '' : mb_substr($s, 0, 60) . '_';
    }

    /** CSV der Wahlen für die Konten, auf die $where passt. */
    private function choicesCsv(string $where, array $params, int &$count = 0): string
    {
        $rows = $this->ctx->db->fetchAll(
            "SELECT u.login, u.display_name, p.name, p.klasse, p.schueler_id, s.updated_at, s.submitted_at, s.summary
             " . Schuelerfilter::FROM . "
             WHERE {$where} ORDER BY p.klasse, u.login",
            $params,
        );
        $count = count($rows);
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        $cols = ['Login', 'Name', 'Klasse', 'Schüler-ID', 'Status', 'Abgegeben am', 'Gespeichert am', 'Offene Fehler', 'Hinweise',
            '1. LK', '2. LK', '3. PF', '4. PF', '5. PK', 'Form 5. PK', 'Kurse', 'Jahreswochenstunden', 'Q1', 'Q2', 'Q3', 'Q4', 'Ersatzwünsche'];
        fputcsv($out, $cols, ';', '"', '');
        $d = static fn (?string $v): string => $v ? date('d.m.Y H:i', (int) strtotime($v)) : '';
        $list = static fn (mixed $v): string => is_array($v) ? implode(', ', array_map('strval', $v)) : '';
        foreach ($rows as $r) {
            $sum = $r['summary'] ? json_decode((string) $r['summary'], true) : null;
            $sum = is_array($sum) ? $sum : [];
            $roles = is_array($sum['roles'] ?? null) ? $sum['roles'] : [];
            $q = is_array($sum['sems'] ?? null) ? $sum['sems'] : [];
            fputcsv($out, array_map(Download::csvCell(...), [
                $r['login'], $r['name'] ?? $r['display_name'], $r['klasse'] ?? '', $r['schueler_id'] ?? '',
                $r['submitted_at'] ? 'abgegeben' : ($r['updated_at'] ? 'gespeichert' : 'keine Wahl'),
                $d($r['submitted_at']), $d($r['updated_at']),
                $sum['errors'] ?? '', $sum['warnings'] ?? '',
                $roles['lk1'] ?? '', $roles['lk2'] ?? '', $roles['pf3'] ?? '', $roles['pf4'] ?? '', $roles['pk5'] ?? '',
                $sum['pkForm'] ?? '', $sum['total'] ?? '', $sum['hours'] ?? '',
                $list($q[0] ?? null), $list($q[1] ?? null), $list($q[2] ?? null), $list($q[3] ?? null),
                implode(', ', array_map(static fn (string $k, mixed $v): string => "{$k} → " . (is_scalar($v) ? $v : ''), array_keys((array) ($sum['ersatz'] ?? [])), (array) ($sum['ersatz'] ?? []))),
            ]), ';', '"', '');
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    /** @return list<array<string, mixed>> */
    private function formRows(string $where, array $params, bool $withPdf = true): array
    {
        $pdf = $withPdf ? 'p.pdf' : 'NULL AS pdf';

        return $this->ctx->db->fetchAll(
            "SELECT u.id, u.login, p.id AS pdf_id, {$pdf}, p.filename, s.summary, s.state
             " . Schuelerfilter::FROM . "
             WHERE {$where} ORDER BY u.login",
            $params,
        );
    }

    /**
     * @param array<string, mixed> $r
     * @return array{string, ?string} PDF-Bytes und ggf. Hinweis
     */
    private function filledPdf(array $r): array
    {
        $sum = $r['summary'] ? json_decode((string) $r['summary'], true) : null;
        if (!is_array($sum) || !is_array($sum['checks'] ?? null)) {
            return [(string) $r['pdf'], $r['state'] ? 'Wahl noch ohne Kurzfassung (Schüler muss den Planer einmal öffnen) – PDF unausgefüllt.' : 'keine Wahl gespeichert – PDF unausgefüllt.'];
        }
        $pk = ($sum['pkField'] ?? '') === 'BLL_0' ? 'BLL_0' : 'Praesentation_0';
        $checks = array_values(array_map('strval', array_filter($sum['checks'], 'is_scalar')));
        $keys = is_array($sum['fieldKeys'] ?? null) ? array_values(array_map('strval', array_filter($sum['fieldKeys'], 'is_scalar'))) : null;
        // Schlüssel gehören nur dann eindeutig zu den Feldnamen, wenn beide Listen gleich lang sind
        if ($keys !== null && count($keys) !== count($checks)) {
            $keys = null;
        }

        return [SchoolPdfPatcher::patch((string) $r['pdf'], $checks, $pk, $keys), null];
    }
}
