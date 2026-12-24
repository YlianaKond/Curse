CREATE DATABASE IF NOT EXISTS documentation_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE documentation_api;

CREATE TABLE `user` (
 `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 `first_name` VARCHAR(150) NOT NULL,
 `last_name` VARCHAR(150) NOT NULL,
 `email` VARCHAR(254) NOT NULL UNIQUE,
 `password_hash` VARCHAR(255) NOT NULL,
 `role` ENUM('employee','admin') NOT NULL DEFAULT 'employee',
 `is_blocked` TINYINT(1) NOT NULL DEFAULT 0,
 `access_token` VARCHAR(128) NULL UNIQUE,
 `created_at` DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE category (
 `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 `name` VARCHAR(100) NOT NULL UNIQUE,
 `description` VARCHAR(500) NULL
) ENGINE=InnoDB;

CREATE TABLE document (
 `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 `title` VARCHAR(200) NOT NULL,
 `description` VARCHAR(2000) NULL,
 `category_id` INT UNSIGNED NOT NULL,
 `author_id` INT UNSIGNED NOT NULL,
 `status` ENUM('draft','review','published','rejected','archived') NOT NULL DEFAULT 'draft',
 `visibility` ENUM('public','internal') NOT NULL,
 `created_at` DATETIME NOT NULL,
 `admin_comment` VARCHAR(500) NULL,
 CONSTRAINT fk_document_category FOREIGN KEY(category_id) REFERENCES category(id) ON DELETE RESTRICT ON UPDATE CASCADE,
 CONSTRAINT fk_document_author FOREIGN KEY(author_id) REFERENCES `user`(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE document_file (
 `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 `document_id` INT UNSIGNED NOT NULL UNIQUE,
 `file_name` VARCHAR(255) NOT NULL,
 `stored_name` VARCHAR(255) NOT NULL,
 `file_path` VARCHAR(255) NOT NULL,
 `file_size` BIGINT UNSIGNED NOT NULL,
 `file_extension` VARCHAR(10) NOT NULL,
 CONSTRAINT fk_document_file_document FOREIGN KEY(document_id) REFERENCES document(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
