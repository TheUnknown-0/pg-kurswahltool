<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\AdminLog;
use App\Services\Jahrgaenge;
use App\Services\Jahrgangsarchiv;
use App\Services\Kursangebot;
use App\Services\Pflicht;

/**
 * Einstellungen je Abiturjahrgang: Pflichtkurse, Kursangebot und Löschen eines Jahrgangs.
 */
final class JahrgaengeController extends Controller
{
    public function index(): string
    {
        $this->ctx->auth->requireAdmin();
        $db = $this->ctx->db;
        $jahrgaenge = Jahrgaenge::all($db);
        $selected = (string) ($_GET['jg'] ?? $jahrgaenge[0]);
        if ($selected !== '' && !in_array($selected, $jahrgaenge, true)) {
            $selected = $jahrgaenge[0];
        }
        $pflicht = new Pflicht($db);
        $angebot = new Kursangebot($db);
        // Anzeigen legt nichts fest: ein neuer Jahrgang folgt der Vorlage, bis er gespeichert oder importiert wird
        $p = $selected === '' ? $pflicht->preset() : $pflicht->peek($selected);
        $a = $selected === '' ? $angebot->preset() : $angebot->peek($selected);

        return $this->ctx->view->render('admin/jahrgaenge', [
            'title' => 'Jahrgänge', 'subtitle' => 'Administration', 'nav' => 'jahrgaenge',
            'flashes' => $this->ctx->session->pullFlashes(),
            'jahrgaenge' => $jahrgaenge,
            'selected' => $selected,
            'pflichtGrid' => Pflicht::grid($p),
            'pflichtStored' => $selected === '' || $pflicht->isStored($selected),
            'angebot' => $a,
            'angebotStored' => $selected === '' || $angebot->isStored($selected),
            'catalog' => Kursangebot::catalog(),
            'counts' => $selected === '' ? null : $this->counts($selected),
            'archiv' => Jahrgangsarchiv::all($db),
            'archiviert' => Jahrgangsarchiv::isArchived($db, $selected),
        ]);
    }

    public function savePflicht(): string
    {
        $jg = $this->postedJahrgang();
        $marks = is_array($_POST['pflicht'] ?? null) ? $_POST['pflicht'] : [];
        (new Pflicht($this->ctx->db))->save($jg === '' ? null : $jg, $marks);
        AdminLog::add($this->ctx, 'pflicht', $jg === '' ? 'Vorlage' : $jg);
        $this->ctx->session->flash('ok', $jg === ''
            ? 'Vorlage gespeichert. Sie gilt für Jahrgänge, die noch nicht festgelegt sind, und für Schüler ohne Schul-PDF.'
            : "Pflichtkurse für {$jg} gespeichert. Sie gelten ab dem nächsten Öffnen des Planers (abgegebene Wahlen bleiben unverändert). Mit „Alle Wahlen neu prüfen“ in der Übersicht siehst du gleich, welche Wahlen dadurch nicht mehr passen.");

        return $this->back($jg, 'pflicht');
    }

    public function saveAngebot(): string
    {
        $jg = $this->postedJahrgang();
        $faecher = [];
        foreach ((array) ($_POST['fach'] ?? []) as $id => $marked) {
            $faecher[(string) $id] = Pflicht::blocks((array) $marked);
        }
        $zusatz = [];
        foreach ((array) ($_POST['zusatz'] ?? []) as $id => $marked) {
            $zusatz[(string) $id] = Pflicht::blocks((array) $marked);
        }
        $katalog = [];
        $sems = [[], [], [], []];
        foreach ((array) ($_POST['sport'] ?? []) as $row) {
            $code = strtoupper(trim((string) ($row['code'] ?? '')));
            $name = trim((string) ($row['name'] ?? ''));
            if ($code === '' || $name === '') {
                continue;
            }
            $katalog[$code] = $name;
            foreach ((array) ($row['q'] ?? []) as $q) {
                if (in_array((int) $q, [1, 2, 3, 4], true)) {
                    $sems[(int) $q - 1][] = $code;
                }
            }
        }
        (new Kursangebot($this->ctx->db))->store($jg === '' ? null : $jg, [
            'faecher' => $faecher, 'zusatz' => $zusatz, 'sport' => ['katalog' => $katalog, 'sems' => $sems],
            'unsicher' => array_keys(array_filter((array) ($_POST['unsicher'] ?? []))),
        ]);
        AdminLog::add($this->ctx, 'angebot', $jg === '' ? 'Vorlage' : $jg);
        $this->ctx->session->flash('ok', $jg === ''
            ? 'Vorlage für das Kursangebot gespeichert.'
            : "Kursangebot für {$jg} gespeichert. Es gilt ab dem nächsten Öffnen des Planers. Mit „Alle Wahlen neu prüfen“ in der Übersicht siehst du gleich, welche Wahlen dadurch nicht mehr passen.");

        return $this->back($jg, 'angebot');
    }

    /**
     * Löscht alle Daten eines Jahrgangs: Konten der Schüler, deren Schul-PDF diesen Jahrgang trägt,
     * mit ihren Wahlen, alle PDFs des Jahrgangs und seine Einstellungen.
     */
    public function delete(): string
    {
        // Auch archivierte Jahrgänge lassen sich löschen
        $jg = $this->postedJahrgang(false);
        if ($jg === '') {
            throw new HttpException(400);
        }
        if (trim((string) ($_POST['bestaetigung'] ?? '')) !== $jg) {
            $this->ctx->session->flash('error', "Zum Löschen bitte „{$jg}“ genau so eintippen.");

            return $this->back($jg, 'loeschen');
        }
        $n = $this->counts($jg);
        $this->ctx->db->transaction(function () use ($jg): void {
            $db = $this->ctx->db;
            // Fehlversuche und Import-Protokoll nennen Logins und Namen: mit löschen
            $db->run(
                "DELETE a FROM login_attempts a JOIN users u ON u.login = a.username
                 JOIN school_pdfs p ON p.user_id = u.id AND p.active = 1 WHERE p.jahrgang = ? AND u.role = 'student'",
                [$jg],
            );
            $db->run('DELETE l FROM import_log l JOIN school_pdfs p ON p.id = l.pdf_id WHERE p.jahrgang = ?', [$jg]);
            $db->run(
                "DELETE u FROM users u JOIN school_pdfs p ON p.user_id = u.id AND p.active = 1
                 WHERE p.jahrgang = ? AND u.role = 'student'",
                [$jg],
            );
            $db->run('DELETE FROM school_pdfs WHERE jahrgang = ?', [$jg]);
            (new Pflicht($db))->forget($jg);
            (new Kursangebot($db))->forget($jg);
        });
        AdminLog::add($this->ctx, 'jahrgang_geloescht', "{$jg}: {$n['students']} Konten, {$n['pdfs']} PDFs");
        $this->ctx->session->flash('ok', "{$jg} gelöscht: {$n['students']} Konten mit ihren Wahlen und {$n['pdfs']} PDFs.");

        return $this->redirect('/admin/jahrgaenge');
    }

    /** @return array{students: int, pdfs: int, saved: int} */
    private function counts(string $jg): array
    {
        $db = $this->ctx->db;

        return [
            'students' => (int) $db->fetchValue("SELECT COUNT(*) FROM school_pdfs p JOIN users u ON u.id = p.user_id WHERE p.active = 1 AND p.jahrgang = ? AND u.role = 'student'", [$jg]),
            'pdfs' => (int) $db->fetchValue('SELECT COUNT(*) FROM school_pdfs WHERE jahrgang = ?', [$jg]),
            'saved' => (int) $db->fetchValue('SELECT COUNT(*) FROM school_pdfs p JOIN selections s ON s.user_id = p.user_id WHERE p.active = 1 AND p.jahrgang = ?', [$jg]),
        ];
    }

    /** Kurs kommt nicht zustande: aus dem Angebot nehmen, Betroffene benachrichtigen, abgegebene Wahlen öffnen */
    public function streichen(): string
    {
        $jg = $this->postedJahrgang();
        $fach = (string) ($_POST['fach'] ?? '');
        $quarters = Pflicht::blocks((array) ($_POST['q'] ?? []));
        $offered = (new Kursangebot($this->ctx->db))->forJahrgang($jg)['faecher'][$fach] ?? [];
        $quarters = array_values(array_intersect($quarters, $offered));
        if ($jg === '' || $quarters === []) {
            $this->ctx->session->flash('error', 'Bitte Jahrgang, ein angebotenes Fach und die Halbjahre wählen.');

            return $this->back($jg, 'streichen');
        }
        $ts = null;
        if (\App\Services\Freigabe::fristGesperrt($this->ctx->db)) {
            $ts = \App\Services\Freigabe::bis((string) ($_POST['bis'] ?? ''));
            if ($ts === false) {
                $this->ctx->session->flash('error', 'Das Datum der Nachfrist ist ungültig.');

                return $this->back($jg, 'streichen');
            }
        }
        $r = \App\Services\Kursstreichung::run($this->ctx->db, $jg, $fach, $quarters, (string) $this->ctx->auth->user()['login'], $ts);
        $q = implode('+', array_map(static fn (int $n): string => 'Q' . $n, $quarters));
        AdminLog::add($this->ctx, 'kurs_gestrichen', "{$jg}: {$r['name']} {$q}, {$r['affected']} betroffen, {$r['reopened']} Abgaben geöffnet");
        $this->ctx->session->flash('ok', "{$r['name']} ({$q}) ist aus dem Angebot für {$jg} genommen. {$r['affected']} " . ($r['affected'] === 1 ? 'Schüler hatte den Kurs gewählt und sieht' : 'Schüler hatten den Kurs gewählt und sehen') . ' beim nächsten Öffnen einen Hinweis'
            . ($r['reopened'] ? ", {$r['reopened']} " . ($r['reopened'] === 1 ? 'abgegebene Wahl ist' : 'abgegebene Wahlen sind') . ' wieder geöffnet' : '') . '. Prüfe danach mit „Alle Wahlen neu prüfen“.');

        return $this->back($jg, 'streichen');
    }

    /** Jahrgang nach dem Abitur einfrieren oder wieder öffnen */
    public function archiv(): string
    {
        $jg = $this->postedJahrgang(false);
        if ($jg === '') {
            throw new HttpException(400);
        }
        $an = ($_POST['archiv'] ?? '') === '1';
        Jahrgangsarchiv::set($this->ctx->db, $jg, $an);
        AdminLog::add($this->ctx, 'jahrgang_archiv', $jg . ($an ? ': archiviert' : ': Archivierung aufgehoben'));
        $this->ctx->session->flash('ok', $an
            ? "{$jg} ist archiviert. Schüler und Schule können die Wahlen nur noch ansehen und exportieren."
            : "{$jg} ist nicht mehr archiviert. Wahlen, Pflichtkurse und Kursangebot lassen sich wieder ändern.");

        return $this->back($jg, 'archiv');
    }

    /** @param bool $offen true: Änderungen an einem archivierten Jahrgang ablehnen */
    private function postedJahrgang(bool $offen = true): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $jg = trim((string) ($_POST['jg'] ?? ''));
        if ($jg !== '' && !in_array($jg, Jahrgaenge::all($this->ctx->db), true)) {
            throw new HttpException(400, 'Unbekannter Jahrgang.');
        }
        if ($offen && Jahrgangsarchiv::isArchived($this->ctx->db, $jg)) {
            throw new HttpException(423, "{$jg} ist archiviert. Erst die Archivierung aufheben.");
        }

        return $jg;
    }

    private function back(string $jg, string $anchor): string
    {
        return $this->redirect('/admin/jahrgaenge?jg=' . rawurlencode($jg) . '#' . $anchor);
    }
}
