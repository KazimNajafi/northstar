<?php
declare(strict_types=1);

/**
 * Reusable room card partial. Expects $room array in scope.
 */
$isAvailable = (int) ($room['is_available'] ?? 0) === 1;
$roomId = (int) $room['id'];
$imgPath = (string) ($room['image_path'] ?? 'assets/images/Rooms/Room (1).jpeg');
$categoryLabel = ucfirst((string) ($room['type'] ?? 'room'));
?>
<article class="gs-room-card">
    <div class="gs-room-media">
        <a href="room.php?id=<?= $roomId ?>" class="gs-room-img-link">
            <img
                src="<?= e($imgPath) ?>"
                alt="<?= e((string) $room['title']) ?>"
                class="gs-room-img"
                loading="lazy"
            >
        </a>
        <span class="gs-room-badge <?= $isAvailable ? 'is-available' : 'is-occupied' ?>">
            <?= $isAvailable ? 'Available' : 'Occupied' ?>
        </span>
    </div>

    <div class="gs-room-body">
        <div class="gs-room-header">
            <h3 class="gs-room-title">
                <a href="room.php?id=<?= $roomId ?>"><?= e((string) $room['title']) ?></a>
            </h3>
            <span class="gs-room-number">Room <?= e((string) $room['room_number']) ?></span>
        </div>

        <div class="gs-room-meta">
            <span class="gs-room-cat"><?= e($categoryLabel) ?></span>
            <span class="gs-room-cap">Up to <?= (int) $room['capacity'] ?> <?= (int) $room['capacity'] === 1 ? 'Guest' : 'Guests' ?></span>
        </div>

        <p class="gs-room-desc"><?= e((string) $room['description']) ?></p>

        <div class="gs-room-price-row">
            <span class="gs-room-status">
                Status: <strong class="<?= $isAvailable ? 'text-green' : 'text-red' ?>"><?= $isAvailable ? 'Available' : 'Unavailable' ?></strong>
            </span>
            <p class="gs-room-price">
                <?= e(format_price($room['price_per_night'])) ?>
                <span>/night</span>
            </p>
        </div>

        <div class="gs-room-actions">
            <a href="room.php?id=<?= $roomId ?>" class="gs-btn-details">Details</a>
            <?php if ($isAvailable): ?>
                <a href="book.php?room=<?= $roomId ?>" class="gs-btn-room-book">Book Now</a>
            <?php else: ?>
                <button type="button" class="gs-btn-disabled" disabled>Unavailable</button>
            <?php endif; ?>
        </div>
    </div>
</article>
