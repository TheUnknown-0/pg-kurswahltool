<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Danksagung unten auf den öffentlichen Seiten und der Anmeldung: Unterstützer mit kleinem Logo, Name, kurzem Text
 * und freiwilligem Link. Logos werden geprüft (PNG, JPEG, GIF oder WebP, höchstens MAX_LOGO Bytes) und als Base64
 * in der Datenbank gespeichert; ausgeliefert werden sie über /danksagung/{id}/logo.
 */
final class Danksagung
{
    public const MAX_LOGO = 512 * 1024;
    public const MAX_NAME = 120;
    public const MAX_TEXT = 300;
    public const TITEL_STANDARD = 'Mit Dank an';

    /** Erlaubte Bildtypen: IMAGETYPE_* => MIME-Typ (kein SVG, das könnte Skripte enthalten) */
    private const TYPEN = [
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_GIF => 'image/gif',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array{id: int, name: string, text: string, link: string, hat_logo: bool, version: string}> */
    public function all(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, name, text, link, logo_mime IS NOT NULL AS hat_logo, UNIX_TIMESTAMP(updated_at) AS version
               FROM danksagung ORDER BY position, id',
        );

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'], 'name' => (string) $r['name'], 'text' => (string) $r['text'], 'link' => (string) $r['link'],
            'hat_logo' => (bool) $r['hat_logo'], 'version' => (string) $r['version'],
        ], $rows);
    }

    public function titel(): string
    {
        $t = $this->db->fetchValue("SELECT value FROM settings WHERE name = 'dank_titel'");

        return is_string($t) && trim($t) !== '' ? $t : self::TITEL_STANDARD;
    }

    public function saveTitel(string $titel): void
    {
        $this->db->run(
            "INSERT INTO settings (name, value) VALUES ('dank_titel', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)",
            [mb_substr(trim($titel), 0, 80)],
        );
    }

    /**
     * Prüft Name, Text und Link. Gibt eine Fehlermeldung zurück oder null.
     */
    public static function check(string $name, string $text, string $link): ?string
    {
        if (trim($name) === '') {
            return 'Bitte einen Namen eintragen.';
        }
        if (mb_strlen(trim($name)) > self::MAX_NAME) {
            return 'Der Name darf höchstens ' . self::MAX_NAME . ' Zeichen lang sein.';
        }
        if (mb_strlen(trim($text)) > self::MAX_TEXT) {
            return 'Der Text darf höchstens ' . self::MAX_TEXT . ' Zeichen lang sein.';
        }
        if (!Datenschutz::validUrl(trim($link))) {
            return 'Der Link muss mit http:// oder https:// beginnen.';
        }

        return null;
    }

    /**
     * Liest ein hochgeladenes Logo. null = keine Datei gewählt; sonst [mime, base64] oder eine Fehlermeldung.
     *
     * @param array<string, mixed>|null $file Eintrag aus $_FILES
     * @return array{0: string, 1: string}|string|null
     */
    public static function readLogo(?array $file): array|string|null
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($file === null || $error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return 'Das Logo ist zu groß (höchstens ' . (self::MAX_LOGO / 1024) . ' KB).';
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($error !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) {
            return 'Das Logo konnte nicht hochgeladen werden.';
        }

        return self::logoFromFile($tmp);
    }

    /**
     * Prüft eine Bilddatei (auch für Tests ohne Upload).
     *
     * @return array{0: string, 1: string}|string [mime, base64] oder Fehlermeldung
     */
    public static function logoFromFile(string $path): array|string
    {
        $size = (int) @filesize($path);
        if ($size <= 0) {
            return 'Die Logo-Datei ist leer.';
        }
        if ($size > self::MAX_LOGO) {
            return 'Das Logo ist zu groß (höchstens ' . (self::MAX_LOGO / 1024) . ' KB).';
        }
        $info = @getimagesize($path);
        if ($info === false || !isset(self::TYPEN[$info[2]])) {
            return 'Als Logo gehen nur PNG, JPEG, GIF oder WebP.';
        }
        if ($info[0] < 1 || $info[1] < 1 || $info[0] > 4000 || $info[1] > 4000) {
            return 'Das Logo darf höchstens 4000 × 4000 Pixel groß sein.';
        }

        return [self::TYPEN[$info[2]], base64_encode((string) file_get_contents($path))];
    }

    /** @param array{0: string, 1: string}|null $logo */
    public function add(string $name, string $text, string $link, ?array $logo): int
    {
        $pos = (int) $this->db->fetchValue('SELECT COALESCE(MAX(position), 0) + 1 FROM danksagung');
        $this->db->run(
            'INSERT INTO danksagung (name, text, link, logo_mime, logo_data, position) VALUES (?, ?, ?, ?, ?, ?)',
            [trim($name), trim($text), trim($link), $logo[0] ?? null, $logo[1] ?? null, $pos],
        );

        return $this->db->lastInsertId();
    }

    /**
     * @param array{0: string, 1: string}|null $logo neues Logo oder null (bisheriges bleibt)
     */
    public function update(int $id, string $name, string $text, string $link, ?array $logo, bool $logoEntfernen): void
    {
        $this->db->run('UPDATE danksagung SET name = ?, text = ?, link = ? WHERE id = ?', [trim($name), trim($text), trim($link), $id]);
        if ($logo !== null) {
            $this->db->run('UPDATE danksagung SET logo_mime = ?, logo_data = ?, updated_at = NOW() WHERE id = ?', [$logo[0], $logo[1], $id]);
        } elseif ($logoEntfernen) {
            $this->db->run('UPDATE danksagung SET logo_mime = NULL, logo_data = NULL, updated_at = NOW() WHERE id = ?', [$id]);
        }
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM danksagung WHERE id = ?', [$id]);
    }

    /** Eintrag eine Stelle nach oben (-1) oder unten (+1) schieben. */
    public function move(int $id, int $richtung): void
    {
        $ids = array_map(static fn (array $r): int => $r['id'], $this->all());
        $i = array_search($id, $ids, true);
        $j = $i === false ? false : $i + ($richtung < 0 ? -1 : 1);
        if ($i === false || !isset($ids[$j])) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        foreach ($ids as $pos => $eid) {
            $this->db->run('UPDATE danksagung SET position = ? WHERE id = ?', [$pos + 1, $eid]);
        }
    }

    /** @return array{name: string, mime: string, data: string}|null */
    public function find(int $id): ?array
    {
        $r = $this->db->fetchOne('SELECT name, logo_mime, logo_data FROM danksagung WHERE id = ?', [$id]);

        return $r === null ? null : ['name' => (string) $r['name'], 'mime' => (string) $r['logo_mime'], 'data' => (string) $r['logo_data']];
    }
}
