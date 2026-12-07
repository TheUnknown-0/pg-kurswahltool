<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminLog;
use App\Services\Deadline;
use App\Services\Jahrgaenge;
use App\Services\LoginName;

/**
 * Vorführkonten: zeigen z. B. am Elternabend, wie der Planer funktioniert. Name, Klasse und Jahrgang wählt der Admin
 * frei, ebenso eine eigene Abgabefrist und das Verhalten danach. Das Konto hat keine Schul-PDF und erscheint nicht in Schülerliste,
 * Statistik und Exporten. „Vorführen“ meldet den Admin direkt als Vorführkonto an (ohne Passwort).
 */
final class VorfuehrungController extends Controller
{
    /** @return list<array{id: int, login: string, profile: array{name: string, klasse: string, jahrgang: string, schuelerId?: string, frist: string, modus: string}, saved_at: ?string, submitted_at: ?string, has_password: bool}> */
    public static function konten(\App\Core\Database $db): array
    {
        $rows = $db->fetchAll(
            "SELECT u.id, u.login, u.demo_profile, u.password_hash IS NOT NULL AS has_password, s.updated_at AS saved_at, s.submitted_at
             FROM users u LEFT JOIN selections s ON s.user_id = u.id WHERE u.role = 'demo' ORDER BY u.login",
        );

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'login' => $r['login'],
            'profile' => (json_decode((string) $r['demo_profile'], true) ?: []) + ['name' => '', 'klasse' => '', 'jahrgang' => '', 'frist' => '', 'modus' => 'readonly'],
            'saved_at' => $r['saved_at'],
            'submitted_at' => $r['submitted_at'],
            'has_password' => (bool) $r['has_password'],
        ], $rows);
    }

    public function create(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $klasse = trim((string) ($_POST['klasse'] ?? ''));
        $jahrgang = trim((string) ($_POST['jahrgang'] ?? ''));
        $schuelerId = trim((string) ($_POST['schueler_id'] ?? ''));
        $login = LoginName::normalize((string) ($_POST['login'] ?? ''));
        $pw = (string) ($_POST['password'] ?? '');
        [$frist, $modus, $fristFehler] = self::fristAusPost();
        if ($login === '') {
            $login = 'vorfuehrung';
            for ($i = 2; $this->ctx->db->fetchValue('SELECT id FROM users WHERE login = ?', [$login]) !== null; $i++) {
                $login = 'vorfuehrung' . $i;
            }
        }
        $error = match (true) {
            $name === '' => 'Gib einen Namen für das Vorführkonto an.',
            $fristFehler !== null => $fristFehler,
            !preg_match('/^\d{0,10}$/', $schuelerId) => 'Die Schüler-ID besteht aus höchstens 10 Ziffern.',
            !in_array($jahrgang, Jahrgaenge::all($this->ctx->db), true) => 'Wähle einen Abiturjahrgang aus.',
            !preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)?$/', $login) => "Ungültiger Login „{$login}“ (nur a–z, 0–9, Bindestrich, ein Punkt).",
            $pw !== '' && strlen($pw) < 5 => 'Das Passwort muss mindestens 5 Zeichen haben (oder leer bleiben).',
            $this->ctx->db->fetchValue('SELECT id FROM users WHERE login = ?', [$login]) !== null => "Das Konto {$login} gibt es schon.",
            default => null,
        };
        if ($error !== null) {
            $this->ctx->session->flash('error', $error);

            return $this->redirect('/admin/einstellungen#vorfuehrung');
        }
        $profile = ['name' => mb_substr($name, 0, 120), 'klasse' => mb_substr($klasse, 0, 20), 'jahrgang' => $jahrgang, 'schuelerId' => $schuelerId, 'frist' => $frist, 'modus' => $modus];
        $this->ctx->db->run(
            "INSERT INTO users (login, password_hash, role, display_name, demo_profile) VALUES (?, ?, 'demo', ?, ?)",
            [$login, $pw === '' ? null : password_hash($pw, PASSWORD_DEFAULT), $profile['name'], json_encode($profile, JSON_UNESCAPED_UNICODE)],
        );
        AdminLog::add($this->ctx, 'vorfuehrung', "angelegt: {$login}");
        $this->ctx->session->flash('ok', "Vorführkonto {$login} angelegt." . ($pw === '' ? ' Öffnen über „Vorführen“.' : ''));

        return $this->redirect('/admin/einstellungen#vorfuehrung');
    }

    /** Meldet den Admin ab und das Vorführkonto an; zurück in den Admin-Bereich über Abmelden und erneutes Anmelden. */
    public function vorfuehren(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $id = $this->demoId($p);
        AdminLog::add($this->ctx, 'vorfuehrung', 'vorgeführt: ' . $this->ctx->db->fetchValue('SELECT login FROM users WHERE id = ?', [$id]));
        $this->ctx->auth->login($id);

        return $this->redirect('/planer');
    }

    /** Eigene Frist und eigenes Verhalten nach Fristende ändern. */
    public function frist(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $id = $this->demoId($p);
        [$frist, $modus, $fehler] = self::fristAusPost();
        if ($fehler !== null) {
            $this->ctx->session->flash('error', $fehler);

            return $this->redirect('/admin/einstellungen#vorfuehrung');
        }
        $profile = json_decode((string) $this->ctx->db->fetchValue('SELECT demo_profile FROM users WHERE id = ?', [$id]), true) ?: [];
        $profile['frist'] = $frist;
        $profile['modus'] = $modus;
        $this->ctx->db->run('UPDATE users SET demo_profile = ? WHERE id = ?', [json_encode($profile, JSON_UNESCAPED_UNICODE), $id]);
        $this->ctx->session->flash('ok', $frist === ''
            ? 'Vorführkonto ohne Abgabefrist.'
            : 'Frist des Vorführkontos: ' . date('d.m.Y H:i', (int) strtotime($frist)) . ' Uhr, danach: ' . Deadline::MODES[$modus] . '.');

        return $this->redirect('/admin/einstellungen#vorfuehrung');
    }

    /** @return array{string, string, ?string} Frist (Y-m-d H:i:s oder leer), Modus, Fehlermeldung */
    private static function fristAusPost(): array
    {
        $raw = trim((string) ($_POST['frist'] ?? ''));
        $modus = (string) ($_POST['modus'] ?? 'readonly');
        if (!isset(Deadline::MODES[$modus])) {
            return ['', 'readonly', 'Unbekanntes Verhalten nach Fristende.'];
        }
        if ($raw === '') {
            return ['', $modus, null];
        }
        $ts = strtotime($raw);

        return $ts === false ? ['', $modus, 'Das Datum der Frist ist ungültig.'] : [date('Y-m-d H:i:s', $ts), $modus, null];
    }

    public function reset(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $id = $this->demoId($p);
        $this->ctx->db->run('DELETE FROM selections WHERE user_id = ?', [$id]);
        $this->ctx->session->flash('ok', 'Die Wahl des Vorführkontos ist zurückgesetzt.');

        return $this->redirect('/admin/einstellungen#vorfuehrung');
    }

    public function delete(array $p): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $id = $this->demoId($p);
        $login = (string) $this->ctx->db->fetchValue('SELECT login FROM users WHERE id = ?', [$id]);
        $this->ctx->db->run("DELETE FROM users WHERE id = ? AND role = 'demo'", [$id]);
        AdminLog::add($this->ctx, 'vorfuehrung', "gelöscht: {$login}");
        $this->ctx->session->flash('ok', "Vorführkonto {$login} gelöscht.");

        return $this->redirect('/admin/einstellungen#vorfuehrung');
    }

    private function demoId(array $p): int
    {
        $id = (int) ($p['id'] ?? 0);
        if ($this->ctx->db->fetchValue("SELECT id FROM users WHERE id = ? AND role = 'demo'", [$id]) === null) {
            throw new \App\Core\HttpException(404, 'Vorführkonto nicht gefunden.');
        }

        return $id;
    }
}
