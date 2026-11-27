<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Termine zur Kurswahl, vom Admin gepflegt (Datum, optional Uhrzeit, Text). Öffentlich angezeigt,
 * zusammen mit der Abgabefrist aus den Einstellungen.
 *
 * Gespeichert als JSON-Liste in settings.termine: [{"datum":"2027-01-12","zeit":"18:00","text":"Elternabend"}, …]
 */
final class Termine
{
    private const NAME = 'termine';
    public const MAX = 40;

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Alle gespeicherten Termine, nach Datum sortiert.
     *
     * @return list<array{datum: string, zeit: string, text: string}>
     */
    public function all(): array
    {
        $raw = $this->db->fetchValue('SELECT value FROM settings WHERE name = ?', [self::NAME]);

        return self::clean(is_string($raw) ? json_decode($raw, true) : []);
    }

    /** @param mixed $list Liste von {datum, zeit, text}; Ungültiges wird verworfen */
    public function save(mixed $list): void
    {
        $this->db->run(
            'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
            [self::NAME, json_encode(self::clean($list), JSON_UNESCAPED_UNICODE)],
        );
    }

    /**
     * Für die öffentliche Seite: alle Termine plus die Abgabefrist (frist = true), nach Datum sortiert;
     * vergangen = true für Termine vor heute.
     *
     * @return list<array{datum: string, zeit: string, text: string, frist: bool, vergangen: bool}>
     */
    public function oeffentlich(): array
    {
        $out = array_map(static fn (array $t): array => $t + ['frist' => false], $this->all());
        $d = (new Deadline($this->db))->settings()['deadline'];
        if ($d !== null) {
            $ts = (int) strtotime($d);
            $out[] = ['datum' => date('Y-m-d', $ts), 'zeit' => date('H:i', $ts), 'text' => 'Abgabefrist der Kurswahl im Planer', 'frist' => true];
        }
        usort($out, static fn (array $a, array $b): int => [$a['datum'], $a['zeit']] <=> [$b['datum'], $b['zeit']]);
        $today = date('Y-m-d');

        return array_map(static fn (array $t): array => $t + ['vergangen' => $t['datum'] < $today], $out);
    }

    /** @return list<array{datum: string, zeit: string, text: string}> */
    private static function clean(mixed $list): array
    {
        $out = [];
        foreach (is_array($list) ? $list : [] as $t) {
            if (!is_array($t)) {
                continue;
            }
            $datum = trim((string) ($t['datum'] ?? ''));
            $zeit = trim((string) ($t['zeit'] ?? ''));
            $text = trim((string) preg_replace('/\s+/u', ' ', (string) ($t['text'] ?? '')));
            $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $datum);
            if ($dt === false || $dt->format('Y-m-d') !== $datum || $text === '') {
                continue;
            }
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $zeit) !== 1) {
                $zeit = '';
            }
            $out[] = ['datum' => $datum, 'zeit' => $zeit, 'text' => mb_substr($text, 0, 200)];
            if (count($out) >= self::MAX) {
                break;
            }
        }
        usort($out, static fn (array $a, array $b): int => [$a['datum'], $a['zeit']] <=> [$b['datum'], $b['zeit']]);

        return $out;
    }
}
