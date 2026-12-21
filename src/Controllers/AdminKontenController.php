<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminLog;
use App\Services\LoginName;
use App\Services\Passwortregeln;

/**
 * Weitere Konten für den Admin-Bereich: Vollzugriff (admin) oder nur lesen (leser), z. B. für Koordination
 * und Klassenleitungen, dazu Konten nur für das Feedback (feedback), die sonst nichts im Admin-Bereich sehen. Ein hier gesetztes Passwort gilt wie ein selbst gewähltes 100 Tage (siehe Passwortablauf).
 */
final class AdminKontenController extends Controller
{
    public const ROLLEN = ['admin' => 'Vollzugriff', 'leser' => 'nur lesen', 'feedback' => 'nur Feedback'];

    /** @return list<array<string, mixed>> */
    public static function konten(\App\Core\Database $db): array
    {
        return $db->fetchAll("SELECT id, login, role, display_name, last_login_at, pw_changed_at FROM users WHERE role IN ('admin', 'leser', 'feedback') ORDER BY role, login");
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
            mb_strlen($pw) < 10 => 'Das Passwort muss mindestens 10 Zeichen haben.',
            default => null,
        };
        if ($error !== null) {
            $this->ctx->session->flash('error', $error);

            return $this->redirect('/admin/einstellungen#admins');
        }
        $this->ctx->db->run(
            'INSERT INTO users (login, password_hash, role, display_name, pw_changed_at) VALUES (?, ?, ?, ?, NOW())',
            [$login, password_hash($pw, PASSWORD_DEFAULT), $role, mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 160)],
        );
        AdminLog::add($this->ctx, 'admin_konto', "{$login} angelegt (" . self::ROLLEN[$role] . ')');
        $this->ctx->session->flash('ok', "Konto {$login} angelegt (" . self::ROLLEN[$role] . ').');

        return $this->redirect('/admin/einstellungen#admins');
    }

    public function password(array $p): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $u = $this->konto((int) $p['id']);
        $pw = (string) ($_POST['password'] ?? '');
        if (mb_strlen($pw) < 10) {
            $this->ctx->session->flash('error', 'Das Passwort muss mindestens 10 Zeichen haben.');

            return $this->redirect('/admin/einstellungen#admins');
        }
        $this->ctx->db->run('UPDATE users SET password_hash = ?, pw_changed_at = NOW() WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        $this->ctx->auth->endAllSessions((int) $u['id']);
        AdminLog::add($this->ctx, 'admin_konto', "{$u['login']}: Passwort zurückgesetzt");
        $this->ctx->session->flash('ok', "Passwort von {$u['login']} gesetzt. Das Konto ist auf allen Geräten abgemeldet.");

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
            $this->ctx->db->run("DELETE FROM users WHERE id = ? AND role IN ('admin', 'leser', 'feedback')", [$u['id']]);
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
        $u = $this->ctx->db->fetchOne("SELECT id, login FROM users WHERE id = ? AND role IN ('admin', 'leser', 'feedback', 'student')", [(int) $p['id']]);
        if ($u === null) {
            $this->ctx->session->flash('error', 'Konto nicht gefunden.');

            return $this->redirect('/admin');
        }
        $this->ctx->auth->endAllSessions((int) $u['id']);
        AdminLog::add($this->ctx, 'sitzungen_beendet', $u['login']);
        $this->ctx->session->flash('ok', "{$u['login']} ist auf allen Geräten abgemeldet.");

        return $this->redirect((string) ($_POST['zurueck'] ?? '') === 'admins' ? '/admin/einstellungen#admins' : '/admin');
    }

    /** @return array<string, mixed> */
    private function konto(int $id): array
    {
        $u = $this->ctx->db->fetchOne("SELECT id, login, role FROM users WHERE id = ? AND role IN ('admin', 'leser', 'feedback')", [$id]);
        if ($u === null) {
            throw new \App\Core\HttpException(404, 'Konto nicht gefunden.');
        }

        return $u;
    }
}
