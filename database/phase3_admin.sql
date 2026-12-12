-- Phase 3: normal VELOCE accounts receive admin access only through the
-- configured, email-verified ADMIN_EMAIL. Import after platform_foundation.sql.
USE car_rental;

ALTER TABLE users
  MODIFY COLUMN role ENUM('renter','host','admin') NOT NULL DEFAULT 'renter';

INSERT IGNORE INTO roles(name,label) VALUES ('admin','Administrator');
INSERT IGNORE INTO permissions(permission_key,description) VALUES ('dashboard.manage','Manage homepage announcements');

CREATE TABLE IF NOT EXISTS site_announcements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  message VARCHAR(500) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  created_by_user_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_announcement_live(active,starts_at,ends_at),
  FOREIGN KEY(created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
