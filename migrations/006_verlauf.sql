-- Verlauf einer Wahl: Abgaben (mit Prüfcode), Freischaltungen und Änderungen durch die Schule
CREATE TABLE selection_history (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    event ENUM('abgabe', 'freigabe', 'admin') NOT NULL,
    actor VARCHAR(120) NOT NULL DEFAULT '',
    version INT UNSIGNED NULL,
    state JSON NULL,
    summary JSON NULL,
    code VARCHAR(16) NULL,
    details VARCHAR(500) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_history_user (user_id, id),
    CONSTRAINT fk_history_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
