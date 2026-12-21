-- Konten, die nur das Feedback sehen und bearbeiten (Version 1.19.0)
ALTER TABLE users MODIFY role ENUM('student', 'admin', 'demo', 'leser', 'feedback') NOT NULL DEFAULT 'student';
