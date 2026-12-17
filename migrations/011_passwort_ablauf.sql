-- Admin- und Lesekonten müssen ihr Passwort alle 100 Tage ändern (Version 1.16.0).
-- NULL = noch nie selbst gewählt (Startpasswort aus der .env oder wiederhergestellt): Wechsel beim nächsten Anmelden.
ALTER TABLE users ADD COLUMN pw_changed_at DATETIME NULL;
-- Laufende Sitzungen der Admin- und Lesekonten beenden, damit der Wechsel bei der nächsten Anmeldung greift
UPDATE users SET session_epoch = session_epoch + 1 WHERE role IN ('admin', 'leser');
