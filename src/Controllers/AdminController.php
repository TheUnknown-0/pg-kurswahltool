<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\AdminLog;
use App\Services\Deadline;
use App\Services\Download;
use App\Services\Freigabe;
use App\Services\OeffentlicherBereich;
use App\Services\LoginName;
use App\Services\PlanerPage;
use App\Services\PdfImporter;
use App\Services\Schuelerfilter;
use App\Services\UpdateCheck;
use App\Services\UserImport;

/**
 * Admin-Bereich: PDFs hochladen (Verarbeitung im Hintergrund), Konten importieren,
 * PDFs zuordnen und den Stand der Schüler einsehen.
 */
final class AdminController extends Controller
{
    /** Schüler je Seite in der Übersicht */
    private const PER_PAGE = 100;

    public function index(): string
    {
        $this->ctx->auth->requireAdmin();
        $db = $this->ctx->db;
        $q = trim((string) ($_GET['q'] ?? ''));
        $filter = (string) ($_GET['filter'] ?? '');
        [$where, $params] = Schuelerfilter::where($_GET);
        // Seitenweise: Jede Zeile trägt mehrere Formulare, bei mehreren hundert Konten wird die Seite sonst sehr groß
        $from = Schuelerfilter::FROM;
        $total = (int) $db->fetchValue("SELECT COUNT(*) {$from} WHERE {$where}", $params);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) ($_GET['seite'] ?? 1)));
        $students = $db->fetchAll(
            "SELECT u.id, u.login, u.display_name, u.last_login_at, p.id AS pdf_id, p.name AS pdf_name, p.klasse,
                    p.schueler_id, s.updated_at AS saved_at, s.submitted_at,
                    IF(u.extended_until > NOW(), u.extended_until, NULL) AS extended_until,
                    JSON_VALUE(s.summary, '$.errors') AS errors
             {$from}
             WHERE {$where} ORDER BY u.login LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $params,
        );
        $unassigned = $db->fetchAll(
            'SELECT id, name, klasse, login_key, filename, imported_at FROM school_pdfs WHERE user_id IS NULL AND active = 1 ORDER BY name',
        );

        return $this->ctx->view->render('admin/index', [
            'title' => 'Admin',
            'subtitle' => 'Administration',
            'nav' => 'uebersicht',
            'stats' => $this->stats(),
            'students' => $students,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'unassigned' => $unassigned,
            // Eine gemeinsame Vorschlagsliste für alle Zuordnungsfelder statt einer Auswahlliste je PDF
            'studentOptions' => $unassigned ? $db->fetchAll("SELECT login FROM users WHERE role = 'student' ORDER BY login") : [],
            'log' => $db->fetchAll('SELECT source, filename, status, message, created_at FROM import_log ORDER BY id DESC LIMIT 100'),
            'flashes' => $this->ctx->session->pullFlashes(),
            'q' => $q,
            'filter' => $filter,
            'klasse' => (string) ($_GET['klasse'] ?? ''),
            'jg' => (string) ($_GET['jg'] ?? ''),
            'filterParams' => Schuelerfilter::params($_GET),
            'klassen' => Schuelerfilter::klassen($db),
            'jahrgaengeListe' => Schuelerfilter::jahrgaenge($db),
            'fortschritt' => Schuelerfilter::fortschritt($db),
            // Nach Fristende bietet die Liste eine Nachfrist je Schüler an
            'nachfrist' => Freigabe::fristGesperrt($this->ctx->db),
        ]);
    }

    /** Für die Live-Anzeige im Admin-Bereich (Warteschlange, Worker, Zähler). */
    public function status(): array
    {
        $this->ctx->auth->requireAdmin();

        return ['success' => true] + $this->stats();
    }

    /** Hochgeladene PDFs und Archive (.zip/.7z) landen in der Warteschlange; der Worker liest sie im Hintergrund ein. */
    public function upload(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $files = $_FILES['files'] ?? null;
        if (!is_array($files) || !is_array($files['name'] ?? null)) {
            $this->ctx->session->flash('error', 'Keine Dateien ausgewählt.');

            return $this->redirect('/admin');
        }
        $dir = $this->ctx->config['import']['queue_dir'];
        if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
            throw new \RuntimeException('Warteschlange nicht beschreibbar: ' . $dir);
        }
        $queued = 0;
        $errors = [];
        foreach ($files['name'] as $i => $name) {
            $name = basename((string) $name);
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $errors[] = "{$name}: Upload fehlgeschlagen (Code {$files['error'][$i]}).";
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'zip', '7z'], true)) {
                $errors[] = "{$name}: nur .pdf, .zip und .7z.";
                continue;
            }
            // Eindeutiger Name; der Originalname bleibt für das Protokoll erhalten
            $target = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '--' . preg_replace('/[^\w.\- ]+/u', '_', $name);
            if (!move_uploaded_file((string) $files['tmp_name'][$i], $target . '.part') || !rename($target . '.part', $target)) {
                $errors[] = "{$name}: konnte nicht gespeichert werden.";
                continue;
            }
            $queued++;
        }
        if ($queued > 0) {
            AdminLog::add($this->ctx, 'upload', "{$queued} Datei(en)");
            $this->ctx->session->flash('ok', "{$queued} Datei(en) in der Warteschlange. Der Import läuft im Hintergrund – das Protokoll unten aktualisiert sich.");
        }
        foreach ($errors as $e) {
            $this->ctx->session->flash('error', $e);
        }

        return $this->redirect('/admin');
    }

    public function importUsers(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $file = $_FILES['csv'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->ctx->session->flash('error', 'Keine Datei ausgewählt.');

            return $this->redirect('/admin');
        }
        $updatePasswords = ($_POST['passwoerter'] ?? '') === '1';
        $r = (new UserImport($this->ctx->db))->import((string) file_get_contents((string) $file['tmp_name']), $updatePasswords,
            (new \App\Services\Kontosicherheit($this->ctx->db))->wechselPflicht());
        $matched = (new PdfImporter($this->ctx->db))->rematch();
        AdminLog::add($this->ctx, 'konten_import', "{$r['created']} neu, {$r['updated']} Passwörter neu gesetzt, {$r['skipped']} unverändert, " . count($r['errors']) . ' Fehler');
        $this->ctx->session->flash('ok', "Konten: {$r['created']} neu, {$r['updated']} mit neuem Passwort, {$r['skipped']} schon vorhanden (unverändert). {$matched} PDF(s) neu zugeordnet.");
        foreach (array_slice($r['errors'], 0, 30) as $e) {
            $this->ctx->session->flash('error', $e);
        }
        if (count($r['errors']) > 30) {
            $this->ctx->session->flash('error', '… und ' . (count($r['errors']) - 30) . ' weitere Fehler.');
        }

        return $this->redirect('/admin');
    }

    /** Einzelnes Schülerkonto von Hand anlegen; eine passende PDF wird gleich zugeordnet. */
    public function createUser(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $login = LoginName::normalize((string) ($_POST['login'] ?? ''));
        $pw = (string) ($_POST['password'] ?? '');
        if ($login === '') {
            $login = LoginName::fromName($name);
        }
        $error = match (true) {
            $login === '' => 'Gib einen Namen oder Login an.',
            !preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)?$/', $login) => "Ungültiger Login „{$login}“ (nur a–z, 0–9, Bindestrich, ein Punkt).",
            strlen($pw) < 4 => 'Das Passwort muss mindestens 4 Zeichen haben.',
            $this->ctx->db->fetchValue('SELECT id FROM users WHERE login = ?', [$login]) !== null => "Das Konto {$login} gibt es schon.",
            default => null,
        };
        if ($error !== null) {
            $this->ctx->session->flash('error', $error);

            return $this->redirect('/admin');
        }
        $this->ctx->db->run(
            "INSERT INTO users (login, password_hash, role, display_name, must_change_pw) VALUES (?, ?, 'student', ?, ?)",
            [$login, password_hash($pw, PASSWORD_DEFAULT), mb_substr($name, 0, 160), (int) (new \App\Services\Kontosicherheit($this->ctx->db))->wechselPflicht()],
        );
        $matched = (new PdfImporter($this->ctx->db))->rematch();
        AdminLog::add($this->ctx, 'konto_neu', $login);
        $this->ctx->session->flash('ok', "Konto {$login} angelegt." . ($matched > 0 ? ' Seine Kurswahl-PDF wurde zugeordnet.' : ' Noch keine passende PDF vorhanden.'));

        return $this->redirect('/admin');
    }

    public function setPassword(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $pw = (string) ($_POST['password'] ?? '');
        if (strlen($pw) < 4) {
            $this->ctx->session->flash('error', 'Das Passwort muss mindestens 4 Zeichen haben.');

            return $this->redirect('/admin');
        }
        $this->ctx->db->run("UPDATE users SET password_hash = ?, must_change_pw = ? WHERE id = ? AND role = 'student'",
            [password_hash($pw, PASSWORD_DEFAULT), (int) (new \App\Services\Kontosicherheit($this->ctx->db))->wechselPflicht(), (int) $p['id']]);
        // Wer mit dem alten Passwort noch angemeldet ist, wird abgemeldet
        $this->ctx->auth->endAllSessions((int) $p['id']);
        AdminLog::add($this->ctx, 'passwort', $this->loginOf((int) $p['id']));
        $this->ctx->session->flash('ok', 'Passwort gesetzt.');

        return $this->redirect('/admin');
    }

    public function deleteUser(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        AdminLog::add($this->ctx, 'konto_geloescht', $this->loginOf((int) $p['id']));
        $this->ctx->db->run("DELETE FROM users WHERE id = ? AND role = 'student'", [(int) $p['id']]);
        $this->ctx->session->flash('ok', 'Konto gelöscht. Seine PDF ist jetzt ohne Zuordnung, die gespeicherte Wahl ist gelöscht.');

        return $this->redirect('/admin');
    }

    public function assignPdf(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $userId = (int) ($_POST['user_id'] ?? 0);
        $login = trim((string) ($_POST['login'] ?? ''));
        if ($userId === 0 && $login !== '') {
            $userId = (int) ($this->ctx->db->fetchValue("SELECT id FROM users WHERE login = ? AND role = 'student'", [$login]) ?? 0);
            if ($userId === 0) {
                $this->ctx->session->flash('error', "Kein Schülerkonto mit dem Login {$login}. Bitte den Login prüfen oder das Konto zuerst anlegen.");

                return $this->redirect('/admin');
            }
        }
        if ($userId > 0 && $this->ctx->db->fetchValue("SELECT id FROM users WHERE id = ? AND role = 'student'", [$userId]) === null) {
            $this->ctx->session->flash('error', 'Konto nicht gefunden.');

            return $this->redirect('/admin');
        }
        (new PdfImporter($this->ctx->db))->assign((int) $p['id'], $userId > 0 ? $userId : null);
        AdminLog::add($this->ctx, 'pdf_zugeordnet', 'PDF ' . (int) $p['id'] . ' → ' . ($userId > 0 ? $this->loginOf($userId) : 'ohne Konto'));
        $this->ctx->session->flash('ok', $userId > 0 ? 'PDF zugeordnet.' : 'Zuordnung gelöst.');

        return $this->redirect('/admin');
    }

    public function deletePdf(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $name = (string) $this->ctx->db->fetchValue('SELECT name FROM school_pdfs WHERE id = ?', [(int) $p['id']]);
        AdminLog::add($this->ctx, 'pdf_geloescht', $name);
        $this->ctx->db->run('DELETE FROM school_pdfs WHERE id = ?', [(int) $p['id']]);
        $this->ctx->session->flash('ok', 'PDF gelöscht.');

        return $this->redirect('/admin');
    }

    public function downloadPdf(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $row = $this->ctx->db->fetchOne('SELECT pdf, filename FROM school_pdfs WHERE id = ?', [(int) $p['id']]);
        if ($row === null) {
            throw new HttpException(404);
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . Download::attachment((string) $row['filename']));

        return (string) $row['pdf'];
    }

    public function saveSettings(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $raw = trim((string) ($_POST['deadline'] ?? ''));
        $mode = (string) ($_POST['mode'] ?? 'readonly');
        $deadline = null;
        if ($raw !== '') {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $raw);
            if ($dt === false) {
                $this->ctx->session->flash('error', 'Ungültiges Datum.');

                return $this->redirect('/admin/einstellungen');
            }
            $deadline = $dt->format('Y-m-d H:i:00');
        }
        if (!isset(Deadline::MODES[$mode])) {
            throw new HttpException(400);
        }
        (new Deadline($this->ctx->db))->save($deadline, $mode);
        AdminLog::add($this->ctx, 'frist', ($deadline ?? 'keine') . ", {$mode}");
        $this->ctx->session->flash('ok', $deadline === null ? 'Abgabefrist entfernt.' : 'Abgabefrist gespeichert: ' . date('d.m.Y H:i', (int) strtotime($deadline)) . ' Uhr.');

        return $this->redirect('/admin/einstellungen');
    }

    /** Öffentlichen Bereich (Startseite, Leitfaden, Kursangebot, Termine, Planer zum Ausprobieren) öffnen oder schließen. */
    public function saveDatenschutz(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $impressum = trim((string) ($_POST['impressum'] ?? ''));
        if (!\App\Services\Datenschutz::validUrl($impressum)) {
            $this->ctx->session->flash('error', 'Der Impressum-Link muss mit http:// oder https:// beginnen.');

            return $this->redirect('/admin/einstellungen#datenschutz');
        }
        (new \App\Services\Datenschutz($this->ctx->db))->save((string) ($_POST['verantwortlich'] ?? ''), $impressum);
        AdminLog::add($this->ctx, 'datenschutz', 'Angaben zur Datenschutzseite');
        $this->ctx->session->flash('ok', 'Angaben für die Datenschutzseite gespeichert.');

        return $this->redirect('/admin/einstellungen#datenschutz');
    }

    public function saveOeffentlich(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $open = ($_POST['oeffentlich'] ?? '') === '1';
        (new OeffentlicherBereich($this->ctx->db))->setOpen($open);
        AdminLog::add($this->ctx, 'oeffentlicher_bereich', $open ? 'offen' : 'nur angemeldet');
        $this->ctx->session->flash('ok', $open ? 'Der öffentliche Bereich ist jetzt ohne Anmeldung erreichbar.' : 'Der öffentliche Bereich ist jetzt nur nach Anmeldung erreichbar.');

        return $this->redirect('/admin/einstellungen#oeffentlich');
    }

    /** Planer mit der Wahl des Schülers, nur lesend. */
    public function viewStudent(array $p): string
    {
        $this->ctx->auth->requireAdmin();

        $student = $this->studentOr404((int) $p['id']);
        AdminLog::add($this->ctx, 'wahl_angesehen', $student['login']);

        return PlanerPage::render($this->ctx, $student, ['adminView' => true]);
    }

    /** Original-PDF des Schülers (Vorlage für den Planer in der Admin-Ansicht). */
    public function studentPdf(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $row = $this->ctx->db->fetchOne('SELECT pdf FROM school_pdfs WHERE user_id = ? AND active = 1', [(int) $p['id']]);
        if ($row === null) {
            throw new HttpException(404, 'Für dieses Konto liegt keine Kurswahl-PDF vor.');
        }
        header('Content-Type: application/pdf');
        header('Cache-Control: private, no-store');

        return (string) $row['pdf'];
    }

    public function unlock(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $id = (int) $p['id'];
        $this->studentOr404($id);
        \App\Services\Jahrgangsarchiv::assertOffen($this->ctx->db, $id);
        $ts = null;
        if (Freigabe::fristGesperrt($this->ctx->db)) {
            $ts = Freigabe::bis((string) ($_POST['bis'] ?? ''));
            if ($ts === false) {
                $this->ctx->session->flash('error', 'Das Datum der Nachfrist ist ungültig.');

                return $this->redirect('/admin');
            }
        }
        $msg = Freigabe::apply($this->ctx->db, $id, (string) $this->ctx->auth->user()['login'], $ts);
        AdminLog::add($this->ctx, 'freigeschaltet', $this->loginOf($id) . ': ' . $msg);
        $this->ctx->session->flash('ok', $msg);

        return $this->redirect('/admin');
    }

    /** Einstellungen: Abgabefrist */
    public function settings(): string
    {
        $this->ctx->auth->requireAdmin();

        return $this->ctx->view->render('admin/einstellungen', [
            'title' => 'Einstellungen', 'subtitle' => 'Administration', 'nav' => 'einstellungen',
            'flashes' => $this->ctx->session->pullFlashes(),
            'deadline' => (new Deadline($this->ctx->db))->settings(),
            'deadlineModes' => Deadline::MODES,
            'oeffentlich' => (new OeffentlicherBereich($this->ctx->db))->isOpen(),
            'datenschutz' => (new \App\Services\Datenschutz($this->ctx->db))->settings(),
            'vorfuehrkonten' => VorfuehrungController::konten($this->ctx->db),
            'adminKonten' => AdminKontenController::konten($this->ctx->db),
            'wechselPflicht' => (new \App\Services\Kontosicherheit($this->ctx->db))->wechselPflicht(),
            'idleMinutes' => (int) $this->ctx->config['app']['idle_minutes'],
            'jahrgaenge' => \App\Services\Jahrgaenge::all($this->ctx->db),
            'termine' => (new \App\Services\Termine($this->ctx->db))->all(),
        ]);
    }

    /** Protokoll der Admin-Aktionen */
    public function log(): string
    {
        $this->ctx->auth->requireAdmin();

        return $this->ctx->view->render('admin/protokoll', [
            'title' => 'Protokoll', 'subtitle' => 'Administration', 'nav' => 'protokoll',
            'rows' => $this->ctx->db->fetchAll('SELECT admin_login, action, details, ip_address, created_at FROM admin_log ORDER BY id DESC LIMIT 500'),
        ]);
    }

    /** Update-Prüfung von Hand (Knopf im Changelog) */
    public function updateCheck(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $u = (new UpdateCheck($this->ctx->db, $this->ctx->config['update']))->run(UpdateCheck::MANUAL_MIN_AGE);
        if ($u['skipped'] === 'kuerzlich') {
            $this->ctx->session->flash('ok', 'Gerade eben erst geprüft – bitte in einer Minute erneut versuchen.');
        } elseif ($u['skipped'] === 'gesperrt') {
            $this->ctx->session->flash('error', 'GitHub begrenzt gerade die Abfragen. Nächster Versuch ab ' . date('d.m.Y H:i', $u['blocked_until']) . '.');
        } elseif (!$u['enabled']) {
            $this->ctx->session->flash('error', 'Die Update-Prüfung ist abgeschaltet (UPDATE_CHECK=0).');
        } elseif (!$u['ok']) {
            $this->ctx->session->flash('error', 'Update-Prüfung fehlgeschlagen: ' . $u['error']);
        } elseif (!$u['available']) {
            $this->ctx->session->flash('ok', "Version {$u['current']} ist aktuell.");
        }

        return $this->redirect('/admin#changelog');
    }

    private function loginOf(int $id): string
    {
        return (string) ($this->ctx->db->fetchValue('SELECT login FROM users WHERE id = ?', [$id]) ?? "#{$id}");
    }

    /** @return array<string, mixed> */
    private function stats(): array
    {
        $db = $this->ctx->db;
        $queue = glob($this->ctx->config['import']['queue_dir'] . '/*') ?: [];
        $folder = glob($this->ctx->config['import']['folder'] . '/*.{pdf,PDF,zip,ZIP,7z,7Z}', GLOB_BRACE) ?: [];
        $beat = $db->fetchValue("SELECT updated_at FROM settings WHERE name = 'worker_heartbeat'");

        return [
            'students' => (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE role = 'student'"),
            'with_pdf' => (int) $db->fetchValue("SELECT COUNT(DISTINCT user_id) FROM school_pdfs WHERE user_id IS NOT NULL AND active = 1"),
            'unassigned' => (int) $db->fetchValue('SELECT COUNT(*) FROM school_pdfs WHERE user_id IS NULL AND active = 1'),
            'saved' => (int) $db->fetchValue('SELECT COUNT(*) FROM selections'),
            'submitted' => (int) $db->fetchValue('SELECT COUNT(*) FROM selections WHERE submitted_at IS NOT NULL'),
            'queue' => count(array_filter($queue, static fn (string $f): bool => !str_ends_with($f, '.part'))),
            'folder' => count($folder),
            'worker_seen' => $beat,
            'worker_ok' => $beat !== null && strtotime((string) $beat) > time() - 3 * max(15, (int) $this->ctx->config['import']['interval_seconds']),
            'last_log_id' => (int) $db->fetchValue('SELECT COALESCE(MAX(id), 0) FROM import_log'),
        ];
    }
}
