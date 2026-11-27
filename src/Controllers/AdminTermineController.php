<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminLog;
use App\Services\Termine;

/** Termine pflegen (Admin): Liste aus den Einstellungen speichern; die Prüfung übernimmt der Termine-Dienst. */
final class AdminTermineController extends Controller
{
    public function save(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();

        $field = static fn (string $name): array => is_array($_POST[$name] ?? null) ? array_values($_POST[$name]) : [];
        $datum = $field('datum');
        $zeit = $field('zeit');
        $text = $field('text');

        $list = [];
        $n = max(count($datum), count($text));
        for ($i = 0; $i < $n; $i++) {
            $row = [
                'datum' => is_string($datum[$i] ?? null) ? $datum[$i] : '',
                'zeit' => is_string($zeit[$i] ?? null) ? $zeit[$i] : '',
                'text' => is_string($text[$i] ?? null) ? $text[$i] : '',
            ];
            if (trim($row['datum']) === '' || trim($row['text']) === '') {
                continue; // Datum oder Text geleert: Zeile löschen (bzw. leere Zeile)
            }
            $list[] = $row;
        }

        $termine = new Termine($this->ctx->db);
        $termine->save($list);
        $saved = count($termine->all());
        $dropped = count($list) - $saved;

        AdminLog::add($this->ctx, 'termine', "{$saved} Termine");
        $this->ctx->session->flash('ok', $saved === 1 ? '1 Termin gespeichert.' : "{$saved} Termine gespeichert.");
        if ($dropped > 0) {
            $this->ctx->session->flash('error', $dropped === 1
                ? '1 Zeile wurde verworfen (ungültiges Datum oder mehr als ' . Termine::MAX . ' Termine).'
                : "{$dropped} Zeilen wurden verworfen (ungültiges Datum oder mehr als " . Termine::MAX . " Termine).");
        }

        return $this->redirect('/admin/einstellungen#termine');
    }
}
