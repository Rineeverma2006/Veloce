-- Safe additive migration for an existing VELOCE database.
-- This is already included in platform_foundation.sql for fresh installs.
USE car_rental;
CREATE TABLE IF NOT EXISTS private_upload_blobs (
  storage_key VARCHAR(255) NOT NULL PRIMARY KEY,
  mime_type ENUM('image/jpeg','image/png','image/webp') NOT NULL,
  contents MEDIUMBLOB NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_private_upload_created(created_at)
) ENGINE=InnoDB;
