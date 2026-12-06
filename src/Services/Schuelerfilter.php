<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Filter der Schülerliste (Suche, Status, Klasse, Jahrgang). Gemeinsam für Übersicht, Sammelaktionen,
 * Exporte und die Liste „noch nicht abgegeben“, damit überall dieselben Schüler gemeint sind.
 */
final class Schuelerfilter
{
    public const FROM = 'FROM users u
             LEFT JOIN school_pdfs p ON p.user_id = u.id AND p.active = 1
             LEFT JOIN selections s ON s.user_id = u.id';

    public const STATUS = [
        'ohne-pdf' => 'ohne Schul-PDF',
        'ohne-wahl' => 'ohne gespeicherte Wahl',
        'abgegeben' => 'abgegeben',
        'nicht-abgegeben' => 'nicht abgegeben',
        'fehler' => 'Wahl mit Fehlern',
    ];

    /** Wert für „Schüler ohne Klasse“ (ohne Schul-PDF oder ohne Klassenangabe) */
    public const OHNE = '-';

    /**
     * @param array<string, mixed> $in z. B. $_GET mit q, filter, klasse, jg
     * @return array{0: string, 1: list<mixed>} WHERE-Bedingung (mit u, p, s) und Parameter
     */
    public static function where(array $in): array
    {
        $where = "u.role = 'student'";
        $params = [];
        $q = trim((string) ($in['q'] ?? ''));
        if ($q !== '') {
            $where .= ' AND (u.login LIKE ? OR u.display_name LIKE ? OR p.name LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        $where .= match ((string) ($in['filter'] ?? '')) {
            'ohne-pdf' => ' AND p.id IS NULL',
            'ohne-wahl' => ' AND s.user_id IS NULL',
            'abgegeben' => ' AND s.submitted_at IS NOT NULL',
            'nicht-abgegeben' => ' AND s.submitted_at IS NULL',
            'fehler' => " AND JSON_VALUE(s.summary, '$.errors') > 0",
            default => '',
        };
        $klasse = (string) ($in['klasse'] ?? '');
        if ($klasse === self::OHNE) {
            $where .= " AND COALESCE(p.klasse, '') = ''";
        } elseif ($klasse !== '') {
            $where .= ' AND p.klasse = ?';
            $params[] = $klasse;
        }
        $jg = (string) ($in['jg'] ?? '');
        if ($jg === self::OHNE) {
            $where .= " AND COALESCE(p.jahrgang, '') = ''";
        } elseif ($jg !== '') {
            $where .= ' AND p.jahrgang = ?';
            $params[] = $jg;
        }

        return [$where, $params];
    }

    /** Nur die gesetzten Filter, z. B. für Links und versteckte Felder */
    public static function params(array $in): array
    {
        return array_filter([
            'q' => trim((string) ($in['q'] ?? '')),
            'filter' => isset(self::STATUS[(string) ($in['filter'] ?? '')]) ? (string) $in['filter'] : '',
            'klasse' => (string) ($in['klasse'] ?? ''),
            'jg' => (string) ($in['jg'] ?? ''),
        ], static fn (string $v): bool => $v !== '');
    }

    /** Kurze Beschreibung für Protokoll und Dateinamen, z. B. „Klasse 10a, abgegeben“ */
    public static function describe(array $in): string
    {
        $p = self::params($in);
        $parts = [];
        if (isset($p['jg'])) {
            $parts[] = $p['jg'] === self::OHNE ? 'ohne Jahrgang' : $p['jg'];
        }
        if (isset($p['klasse'])) {
            $parts[] = $p['klasse'] === self::OHNE ? 'ohne Klasse' : 'Klasse ' . $p['klasse'];
        }
        if (isset($p['filter'])) {
            $parts[] = self::STATUS[$p['filter']];
        }
        if (isset($p['q'])) {
            $parts[] = 'Suche „' . $p['q'] . '“';
        }

        return $parts === [] ? 'alle' : implode(', ', $parts);
    }

    /** @return list<string> Klassen aus den zugeordneten Schul-PDFs, natürlich sortiert */
    public static function klassen(Database $db): array
    {
        $k = array_column($db->fetchAll("SELECT DISTINCT klasse FROM school_pdfs WHERE active = 1 AND user_id IS NOT NULL AND klasse <> ''"), 'klasse');
        natcasesort($k);

        return array_values($k);
    }

    /** @return list<string> Jahrgänge aus den zugeordneten Schul-PDFs */
    public static function jahrgaenge(Database $db): array
    {
        $j = array_column($db->fetchAll("SELECT DISTINCT jahrgang FROM school_pdfs WHERE active = 1 AND user_id IS NOT NULL AND jahrgang <> ''"), 'jahrgang');
        sort($j);

        return $j;
    }

    /**
     * Stand je Klasse für die Übersicht.
     *
     * @return list<array{klasse: string, n: int, saved: int, submitted: int, errors: int}>
     */
    public static function fortschritt(Database $db): array
    {
        $rows = $db->fetchAll(
            "SELECT COALESCE(NULLIF(p.klasse, ''), '') AS klasse, COUNT(*) AS n, COUNT(s.user_id) AS saved,
                    SUM(s.submitted_at IS NOT NULL) AS submitted, SUM(COALESCE(JSON_VALUE(s.summary, '$.errors'), 0) > 0) AS errors
             " . self::FROM . " WHERE u.role = 'student' GROUP BY 1",
        );
        $rows = array_map(static fn (array $r): array => ['klasse' => (string) $r['klasse'], 'n' => (int) $r['n'], 'saved' => (int) $r['saved'],
            'submitted' => (int) $r['submitted'], 'errors' => (int) $r['errors']], $rows);
        usort($rows, static fn (array $a, array $b): int => $a['klasse'] === '' ? 1 : ($b['klasse'] === '' ? -1 : strnatcasecmp($a['klasse'], $b['klasse'])));

        return $rows;
    }
}
