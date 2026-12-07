-- Bookmark Manager schema
-- Run against MySQL/MariaDB, then configure config.local.php.

CREATE DATABASE IF NOT EXISTS bookmarks
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bookmarks;

CREATE TABLE IF NOT EXISTS categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  UNIQUE KEY unique_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS links (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  url             VARCHAR(2048) NOT NULL,
  normalized_url  VARCHAR(2048) NOT NULL,
  category_id     INT UNSIGNED NOT NULL,
  description     TEXT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_normalized_url (normalized_url),
  KEY idx_category (category_id),
  CONSTRAINT fk_links_category
    FOREIGN KEY (category_id) REFERENCES categories (id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
