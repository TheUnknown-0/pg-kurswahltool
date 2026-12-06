<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Ein Kurs kommt nicht zustande: Er verschwindet aus dem Kursangebot des Jahrgangs (für die gewählten Halbjahre),
 * jeder Schüler, der ihn gewählt hat, bekommt einen Hinweis im Planer, und abgegebene Wahlen werden wieder
 * geöffnet (nach Fristende mit Nachfrist), damit er umwählen kann.
 */
final class Kursstreichung
{
    /**
     * @param list<int> $quarters Halbjahre 1–4
     * @return array{affected: int, reopened: int, name: string}
     */
    public static function run(Database $db, string $jahrgang, string $fachId, array $quarters, string $actor, ?int $nachfrist): array
    {
        $names = array_column(Kursangebot::catalog()['faecher'], 'name', 'id');
        $name = $names[$fachId] ?? $fachId;
        $angebot = new Kursangebot($db);
        $a = $angebot->forJahrgang($jahrgang);
        $rest = array_values(array_diff($a['faecher'][$fachId] ?? [], $quarters));
        $a['faecher'][$fachId] = $rest;
        if ($rest === []) {
            $a['unsicher'] = array_values(array_diff($a['unsicher'] ?? [], [$fachId]));
        }
        $angebot->store($jahrgang, $a);

        $q = implode(' und ', array_map(static fn (int $n): string => 'Q' . $n, $quarters));
        $rows = $db->fetchAll(
            "SELECT u.id, u.login, s.state, s.submitted_at FROM users u
             JOIN school_pdfs p ON p.user_id = u.id AND p.active = 1 AND p.jahrgang = ?
             JOIN selections s ON s.user_id = u.id WHERE u.role = 'student'",
            [$jahrgang],
        );
        $affected = 0;
        $reopened = 0;
        foreach ($rows as $r) {
            $state = json_decode((string) $r['state'], true);
            $sem = is_array($state['sem'][$fachId] ?? null) ? $state['sem'][$fachId] : [];
            if (!array_filter($quarters, static fn (int $n): bool => ($sem[$n - 1] ?? false) === true)) {
                continue;
            }
            $affected++;
            $alt = (string) ($state['ersatz'][$fachId] ?? '');
            $text = "Der Kurs {$name} kommt in {$q} nicht zustande."
                . ($alt !== '' && isset($names[$alt]) ? " Als Ersatz hattest du {$names[$alt]} angegeben." : '')
                . ' Bitte passe deine Wahl an' . ($r['submitted_at'] !== null ? ' und gib sie erneut ab.' : '.');
            $db->run('INSERT INTO hinweise (user_id, text) VALUES (?, ?)', [(int) $r['id'], $text]);
            if ($r['submitted_at'] !== null || $nachfrist !== null) {
                Freigabe::apply($db, (int) $r['id'], $actor, $nachfrist);
                $reopened += $r['submitted_at'] !== null ? 1 : 0;
            }
        }

        return ['affected' => $affected, 'reopened' => $reopened, 'name' => $name];
    }
}
