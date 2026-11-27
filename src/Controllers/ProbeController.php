<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Jahrgaenge;
use App\Services\PlanerPage;

/**
 * Planer zum Ausprobieren ohne Anmeldung (öffentlicher Bereich). Alle Regeln, Assistent und Druck des
 * Übersichtsplans; die Planung bleibt im Browser. Kurswahlformular, Abgabe und Speichern gibt es nur
 * nach der Anmeldung unter /planer.
 */
final class ProbeController extends Controller
{
    public function index(): string
    {
        $this->publicGate();
        $jahrgaenge = Jahrgaenge::upcoming();
        // Vorgabe: der Jahrgang, der gerade in Klasse 10 wählt
        $klasse10 = $jahrgaenge[2] ?? $jahrgaenge[array_key_last($jahrgaenge)];
        $wunsch = $_GET['jahrgang'] ?? null;
        $jahrgang = is_string($wunsch) && in_array($wunsch, $jahrgaenge, true) ? $wunsch : $klasse10;

        return PlanerPage::renderProbe($this->ctx, $jahrgang, $jahrgaenge, $klasse10);
    }
}
