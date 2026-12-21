<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Regeln für selbst gewählte Passwörter. Schüler mindestens 5 Zeichen, Admin- und Lesekonten mindestens 12.
 * Abgelehnt werden außerdem Passwörter, die den Login oder Namen enthalten, nur aus einem Zeichen bestehen
 * oder auf einer kurzen Liste sehr häufiger Passwörter stehen.
 */
final class Passwortregeln
{
    private const HAEUFIG = ['passwort', 'password', 'kennwort', 'qwertz', 'qwerty', 'asdfgh', 'hallo', 'schule', 'paulsen',
        'kurswahl', 'abitur', 'gymnasium', 'berlin', 'fussball', 'iloveyou', 'letmein', 'admin', 'welcome', 'sommer', 'winter'];

    public static function minLength(string $role): int
    {
        return in_array($role, \App\Core\Auth::KONTEN, true) ? 12 : 5;
    }

    /** Fehlertext oder null, wenn das Passwort passt */
    public static function check(string $pw, string $login, string $role, string $name = ''): ?string
    {
        $min = self::minLength($role);
        if (mb_strlen($pw) < $min) {
            return "Das neue Passwort muss mindestens {$min} Zeichen haben.";
        }
        $lower = mb_strtolower($pw);
        if (count(array_unique(mb_str_split($lower))) < 4) {
            return 'Das neue Passwort braucht mindestens vier verschiedene Zeichen.';
        }
        // Login und Namensteile (ab 3 Buchstaben) dürfen nicht vorkommen
        $parts = array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($login . ' ' . $name)) ?: [], static fn (string $p): bool => mb_strlen($p) >= 3);
        foreach ($parts as $p) {
            if (str_contains($lower, $p)) {
                return 'Das neue Passwort darf deinen Namen oder Login nicht enthalten.';
            }
        }
        $core = (string) preg_replace('/[\d\W_]+/u', '', $lower);
        if (in_array($core, self::HAEUFIG, true) || preg_match('/^(0123|1234|2345|3456|4567|5678|6789|9876|8765)/', $lower)) {
            return 'Dieses Passwort ist zu leicht zu erraten. Nimm zum Beispiel drei zufällige Wörter.';
        }

        return null;
    }
}
