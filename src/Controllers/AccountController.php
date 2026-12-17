<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\AdminLog;
use App\Services\Passwortablauf;
use App\Services\Passwortregeln;

/**
 * Eigenes Konto: Passwort ändern und alle anderen Sitzungen beenden. Für Admin- und Lesekonten auch der
 * vorgeschriebene Wechsel, wenn das Passwort abgelaufen ist oder noch das Startpasswort aus der .env gilt.
 */
final class AccountController extends Controller
{
    public function passwordForm(): string
    {
        $user = $this->ctx->auth->require();

        return $this->page($user, null);
    }

    public function savePassword(): string
    {
        $user = $this->ctx->auth->require();
        $this->verifyCsrf();
        $current = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $hash = (string) $this->ctx->db->fetchValue('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        $name = (string) ($this->ctx->db->fetchValue('SELECT name FROM school_pdfs WHERE user_id = ? AND active = 1', [$user['id']]) ?? $user['display_name']);
        $error = match (true) {
            !password_verify($current, $hash) => 'Das bisherige Passwort stimmt nicht.',
            $new !== (string) ($_POST['confirm'] ?? '') => 'Die beiden neuen Passwörter stimmen nicht überein.',
            $new === $current => 'Das neue Passwort muss sich vom bisherigen unterscheiden.',
            $this->istStartpasswort($user, $new) => 'Das Startpasswort aus der Serverkonfiguration (.env) kann nicht als eigenes Passwort verwendet werden.',
            default => Passwortregeln::check($new, (string) $user['login'], (string) $user['role'], $name),
        };
        if ($error !== null) {
            return $this->page($user, $error);
        }
        $this->ctx->db->run('UPDATE users SET password_hash = ?, pw_changed_at = NOW() WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        // Wer das alte Passwort kannte, ist danach überall abgemeldet
        $this->ctx->auth->endOtherSessions((int) $user['id']);
        $this->ctx->auth->passwordChanged();
        if (in_array($user['role'], Auth::STAFF, true)) {
            AdminLog::add($this->ctx, 'eigenes_passwort');
        }
        $this->ctx->session->flash('ok', 'Dein Passwort wurde geändert. Auf anderen Geräten bist du jetzt abgemeldet.');

        return $this->redirect(in_array($user['role'], Auth::STAFF, true) ? '/admin' : '/planer');
    }

    /** Auf allen anderen Geräten abmelden */
    public function endSessions(): string
    {
        $user = $this->ctx->auth->require();
        $this->verifyCsrf();
        $this->ctx->auth->endOtherSessions((int) $user['id']);
        if (in_array($user['role'], Auth::STAFF, true)) {
            AdminLog::add($this->ctx, 'sitzungen_beendet', 'eigene');
        }
        $this->ctx->session->flash('ok', 'Du bist jetzt auf allen anderen Geräten abgemeldet.');

        return $this->redirect('/passwort');
    }

    /** Admin-Konten dürfen das Startpasswort aus der .env nicht wieder als eigenes Passwort wählen. */
    private function istStartpasswort(array $user, string $new): bool
    {
        $start = (string) getenv('ADMIN_PASSWORD');

        return $user['role'] === 'admin' && $start !== '' && hash_equals($start, $new);
    }

    private function page(array $user, ?string $error): string
    {
        $staff = in_array($user['role'], Auth::STAFF, true);
        $forced = $this->ctx->auth->mustChangePassword();

        return $this->ctx->view->render('passwort', [
            'title' => $forced ? 'Neues Passwort wählen' : 'Passwort ändern', 'error' => $error, 'minLength' => Passwortregeln::minLength((string) $user['role']),
            'forced' => $forced,
            'startpasswort' => Passwortablauf::startpasswort((string) $user['role'], $user['pw_changed_at'] ?? null),
            'resttage' => Passwortablauf::resttage((string) $user['role'], $user['pw_changed_at'] ?? null),
            'maxTage' => Passwortablauf::TAGE,
            'flashes' => $this->ctx->session->pullFlashes(),
            'back' => $staff ? '/admin' : '/planer',
            'nav' => $staff ? 'passwort' : null,
        ]);
    }
}
