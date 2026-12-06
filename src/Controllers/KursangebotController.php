<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Jahrgaenge;
use App\Services\Kursangebot;
use App\Services\Pflicht;

/**
 * Öffentliches Kursangebot je Abiturjahrgang: Fächer nach Aufgabenfeld, Pflichtkurse der Schule,
 * Zusatzkurse und Sportkurse. Liest nur (peek), legt also keine Jahrgangskopie an.
 */
final class KursangebotController extends Controller
{
    public function index(): string
    {
        $this->publicGate();
        $jahrgaenge = Jahrgaenge::upcoming();
        $wunsch = $_GET['jahrgang'] ?? null;
        $jahrgang = is_string($wunsch) && in_array($wunsch, $jahrgaenge, true) ? $wunsch : $jahrgaenge[2];

        $catalog = Kursangebot::catalog();
        $angebot = (new Kursangebot($this->ctx->db))->peek($jahrgang);
        $namen = array_column($catalog['faecher'], 'name', 'id');
        $hinweise = array_column($catalog['faecher'], 'note', 'id');

        $felder = [];
        $nichtAngeboten = [];
        // Aufgabenfelder, Fächer und Hinweise aus public/assets/kursangebot.js (wie im Planer)
        foreach ($catalog['aufgabenfelder'] as $nr => $af) {
            $titel = (string) $af['titel'];
            $untertitel = (string) $af['untertitel'];
            $ids = array_column(array_filter($catalog['faecher'], static fn (array $f): bool => (int) ($f['af'] ?? 0) === (int) $nr), 'id');
            $rows = [];
            foreach ($ids as $id) {
                $sems = $angebot['faecher'][$id] ?? [];
                if ($sems === []) {
                    if (isset($namen[$id])) {
                        $nichtAngeboten[] = $namen[$id];
                    }
                    continue;
                }
                $rows[] = ['name' => $namen[$id] ?? $id, 'sems' => $sems, 'hinweis' => (string) ($hinweise[$id] ?? '')];
            }
            $felder[(int) $nr] = ['titel' => $titel, 'untertitel' => $untertitel, 'rows' => $rows];
        }

        $pflicht = array_map(
            static fn (array $p): array => ['name' => Pflicht::subjects()[$p['id']][0] ?? $p['id'], 'sems' => $p['sems']],
            (new Pflicht($this->ctx->db))->peek($jahrgang),
        );

        $zusatz = [];
        foreach ($catalog['zusatz'] as $z) {
            if (($angebot['zusatz'][$z['id']] ?? []) !== []) {
                $zusatz[] = ['name' => $z['name'], 'sems' => $angebot['zusatz'][$z['id']]];
            }
        }

        $katalog = $angebot['sport']['katalog'] + $catalog['sport']['katalog'];
        $sport = [];
        foreach ($angebot['sport']['sems'] as $i => $codes) {
            $kurse = array_map(static fn (string $c): array => ['code' => $c, 'name' => $katalog[$c] ?? $c], $codes);
            usort($kurse, static fn (array $a, array $b): int => strnatcmp($a['code'], $b['code']));
            $sport[$i + 1] = $kurse;
        }

        return $this->ctx->view->render('kursangebot', [
            'jahrgaenge' => $jahrgaenge,
            'jahrgang' => $jahrgang,
            'felder' => $felder,
            'nichtAngeboten' => $nichtAngeboten,
            'pflicht' => $pflicht,
            'zusatz' => $zusatz,
            'sport' => $sport,
            'title' => 'Kursangebot ' . $jahrgang,
            'active' => 'kursangebot',
        ], 'public');
    }
}
