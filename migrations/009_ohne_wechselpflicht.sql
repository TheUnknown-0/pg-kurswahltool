-- Pflicht zum Passwortwechsel beim ersten Anmelden entfällt (Version 1.12.2)
ALTER TABLE users DROP COLUMN must_change_pw;
DELETE FROM settings WHERE name = 'pw_wechsel_pflicht';
