<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Einstellung: Müssen Schüler ein von der Schule vergebenes Passwort beim ersten Anmelden ändern? */
final class Kontosicherheit
{
    private const SETTING = 'pw_wechsel_pflicht';

    public function __construct(private readonly Database $db)
    {
    }

    public function wechselPflicht(): bool
    {
        return $this->db->fetchValue('SELECT value FROM settings WHERE name = ?', [self::SETTING]) === '1';
    }

    public function setWechselPflicht(bool $on): void
    {
        $this->db->run('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [self::SETTING, $on ? '1' : '0']);
    }
}
