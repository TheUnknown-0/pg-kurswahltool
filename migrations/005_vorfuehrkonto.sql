-- Vorführkonten: wie ein Schülerkonto, aber mit frei gewähltem Namen, ohne Schul-PDF, nie durch die Frist gesperrt
-- und nicht in Schülerliste, Statistik und Exporten
ALTER TABLE users MODIFY role ENUM('student', 'admin', 'demo') NOT NULL DEFAULT 'student';
ALTER TABLE users ADD COLUMN demo_profile TEXT NULL DEFAULT NULL;
