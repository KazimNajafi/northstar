<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'room_helpers.php';

$roomId = (int) ($_GET['id'] ?? 0);
$room = null;
$dbError = '';

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
    $room = fetch_room_by_id($pdo, $roomId);
} catch (Throwable $exception) {
    $dbError = database_error_message($exception);
}

if ($room === null && $dbError === '') {
    http_response_code(404);
}

$pageTitle = $room !== null ? e((string) $room['title']) . ' | Northstar Guest House' : 'Room Not Found | Northstar Guest House';
$currentPage = 'room.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container">
        <?php if ($dbError !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($dbError) ?></div>
        <?php elseif ($room === null): ?>
            <div class="gs-card gs-container-narrow" style="text-align: center; padding: 3rem 2rem;">
                <h2 class="gs-section-title">Room Not Found</h2>
                <p style="color: #475569; margin-bottom: 1.5rem;">
                    The requested room could not be found or the room ID is invalid.
                </p>
                <a href="rooms.php" class="gs-btn-primary">Back to Rooms</a>
            </div>
        <?php else: ?>
            <?php $isAvailable = (int) $room['is_available'] === 1; ?>
            <div style="margin-bottom: 1.5rem;">
                <a href="rooms.php" style="font-weight: 600; color: #1e293b;">&larr; Back to All Rooms</a>
            </div>

            <div class="gs-card" style="padding: 0; overflow: hidden;">
                <div class="gs-grid-2" style="gap: 0;">
                    <div style="min-height: 22rem; background: #e2e8f0;">
                        <img
                            src="<?= e((string) $room['image_path']) ?>"
                            alt="<?= e((string) $room['title']) ?>"
                            style="width: 100%; height: 100%; object-fit: cover;"
                        >
                    </div>

                    <div style="padding: 2.25rem; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 0.75rem;">
                                <span class="gs-room-number">Room <?= e((string) $room['room_number']) ?></span>
                                <span class="gs-status-badge <?= $isAvailable ? 'status-confirmed' : 'status-cancelled' ?>">
                                    <?= $isAvailable ? 'Available' : 'Unavailable' ?>
                                </span>
                            </div>

                            <h1 style="font-family: var(--font-serif); font-size: 2rem; margin-bottom: 0.5rem;">
                                <?= e((string) $room['title']) ?>
                            </h1>

                            <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 1.25rem;">
                                Category: <strong style="color: #0f172a;"><?= e(ucfirst((string) $room['type'])) ?></strong>
                                &bull; Capacity: <strong style="color: #0f172a;">Up to <?= (int) $room['capacity'] ?> <?= (int) $room['capacity'] === 1 ? 'Guest' : 'Guests' ?></strong>
                            </p>

                            <p style="color: #334155; line-height: 1.75; margin-bottom: 1.5rem;">
                                <?= e((string) $room['description']) ?>
                            </p>
                        </div>

                        <div style="border-top: 1px solid #e2e8f0; padding-top: 1.5rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                                <span style="font-weight: 600; color: #475569;">Rate per night</span>
                                <span style="font-size: 1.75rem; font-weight: 800; color: #b48a06;">
                                    <?= e(format_price($room['price_per_night'])) ?>
                                </span>
                            </div>

                            <?php if ($isAvailable): ?>
                                <a href="book.php?room=<?= (int) $room['id'] ?>" class="gs-btn-submit" style="display: block; text-align: center;">
                                    Reserve This Room
                                </a>
                            <?php else: ?>
                                <button type="button" class="gs-btn-disabled" disabled>Currently Unavailable</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
