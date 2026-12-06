<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
require_login('my-payments.php');

$payments = [];
$error = '';
$isAdmin = is_admin();

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
    if ($isAdmin) {
        $stmt = $pdo->query(
            'SELECT p.*, b.booking_reference, r.title AS room_title, u.username, u.email
             FROM payments p
             JOIN bookings b ON b.id = p.booking_id
             JOIN rooms r ON r.id = b.room_id
             JOIN users u ON u.id = p.user_id
             ORDER BY p.created_at DESC'
        );
        $payments = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            'SELECT p.*, b.booking_reference, r.title AS room_title
             FROM payments p
             JOIN bookings b ON b.id = p.booking_id
             JOIN rooms r ON r.id = b.room_id
             WHERE p.user_id = :user_id
             ORDER BY p.created_at DESC'
        );
        $stmt->execute(['user_id' => current_user_id()]);
        $payments = $stmt->fetchAll();
    }
} catch (Throwable $exception) {
    $error = database_error_message($exception);
}

$pageTitle = ($isAdmin ? 'All Payments' : 'Payment History') . ' | Northstar Guest House';
$currentPage = 'my-payments.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container-narrow">
        <div class="gs-section-header">
            <h2 class="gs-section-title"><?= $isAdmin ? 'All Payments' : 'Payment History' ?></h2>
            <p class="gs-section-subtitle">
                <?= $isAdmin ? 'Monitor all guest payment submissions across the system.' : 'View and track your submitted payments and verification status.' ?>
            </p>
            <div class="gs-divider"></div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($error) ?></div>
        <?php elseif ($payments === []): ?>
            <div class="gs-card" style="text-align: center; padding: 3rem 2rem;">
                <p style="font-size: 1.15rem; color: #64748b;">No payment records found.</p>
                <a href="home.php" class="gs-btn-primary" style="margin-top: 1rem;">View My Bookings</a>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 1rem;">
                <?php foreach ($payments as $p): ?>
                    <div class="gs-card" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                        <div>
                            <p style="font-size: 0.85rem; color: #64748b;">
                                Booking: <strong style="font-family: monospace; color: #0f172a;"><?= e((string) $p['booking_reference']) ?></strong>
                                &bull; <?= e((string) $p['room_title']) ?>
                            </p>
                            <p style="font-weight: 700; text-transform: uppercase; color: #0f172a; margin-top: 0.2rem;">
                                <?= e(str_replace('_', ' ', (string) $p['method'])) ?>
                                <?php if (!empty($p['transaction_reference'])): ?>
                                    <span style="font-weight: 400; font-size: 0.85rem; color: #475569;">(Ref: <?= e((string) $p['transaction_reference']) ?>)</span>
                                <?php endif; ?>
                            </p>
                            <?php if ($isAdmin && !empty($p['username'])): ?>
                                <p style="font-size: 0.8rem; color: #b48a06; font-weight: 600;">
                                    Guest: <?= e((string) $p['username']) ?> (<?= e((string) $p['email']) ?>)
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($p['receipt_path'])): ?>
                                <p style="margin-top: 0.4rem;">
                                    <a href="receipt.php?id=<?= (int) $p['id'] ?>" target="_blank" style="font-size: 0.85rem; color: #2563eb; font-weight: 600;">View Receipt Image &rarr;</a>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div style="text-align: right;">
                            <div style="font-size: 1.4rem; font-weight: 800; color: #b48a06;"><?= e(format_price($p['amount'])) ?></div>
                            <span class="gs-status-badge status-<?= e((string) $p['status']) ?>">
                                <?= e(str_replace('_', ' ', (string) $p['status'])) ?>
                            </span>
                            <p style="font-size: 0.78rem; color: #64748b; margin-top: 0.25rem;">
                                <?= e(date('M j, Y', strtotime((string) $p['created_at']))) ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
