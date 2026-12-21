<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\AdminLog;
use App\Services\Deadline;
use App\Services\OeffentlicherBereich;
use App\Services\UpdateCheck;

/**
 * Einstellungen (Frist, öffentlicher Bereich, Datenschutz), Admin-Protokoll und Update-Prüfung.
 */
final class EinstellungenController extends Controller
{
    /** Einstellungen: Abgabefrist */
    public function settings(): string
    {
        $this->ctx->auth->requireAdmin();

        return $this->ctx->view->render('admin/einstellungen', [
            'title' => 'Einstellungen', 'subtitle' => 'Administration', 'nav' => 'einstellungen',
            'flashes' => $this->ctx->session->pullFlashes(),
            'deadline' => (new Deadline($this->ctx->db))->settings(),
            'deadlineModes' => Deadline::MODES,
            'oeffentlich' => (new OeffentlicherBereich($this->ctx->db))->isOpen(),
            'datenschutz' => (new \App\Services\Datenschutz($this->ctx->db))->settings(),
            'retention' => $this->ctx->config['retention'],
            'vorfuehrkonten' => VorfuehrungController::konten($this->ctx->db),
            'adminKonten' => AdminKontenController::konten($this->ctx->db),
            'idleMinutes' => (int) $this->ctx->config['app']['idle_minutes'],
            'jahrgaenge' => \App\Services\Jahrgaenge::all($this->ctx->db),
            'termine' => (new \App\Services\Termine($this->ctx->db))->all(),
            'dank' => (new \App\Services\Danksagung($this->ctx->db))->all(),
            'dankTitel' => (new \App\Services\Danksagung($this->ctx->db))->titel(),
        ]);
    }

    public function saveSettings(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $raw = trim((string) ($_POST['deadline'] ?? ''));
        $mode = (string) ($_POST['mode'] ?? 'readonly');
        $deadline = null;
        if ($raw !== '') {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $raw);
            if ($dt === false) {
                $this->ctx->session->flash('error', 'Ungültiges Datum.');

                return $this->redirect('/admin/einstellungen');
            }
            $deadline = $dt->format('Y-m-d H:i:00');
        }
        if (!isset(Deadline::MODES[$mode])) {
            throw new HttpException(400);
        }
        (new Deadline($this->ctx->db))->save($deadline, $mode);
        AdminLog::add($this->ctx, 'frist', ($deadline ?? 'keine') . ", {$mode}");
        $this->ctx->session->flash('ok', $deadline === null ? 'Abgabefrist entfernt.' : 'Abgabefrist gespeichert: ' . date('d.m.Y H:i', (int) strtotime($deadline)) . ' Uhr.');

        return $this->redirect('/admin/einstellungen');
    }

    public function saveOeffentlich(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $open = ($_POST['oeffentlich'] ?? '') === '1';
        (new OeffentlicherBereich($this->ctx->db))->setOpen($open);
        AdminLog::add($this->ctx, 'oeffentlicher_bereich', $open ? 'offen' : 'nur angemeldet');
        $this->ctx->session->flash('ok', $open ? 'Der öffentliche Bereich ist jetzt ohne Anmeldung erreichbar.' : 'Der öffentliche Bereich ist jetzt nur nach Anmeldung erreichbar.');

        return $this->redirect('/admin/einstellungen#oeffentlich');
    }

    /** Öffentlichen Bereich (Startseite, Leitfaden, Kursangebot, Termine, Planer zum Ausprobieren) öffnen oder schließen. */
    public function saveDatenschutz(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $impressum = trim((string) ($_POST['impressum'] ?? ''));
        if (!\App\Services\Datenschutz::validUrl($impressum)) {
            $this->ctx->session->flash('error', 'Der Impressum-Link muss mit http:// oder https:// beginnen.');

            return $this->redirect('/admin/einstellungen#datenschutz');
        }
        (new \App\Services\Datenschutz($this->ctx->db))->save((string) ($_POST['text'] ?? ''), $impressum);
        AdminLog::add($this->ctx, 'datenschutz', 'Text der Datenschutzseite');
        $this->ctx->session->flash('ok', 'Datenschutzseite gespeichert.');

        return $this->redirect('/admin/einstellungen#datenschutz');
    }

    /** Protokoll der Admin-Aktionen */
    public function log(): string
    {
        $this->ctx->auth->requireAdmin();

        return $this->ctx->view->render('admin/protokoll', [
            'title' => 'Protokoll', 'subtitle' => 'Administration', 'nav' => 'protokoll',
            'rows' => $this->ctx->db->fetchAll('SELECT admin_login, action, details, ip_address, created_at FROM admin_log ORDER BY id DESC LIMIT 500'),
        ]);
    }

    /** Update-Prüfung von Hand (Knopf im Changelog) */
    public function updateCheck(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $u = (new UpdateCheck($this->ctx->db, $this->ctx->config['update']))->run(UpdateCheck::MANUAL_MIN_AGE);
        if ($u['skipped'] === 'kuerzlich') {
            $this->ctx->session->flash('ok', 'Gerade eben erst geprüft – bitte in einer Minute erneut versuchen.');
        } elseif ($u['skipped'] === 'gesperrt') {
            $this->ctx->session->flash('error', 'GitHub begrenzt gerade die Abfragen. Nächster Versuch ab ' . date('d.m.Y H:i', $u['blocked_until']) . '.');
        } elseif (!$u['enabled']) {
            $this->ctx->session->flash('error', 'Die Update-Prüfung ist abgeschaltet (UPDATE_CHECK=0).');
        } elseif (!$u['ok']) {
            $this->ctx->session->flash('error', 'Update-Prüfung fehlgeschlagen: ' . $u['error']);
        } elseif (!$u['available']) {
            $this->ctx->session->flash('ok', "Version {$u['current']} ist aktuell.");
        }

        return $this->redirect('/admin#changelog');
    }
}
