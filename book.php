<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'room_helpers.php';

$roomId = (int) ($_POST['room_id'] ?? $_GET['room'] ?? 0);
require_login('book.php' . ($roomId > 0 ? '?room=' . $roomId : ''));

$room = null;
$error = '';
$storageError = '';
$today = new DateTimeImmutable('today');
$checkIn = $today->modify('+1 day')->format('Y-m-d');
$checkOut = $today->modify('+2 days')->format('Y-m-d');
$guests = '1';
$specialRequests = '';

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
    $room = fetch_room_by_id($pdo, $roomId);
} catch (Throwable $exception) {
    $storageError = database_error_message($exception);
}

if ($room === null && $storageError === '') {
    http_response_code(404);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $room !== null && $storageError === '') {
    $checkIn = trim(post_string('check_in_date'));
    $checkOut = trim(post_string('check_out_date'));
    $guests = trim(post_string('guests'));
    $specialRequests = trim(post_string('special_requests'));

    $dates = parse_booking_dates($checkIn, $checkOut, $today);
    $maxCap = max(1, (int) $room['capacity']);
    $guestCount = parse_guest_count($guests, $maxCap);

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } elseif ((int) $room['is_available'] !== 1) {
        $error = 'This room is currently marked unavailable by the guest house.';
    } elseif ($dates === null) {
        $error = 'Please choose valid check-in and check-out dates (check-out must be after check-in, not in the past, and up to 60 nights).';
    } elseif ($guestCount === null) {
        $error = "Guest count must be between 1 and {$maxCap} for this room.";
    } else {
        try {
            $pdo->beginTransaction();

            // Lock room row to prevent concurrent overlapping reservations
            $lockStmt = $pdo->prepare('SELECT id, price_per_night, capacity, is_available FROM rooms WHERE id = :id FOR UPDATE');
            $lockStmt->execute(['id' => (int) $room['id']]);
            $lockedRoom = $lockStmt->fetch();

            if ($lockedRoom === false || (int) $lockedRoom['is_available'] !== 1) {
                $pdo->rollBack();
                $error = 'This room is currently unavailable for booking.';
            } elseif (!is_room_available_for_dates($pdo, (int) $room['id'], $dates['check_in'], $dates['check_out'])) {
                $pdo->rollBack();
                $error = 'Sorry, this room is already reserved for the selected dates. Please choose different dates or another room.';
            } else {
                $pricePerNight = (float) $lockedRoom['price_per_night'];
                $nights = (int) $dates['nights'];
                $totalAmount = round($pricePerNight * $nights, 2);
                $bookingRef = generate_booking_reference();
                $expiresAt = (new DateTimeImmutable('+24 hours'))->format('Y-m-d H:i:s');

                $insertStmt = $pdo->prepare(
                    'INSERT INTO bookings (booking_reference, user_id, room_id, check_in_date, check_out_date, guests, nights, total_amount, status, special_requests, expires_at)
                     VALUES (:ref, :user_id, :room_id, :check_in, :check_out, :guests, :nights, :total_amount, :status, :requests, :expires_at)'
                );
                $insertStmt->execute([
                    'ref' => $bookingRef,
                    'user_id' => current_user_id(),
                    'room_id' => (int) $room['id'],
                    'check_in' => $dates['check_in'],
                    'check_out' => $dates['check_out'],
                    'guests' => $guestCount,
                    'nights' => $nights,
                    'total_amount' => $totalAmount,
                    'status' => 'pending',
                    'requests' => $specialRequests !== '' ? mb_substr($specialRequests, 0, 500) : null,
                    'expires_at' => $expiresAt,
                ]);

                $newBookingId = (int) $pdo->lastInsertId();
                $pdo->commit();

                header('Location: payment.php?booking=' . $newBookingId);
                exit;
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = database_error_message($exception);
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $storageError !== '') {
    $error = $storageError;
}

$pageTitle = $room !== null ? 'Book ' . e((string) $room['title']) . ' | Northstar Guest House' : 'Room Not Found | Northstar Guest House';
$currentPage = 'book.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container-narrow">
        <?php if ($room === null): ?>
            <div class="gs-card" style="text-align: center; padding: 3rem 2rem;">
                <h2 class="gs-section-title">Room Not Found</h2>
                <p style="color: #475569; margin-bottom: 1.5rem;">
                    <?= $storageError !== '' ? e($storageError) : 'The selected room does not exist or the link is incomplete.' ?>
                </p>
                <a href="rooms.php" class="gs-btn-primary">Browse Rooms</a>
            </div>
        <?php else: ?>
            <div class="gs-section-header">
                <h2 class="gs-section-title">Book Your Stay</h2>
                <p class="gs-section-subtitle">
                    <?= e((string) $room['title']) ?> &mdash; Room <?= e((string) $room['room_number']) ?>
                </p>
                <div class="gs-divider"></div>
            </div>

            <div class="gs-grid-2" style="align-items: start;">
                <div class="gs-card">
                    <img src="<?= e((string) $room['image_path']) ?>" alt="<?= e((string) $room['title']) ?>" style="width: 100%; height: 13rem; object-fit: cover; border-radius: 0.6rem; margin-bottom: 1.25rem;">
                    <h3 style="font-size: 1.35rem; margin-bottom: 0.5rem;"><?= e((string) $room['title']) ?></h3>
                    <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 1rem;">
                        <?= e(ucfirst((string) $room['type'])) ?> &bull; Up to <?= (int) $room['capacity'] ?> Guests
                    </p>
                    <div style="border-top: 1px solid #e2e8f0; padding-top: 1rem; display: flex; flex-direction: column; gap: 0.6rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">Rate per night</span>
                            <strong id="booking-price-per-night" data-price="<?= e((string) $room['price_per_night']) ?>" style="color: #0f172a;">
                                <?= e(format_price($room['price_per_night'])) ?>
                            </strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">Estimated stay</span>
                            <strong id="booking-nights-display" style="color: #0f172a;">1 Night</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 1.15rem; border-top: 1px solid #e2e8f0; padding-top: 0.6rem;">
                            <span style="font-weight: 700;">Estimated Total</span>
                            <strong id="booking-total-display" style="color: #b48a06;"><?= e(format_price($room['price_per_night'])) ?></strong>
                        </div>
                    </div>
                </div>

                <form method="post" action="book.php?room=<?= (int) $room['id'] ?>" class="gs-card">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">

                    <?php if ($error !== ''): ?>
                        <div class="gs-alert gs-alert-error" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <div class="gs-form-group">
                        <label for="check_in_date" class="gs-label">Check-in Date</label>
                        <input id="check_in_date" name="check_in_date" type="date" class="gs-input" min="<?= e($today->format('Y-m-d')) ?>" value="<?= e($checkIn) ?>" required>
                    </div>

                    <div class="gs-form-group">
                        <label for="check_out_date" class="gs-label">Check-out Date</label>
                        <input id="check_out_date" name="check_out_date" type="date" class="gs-input" min="<?= e($today->modify('+1 day')->format('Y-m-d')) ?>" value="<?= e($checkOut) ?>" required>
                    </div>

                    <div class="gs-form-group">
                        <label for="guests" class="gs-label">Guests (Max <?= (int) $room['capacity'] ?>)</label>
                        <input id="guests" name="guests" type="number" class="gs-input" min="1" max="<?= (int) $room['capacity'] ?>" value="<?= e($guests) ?>" required>
                    </div>

                    <div class="gs-form-group">
                        <label for="special_requests" class="gs-label">Special Requests (Optional)</label>
                        <textarea id="special_requests" name="special_requests" class="gs-textarea" rows="3" placeholder="Airport pickup, early check-in, extra bedding..."><?= e($specialRequests) ?></textarea>
                    </div>

                    <button type="submit" class="gs-btn-submit">Proceed to Payment</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
