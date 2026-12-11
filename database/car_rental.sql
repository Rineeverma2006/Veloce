CREATE DATABASE IF NOT EXISTS veloce_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE veloce_demo;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(16) NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(24) NOT NULL DEFAULT 'renter',
  status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CHECK (CHAR_LENGTH(name)>=2),
  INDEX idx_users_status(status)
) ENGINE=InnoDB;

CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(32) NOT NULL DEFAULT 'super_admin',
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (active IN (0,1))
) ENGINE=InnoDB;

CREATE TABLE brands (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE cars (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  brand_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  model VARCHAR(100) NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  daily_rate DECIMAL(10,2) NOT NULL,
  security_deposit DECIMAL(10,2) NOT NULL DEFAULT 0,
  transmission ENUM('Automatic','Manual') NOT NULL DEFAULT 'Automatic',
  fuel_type ENUM('Petrol','Diesel','Electric','Hybrid') NOT NULL DEFAULT 'Petrol',
  seats TINYINT UNSIGNED NOT NULL DEFAULT 5,
  luggage TINYINT UNSIGNED NOT NULL DEFAULT 3,
  horsepower SMALLINT UNSIGNED NOT NULL DEFAULT 150,
  tagline VARCHAR(255) NULL,
  description TEXT NULL,
  image_url VARCHAR(500) NULL,
  status ENUM('available','maintenance','retired') NOT NULL DEFAULT 'available',
  featured TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_car_brand_model(brand_id,model),
  INDEX idx_cars_filter(status,category_id,transmission,fuel_type,daily_rate),
  CONSTRAINT fk_cars_brand FOREIGN KEY(brand_id) REFERENCES brands(id),
  CONSTRAINT fk_cars_category FOREIGN KEY(category_id) REFERENCES categories(id),
  CHECK (daily_rate>0),
  CHECK (security_deposit>=0),
  CHECK (seats>0),
  CHECK (featured IN (0,1))
) ENGINE=InnoDB;

CREATE TABLE car_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  car_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(500) NOT NULL,
  alt_text VARCHAR(180) NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_car_images_car FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE CASCADE,
  INDEX idx_car_images_order(car_id,sort_order)
) ENGINE=InnoDB;

CREATE TABLE auth_rate_limits (
  subject_hash CHAR(64) NOT NULL,
  action VARCHAR(32) NOT NULL,
  window_started_at DATETIME NOT NULL,
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY(subject_hash,action),
  INDEX idx_auth_rate_window(window_started_at)
) ENGINE=InnoDB;

CREATE TABLE driver_verifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  licence_number VARCHAR(32) NOT NULL,
  licence_number_hash CHAR(64) NOT NULL UNIQUE,
  licence_expiry DATE NOT NULL,
  government_id_type ENUM('aadhaar','passport','voter_id') NOT NULL,
  government_id_hash CHAR(64) NOT NULL UNIQUE,
  government_id_last4 CHAR(4) NOT NULL,
  licence_front_path VARCHAR(500) NOT NULL,
  licence_back_path VARCHAR(500) NOT NULL,
  government_id_path VARCHAR(500) NOT NULL,
  status ENUM('pending','approved','rejected','expired') NOT NULL DEFAULT 'pending',
  reviewer_admin_id INT UNSIGNED NULL,
  reviewer_remarks VARCHAR(1000) NULL,
  reviewed_at DATETIME NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_verification_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_verification_admin FOREIGN KEY(reviewer_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_driver_review(status,submitted_at),
  INDEX idx_driver_expiry(licence_expiry)
) ENGINE=InnoDB;

CREATE TABLE verification_provider_checks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  driver_verification_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(32) NOT NULL,
  decision ENUM('manual_review','verified','failed','error') NOT NULL DEFAULT 'manual_review',
  face_match ENUM('not_configured','match','no_match','inconclusive') NOT NULL DEFAULT 'not_configured',
  response_json JSON NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_provider_check_verification FOREIGN KEY(driver_verification_id) REFERENCES driver_verifications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  discount_type ENUM('percent','fixed') NOT NULL,
  discount_value DECIMAL(8,2) NOT NULL,
  max_discount DECIMAL(10,2) NULL,
  starts_at DATE NULL,
  ends_at DATE NULL,
  max_uses INT UNSIGNED NULL,
  uses INT UNSIGNED NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  CHECK (discount_value>0),
  CHECK (discount_type<>'percent' OR discount_value<=100),
  CHECK (max_discount IS NULL OR max_discount>=0),
  CHECK (uses<=max_uses OR max_uses IS NULL)
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  car_id INT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  pickup_date DATE NOT NULL,
  return_date DATE NOT NULL,
  pickup_location VARCHAR(190) NOT NULL,
  dropoff_location VARCHAR(190) NOT NULL,
  days SMALLINT UNSIGNED NOT NULL,
  base_amount DECIMAL(10,2) NOT NULL,
  addons_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  promo_code VARCHAR(40) NULL,
  tax_amount DECIMAL(10,2) NOT NULL,
  gst_amount DECIMAL(10,2) NOT NULL,
  deposit_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','confirmed','completed','cancelled','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_user FOREIGN KEY(user_id) REFERENCES users(id),
  CONSTRAINT fk_bookings_car FOREIGN KEY(car_id) REFERENCES cars(id),
  INDEX idx_booking_overlap(car_id,status,starts_at,ends_at),
  INDEX idx_bookings_user(user_id,created_at),
  INDEX idx_bookings_revenue(status,created_at),
  CHECK (ends_at>starts_at),
  CHECK (return_date>pickup_date),
  CHECK (days>0),
  CHECK (base_amount>=0 AND discount_amount>=0 AND tax_amount>=0 AND deposit_amount>=0 AND total_amount>=0)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('upi','card','cash') NOT NULL,
  status ENUM('simulated','paid','refunded','failed') NOT NULL DEFAULT 'simulated',
  transaction_ref VARCHAR(80) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_booking FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  INDEX idx_payments_booking(booking_id),
  CHECK (amount>=0)
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(190) NULL,
  message TEXT NOT NULL,
  status ENUM('new','read','closed') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_contact_status(status,created_at)
) ENGINE=InnoDB;

CREATE TABLE newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE host_car_submissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  brand_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  model VARCHAR(100) NOT NULL,
  model_year SMALLINT UNSIGNED NOT NULL,
  daily_rate DECIMAL(10,2) NOT NULL,
  security_deposit DECIMAL(10,2) NOT NULL DEFAULT 0,
  transmission ENUM('Automatic','Manual') NOT NULL,
  fuel_type ENUM('Petrol','Diesel','Electric','Hybrid') NOT NULL,
  seats TINYINT UNSIGNED NOT NULL DEFAULT 5,
  pickup_area VARCHAR(190) NOT NULL,
  owner_id_type ENUM('aadhaar','passport','voter_id') NOT NULL,
  owner_id_hash CHAR(64) NOT NULL,
  owner_id_last4 CHAR(4) NOT NULL,
  owner_id_path VARCHAR(500) NOT NULL,
  registration_last4 CHAR(4) NOT NULL,
  registration_hash CHAR(64) NOT NULL UNIQUE,
  rc_path VARCHAR(500) NOT NULL,
  puc_expiry DATE NOT NULL,
  puc_path VARCHAR(500) NOT NULL,
  insurance_expiry DATE NOT NULL,
  insurance_path VARCHAR(500) NOT NULL,
  image_url VARCHAR(500) NULL,
  description TEXT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(1000) NULL,
  approved_car_id INT UNSIGNED NULL,
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  CONSTRAINT fk_host_submission_user FOREIGN KEY(user_id) REFERENCES users(id),
  CONSTRAINT fk_host_submission_brand FOREIGN KEY(brand_id) REFERENCES brands(id),
  CONSTRAINT fk_host_submission_category FOREIGN KEY(category_id) REFERENCES categories(id),
  CONSTRAINT fk_host_submission_car FOREIGN KEY(approved_car_id) REFERENCES cars(id) ON DELETE SET NULL,
  INDEX idx_host_submission_review(status,submitted_at),
  INDEX idx_host_submission_user(user_id,submitted_at),
  CHECK (daily_rate>0),
  CHECK (security_deposit>=0),
  CHECK (seats>0)
) ENGINE=InnoDB;

CREATE TABLE wishlist (
  user_id INT UNSIGNED NOT NULL,
  car_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(user_id,car_id),
  CONSTRAINT fk_wishlist_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_car FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE CASCADE,
  INDEX idx_wishlist_car(car_id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT UNSIGNED NULL,
  actor_admin_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(40) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  details_json LONGTEXT NULL,
  ip_address VARBINARY(16) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_user FOREIGN KEY(actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_audit_admin FOREIGN KEY(actor_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_audit_entity(entity_type,entity_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE app_sessions (
  id VARCHAR(128) PRIMARY KEY,
  payload LONGBLOB NOT NULL,
  expires_at DATETIME NOT NULL,
  INDEX idx_session_expiry(expires_at)
) ENGINE=InnoDB;

CREATE TABLE private_upload_blobs (
  storage_key VARCHAR(255) PRIMARY KEY,
  mime_type VARCHAR(100) NOT NULL,
  contents LONGBLOB NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO brands(name) VALUES('Toyota'),('Maruti Suzuki'),('Hyundai'),('Mahindra'),('Tata');
INSERT INTO categories(name) VALUES('Sedan'),('SUV'),('Electric'),('Hatchback');
INSERT INTO cars(brand_id,category_id,model,year,daily_rate,security_deposit,transmission,fuel_type,seats,horsepower,tagline,description,featured) VALUES
(1,2,'Innova',2025,3200,9000,'Automatic','Diesel',7,168,'Space for every passenger.','A comfortable people mover for family trips and longer journeys.',1),
(2,2,'Ertiga',2025,2200,7000,'Manual','Petrol',7,103,'A practical drive for the whole family.','A spacious and efficient seven-seat MPV for everyday rentals.',1),
(3,2,'Creta',2025,2500,8000,'Automatic','Petrol',5,160,'Comfort for the whole route.','A versatile SUV for city errands and weekend plans.',1),
(4,2,'XUV700',2025,3100,9000,'Automatic','Diesel',7,185,'Bring everyone along.','Seven seats and generous space for family trips.',1),
(5,3,'Nexon EV',2025,2800,8000,'Automatic','Electric',5,145,'Quiet miles around town.','An electric SUV suited to everyday city driving.',1),
(2,4,'Baleno',2025,1800,6000,'Manual','Petrol',5,90,'Easy to park, ready to go.','A practical hatchback for uncomplicated travel.',1);
INSERT INTO coupons(code,discount_type,discount_value,ends_at,active) VALUES('WELCOME10','percent',10,CURDATE()+INTERVAL 365 DAY,1);
INSERT INTO users(name,email,phone,password_hash,role,status) VALUES('Demo Driver','driver@example.com','+919876543210','$2y$12$x5buc13qG7edTCkAXRSMoOo8cA17El0FWj7714oVZLkvUp73SHhqi','renter','active');
INSERT INTO admins(name,email,password_hash,role,active) VALUES('VELOCE Admin','admin@example.com','$2y$12$x5buc13qG7edTCkAXRSMoOo8cA17El0FWj7714oVZLkvUp73SHhqi','super_admin',1);

CREATE OR REPLACE VIEW v_booking_details AS
SELECT b.id AS booking_id,b.user_id,u.name AS customer_name,u.email AS customer_email,b.car_id,br.name AS brand_name,c.model,b.pickup_date,b.return_date,b.days,b.base_amount,b.discount_amount,b.tax_amount,b.deposit_amount,b.total_amount,b.status,b.created_at
FROM bookings b JOIN users u ON u.id=b.user_id JOIN cars c ON c.id=b.car_id JOIN brands br ON br.id=c.brand_id;

DROP TRIGGER IF EXISTS trg_booking_audit;
CREATE TRIGGER trg_booking_audit AFTER INSERT ON bookings FOR EACH ROW
INSERT INTO audit_logs(actor_user_id,action,entity_type,entity_id,details_json) VALUES(NEW.user_id,'booking.created','booking',NEW.id,JSON_OBJECT('total_amount',NEW.total_amount));

DROP PROCEDURE IF EXISTS sp_revenue_report;
CREATE PROCEDURE sp_revenue_report(IN report_year INT)
SELECT DATE_FORMAT(created_at,'%Y-%m') AS revenue_month,COUNT(*) AS booking_count,SUM(total_amount) AS revenue
FROM bookings WHERE status IN('confirmed','completed') AND YEAR(created_at)=report_year GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY revenue_month;
