<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminLog;
use App\Services\Freigabe;
use App\Services\Schuelerfilter;

/**
 * Sammelaktionen der Schülerliste (für angehakte Schüler oder alle Treffer des Filters) und die Liste
 * „noch nicht abgegeben“ zum Ausdrucken oder Weitergeben an Klassenleitungen.
 */
final class SammelController extends Controller
{
    public const AKTIONEN = [
        'formulare' => 'Formulare exportieren (7z)',
        'csv' => 'Wahlen exportieren (CSV)',
        'freischalten' => 'Freischalten / Nachfrist setzen',
        'loeschen' => 'Konten löschen',
    ];

    public function run(): string
    {
        $admin = $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $aktion = (string) ($_POST['aktion'] ?? '');
        if (!isset(self::AKTIONEN[$aktion])) {
            $this->ctx->session->flash('error', 'Bitte eine Aktion auswählen.');

            return $this->redirect('/admin');
        }
        // Umfang: angehakte Schüler oder alle Treffer des Filters, mit dem die Liste angezeigt wurde
        if (($_POST['umfang'] ?? '') === 'alle') {
            $in = Schuelerfilter::params($_POST);
            [$where, $params] = Schuelerfilter::where($in);
            $desc = Schuelerfilter::describe($in);
        } else {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])))));
            if ($ids === []) {
                $this->ctx->session->flash('error', 'Keine Schüler angehakt. Hake Schüler an oder wähle „alle Treffer“.');

                return $this->redirect('/admin');
            }
            $where = "u.role = 'student' AND u.id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params = $ids;
            $desc = count($ids) . ' ausgewählte';
        }

        if ($aktion === 'formulare' || $aktion === 'csv') {
            $export = new ExportController($this->ctx);

            return $aktion === 'formulare' ? $export->formsArchive($where, $params, $desc) : $export->csvDownload($where, $params, $desc);
        }

        $rows = $this->ctx->db->fetchAll('SELECT u.id, u.login, s.submitted_at ' . Schuelerfilter::FROM . " WHERE {$where} ORDER BY u.login", $params);
        if ($rows === []) {
            $this->ctx->session->flash('error', 'Keine passenden Schüler gefunden.');

            return $this->redirect('/admin');
        }
        if ($aktion === 'loeschen') {
            if (($_POST['bestaetigt'] ?? '') !== '1') {
                $this->ctx->session->flash('error', 'Zum Löschen bitte „Ja, wirklich“ anhaken.');

                return $this->redirect('/admin');
            }
            $logins = array_column($rows, 'login');
            AdminLog::add($this->ctx, 'konto_geloescht', count($rows) . " Konten ({$desc}): " . implode(', ', array_slice($logins, 0, 40)) . (count($logins) > 40 ? ' …' : ''));
            foreach (array_chunk(array_map('intval', array_column($rows, 'id')), 500) as $chunk) {
                $this->ctx->db->run("DELETE FROM users WHERE role = 'student' AND id IN (" . implode(',', $chunk) . ')');
            }
            $this->ctx->session->flash('ok', count($rows) . ' Konten gelöscht. Ihre PDFs sind jetzt ohne Zuordnung.');

            return $this->redirect('/admin');
        }

        // Freischalten: abgegebene Wahlen öffnen; nach Fristende bekommen alle Treffer die Nachfrist.
        // Archivierte Jahrgänge bleiben eingefroren.
        $rows = array_values(array_filter($rows, fn (array $r): bool => \App\Services\Jahrgangsarchiv::forUser($this->ctx->db, (int) $r['id']) === null));
        $ts = null;
        if (Freigabe::fristGesperrt($this->ctx->db)) {
            $ts = Freigabe::bis((string) ($_POST['bis'] ?? ''));
            if ($ts === false) {
                $this->ctx->session->flash('error', 'Das Datum der Nachfrist ist ungültig.');

                return $this->redirect('/admin');
            }
        } else {
            $rows = array_values(array_filter($rows, static fn (array $r): bool => $r['submitted_at'] !== null));
        }
        $msg = '';
        foreach ($rows as $r) {
            $msg = Freigabe::apply($this->ctx->db, (int) $r['id'], (string) $admin['login'], $ts);
        }
        AdminLog::add($this->ctx, 'freigeschaltet', count($rows) . " Konten ({$desc})" . ($ts !== null ? ', Nachfrist bis ' . date('d.m.Y H:i', $ts) : ''));
        $this->ctx->session->flash('ok', $rows === [] ? 'Keine abgegebene Wahl unter den Treffern, nichts freigeschaltet.'
            : count($rows) . ' Konten: ' . $msg);

        return $this->redirect('/admin');
    }

    /** Wer hat noch nicht abgegeben? Je Klasse (oder Filter), zum Ausdrucken und Kopieren. */
    public function offen(): string
    {
        $this->ctx->auth->requireAdmin();
        $in = Schuelerfilter::params($_GET);
        $in['filter'] = 'nicht-abgegeben';
        [$where, $params] = Schuelerfilter::where($in);
        $rows = $this->ctx->db->fetchAll(
            "SELECT u.login, COALESCE(p.name, u.display_name) AS name, p.klasse, s.user_id AS saved, s.updated_at,
                    JSON_VALUE(s.summary, '$.errors') AS errors
             " . Schuelerfilter::FROM . " WHERE {$where} ORDER BY p.klasse, name, u.login",
            $params,
        );

        return $this->ctx->view->render('admin/offen', [
            'title' => 'Noch nicht abgegeben', 'subtitle' => 'Administration', 'nav' => 'uebersicht',
            'rows' => $rows, 'in' => $in, 'desc' => Schuelerfilter::describe(array_diff_key($in, ['filter' => 1])),
            'klassen' => Schuelerfilter::klassen($this->ctx->db),
        ]);
    }
}
