-- Northstar Guest House Seed Data
-- Run after schema.sql. No hard-coded admin passwords are included;
-- use `php scripts/create-admin.php` to create an administrator account.

USE web_project_db;

INSERT INTO room_categories (name, slug, description, default_capacity)
VALUES
    ('Single', 'single', 'Cozy single rooms ideal for solo travelers exploring Skardu.', 1),
    ('Double', 'double', 'Comfortable double rooms suited for couples or two guests.', 2),
    ('Deluxe', 'deluxe', 'Spacious mountain-view suites with premium furnishings and seating.', 4)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    default_capacity = VALUES(default_capacity);

INSERT INTO rooms (room_number, category_id, title, type, description, price_per_night, capacity, is_available, is_featured, image_path)
SELECT
    v.room_number,
    c.id,
    v.title,
    v.type,
    v.description,
    v.price_per_night,
    v.capacity,
    v.is_available,
    v.is_featured,
    v.image_path
FROM (
    SELECT '101' AS room_number, 'deluxe' AS slug, 'Deluxe Mountain View Room' AS title, 'deluxe' AS type,
           'Spacious deluxe room with panoramic views of Skardu peaks, warm wooden accents, climate control, and private en-suite bath.' AS description,
           15000.00 AS price_per_night, 3 AS capacity, 1 AS is_available, 1 AS is_featured,
           'assets/images/Rooms/Room (1).jpeg' AS image_path
    UNION ALL
    SELECT '102', 'deluxe', 'Premium Suite with Balcony', 'deluxe',
           'Elevated suite featuring a private balcony overlooking the valley, king-size bedding, seating lounge, and 24/7 hot water.',
           18000.00, 4, 1, 1, 'assets/images/Rooms/Room (2).jpeg'
    UNION ALL
    SELECT '103', 'double', 'Double Valley View Room', 'double',
           'Bright double room designed for two guests with comfortable twin or queen bedding, workspace, and high-speed Wi-Fi.',
           11500.00, 2, 1, 0, 'assets/images/Rooms/Room (3).jpeg'
    UNION ALL
    SELECT '104', 'double', 'Classic Double Room', 'double',
           'Quiet, restful double room with warm lighting, fresh linens, flat-screen TV, and easy access to the terrace.',
           10500.00, 2, 1, 0, 'assets/images/Rooms/Room (4).jpeg'
    UNION ALL
    SELECT '105', 'single', 'Cozy Single Mountain Room', 'single',
           'Thoughtfully furnished single room for solo travelers and trekkers, offering peaceful rest after mountain excursions.',
           8000.00, 1, 1, 0, 'assets/images/Rooms/Room (5).jpeg'
    UNION ALL
    SELECT '106', 'single', 'Standard Single Retreat', 'single',
           'Clean and comfortable single room with climate control, study desk, complimentary breakfast access, and mountain air.',
           7500.00, 1, 1, 0, 'assets/images/Rooms/Room (6).jpeg'
) AS v
JOIN room_categories c ON c.slug = v.slug
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    description = VALUES(description),
    price_per_night = VALUES(price_per_night),
    capacity = VALUES(capacity),
    is_featured = VALUES(is_featured),
    image_path = VALUES(image_path);

-- Local development demo guest account (DemoPass123!)
INSERT INTO users (username, email, phone, password, role, status)
VALUES ('Demo Guest', 'demo@example.com', '+92 300 0000000', '$2y$10$ZMU/vNRnlOAMO0t1jF8SB.kkdkCRxPMclZe73MGP/1c9XxV5An9h6', 'user', 'active')
ON DUPLICATE KEY UPDATE id = id;
