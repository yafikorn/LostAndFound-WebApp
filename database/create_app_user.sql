-- Application-specific database user with least-privilege access.
-- The application does not run as root, and this user cannot perform DROP, ALTER, or CREATE operations, nor can it read server files.
-- Replace REPLACE_WITH_A_STRONG_PASSWORD with a randomly generated password, and enter the same password in your .env file (DB_PASS).
-- Execute as root: mysql -u root < database/create_app_user.sql

CREATE USER IF NOT EXISTS 'lostfound_app'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';
CREATE USER IF NOT EXISTS 'lostfound_app'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE ON lostfound.* TO 'lostfound_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON lostfound.* TO 'lostfound_app'@'127.0.0.1';
FLUSH PRIVILEGES;
