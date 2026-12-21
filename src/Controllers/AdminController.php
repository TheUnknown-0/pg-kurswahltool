<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminLog;
use App\Services\Freigabe;
use App\Services\PlanerPage;
use App\Services\Schuelerfilter;

/**
 * Admin-Übersicht: Stand der Schüler, Live-Status, Ansicht einer Wahl und Freischalten.
 * Konten: SchuelerkontenController, PDFs: PdfController, Einstellungen und Protokoll: EinstellungenController.
 */
final class AdminController extends Controller
{
    /** Schüler je Seite in der Übersicht */
    private const PER_PAGE = 100;

    public function index(): string
    {
        // Feedbackkonten haben nur die Feedbackliste
        if (($this->ctx->auth->user()['role'] ?? null) === 'feedback') {
            return $this->redirect('/admin/feedback');
        }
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

    /** Planer mit der Wahl des Schülers, nur lesend. */
    public function viewStudent(array $p): string
    {
        $this->ctx->auth->requireAdmin();

        $student = $this->studentOr404((int) $p['id']);
        AdminLog::add($this->ctx, 'wahl_angesehen', $student['login']);

        return PlanerPage::render($this->ctx, $student, ['adminView' => true]);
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
