USE otopark_db;

-- v2: telefon, misafir girişi, otopark konumu
ALTER TABLE users
  ADD COLUMN phone VARCHAR(11) NULL AFTER plate_number,
  ADD COLUMN is_guest TINYINT(1) NOT NULL DEFAULT 0 AFTER role,
  ADD COLUMN parking_name VARCHAR(100) NULL,
  ADD COLUMN latitude DECIMAL(10,7) NULL,
  ADD COLUMN longitude DECIMAL(10,7) NULL,
  MODIFY email VARCHAR(150) NULL,
  MODIFY password VARCHAR(255) NULL;
