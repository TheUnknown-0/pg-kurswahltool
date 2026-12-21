-- Danksagung unten auf den öffentlichen Seiten (Version 1.17.0): Unterstützer mit kleinem Logo, Name und kurzem Text.
-- Das Logo liegt Base64-kodiert in der Datenbank, damit es in der täglichen Sicherung mit drin ist.
CREATE TABLE danksagung (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    text VARCHAR(300) NOT NULL DEFAULT '',
    link VARCHAR(500) NOT NULL DEFAULT '',
    logo_mime VARCHAR(40) NULL,
    logo_data MEDIUMTEXT NULL,
    position INT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
