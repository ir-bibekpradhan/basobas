-- Basobas database schema
-- Import this file first, then seed.sql (see docs/SETUP_MANUAL.md).
-- Works with MySQL 5.7+ and MariaDB 10.3+ (XAMPP).

DROP DATABASE IF EXISTS basobas;
CREATE DATABASE basobas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE basobas;

-- ---------------------------------------------------------------
-- Accounts
-- ---------------------------------------------------------------
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    phone         VARCHAR(15)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,               -- bcrypt hash, never the real password
    role          ENUM('tenant','landlord','admin') NOT NULL,
    is_verified   TINYINT(1) NOT NULL DEFAULT 0,       -- landlords must be verified by the admin
    is_active     TINYINT(1) NOT NULL DEFAULT 1,       -- admin can deactivate an account
    email_verified TINYINT(1) NOT NULL DEFAULT 0,      -- set to 1 after the user enters the emailed code (OTP)
    verification_note VARCHAR(255) NULL,               -- why the admin removed a landlord's verification
    id_document   VARCHAR(100) NULL,                   -- landlord ID photo (stored in /private)
    register_ip   VARCHAR(45)  NULL,                   -- used to limit fake sign-ups
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- One-time codes (OTP) sent by email to confirm that the email address belongs to the user
CREATE TABLE email_otps (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    code_hash  VARCHAR(255) NOT NULL,                  -- the 6 digit code is stored hashed, like a password
    expires_at DATETIME NOT NULL,
    attempts   TINYINT NOT NULL DEFAULT 0,             -- wrong tries, the code is locked after 5
    used       TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_created (user_id, created_at)
) ENGINE=InnoDB;

-- Every login try is saved here so we can lock an account after too many failures
CREATE TABLE login_attempts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(150) NOT NULL,
    ip         VARCHAR(45)  NOT NULL,
    success    TINYINT(1) NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_email_time (email, created_at),
    INDEX idx_ip_time (ip, created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Places
-- ---------------------------------------------------------------
CREATE TABLE areas (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    lat  DECIMAL(9,6) NOT NULL,
    lng  DECIMAL(9,6) NOT NULL
) ENGINE=InnoDB;

-- Colleges and offices a tenant can choose as the "target" for distance
CREATE TABLE landmarks (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('college','office','other') NOT NULL DEFAULT 'college',
    lat  DECIMAL(9,6) NOT NULL,
    lng  DECIMAL(9,6) NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Rooms
-- ---------------------------------------------------------------
CREATE TABLE rooms (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    landlord_id INT NOT NULL,
    title       VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    room_type   ENUM('single_room','double_room','flat','hostel') NOT NULL,
    rent        INT NOT NULL,                          -- monthly rent in NPR
    area_id     INT NOT NULL,
    address     VARCHAR(200) NOT NULL,
    latitude    DECIMAL(9,6) NOT NULL,
    longitude   DECIMAL(9,6) NOT NULL,
    has_wifi    TINYINT(1) NOT NULL DEFAULT 0,
    has_parking TINYINT(1) NOT NULL DEFAULT 0,
    has_water   TINYINT(1) NOT NULL DEFAULT 0,         -- 24-hour water
    has_bath    TINYINT(1) NOT NULL DEFAULT 0,         -- attached bathroom
    status      ENUM('pending','approved','rejected','rented','deleted') NOT NULL DEFAULT 'pending',   -- deleted = removed by the landlord (kept for history)
    admin_note  VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (landlord_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (area_id) REFERENCES areas(id),
    INDEX idx_status (status),
    INDEX idx_area_type (area_id, room_type)
) ENGINE=InnoDB;

CREATE TABLE room_images (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    room_id    INT NOT NULL,
    filename   VARCHAR(100) NOT NULL,
    image_hash CHAR(64) NOT NULL,                      -- SHA-256, used to find copied photos
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    INDEX idx_hash (image_hash)
) ENGINE=InnoDB;

CREATE TABLE room_videos (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    room_id    INT NOT NULL,
    filename   VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Warnings for the admin (possible duplicate, very low price, copied photo)
CREATE TABLE fraud_flags (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    room_id    INT NOT NULL,
    reason     VARCHAR(255) NOT NULL,
    resolved   TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Tenant side
-- ---------------------------------------------------------------
CREATE TABLE tenant_preferences (
    user_id         INT PRIMARY KEY,
    landmark_id     INT NULL,
    max_budget      INT NOT NULL DEFAULT 10000,
    max_distance_km DECIMAL(4,1) NOT NULL DEFAULT 5.0,
    room_type       VARCHAR(20) NOT NULL DEFAULT 'any',
    want_wifi       TINYINT(1) NOT NULL DEFAULT 0,
    want_parking    TINYINT(1) NOT NULL DEFAULT 0,
    want_water      TINYINT(1) NOT NULL DEFAULT 0,
    want_bath       TINYINT(1) NOT NULL DEFAULT 0,
    w_price         TINYINT NOT NULL DEFAULT 30,       -- weights, 0 to 100
    w_distance      TINYINT NOT NULL DEFAULT 30,
    w_type          TINYINT NOT NULL DEFAULT 15,
    w_facilities    TINYINT NOT NULL DEFAULT 15,
    w_rating        TINYINT NOT NULL DEFAULT 10,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (landmark_id) REFERENCES landmarks(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE favourites (
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, room_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Bookings (a visit request + a deposit)
-- ---------------------------------------------------------------
CREATE TABLE bookings (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    room_id        INT NOT NULL,
    tenant_id      INT NOT NULL,
    visit_start    DATETIME NOT NULL,
    visit_end      DATETIME NOT NULL,
    move_in_date   DATE NOT NULL,
    status         ENUM('pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
    deposit_amount INT NOT NULL DEFAULT 0,
    -- none = not needed yet, unpaid = waiting for tenant, held = paid to Basobas and kept safe,
    -- released = paid out to landlord, refunded = given back to tenant, paid_direct = paid at visit
    deposit_status ENUM('none','unpaid','held','released','refunded','paid_direct') NOT NULL DEFAULT 'none',
    payment_method ENUM('none','esewa','pay_at_visit') NOT NULL DEFAULT 'none',
    dispute_status ENUM('none','open','resolved') NOT NULL DEFAULT 'none',
    dispute_note   VARCHAR(255) NULL,
    fee_amount     INT NOT NULL DEFAULT 0,             -- Basobas service fee, set when released
    payout_amount  INT NOT NULL DEFAULT 0,             -- amount paid to the landlord
    paid_at        DATETIME NULL,
    released_at    DATETIME NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (tenant_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_room_time (room_id, visit_start, visit_end),
    INDEX idx_deposit (deposit_status, dispute_status, visit_end)
) ENGINE=InnoDB;

CREATE TABLE payments (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    booking_id       INT NOT NULL,
    transaction_uuid VARCHAR(60) NOT NULL UNIQUE,      -- our own unique ID sent to eSewa
    amount           INT NOT NULL,
    gateway          VARCHAR(10) NOT NULL DEFAULT 'esewa',   -- esewa = the real test site, demo = the built-in demo payment page
    status           ENUM('initiated','success','failed') NOT NULL DEFAULT 'initiated',
    esewa_ref        VARCHAR(60) NULL,                 -- transaction code returned by eSewa
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at     DATETIME NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    room_id    INT NOT NULL,
    tenant_id  INT NOT NULL,
    booking_id INT NOT NULL UNIQUE,                    -- one review per completed booking
    rating     TINYINT NOT NULL,
    comment    VARCHAR(500) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (tenant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Messages and logs
-- ---------------------------------------------------------------
CREATE TABLE notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    message    VARCHAR(255) NOT NULL,
    kind       VARCHAR(20) NOT NULL DEFAULT 'info',     -- booking, payment, room, account, message (chooses the icon)
    link       VARCHAR(200) NULL,                       -- page that opens when the notification is clicked
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- Chat between the tenant and the landlord of a visit request
CREATE TABLE messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    sender_id  INT NOT NULL,
    body       VARCHAR(500) NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_booking (booking_id, id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NULL,                               -- NULL means the system did it
    action     VARCHAR(60) NOT NULL,
    details    VARCHAR(255) NULL,
    ip         VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created (created_at)
) ENGINE=InnoDB;
