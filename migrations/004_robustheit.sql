-- Nachfrist je Schüler: Nach dem Freischalten darf er trotz abgelaufener Frist bis zu diesem Zeitpunkt ändern
ALTER TABLE users ADD COLUMN extended_until DATETIME NULL DEFAULT NULL;

-- Von Hand gelöste Zuordnung merken, damit „Neu zuordnen“ und spätere Importe sie nicht wieder herstellen
ALTER TABLE school_pdfs ADD COLUMN manual_unassigned TINYINT(1) NOT NULL DEFAULT 0;

-- Fehlversuche je Kombination aus Konto und IP schnell zählen
ALTER TABLE login_attempts ADD KEY idx_login_attempts_user_ip (username, ip_address, attempted_at);
