<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminLog;
use App\Services\LoginName;
use App\Services\PdfImporter;
use App\Services\UserImport;

/**
 * Schülerkonten: einzeln anlegen, aus einer CSV-Liste importieren, Passwort setzen und löschen.
 */
final class SchuelerkontenController extends Controller
{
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
}
