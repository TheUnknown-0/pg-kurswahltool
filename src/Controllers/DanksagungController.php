<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\AdminLog;
use App\Services\Danksagung;

/**
 * Danksagung: Logos ausliefern (für alle, auch bei geschlossenem öffentlichen Bereich, weil die Anmeldeseite sie zeigt)
 * und Einträge in den Einstellungen pflegen.
 */
final class DanksagungController extends Controller
{
    public function logo(array $p): string
    {
        $e = (new Danksagung($this->ctx->db))->find((int) $p['id']);
        if ($e === null || $e['mime'] === '') {
            throw new HttpException(404);
        }
        $data = base64_decode($e['data'], true);
        if ($data === false) {
            throw new HttpException(404);
        }
        header('Content-Type: ' . $e['mime']);
        header('Content-Length: ' . strlen($data));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'");
        header('Cache-Control: public, max-age=86400');

        return $data;
    }

    public function create(): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        [$name, $text, $link] = $this->felder();
        $fehler = Danksagung::check($name, $text, $link);
        $logo = $fehler === null ? Danksagung::readLogo($_FILES['logo'] ?? null) : null;
        if ($fehler !== null || is_string($logo)) {
            return $this->fehler($fehler ?? $logo);
        }
        (new Danksagung($this->ctx->db))->add($name, $text, $link, $logo);
        AdminLog::add($this->ctx, 'danksagung', 'Eintrag hinzugefügt: ' . trim($name));
        $this->ctx->session->flash('ok', 'Eintrag „' . trim($name) . '“ hinzugefügt.');

        return $this->redirect('/admin/einstellungen#danksagung');
    }

    public function update(array $p): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $id = $this->idOr404($p);
        [$name, $text, $link] = $this->felder();
        $fehler = Danksagung::check($name, $text, $link);
        $logo = $fehler === null ? Danksagung::readLogo($_FILES['logo'] ?? null) : null;
        if ($fehler !== null || is_string($logo)) {
            return $this->fehler($fehler ?? $logo);
        }
        (new Danksagung($this->ctx->db))->update($id, $name, $text, $link, $logo, ($_POST['logo_entfernen'] ?? '') === '1');
        AdminLog::add($this->ctx, 'danksagung', 'Eintrag geändert: ' . trim($name));
        $this->ctx->session->flash('ok', 'Eintrag „' . trim($name) . '“ gespeichert.');

        return $this->redirect('/admin/einstellungen#danksagung');
    }

    public function delete(array $p): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $id = $this->idOr404($p);
        $d = new Danksagung($this->ctx->db);
        $name = $d->find($id)['name'] ?? '';
        $d->delete($id);
        AdminLog::add($this->ctx, 'danksagung', 'Eintrag entfernt: ' . $name);
        $this->ctx->session->flash('ok', 'Eintrag „' . $name . '“ entfernt.');

        return $this->redirect('/admin/einstellungen#danksagung');
    }

    public function move(array $p): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        (new Danksagung($this->ctx->db))->move($this->idOr404($p), ($_POST['richtung'] ?? '') === 'hoch' ? -1 : 1);

        return $this->redirect('/admin/einstellungen#danksagung');
    }

    public function saveTitel(): string
    {
        $this->ctx->auth->requireWriter();
        $this->verifyCsrf();
        $titel = (string) ($_POST['titel'] ?? '');
        (new Danksagung($this->ctx->db))->saveTitel($titel);
        AdminLog::add($this->ctx, 'danksagung', 'Überschrift: ' . (trim($titel) === '' ? Danksagung::TITEL_STANDARD : trim($titel)));
        $this->ctx->session->flash('ok', 'Überschrift der Danksagung gespeichert.');

        return $this->redirect('/admin/einstellungen#danksagung');
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function felder(): array
    {
        return [(string) ($_POST['name'] ?? ''), (string) ($_POST['text'] ?? ''), (string) ($_POST['link'] ?? '')];
    }

    private function fehler(string $meldung): string
    {
        $this->ctx->session->flash('error', $meldung);

        return $this->redirect('/admin/einstellungen#danksagung');
    }

    private function idOr404(array $p): int
    {
        $id = (int) $p['id'];
        if ($this->ctx->db->fetchValue('SELECT id FROM danksagung WHERE id = ?', [$id]) === null) {
            throw new HttpException(404, 'Eintrag nicht gefunden.');
        }

        return $id;
    }
}
