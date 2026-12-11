-- VELOCE mobility platform foundation (Phase 1)
-- Import database/car_rental.sql first, then import this file. This is additive.
USE car_rental;

-- Private verification, listing and trip photos can be stored as DB blobs on
-- serverless deployments, while local XAMPP continues to use private files.
CREATE TABLE IF NOT EXISTS private_upload_blobs (
  storage_key VARCHAR(255) NOT NULL PRIMARY KEY,
  mime_type ENUM('image/jpeg','image/png','image/webp') NOT NULL,
  contents MEDIUMBLOB NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_private_upload_created(created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mail_outbox (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  recipient_email VARCHAR(190) NOT NULL,
  subject VARCHAR(190) NOT NULL,
  template VARCHAR(40) NOT NULL,
  payload_json JSON NOT NULL,
  status ENUM('pending','processing','sent','failed') NOT NULL DEFAULT 'pending',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  available_at DATETIME NOT NULL,
  last_error VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  INDEX idx_mail_queue(status,available_at,id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS roles (
  id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(32) NOT NULL UNIQUE,
  label VARCHAR(64) NOT NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO roles(name,label) VALUES ('renter','Renter'),('host','Host'),('admin','Administrator'),('reviewer','Verification reviewer'),('operations','Operations'),('finance','Finance');
CREATE TABLE IF NOT EXISTS user_roles (
  user_id INT UNSIGNED NOT NULL,
  role_id TINYINT UNSIGNED NOT NULL,
  assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(user_id,role_id),
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE users
  ADD COLUMN role ENUM('renter','host') NOT NULL DEFAULT 'renter' AFTER email,
  ADD COLUMN phone_verified_at DATETIME NULL AFTER phone,
  ADD COLUMN email_verified_at DATETIME NULL AFTER phone_verified_at,
  ADD COLUMN blocked_reason VARCHAR(255) NULL AFTER status,
  ADD COLUMN last_login_at DATETIME NULL AFTER blocked_reason,
  ADD UNIQUE KEY uq_users_phone(phone);
UPDATE users SET email_verified_at=created_at WHERE email_verified_at IS NULL;
UPDATE users SET phone_verified_at=created_at WHERE email='driver@example.com' AND phone IS NOT NULL;
INSERT IGNORE INTO user_roles(user_id,role_id) SELECT u.id,r.id FROM users u JOIN roles r ON r.name=u.role;

ALTER TABLE admins
  ADD COLUMN role ENUM('super_admin','reviewer','operations','finance') NOT NULL DEFAULT 'super_admin' AFTER email,
  ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER role,
  ADD COLUMN last_login_at DATETIME NULL AFTER active;

CREATE TABLE IF NOT EXISTS auth_challenges (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  channel ENUM('email','phone') NOT NULL,
  destination VARCHAR(190) NOT NULL,
  purpose ENUM('signup','login','password_reset','phone_change') NOT NULL,
  code_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  request_ip VARBINARY(16) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_auth_challenge_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_auth_destination(destination,purpose,created_at),
  INDEX idx_auth_expiry(expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auth_rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_hash CHAR(64) NOT NULL,
  action VARCHAR(32) NOT NULL,
  window_started_at DATETIME NOT NULL,
  hits SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  UNIQUE KEY uq_auth_rate_subject(subject_hash,action),
  INDEX idx_auth_rate_window(window_started_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cities (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(90) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  state_name VARCHAR(90) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  latitude DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  UNIQUE KEY uq_city_name_state(name,state_name)
) ENGINE=InnoDB;
INSERT IGNORE INTO cities(name,slug,state_name,latitude,longitude) VALUES
 ('Mumbai','mumbai','Maharashtra',19.076000,72.877700),('Delhi','delhi','Delhi',28.613900,77.209000),
 ('Bengaluru','bengaluru','Karnataka',12.971600,77.594600),('Hyderabad','hyderabad','Telangana',17.385000,78.486700),
 ('Pune','pune','Maharashtra',18.520400,73.856700),('Chennai','chennai','Tamil Nadu',13.082700,80.270700),
 ('Jaipur','jaipur','Rajasthan',26.912400,75.787300),('Goa','goa','Goa',15.299300,74.124000);

CREATE TABLE IF NOT EXISTS pickup_areas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  city_id SMALLINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  postal_code VARCHAR(12) NULL,
  latitude DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY(city_id) REFERENCES cities(id),
  UNIQUE KEY uq_pickup_area(city_id,name),
  INDEX idx_pickup_postal(city_id,postal_code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS airports (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  city_id SMALLINT UNSIGNED NOT NULL,
  name VARCHAR(140) NOT NULL,
  code CHAR(3) NOT NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY(city_id) REFERENCES cities(id)
) ENGINE=InnoDB;
INSERT IGNORE INTO airports(city_id,name,code) SELECT id,'Chhatrapati Shivaji Maharaj International Airport','BOM' FROM cities WHERE slug='mumbai';
INSERT IGNORE INTO airports(city_id,name,code) SELECT id,'Indira Gandhi International Airport','DEL' FROM cities WHERE slug='delhi';
INSERT IGNORE INTO airports(city_id,name,code) SELECT id,'Kempegowda International Airport','BLR' FROM cities WHERE slug='bengaluru';

CREATE TABLE IF NOT EXISTS driver_verifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  licence_number VARCHAR(32) NOT NULL,
  licence_number_hash CHAR(64) NOT NULL UNIQUE,
  licence_type VARCHAR(32) NOT NULL DEFAULT 'LMV',
  issuing_rto VARCHAR(120) NULL,
  date_of_birth DATE NOT NULL,
  licence_expiry DATE NOT NULL,
  government_id_type ENUM('aadhaar','passport','voter_id') NOT NULL,
  government_id_hash CHAR(64) NOT NULL UNIQUE,
  licence_front_path VARCHAR(500) NOT NULL,
  licence_back_path VARCHAR(500) NOT NULL,
  government_id_path VARCHAR(500) NOT NULL,
  selfie_path VARCHAR(500) NOT NULL,
  status ENUM('not_submitted','pending','approved','rejected','expired') NOT NULL DEFAULT 'pending',
  reviewer_admin_id INT UNSIGNED NULL,
  reviewer_remarks VARCHAR(1000) NULL,
  reviewed_at DATETIME NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(reviewer_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_driver_review(status,submitted_at),
  INDEX idx_driver_expiry(licence_expiry)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS verification_provider_checks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  driver_verification_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(32) NOT NULL,
  decision ENUM('manual_review','verified','failed','error') NOT NULL DEFAULT 'manual_review',
  face_match ENUM('not_configured','match','no_match','inconclusive') NOT NULL DEFAULT 'not_configured',
  response_json JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(driver_verification_id) REFERENCES driver_verifications(id) ON DELETE CASCADE,
  INDEX idx_verification_provider_decision(decision,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hosts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  display_name VARCHAR(120) NOT NULL,
  bio TEXT NULL,
  status ENUM('draft','pending','approved','rejected','suspended') NOT NULL DEFAULT 'draft',
  rating DECIMAL(3,2) NOT NULL DEFAULT 0,
  approved_by INT UNSIGNED NULL,
  approved_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(approved_by) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_host_status(status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS host_kyc (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  host_id INT UNSIGNED NOT NULL UNIQUE,
  government_id_type ENUM('aadhaar','passport','voter_id') NOT NULL,
  government_id_hash CHAR(64) NOT NULL UNIQUE,
  pan_hash CHAR(64) NOT NULL UNIQUE,
  government_id_path VARCHAR(500) NOT NULL,
  pan_path VARCHAR(500) NOT NULL,
  address_proof_path VARCHAR(500) NOT NULL,
  selfie_path VARCHAR(500) NOT NULL,
  bank_account_encrypted TEXT NOT NULL,
  bank_ifsc VARCHAR(11) NOT NULL,
  status ENUM('pending','approved','rejected','expired') NOT NULL DEFAULT 'pending',
  remarks VARCHAR(1000) NULL,
  reviewer_admin_id INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(host_id) REFERENCES hosts(id) ON DELETE CASCADE,
  FOREIGN KEY(reviewer_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_host_kyc_review(status,submitted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS km_plans (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  distance_km INT UNSIGNED NULL,
  extra_km_rate DECIMAL(8,2) NOT NULL DEFAULT 0,
  price_per_day DECIMAL(10,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_km_plan_name(name)
) ENGINE=InnoDB;
INSERT IGNORE INTO km_plans(name,distance_km,extra_km_rate) VALUES('200 km/day',200,12),('400 km/day',400,9),('Unlimited',NULL,0);

CREATE TABLE IF NOT EXISTS host_car_listings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  car_id INT UNSIGNED NOT NULL UNIQUE,
  host_id INT UNSIGNED NOT NULL,
  city_id SMALLINT UNSIGNED NOT NULL,
  pickup_area_id INT UNSIGNED NULL,
  registration_hash CHAR(64) NOT NULL UNIQUE,
  registration_last4 CHAR(4) NOT NULL,
  instant_booking TINYINT(1) NOT NULL DEFAULT 0,
  hourly_rate DECIMAL(10,2) NULL,
  km_plan_id SMALLINT UNSIGNED NULL,
  extra_km_rate DECIMAL(8,2) NOT NULL DEFAULT 0,
  security_deposit DECIMAL(10,2) NOT NULL DEFAULT 0,
  delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  fuel_policy VARCHAR(80) NOT NULL DEFAULT 'Same-to-same',
  permitted_area ENUM('city','state','india') NOT NULL DEFAULT 'india',
  cancellation_policy TEXT NULL,
  verification_status ENUM('draft','submitted','under_review','approved','rejected','suspended','expired_docs') NOT NULL DEFAULT 'draft',
  inspection_score TINYINT UNSIGNED NULL,
  verified_at DATETIME NULL,
  reverify_due_at DATETIME NULL,
  tracker_device_id VARCHAR(100) NULL,
  keyless_device_id VARCHAR(100) NULL,
  FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE CASCADE,
  FOREIGN KEY(host_id) REFERENCES hosts(id) ON DELETE CASCADE,
  FOREIGN KEY(city_id) REFERENCES cities(id),
  FOREIGN KEY(pickup_area_id) REFERENCES pickup_areas(id) ON DELETE SET NULL,
  FOREIGN KEY(km_plan_id) REFERENCES km_plans(id) ON DELETE SET NULL,
  INDEX idx_listing_search(city_id,verification_status),
  INDEX idx_listing_host(host_id,verification_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS car_documents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  car_id INT UNSIGNED NOT NULL,
  document_type ENUM('rc','insurance','puc','fitness','commercial_permit') NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  document_number_hash CHAR(64) NULL,
  expires_on DATE NULL,
  status ENUM('pending','approved','rejected','expired') NOT NULL DEFAULT 'pending',
  reviewer_admin_id INT UNSIGNED NULL,
  remarks VARCHAR(1000) NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE CASCADE,
  FOREIGN KEY(reviewer_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_car_document(car_id,document_type,status),
  INDEX idx_car_doc_expiry(expires_on)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS car_photos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  car_id INT UNSIGNED NOT NULL,
  angle ENUM('front','back','left','right','interior','dashboard','engine','tyres','other') NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  captured_at DATETIME NULL,
  verified TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE CASCADE,
  INDEX idx_car_photos(car_id,angle)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS car_inspections (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  car_id INT UNSIGNED NOT NULL,
  inspector_admin_id INT UNSIGNED NULL,
  inspection_type ENUM('initial','periodic','damage_recheck') NOT NULL DEFAULT 'initial',
  body_condition TINYINT UNSIGNED NULL,
  cleanliness TINYINT UNSIGNED NULL,
  tyres TINYINT UNSIGNED NULL,
  brakes TINYINT UNSIGNED NULL,
  lights TINYINT UNSIGNED NULL,
  air_conditioning TINYINT UNSIGNED NULL,
  score TINYINT UNSIGNED NULL,
  decision ENUM('pending','approved','rejected','changes_requested') NOT NULL DEFAULT 'pending',
  notes TEXT NULL,
  inspected_at DATETIME NULL,
  next_inspection_at DATETIME NULL,
  FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE CASCADE,
  FOREIGN KEY(inspector_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_inspection_decision(decision,inspected_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS car_blackout_dates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  car_id INT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  reason VARCHAR(160) NULL,
  created_by_user_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(car_id) REFERENCES cars(id) ON DELETE CASCADE,
  FOREIGN KEY(created_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_blackout_overlap(car_id,starts_at,ends_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_extensions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  old_return_at DATETIME NOT NULL,
  new_return_at DATETIME NOT NULL,
  extra_amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
  requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  INDEX idx_extension_status(status,requested_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS co_drivers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  verification_id BIGINT UNSIGNED NULL,
  status ENUM('invited','pending_verification','approved','rejected') NOT NULL DEFAULT 'invited',
  invited_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(verification_id) REFERENCES driver_verifications(id) ON DELETE SET NULL,
  UNIQUE KEY uq_codriver_booking_user(booking_id,user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trip_checklists (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  checklist_type ENUM('handover','return') NOT NULL,
  odometer_km INT UNSIGNED NULL,
  fuel_percent TINYINT UNSIGNED NULL,
  damage_notes TEXT NULL,
  extra_km_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
  late_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  fuel_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
  damage_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
  deposit_refund DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('draft','submitted','approved','disputed') NOT NULL DEFAULT 'draft',
  submitted_by_user_id INT UNSIGNED NOT NULL,
  submitted_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  FOREIGN KEY(submitted_by_user_id) REFERENCES users(id),
  UNIQUE KEY uq_trip_checklist(booking_id,checklist_type)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trip_photos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  checklist_id BIGINT UNSIGNED NOT NULL,
  angle ENUM('front','back','left','right','interior','dashboard','odometer','fuel','damage','other') NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(checklist_id) REFERENCES trip_checklists(id) ON DELETE CASCADE,
  INDEX idx_trip_photo_angle(checklist_id,angle)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS refunds (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  payment_id INT UNSIGNED NULL,
  amount DECIMAL(10,2) NOT NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('pending','processed','failed') NOT NULL DEFAULT 'pending',
  provider_reference VARCHAR(120) NULL,
  processed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(booking_id) REFERENCES bookings(id),
  FOREIGN KEY(payment_id) REFERENCES payments(id) ON DELETE SET NULL,
  INDEX idx_refund_status(status,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL UNIQUE,
  invoice_number VARCHAR(40) NOT NULL UNIQUE,
  file_path VARCHAR(500) NULL,
  issued_at DATETIME NOT NULL,
  gstin VARCHAR(15) NULL,
  snapshot_json JSON NOT NULL,
  FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(40) NOT NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  action_url VARCHAR(500) NULL,
  read_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notification_inbox(user_id,read_at,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS keyless_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  action ENUM('unlock','lock') NOT NULL,
  simulated TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id),
  INDEX idx_keyless_booking(booking_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS saved_addresses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  label VARCHAR(40) NOT NULL,
  address_line VARCHAR(255) NOT NULL,
  city_id SMALLINT UNSIGNED NOT NULL,
  postal_code VARCHAR(12) NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(city_id) REFERENCES cities(id),
  INDEX idx_saved_address_user(user_id,is_default)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS support_tickets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NULL,
  subject VARCHAR(180) NOT NULL,
  category ENUM('booking','payment','verification','vehicle','safety','other') NOT NULL DEFAULT 'other',
  priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  status ENUM('open','in_progress','waiting_user','resolved','closed') NOT NULL DEFAULT 'open',
  assigned_admin_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(user_id) REFERENCES users(id),
  FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
  FOREIGN KEY(assigned_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_support_queue(status,priority,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS support_replies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  admin_id INT UNSIGNED NULL,
  message TEXT NOT NULL,
  private_note TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY(admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_ticket_replies(ticket_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS host_reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  reviewer_user_id INT UNSIGNED NOT NULL,
  host_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment TEXT NULL,
  approved TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(booking_id) REFERENCES bookings(id),
  FOREIGN KEY(reviewer_user_id) REFERENCES users(id),
  FOREIGN KEY(host_id) REFERENCES hosts(id),
  UNIQUE KEY uq_host_review_trip(booking_id,reviewer_user_id),
  INDEX idx_host_review_rating(host_id,approved,rating)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS damage_claims (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  car_id INT UNSIGNED NOT NULL,
  reported_by_user_id INT UNSIGNED NOT NULL,
  description TEXT NOT NULL,
  claimed_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  approved_amount DECIMAL(10,2) NULL,
  status ENUM('reported','under_review','approved','rejected','settled','disputed') NOT NULL DEFAULT 'reported',
  reviewer_admin_id INT UNSIGNED NULL,
  resolution_notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  FOREIGN KEY(booking_id) REFERENCES bookings(id),
  FOREIGN KEY(car_id) REFERENCES cars(id),
  FOREIGN KEY(reported_by_user_id) REFERENCES users(id),
  FOREIGN KEY(reviewer_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_damage_claim_status(status,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payouts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  host_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NULL,
  gross_amount DECIMAL(10,2) NOT NULL,
  commission_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  net_amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','processing','paid','failed','reversed') NOT NULL DEFAULT 'pending',
  reference VARCHAR(120) NULL,
  paid_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(host_id) REFERENCES hosts(id),
  FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
  INDEX idx_payout_host(host_id,status,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT UNSIGNED NULL,
  actor_admin_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(60) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  details_json JSON NULL,
  ip_address VARBINARY(16) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY(actor_admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_audit_entity(entity_type,entity_id,created_at),
  INDEX idx_audit_actor(actor_admin_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  permission_key VARCHAR(64) NOT NULL UNIQUE,
  description VARCHAR(180) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admin_role_permissions (
  role ENUM('super_admin','reviewer','operations','finance') NOT NULL,
  permission_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY(role,permission_id),
  FOREIGN KEY(permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT IGNORE INTO permissions(permission_key,description) VALUES
 ('dashboard.read','View dashboard'),('verification.read','View verification files'),('verification.review','Approve or reject verification'),
 ('booking.read','View bookings'),('booking.manage','Manage bookings'),('car.read','View fleet'),('car.manage','Manage fleet'),
 ('user.read','View users'),('user.manage','Manage users'),('support.read','View support tickets'),('support.manage','Manage support'),
 ('catalog.manage','Manage city and catalog settings'),('review.manage','Moderate reviews'),('coupon.manage','Manage coupons'),
 ('payment.read','View payments'),('refund.manage','Manage refunds'),('payout.manage','Manage host payouts'),('reports.export','Export reports');
INSERT IGNORE INTO admin_role_permissions(role,permission_id)
SELECT 'reviewer',id FROM permissions WHERE permission_key IN('dashboard.read','verification.read','verification.review','user.read','car.read');
INSERT IGNORE INTO admin_role_permissions(role,permission_id)
SELECT 'operations',id FROM permissions WHERE permission_key IN('dashboard.read','booking.read','booking.manage','car.read','car.manage','user.read','support.read','support.manage');
INSERT IGNORE INTO admin_role_permissions(role,permission_id)
SELECT 'finance',id FROM permissions WHERE permission_key IN('dashboard.read','payment.read','refund.manage','payout.manage','reports.export');

-- Booking fields are nullable/defaulted so existing VELOCE booking flows remain valid.
ALTER TABLE bookings
  ADD COLUMN city_id SMALLINT UNSIGNED NULL AFTER car_id,
  ADD COLUMN pickup_area_id INT UNSIGNED NULL AFTER city_id,
  ADD COLUMN rental_type ENUM('daily','subscription','weekday_pass') NOT NULL DEFAULT 'daily' AFTER pickup_area_id,
  ADD COLUMN starts_at DATETIME NULL AFTER rental_type,
  ADD COLUMN ends_at DATETIME NULL AFTER starts_at,
  ADD COLUMN km_plan_id SMALLINT UNSIGNED NULL AFTER ends_at,
  ADD COLUMN pickup_option ENUM('self_pickup','home_delivery','airport') NOT NULL DEFAULT 'self_pickup' AFTER km_plan_id,
  ADD COLUMN codriver_user_id INT UNSIGNED NULL AFTER pickup_option,
  ADD COLUMN delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER addons_amount,
  ADD COLUMN deposit_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER delivery_fee,
  ADD COLUMN gst_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER tax_amount,
  ADD COLUMN promo_code VARCHAR(40) NULL AFTER discount_amount,
  ADD COLUMN cancellation_refund DECIMAL(10,2) NULL AFTER status,
  ADD COLUMN host_decision_at DATETIME NULL AFTER cancellation_refund,
  ADD CONSTRAINT fk_booking_city FOREIGN KEY(city_id) REFERENCES cities(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_booking_pickup_area FOREIGN KEY(pickup_area_id) REFERENCES pickup_areas(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_booking_km_plan FOREIGN KEY(km_plan_id) REFERENCES km_plans(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_booking_codriver FOREIGN KEY(codriver_user_id) REFERENCES users(id) ON DELETE SET NULL,
  ADD INDEX idx_booking_trip_overlap(car_id,status,starts_at,ends_at);

ALTER TABLE coupons ADD COLUMN min_booking_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER discount_value;
ALTER TABLE coupons ADD COLUMN max_discount DECIMAL(10,2) NULL AFTER min_booking_amount;

-- Password: password (demo only); hash is PHP password_hash('password', PASSWORD_DEFAULT).
INSERT IGNORE INTO users(name,email,password_hash,phone,role,phone_verified_at,email_verified_at)
VALUES('Demo Host','host@example.com','$2y$10$IturevcjUGPWYOFGtXNjdO/H/mHnLFWj2TucZ/5.KhGn3HYgMfHHG','+91 90000 00001','host',NOW(),NOW());
INSERT IGNORE INTO hosts(user_id,display_name,status)
SELECT id,'Demo Host','approved' FROM users WHERE email='host@example.com';
INSERT IGNORE INTO user_roles(user_id,role_id) SELECT u.id,r.id FROM users u JOIN roles r ON r.name=u.role WHERE u.email='host@example.com';
INSERT IGNORE INTO coupons(code,discount_type,discount_value,ends_at,active)
VALUES('WELCOME10','percent',10,DATE_ADD(CURDATE(),INTERVAL 365 DAY),1);
INSERT IGNORE INTO categories(name) VALUES('MUV');
-- Seed a small verified Indian-market host fleet for city and availability demos.
INSERT IGNORE INTO host_car_listings(car_id,host_id,city_id,registration_hash,registration_last4,instant_booking,km_plan_id,extra_km_rate,security_deposit,delivery_fee,fuel_policy,permitted_area,verification_status,verified_at)
SELECT c.id,h.id,ci.id,SHA2(CONCAT('VELOCE-DEMO-REG-',c.id),256),LPAD(c.id,4,'0'),1,
 (SELECT id FROM km_plans WHERE name='200 km/day' LIMIT 1),12,3000,450,'Same-to-same','india','approved',UTC_TIMESTAMP()
FROM cars c JOIN brands b ON b.id=c.brand_id JOIN hosts h ON h.display_name='Demo Host'
JOIN cities ci ON ci.slug=IF(MOD(c.id,2)=0,'bengaluru','mumbai')
WHERE b.name IN('Maruti Suzuki','Tata','Mahindra','Hyundai','Kia');

-- India demo coverage: 120+ searchable city pages and 60 airport landing pages.
-- Real vehicle availability remains listing-dependent; these rows power search and SEO landing pages.
INSERT IGNORE INTO cities(name,slug,state_name) VALUES
('Agra','agra','Uttar Pradesh'),('Ahmedabad','ahmedabad','Gujarat'),('Ajmer','ajmer','Rajasthan'),('Akola','akola','Maharashtra'),('Aligarh','aligarh','Uttar Pradesh'),('Allahabad','prayagraj','Uttar Pradesh'),('Amritsar','amritsar','Punjab'),('Anand','anand','Gujarat'),('Asansol','asansol','West Bengal'),('Aurangabad','aurangabad','Maharashtra'),
('Bhopal','bhopal','Madhya Pradesh'),('Bhubaneswar','bhubaneswar','Odisha'),('Bilaspur','bilaspur','Chhattisgarh'),('Bikaner','bikaner','Rajasthan'),('Bokaro','bokaro','Jharkhand'),('Chandigarh','chandigarh','Chandigarh'),('Coimbatore','coimbatore','Tamil Nadu'),('Cuttack','cuttack','Odisha'),('Davanagere','davanagere','Karnataka'),('Dehradun','dehradun','Uttarakhand'),
('Dhanbad','dhanbad','Jharkhand'),('Dharamshala','dharamshala','Himachal Pradesh'),('Dibrugarh','dibrugarh','Assam'),('Durgapur','durgapur','West Bengal'),('Erode','erode','Tamil Nadu'),('Faridabad','faridabad','Haryana'),('Firozabad','firozabad','Uttar Pradesh'),('Gandhinagar','gandhinagar','Gujarat'),('Gaya','gaya','Bihar'),('Ghaziabad','ghaziabad','Uttar Pradesh'),
('Gorakhpur','gorakhpur','Uttar Pradesh'),('Guntur','guntur','Andhra Pradesh'),('Gurugram','gurugram','Haryana'),('Guwahati','guwahati','Assam'),('Gwalior','gwalior','Madhya Pradesh'),('Haridwar','haridwar','Uttarakhand'),('Howrah','howrah','West Bengal'),('Hubballi','hubballi','Karnataka'),('Indore','indore','Madhya Pradesh'),('Jabalpur','jabalpur','Madhya Pradesh'),
('Jaipur','jaipur','Rajasthan'),('Jalandhar','jalandhar','Punjab'),('Jammu','jammu','Jammu and Kashmir'),('Jamnagar','jamnagar','Gujarat'),('Jamshedpur','jamshedpur','Jharkhand'),('Jhansi','jhansi','Uttar Pradesh'),('Jodhpur','jodhpur','Rajasthan'),('Jorhat','jorhat','Assam'),('Kadapa','kadapa','Andhra Pradesh'),('Kannur','kannur','Kerala'),
('Kanpur','kanpur','Uttar Pradesh'),('Karnal','karnal','Haryana'),('Kochi','kochi','Kerala'),('Kolhapur','kolhapur','Maharashtra'),('Kolkata','kolkata','West Bengal'),('Kota','kota','Rajasthan'),('Kozhikode','kozhikode','Kerala'),('Kurnool','kurnool','Andhra Pradesh'),('Leh','leh','Ladakh'),('Lucknow','lucknow','Uttar Pradesh'),
('Ludhiana','ludhiana','Punjab'),('Madurai','madurai','Tamil Nadu'),('Mangaluru','mangaluru','Karnataka'),('Meerut','meerut','Uttar Pradesh'),('Moradabad','moradabad','Uttar Pradesh'),('Mysuru','mysuru','Karnataka'),('Nagpur','nagpur','Maharashtra'),('Nashik','nashik','Maharashtra'),('Navi Mumbai','navi-mumbai','Maharashtra'),('Noida','noida','Uttar Pradesh'),
('Patiala','patiala','Punjab'),('Patna','patna','Bihar'),('Prayagraj','allahabad','Uttar Pradesh'),('Puducherry','puducherry','Puducherry'),('Pune','pune','Maharashtra'),('Raipur','raipur','Chhattisgarh'),('Rajkot','rajkot','Gujarat'),('Ranchi','ranchi','Jharkhand'),('Rourkela','rourkela','Odisha'),('Salem','salem','Tamil Nadu'),
('Sangli','sangli','Maharashtra'),('Siliguri','siliguri','West Bengal'),('Solapur','solapur','Maharashtra'),('Srinagar','srinagar','Jammu and Kashmir'),('Surat','surat','Gujarat'),('Thane','thane','Maharashtra'),('Thanjavur','thanjavur','Tamil Nadu'),('Thiruvananthapuram','thiruvananthapuram','Kerala'),('Thrissur','thrissur','Kerala'),('Tiruchirappalli','tiruchirappalli','Tamil Nadu'),
('Tirunelveli','tirunelveli','Tamil Nadu'),('Tirupati','tirupati','Andhra Pradesh'),('Udaipur','udaipur','Rajasthan'),('Ujjain','ujjain','Madhya Pradesh'),('Vadodara','vadodara','Gujarat'),('Varanasi','varanasi','Uttar Pradesh'),('Vijayawada','vijayawada','Andhra Pradesh'),('Visakhapatnam','visakhapatnam','Andhra Pradesh'),('Warangal','warangal','Telangana'),('Navi Mumbai','navimumbai','Maharashtra'),
('Aizawl','aizawl','Mizoram'),('Agartala','agartala','Tripura'),('Imphal','imphal','Manipur'),('Itanagar','itanagar','Arunachal Pradesh'),('Shillong','shillong','Meghalaya'),('Dimapur','dimapur','Nagaland'),('Silchar','silchar','Assam'),('Tezpur','tezpur','Assam'),('Jaisalmer','jaisalmer','Rajasthan'),('Bikaner City','bikaner-city','Rajasthan'),
('Shirdi','shirdi','Maharashtra'),('Belagavi','belagavi','Karnataka'),('Vellore','vellore','Tamil Nadu'),('Nellore','nellore','Andhra Pradesh'),('Kakinada','kakinada','Andhra Pradesh'),('Sambalpur','sambalpur','Odisha'),('Haldwani','haldwani','Uttarakhand'),('Rohtak','rohtak','Haryana'),('Panipat','panipat','Haryana'),('Kullu','kullu','Himachal Pradesh'),('Shimla','shimla','Himachal Pradesh'),('Ayodhya','ayodhya','Uttar Pradesh');

INSERT IGNORE INTO airports(city_id,name,code)
SELECT c.id,a.name,a.code FROM cities c JOIN (
 SELECT 'mumbai' slug,'Chhatrapati Shivaji Maharaj International Airport' name,'BOM' code UNION ALL
 SELECT 'delhi','Indira Gandhi International Airport','DEL' UNION ALL SELECT 'bengaluru','Kempegowda International Airport','BLR' UNION ALL
 SELECT 'hyderabad','Rajiv Gandhi International Airport','HYD' UNION ALL SELECT 'chennai','Chennai International Airport','MAA' UNION ALL
 SELECT 'kolkata','Netaji Subhas Chandra Bose International Airport','CCU' UNION ALL SELECT 'goa','Goa International Airport','GOI' UNION ALL
 SELECT 'goa','Manohar International Airport','GOX' UNION ALL SELECT 'pune','Pune Airport','PNQ' UNION ALL
 SELECT 'ahmedabad','Sardar Vallabhbhai Patel International Airport','AMD' UNION ALL SELECT 'kochi','Cochin International Airport','COK' UNION ALL
 SELECT 'thiruvananthapuram','Thiruvananthapuram International Airport','TRV' UNION ALL SELECT 'kozhikode','Calicut International Airport','CCJ' UNION ALL
 SELECT 'mangaluru','Mangaluru International Airport','IXE' UNION ALL SELECT 'kannur','Kannur International Airport','CNN' UNION ALL
 SELECT 'jaipur','Jaipur International Airport','JAI' UNION ALL SELECT 'lucknow','Chaudhary Charan Singh International Airport','LKO' UNION ALL
 SELECT 'varanasi','Lal Bahadur Shastri International Airport','VNS' UNION ALL SELECT 'ayodhya','Maharishi Valmiki International Airport','AYJ' UNION ALL
 SELECT 'gorakhpur','Gorakhpur Airport','GOP' UNION ALL SELECT 'kanpur','Kanpur Airport','KNU' UNION ALL
 SELECT 'patna','Jay Prakash Narayan Airport','PAT' UNION ALL SELECT 'gaya','Gaya Airport','GAY' UNION ALL
 SELECT 'raipur','Swami Vivekananda Airport','RPR' UNION ALL SELECT 'bhubaneswar','Biju Patnaik International Airport','BBI' UNION ALL
 SELECT 'ranchi','Birsa Munda Airport','IXR' UNION ALL SELECT 'dehradun','Jolly Grant Airport','DED' UNION ALL
 SELECT 'srinagar','Sheikh ul Alam International Airport','SXR' UNION ALL SELECT 'jammu','Jammu Airport','IXJ' UNION ALL
 SELECT 'leh','Kushok Bakula Rimpochee Airport','IXL' UNION ALL SELECT 'amritsar','Sri Guru Ram Dass Jee International Airport','ATQ' UNION ALL
 SELECT 'chandigarh','Shaheed Bhagat Singh International Airport','IXC' UNION ALL SELECT 'guwahati','Lokpriya Gopinath Bordoloi International Airport','GAU' UNION ALL
 SELECT 'dibrugarh','Dibrugarh Airport','DIB' UNION ALL SELECT 'silchar','Silchar Airport','IXS' UNION ALL
 SELECT 'imphal','Bir Tikendrajit International Airport','IMF' UNION ALL SELECT 'agartala','Maharaja Bir Bikram Airport','IXA' UNION ALL
 SELECT 'aizawl','Lengpui Airport','AJL' UNION ALL SELECT 'shillong','Shillong Airport','SHL' UNION ALL
 SELECT 'dimapur','Dimapur Airport','DMU' UNION ALL SELECT 'itanagar','Donyi Polo Airport','HGI' UNION ALL
 SELECT 'tezpur','Tezpur Airport','TEZ' UNION ALL SELECT 'jorhat','Jorhat Airport','JRH' UNION ALL
 SELECT 'jaisalmer','Jaisalmer Airport','JSA' UNION ALL SELECT 'jodhpur','Jodhpur Airport','JDH' UNION ALL
 SELECT 'udaipur','Maharana Pratap Airport','UDR' UNION ALL SELECT 'bikaner','Nal Airport','BKB' UNION ALL
 SELECT 'surat','Surat Airport','STV' UNION ALL SELECT 'vadodara','Vadodara Airport','BDQ' UNION ALL
 SELECT 'rajkot','Rajkot International Airport','HSR' UNION ALL SELECT 'jamnagar','Jamnagar Airport','JGA' UNION ALL
 SELECT 'nashik','Nashik Airport','ISK' UNION ALL SELECT 'aurangabad','Aurangabad Airport','IXU' UNION ALL
 SELECT 'kolhapur','Kolhapur Airport','KLH' UNION ALL SELECT 'belagavi','Belagavi Airport','IXG' UNION ALL
 SELECT 'hubballi','Hubballi Airport','HBX' UNION ALL SELECT 'vijayawada','Vijayawada International Airport','VGA' UNION ALL
 SELECT 'visakhapatnam','Visakhapatnam International Airport','VTZ' UNION ALL SELECT 'tirupati','Tirupati Airport','TIR' UNION ALL
 SELECT 'madurai','Madurai Airport','IXM' UNION ALL SELECT 'coimbatore','Coimbatore International Airport','CJB' UNION ALL
 SELECT 'salem','Salem Airport','SXV' UNION ALL SELECT 'puducherry','Puducherry Airport','PNY' UNION ALL
 SELECT 'shirdi','Shirdi Airport','SAG' UNION ALL SELECT 'kullu','Bhuntar Airport','KUU' UNION ALL
 SELECT 'dharamshala','Kangra Airport','DHM' UNION ALL SELECT 'shimla','Shimla Airport','SLV'
) a ON a.slug=c.slug;
