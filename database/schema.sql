-- ============================================================
--  RideBook — database schema
--  MySQL / MariaDB (XAMPP)
--
--  Usage:
--    mysql -u root -p < database/schema.sql
--  or import this file through phpMyAdmin.
-- ============================================================

CREATE DATABASE IF NOT EXISTS ride_booking
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ride_booking;

-- ------------------------------------------------------------
--  users — registered passengers
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,           -- bcrypt hash (password_hash)
    phone      VARCHAR(15)   NOT NULL,
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  city_distances — weighted edges of the route graph
--  Treated as undirected: A->B also implies B->A.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS city_distances (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    from_city   VARCHAR(100)  NOT NULL,
    to_city     VARCHAR(100)  NOT NULL,
    distance_km DECIMAL(6,2)  NOT NULL,
    UNIQUE KEY uniq_edge (from_city, to_city)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  fare_settings — per-vehicle pricing, editable without code changes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fare_settings (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_type VARCHAR(30)  NOT NULL UNIQUE,   -- car | bike | erickshaw
    base_fare    DECIMAL(8,2) NOT NULL,
    per_km_rate  DECIMAL(8,2) NOT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
--  bookings — one row per confirmed ride
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT           NOT NULL,
    pickup       VARCHAR(100)  NOT NULL,
    dropoff      VARCHAR(100)  NOT NULL,
    distance_km  DECIMAL(6,2)  NOT NULL,
    vehicle_type VARCHAR(30)   NOT NULL,
    fare         DECIMAL(10,2) NOT NULL,
    status       ENUM('pending','accepted','completed','cancelled')
                 NOT NULL DEFAULT 'pending',
    created_at   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_bookings_user   (user_id),
    INDEX idx_bookings_status (status)
) ENGINE=InnoDB;

-- ============================================================
--  Seed data
-- ============================================================

INSERT INTO fare_settings (vehicle_type, base_fare, per_km_rate) VALUES
    ('car',       50.00, 12.00),
    ('bike',      20.00,  7.00),
    ('erickshaw', 15.00,  5.00)
ON DUPLICATE KEY UPDATE
    base_fare = VALUES(base_fare),
    per_km_rate = VALUES(per_km_rate);

-- Sample Amritsar route graph. Distances are approximate and exist so the
-- shortest-path solver has a connected graph to work with out of the box.
INSERT IGNORE INTO city_distances (from_city, to_city, distance_km) VALUES
    ('Global Group of Institutes', 'Chheharta',                  4.50),
    ('Chheharta',                  'Amritsar',                   7.20),
    ('Amritsar',                   'Golden Temple',              1.80),
    ('Amritsar',                   'Railway Station',            1.50),
    ('Amritsar',                   'Bus Stand',                  2.10),
    ('Amritsar',                   'Ranjit Avenue',              4.00),
    ('Ranjit Avenue',              'Mall of Amritsar',           2.30),
    ('Amritsar',                   'Guru Nanak Dev University',  5.60),
    ('Guru Nanak Dev University',  'Airport',                    9.80),
    ('Amritsar',                   'Airport',                   11.00),
    ('Amritsar',                   'Wagah Border',              28.00);
