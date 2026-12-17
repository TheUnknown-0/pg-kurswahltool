<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\AdminLog;
use App\Services\Deadline;
use App\Services\OeffentlicherBereich;
use App\Services\LoginName;
use App\Services\LoginThrottle;
use App\Services\Passwortablauf;

final class AuthController extends Controller
{
    public function form(): string
    {
        if ($this->ctx->auth->check()) {
            return $this->redirect($this->ctx->auth->isAdmin() ? '/admin' : '/planer');
        }

        $minutes = (int) $this->ctx->config['app']['idle_minutes'];

        return $this->page(isset($_GET['pause']) ? "Du wurdest nach {$minutes} Minuten ohne Aktivität abgemeldet. Bitte melde dich neu an." : null, '');
    }

    public function login(): string
    {
        $token = $_POST['_csrf'] ?? null;
        if (!$this->ctx->csrf->validate(is_string($token) ? $token : null)) {
            // Meist eine lange offene Anmeldeseite: einfach neu anzeigen statt einer Fehlerseite
            return $this->page('Die Anmeldeseite war zu lange geöffnet. Bitte melde dich noch einmal an.', LoginName::normalize((string) ($_POST['login'] ?? '')));
        }
        $login = LoginName::normalize((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $ip = $this->ctx->clientIp();
        $throttle = new LoginThrottle($this->ctx->db);

        if ($throttle->isBlocked($login, $ip)) {
            http_response_code(429);

            return $this->page('Zu viele Fehlversuche. Bitte warte fünf Minuten.', $login);
        }
        $delay = $throttle->delayMs($login);
        if ($delay > 0) {
            usleep($delay * 1000);
        }
        $user = $this->ctx->db->fetchOne('SELECT id, role, password_hash FROM users WHERE login = ?', [$login]);
        // Auch ohne Konto einen Hash prüfen, damit die Antwortzeit nichts verrät
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsaltuDPhsLeTuR7JpO1VfwZGy2Ui0WT5wMu';
        if ($user === null || $user['password_hash'] === null || !password_verify($password, $hash)) {
            $throttle->recordFailure($login, $ip);

            return $this->page('Login oder Passwort ist falsch.', $login);
        }
        if (!in_array($user['role'], Auth::STAFF, true) && (new Deadline($this->ctx->db))->loginBlocked((int) $user['id'])) {
            return $this->page('Die Abgabefrist ist abgelaufen. Die Anmeldung ist geschlossen.', $login);
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->ctx->db->run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        $throttle->clear($login);
        $this->ctx->auth->login((int) $user['id']);

        if (in_array($user['role'], Auth::STAFF, true)) {
            AdminLog::add($this->ctx, 'login');
        }
        if ($this->ctx->auth->mustChangePassword()) {
            return $this->redirect('/passwort');
        }
        // Rechtzeitig vor dem Ablauf darauf hinweisen
        $rest = Passwortablauf::resttage((string) $user['role'], $this->ctx->auth->user()['pw_changed_at'] ?? null);
        if ($rest !== null && $rest <= Passwortablauf::VORWARNUNG) {
            $this->ctx->session->flash('warn', 'Dein Passwort läuft in ' . ($rest === 1 ? 'einem Tag' : "{$rest} Tagen") . ' ab. Du kannst es schon jetzt unter „Passwort“ ändern.');
        }

        return $this->redirect(in_array($user['role'], Auth::STAFF, true) ? '/admin' : '/planer');
    }

    private function page(?string $error, string $login): string
    {
        return $this->ctx->view->render('login', [
            'title' => 'Anmelden', 'error' => $error, 'login' => $login,
            'oeffentlich' => (new OeffentlicherBereich($this->ctx->db))->isOpen(),
        ]);
    }

    public function logout(): string
    {
        $this->verifyCsrf();
        $this->ctx->auth->logout();

        return $this->redirect('/login');
    }
}
