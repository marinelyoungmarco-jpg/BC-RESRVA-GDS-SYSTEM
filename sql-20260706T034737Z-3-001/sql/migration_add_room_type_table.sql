-- Migration: Add ROOM_TYPE table for admin-managed room types per hotel
-- Allows admins to create custom room types for each hotel

CREATE TABLE IF NOT EXISTS ROOM_TYPE (
    room_type_id INT AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT NOT NULL,
    type_name VARCHAR(255) NOT NULL COMMENT 'Room type name (e.g., Standard Room, Deluxe Room, Suite)',
    description TEXT NULL COMMENT 'Room description',
    bed_type VARCHAR(255) NULL COMMENT 'Bed configuration (e.g., 1 Double Bed or 2 Single Beds)',
    max_occupancy INT NOT NULL DEFAULT 2 COMMENT 'Maximum number of guests',
    size VARCHAR(50) NULL COMMENT 'Room size (e.g., 25 sqm)',
    amenities TEXT NULL COMMENT 'JSON array of amenities',
    price_per_night DECIMAL(10, 2) NOT NULL COMMENT 'Price per night for this room type',
    image_path VARCHAR(500) NULL COMMENT 'Path to room type image',
    status ENUM('active', 'inactive') DEFAULT 'active',
    display_order INT DEFAULT 0 COMMENT 'Order for display',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (hotel_id) REFERENCES HOTEL(hotel_id) ON DELETE CASCADE,
    INDEX idx_hotel_id (hotel_id),
    INDEX idx_status (status),
    INDEX idx_display_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
