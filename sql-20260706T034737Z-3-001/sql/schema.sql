-- BC-RESERVA – GDS Booking Simulator
-- Database Schema
-- Academic Simulation System (No Real Payments)
-- Generated from Mermaid ERD

-- Create database
CREATE DATABASE IF NOT EXISTS bc_reserva CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bc_reserva;

-- Table: USER
-- Stores user accounts (students, instructors, admins)
CREATE TABLE USER (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('student', 'instructor', 'admin') NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: OTP
-- Stores one-time passwords for user authentication/verification
CREATE TABLE OTP (
    otp_id INT AUTO_INCREMENT PRIMARY KEY,
    otp_code VARCHAR(10) NOT NULL,
    purpose ENUM('registration', 'password_reset', 'other') NOT NULL DEFAULT 'other',
    expiration_time DATETIME NOT NULL,
    user_id INT NULL,
    email VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expiration (expiration_time),
    INDEX idx_purpose (purpose),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: FLIGHT
-- Stores available flight information for booking simulation
CREATE TABLE FLIGHT (
    flight_id INT AUTO_INCREMENT PRIMARY KEY,
    airline VARCHAR(255) NOT NULL,
    origin VARCHAR(255) NOT NULL,
    destination VARCHAR(255) NOT NULL,
    departure_date DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_departure_date (departure_date),
    INDEX idx_origin_destination (origin, destination)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: HOTEL
-- Stores available hotel information for booking simulation
CREATE TABLE HOTEL (
    hotel_id INT AUTO_INCREMENT PRIMARY KEY,
    hotel_name VARCHAR(255) NOT NULL,
    location VARCHAR(255) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_location (location),
    INDEX idx_price (price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: CAR
-- Stores available car rental information for booking simulation
CREATE TABLE CAR (
    car_id INT AUTO_INCREMENT PRIMARY KEY,
    model VARCHAR(255) NOT NULL,
    type VARCHAR(100) NOT NULL,
    price_per_day DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    INDEX idx_price_per_day (price_per_day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: BOOKING_ITEM
-- Stores booking records created by students
-- NOTE: flight_id, hotel_id, and car_id are optional (NULL allowed) since a booking may include any combination
CREATE TABLE BOOKING_ITEM (
    booking_item_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_type ENUM('flight', 'hotel', 'car', 'package') NOT NULL,
    booking_date DATETIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled', 'graded') NOT NULL DEFAULT 'pending',
    student_id INT NOT NULL,
    flight_id INT NULL,
    hotel_id INT NULL,
    car_id INT NULL,
    grade DECIMAL(5, 2) NULL COMMENT 'Grade from 0.00 to 100.00',
    remarks TEXT NULL,
    booking_snapshot LONGTEXT NULL COMMENT 'JSON: flight, hotel, car at confirmation',
    graded_by INT NULL COMMENT 'Instructor or admin who graded the booking',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (flight_id) REFERENCES FLIGHT(flight_id) ON DELETE SET NULL,
    FOREIGN KEY (hotel_id) REFERENCES HOTEL(hotel_id) ON DELETE SET NULL,
    FOREIGN KEY (car_id) REFERENCES CAR(car_id) ON DELETE SET NULL,
    FOREIGN KEY (graded_by) REFERENCES USER(user_id) ON DELETE SET NULL,
    INDEX idx_student_id (student_id),
    INDEX idx_status (status),
    INDEX idx_booking_date (booking_date),
    INDEX idx_graded_by (graded_by),
    -- Ensure at least one service (flight, hotel, or car) is selected
    CONSTRAINT chk_booking_has_service CHECK (flight_id IS NOT NULL OR hotel_id IS NOT NULL OR car_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: SIMULATION_ACTIVITY
-- Tracks user activities within the simulation system
CREATE TABLE SIMULATION_ACTIVITY (
    activity_id INT AUTO_INCREMENT PRIMARY KEY,
    activity_type VARCHAR(100) NOT NULL COMMENT 'e.g., login, booking_created, booking_graded',
    start_time DATETIME NOT NULL,
    end_time DATETIME NULL,
    status ENUM('active', 'completed', 'cancelled') NOT NULL DEFAULT 'active',
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_activity_type (activity_type),
    INDEX idx_start_time (start_time),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: NOTIFICATION
-- Stores system notifications related to bookings
CREATE TABLE NOTIFICATION (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(100) NOT NULL COMMENT 'e.g., booking_confirmed, booking_graded, reminder',
    content TEXT NOT NULL,
    sent_date DATETIME NOT NULL,
    booking_item_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_item_id) REFERENCES BOOKING_ITEM(booking_item_id) ON DELETE CASCADE,
    INDEX idx_booking_item_id (booking_item_id),
    INDEX idx_type (type),
    INDEX idx_sent_date (sent_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: E_TICKET
-- Stores electronic tickets generated for bookings
CREATE TABLE E_TICKET (
    ticket_id INT AUTO_INCREMENT PRIMARY KEY,
    qr_code VARCHAR(255) NOT NULL UNIQUE,
    issued_date DATETIME NOT NULL,
    booking_item_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_item_id) REFERENCES BOOKING_ITEM(booking_item_id) ON DELETE CASCADE,
    UNIQUE KEY unique_booking_ticket (booking_item_id),
    INDEX idx_qr_code (qr_code),
    INDEX idx_issued_date (issued_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

