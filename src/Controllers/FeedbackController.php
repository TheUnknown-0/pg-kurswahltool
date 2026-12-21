<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Services\AdminLog;
use App\Services\Feedback;

/**
 * Feedback: Angemeldete Konten schreiben es unter /feedback (mit Namen oder anonym), die Schule liest es unter /admin/feedback.
 * Vorführkonten können kein Feedback geben (die laufen am Elternabend auf dem Beamer). Die Liste sehen Vollzugriff, Lesekonten
 * und Feedbackkonten; als erledigt markieren dürfen Vollzugriff und Feedbackkonten, löschen und aufdecken nur Vollzugriff.
 */
final class FeedbackController extends Controller
{
    public function form(): string
    {
        $user = $this->konto();

        return $this->page($user, null, ['art' => '', 'text' => '', 'anonym' => false]);
    }

    public function submit(): string
    {
        $user = $this->konto();
        $this->verifyCsrf();
        $art = (string) ($_POST['art'] ?? '');
        $text = (string) ($_POST['text'] ?? '');
        $anonym = ($_POST['anonym'] ?? '') === '1';
        $f = new Feedback($this->ctx->db);
        $fehler = $f->check((int) $user['id'], $art, $text);
        if ($fehler !== null) {
            return $this->page($user, $fehler, ['art' => $art, 'text' => $text, 'anonym' => $anonym]);
        }
        $f->add((int) $user['id'], $anonym, $art, $text);
        $this->ctx->session->flash('ok', $anonym
            ? 'Danke für dein Feedback! Es ist anonym bei der Schule angekommen.'
            : 'Danke für dein Feedback! Es ist mit deinem Namen bei der Schule angekommen.');

        return $this->redirect('/feedback');
    }

    public function admin(): string
    {
        $user = $this->ctx->auth->requireFeedback();
        $filter = (string) ($_GET['zeige'] ?? 'offen');
        $filter = in_array($filter, ['offen', 'erledigt', 'alle'], true) ? $filter : 'offen';
        $f = new Feedback($this->ctx->db);
        $rows = $f->liste($filter);
        // Gesehen ist gelesen; Lesekonten ändern dabei nichts
        $bearbeiten = in_array($user['role'], ['admin', 'feedback'], true);
        if ($bearbeiten) {
            $f->alleGelesen();
        }

        return $this->ctx->view->render('admin/feedback', [
            'title' => 'Feedback', 'subtitle' => 'Administration', 'nav' => 'feedback',
            'flashes' => $this->ctx->session->pullFlashes(),
            'rows' => $rows, 'filter' => $filter,
            'darfStatus' => $bearbeiten, 'darfAlles' => $user['role'] === 'admin',
        ]);
    }

    public function status(array $p): string
    {
        $this->ctx->auth->requireFeedback(true);
        $this->verifyCsrf();
        $id = $this->idOr404($p);
        $status = (string) ($_POST['status'] ?? '');
        if (!isset(Feedback::STATUS[$status])) {
            throw new HttpException(400);
        }
        (new Feedback($this->ctx->db))->setStatus($id, $status);
        AdminLog::add($this->ctx, 'feedback', "#{$id}: {$status}");

        return $this->redirect('/admin/feedback');
    }

    public function aufdecken(array $p): string
    {
        $user = $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $id = $this->idOr404($p);
        $grund = trim((string) ($_POST['grund'] ?? ''));
        $f = new Feedback($this->ctx->db);
        $row = $f->find($id);
        if ((int) $row['anonym'] !== 1 || $row['aufgedeckt_at'] !== null) {
            return $this->redirect('/admin/feedback');
        }
        if ($row['user_id'] === null) {
            $this->ctx->session->flash('error', 'Zu diesem Feedback ist kein Konto mehr gespeichert (Konto gelöscht oder Löschfrist abgelaufen).');

            return $this->redirect('/admin/feedback');
        }
        if (mb_strlen($grund) < 5) {
            $this->ctx->session->flash('error', 'Bitte gib an, warum du den Absender aufdecken musst. Der Grund steht im Protokoll.');

            return $this->redirect('/admin/feedback');
        }
        $f->aufdecken($id, (string) $user['login'], $grund);
        AdminLog::add($this->ctx, 'feedback_aufgedeckt', "#{$id}: {$grund}");
        $this->ctx->session->flash('ok', 'Absender aufgedeckt. Das steht mit deinem Grund im Protokoll.');

        return $this->redirect('/admin/feedback?zeige=alle#fb-' . $id);
    }

    public function delete(array $p): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $id = $this->idOr404($p);
        (new Feedback($this->ctx->db))->delete($id);
        AdminLog::add($this->ctx, 'feedback', "#{$id}: gelöscht");
        $this->ctx->session->flash('ok', 'Feedback gelöscht.');

        return $this->redirect('/admin/feedback');
    }

    /** Angemeldetes Konto, das Feedback geben darf @return array<string, mixed> */
    private function konto(): array
    {
        $user = $this->ctx->auth->require();
        if ($user['role'] === 'demo') {
            throw new HttpException(403, 'Mit dem Vorführkonto kann man kein Feedback geben.');
        }

        return $user;
    }

    /** @param array{art: string, text: string, anonym: bool} $eingabe */
    private function page(array $user, ?string $error, array $eingabe): string
    {
        $staff = in_array($user['role'], Auth::KONTEN, true);

        return $this->ctx->view->render('feedback', [
            'title' => 'Feedback', 'subtitle' => $staff ? 'Administration' : 'Qualifikationsphase am Paulsen-Gymnasium Berlin',
            'flashes' => $this->ctx->session->pullFlashes(),
            'error' => $error, 'eingabe' => $eingabe,
            'eigene' => (new Feedback($this->ctx->db))->vonKonto((int) $user['id']),
            'zurueck' => Auth::home((string) $user['role']),
            'retentionDays' => max(30, (int) $this->ctx->config['retention']['log_days']),
        ]);
    }

    private function idOr404(array $p): int
    {
        $id = (int) $p['id'];
        if ((new Feedback($this->ctx->db))->find($id) === null) {
            throw new HttpException(404, 'Feedback nicht gefunden.');
        }

        return $id;
    }
}
