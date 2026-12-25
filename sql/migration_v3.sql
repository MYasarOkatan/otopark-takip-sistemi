USE otopark_db;

-- v3: otopark şehir / ilçe
ALTER TABLE users
  ADD COLUMN city VARCHAR(40) NULL,
  ADD COLUMN district VARCHAR(60) NULL;
