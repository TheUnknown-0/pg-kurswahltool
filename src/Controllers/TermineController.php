<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Termine;

/** Öffentliche Termine zur Kurswahl als Zeitleiste, mit der Abgabefrist aus den Einstellungen. */
final class TermineController extends Controller
{
    private const WOCHENTAGE = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
    private const MONATE = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    public function index(): string
    {
        $this->publicGate();
        $termine = (new Termine($this->ctx->db))->oeffentlich();

        // Nach Monaten gruppiert; der erste kommende Termin wird als „Als Nächstes“ markiert
        $monate = [];
        $naechster = null;
        foreach ($termine as $i => $t) {
            if ($naechster === null && !$t['vergangen']) {
                $naechster = $i;
            }
            $monate[self::monat($t['datum'])][] = $t + ['naechster' => $naechster === $i];
        }

        return $this->ctx->view->render('termine', [
            'monate' => $monate,
            'title' => 'Termine',
            'active' => 'termine',
        ], 'public');
    }

    /** z. B. „Di., 12.01.2027, 18:00 Uhr“ (ohne Uhrzeit: „Di., 12.01.2027“); unabhängig von der Locale. */
    public static function datum(string $datum, string $zeit = ''): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $datum);
        if ($d === false) {
            return $datum;
        }
        $out = self::WOCHENTAGE[(int) $d->format('w')] . ', ' . $d->format('d.m.Y');

        return $zeit !== '' ? $out . ', ' . $zeit . ' Uhr' : $out;
    }

    /** Für die Zeitleiste: Tag und Wochentag getrennt, z. B. ['12', 'Di.'] */
    public static function tag(string $datum): array
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $datum);

        return $d === false ? ['', ''] : [$d->format('j'), self::WOCHENTAGE[(int) $d->format('w')]];
    }

    /** z. B. „Januar 2027“ */
    public static function monat(string $datum): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $datum);

        return $d === false ? '' : self::MONATE[(int) $d->format('n')] . ' ' . $d->format('Y');
    }
}
