-- Feedback angemeldeter Konten (Version 1.18.0), mit Namen oder anonym.
-- Auch bei anonymem Feedback bleibt das Konto gespeichert (user_id), damit Missbrauch verfolgt werden kann.
-- Die Schule sieht es nur, wenn ein Admin den Absender ausdrücklich aufdeckt (aufgedeckt_*, steht im Protokoll).
CREATE TABLE feedback (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    anonym TINYINT(1) NOT NULL DEFAULT 0,
    art VARCHAR(20) NOT NULL DEFAULT 'sonstiges',
    text TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'neu',
    aufgedeckt_von VARCHAR(120) NULL,
    aufgedeckt_at DATETIME NULL,
    aufgedeckt_grund VARCHAR(300) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_feedback_user (user_id, created_at),
    KEY ix_feedback_status (status, id),
    CONSTRAINT fk_feedback_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
