-- Northstar Guest House Management System
-- MySQL / MariaDB Schema (Ubuntu Linux + Apache2 + PHP 8+)

CREATE DATABASE IF NOT EXISTS web_project_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE web_project_db;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(80) NOT NULL,
    email VARCHAR(254) NOT NULL,
    phone VARCHAR(30) NULL DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY users_username_unique (username),
    UNIQUE KEY users_email_unique (email),
    KEY users_role_status_index (role, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS room_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) NOT NULL,
    description VARCHAR(255) NOT NULL,
    default_capacity TINYINT UNSIGNED NOT NULL DEFAULT 2,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY room_categories_slug_unique (slug)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    room_number VARCHAR(20) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(140) NOT NULL,
    type ENUM('single', 'double', 'deluxe') NOT NULL,
    description TEXT NOT NULL,
    price_per_night DECIMAL(10, 2) UNSIGNED NOT NULL,
    capacity TINYINT UNSIGNED NOT NULL DEFAULT 2,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    image_path VARCHAR(255) NOT NULL DEFAULT 'assets/images/Rooms/Room (1).jpeg',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY rooms_room_number_unique (room_number),
    KEY rooms_category_id_index (category_id),
    KEY rooms_type_available_index (type, is_available),
    KEY rooms_featured_index (is_featured),
    CONSTRAINT rooms_category_id_foreign
        FOREIGN KEY (category_id) REFERENCES room_categories (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_reference VARCHAR(24) NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NOT NULL,
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    guests TINYINT UNSIGNED NOT NULL DEFAULT 1,
    nights SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    total_amount DECIMAL(10, 2) UNSIGNED NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
    special_requests VARCHAR(500) NULL DEFAULT NULL,
    expires_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY bookings_reference_unique (booking_reference),
    KEY bookings_user_id_index (user_id),
    KEY bookings_room_dates_index (room_id, check_in_date, check_out_date),
    KEY bookings_status_expires_index (status, expires_at),
    CONSTRAINT bookings_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT bookings_room_id_foreign
        FOREIGN KEY (room_id) REFERENCES rooms (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT bookings_dates_check CHECK (check_out_date > check_in_date),
    CONSTRAINT bookings_guests_check CHECK (guests >= 1)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10, 2) UNSIGNED NOT NULL,
    method ENUM('jazzcash', 'easypaisa', 'bank_transfer', 'cash') NOT NULL,
    status ENUM('pending', 'awaiting_approval', 'completed', 'rejected') NOT NULL DEFAULT 'awaiting_approval',
    transaction_reference VARCHAR(120) NULL DEFAULT NULL,
    receipt_path VARCHAR(255) NULL DEFAULT NULL,
    admin_notes VARCHAR(255) NULL DEFAULT NULL,
    reviewed_by INT UNSIGNED NULL DEFAULT NULL,
    reviewed_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY payments_booking_id_index (booking_id),
    KEY payments_user_id_index (user_id),
    KEY payments_status_index (status),
    CONSTRAINT payments_booking_id_foreign
        FOREIGN KEY (booking_id) REFERENCES bookings (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT payments_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT payments_reviewed_by_foreign
        FOREIGN KEY (reviewed_by) REFERENCES users (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    subject VARCHAR(180) NOT NULL DEFAULT 'General Inquiry',
    message TEXT NOT NULL,
    status ENUM('new', 'reviewed') NOT NULL DEFAULT 'new',
    reviewed_by INT UNSIGNED NULL DEFAULT NULL,
    reviewed_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY contact_messages_status_index (status),
    CONSTRAINT contact_messages_reviewed_by_foreign
        FOREIGN KEY (reviewed_by) REFERENCES users (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;
