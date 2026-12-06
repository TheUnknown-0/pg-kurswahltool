-- Leserolle für den Admin-Bereich, Passwortwechsel beim ersten Anmelden, Abmelden auf allen Geräten
ALTER TABLE users MODIFY role ENUM('student', 'admin', 'demo', 'leser') NOT NULL DEFAULT 'student';
-- 1 = beim nächsten Anmelden muss ein eigenes Passwort gewählt werden
ALTER TABLE users ADD COLUMN must_change_pw TINYINT(1) NOT NULL DEFAULT 0;
-- Wird hochgezählt, um alle bestehenden Sitzungen des Kontos zu beenden
ALTER TABLE users ADD COLUMN session_epoch INT UNSIGNED NOT NULL DEFAULT 0;
