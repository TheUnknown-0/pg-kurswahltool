<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\AdminLog;
use App\Services\Download;
use App\Services\PdfImporter;

/**
 * Kurswahl-PDFs des Schulservers: hochladen (Verarbeitung im Hintergrund), Konten zuordnen, löschen und herunterladen.
 */
final class PdfController extends Controller
{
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
}
