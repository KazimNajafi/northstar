<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
require_login('home.php');

$userId = current_user_id();
$username = (string) ($_SESSION['username'] ?? 'Guest');
$firstName = explode(' ', trim($username))[0];

$bookings = [];
$error = '';
$flashSuccess = get_flash('success');
$flashError = get_flash('error');

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';

    // Handle booking cancellation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_string('action') === 'cancel_booking') {
        if (!csrf_is_valid()) {
            set_flash('error', 'Your session expired. Please try again.');
        } else {
            $cancelId = (int) post_string('booking_id');
            $checkStmt = $pdo->prepare(
                'SELECT id, status, check_in_date FROM bookings WHERE id = :id AND user_id = :user_id LIMIT 1'
            );
            $checkStmt->execute(['id' => $cancelId, 'user_id' => $userId]);
            $target = $checkStmt->fetch();

            $todayStr = (new DateTimeImmutable('today'))->format('Y-m-d');
            if ($target === false) {
                set_flash('error', 'Booking not found.');
            } elseif ($target['status'] === 'cancelled') {
                set_flash('error', 'This booking is already cancelled.');
            } elseif ($target['status'] === 'confirmed' && (string) $target['check_in_date'] <= $todayStr) {
                set_flash('error', 'Confirmed bookings cannot be cancelled on or after the check-in date.');
            } else {
                $upd = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = :id AND user_id = :user_id");
                $upd->execute(['id' => $cancelId, 'user_id' => $userId]);
                set_flash('success', 'Your booking has been cancelled.');
            }
        }
        header('Location: home.php');
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT b.*, r.title AS room_title, r.room_number, r.type AS room_type, r.image_path,
                (SELECT p.status FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS payment_status,
                (SELECT p.method FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS payment_method
         FROM bookings b
         JOIN rooms r ON r.id = b.room_id
         WHERE b.user_id = :user_id
         ORDER BY b.created_at DESC, b.id DESC'
    );
    $stmt->execute(['user_id' => $userId]);
    $bookings = $stmt->fetchAll();
} catch (Throwable $exception) {
    $error = database_error_message($exception);
}

$todayStr = (new DateTimeImmutable('today'))->format('Y-m-d');
$pageTitle = 'My Bookings | Northstar Guest House';
$currentPage = 'home.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container">
        <div class="gs-section-header">
            <h2 class="gs-section-title">Welcome, <?= e($firstName) ?></h2>
            <p class="gs-section-subtitle">Manage your room reservations, payment submissions, and stay history at Northstar Guest House.</p>
            <div class="gs-divider"></div>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="gs-alert gs-alert-success" role="status"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($flashError) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($bookings === []): ?>
            <div class="gs-card" style="text-align: center; padding: 3rem 2rem;">
                <h3 style="font-size: 1.4rem; margin-bottom: 0.5rem;">No Reservations Yet</h3>
                <p style="color: #64748b; margin-bottom: 1.5rem;">Explore our rooms in Skardu and reserve your dates.</p>
                <a href="rooms.php" class="gs-btn-primary">Browse Rooms</a>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <?php foreach ($bookings as $b): ?>
                    <?php
                    $canPay = $b['status'] === 'pending' && ($b['payment_status'] === null || $b['payment_status'] === 'rejected');
                    $canCancel = $b['status'] === 'pending' || ($b['status'] === 'confirmed' && (string) $b['check_in_date'] > $todayStr);
                    ?>
                    <div class="gs-card" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1.5rem;">
                        <div style="display: flex; align-items: center; gap: 1.25rem; flex: 1 1 320px;">
                            <img src="<?= e((string) $b['image_path']) ?>" alt="<?= e((string) $b['room_title']) ?>" style="width: 6.5rem; height: 5rem; object-fit: cover; border-radius: 0.6rem;">
                            <div>
                                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.25rem;">
                                    <span style="font-family: monospace; font-size: 0.85rem; color: #64748b;"><?= e((string) $b['booking_reference']) ?></span>
                                    <span class="gs-status-badge status-<?= e((string) $b['status']) ?>"><?= e((string) $b['status']) ?></span>
                                    <?php if ($b['payment_status'] !== null): ?>
                                        <span class="gs-status-badge status-<?= e((string) $b['payment_status']) ?>">
                                            Payment: <?= e(str_replace('_', ' ', (string) $b['payment_status'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <h3 style="font-size: 1.2rem; margin-bottom: 0.2rem;"><?= e((string) $b['room_title']) ?> (Room <?= e((string) $b['room_number']) ?>)</h3>
                                <p style="font-size: 0.88rem; color: #475569;">
                                    <?= e(format_travel_date((string) $b['check_in_date'])) ?> &rarr; <?= e(format_travel_date((string) $b['check_out_date'])) ?>
                                    &bull; <?= (int) $b['nights'] ?> <?= (int) $b['nights'] === 1 ? 'night' : 'nights' ?>
                                    &bull; <?= (int) $b['guests'] ?> <?= (int) $b['guests'] === 1 ? 'guest' : 'guests' ?>
                                </p>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                            <div style="text-align: right; margin-right: 0.5rem;">
                                <span style="font-size: 0.75rem; color: #64748b; display: block;">Total</span>
                                <strong style="font-size: 1.25rem; color: #b48a06;"><?= e(format_price($b['total_amount'])) ?></strong>
                            </div>

                            <?php if ($canPay): ?>
                                <a href="payment.php?booking=<?= (int) $b['id'] ?>" class="gs-btn-primary" style="padding: 0.6rem 1.2rem;">Submit Payment</a>
                            <?php endif; ?>

                            <?php if ($canCancel): ?>
                                <form method="post" action="home.php" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="cancel_booking">
                                    <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                    <button type="submit" class="gs-btn-logout" style="color: #b91c1c; background: #fee2e2; border-color: #fecaca;">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
