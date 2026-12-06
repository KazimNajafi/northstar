<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

$bookingId = (int) ($_POST['booking_id'] ?? $_GET['booking'] ?? 0);
require_login('payment.php' . ($bookingId > 0 ? '?booking=' . $bookingId : ''));

$booking = null;
$error = '';
$storageError = '';
$selectedMethod = 'jazzcash';
$transactionRef = '';

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';

    if ($bookingId > 0) {
        $stmt = $pdo->prepare(
            'SELECT b.*, r.title AS room_title, r.room_number, r.type AS room_type
             FROM bookings b
             JOIN rooms r ON r.id = b.room_id
             WHERE b.id = :id AND b.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $bookingId,
            'user_id' => current_user_id(),
        ]);
        $booking = $stmt->fetch() ?: null;
    }
} catch (Throwable $exception) {
    $storageError = database_error_message($exception);
}

if ($booking !== null && $booking['status'] === 'confirmed') {
    header('Location: my-payments.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $booking !== null && $storageError === '') {
    $selectedMethod = trim(post_string('method'));
    $transactionRef = trim(post_string('transaction_reference'));
    $allowedMethods = ['jazzcash', 'easypaisa', 'bank_transfer', 'cash'];

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } elseif ($booking['status'] === 'cancelled') {
        $error = 'Cannot submit payment for a cancelled booking.';
    } elseif (!in_array($selectedMethod, $allowedMethods, true)) {
        $error = 'Please select a valid payment method.';
    } else {
        $receiptRelPath = null;
        $hasReceiptFile = isset($_FILES['receipt']) && ($_FILES['receipt']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($selectedMethod !== 'cash' && $transactionRef === '' && !$hasReceiptFile) {
            $error = 'Please enter your transaction reference ID or upload a payment receipt screenshot.';
        } elseif ($hasReceiptFile) {
            $validation = validate_image_upload($_FILES['receipt']);
            if (!$validation['ok']) {
                $error = $validation['error'];
            } else {
                $receiptDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'receipts';
                if (!is_dir($receiptDir)) {
                    mkdir($receiptDir, 0750, true);
                }
                $safeFilename = 'receipt-' . bin2hex(random_bytes(16)) . '.' . $validation['ext'];
                $targetPath = $receiptDir . DIRECTORY_SEPARATOR . $safeFilename;
                if (!move_uploaded_file((string) $_FILES['receipt']['tmp_name'], $targetPath)) {
                    $error = 'Could not save the uploaded receipt image. Please try again.';
                } else {
                    $receiptRelPath = 'uploads/receipts/' . $safeFilename;
                }
            }
        }

        if ($error === '') {
            try {
                $insertPayment = $pdo->prepare(
                    'INSERT INTO payments (booking_id, user_id, amount, method, status, transaction_reference, receipt_path)
                     VALUES (:booking_id, :user_id, :amount, :method, :status, :tx_ref, :receipt_path)'
                );
                $insertPayment->execute([
                    'booking_id' => (int) $booking['id'],
                    'user_id' => current_user_id(),
                    'amount' => (float) $booking['total_amount'],
                    'method' => $selectedMethod,
                    'status' => 'awaiting_approval',
                    'tx_ref' => $transactionRef !== '' ? mb_substr($transactionRef, 0, 120) : null,
                    'receipt_path' => $receiptRelPath,
                ]);

                $paymentId = (int) $pdo->lastInsertId();
                header('Location: booking-success.php?booking=' . (int) $booking['id'] . '&payment=' . $paymentId);
                exit;
            } catch (Throwable $exception) {
                $error = database_error_message($exception);
            }
        }
    }
}

$pageTitle = 'Complete Payment | Northstar Guest House';
$currentPage = 'payment.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container-narrow">
        <?php if ($storageError !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($storageError) ?></div>
        <?php elseif ($booking === null): ?>
            <div class="gs-card" style="text-align: center; padding: 3rem 2rem;">
                <h2 class="gs-section-title">Booking Not Found</h2>
                <p style="color: #475569; margin-bottom: 1.5rem;">We could not find that booking in your account.</p>
                <a href="home.php" class="gs-btn-primary">View My Bookings</a>
            </div>
        <?php else: ?>
            <div class="gs-section-header">
                <h2 class="gs-section-title">Complete Payment</h2>
                <p class="gs-section-subtitle">
                    Review your booking details and submit your manual payment verification for Northstar Guest House.
                </p>
                <div class="gs-divider"></div>
            </div>

            <div class="gs-grid-2" style="align-items: start;">
                <!-- Booking Summary -->
                <div class="gs-card">
                    <h3 style="font-size: 1.25rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem; margin-bottom: 1.25rem;">
                        Booking Summary
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 0.9rem;">
                        <div>
                            <span style="font-size: 0.8rem; color: #64748b; display: block;">Booking Reference</span>
                            <strong style="font-family: monospace; font-size: 1.05rem;"><?= e((string) $booking['booking_reference']) ?></strong>
                        </div>
                        <div>
                            <span style="font-size: 0.8rem; color: #64748b; display: block;">Room</span>
                            <strong style="font-size: 1.05rem;"><?= e((string) $booking['room_title']) ?> (Room <?= e((string) $booking['room_number']) ?>)</strong>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div style="background: #f8fafc; padding: 0.75rem; border-radius: 0.5rem;">
                                <span style="font-size: 0.72rem; color: #64748b; text-transform: uppercase; display: block;">Check-in</span>
                                <strong><?= e(format_travel_date((string) $booking['check_in_date'])) ?></strong>
                            </div>
                            <div style="background: #f8fafc; padding: 0.75rem; border-radius: 0.5rem;">
                                <span style="font-size: 0.72rem; color: #64748b; text-transform: uppercase; display: block;">Check-out</span>
                                <strong><?= e(format_travel_date((string) $booking['check_out_date'])) ?></strong>
                            </div>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
                            <span style="color: #64748b;">Guests</span>
                            <strong><?= (int) $booking['guests'] ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">Nights</span>
                            <strong><?= (int) $booking['nights'] ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-top: 2px solid #f1f5f9; padding-top: 0.85rem; font-size: 1.2rem;">
                            <strong>Total Due</strong>
                            <strong style="color: #b48a06;"><?= e(format_price($booking['total_amount'])) ?></strong>
                        </div>
                    </div>
                </div>

                <!-- Payment Form (Manual Verification Only) -->
                <form method="post" action="payment.php?booking=<?= (int) $booking['id'] ?>" enctype="multipart/form-data" class="gs-card">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">

                    <h3 style="font-size: 1.25rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem; margin-bottom: 1.25rem;">
                        Payment Details
                    </h3>

                    <?php if ($error !== ''): ?>
                        <div class="gs-alert gs-alert-error" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <label class="gs-label" style="text-transform: uppercase; font-size: 0.78rem; letter-spacing: 0.05em;">Select Payment Method</label>
                    <div class="gs-payment-methods">
                        <label class="gs-method-option <?= $selectedMethod === 'jazzcash' ? 'is-selected' : '' ?>" data-method="jazzcash">
                            <input type="radio" name="method" value="jazzcash" <?= $selectedMethod === 'jazzcash' ? 'checked' : '' ?>>
                            <img src="assets/images/Logos/Jazzcash-logo.png" alt="JazzCash">
                            <span>JazzCash</span>
                        </label>

                        <label class="gs-method-option <?= $selectedMethod === 'easypaisa' ? 'is-selected' : '' ?>" data-method="easypaisa">
                            <input type="radio" name="method" value="easypaisa" <?= $selectedMethod === 'easypaisa' ? 'checked' : '' ?>>
                            <img src="assets/images/Logos/Easypaisa-logo.png" alt="EasyPaisa">
                            <span>EasyPaisa</span>
                        </label>

                        <label class="gs-method-option <?= $selectedMethod === 'bank_transfer' ? 'is-selected' : '' ?>" data-method="bank_transfer">
                            <input type="radio" name="method" value="bank_transfer" <?= $selectedMethod === 'bank_transfer' ? 'checked' : '' ?>>
                            <img src="assets/images/Logos/Bank-logo.png" alt="Bank Transfer">
                            <span>Bank</span>
                        </label>

                        <label class="gs-method-option <?= $selectedMethod === 'cash' ? 'is-selected' : '' ?>" data-method="cash">
                            <input type="radio" name="method" value="cash" <?= $selectedMethod === 'cash' ? 'checked' : '' ?>>
                            <strong style="font-size: 1.35rem; color: #0B1120;">PKR</strong>
                            <span>Cash</span>
                        </label>
                    </div>

                    <!-- Instructions Panels (Placeholders) -->
                    <div data-method-panel="jazzcash" style="background: #fefce8; border: 1px solid #fde047; border-radius: 0.75rem; padding: 1rem; margin-bottom: 1.25rem; font-size: 0.88rem; color: #713f12;">
                        <strong>JazzCash Instructions (Placeholder):</strong>
                        <ul style="margin: 0.5rem 0 0 1.25rem;">
                            <li>Account Number: <strong>[Placeholder: 03XX-XXXXXXX]</strong></li>
                            <li>Account Title: <strong>Northstar Guest House</strong></li>
                        </ul>
                    </div>

                    <div data-method-panel="easypaisa" style="display: none; background: #fefce8; border: 1px solid #fde047; border-radius: 0.75rem; padding: 1rem; margin-bottom: 1.25rem; font-size: 0.88rem; color: #713f12;">
                        <strong>EasyPaisa Instructions (Placeholder):</strong>
                        <ul style="margin: 0.5rem 0 0 1.25rem;">
                            <li>Account Number: <strong>[Placeholder: 03XX-XXXXXXX]</strong></li>
                            <li>Account Title: <strong>Northstar Guest House</strong></li>
                        </ul>
                    </div>

                    <div data-method-panel="bank_transfer" style="display: none; background: #fefce8; border: 1px solid #fde047; border-radius: 0.75rem; padding: 1rem; margin-bottom: 1.25rem; font-size: 0.88rem; color: #713f12;">
                        <strong>Bank Transfer Instructions (Placeholder):</strong>
                        <ul style="margin: 0.5rem 0 0 1.25rem;">
                            <li>Bank: <strong>[Placeholder Bank Name]</strong></li>
                            <li>Account / IBAN: <strong>[Placeholder Account Number]</strong></li>
                            <li>Title: <strong>Northstar Guest House</strong></li>
                        </ul>
                    </div>

                    <div data-method-panel="cash" style="display: none; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 0.75rem; padding: 1rem; margin-bottom: 1.25rem; font-size: 0.88rem; color: #1e3a8a;">
                        <strong>Pay at Guest House:</strong> You may settle your balance in Cash (PKR) at the Northstar Guest House reception upon arrival. Your booking remains pending until confirmed by an administrator.
                    </div>

                    <div class="gs-form-group">
                        <label for="transaction_reference" class="gs-label">Transaction Reference / Note</label>
                        <input id="transaction_reference" name="transaction_reference" type="text" class="gs-input" placeholder="e.g. TID-123456789 (or arrival note for Cash)" value="<?= e($transactionRef) ?>">
                    </div>

                    <div id="receipt-upload-section" class="gs-form-group">
                        <label for="receipt_file" class="gs-label">Upload Transaction Receipt Screenshot</label>
                        <div style="position: relative; border: 2px dashed #cbd5e1; border-radius: 0.75rem; padding: 1.5rem; text-align: center; background: #f8fafc;">
                            <input id="receipt_file" name="receipt" type="file" accept="image/jpeg,image/png,image/webp" style="position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer;">
                            <p id="receipt-file-name" style="font-size: 0.9rem; font-weight: 600; color: #475569;">Click to upload your payment screenshot</p>
                            <p style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">JPG, PNG, or WEBP (Max 5 MB)</p>
                        </div>
                    </div>

                    <button type="submit" class="gs-btn-submit">
                        Submit for Verification | <?= e(format_price($booking['total_amount'])) ?>
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
