<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminLog;
use App\Services\Kontosicherheit;
use App\Services\LoginName;
use App\Services\Passwortregeln;

/**
 * Weitere Konten für den Admin-Bereich: Vollzugriff (admin) oder nur lesen (leser), z. B. für Koordination
 * und Klassenleitungen. Neue Konten und zurückgesetzte Passwörter müssen beim ersten Anmelden geändert werden.
 */
final class AdminKontenController extends Controller
{
    public const ROLLEN = ['admin' => 'Vollzugriff', 'leser' => 'nur lesen'];

    /** @return list<array<string, mixed>> */
    public static function konten(\App\Core\Database $db): array
    {
        return $db->fetchAll("SELECT id, login, role, display_name, last_login_at, must_change_pw FROM users WHERE role IN ('admin', 'leser') ORDER BY role, login");
    }

    public function create(): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $login = LoginName::normalize((string) ($_POST['login'] ?? ''));
        $role = (string) ($_POST['rolle'] ?? 'leser');
        $pw = (string) ($_POST['password'] ?? '');
        $error = match (true) {
            !isset(self::ROLLEN[$role]) => 'Unbekannte Rolle.',
            !preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)?$/', $login) => 'Login bitte nur aus a–z, 0–9, Bindestrich und höchstens einem Punkt.',
            $this->ctx->db->fetchValue('SELECT id FROM users WHERE login = ?', [$login]) !== null => "Den Login {$login} gibt es schon.",
            mb_strlen($pw) < 10 => 'Das Startpasswort muss mindestens 10 Zeichen haben (es wird beim ersten Anmelden geändert).',
            default => null,
        };
        if ($error !== null) {
            $this->ctx->session->flash('error', $error);

            return $this->redirect('/admin/einstellungen#admins');
        }
        $this->ctx->db->run(
            'INSERT INTO users (login, password_hash, role, display_name, must_change_pw) VALUES (?, ?, ?, ?, 1)',
            [$login, password_hash($pw, PASSWORD_DEFAULT), $role, mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 160)],
        );
        AdminLog::add($this->ctx, 'admin_konto', "{$login} angelegt (" . self::ROLLEN[$role] . ')');
        $this->ctx->session->flash('ok', "Konto {$login} angelegt (" . self::ROLLEN[$role] . '). Beim ersten Anmelden muss ein eigenes Passwort gewählt werden.');

        return $this->redirect('/admin/einstellungen#admins');
    }

    public function password(array $p): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $u = $this->konto((int) $p['id']);
        $pw = (string) ($_POST['password'] ?? '');
        if (mb_strlen($pw) < 10) {
            $this->ctx->session->flash('error', 'Das Startpasswort muss mindestens 10 Zeichen haben.');

            return $this->redirect('/admin/einstellungen#admins');
        }
        $this->ctx->db->run('UPDATE users SET password_hash = ?, must_change_pw = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        $this->ctx->auth->endAllSessions((int) $u['id']);
        AdminLog::add($this->ctx, 'admin_konto', "{$u['login']}: Passwort zurückgesetzt");
        $this->ctx->session->flash('ok', "Passwort von {$u['login']} gesetzt. Es muss beim nächsten Anmelden geändert werden.");

        return $this->redirect('/admin/einstellungen#admins');
    }

    public function delete(array $p): string
    {
        $me = $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $u = $this->konto((int) $p['id']);
        $admins = (int) $this->ctx->db->fetchValue("SELECT COUNT(*) FROM users WHERE role = 'admin'");
        if ((int) $u['id'] === (int) $me['id']) {
            $this->ctx->session->flash('error', 'Das eigene Konto lässt sich nicht löschen.');
        } elseif ($u['role'] === 'admin' && $admins <= 1) {
            $this->ctx->session->flash('error', 'Das letzte Konto mit Vollzugriff lässt sich nicht löschen.');
        } else {
            $this->ctx->db->run("DELETE FROM users WHERE id = ? AND role IN ('admin', 'leser')", [$u['id']]);
            AdminLog::add($this->ctx, 'admin_konto', "{$u['login']} gelöscht");
            $this->ctx->session->flash('ok', "Konto {$u['login']} gelöscht.");
        }

        return $this->redirect('/admin/einstellungen#admins');
    }

    /** Sitzungen eines Kontos beenden (z. B. Gerät verloren) */
    public function endSessions(array $p): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $u = $this->ctx->db->fetchOne("SELECT id, login FROM users WHERE id = ? AND role IN ('admin', 'leser', 'student')", [(int) $p['id']]);
        if ($u === null) {
            $this->ctx->session->flash('error', 'Konto nicht gefunden.');

            return $this->redirect('/admin');
        }
        $this->ctx->auth->endAllSessions((int) $u['id']);
        AdminLog::add($this->ctx, 'sitzungen_beendet', $u['login']);
        $this->ctx->session->flash('ok', "{$u['login']} ist auf allen Geräten abgemeldet.");

        return $this->redirect((string) ($_POST['zurueck'] ?? '') === 'admins' ? '/admin/einstellungen#admins' : '/admin');
    }

    /** Einstellung „Passwortwechsel beim ersten Anmelden“ für Schülerkonten */
    public function saveSecurity(): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $on = ($_POST['wechsel'] ?? '') === '1';
        (new Kontosicherheit($this->ctx->db))->setWechselPflicht($on);
        AdminLog::add($this->ctx, 'konten_sicherheit', 'Passwortwechsel beim ersten Anmelden: ' . ($on ? 'ja' : 'nein'));
        $this->ctx->session->flash('ok', $on
            ? 'Schüler müssen ein von der Schule vergebenes Passwort ab jetzt beim ersten Anmelden ändern (gilt für neu gesetzte Passwörter).'
            : 'Schüler müssen vergebene Passwörter nicht mehr ändern.');

        return $this->redirect('/admin/einstellungen#sicherheit');
    }

    /** @return array<string, mixed> */
    private function konto(int $id): array
    {
        $u = $this->ctx->db->fetchOne("SELECT id, login, role FROM users WHERE id = ? AND role IN ('admin', 'leser')", [$id]);
        if ($u === null) {
            throw new \App\Core\HttpException(404, 'Konto nicht gefunden.');
        }

        return $u;
    }
}
