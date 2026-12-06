<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\AdminLog;
use App\Services\Bestaetigung;
use App\Services\PlanerPage;
use App\Services\Verlauf;
use App\Services\Wahlspeicher;

/**
 * Admin: Wahl eines Schülers bearbeiten, ihren Verlauf ansehen, Abgabebestätigungen herunterladen
 * und alle gespeicherten Wahlen mit den aktuellen Regeln neu prüfen.
 */
final class WahlController extends Controller
{
    /** Planer mit der Wahl des Schülers zum Bearbeiten; jede Änderung landet im Verlauf. */
    public function edit(array $p): string
    {
        $this->ctx->auth->requireWriter();
        $student = $this->studentOr404((int) $p['id']);
        \App\Services\Jahrgangsarchiv::assertOffen($this->ctx->db, (int) $student['id']);

        return PlanerPage::render($this->ctx, $student, ['adminView' => true, 'adminEdit' => true]);
    }

    public function save(array $p): array
    {
        $admin = $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $student = $this->studentOr404((int) $p['id']);
        \App\Services\Jahrgangsarchiv::assertOffen($this->ctx->db, (int) $student['id']);
        $res = Wahlspeicher::save($this->ctx->db, (int) $student['id'], Wahlspeicher::readBody());
        if ($res['success'] === true && (new Verlauf($this->ctx->db))->admin((int) $student['id'], (string) $admin['login'])) {
            AdminLog::add($this->ctx, 'wahl_geaendert', $student['login']);
        }

        return $res;
    }

    public function history(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $student = $this->studentOr404((int) $p['id']);
        $sel = $this->ctx->db->fetchOne('SELECT version, updated_at, submitted_at FROM selections WHERE user_id = ?', [(int) $student['id']]);

        return $this->ctx->view->render('admin/verlauf', [
            'title' => 'Verlauf ' . $student['login'], 'subtitle' => 'Administration', 'nav' => 'uebersicht',
            'student' => $student,
            'name' => $this->ctx->db->fetchValue('SELECT name FROM school_pdfs WHERE user_id = ? AND active = 1', [(int) $student['id']]),
            'sel' => $sel,
            'rows' => (new Verlauf($this->ctx->db))->forUser((int) $student['id']),
        ]);
    }

    public function receipt(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $student = $this->studentOr404((int) $p['id']);
        $entry = (new Verlauf($this->ctx->db))->entry((int) $student['id'], (int) ($_GET['eintrag'] ?? 0));
        if ($entry === null || $entry['event'] !== 'abgabe') {
            throw new HttpException(404, 'Diese Abgabe gibt es nicht.');
        }
        AdminLog::add($this->ctx, 'export', 'Abgabebestätigung: ' . $student['login']);
        header('Content-Type: application/pdf');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: attachment; filename="Kurswahl-Bestaetigung_' . $student['login'] . '_' . $entry['code'] . '.pdf"');

        return Bestaetigung::pdf($this->ctx->db, $entry);
    }

    /* ---- Alle Wahlen neu prüfen ----
       Die Regeln stecken im Planer (JavaScript). Die Prüfseite lädt deshalb jede Wahl nacheinander unsichtbar in den
       Planer, lässt ihn die Kurzfassung neu berechnen und speichert nur diese; die Wahl selbst bleibt unverändert. */

    public function recheckPage(): string
    {
        $this->ctx->auth->requireWriter();

        return $this->ctx->view->render('admin/pruefen', [
            'title' => 'Wahlen neu prüfen', 'subtitle' => 'Administration', 'nav' => 'uebersicht',
            'count' => (int) $this->ctx->db->fetchValue("SELECT COUNT(*) FROM selections s JOIN users u ON u.id = s.user_id WHERE u.role = 'student'"),
        ]);
    }

    public function recheckList(): array
    {
        $this->ctx->auth->requireAdmin();
        // Archivierte Jahrgänge sind eingefroren und werden nicht neu geprüft
        [$offen, $params] = \App\Services\Jahrgangsarchiv::nichtArchiviertSql($this->ctx->db);
        $rows = $this->ctx->db->fetchAll(
            "SELECT u.id, u.login, s.version, JSON_VALUE(s.summary, '$.errors') AS errors
             FROM selections s JOIN users u ON u.id = s.user_id WHERE u.role = 'student' AND {$offen} ORDER BY u.login",
            $params,
        );

        return ['success' => true, 'students' => array_map(static fn (array $r): array => [
            'id' => (int) $r['id'], 'login' => $r['login'], 'version' => (int) $r['version'],
            'errors' => $r['errors'] === null ? null : (int) $r['errors'],
        ], $rows)];
    }

    /** Planer einer Wahl für die Prüfseite (unsichtbarer Rahmen derselben Seite) */
    public function recheckFrame(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $student = $this->studentOr404((int) $p['id']);
        $html = PlanerPage::render($this->ctx, $student, ['adminView' => true, 'recheck' => true]);
        // Nur diese Seite darf in einem Rahmen der eigenen Anwendung erscheinen
        header('X-Frame-Options: SAMEORIGIN');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'wasm-unsafe-eval'; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");

        return $html;
    }

    public function recheckSave(array $p): array
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $body = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($body) || !is_array($body['summary'] ?? null) || !is_int($body['version'] ?? null)) {
            throw new HttpException(400);
        }
        $summary = json_encode($body['summary'], JSON_UNESCAPED_UNICODE);
        if (strlen((string) $summary) > Wahlspeicher::MAX_STATE_BYTES) {
            throw new HttpException(400);
        }
        // Nur, wenn seitdem niemand gespeichert hat; der Zeitpunkt der letzten Speicherung bleibt erhalten
        $n = $this->ctx->db->run(
            'UPDATE selections SET summary = ?, updated_at = updated_at WHERE user_id = ? AND version = ?',
            [$summary, (int) $p['id'], $body['version']],
        )->rowCount();

        return ['success' => true, 'updated' => $n > 0];
    }

    public function recheckDone(): array
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $b = json_decode((string) file_get_contents('php://input'), true);
        $b = is_array($b) ? $b : [];
        AdminLog::add($this->ctx, 'neu_geprueft', sprintf('%d Wahlen geprüft, %d mit geändertem Ergebnis, %d nicht prüfbar',
            (int) ($b['checked'] ?? 0), (int) ($b['changed'] ?? 0), (int) ($b['failed'] ?? 0)));

        return ['success' => true];
    }

}
