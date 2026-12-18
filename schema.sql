-- ============================================================
-- B-Ticket Database Schema
-- Multi-agency intercity bus booking platform
--
-- HOW TO USE
--   * Create an empty database first (XAMPP: phpMyAdmin > New;
--     InfinityFree: MySQL Databases in the control panel), SELECT it,
--     then import this file. The file deliberately does NOT contain
--     CREATE DATABASE / USE so it works on shared hosting too.
--   * Upgrading an existing database? Run migration-2026-12.sql instead.
-- ============================================================

-- ============================================================
-- USERS  (super admin, agency admins, passengers)
-- ============================================================
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    phone         VARCHAR(30)   NOT NULL UNIQUE,
    password      VARCHAR(255)  NOT NULL,
    role          ENUM('admin','agency','passenger') NOT NULL DEFAULT 'passenger',
    agency_id     INT UNSIGNED  NULL,               -- set only when role = 'agency'
    gender        ENUM('Male','Female','Other') NULL,
    address       VARCHAR(255) NULL,
    photo         VARCHAR(255) NULL,
    status        ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
    last_login    DATETIME NULL,
    failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,   -- login lockout counter
    locked_until  DATETIME NULL,                         -- login lockout expiry
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- AGENCIES
-- ============================================================
CREATE TABLE agencies (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(150) NOT NULL,
    code          VARCHAR(20)  NOT NULL UNIQUE,
    email         VARCHAR(150) NOT NULL,
    phone         VARCHAR(30)  NOT NULL,
    address       TEXT NULL,
    logo          VARCHAR(255) NULL,
    status        ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE users
    ADD CONSTRAINT fk_users_agency
    FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE SET NULL;

-- ============================================================
-- AGENCY SETTINGS (agency-settings.php)
-- ============================================================
CREATE TABLE agency_settings (
    agency_id         INT UNSIGNED PRIMARY KEY,
    two_factor        TINYINT(1) NOT NULL DEFAULT 0,
    email_booking     TINYINT(1) NOT NULL DEFAULT 1,
    sms_booking       TINYINT(1) NOT NULL DEFAULT 0,
    daily_report      TINYINT(1) NOT NULL DEFAULT 0,
    mtn               TINYINT(1) NOT NULL DEFAULT 0,
    orange            TINYINT(1) NOT NULL DEFAULT 0,
    card              TINYINT(1) NOT NULL DEFAULT 0,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_settings_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- BUSES
-- ============================================================
CREATE TABLE buses (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id         INT UNSIGNED NOT NULL,
    plate_number      VARCHAR(30) NOT NULL UNIQUE,
    bus_type          VARCHAR(50) NOT NULL,
    total_seats       INT UNSIGNED NOT NULL DEFAULT 0,
    description       TEXT NULL,
    photo             VARCHAR(255) NULL,
    maintenance_date  DATE NULL,
    status            ENUM('Active','Maintenance','Inactive') NOT NULL DEFAULT 'Active',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_buses_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TRIPS
-- ============================================================
CREATE TABLE trips (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id       INT UNSIGNED NOT NULL,
    bus_id          INT UNSIGNED NOT NULL,
    from_city       VARCHAR(100) NOT NULL,
    to_city         VARCHAR(100) NOT NULL,
    travel_date     DATE NOT NULL,
    departure_time  TIME NOT NULL,
    fare            DECIMAL(10,2) NOT NULL,
    remarks         VARCHAR(255) NULL,
    status          ENUM('Active','Cancelled','Completed') NOT NULL DEFAULT 'Active',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_trips_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE,
    CONSTRAINT fk_trips_bus FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- BOOKINGS
-- ============================================================
CREATE TABLE bookings (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference        VARCHAR(20) NOT NULL UNIQUE,
    user_id          INT UNSIGNED NOT NULL,
    agency_id        INT UNSIGNED NOT NULL,
    trip_id          INT UNSIGNED NOT NULL,
    seat_no          VARCHAR(10) NOT NULL,
    passenger_name   VARCHAR(120) NOT NULL,
    passenger_phone  VARCHAR(30)  NOT NULL,
    amount           DECIMAL(10,2) NOT NULL,
    status           ENUM('Pending','Confirmed','Cancelled') NOT NULL DEFAULT 'Pending',
    -- 0 while the booking is live; set to the booking's own id when it is
    -- cancelled. Part of the unique key below, so a cancelled seat can be
    -- booked again while two live bookings can never share a seat.
    cancel_token     INT UNSIGNED NOT NULL DEFAULT 0,
    -- set when the agency marks the passenger as boarded (boarding check)
    boarded_at       DATETIME NULL,
    booking_date     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_trip  FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_trip_seat_v2 (trip_id, seat_no, cancel_token)
) ENGINE=InnoDB;

-- ============================================================
-- PAYMENTS
-- ============================================================
CREATE TABLE payments (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id       INT UNSIGNED NOT NULL,
    amount           DECIMAL(10,2) NOT NULL,
    method           VARCHAR(50) NOT NULL,
    status           ENUM('Pending','Paid','Failed') NOT NULL DEFAULT 'Pending',
    transaction_ref  VARCHAR(100) NULL,
    paid_at          DATETIME NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- ACTIVITY LOG  (used by add-activity.php across admin pages)
-- ============================================================
CREATE TABLE activity_logs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id   INT UNSIGNED NULL,
    user_id     INT UNSIGNED NULL,
    message     VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE,
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- PASSWORD RESET CODES  (forgot-password.php)
-- ============================================================
CREATE TABLE password_resets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier  VARCHAR(150) NOT NULL,   -- phone number or email used to request the reset
    code        VARCHAR(10) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used        TINYINT(1) NOT NULL DEFAULT 0,
    attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,   -- wrong-code guesses
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- REVIEWS  (passengers rate an agency after a completed trip)
-- ============================================================
CREATE TABLE reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    agency_id   INT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,   -- 1 to 5
    comment     VARCHAR(500) NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE,
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
    UNIQUE KEY uniq_booking_review (booking_id)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- No admin account is seeded here with a hardcoded password hash
-- (that's an easy way to end up with a known/guessable superuser).
-- Instead, set "setup_key" in db.local.php, open
-- setup-admin.php?key=YOUR_KEY once in your browser, and create the
-- first super admin with a password you choose. Then delete
-- setup-admin.php (and clear setup_key).
-- ============================================================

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
