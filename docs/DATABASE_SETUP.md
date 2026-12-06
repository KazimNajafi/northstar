# Database Setup Guide — Northstar Guest House

## Schema Overview (`schema.sql`)

The MariaDB/MySQL database `web_project_db` (`utf8mb4_unicode_ci`) contains 6 core tables:

1. `users`: Guest and administrator accounts (`id`, `username`, `email`, `phone`, `password` bcrypt/argon2 hash, `role`, `status`, `created_at`, `updated_at`).
2. `room_categories`: Room types (`Single`, `Double`, `Deluxe`).
3. `rooms`: Guest house rooms (`room_number`, `category_id` FK -> `room_categories`, `title`, `type`, `description`, `price_per_night`, `capacity`, `is_available`, `is_featured`, `image_path`).
4. `bookings`: Reservations (`booking_reference`, `user_id` FK -> `users`, `room_id` FK -> `rooms`, `check_in_date`, `check_out_date`, `guests`, `nights`, `total_amount`, `status`, `special_requests`, `expires_at` 24-hour hold).
5. `payments`: Manual payment records (`booking_id` FK -> `bookings`, `user_id` FK -> `users`, `amount`, `method` ENUM('jazzcash','easypaisa','bank_transfer','cash'), `status` ENUM('pending','awaiting_approval','completed','rejected'), `transaction_reference`, `receipt_path`, `admin_notes`, `reviewed_by`, `reviewed_at`).
6. `contact_messages`: Guest inquiries (`name`, `email`, `subject`, `message`, `status`, `reviewed_by`, `reviewed_at`).

## Installation Commands

```bash
mysql -u root -p < schema.sql
mysql -u root -p < seed.sql
```

## Creating an Administrator

```bash
php scripts/create-admin.php
```
