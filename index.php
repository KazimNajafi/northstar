<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'room_helpers.php';

$featuredRooms = [];
$dbError = '';

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
    $featuredRooms = fetch_featured_rooms($pdo, 2);
} catch (Throwable $exception) {
    $dbError = database_error_message($exception);
}

$pageTitle = 'Northstar Guest House | Skardu, Pakistan';
$pageDescription = 'Welcome to Northstar Guest House in Skardu, Pakistan. Discover calm getaways embraced by Skardu\'s majestic peaks.';
$currentPage = 'index.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<!-- HERO SECTION -->
<section class="gs-hero">
    <div class="gs-hero-bg" style="background-image: url('assets/images/skardu2.jpg');">
        <div class="gs-hero-overlay"></div>
    </div>

    <div class="gs-hero-content">
        <h1 class="gs-hero-title">Welcome to Northstar Guest House</h1>
        <h2 class="gs-hero-subtitle">Skardu</h2>
        <p class="gs-hero-lead">
            Discover calm getaways embraced by Skardu’s majestic peaks
        </p>
        <div class="gs-hero-cta">
            <a href="rooms.php" class="gs-btn-primary">Explore Rooms</a>
            <a href="contact.php" class="gs-btn-outline-light">Contact Us</a>
        </div>
    </div>

    <div class="gs-hero-bottom-bar" aria-hidden="true"></div>
</section>

<!-- OUR SERVICES SECTION -->
<section class="gs-section" id="services">
    <div class="gs-container">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Our Services</h2>
            <div class="gs-divider"></div>
        </div>
        <div class="gs-grid-3">
            <div class="gs-service-card">
                <div class="gs-service-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-6.938 0H5a2 2 0 01-2-2V10a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-.082m-6.938 0H12m0-10V6a2 2 0 012-2h.5a2 2 0 012 2v4m-6 0V6a2 2 0 012-2h.5a2 2 0 012 2v4" />
                    </svg>
                </div>
                <h3>Free Wi-Fi</h3>
                <p>Stay connected with reliable internet access throughout the guest house.</p>
            </div>

            <div class="gs-service-card">
                <div class="gs-service-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 100 4m0-4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 100 4m0-4v2m0-6V4" />
                    </svg>
                </div>
                <h3>Traditional Breakfast</h3>
                <p>Start your day with authentic local breakfast featuring fresh ingredients.</p>
            </div>

            <div class="gs-service-card">
                <div class="gs-service-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <h3>Guided Mountain Tours</h3>
                <p>Explore Skardu's breathtaking landscapes with local travel assistance.</p>
            </div>
        </div>
    </div>
</section>

<!-- FEATURED ROOMS SECTION -->
<section class="gs-section" id="featured-rooms">
    <div class="gs-container">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Featured Rooms</h2>
            <div class="gs-divider"></div>
        </div>

        <?php if ($dbError !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($dbError) ?></div>
        <?php elseif ($featuredRooms === []): ?>
            <div class="gs-card" style="text-align: center;">
                <p>Rooms are currently being updated. <a href="rooms.php" style="color: #b48a06; font-weight: 700;">View all rooms</a>.</p>
            </div>
        <?php else: ?>
            <div class="gs-grid-2">
                <?php foreach ($featuredRooms as $room): ?>
                    <div class="gs-featured-card">
                        <a href="room.php?id=<?= (int) $room['id'] ?>">
                            <img src="<?= e((string) $room['image_path']) ?>" alt="<?= e((string) $room['title']) ?>" class="gs-featured-img" loading="lazy">
                        </a>
                        <div class="gs-featured-body">
                            <h3><?= e((string) $room['title']) ?></h3>
                            <div class="gs-featured-footer">
                                <span class="gs-featured-price"><?= e(format_price($room['price_per_night'])) ?>/night</span>
                                <a href="book.php?room=<?= (int) $room['id'] ?>" class="gs-btn-primary">Book Now</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- TESTIMONIALS SECTION -->
<section class="gs-section" id="testimonials">
    <div class="gs-testimonial-box">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Guest Testimonials</h2>
            <div class="gs-divider"></div>
        </div>
        <blockquote class="gs-testimonial-quote">
            "The breathtaking views of Skardu from Northstar Guest House are simply unforgettable. The hospitality and the serene atmosphere made our stay truly peaceful."
        </blockquote>
        <cite class="gs-testimonial-cite">- A satisfied guest</cite>
    </div>
</section>

<!-- WHY CHOOSE US SECTION -->
<section class="gs-section" id="why-us">
    <div class="gs-container">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Why Choose Us</h2>
            <div class="gs-divider"></div>
        </div>
        <div class="gs-grid-3">
            <div class="gs-service-card">
                <div class="gs-service-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <h3>24/7 Hot Water</h3>
                <p>Enjoy uninterrupted hot water supply throughout your stay in Skardu.</p>
            </div>

            <div class="gs-service-card">
                <div class="gs-service-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <h3>Scenic Skardu Location</h3>
                <p>Conveniently located with easy access to Skardu's valleys, lakes, and viewpoints.</p>
            </div>

            <div class="gs-service-card">
                <div class="gs-service-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                    </svg>
                </div>
                <h3>Bonfire Terrace</h3>
                <p>Relax by the fire under the clear mountain stars on our outdoor terrace area.</p>
            </div>
        </div>
    </div>
</section>

<!-- GALLERY PREVIEW SECTION -->
<section class="gs-section" id="gallery-preview">
    <div class="gs-container">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Photo Gallery</h2>
            <div class="gs-divider"></div>
        </div>
        <div class="gs-gallery-preview-grid">
            <?php for ($i = 1; $i <= 6; $i++): ?>
                <a href="gallery.php" class="gs-gallery-preview-item">
                    <img src="assets/images/Gallery/<?= $i ?>.jpeg" alt="Northstar Guest House Gallery <?= $i ?>" loading="lazy">
                </a>
            <?php endfor; ?>
        </div>
        <div style="text-align: center; margin-top: 2rem;">
            <a href="gallery.php" class="gs-btn-dark">View Full Gallery</a>
        </div>
    </div>
</section>

<!-- FAQ SECTION -->
<section class="gs-section" id="faq">
    <div class="gs-container-narrow">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Frequently Asked Questions</h2>
            <div class="gs-divider"></div>
        </div>
        <div class="gs-faq-list">
            <details class="gs-faq-item">
                <summary>How far is Skardu Airport?</summary>
                <div class="gs-faq-answer">
                    Skardu Airport is a short drive from Northstar Guest House. Airport transfer arrangements can be requested when booking or via our contact form.
                </div>
            </details>

            <details class="gs-faq-item">
                <summary>Is parking available?</summary>
                <div class="gs-faq-answer">
                    Yes, we provide complimentary on-site parking for all our guests during their stay.
                </div>
            </details>

            <details class="gs-faq-item">
                <summary>What time is check-in and check-out?</summary>
                <div class="gs-faq-answer">
                    Standard check-in is from 2:00 PM and check-out is until 11:00 AM. Early check-in or late check-out may be arranged subject to room availability.
                </div>
            </details>

            <details class="gs-faq-item">
                <summary>What payment methods are accepted?</summary>
                <div class="gs-faq-answer">
                    We accept manual verification payments via JazzCash, EasyPaisa, and Bank Transfer (with receipt upload or transaction reference), as well as Cash upon arrival.
                </div>
            </details>
        </div>
    </div>
</section>

<!-- BOOKING CALL TO ACTION -->
<section class="gs-section" style="padding-top: 1rem; padding-bottom: 5rem;">
    <div class="gs-container-narrow">
        <div class="gs-card" style="text-align: center; background: #0B1120; color: #ffffff; padding: 3rem 2rem;">
            <h2 style="font-family: var(--font-serif); color: #ffffff; font-size: 2rem; margin-bottom: 0.75rem;">Ready for Your Skardu Getaway?</h2>
            <p style="color: #cbd5e1; max-width: 36rem; margin: 0 auto 1.75rem;">
                Browse our Single, Double, and Deluxe rooms and reserve your dates online in minutes.
            </p>
            <a href="rooms.php" class="gs-btn-primary">Browse Available Rooms</a>
        </div>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
