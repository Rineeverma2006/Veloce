USE veloce_demo;

ALTER TABLE driver_verifications
  ADD COLUMN government_id_type ENUM('aadhaar','passport','voter_id') NULL AFTER licence_expiry,
  ADD COLUMN government_id_hash CHAR(64) NULL AFTER government_id_type,
  ADD COLUMN government_id_last4 CHAR(4) NULL AFTER government_id_hash,
  ADD COLUMN licence_back_path VARCHAR(500) NULL AFTER licence_front_path,
  ADD COLUMN government_id_path VARCHAR(500) NULL AFTER licence_back_path,
  ADD UNIQUE KEY uq_driver_government_id_hash(government_id_hash);

ALTER TABLE host_car_submissions
  ADD COLUMN owner_id_type ENUM('aadhaar','passport','voter_id') NULL AFTER pickup_area,
  ADD COLUMN owner_id_hash CHAR(64) NULL AFTER owner_id_type,
  ADD COLUMN owner_id_last4 CHAR(4) NULL AFTER owner_id_hash,
  ADD COLUMN owner_id_path VARCHAR(500) NULL AFTER owner_id_last4,
  ADD COLUMN registration_hash CHAR(64) NULL AFTER owner_id_path,
  ADD COLUMN registration_last4 CHAR(4) NULL AFTER registration_hash,
  ADD COLUMN rc_path VARCHAR(500) NULL AFTER registration_last4,
  ADD COLUMN puc_expiry DATE NULL AFTER rc_path,
  ADD COLUMN puc_path VARCHAR(500) NULL AFTER puc_expiry,
  ADD COLUMN insurance_expiry DATE NULL AFTER puc_path,
  ADD COLUMN insurance_path VARCHAR(500) NULL AFTER insurance_expiry,
  ADD UNIQUE KEY uq_host_registration_hash(registration_hash),
  ADD INDEX idx_host_owner_id_hash(owner_id_hash);
