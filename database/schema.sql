-- Campus Lost & Found database schema (MariaDB 10.4+ / MySQL 8+)
-- Run as root: mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS lostfound CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lostfound;

CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(30)  NOT NULL,
    email           VARCHAR(254) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    display_name    VARCHAR(50)  NOT NULL,
    bio             VARCHAR(300) NOT NULL DEFAULT '',
    role            ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    -- Naik setiap password diganti atau akun dinonaktifkan; sesi dengan versi lama otomatis logout.
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE posts (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    type          ENUM('lost', 'found') NOT NULL,
    title         VARCHAR(100) NOT NULL,
    description   TEXT         NOT NULL,
    category      VARCHAR(20)  NOT NULL,
    location      VARCHAR(100) NOT NULL,
    event_date    DATE         NOT NULL,
    -- Ciri rahasia hanya terlihat oleh pembuat postingan, dipakai untuk memverifikasi pengklaim.
    secret_detail VARCHAR(300) NOT NULL DEFAULT '',
    image_name    CHAR(36)     NULL,
    status        ENUM('open', 'resolved') NOT NULL DEFAULT 'open',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- Soft delete: data tidak dihapus permanen, hanya ditandai.
    deleted_at    DATETIME     NULL,
    deleted_by    INT UNSIGNED NULL,
    KEY idx_posts_list (deleted_at, status, created_at),
    KEY idx_posts_user (user_id),
    CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE comments (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id    INT UNSIGNED  NOT NULL,
    user_id    INT UNSIGNED  NOT NULL,
    body       VARCHAR(1000) NOT NULL,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME      NULL,
    deleted_by INT UNSIGNED  NULL,
    KEY idx_comments_post (post_id, deleted_at, created_at),
    CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts (id),
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Percakapan antara pembuat postingan (owner) dan user lain (starter).
-- Untuk postingan "ditemukan", percakapan sekaligus menjadi klaim barang.
CREATE TABLE conversations (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id              INT UNSIGNED NOT NULL,
    starter_id           INT UNSIGNED NOT NULL,
    owner_id             INT UNSIGNED NOT NULL,
    is_claim             TINYINT(1)   NOT NULL DEFAULT 0,
    claim_status         ENUM('none', 'pending', 'accepted', 'rejected') NOT NULL DEFAULT 'none',
    starter_last_read_id INT UNSIGNED NOT NULL DEFAULT 0,
    owner_last_read_id   INT UNSIGNED NOT NULL DEFAULT 0,
    created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_conversation_post_starter (post_id, starter_id),
    KEY idx_conversations_starter (starter_id, updated_at),
    KEY idx_conversations_owner (owner_id, updated_at),
    CONSTRAINT fk_conversations_post FOREIGN KEY (post_id) REFERENCES posts (id),
    CONSTRAINT fk_conversations_starter FOREIGN KEY (starter_id) REFERENCES users (id),
    CONSTRAINT fk_conversations_owner FOREIGN KEY (owner_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED  NOT NULL,
    sender_id       INT UNSIGNED  NOT NULL,
    body            VARCHAR(2000) NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_messages_conversation (conversation_id, id),
    CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations (id),
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Log aktivitas untuk admin. Tanpa foreign key supaya log tetap ada walau data lain berubah.
CREATE TABLE activity_logs (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    action     VARCHAR(50)  NOT NULL,
    detail     VARCHAR(500) NOT NULL DEFAULT '',
    ip_address VARCHAR(45)  NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_logs_created (created_at),
    KEY idx_logs_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limits (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    action     VARCHAR(30) NOT NULL,
    key_hash   CHAR(64)    NOT NULL,
    created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_rate_limits_lookup (action, key_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
