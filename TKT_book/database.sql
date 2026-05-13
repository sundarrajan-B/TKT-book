-- ============================================================
--  TKT_book – Movie Ticket Booking System
--  Master Degree CS Project | MySQL Schema
--  200 SEATS per screen: 20 rows (A–T) × 10 cols
-- ============================================================

CREATE DATABASE IF NOT EXISTS tkt_book CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tkt_book;

-- 1. Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    role ENUM('user','admin') DEFAULT 'user',
    status ENUM('active','banned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Genres
CREATE TABLE genres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE
);

-- 3. Languages
CREATE TABLE languages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE
);

-- 4. Movies
CREATE TABLE movies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    genre_id INT,
    language_id INT,
    duration_min INT DEFAULT 120,
    rating DECIMAL(3,1) DEFAULT 0.0,
    pg_rating VARCHAR(10) DEFAULT 'U/A',
    poster_url VARCHAR(300),
    trailer_url VARCHAR(300),
    release_date DATE,
    status ENUM('now_showing','coming_soon','ended') DEFAULT 'now_showing',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE SET NULL,
    FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE SET NULL
);

-- 5. Theaters
CREATE TABLE theaters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    location VARCHAR(200),
    city VARCHAR(100),
    total_screens INT DEFAULT 1
);

-- 6. Screens — 20 rows × 10 seats = 200 per screen
CREATE TABLE screens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    theater_id INT NOT NULL,
    screen_name VARCHAR(50) NOT NULL,
    total_rows INT DEFAULT 20,
    seats_per_row INT DEFAULT 10,
    FOREIGN KEY (theater_id) REFERENCES theaters(id) ON DELETE CASCADE
);

-- 7. Seat Types
CREATE TABLE seat_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(50) NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    color_code VARCHAR(10) DEFAULT '#CFB53B'
);

-- 8. Seats
CREATE TABLE seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    screen_id INT NOT NULL,
    row_label CHAR(2) NOT NULL,
    seat_number INT NOT NULL,
    seat_type_id INT NOT NULL,
    FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_type_id) REFERENCES seat_types(id)
);

-- 9. Shows
CREATE TABLE shows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    movie_id INT NOT NULL,
    screen_id INT NOT NULL,
    show_date DATE NOT NULL,
    show_time TIME NOT NULL,
    status ENUM('active','cancelled','housefull') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE CASCADE
);

-- 10. Bookings
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    show_id INT NOT NULL,
    total_seats INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    convenience_fee DECIMAL(8,2) DEFAULT 0.00,
    payment_method ENUM('card','upi','wallet','cash') DEFAULT 'card',
    payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
    booking_status ENUM('confirmed','cancelled','used') DEFAULT 'confirmed',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (show_id) REFERENCES shows(id)
);

-- 11. Booking Seats (junction)
CREATE TABLE booking_seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    seat_id INT NOT NULL,
    price_paid DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id)
);

-- 12. Reviews
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    movie_id INT NOT NULL,
    rating TINYINT CHECK (rating BETWEEN 1 AND 5),
    review_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

-- 13. Offers
CREATE TABLE offers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    description VARCHAR(255),
    discount_pct DECIMAL(5,2) DEFAULT 0,
    max_discount DECIMAL(8,2) DEFAULT 500,
    valid_from DATE,
    valid_to DATE,
    is_active TINYINT(1) DEFAULT 1
);

-- 14. Audit Log
CREATE TABLE audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100),
    table_name VARCHAR(60),
    record_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
--  SEED DATA
-- ============================================================

INSERT INTO genres (name) VALUES
('Action'),('Drama'),('Sci-Fi'),('Thriller'),('Comedy'),('Horror'),('Romance'),('Animation');

INSERT INTO languages (name) VALUES
('English'),('Tamil'),('Hindi'),('Telugu'),('Malayalam');

INSERT INTO seat_types (type_name, price, color_code) VALUES
('Recliner', 500.00, '#CFB53B'),
('Premium',  300.00, '#C0392B'),
('Standard', 150.00, '#2C3E50');

INSERT INTO theaters (name, location, city, total_screens) VALUES
('PVR CineMax',  'Phoenix Mall, Anna Nagar',      'Chennai', 4),
('INOX Galaxy',  'Express Avenue, Royapettah',     'Chennai', 3),
('SPI Palazzo',  'Forum Vijaya, Vadapalani',       'Chennai', 5);

-- ============================================================
--  SCREENS — 20 rows × 10 seats = 200 seats each
-- ============================================================
INSERT INTO screens (theater_id, screen_name, total_rows, seats_per_row) VALUES
(1,'AUDI-1',   20, 10),
(1,'AUDI-2',   20, 10),
(1,'AUDI-3',   20, 10),
(2,'SCREEN-A', 20, 10),
(2,'SCREEN-B', 20, 10),
(3,'PLATINUM', 20, 10),
(3,'GOLD',     20, 10),
(3,'SILVER',   20, 10);

-- ============================================================
--  SEATS — 200 per screen × 8 screens = 1600 total seats
--
--  Layout (per screen):
--    Rows A–B  → Recliner  (seat_type_id = 1) →  20 seats
--    Rows C–F  → Premium   (seat_type_id = 2) →  40 seats
--    Rows G–T  → Standard  (seat_type_id = 3) → 140 seats
--    ─────────────────────────────────────────────────────
--    TOTAL                                      200 seats
--
--  Aisle: visual gap between seat 5 and 6 (handled in PHP/CSS)
-- ============================================================

INSERT INTO seats (screen_id, row_label, seat_number, seat_type_id)
SELECT
    sc.id AS screen_id,
    r.row_label,
    n.seat_number,
    CASE
        WHEN r.row_label IN ('A','B')                             THEN 1  -- Recliner
        WHEN r.row_label IN ('C','D','E','F')                     THEN 2  -- Premium
        ELSE                                                           3  -- Standard (G-T)
    END AS seat_type_id
FROM screens sc
CROSS JOIN (
    SELECT 'A' AS row_label UNION ALL SELECT 'B' UNION ALL
    SELECT 'C' UNION ALL SELECT 'D' UNION ALL SELECT 'E' UNION ALL SELECT 'F' UNION ALL
    SELECT 'G' UNION ALL SELECT 'H' UNION ALL SELECT 'I' UNION ALL SELECT 'J' UNION ALL
    SELECT 'K' UNION ALL SELECT 'L' UNION ALL SELECT 'M' UNION ALL SELECT 'N' UNION ALL
    SELECT 'O' UNION ALL SELECT 'P' UNION ALL SELECT 'Q' UNION ALL SELECT 'R' UNION ALL
    SELECT 'S' UNION ALL SELECT 'T'
) r
CROSS JOIN (
    SELECT 1  AS seat_number UNION ALL SELECT 2  UNION ALL SELECT 3  UNION ALL
    SELECT 4  UNION ALL SELECT 5  UNION ALL SELECT 6  UNION ALL SELECT 7  UNION ALL
    SELECT 8  UNION ALL SELECT 9  UNION ALL SELECT 10
) n
WHERE sc.id IN (1,2,3,4,5,6,7,8)
ORDER BY sc.id, r.row_label, n.seat_number;

-- ============================================================
--  USERS
-- ============================================================
INSERT INTO users (name, email, password, phone, role) VALUES
('Admin',        'admin@tktbook.com',  'admin123', '9000000001', 'admin'),
('Sundar Rajan', 'sundar@tktbook.com', 'user123',  '9000000002', 'user'),
('Priya Devi',   'priya@tktbook.com',  'user123',  '9000000003', 'user'),
('Arun Kumar',   'arun@tktbook.com',   'user123',  '9000000004', 'user'),
('Meena S',      'meena@tktbook.com',  'user123',  '9000000005', 'user');

-- ============================================================
--  MOVIES
-- ============================================================
INSERT INTO movies (title, description, genre_id, language_id, duration_min, rating, pg_rating, poster_url, release_date, status) VALUES
('The Silicon Mind',
 'A rogue AI takes over a smart city. One engineer must shut it down before dawn.',
 3, 1, 135, 8.4, 'UA', 'https://picsum.photos/seed/silicon/400/560',  '2025-01-15', 'now_showing'),

('Kalki 3.0',
 'The prophecy is complete. A new era of gods and machines begins.',
 1, 2, 165, 9.1, 'U',  'https://picsum.photos/seed/kalki/400/560',    '2025-02-20', 'now_showing'),

('Inception Zero',
 'A team of dream-thieves face an enemy who has cracked the fifth layer.',
 2, 1, 148, 8.7, 'UA', 'https://picsum.photos/seed/inception/400/560','2025-03-05', 'now_showing'),

('Namma Chennai',
 'A heartwarming comedy about four friends navigating life in the city.',
 5, 2, 142, 7.8, 'U',  'https://picsum.photos/seed/chennai/400/560',  '2025-03-18', 'now_showing'),

('Phantom Protocol',
 'Elite spies. Zero margin. One last mission.',
 4, 1, 125, 7.5, 'A',  'https://picsum.photos/seed/phantom/400/560',  '2025-04-01', 'now_showing'),

('Dark Orbit',
 'Mankind colonises a black hole. Reality begins to shatter.',
 3, 1, 158, 8.9, 'UA', 'https://picsum.photos/seed/orbit/400/560',    '2025-05-10', 'coming_soon'),

('Laughing Bomb',
 'Stand-up comedian accidentally becomes a national hero.',
 5, 2, 110, 7.2, 'U',  'https://picsum.photos/seed/laugh/400/560',    '2025-05-20', 'coming_soon');

-- ============================================================
--  SHOWS — multiple daily slots across screens
-- ============================================================
INSERT INTO shows (movie_id, screen_id, show_date, show_time) VALUES
-- Movie 1 — AUDI-1
(1,1,'2026-05-10','10:00:00'),
(1,1,'2026-05-10','13:30:00'),
(1,1,'2026-05-10','17:00:00'),
(1,1,'2026-05-10','20:30:00'),
(1,1,'2026-05-11','10:00:00'),
(1,1,'2026-05-11','13:30:00'),
(1,1,'2026-05-11','17:00:00'),
(1,1,'2026-05-11','20:30:00'),
-- Movie 2 — AUDI-2
(2,2,'2026-05-10','10:30:00'),
(2,2,'2026-05-10','14:00:00'),
(2,2,'2026-05-10','18:00:00'),
(2,2,'2026-05-10','21:30:00'),
(2,2,'2026-05-11','10:30:00'),
(2,2,'2026-05-11','14:00:00'),
-- Movie 3 — AUDI-3
(3,3,'2026-05-10','09:30:00'),
(3,3,'2026-05-10','13:00:00'),
(3,3,'2026-05-10','16:30:00'),
(3,3,'2026-05-10','20:00:00'),
-- Movie 4 — SCREEN-A
(4,4,'2026-05-10','09:00:00'),
(4,4,'2026-05-10','12:30:00'),
(4,4,'2026-05-10','16:00:00'),
(4,4,'2026-05-10','19:30:00'),
-- Movie 5 — SCREEN-B
(5,5,'2026-05-10','11:00:00'),
(5,5,'2026-05-10','14:30:00'),
(5,5,'2026-05-10','18:00:00'),
(5,5,'2026-05-10','21:00:00'),
-- Movie 1 also on PLATINUM
(1,6,'2026-05-10','11:00:00'),
(1,6,'2026-05-10','15:00:00'),
(1,6,'2026-05-10','19:00:00');

-- ============================================================
--  OFFERS
-- ============================================================
INSERT INTO offers (code, description, discount_pct, max_discount, valid_from, valid_to) VALUES
('FIRST50',   'First booking 50% off',       50.00, 200.00, '2026-01-01', '2026-12-31'),
('WEEKEND20', 'Weekend special 20% off',      20.00, 150.00, '2026-01-01', '2026-12-31'),
('STUDENT15', 'Student discount 15% off',     15.00, 100.00, '2026-01-01', '2026-12-31'),
('BLOCK10',   '10% off on 5+ seats',          10.00,  80.00, '2026-01-01', '2026-12-31');
