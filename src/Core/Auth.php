<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Angemeldeter Benutzer über die Session.
 *
 * Rollen: student, demo (Vorführkonto), admin, leser (Admin-Bereich nur lesen).
 * Eine Sitzung gilt nur, solange ihr Stand (session_epoch) zu dem des Kontos passt: Passwortwechsel oder
 * „auf allen anderen Geräten abmelden“ zählen ihn hoch und beenden so alle älteren Sitzungen.
 */
final class Auth
{
    public const STAFF = ['admin', 'leser'];

    /** @var array<string, mixed>|null|false false = noch nicht geladen */
    private array|null|false $user = false;

    public function __construct(
        private readonly Session $session,
        private readonly Database $db,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        if ($this->user === false) {
            $id = $this->session->get('user_id');
            $u = is_int($id)
                ? $this->db->fetchOne('SELECT id, login, role, display_name, must_change_pw, session_epoch FROM users WHERE id = ?', [$id])
                : null;
            // Sitzung von einem anderen Gerät beendet (oder Konto gelöscht)
            if ($u !== null && (int) $u['session_epoch'] !== (int) $this->session->get('epoch', 0)) {
                $u = null;
                $this->session->remove('user_id');
            }
            $this->user = $u;
        }

        return $this->user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    /** Admin-Bereich (auch nur lesend) */
    public function isAdmin(): bool
    {
        return in_array($this->user()['role'] ?? null, self::STAFF, true);
    }

    /** Darf im Admin-Bereich ändern */
    public function canWrite(): bool
    {
        return ($this->user()['role'] ?? null) === 'admin';
    }

    public function login(int $userId): void
    {
        $this->session->regenerate();
        $this->session->set('user_id', $userId);
        $this->session->set('epoch', (int) $this->db->fetchValue('SELECT session_epoch FROM users WHERE id = ?', [$userId]));
        $this->session->set('seen', time());
        $this->user = false;
        $this->db->run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$userId]);
    }

    public function logout(): void
    {
        $this->session->destroy();
        $this->user = null;
    }

    /** Alle anderen Sitzungen dieses Kontos beenden; die aktuelle bleibt angemeldet. */
    public function endOtherSessions(int $userId): void
    {
        $this->db->run('UPDATE users SET session_epoch = session_epoch + 1 WHERE id = ?', [$userId]);
        if ($this->session->get('user_id') === $userId) {
            $this->session->set('epoch', (int) $this->db->fetchValue('SELECT session_epoch FROM users WHERE id = ?', [$userId]));
            $this->session->regenerate();
        }
        $this->user = false;
    }

    /** Alle Sitzungen eines (anderen) Kontos beenden, z. B. nachdem der Admin dessen Passwort gesetzt hat. */
    public function endAllSessions(int $userId): void
    {
        $this->db->run('UPDATE users SET session_epoch = session_epoch + 1 WHERE id = ?', [$userId]);
    }

    /**
     * Abmelden nach Inaktivität. $touch = false für Anfragen, die nicht vom Benutzer kommen (Statusabfrage alle paar Sekunden).
     *
     * @return bool true, wenn die Sitzung gerade wegen Inaktivität beendet wurde
     */
    public function checkIdle(int $minutes, bool $touch): bool
    {
        if ($minutes <= 0 || !is_int($this->session->get('user_id'))) {
            return false;
        }
        $seen = (int) $this->session->get('seen', time());
        if (time() - $seen > $minutes * 60) {
            $this->logout();

            return true;
        }
        if ($touch && time() - $seen > 30) {
            $this->session->set('seen', time());
        }

        return false;
    }

    public function require(): array
    {
        $user = $this->user();
        if ($user === null) {
            throw new HttpException(401);
        }

        return $user;
    }

    /**
     * Admin-Bereich. Lesekonten dürfen alles ansehen und exportieren, aber nichts ändern: Für sie sind nur
     * GET-Anfragen erlaubt.
     */
    public function requireAdmin(): array
    {
        $user = $this->require();
        if (!in_array($user['role'], self::STAFF, true)) {
            throw new HttpException(403);
        }
        if ($user['role'] === 'leser' && !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            throw new HttpException(403, 'Dieses Konto darf den Admin-Bereich nur ansehen, nicht ändern.');
        }

        return $user;
    }

    /** Nur Vollzugriff (z. B. Admin-Konten verwalten, Wahl bearbeiten) */
    public function requireWriter(): array
    {
        $user = $this->requireAdmin();
        if ($user['role'] !== 'admin') {
            throw new HttpException(403, 'Dieses Konto darf den Admin-Bereich nur ansehen, nicht ändern.');
        }

        return $user;
    }
}
