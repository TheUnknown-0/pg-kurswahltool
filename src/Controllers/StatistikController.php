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
            "SELECT s.summary, s.submitted_at, s.user_id AS has_sel
             FROM users u
             LEFT JOIN school_pdfs p ON p.user_id = u.id AND p.active = 1
             LEFT JOIN selections s ON s.user_id = u.id
             WHERE u.role = 'student' AND {$where}",
            $params,
        );

        $stat = ['students' => count($rows), 'saved' => 0, 'submitted' => 0, 'errors' => 0, 'counted' => 0,
            'kurse' => [], 'sport' => [], 'zusatz' => [], 'lk' => [], 'lkPaare' => [], 'pf3' => [], 'pf4' => [], 'pk5' => [], 'pkForm' => []];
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

        return $stat;
    }
}
