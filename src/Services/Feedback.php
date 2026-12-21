<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Feedback angemeldeter Konten, mit Namen oder anonym. Bei anonymem Feedback speichert der Planer trotzdem das Konto,
 * damit Missbrauch (Beleidigungen, Drohungen, Spam) verfolgt werden kann. Angezeigt wird es nur, wenn ein Admin den
 * Absender mit Begründung aufdeckt; das steht im Protokoll. Nach der Löschfrist für Protokolle wird die Verbindung
 * zum Konto bei anonymem Feedback gelöscht (loeseAnonymeKonten), danach ist es ganz anonym.
 */
final class Feedback
{
    public const MAX_TEXT = 3000;
    public const PRO_STUNDE = 5;
    public const PRO_TAG = 20;

    public const ARTEN = [
        'idee' => 'Idee oder Wunsch',
        'fehler' => 'Fehler oder Problem',
        'lob' => 'Lob',
        'sonstiges' => 'Sonstiges',
    ];

    public const STATUS = [
        'neu' => 'neu',
        'gelesen' => 'gelesen',
        'erledigt' => 'erledigt',
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** Fehlermeldung oder null */
    public function check(int $userId, string $art, string $text): ?string
    {
        if (!isset(self::ARTEN[$art])) {
            return 'Bitte wähle aus, worum es geht.';
        }
        $len = mb_strlen(trim($text));
        if ($len < 3) {
            return 'Bitte schreib dein Feedback ins Textfeld.';
        }
        if ($len > self::MAX_TEXT) {
            return 'Das Feedback darf höchstens ' . self::MAX_TEXT . ' Zeichen lang sein.';
        }
        $stunde = (int) $this->db->fetchValue('SELECT COUNT(*) FROM feedback WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$userId]);
        $tag = (int) $this->db->fetchValue('SELECT COUNT(*) FROM feedback WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 DAY)', [$userId]);
        if ($stunde >= self::PRO_STUNDE || $tag >= self::PRO_TAG) {
            return 'Du hast gerade schon viel Feedback geschickt. Bitte versuch es später noch einmal.';
        }

        return null;
    }

    public function add(int $userId, bool $anonym, string $art, string $text): int
    {
        $text = trim(str_replace("\r\n", "\n", $text));
        $this->db->run('INSERT INTO feedback (user_id, anonym, art, text) VALUES (?, ?, ?, ?)', [$userId, $anonym ? 1 : 0, $art, $text]);

        return $this->db->lastInsertId();
    }

    /** Eigenes Feedback eines Kontos, neuestes zuerst */
    public function vonKonto(int $userId): array
    {
        return $this->db->fetchAll('SELECT id, anonym, art, text, status, created_at FROM feedback WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$userId]);
    }

    /**
     * Für die Admin-Liste. Bei anonymem Feedback ohne Aufdeckung werden Login und Name gar nicht erst gelesen.
     *
     * @return list<array<string, mixed>>
     */
    public function liste(string $filter): array
    {
        $where = match ($filter) {
            'offen' => "WHERE f.status <> 'erledigt'",
            'erledigt' => "WHERE f.status = 'erledigt'",
            default => '',
        };

        return $this->db->fetchAll(
            "SELECT f.id, f.anonym, f.art, f.text, f.status, f.created_at, f.aufgedeckt_von, f.aufgedeckt_at, f.aufgedeckt_grund,
                    f.user_id IS NOT NULL AS hat_konto,
                    CASE WHEN f.anonym = 0 OR f.aufgedeckt_at IS NOT NULL THEN u.login END AS login,
                    CASE WHEN f.anonym = 0 OR f.aufgedeckt_at IS NOT NULL THEN u.display_name END AS name,
                    CASE WHEN f.anonym = 0 OR f.aufgedeckt_at IS NOT NULL THEN u.role END AS rolle
               FROM feedback f LEFT JOIN users u ON u.id = f.user_id
               {$where} ORDER BY f.id DESC LIMIT 500",
        );
    }

    public function anzahlNeu(): int
    {
        return (int) $this->db->fetchValue("SELECT COUNT(*) FROM feedback WHERE status = 'neu'");
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT id, user_id, anonym, status, aufgedeckt_at FROM feedback WHERE id = ?', [$id]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->db->run('UPDATE feedback SET status = ? WHERE id = ?', [$status, $id]);
    }

    /** Neues Feedback beim Ansehen der Liste als gelesen markieren */
    public function alleGelesen(): void
    {
        $this->db->run("UPDATE feedback SET status = 'gelesen' WHERE status = 'neu'");
    }

    public function aufdecken(int $id, string $admin, string $grund): void
    {
        $this->db->run(
            'UPDATE feedback SET aufgedeckt_von = ?, aufgedeckt_at = NOW(), aufgedeckt_grund = ? WHERE id = ? AND anonym = 1 AND aufgedeckt_at IS NULL',
            [$admin, mb_substr(trim($grund), 0, 300), $id],
        );
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM feedback WHERE id = ?', [$id]);
    }

    /** Verbindung zum Konto bei anonymem, nicht aufgedecktem Feedback nach $tagen löschen. Gibt die Anzahl zurück. */
    public function loeseAnonymeKonten(int $tage): int
    {
        return $this->db->run(
            'UPDATE feedback SET user_id = NULL WHERE anonym = 1 AND aufgedeckt_at IS NULL AND user_id IS NOT NULL AND created_at < (NOW() - INTERVAL ? DAY)',
            [$tage],
        )->rowCount();
    }
}
