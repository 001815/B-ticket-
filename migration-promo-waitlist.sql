-- B-TICKET: promo codes + waiting list. Safe to run more than once.
CREATE TABLE IF NOT EXISTS promo_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  agency_id INT NOT NULL,
  code VARCHAR(30) NOT NULL,
  discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  discount_value INT NOT NULL,
  valid_from DATE NULL,
  valid_until DATE NULL,
  max_uses INT NULL,
  used_count INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_promo_code (code),
  KEY idx_promo_agency (agency_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS waiting_list (
  id INT AUTO_INCREMENT PRIMARY KEY,
  trip_id INT NOT NULL,
  agency_id INT NOT NULL,
  user_id INT NULL,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  seats_wanted TINYINT NOT NULL DEFAULT 1,
  status ENUM('Waiting','Contacted') NOT NULL DEFAULT 'Waiting',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_wait_trip_phone (trip_id, phone),
  KEY idx_wait_agency (agency_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
