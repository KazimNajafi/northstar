# Functional & Security Testing Report — Northstar Guest House

## 1. PHP Syntax Verification
Executed `php -l` on all 28 `.php` files in the project:
- **Result:** `0` syntax errors across all 28 files.

## 2. End-to-End Functional & Security Tests (`24 / 24 PASSED`)
Executed against live PHP 8.2.12 server (`http://127.0.0.1:8088`) and MariaDB 10.4.32 (`web_project_db`):

1. `GET /index.php` — HTTP 200, hero, services, featured rooms, testimonials, why us, gallery preview, FAQ, footer.
2. `GET /rooms.php` — HTTP 200, loads seeded rooms from MySQL.
3. `GET /room.php?id=1` — HTTP 200, displays Room 101 details.
4. `GET /gallery.php` — HTTP 200, renders 8 original gallery images and lightbox modal.
5. `GET /about.php` — HTTP 200, Northstar Guest House Skardu details.
6. `GET /contact.php` — HTTP 200, contact form with CSRF token.
7. `GET /faq.php` — HTTP 200, accurate Northstar FAQ.
8. Invalid room ID (`GET /room.php?id=999999`) — HTTP 404 handled safely.
9. Contact form `POST /contact.php` — Stored in `contact_messages`, redirected to `contact.php?sent=1`.
10. Guest registration (`POST /signin.php`) — Saved to `users` with `password_hash()`, signed in.
11. Guest logout (`POST /logout.php`) — Session destroyed, redirected.
12. Guest login (`POST /login.php`) — Authenticated via `password_verify()`.
13. Unauthorized admin access (`GET /admin.php` as guest) — Blocked with HTTP 403.
14. Past check-in date rejected on `POST /book.php`.
15. Check-out <= check-in rejected on `POST /book.php`.
16. Valid booking created (`POST /book.php?room=1`) — Server calculated 2 nights = `30000.00` PKR, verified in MySQL.
17. Overlapping booking on same room and dates rejected on server.
18. Non-image receipt upload (`evil.php`) rejected on `POST /payment.php`.
19. Valid manual payment + PNG receipt uploaded (`POST /payment.php`) — Saved in `payments` (`awaiting_approval`) and `uploads/receipts/`.
20. Admin login (`POST /login.php` with account created via `scripts/create-admin.php`) — Redirected to `admin.php`.
21. Admin views pending payment (`GET /admin.php?tab=payments`).
22. Admin approves payment (`POST /admin.php` `approve_payment`) — Payment marked `completed`, booking marked `confirmed`.
23. Guest verifies updated `confirmed` booking on `home.php` and `completed` payment on `my-payments.php`.
24. Unavailable room (`is_available = 0`) rejected on `POST /book.php`.
