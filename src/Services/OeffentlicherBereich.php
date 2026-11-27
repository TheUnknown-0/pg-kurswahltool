<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Öffentlicher Bereich (Startseite, Erklärvideo, Leitfaden, Kursangebot, Termine, Planer zum Ausprobieren).
 * Standardmäßig offen; der Admin kann ihn in den Einstellungen schließen. Geschlossen sehen nur angemeldete
 * Konten die Seiten, alle anderen landen auf der Anmeldung.
 */
final class OeffentlicherBereich
{
    private const NAME = 'oeffentlicher_bereich';

    public function __construct(private readonly Database $db)
    {
    }

    public function isOpen(): bool
    {
        return $this->db->fetchValue('SELECT value FROM settings WHERE name = ?', [self::NAME]) !== '0';
    }

    public function setOpen(bool $open): void
    {
        $this->db->run(
            'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
            [self::NAME, $open ? '1' : '0'],
        );
        // Der Schalter aus Version 1.2.0 (nur Hilfeseite) ist damit abgelöst
        $this->db->run("DELETE FROM settings WHERE name = 'hilfe_oeffentlich'");
    }
}
