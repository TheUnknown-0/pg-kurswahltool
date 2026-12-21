<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\Bestaetigung;
use App\Services\Deadline;
use App\Services\PlanerPage;
use App\Services\Verlauf;
use App\Services\Wahlspeicher;

/**
 * Planer für Schüler: liefert die Seite mit den Startdaten aus, die eigene Schul-PDF und
 * speichert die aktuelle Wahl.
 */
final class PlanerController extends Controller
{
    public function index(): string
    {
        $user = $this->ctx->auth->require();
        if (in_array($user['role'], \App\Core\Auth::KONTEN, true)) {
            return $this->redirect(\App\Core\Auth::home((string) $user['role']));
        }
        if ((new Deadline($this->ctx->db))->loginBlocked((int) $user['id'])) {
            $this->ctx->auth->logout();
            throw new HttpException(403, 'Die Abgabefrist ist abgelaufen. Die Anmeldung ist geschlossen.');
        }

        return PlanerPage::render($this->ctx, $user);
    }

    /** Die eigene, aktive Schul-PDF (Vorlage für das Formular mit Kreuzen). */
    public function pdf(): string
    {
        $user = $this->ctx->auth->require();
        $row = $this->ctx->db->fetchOne(
            'SELECT pdf, filename, sha256 FROM school_pdfs WHERE user_id = ? AND active = 1',
            [$user['id']],
        );
        if ($row === null) {
            throw new HttpException(404, 'Für dein Konto liegt keine Kurswahl-PDF vor.');
        }
        header('Content-Type: application/pdf');
        header('Cache-Control: private, no-store');
        header('X-Content-SHA256: ' . $row['sha256']);

        return (string) $row['pdf'];
    }

    /**
     * Speichert die Wahl. Mit „version“ wird erkannt, ob in der Zwischenzeit ein anderes
     * Gerät gespeichert hat; dann antwortet der Server mit 409 und dem aktuellen Stand.
     */
    public function saveState(): array
    {
        $user = $this->ctx->auth->require();
        $this->verifyCsrf();
        if (!in_array($user['role'], ['student', 'demo'], true)) {
            throw new HttpException(403);
        }
        $body = Wahlspeicher::readBody();
        $this->assertUnlocked((int) $user['id']);

        return Wahlspeicher::save($this->ctx->db, (int) $user['id'], $body);
    }

    /** Wahl verbindlich abgeben – danach gesperrt, bis der Admin freischaltet. */
    public function submit(): array
    {
        $user = $this->ctx->auth->require();
        $this->verifyCsrf();
        if (!in_array($user['role'], ['student', 'demo'], true)) {
            throw new HttpException(403);
        }
        $this->assertUnlocked((int) $user['id']);
        $body = json_decode((string) file_get_contents('php://input'), true);
        // In einem Schritt prüfen und abgeben: Ein Speichern aus einem anderen Tab zwischen Prüfung und Abgabe
        // würde sonst eine Wahl abgeben, die der Schüler so nicht gesehen hat
        $done = $this->ctx->db->run(
            'UPDATE selections SET submitted_at = NOW() WHERE user_id = ? AND version = ? AND submitted_at IS NULL',
            [$user['id'], (int) ($body['version'] ?? -1)],
        )->rowCount();
        if ($done !== 1) {
            $cur = $this->ctx->db->fetchOne('SELECT version, submitted_at FROM selections WHERE user_id = ?', [$user['id']]);
            if ($cur === null) {
                throw new HttpException(400, 'Es ist noch keine Wahl gespeichert.');
            }
            if ($cur['submitted_at'] !== null) {
                throw new HttpException(423, 'Deine Wahl ist bereits abgegeben.');
            }
            throw new HttpException(409, 'Deine Wahl wurde inzwischen geändert. Bitte lade die Seite neu und gib dann ab.');
        }

        $code = (new Verlauf($this->ctx->db))->abgabe((int) $user['id'], (string) $user['login']);

        return ['success' => true, 'code' => $code,
            'submittedAt' => $this->ctx->db->fetchValue('SELECT submitted_at FROM selections WHERE user_id = ?', [$user['id']])];
    }

    /** Hinweise der Schule wurden im Planer angezeigt */
    public function hinweiseGelesen(): array
    {
        $user = $this->ctx->auth->require();
        $this->verifyCsrf();
        $body = json_decode((string) file_get_contents('php://input'), true);
        $ids = array_slice(array_values(array_filter(array_map('intval', (array) ($body['ids'] ?? [])))), 0, 100);
        if ($ids !== []) {
            $this->ctx->db->run('UPDATE hinweise SET gelesen_at = NOW() WHERE gelesen_at IS NULL AND user_id = ? AND id IN ('
                . implode(',', $ids) . ')', [$user['id']]);
        }

        return ['success' => true];
    }

    /** Bestätigung der eigenen, zuletzt abgegebenen Wahl als PDF */
    public function bestaetigung(): string
    {
        $user = $this->ctx->auth->require();
        $entry = (new Verlauf($this->ctx->db))->letzteAbgabe((int) $user['id']);
        if ($entry === null || $this->ctx->db->fetchValue('SELECT submitted_at FROM selections WHERE user_id = ?', [$user['id']]) === null) {
            throw new HttpException(404, 'Deine Wahl ist noch nicht abgegeben.');
        }
        header('Content-Type: application/pdf');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: attachment; filename="Kurswahl-Bestaetigung_' . preg_replace('/[^a-z0-9.-]/', '', (string) $user['login']) . '.pdf"');

        return Bestaetigung::pdf($this->ctx->db, $entry);
    }

    private function assertUnlocked(int $userId): void
    {
        $lock = (new Deadline($this->ctx->db))->stateFor($userId);
        if ($lock['archived'] !== null) {
            throw new HttpException(423, "{$lock['archived']} ist archiviert. Deine Wahl kann nur noch angesehen werden.");
        }
        if ($lock['locked']) {
            throw new HttpException(423, $lock['submittedAt'] !== null
                ? 'Deine Wahl ist abgegeben. Änderungen sind erst nach Freischaltung durch die Schule möglich.'
                : 'Die Abgabefrist ist abgelaufen. Änderungen sind nicht mehr möglich.');
        }
    }
}
