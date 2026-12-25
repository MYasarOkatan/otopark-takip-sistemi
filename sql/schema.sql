-- Otopark Takip Sistemi - Veritabanı Şeması (MySQL 5.7+ / 8.x)
CREATE DATABASE IF NOT EXISTS otopark_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE otopark_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS system_logs;
DROP TABLE IF EXISTS park_sessions;
DROP TABLE IF EXISTS parking_slots;
DROP TABLE IF EXISTS parking_floors;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1) Kullanıcılar
-- is_approved: işletmeci adayları süper admin onayına kadar 0 kalır.
CREATE TABLE users (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(100) NOT NULL,
  plate_number VARCHAR(12)  NULL,
  email        VARCHAR(150) NOT NULL,
  password     VARCHAR(255) NOT NULL,
  role         ENUM('driver','manager','admin') NOT NULL DEFAULT 'driver',
  is_approved  TINYINT(1)   NOT NULL DEFAULT 1,
  document_path VARCHAR(80)  NULL,   -- işletmeci başvuru belgesi (storage/documents altındaki rastgele ad)
  document_name VARCHAR(200) NULL,   -- belgenin kullanıcı tarafından yüklenen orijinal adı
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_plate (plate_number),
  KEY idx_users_role (role)
) ENGINE=InnoDB;

-- 2) Katlar (saatlik tarife kat bazında tutulur)
CREATE TABLE parking_floors (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  manager_id  INT UNSIGNED NOT NULL,
  floor_name  VARCHAR(60)  NOT NULL,
  hourly_rate DECIMAL(8,2) NOT NULL DEFAULT 20.00,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_floor_per_manager (manager_id, floor_name),
  KEY idx_floors_manager (manager_id),
  CONSTRAINT fk_floors_manager FOREIGN KEY (manager_id)
    REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3) Park slotları
CREATE TABLE parking_slots (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  floor_id    INT UNSIGNED NOT NULL,
  slot_number VARCHAR(20)  NOT NULL,
  status      ENUM('empty','full') NOT NULL DEFAULT 'empty',
  updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_slot_per_floor (floor_id, slot_number),
  KEY idx_slots_status (floor_id, status),
  CONSTRAINT fk_slots_floor FOREIGN KEY (floor_id)
    REFERENCES parking_floors(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4) Park oturumları
CREATE TABLE park_sessions (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NOT NULL,
  slot_id        INT UNSIGNED NULL,
  entry_time     DATETIME     NOT NULL,
  exit_time      DATETIME     NULL,
  total_amount   DECIMAL(10,2) NULL,
  payment_status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (id),
  KEY idx_sessions_user (user_id, exit_time),
  KEY idx_sessions_slot (slot_id),
  KEY idx_sessions_exit (exit_time),
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_sessions_slot FOREIGN KEY (slot_id)
    REFERENCES parking_slots(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5) Sistem logları (süper admin denetimi için)
CREATE TABLE system_logs (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(60)  NOT NULL,
  details    VARCHAR(255) NULL,
  ip_address VARCHAR(45)  NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_created (created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Süper admin hesabı SQL ile değil, create_admin.php (komut satırı) ile oluşturulur.


-- v2: telefon, misafir girişi, otopark konumu
ALTER TABLE users
  ADD COLUMN phone VARCHAR(11) NULL AFTER plate_number,
  ADD COLUMN is_guest TINYINT(1) NOT NULL DEFAULT 0 AFTER role,
  ADD COLUMN parking_name VARCHAR(100) NULL,
  ADD COLUMN latitude DECIMAL(10,7) NULL,
  ADD COLUMN longitude DECIMAL(10,7) NULL,
  MODIFY email VARCHAR(150) NULL,
  MODIFY password VARCHAR(255) NULL;

-- v3: otopark şehir / ilçe
ALTER TABLE users
  ADD COLUMN city VARCHAR(40) NULL,
  ADD COLUMN district VARCHAR(60) NULL;
