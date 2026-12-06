-- Hinweise der Schule an einzelne Schüler, z. B. wenn ein gewählter Kurs nicht zustande kommt.
-- Der Planer zeigt ungelesene Hinweise beim nächsten Öffnen an.
CREATE TABLE hinweise (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    text VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    gelesen_at DATETIME NULL,
    KEY idx_hinweise_user (user_id, gelesen_at),
    CONSTRAINT fk_hinweise_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
