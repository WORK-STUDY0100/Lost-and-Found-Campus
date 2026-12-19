-- =====================================================================
--  database_upgrade.sql
--  ONLY for a database that was created with the OLD database.sql.
--  (A fresh import of database.sql does not need this file.)
--  If MySQL says "Duplicate column name", that column already exists: skip that line.
-- =====================================================================
ALTER TABLE users ADD COLUMN is_verified  TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN otp_code     VARCHAR(64) DEFAULT NULL;
ALTER TABLE users ADD COLUMN otp_expires  DATETIME DEFAULT NULL;
ALTER TABLE users ADD COLUMN otp_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN otp_sent_at  DATETIME DEFAULT NULL;
ALTER TABLE users ADD COLUMN avatar       VARCHAR(255) DEFAULT NULL;
ALTER TABLE users ADD COLUMN theme        ENUM('light','dark') NOT NULL DEFAULT 'light';
-- If you used an older otp_code column (VARCHAR(10)) make it wider:
ALTER TABLE users MODIFY COLUMN otp_code VARCHAR(64) DEFAULT NULL;
-- Accounts that existed before email verification should stay usable:
UPDATE users SET is_verified = 1 WHERE is_verified = 0 AND otp_code IS NULL;
