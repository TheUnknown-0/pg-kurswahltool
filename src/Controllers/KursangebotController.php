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
    /** Aufgabenfelder wie SUBJECTS/AF_NAMES in public/assets/planer.js: Nummer => [Titel, Untertitel, Fächer] */
    public const AUFGABENFELDER = [
        1 => ['Aufgabenfeld I', 'sprachlich-literarisch-künstlerisch', ['de', 'en', 'fr', 'la', 'sp', 'mu', 'ku', 'ds']],
        2 => ['Aufgabenfeld II', 'gesellschaftswissenschaftlich', ['ge', 'geb', 'pw', 'pwb', 'geo', 'phi', 'psy', 'sw']],
        3 => ['Aufgabenfeld III', 'mathematisch-naturwissenschaftlich-technisch', ['ma', 'ph', 'ch', 'bi', 'inf']],
    ];

    /** Kurze Hinweise wie in planer.js (note) */
    public const HINWEISE = [
        'ds' => 'nur Grundkurs, nur als Referenzfach der 5. PK',
        'geb' => 'für den bilingualen Zug',
        'pwb' => 'für den bilingualen Zug',
        'psy' => 'kein Prüfungsfach',
        'sw' => 'nur als 2. Leistungskurs, mit Wahlpflicht in Klasse 10',
        'inf' => 'nur mit Wahlpflicht in Klasse 10',
    ];

    public function index(): string
    {
        $this->publicGate();
        $jahrgaenge = Jahrgaenge::upcoming();
        $wunsch = $_GET['jahrgang'] ?? null;
        $jahrgang = is_string($wunsch) && in_array($wunsch, $jahrgaenge, true) ? $wunsch : $jahrgaenge[2];

        $catalog = Kursangebot::catalog();
        $angebot = (new Kursangebot($this->ctx->db))->peek($jahrgang);
        $namen = array_column($catalog['faecher'], 'name', 'id');

        $felder = [];
        $nichtAngeboten = [];
        foreach (self::AUFGABENFELDER as $nr => [$titel, $untertitel, $ids]) {
            $rows = [];
            foreach ($ids as $id) {
                $sems = $angebot['faecher'][$id] ?? [];
                if ($sems === []) {
                    if (isset($namen[$id])) {
                        $nichtAngeboten[] = $namen[$id];
                    }
                    continue;
                }
                $rows[] = ['name' => $namen[$id] ?? $id, 'sems' => $sems, 'hinweis' => self::HINWEISE[$id] ?? ''];
            }
            $felder[$nr] = ['titel' => $titel, 'untertitel' => $untertitel, 'rows' => $rows];
        }

        $pflicht = array_map(
            static fn (array $p): array => ['name' => Pflicht::SUBJECTS[$p['id']][0] ?? $p['id'], 'sems' => $p['sems']],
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
