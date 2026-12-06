<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'room_helpers.php';

$categoryFilter = strtolower(trim(get_string('category')));
if (!in_array($categoryFilter, ['single', 'double', 'deluxe'], true)) {
    $categoryFilter = '';
}

$rooms = [];
$dbError = '';

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
    $rooms = fetch_all_rooms($pdo, $categoryFilter);
} catch (Throwable $exception) {
    $dbError = database_error_message($exception);
}

$pageTitle = 'Our Rooms | Northstar Guest House';
$currentPage = 'rooms.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Our Luxurious Rooms</h2>
            <p class="gs-section-subtitle">
                Experience the perfect blend of mountain comfort and warm hospitality at Northstar Guest House, Skardu.
            </p>
            <div class="gs-divider"></div>
        </div>

        <div class="gs-filter-bar" role="navigation" aria-label="Room categories">
            <a href="rooms.php" class="gs-filter-pill <?= $categoryFilter === '' ? 'is-active' : '' ?>">All Rooms</a>
            <a href="rooms.php?category=single" class="gs-filter-pill <?= $categoryFilter === 'single' ? 'is-active' : '' ?>">Single</a>
            <a href="rooms.php?category=double" class="gs-filter-pill <?= $categoryFilter === 'double' ? 'is-active' : '' ?>">Double</a>
            <a href="rooms.php?category=deluxe" class="gs-filter-pill <?= $categoryFilter === 'deluxe' ? 'is-active' : '' ?>">Deluxe</a>
        </div>

        <?php if ($dbError !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($dbError) ?></div>
        <?php elseif ($rooms === []): ?>
            <div class="gs-card" style="text-align: center;">
                <p style="font-size: 1.1rem; color: #475569;">No rooms found in this category right now.</p>
                <a href="rooms.php" class="gs-btn-primary" style="margin-top: 1rem;">View All Rooms</a>
            </div>
        <?php else: ?>
            <div class="gs-grid-3">
                <?php foreach ($rooms as $room): ?>
                    <?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'room_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
