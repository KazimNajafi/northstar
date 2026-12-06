# Functional Reference Comparison — Gang Sengy (MERN) vs Northstar (PHP + MySQL)

| Area | Original MERN File / API | Northstar PHP File | Database Table | Test Performed | Result |
| --- | --- | --- | --- | --- | --- |
| Homepage | `pages/home.jsx`, `OurServices.jsx`, `FeaturedRooms.jsx`, `Testimonial.jsx`, `WhyUs.jsx`, `PhotoGallery.jsx`, `FAQ.jsx` | `index.php` | `rooms` | HTTP 200 + visual inspection across 1440px, 820px, 390px | PASS |
| Navbar | `components/navbar.jsx` | `includes/header.php`, `assets/css/style.css`, `assets/js/app.js` | - | Floating pill, scroll hide/show, mobile drawer | PASS |
| Footer | `components/Footer.jsx`, `WhatsAppWidget.jsx` | `includes/footer.php` | - | Links, Northstar branding, WhatsApp widget | PASS |
| Room Listing | `pages/rooms.jsx`, `/api/rooms` | `rooms.php`, `includes/room_card.php` | `rooms`, `room_categories` | HTTP 200, category filter, availability badge | PASS |
| Room Details | `pages/Booking.jsx` + room card | `room.php` | `rooms` | HTTP 200 valid ID, HTTP 404 invalid ID | PASS |
| Gallery | `pages/Gallery.jsx` | `gallery.php`, `assets/js/app.js` | - | Masonry layout + JS lightbox (next/prev/close/Esc) | PASS |
| About | `pages/About.jsx` | `about.php` | - | HTTP 200, 3-card layout with Northstar Skardu copy | PASS |
| Contact | `pages/Contact.jsx`, `POST /api/contact` | `contact.php` | `contact_messages` | CSRF + validation + DB insert + redirect | PASS |
| Registration | `pages/register.jsx`, `POST /api/auth/register` | `signin.php`, `register.php` | `users` | `password_hash()`, duplicate check, session login | PASS |
| Login | `pages/login.jsx`, `POST /api/auth/login` | `login.php` | `users` | `password_verify()`, session regeneration, role redirect | PASS |
| User Dashboard | `pages/MyPayments.jsx` + bookings | `home.php` | `bookings`, `payments`, `rooms` | View bookings, payment status, cancel booking | PASS |
| Booking | `pages/Booking.jsx`, `bookingService.js` | `book.php`, `includes/room_helpers.php` | `bookings`, `rooms` | Server price calc, 24h hold, date validation | PASS |
| Availability | `bookingService.js` overlap query | `includes/room_helpers.php` | `bookings`, `rooms` | `FOR UPDATE` lock + overlap rejection | PASS |
| Payments | `pages/Payment.jsx`, `paymentService.js` | `payment.php`, `booking-success.php`, `my-payments.php`, `receipt.php` | `payments`, `bookings` | Manual JazzCash/EasyPaisa/Bank/Cash + receipt upload (no fake card form) | PASS |
| Admin Dashboard | `pages/Admin.jsx` | `admin.php` | All tables | 403 for non-admin, live stats, awaiting approvals | PASS |
| Room Management | `Admin.jsx`, `roomController.js` | `admin.php?tab=rooms` | `rooms` | Create, edit, toggle availability, safe delete | PASS |
| Booking Management | `Admin.jsx`, `bookingsController.js` | `admin.php?tab=bookings` | `bookings` | Search, status filter, confirm/cancel | PASS |
| Payment Approval | `Admin.jsx`, `paymentController.js` | `admin.php?tab=payments`, `receipt.php` | `payments`, `bookings` | View receipt, approve (confirms booking), reject | PASS |
| Contact Management | `contactController.js` | `admin.php?tab=messages` | `contact_messages` | View inquiries, mark reviewed | PASS |
| Responsive Behavior | Tailwind responsive classes | `assets/css/style.css` | - | Tested at 1440px, 820px, 390px | PASS |
