-- InfinityFree note:
-- 1) Open phpMyAdmin from your hosting panel
-- 2) Select database: if0_35813187_bjmediaworks_academ
-- 3) Import this file (do not run CREATE DATABASE)

CREATE TABLE IF NOT EXISTS academy_registrations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  gender ENUM('Male', 'Female', 'Other') NOT NULL,
  mobile CHAR(10) NOT NULL,
  email VARCHAR(190) NOT NULL,
  city VARCHAR(120) NOT NULL,
  education_qualification VARCHAR(180) NOT NULL,
  ip_address VARBINARY(16) NULL,
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_created_at (created_at),
  KEY idx_email (email),
  KEY idx_mobile (mobile),
  KEY idx_ip_created (ip_address, created_at)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
