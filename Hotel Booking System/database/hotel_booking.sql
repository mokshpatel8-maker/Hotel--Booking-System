CREATE DATABASE IF NOT EXISTS hotel_booking_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hotel_booking_system;

-- =========================================================
-- 1. USERS
-- =========================================================
CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('USER', 'ADMIN') NOT NULL DEFAULT 'USER',
    status ENUM('ACTIVE', 'INACTIVE', 'BLOCKED') NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- 2. HOTELS
-- =========================================================
CREATE TABLE hotels (
    hotel_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_name VARCHAR(150) NOT NULL,
    description TEXT,
    address VARCHAR(255) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100),
    country VARCHAR(100) NOT NULL DEFAULT 'India',
    pincode VARCHAR(10),
    contact_no VARCHAR(20),
    email VARCHAR(150),
    star_rating DECIMAL(2,1) NOT NULL DEFAULT 0.0,
    status ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_hotel_rating CHECK (star_rating BETWEEN 0 AND 5)
) ENGINE=InnoDB;

-- =========================================================
-- 3. ROOM TYPES
-- =========================================================
CREATE TABLE room_types (
    room_type_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(80) NOT NULL UNIQUE,
    description TEXT,
    max_guests INT UNSIGNED NOT NULL DEFAULT 1,
    base_price DECIMAL(10,2) NOT NULL,
    amenities TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_room_type_guests CHECK (max_guests > 0),
    CONSTRAINT chk_room_type_price CHECK (base_price >= 0)
) ENGINE=InnoDB;

-- =========================================================
-- 4. ROOMS
-- =========================================================
CREATE TABLE rooms (
    room_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT UNSIGNED NOT NULL,
    room_type_id INT UNSIGNED NULL DEFAULT 1,
    room_number VARCHAR(20) NOT NULL,
    room_type VARCHAR(100) DEFAULT NULL,
    floor_no INT DEFAULT 1,
    price_per_night DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('AVAILABLE', 'OCCUPIED', 'MAINTENANCE', 'INACTIVE')
           NOT NULL DEFAULT 'AVAILABLE',
    description TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_room_hotel_number UNIQUE (hotel_id, room_number),
    CONSTRAINT fk_room_hotel
        FOREIGN KEY (hotel_id) REFERENCES hotels(hotel_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_room_type
        FOREIGN KEY (room_type_id) REFERENCES room_types(room_type_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_room_price CHECK (price_per_night >= 0)
) ENGINE=InnoDB;

-- =========================================================
-- 5. BOOKINGS
-- =========================================================
CREATE TABLE bookings (
    booking_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(30) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    guests INT UNSIGNED NOT NULL DEFAULT 1,
    room_price_per_night DECIMAL(10,2) NOT NULL,
    number_of_nights INT UNSIGNED NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL,
    booking_status ENUM(
        'PENDING',
        'CONFIRMED',
        'CHECKED_IN',
        'CHECKED_OUT',
        'CANCELLED',
        'COMPLETED'
    ) NOT NULL DEFAULT 'PENDING',
    cancellation_reason VARCHAR(255),
    booked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_at TIMESTAMP NULL,

    CONSTRAINT fk_booking_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_booking_room
        FOREIGN KEY (room_id) REFERENCES rooms(room_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_booking_dates CHECK (check_out > check_in),
    CONSTRAINT chk_booking_guests CHECK (guests > 0),
    CONSTRAINT chk_booking_nights CHECK (number_of_nights > 0),
    CONSTRAINT chk_booking_amounts CHECK (
        room_price_per_night >= 0 AND
        subtotal >= 0 AND
        tax_amount >= 0 AND
        discount_amount >= 0 AND
        total_amount >= 0
    )
) ENGINE=InnoDB;

-- =========================================================
-- 6. PAYMENTS
-- =========================================================
CREATE TABLE payments (
    payment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NOT NULL,
    transaction_id VARCHAR(100) UNIQUE,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('CASH', 'CARD', 'UPI', 'NET_BANKING', 'WALLET')
                    NOT NULL,
    payment_status ENUM('PENDING', 'PAID', 'FAILED', 'REFUNDED')
                    NOT NULL DEFAULT 'PENDING',
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_payment_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_payment_amount CHECK (amount >= 0)
) ENGINE=InnoDB;

-- =========================================================
-- 7. BOOKING CANCELLATIONS
-- =========================================================
CREATE TABLE booking_cancellations (
    cancellation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NOT NULL UNIQUE,
    cancelled_by INT UNSIGNED NOT NULL,
    reason VARCHAR(255),
    refund_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    cancelled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_cancellation_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cancellation_user
        FOREIGN KEY (cancelled_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_refund_amount CHECK (refund_amount >= 0)
) ENGINE=InnoDB;

-- =========================================================
-- 8. HOTEL REVIEWS
--    Useful for hotel viewing/reporting and future expansion.
-- =========================================================
CREATE TABLE hotel_reviews (
    review_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    booking_id BIGINT UNSIGNED,
    rating TINYINT UNSIGNED NOT NULL,
    review_text TEXT,
    status ENUM('VISIBLE', 'HIDDEN') NOT NULL DEFAULT 'VISIBLE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_review_hotel
        FOREIGN KEY (hotel_id) REFERENCES hotels(hotel_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_review_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_review_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- =========================================================
-- 9. USEFUL INDEXES FOR SEARCHING AND REPORTS
-- =========================================================
CREATE INDEX idx_hotels_city ON hotels(city);
CREATE INDEX idx_hotels_status ON hotels(status);
CREATE INDEX idx_rooms_hotel_status ON rooms(hotel_id, status);
CREATE INDEX idx_rooms_type ON rooms(room_type_id);
CREATE INDEX idx_bookings_user ON bookings(user_id);
CREATE INDEX idx_bookings_room_dates ON bookings(room_id, check_in, check_out);
CREATE INDEX idx_bookings_status ON bookings(booking_status);
CREATE INDEX idx_bookings_date ON bookings(booked_at);
CREATE INDEX idx_payments_status ON payments(payment_status);
CREATE INDEX idx_reviews_hotel ON hotel_reviews(hotel_id);

-- =========================================================
-- 10. SAMPLE MASTER DATA
-- =========================================================

INSERT INTO room_types
    (type_name, description, max_guests, base_price, amenities)
VALUES
    ('Single', 'Single bed room', 1, 1200.00, 'Wi-Fi, TV, AC'),
    ('Double', 'Double bed room', 2, 1800.00, 'Wi-Fi, TV, AC, Breakfast'),
    ('Deluxe', 'Deluxe room', 3, 2800.00, 'Wi-Fi, TV, AC, Breakfast, Mini Bar'),
    ('Suite', 'Luxury suite', 4, 4500.00, 'Wi-Fi, TV, AC, Breakfast, Mini Bar, Living Area'),
    ('Executive Suite', 'Spacious executive suite with work desk and lounge access', 3, 6000.00, 'Wi-Fi, Smart TV, AC, Work Desk, Lounge Access, Mini Bar'),
    ('Presidential Suite', 'Ultra luxury suite with panoramic views and private jacuzzi', 6, 12000.00, 'Private Jacuzzi, Panoramic Views, Butler Service, 2 King Beds, Dining Area'),
    ('Family Room', 'Comfortable family room with two queen beds and balcony', 4, 3800.00, '2 Queen Beds, Balcony, Wi-Fi, Smart TV, AC, Free Breakfast');

INSERT INTO hotels
    (hotel_id, hotel_name, description, address, city, state, country, pincode, contact_no, email, star_rating)
VALUES
    (1, 'Sample Grand Hotel', 'Sample hotel record for the Hotel Booking System.', 'Main Road', 'Anand', 'Gujarat', 'India', '388001', '9999999999', 'info@samplehotel.com', 4.0),
    (2, 'The Grand Heritage Palace', 'Experience regal luxury and rich heritage in the heart of Ahmedabad with world-class hospitality, fine dining, and serene gardens.', 'SG Highway, Bodakdev', 'Ahmedabad', 'Gujarat', 'India', '380054', '+91 79 4000 1100', 'reservations@grandheritage.com', 4.9),
    (3, 'Taj Gateway Skyline Hotel', 'Contemporary 5-star hotel offering skyline views, an infinity rooftop pool, multi-cuisine restaurants, and premier luxury suites.', 'Sindhu Bhavan Road', 'Ahmedabad', 'Gujarat', 'India', '380059', '+91 79 6600 2200', 'stay@tajgatewayskyline.com', 4.8),
    (4, 'Sayaji Palace & Suites', 'A prestigious luxury hotel located near Sayaji Baug in Vadodara, known for exemplary service, lavish banquet halls, and gourmet dining.', 'Kala Ghoda, Sayajigunj', 'Vadodara', 'Gujarat', 'India', '390005', '+91 265 236 3333', 'info@sayajipalace.com', 4.7),
    (5, 'The Surat Waterfront Hotel', 'Scenic riverside hotel overlooking the Tapi River in Surat. Features modern architecture, wellness spa, and riverside restaurant.', 'Dumas Road, Piplod', 'Surat', 'Gujarat', 'India', '395007', '+91 261 408 8888', 'contact@suratwaterfront.com', 4.6),
    (6, 'Lakeview Grand Palace Resort', 'Enchanting romantic palace resort located beside Lake Pichola, offering heritage boat rides, fine Mewari cuisine, and regal suites.', 'Lake Pichola Road', 'Udaipur', 'Rajasthan', 'India', '313001', '+91 294 242 9999', 'stay@lakeviewgrand.com', 5.0),
    (7, 'The Marine Plaza Bay Hotel', 'Iconic seafront luxury hotel on Marine Drive, Mumbai. Breathtaking views of the Arabian Sea and the Queens Necklace.', 'Marine Drive, Nariman Point', 'Mumbai', 'Maharashtra', 'India', '400020', '+91 22 2285 1234', 'concierge@marineplazabay.com', 4.8),
    (8, 'Green Pines Hill Resort', 'A tranquil hilltop retreat surrounded by dense green forests and rolling mist, perfect for weekend getaways and nature lovers.', 'Sunset Point Road', 'Saputara', 'Gujarat', 'India', '394720', '+91 2631 221 111', 'booking@greenpinesresort.com', 4.5),
    (9, 'Gir Jungle Wildlife Safari Resort', 'Eco-friendly luxury jungle lodge near Gir National Park, offering wildlife safaris, folk dances, swimming pool, and organic dining.', 'Sasan-Talala Highway', 'Sasan Gir', 'Gujarat', 'India', '362135', '+91 2877 285 555', 'safari@girjungleresort.com', 4.7);

INSERT INTO rooms
    (hotel_id, room_type_id, room_number, room_type, floor_no, price_per_night, price, status, description)
VALUES
    (1, 1, '101', 'Single', 1, 1200.00, 1200.00, 'AVAILABLE', 'Standard single bed room.'),
    (1, 2, '201', 'Double', 2, 1800.00, 1800.00, 'AVAILABLE', 'Standard double bed room.'),
    (1, 3, '301', 'Deluxe', 3, 2800.00, 2800.00, 'AVAILABLE', 'Spacious deluxe room.'),
    (1, 4, '401', 'Suite', 4, 4500.00, 4500.00, 'AVAILABLE', 'Luxury suite room.'),
    (2, 3, '101', 'Deluxe', 1, 2800.00, 2800.00, 'AVAILABLE', 'Spacious deluxe room with garden view, king size bed, and marble bathroom.'),
    (2, 2, '102', 'Double', 1, 2200.00, 2200.00, 'AVAILABLE', 'Comfortable double bed room with high-speed Wi-Fi and modern amenities.'),
    (2, 5, '201', 'Executive Suite', 2, 5500.00, 5500.00, 'AVAILABLE', 'Executive suite with private living area, smart LED TV, and lounge access.'),
    (2, 6, '301', 'Presidential Suite', 3, 11000.00, 11000.00, 'AVAILABLE', 'Ultra-luxurious presidential suite with royal decor and panoramic city views.'),
    (3, 1, '101', 'Single', 1, 1800.00, 1800.00, 'AVAILABLE', 'Cozy modern single room ideal for solo travelers and business executives.'),
    (3, 3, '201', 'Deluxe', 2, 3400.00, 3400.00, 'AVAILABLE', 'Deluxe king room with city skyline views, bathtub, and complimentary buffet breakfast.'),
    (3, 7, '202', 'Family Room', 2, 4500.00, 4500.00, 'AVAILABLE', 'Spacious family room with twin queen beds and pool view.'),
    (3, 4, '401', 'Suite', 4, 7200.00, 7200.00, 'AVAILABLE', 'Luxury Skyline Suite on the top floor with jacuzzi and skyline balcony.'),
    (4, 1, '105', 'Single', 1, 1500.00, 1500.00, 'AVAILABLE', 'Compact executive room with high-speed internet and soundproofing.'),
    (4, 2, '205', 'Double', 2, 2400.00, 2400.00, 'AVAILABLE', 'Double bed room with elegant wooden interiors and 24/7 room service.'),
    (4, 3, '305', 'Deluxe', 3, 3600.00, 3600.00, 'AVAILABLE', 'Premium deluxe room with complimentary mini-bar and garden view.'),
    (4, 4, '405', 'Suite', 4, 6500.00, 6500.00, 'AVAILABLE', 'Royal Vadodara Suite with separate lounge and bespoke butler service.'),
    (5, 2, '110', 'Double', 1, 2200.00, 2200.00, 'AVAILABLE', 'Modern double room with serene views of landscaped water features.'),
    (5, 3, '210', 'Deluxe', 2, 3200.00, 3200.00, 'AVAILABLE', 'Deluxe river-facing room with private balcony and king size bed.'),
    (5, 5, '310', 'Executive Suite', 3, 5800.00, 5800.00, 'AVAILABLE', 'Executive corner suite with panoramic glass windows overlooking the Tapi River.'),
    (6, 3, '101', 'Deluxe', 1, 4500.00, 4500.00, 'AVAILABLE', 'Traditional Mewar style deluxe room with antique teakwood furnishing.'),
    (6, 4, '201', 'Suite', 2, 8500.00, 8500.00, 'AVAILABLE', 'Lake-facing luxury suite with private terrace and handcrafted jharokha.'),
    (6, 6, '301', 'Presidential Suite', 3, 15000.00, 15000.00, 'AVAILABLE', 'Maharaja royal suite with private plunge pool and 360-degree palace lake view.'),
    (7, 1, '201', 'Single', 2, 3000.00, 3000.00, 'AVAILABLE', 'Modern sea-side single business room with workstation.'),
    (7, 3, '301', 'Deluxe', 3, 5500.00, 5500.00, 'AVAILABLE', 'Oceanfront deluxe room with direct view of the Arabian Sea waves.'),
    (7, 4, '401', 'Suite', 4, 9800.00, 9800.00, 'AVAILABLE', 'Marine Drive Suite featuring panoramic floor-to-ceiling glass windows.'),
    (8, 2, '101', 'Double', 1, 2200.00, 2200.00, 'AVAILABLE', 'Cozy wooden cottage room with private porch facing pine trees.'),
    (8, 7, '102', 'Family Room', 1, 3600.00, 3600.00, 'AVAILABLE', 'Two-bedroom family suite with lawn access and outdoor bonfire facility.'),
    (8, 3, '201', 'Deluxe', 2, 3100.00, 3100.00, 'AVAILABLE', 'Valley view deluxe room with misty sunrise panorama from the balcony.'),
    (9, 3, '101', 'Deluxe', 1, 3500.00, 3500.00, 'AVAILABLE', 'Jungle safari tented luxury cottage with AC and private deck.'),
    (9, 7, '102', 'Family Room', 1, 4800.00, 4800.00, 'AVAILABLE', 'Spacious rustic villa with twin bedrooms and organic fruit garden views.'),
    (9, 4, '201', 'Suite', 2, 7000.00, 7000.00, 'AVAILABLE', 'Lion Safari Villa with private sit-out and complimentary morning safari pass.');

INSERT INTO users
    (full_name, email, phone, password_hash, role, status)
VALUES
    ('Demo User', 'user@gmail.com', '9876543210', '$2y$10$7Ji9HR0hzRywaYvOtv7U4.Z9lxEb2WyfiXERALk.HRctGRxfKg1Fm', 'USER', 'ACTIVE'),
    ('System Admin', 'admin@gmail.com', '9876543211', '$2y$10$bjlUl4QMF33XKuHrdRqgF.XpWGd4fOufgzpTYsfRq.hYg3vJvzwrq', 'ADMIN', 'ACTIVE');

-- =========================================================
-- 11. REPORTING VIEWS
-- =========================================================

CREATE OR REPLACE VIEW v_booking_details AS
SELECT
    b.booking_id,
    b.booking_code,
    b.check_in,
    b.check_out,
    b.guests,
    b.number_of_nights,
    b.total_amount,
    b.booking_status,
    b.booked_at,
    u.user_id,
    u.full_name AS customer_name,
    u.email AS customer_email,
    u.phone AS customer_phone,
    h.hotel_id,
    h.hotel_name,
    h.city,
    r.room_id,
    r.room_number,
    COALESCE(r.room_type, rt.type_name, 'Standard Room') AS room_type
FROM bookings b
JOIN users u ON u.user_id = b.user_id
JOIN rooms r ON r.room_id = b.room_id
JOIN hotels h ON h.hotel_id = r.hotel_id
LEFT JOIN room_types rt ON rt.room_type_id = r.room_type_id;

CREATE OR REPLACE VIEW v_hotel_booking_summary AS
SELECT
    h.hotel_id,
    h.hotel_name,
    h.city,
    COUNT(DISTINCT r.room_id) AS total_rooms,
    COUNT(DISTINCT b.booking_id) AS total_bookings,
    COALESCE(SUM(
        CASE
            WHEN b.booking_status IN ('CONFIRMED','CHECKED_IN','CHECKED_OUT','COMPLETED')
            THEN b.total_amount
            ELSE 0
        END
    ), 0) AS total_revenue
FROM hotels h
LEFT JOIN rooms r ON r.hotel_id = h.hotel_id
LEFT JOIN bookings b ON b.room_id = r.room_id
GROUP BY h.hotel_id, h.hotel_name, h.city;

-- =========================================================
-- 12. COMMON SEARCH QUERY FOR AVAILABLE ROOMS
--    Example:
--    SET @check_in = '2026-09-01';
--    SET @check_out = '2026-09-03';
-- =========================================================
-- SELECT
--     h.hotel_id, h.hotel_name, h.city,
--     r.room_id, r.room_number, rt.type_name,
--     r.price_per_night
-- FROM rooms r
-- JOIN hotels h ON h.hotel_id = r.hotel_id
-- JOIN room_types rt ON rt.room_type_id = r.room_type_id
-- WHERE h.status = 'ACTIVE'
--   AND r.status = 'AVAILABLE'
--   AND NOT EXISTS (
--       SELECT 1
--       FROM bookings b
--       WHERE b.room_id = r.room_id
--         AND b.booking_status IN ('PENDING','CONFIRMED','CHECKED_IN')
--         AND b.check_in < @check_out
--         AND b.check_out > @check_in
--   );

-- =========================================================
-- END OF DATABASE
-- =========================================================
