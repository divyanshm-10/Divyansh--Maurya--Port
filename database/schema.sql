-- =============================================================================
-- Divyansh Maurya Portfolio — Database Schema Migration (Phase 11)
-- Target Engine: WampServer MySQL 8.4.7 (InnoDB, utf8mb4)
-- Safe Execution: Uses IF NOT EXISTS — never drops existing databases/tables.
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `divyansh_portfolio_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `divyansh_portfolio_db`;

CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `ip_hash` VARCHAR(64) NULL DEFAULT NULL,
  `status` ENUM('new', 'read', 'replied', 'archived') NOT NULL DEFAULT 'new',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_contact_messages_status` (`status`),
  INDEX `idx_contact_messages_email` (`email`),
  INDEX `idx_contact_messages_created_at` (`created_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
