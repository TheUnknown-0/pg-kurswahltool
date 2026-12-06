<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Bestätigung einer abgegebenen Wahl als PDF: wer, wann, Prüfcode, Prüfungsfächer und Kurse je Halbjahr.
 * Grundlage ist der Eintrag im Verlauf, also genau der Stand, der abgegeben wurde.
 */
final class Bestaetigung
{
    /** @param array<string, mixed> $entry Zeile aus selection_history (event abgabe) */
    public static function pdf(Database $db, array $entry): string
    {
        $u = $db->fetchOne(
            'SELECT u.login, u.display_name, p.name, p.klasse, p.jahrgang, p.schueler_id FROM users u
             LEFT JOIN school_pdfs p ON p.user_id = u.id AND p.active = 1 WHERE u.id = ?',
            [(int) $entry['user_id']],
        ) ?? [];
        $state = json_decode((string) ($entry['state'] ?? ''), true) ?: [];
        $sum = json_decode((string) ($entry['summary'] ?? ''), true) ?: [];
        $roles = is_array($sum['roles'] ?? null) ? $sum['roles'] : [];
        $sems = is_array($sum['sems'] ?? null) ? $sum['sems'] : [];
        $when = date('d.m.Y \u\m H:i \U\h\r', (int) strtotime((string) $entry['created_at']));

        $pdf = new SimplePdf('Bestätigung der Kurswahl');
        $pdf->heading('Bestätigung der Kurswahl')
            ->text('Qualifikationsphase, abgegeben im Kurswahl-Planer der Schule.', 10, false)->space(6)->rule()->space(4)
            ->field('Name', (string) ($u['name'] ?? '') ?: (string) ($state['name'] ?? $u['display_name'] ?? ''))
            ->field('Klasse', (string) (($u['klasse'] ?? '') ?: ($state['klasse'] ?? '')))
            ->field('Jahrgang', (string) (($u['jahrgang'] ?? '') ?: ($state['jahrgang'] ?? '')))
            ->field('Login', (string) ($u['login'] ?? ''))
            ->field('Abgegeben am', $when)
            ->field('Prüfcode', (string) $entry['code'], 12)
            ->space(4)->rule()->space(4)
            ->text('Prüfungsfächer', 12, true)->space(2);
        foreach (['lk1' => '1. Leistungskurs', 'lk2' => '2. Leistungskurs', 'pf3' => '3. Prüfungsfach', 'pf4' => '4. Prüfungsfach', 'pk5' => '5. Prüfungskomponente'] as $k => $label) {
            $pdf->field($label, (string) ($roles[$k] ?? '') ?: '–');
        }
        if (($sum['pkForm'] ?? '') !== '') {
            $pdf->field('Form der 5. PK', (string) $sum['pkForm']);
        }
        $pdf->space(6)->text('Kurse je Halbjahr', 12, true)->space(2);
        foreach ([0, 1, 2, 3] as $i) {
            $list = is_array($sems[$i] ?? null) ? array_map('strval', $sems[$i]) : [];
            $pdf->field('Q' . ($i + 1) . ' (' . count($list) . ' Kurse)', $list ? implode(', ', $list) : '–');
        }
        foreach ((array) ($sum['ersatz'] ?? []) as $kurs => $alt) {
            $pdf->field('Ersatzwunsch', "statt {$kurs}: " . (is_scalar($alt) ? $alt : ''));
        }
        $pdf->space(6)
            ->field('Kurse insgesamt', (string) ($sum['total'] ?? '–'))
            ->field('Jahreswochenstunden', (string) ($sum['hours'] ?? '–'));
        if ((int) ($sum['errors'] ?? 0) > 0) {
            $pdf->space(4)->text('Hinweis: Laut Planer war die Wahl bei der Abgabe noch nicht vollständig zulässig ('
                . (int) $sum['errors'] . ' offene Punkte). Die Schule meldet sich, falls etwas geändert werden muss.', 10);
        }
        $pdf->space(10)->rule()->space(2)
            ->text('Mit dem Prüfcode kann die Schule im Verlauf deiner Wahl nachsehen, dass genau dieser Stand abgegeben wurde. '
                . 'Ändert sich deine Wahl nach einer Freischaltung, gilt die neueste Abgabe mit ihrem eigenen Prüfcode.', 9);

        return $pdf->output();
    }
}
