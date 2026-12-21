<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Ablauf der Passwörter von Admin- und Lesekonten: Nach 100 Tagen verlangt die nächste Anmeldung ein neues.
 * Ein Konto ohne Änderungsdatum hat noch das Startpasswort aus der .env (oder es wurde vom Server aus
 * wiederhergestellt) und muss es gleich bei der ersten Anmeldung ersetzen.
 * Schüler- und Vorführkonten sind nicht betroffen.
 */
final class Passwortablauf
{
    public const TAGE = 100;

    /** So viele Tage vor dem Ablauf weist die Anmeldung darauf hin */
    public const VORWARNUNG = 14;

    private const ROLLEN = ['admin', 'leser', 'feedback'];

    public static function betrifft(string $role): bool
    {
        return in_array($role, self::ROLLEN, true);
    }

    /** Muss dieses Konto bei der nächsten Anmeldung ein neues Passwort wählen? */
    public static function faellig(string $role, ?string $changedAt, ?int $now = null): bool
    {
        if (!self::betrifft($role)) {
            return false;
        }
        $rest = self::resttage($role, $changedAt, $now);

        return $rest === null || $rest <= 0;
    }

    /**
     * Tage, die das Passwort noch gilt, angefangene Tage zählen mit (0 oder weniger = abgelaufen).
     * null, wenn das Konto nicht betroffen ist oder noch das Startpasswort hat.
     */
    public static function resttage(string $role, ?string $changedAt, ?int $now = null): ?int
    {
        if (!self::betrifft($role) || $changedAt === null || $changedAt === '') {
            return null;
        }
        $seit = strtotime($changedAt);
        if ($seit === false) {
            return null;
        }

        return (int) ceil(($seit + self::TAGE * 86400 - ($now ?? time())) / 86400);
    }

    /** Hat das Konto noch das Startpasswort (nie selbst geändert oder vom Server wiederhergestellt)? */
    public static function startpasswort(string $role, ?string $changedAt): bool
    {
        return self::betrifft($role) && ($changedAt === null || $changedAt === '');
    }
}
