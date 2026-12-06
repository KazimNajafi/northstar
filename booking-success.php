<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
require_login();

$bookingId = (int) ($_GET['booking'] ?? 0);
$paymentId = (int) ($_GET['payment'] ?? 0);
$booking = null;
$payment = null;

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
    if ($bookingId > 0) {
        $bStmt = $pdo->prepare(
            'SELECT b.*, r.title AS room_title, r.room_number
             FROM bookings b
             JOIN rooms r ON r.id = b.room_id
             WHERE b.id = :id AND b.user_id = :user_id
             LIMIT 1'
        );
        $bStmt->execute(['id' => $bookingId, 'user_id' => current_user_id()]);
        $booking = $bStmt->fetch() ?: null;
    }

    if ($paymentId > 0) {
        $pStmt = $pdo->prepare('SELECT * FROM payments WHERE id = :id AND user_id = :user_id LIMIT 1');
        $pStmt->execute(['id' => $paymentId, 'user_id' => current_user_id()]);
        $payment = $pStmt->fetch() ?: null;
    }
} catch (Throwable $exception) {
    database_error_message($exception);
}

$pageTitle = 'Booking Submitted | Northstar Guest House';
$currentPage = 'booking-success.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container-narrow">
        <div class="gs-card" style="padding: 0; overflow: hidden;">
            <div style="padding: 2rem; text-align: center; border-bottom: 1px solid #f1f5f9;">
                <div style="width: 4rem; height: 4rem; border-radius: 9999px; background: rgba(212, 175, 55, 0.14); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: #D4AF37;">
                    <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h1 style="font-family: var(--font-serif); font-size: 2rem; margin-bottom: 0.4rem;">Payment Verification Submitted</h1>
                <p style="color: #64748b;">Your payment details have been recorded for review.</p>
            </div>

            <div style="padding: 2rem; display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="gs-alert gs-alert-info" style="margin-bottom: 0;">
                    <strong style="display: block; margin-bottom: 0.35rem;">Booking is Currently Pending Approval</strong>
                    <p style="margin-bottom: 0.35rem;">
                        Your booking is under review and will be confirmed once an administrator verifies your payment.
                    </p>
                    <p style="font-size: 0.85rem;">
                        Current Status: <span class="gs-status-badge status-pending">Pending</span>
                    </p>
                </div>

                <?php if ($booking !== null): ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; background: #f8fafc; padding: 1.25rem; border-radius: 0.75rem;">
                        <div>
                            <span style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Booking Reference</span>
                            <p style="font-family: monospace; font-size: 1.05rem; font-weight: 700;"><?= e((string) $booking['booking_reference']) ?></p>
                        </div>
                        <div>
                            <span style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Room</span>
                            <p style="font-weight: 600;"><?= e((string) $booking['room_title']) ?> (<?= e((string) $booking['room_number']) ?>)</p>
                        </div>
                        <div>
                            <span style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Amount</span>
                            <p style="font-weight: 800; color: #b48a06;"><?= e(format_price($booking['total_amount'])) ?></p>
                        </div>
                        <?php if ($payment !== null): ?>
                            <div>
                                <span style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Payment Method</span>
                                <p style="font-weight: 600; text-transform: capitalize;"><?= e(str_replace('_', ' ', (string) $payment['method'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <a href="home.php" class="gs-btn-primary">View My Bookings</a>
                    <a href="my-payments.php" class="gs-btn-dark">View Payment History</a>
                    <a href="index.php" class="gs-btn-details">Back to Home</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
