-- ResumeMark database schema
-- Run: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS resumemark
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE resumemark;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS resume_ratings (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  file_name     VARCHAR(200) DEFAULT NULL,
  overall_score TINYINT UNSIGNED NOT NULL,
  breakdown_json JSON NOT NULL,
  notes_json    JSON NOT NULL,
  detected_lang VARCHAR(10) DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rating_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_ratings_user ON resume_ratings(user_id, created_at);
