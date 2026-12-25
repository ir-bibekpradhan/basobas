-- Basobas: upgrade a database created with the FIRST version (schema.sql from before email OTP, messages and videos).
-- Run it once in phpMyAdmin: select the "basobas" database, open the SQL tab, paste this file, click Go.
-- Your data is kept. It is safe to run twice. Works with MariaDB (the database that comes with XAMPP).
-- If you are starting fresh, ignore this file: schema.sql already contains everything.
USE basobas;

ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active;
ALTER TABLE users ADD COLUMN IF NOT EXISTS verification_note VARCHAR(255) NULL AFTER email_verified;
UPDATE users SET email_verified = 1 WHERE email_verified = 0;      -- accounts that already exist are treated as verified

ALTER TABLE rooms MODIFY status ENUM('pending','approved','rejected','rented','deleted') NOT NULL DEFAULT 'pending';
ALTER TABLE favourites ADD COLUMN IF NOT EXISTS created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS kind VARCHAR(20) NOT NULL DEFAULT 'info' AFTER message;
ALTER TABLE notifications ADD COLUMN IF NOT EXISTS link VARCHAR(200) NULL AFTER kind;

ALTER TABLE payments ADD COLUMN IF NOT EXISTS gateway VARCHAR(10) NOT NULL DEFAULT 'esewa' AFTER amount;

CREATE TABLE IF NOT EXISTS email_otps (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    code_hash  VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts   TINYINT NOT NULL DEFAULT 0,
    used       TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_created (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS room_videos (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    room_id    INT NOT NULL,
    filename   VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    sender_id  INT NOT NULL,
    body       VARCHAR(500) NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_booking (booking_id, id)
) ENGINE=InnoDB;
