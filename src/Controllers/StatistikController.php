<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminLog;
use App\Services\Download;
use App\Services\Jahrgaenge;

/**
 * Kursstatistik für die Planung: belegte Kurse je Halbjahr, Leistungskurse, Prüfungsfächer.
 * Grundlage ist die Kurzfassung, die der Planer beim Speichern mitschickt.
 */
final class StatistikController extends Controller
{
    /** Einstellung: Kurse mit weniger Teilnehmern (aber mindestens einem) werden markiert; 0 = aus */
    private const MIN_SETTING = 'kurs_mindestgroesse';

    public function index(): string
    {
        $this->ctx->auth->requireAdmin();
        $db = $this->ctx->db;
        $jahrgaenge = $this->jahrgaenge();
        $jg = (string) ($_GET['jg'] ?? ($jahrgaenge[0] ?? ''));
        $nurAbgegeben = ($_GET['nur'] ?? '') === 'abgegeben';

        return $this->ctx->view->render('admin/statistik', [
            'title' => 'Statistik', 'subtitle' => 'Administration', 'nav' => 'statistik',
            'jahrgaenge' => $jahrgaenge, 'jg' => $jg, 'nurAbgegeben' => $nurAbgegeben, 'stat' => $this->compute($jg, $nurAbgegeben),
            'min' => $this->min(),
            'mq' => max(1, min(4, (int) ($_GET['mq'] ?? 1))),
            'flashes' => $this->ctx->session->pullFlashes(),
            'ohnePdf' => (int) $db->fetchValue("SELECT COUNT(*) FROM users u LEFT JOIN school_pdfs p ON p.user_id = u.id AND p.active = 1 WHERE u.role = 'student' AND p.id IS NULL"),
        ]);
    }

    /** Statistik des Jahrgangs als CSV (Excel: UTF-8 mit BOM, Semikolon), Abschnitte untereinander */
    public function csv(): string
    {
        $this->ctx->auth->requireAdmin();
        $jg = (string) ($_GET['jg'] ?? '');
        $nur = ($_GET['nur'] ?? '') === 'abgegeben';
        $s = $this->compute($jg, $nur);
        $min = $this->min();
        $rows = [['Kursstatistik', $jg === '' ? 'Schüler ohne Schul-PDF' : $jg, $nur ? 'nur abgegebene Wahlen' : 'alle gespeicherten Wahlen', 'Stand ' . date('d.m.Y H:i')],
            ['Schüler', $s['students'], 'gespeichert', $s['saved'], 'abgegeben', $s['submitted'], 'ausgewertet', $s['counted'], 'mit Fehlern', $s['errors']]];
        foreach (['kurse' => 'Kurse je Halbjahr', 'sport' => 'Sportkurse', 'zusatz' => 'Zusatzkurse'] as $g => $title) {
            $rows[] = [];
            $rows[] = [$title, 'Q1', 'Q2', 'Q3', 'Q4', $min > 0 ? "unter {$min}" : ''];
            foreach ($s[$g] as $name => $n) {
                $unter = $min > 0 ? implode(', ', array_keys(array_filter(array_combine(['Q1', 'Q2', 'Q3', 'Q4'], $n), static fn (int $v): bool => $v > 0 && $v < $min))) : '';
                $rows[] = [$name, ...$n, $unter];
            }
        }
        foreach (['lk' => 'Leistungskurse', 'lkPaare' => 'LK-Kombinationen', 'pf3' => '3. Prüfungsfach', 'pf4' => '4. Prüfungsfach', 'pk5' => 'Referenzfach 5. PK', 'pkForm' => 'Form der 5. PK'] as $g => $title) {
            $rows[] = [];
            $rows[] = [$title, 'Anzahl'];
            foreach ($s[$g] as $name => $n) {
                $rows[] = [$name, $n];
            }
        }
        foreach ($s['ersatz'] as $kurs => $alts) {
            $rows[] = [];
            $rows[] = ["Ersatzwünsche für {$kurs}", 'Anzahl'];
            foreach ($alts as $alt => $n) {
                $rows[] = [$alt, $n];
            }
        }
        foreach ($s['matrix'] as $i => $m) {
            $names = array_keys($m);
            $rows[] = [];
            $rows[] = ['Kombinationen Q' . ($i + 1) . ' (gemeinsame Schüler; Diagonale = Kursgröße)', ...$names];
            foreach ($names as $a) {
                $rows[] = [$a, ...array_map(static fn (string $b): int => $m[$a][$b] ?? 0, $names)];
            }
        }
        AdminLog::add($this->ctx, 'export', 'Statistik (CSV): ' . ($jg === '' ? 'ohne Schul-PDF' : $jg) . ($nur ? ', nur abgegebene' : ''));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: ' . Download::attachment('Kursstatistik_' . preg_replace('/[^A-Za-z0-9]+/', '_', $jg ?: 'ohne_PDF') . '_' . date('Y-m-d_Hi') . '.csv'));

        return Download::csv($rows);
    }

    public function saveMin(): string
    {
        $this->ctx->auth->requireAdmin();
        $this->verifyCsrf();
        $min = max(0, min(99, (int) ($_POST['min'] ?? 0)));
        $this->ctx->db->run('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [self::MIN_SETTING, (string) $min]);
        AdminLog::add($this->ctx, 'mindestgroesse', (string) $min);
        $this->ctx->session->flash('ok', $min > 0 ? "Kurse mit weniger als {$min} Schülern werden markiert." : 'Markierung kleiner Kurse ausgeschaltet.');
        $back = '/admin/statistik?jg=' . rawurlencode((string) ($_POST['jg'] ?? '')) . (($_POST['nur'] ?? '') === 'abgegeben' ? '&nur=abgegeben' : '');

        return $this->redirect($back);
    }

    private function min(): int
    {
        return (int) ($this->ctx->db->fetchValue('SELECT value FROM settings WHERE name = ?', [self::MIN_SETTING]) ?? 0);
    }

    /** @return list<string> */
    private function jahrgaenge(): array
    {
        return array_values(array_intersect(
            Jahrgaenge::all($this->ctx->db),
            array_column($this->ctx->db->fetchAll("SELECT DISTINCT jahrgang FROM school_pdfs WHERE active = 1 AND user_id IS NOT NULL AND jahrgang <> ''"), 'jahrgang'),
        ));
    }

    /** @return array<string, mixed> */
    private function compute(string $jg, bool $nurAbgegeben): array
    {
        $db = $this->ctx->db;

        // Schüler des Jahrgangs (über ihre Schul-PDF); "" = Schüler ohne Schul-PDF
        [$where, $params] = $jg === ''
            ? ['p.id IS NULL', []]
            : ['p.jahrgang = ?', [$jg]];
        $rows = $db->fetchAll(
            "SELECT u.login, u.display_name, p.name, p.klasse, s.summary, s.submitted_at, s.user_id AS has_sel
             FROM users u
             LEFT JOIN school_pdfs p ON p.user_id = u.id AND p.active = 1
             LEFT JOIN selections s ON s.user_id = u.id
             WHERE u.role = 'student' AND {$where}",
            $params,
        );

        $stat = ['students' => count($rows), 'saved' => 0, 'submitted' => 0, 'errors' => 0, 'counted' => 0,
            'kurse' => [], 'sport' => [], 'zusatz' => [], 'lk' => [], 'lkPaare' => [], 'pf3' => [], 'pf4' => [], 'pk5' => [], 'pkForm' => [],
            // Je Halbjahr: wie viele Schüler zwei Kurse zugleich belegen (für die Bänder im Stundenplan); LK und GK getrennt
            'matrix' => [[], [], [], []], 'ersatz' => [],
            // Auslandsjahr: Anzahl je Antwort und die Liste derer, die eines planen (mit E-Mail-Adresse)
            'auslandZahl' => ['ja' => 0, 'nein' => 0, 'offen' => 0], 'ausland' => []];
        $inc = static function (array &$a, string $k, int $by = 1): void { $a[$k] = ($a[$k] ?? 0) + $by; };
        foreach ($rows as $r) {
            if ($r['has_sel'] !== null) {
                $stat['saved']++;
            }
            if ($r['submitted_at'] !== null) {
                $stat['submitted']++;
            }
            $sum = $r['summary'] ? json_decode((string) $r['summary'], true) : null;
            if (!is_array($sum) || ($nurAbgegeben && $r['submitted_at'] === null)) {
                continue;
            }
            $stat['counted']++;
            if (($sum['errors'] ?? 0) > 0) {
                $stat['errors']++;
            }
            foreach (($sum['sems'] ?? []) as $i => $names) {
                foreach ((array) $names as $name) {
                    $group = str_starts_with($name, 'Sport ') ? 'sport' : (str_starts_with($name, 'Zusatzkurs ') ? 'zusatz' : 'kurse');
                    $label = preg_replace('/^(Sport|Zusatzkurs) /', '', $name);
                    $stat[$group][$label] ??= [0, 0, 0, 0];
                    $stat[$group][$label][$i]++;
                }
            }
            $roles = $sum['roles'] ?? [];
            $lks = array_filter([(string) ($roles['lk1'] ?? ''), (string) ($roles['lk2'] ?? '')]);
            foreach (($sum['sems'] ?? []) as $i => $names) {
                if (!is_int($i) || $i < 0 || $i > 3) {
                    continue;
                }
                $labels = array_values(array_unique(array_map(static fn (mixed $n): string => in_array((string) $n, $lks, true) ? $n . ' (LK)' : (string) $n, (array) $names)));
                foreach ($labels as $x => $a) {
                    $stat['matrix'][$i][$a][$a] = ($stat['matrix'][$i][$a][$a] ?? 0) + 1;
                    for ($y = $x + 1; $y < count($labels); $y++) {
                        $b = $labels[$y];
                        $stat['matrix'][$i][$a][$b] = ($stat['matrix'][$i][$a][$b] ?? 0) + 1;
                        $stat['matrix'][$i][$b][$a] = ($stat['matrix'][$i][$b][$a] ?? 0) + 1;
                    }
                }
            }
            $aus = (string) ($sum['ausland'] ?? '');
            $stat['auslandZahl'][in_array($aus, ['ja', 'nein'], true) ? $aus : 'offen']++;
            if ($aus === 'ja') {
                $stat['ausland'][] = [
                    'name' => (string) ($r['name'] ?: ($r['display_name'] ?: $r['login'])),
                    'klasse' => (string) ($r['klasse'] ?? ''),
                    'mail' => is_string($sum['auslandMail'] ?? null) ? mb_substr($sum['auslandMail'], 0, 120) : '',
                ];
            }
            foreach ((array) ($sum['ersatz'] ?? []) as $kurs => $alt) {
                $stat['ersatz'][(string) $kurs][(string) $alt] = ($stat['ersatz'][(string) $kurs][(string) $alt] ?? 0) + 1;
            }
            foreach (['lk1', 'lk2'] as $r2) {
                if (($roles[$r2] ?? '') !== '') {
                    $inc($stat['lk'], $roles[$r2]);
                }
            }
            if (($roles['lk1'] ?? '') !== '' && ($roles['lk2'] ?? '') !== '') {
                $inc($stat['lkPaare'], $roles['lk1'] . ' + ' . $roles['lk2']);
            }
            foreach (['pf3', 'pf4', 'pk5'] as $r2) {
                if (($roles[$r2] ?? '') !== '') {
                    $inc($stat[$r2], $roles[$r2]);
                }
            }
            if (($sum['pkForm'] ?? '') !== '') {
                $inc($stat['pkForm'], $sum['pkForm']);
            }
        }
        foreach (['kurse', 'sport', 'zusatz'] as $g) {
            uasort($stat[$g], static fn (array $a, array $b): int => array_sum($b) <=> array_sum($a));
        }
        foreach (['lk', 'lkPaare', 'pf3', 'pf4', 'pk5', 'pkForm'] as $g) {
            arsort($stat[$g]);
        }
        // Matrix: Kurse nach Größe sortieren
        foreach ($stat['matrix'] as $i => $m) {
            uksort($m, static fn (string $a, string $b): int => [$m[$b][$b], $a] <=> [$m[$a][$a], $b]);
            $stat['matrix'][$i] = $m;
        }
        usort($stat['ausland'], static fn (array $a, array $b): int => [$a['klasse'], $a['name']] <=> [$b['klasse'], $b['name']]);
        foreach ($stat['ersatz'] as $k => $alts) {
            arsort($alts);
            $stat['ersatz'][$k] = $alts;
        }

        return $stat;
    }
}
