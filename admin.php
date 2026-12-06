<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'room_helpers.php';

require_login('admin.php');

$userId = current_user_id();
$username = (string) ($_SESSION['username'] ?? 'User');
$currentUserRole = 'user';
$dbError = '';

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
    $roleStmt = $pdo->prepare('SELECT role, status FROM users WHERE id = :id LIMIT 1');
    $roleStmt->execute(['id' => $userId]);
    $userRow = $roleStmt->fetch();
    $currentUserRole = (string) ($userRow['role'] ?? 'user');
    $_SESSION['role'] = $currentUserRole;
} catch (Throwable $exception) {
    $dbError = database_error_message($exception);
}

if ($currentUserRole !== 'admin') {
    http_response_code(403);
    $pageTitle = 'Access Denied | Northstar Guest House';
    $currentPage = 'admin.php';
    require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
    ?>
    <section class="gs-page-section" style="display: flex; align-items: center; justify-content: center;">
        <div class="gs-card" style="max-width: 32rem; text-align: center;">
            <h2 class="gs-section-title" style="font-size: 1.9rem;">Administrator Access Required</h2>
            <p style="color: #475569; margin-bottom: 1.5rem;">
                You are signed in as <strong><?= e($username) ?></strong> (Role: <?= e($currentUserRole) ?>). This area is restricted to administrators.
            </p>
            <a href="home.php" class="gs-btn-primary">Return to My Bookings</a>
        </div>
    </section>
    <?php
    require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
    exit;
}

$activeTab = get_string('tab');
if (!in_array($activeTab, ['overview', 'rooms', 'bookings', 'payments', 'users', 'messages'], true)) {
    $activeTab = 'overview';
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbError === '') {
    $redirectTab = post_string('tab');
    if (!in_array($redirectTab, ['overview', 'rooms', 'bookings', 'payments', 'users', 'messages'], true)) {
        $redirectTab = 'overview';
    }

    if (!csrf_is_valid()) {
        set_flash('error', 'Your session expired. Please try again.');
        header('Location: admin.php?tab=' . urlencode($redirectTab));
        exit;
    }

    $action = post_string('action');

    try {
        if ($action === 'create_room' || $action === 'update_room') {
            $roomNumber = trim(post_string('room_number'));
            $type = trim(post_string('type'));
            $title = trim(post_string('title'));
            $description = trim(post_string('description'));
            $price = (float) post_string('price_per_night');
            $capacity = (int) post_string('capacity');
            $isAvailable = post_string('is_available') === '1' ? 1 : 0;
            $isFeatured = post_string('is_featured') === '1' ? 1 : 0;
            $imageChoice = trim(post_string('image_choice'));

            if ($roomNumber === '' || !in_array($type, ['single', 'double', 'deluxe'], true) || $title === '' || $description === '' || $price <= 0 || $capacity < 1 || $capacity > 12) {
                set_flash('error', 'Please fill in all room fields with valid values.');
            } else {
                $catStmt = $pdo->prepare('SELECT id FROM room_categories WHERE slug = :slug LIMIT 1');
                $catStmt->execute(['slug' => $type]);
                $categoryId = (int) $catStmt->fetchColumn();

                $imagePath = $imageChoice !== '' ? $imageChoice : 'assets/images/Rooms/Room (1).jpeg';

                if (isset($_FILES['room_image']) && ($_FILES['room_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $imgVal = validate_image_upload($_FILES['room_image']);
                    if (!$imgVal['ok']) {
                        set_flash('error', $imgVal['error']);
                        header('Location: admin.php?tab=rooms');
                        exit;
                    }
                    $roomImgDir = __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'Rooms';
                    $newName = 'room-' . bin2hex(random_bytes(8)) . '.' . $imgVal['ext'];
                    if (move_uploaded_file((string) $_FILES['room_image']['tmp_name'], $roomImgDir . DIRECTORY_SEPARATOR . $newName)) {
                        $imagePath = 'assets/images/Rooms/' . $newName;
                    }
                }

                if ($action === 'create_room') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO rooms (room_number, category_id, title, type, description, price_per_night, capacity, is_available, is_featured, image_path)
                         VALUES (:num, :cat, :title, :type, :descr, :price, :cap, :avail, :feat, :img)'
                    );
                    $stmt->execute([
                        'num' => $roomNumber,
                        'cat' => $categoryId,
                        'title' => $title,
                        'type' => $type,
                        'descr' => $description,
                        'price' => $price,
                        'cap' => $capacity,
                        'avail' => $isAvailable,
                        'feat' => $isFeatured,
                        'img' => $imagePath,
                    ]);
                    set_flash('success', "Room {$roomNumber} created successfully.");
                } else {
                    $roomId = (int) post_string('room_id');
                    $stmt = $pdo->prepare(
                        'UPDATE rooms
                         SET room_number = :num, category_id = :cat, title = :title, type = :type,
                             description = :descr, price_per_night = :price, capacity = :cap,
                             is_available = :avail, is_featured = :feat, image_path = :img
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        'num' => $roomNumber,
                        'cat' => $categoryId,
                        'title' => $title,
                        'type' => $type,
                        'descr' => $description,
                        'price' => $price,
                        'cap' => $capacity,
                        'avail' => $isAvailable,
                        'feat' => $isFeatured,
                        'img' => $imagePath,
                        'id' => $roomId,
                    ]);
                    set_flash('success', "Room {$roomNumber} updated successfully.");
                }
            }
        } elseif ($action === 'toggle_room_availability') {
            $roomId = (int) post_string('room_id');
            $stmt = $pdo->prepare('UPDATE rooms SET is_available = 1 - is_available WHERE id = :id');
            $stmt->execute(['id' => $roomId]);
            set_flash('success', 'Room availability updated.');
        } elseif ($action === 'delete_room') {
            $roomId = (int) post_string('room_id');
            $checkBookings = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE room_id = :id');
            $checkBookings->execute(['id' => $roomId]);
            if ((int) $checkBookings->fetchColumn() > 0) {
                set_flash('error', 'Cannot delete a room that has existing booking records. Mark it unavailable instead.');
            } else {
                $del = $pdo->prepare('DELETE FROM rooms WHERE id = :id');
                $del->execute(['id' => $roomId]);
                set_flash('success', 'Room deleted successfully.');
            }
        } elseif ($action === 'update_booking_status') {
            $bookingId = (int) post_string('booking_id');
            $newStatus = post_string('status');
            if (!in_array($newStatus, ['pending', 'confirmed', 'cancelled'], true)) {
                set_flash('error', 'Invalid booking status.');
            } else {
                $stmt = $pdo->prepare('UPDATE bookings SET status = :status WHERE id = :id');
                $stmt->execute(['status' => $newStatus, 'id' => $bookingId]);
                set_flash('success', "Booking status updated to {$newStatus}.");
            }
        } elseif ($action === 'approve_payment') {
            $paymentId = (int) post_string('payment_id');
            $pdo->beginTransaction();
            $pStmt = $pdo->prepare('SELECT id, booking_id, status FROM payments WHERE id = :id FOR UPDATE');
            $pStmt->execute(['id' => $paymentId]);
            $pRow = $pStmt->fetch();
            if ($pRow === false) {
                $pdo->rollBack();
                set_flash('error', 'Payment record not found.');
            } else {
                $updPay = $pdo->prepare("UPDATE payments SET status = 'completed', reviewed_by = :admin_id, reviewed_at = NOW() WHERE id = :id");
                $updPay->execute(['admin_id' => $userId, 'id' => $paymentId]);
                $updBook = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = :booking_id");
                $updBook->execute(['booking_id' => (int) $pRow['booking_id']]);
                $pdo->commit();
                set_flash('success', 'Payment approved and booking confirmed.');
            }
        } elseif ($action === 'reject_payment') {
            $paymentId = (int) post_string('payment_id');
            $notes = trim(post_string('admin_notes'));
            $updPay = $pdo->prepare("UPDATE payments SET status = 'rejected', admin_notes = :notes, reviewed_by = :admin_id, reviewed_at = NOW() WHERE id = :id");
            $updPay->execute([
                'notes' => $notes !== '' ? mb_substr($notes, 0, 255) : 'Payment verification rejected by admin.',
                'admin_id' => $userId,
                'id' => $paymentId,
            ]);
            set_flash('success', 'Payment marked as rejected.');
        } elseif ($action === 'toggle_user_status') {
            $targetUserId = (int) post_string('target_user_id');
            if ($targetUserId === $userId) {
                set_flash('error', 'You cannot deactivate your own administrator account.');
            } else {
                $upd = $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE id = :id");
                $upd->execute(['id' => $targetUserId]);
                set_flash('success', 'User account status updated.');
            }
        } elseif ($action === 'mark_message_reviewed') {
            $msgId = (int) post_string('message_id');
            $upd = $pdo->prepare("UPDATE contact_messages SET status = 'reviewed', reviewed_by = :admin_id, reviewed_at = NOW() WHERE id = :id");
            $upd->execute(['admin_id' => $userId, 'id' => $msgId]);
            set_flash('success', 'Contact message marked as reviewed.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', database_error_message($exception));
    }

    header('Location: admin.php?tab=' . urlencode($redirectTab));
    exit;
}

// Fetch Dashboard Data
$stats = [
    'users' => 0,
    'rooms' => 0,
    'bookings' => 0,
    'pending_bookings' => 0,
    'confirmed_bookings' => 0,
    'cancelled_bookings' => 0,
    'pending_payments' => 0,
    'completed_payments' => 0,
    'revenue' => 0.0,
];
$rooms = [];
$bookings = [];
$payments = [];
$users = [];
$messages = [];
$editRoom = null;

$bookingSearch = trim(get_string('q'));
$bookingStatusFilter = trim(get_string('status'));

if ($dbError === '') {
    try {
        $stats['users'] = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $stats['rooms'] = (int) $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
        $stats['bookings'] = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
        $stats['pending_bookings'] = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
        $stats['confirmed_bookings'] = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn();
        $stats['cancelled_bookings'] = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'")->fetchColumn();
        $stats['pending_payments'] = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status IN ('pending', 'awaiting_approval')")->fetchColumn();
        $stats['completed_payments'] = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'completed'")->fetchColumn();
        $stats['revenue'] = (float) ($pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed'")->fetchColumn() ?: 0);

        $rooms = fetch_all_rooms($pdo);

        $editId = (int) get_string('edit_room');
        if ($editId > 0) {
            $editRoom = fetch_room_by_id($pdo, $editId);
        }

        // Bookings with optional search & status filter
        $bSql = 'SELECT b.*, r.title AS room_title, r.room_number, u.username, u.email
                 FROM bookings b
                 JOIN rooms r ON r.id = b.room_id
                 JOIN users u ON u.id = b.user_id';
        $bWhere = [];
        $bParams = [];
        if ($bookingSearch !== '') {
            $bWhere[] = '(b.booking_reference LIKE :q1 OR u.username LIKE :q2 OR u.email LIKE :q3 OR r.room_number LIKE :q4)';
            $like = '%' . $bookingSearch . '%';
            $bParams['q1'] = $like;
            $bParams['q2'] = $like;
            $bParams['q3'] = $like;
            $bParams['q4'] = $like;
        }
        if (in_array($bookingStatusFilter, ['pending', 'confirmed', 'cancelled'], true)) {
            $bWhere[] = 'b.status = :bstatus';
            $bParams['bstatus'] = $bookingStatusFilter;
        }
        if ($bWhere !== []) {
            $bSql .= ' WHERE ' . implode(' AND ', $bWhere);
        }
        $bSql .= ' ORDER BY b.created_at DESC';
        $bStmt = $pdo->prepare($bSql);
        $bStmt->execute($bParams);
        $bookings = $bStmt->fetchAll();

        $payments = $pdo->query(
            'SELECT p.*, b.booking_reference, r.title AS room_title, u.username, u.email
             FROM payments p
             JOIN bookings b ON b.id = p.booking_id
             JOIN rooms r ON r.id = b.room_id
             JOIN users u ON u.id = p.user_id
             ORDER BY p.created_at DESC'
        )->fetchAll();

        $users = $pdo->query('SELECT id, username, email, phone, role, status, created_at FROM users ORDER BY created_at DESC')->fetchAll();
        $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
    } catch (Throwable $exception) {
        $dbError = database_error_message($exception);
    }
}

$flashSuccess = get_flash('success');
$flashError = get_flash('error');

$pageTitle = 'Admin Dashboard | Northstar Guest House';
$currentPage = 'admin.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section">
    <div class="gs-container">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 1rem; margin-bottom: 2rem;">
            <div>
                <h2 class="gs-section-title" style="text-align: left; margin-bottom: 0.25rem;">Admin Dashboard</h2>
                <p style="color: #475569;">Northstar Guest House &mdash; Operations &amp; Verification Panel</p>
            </div>
            <div style="text-align: right;">
                <span style="font-size: 0.8rem; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Confirmed Revenue</span>
                <p style="font-size: 2rem; font-weight: 800; color: #b48a06;"><?= e(format_price($stats['revenue'])) ?></p>
            </div>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="gs-alert gs-alert-success" role="status"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($flashError) ?></div>
        <?php endif; ?>
        <?php if ($dbError !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($dbError) ?></div>
        <?php endif; ?>

        <div class="gs-admin-tabs" role="tablist">
            <a href="admin.php?tab=overview" class="gs-admin-tab <?= $activeTab === 'overview' ? 'is-active' : '' ?>">Overview</a>
            <a href="admin.php?tab=rooms" class="gs-admin-tab <?= $activeTab === 'rooms' ? 'is-active' : '' ?>">Rooms (<?= $stats['rooms'] ?>)</a>
            <a href="admin.php?tab=bookings" class="gs-admin-tab <?= $activeTab === 'bookings' ? 'is-active' : '' ?>">Bookings (<?= $stats['bookings'] ?>)</a>
            <a href="admin.php?tab=payments" class="gs-admin-tab <?= $activeTab === 'payments' ? 'is-active' : '' ?>">Payments (<?= count($payments) ?>)</a>
            <a href="admin.php?tab=users" class="gs-admin-tab <?= $activeTab === 'users' ? 'is-active' : '' ?>">Users (<?= $stats['users'] ?>)</a>
            <a href="admin.php?tab=messages" class="gs-admin-tab <?= $activeTab === 'messages' ? 'is-active' : '' ?>">Messages (<?= count($messages) ?>)</a>
        </div>

        <?php if ($activeTab === 'overview'): ?>
            <div class="gs-stat-grid">
                <div class="gs-stat-card"><div class="gs-stat-label">Total Users</div><div class="gs-stat-value"><?= $stats['users'] ?></div></div>
                <div class="gs-stat-card"><div class="gs-stat-label">Total Rooms</div><div class="gs-stat-value"><?= $stats['rooms'] ?></div></div>
                <div class="gs-stat-card"><div class="gs-stat-label">Total Bookings</div><div class="gs-stat-value"><?= $stats['bookings'] ?></div></div>
                <div class="gs-stat-card"><div class="gs-stat-label">Pending Bookings</div><div class="gs-stat-value"><?= $stats['pending_bookings'] ?></div></div>
                <div class="gs-stat-card"><div class="gs-stat-label">Confirmed Bookings</div><div class="gs-stat-value"><?= $stats['confirmed_bookings'] ?></div></div>
                <div class="gs-stat-card"><div class="gs-stat-label">Cancelled Bookings</div><div class="gs-stat-value"><?= $stats['cancelled_bookings'] ?></div></div>
                <div class="gs-stat-card"><div class="gs-stat-label">Pending Payments</div><div class="gs-stat-value"><?= $stats['pending_payments'] ?></div></div>
                <div class="gs-stat-card"><div class="gs-stat-label">Completed Payments</div><div class="gs-stat-value"><?= $stats['completed_payments'] ?></div></div>
            </div>

            <?php $awaiting = array_filter($payments, static fn(array $p): bool => in_array($p['status'], ['pending', 'awaiting_approval'], true)); ?>
            <div class="gs-card">
                <h3 style="font-size: 1.35rem; margin-bottom: 1rem;">Awaiting Payment Approvals</h3>
                <?php if ($awaiting === []): ?>
                    <p style="color: #64748b;">No payments awaiting verification right now.</p>
                <?php else: ?>
                    <div class="gs-grid-3">
                        <?php foreach ($awaiting as $p): ?>
                            <div style="background: #f8fafc; padding: 1.25rem; border-radius: 0.75rem; border: 1px solid #fde047;">
                                <p style="font-weight: 700;"><?= e((string) $p['username']) ?></p>
                                <p style="font-size: 0.8rem; color: #64748b;"><?= e((string) $p['booking_reference']) ?> &bull; <?= e(strtoupper(str_replace('_', ' ', (string) $p['method']))) ?></p>
                                <p style="font-size: 1.2rem; font-weight: 800; color: #b48a06; margin: 0.5rem 0;"><?= e(format_price($p['amount'])) ?></p>
                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <?php if (!empty($p['receipt_path'])): ?>
                                        <a href="receipt.php?id=<?= (int) $p['id'] ?>" target="_blank" class="gs-btn-details" style="padding: 0.45rem 0.8rem;">Receipt</a>
                                    <?php endif; ?>
                                    <form method="post" action="admin.php" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="tab" value="overview">
                                        <input type="hidden" name="action" value="approve_payment">
                                        <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="gs-btn-room-book" style="border: none; cursor: pointer; padding: 0.45rem 0.9rem;">Approve</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php elseif ($activeTab === 'rooms'): ?>
            <div class="gs-grid-2" style="align-items: start; margin-bottom: 2rem;">
                <form method="post" action="admin.php" enctype="multipart/form-data" class="gs-card">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="tab" value="rooms">
                    <input type="hidden" name="action" value="<?= $editRoom !== null ? 'update_room' : 'create_room' ?>">
                    <?php if ($editRoom !== null): ?>
                        <input type="hidden" name="room_id" value="<?= (int) $editRoom['id'] ?>">
                    <?php endif; ?>

                    <h3 style="font-size: 1.3rem; margin-bottom: 1rem;"><?= $editRoom !== null ? 'Edit Room ' . e((string) $editRoom['room_number']) : 'Add New Room' ?></h3>

                    <div class="gs-form-group">
                        <label class="gs-label" for="room_number">Room Number</label>
                        <input id="room_number" name="room_number" class="gs-input" required value="<?= e((string) ($editRoom['room_number'] ?? '')) ?>">
                    </div>
                    <div class="gs-form-group">
                        <label class="gs-label" for="room_title">Room Title</label>
                        <input id="room_title" name="title" class="gs-input" required value="<?= e((string) ($editRoom['title'] ?? '')) ?>">
                    </div>
                    <div class="gs-form-group">
                        <label class="gs-label" for="room_type">Category</label>
                        <select id="room_type" name="type" class="gs-select">
                            <?php foreach (['single' => 'Single', 'double' => 'Double', 'deluxe' => 'Deluxe'] as $val => $lbl): ?>
                                <option value="<?= $val ?>" <?= ($editRoom['type'] ?? 'single') === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div class="gs-form-group">
                            <label class="gs-label" for="room_price">Price / Night (PKR)</label>
                            <input id="room_price" name="price_per_night" type="number" min="100" step="1" class="gs-input" required value="<?= e((string) ($editRoom['price_per_night'] ?? '10000')) ?>">
                        </div>
                        <div class="gs-form-group">
                            <label class="gs-label" for="room_cap">Capacity</label>
                            <input id="room_cap" name="capacity" type="number" min="1" max="12" class="gs-input" required value="<?= e((string) ($editRoom['capacity'] ?? '2')) ?>">
                        </div>
                    </div>
                    <div class="gs-form-group">
                        <label class="gs-label" for="room_desc">Description</label>
                        <textarea id="room_desc" name="description" class="gs-textarea" rows="3" required><?= e((string) ($editRoom['description'] ?? '')) ?></textarea>
                    </div>
                    <div class="gs-form-group">
                        <label class="gs-label" for="image_choice">Preset Room Image</label>
                        <select id="image_choice" name="image_choice" class="gs-select">
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                                <?php $optPath = "assets/images/Rooms/Room ({$i}).jpeg"; ?>
                                <option value="<?= e($optPath) ?>" <?= ($editRoom['image_path'] ?? '') === $optPath ? 'selected' : '' ?>>Room (<?= $i ?>).jpeg</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="gs-form-group">
                        <label class="gs-label" for="room_image">Or Upload Custom Image (Optional)</label>
                        <input id="room_image" name="room_image" type="file" accept="image/jpeg,image/png,image/webp" class="gs-input">
                    </div>
                    <div style="display: flex; gap: 1.25rem; margin-bottom: 1.25rem;">
                        <label><input type="checkbox" name="is_available" value="1" <?= ($editRoom === null || (int) $editRoom['is_available'] === 1) ? 'checked' : '' ?>> Available</label>
                        <label><input type="checkbox" name="is_featured" value="1" <?= ($editRoom !== null && (int) $editRoom['is_featured'] === 1) ? 'checked' : '' ?>> Featured</label>
                    </div>
                    <div style="display: flex; gap: 0.75rem;">
                        <button type="submit" class="gs-btn-submit"><?= $editRoom !== null ? 'Save Changes' : 'Create Room' ?></button>
                        <?php if ($editRoom !== null): ?>
                            <a href="admin.php?tab=rooms" class="gs-btn-details">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="gs-card">
                    <h3 style="font-size: 1.3rem; margin-bottom: 1rem;">Existing Rooms</h3>
                    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <?php foreach ($rooms as $r): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; background: #f8fafc; padding: 0.85rem; border-radius: 0.6rem; border: 1px solid #e2e8f0;">
                                <div>
                                    <strong>Room <?= e((string) $r['room_number']) ?> &mdash; <?= e((string) $r['title']) ?></strong>
                                    <p style="font-size: 0.82rem; color: #64748b;">
                                        <?= e(ucfirst((string) $r['type'])) ?> &bull; <?= e(format_price($r['price_per_night'])) ?>/night
                                        &bull; <span class="<?= (int) $r['is_available'] === 1 ? 'text-green' : 'text-red' ?>"><?= (int) $r['is_available'] === 1 ? 'Available' : 'Unavailable' ?></span>
                                    </p>
                                </div>
                                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                                    <a href="admin.php?tab=rooms&edit_room=<?= (int) $r['id'] ?>" class="gs-btn-details" style="padding: 0.4rem 0.7rem; font-size: 0.8rem;">Edit</a>
                                    <form method="post" action="admin.php" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="tab" value="rooms">
                                        <input type="hidden" name="action" value="toggle_room_availability">
                                        <input type="hidden" name="room_id" value="<?= (int) $r['id'] ?>">
                                        <button type="submit" class="gs-btn-details" style="padding: 0.4rem 0.7rem; font-size: 0.8rem; cursor: pointer;">Toggle</button>
                                    </form>
                                    <form method="post" action="admin.php" class="inline-form" onsubmit="return confirm('Delete this room?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="tab" value="rooms">
                                        <input type="hidden" name="action" value="delete_room">
                                        <input type="hidden" name="room_id" value="<?= (int) $r['id'] ?>">
                                        <button type="submit" class="gs-btn-logout" style="padding: 0.4rem 0.7rem; font-size: 0.8rem; color: #b91c1c; background: #fee2e2;">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        <?php elseif ($activeTab === 'bookings'): ?>
            <div class="gs-card">
                <form method="get" action="admin.php" style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.25rem;">
                    <input type="hidden" name="tab" value="bookings">
                    <input name="q" type="text" class="gs-input" style="max-width: 18rem;" placeholder="Search reference, guest, room..." value="<?= e($bookingSearch) ?>">
                    <select name="status" class="gs-select" style="max-width: 11rem;">
                        <option value="">All Statuses</option>
                        <?php foreach (['pending', 'confirmed', 'cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= $bookingStatusFilter === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="gs-btn-dark">Filter</button>
                </form>

                <div class="gs-table-wrap">
                    <table class="gs-table">
                        <thead>
                            <tr>
                                <th>Ref</th>
                                <th>Guest</th>
                                <th>Room</th>
                                <th>Dates</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $b): ?>
                                <tr>
                                    <td><code><?= e((string) $b['booking_reference']) ?></code></td>
                                    <td><?= e((string) $b['username']) ?><br><small style="color:#64748b;"><?= e((string) $b['email']) ?></small></td>
                                    <td><?= e((string) $b['room_title']) ?> (<?= e((string) $b['room_number']) ?>)</td>
                                    <td><?= e((string) $b['check_in_date']) ?> &rarr; <?= e((string) $b['check_out_date']) ?></td>
                                    <td><strong><?= e(format_price($b['total_amount'])) ?></strong></td>
                                    <td><span class="gs-status-badge status-<?= e((string) $b['status']) ?>"><?= e((string) $b['status']) ?></span></td>
                                    <td>
                                        <form method="post" action="admin.php" style="display: flex; gap: 0.35rem; align-items: center;">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="tab" value="bookings">
                                            <input type="hidden" name="action" value="update_booking_status">
                                            <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                            <select name="status" class="gs-select" style="padding: 0.3rem 0.5rem; font-size: 0.8rem; width: auto;">
                                                <?php foreach (['pending', 'confirmed', 'cancelled'] as $st): ?>
                                                    <option value="<?= $st ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="gs-btn-dark" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($activeTab === 'payments'): ?>
            <div class="gs-card">
                <div class="gs-table-wrap">
                    <table class="gs-table">
                        <thead>
                            <tr>
                                <th>Booking Ref</th>
                                <th>Guest</th>
                                <th>Method &amp; Ref</th>
                                <th>Amount</th>
                                <th>Receipt</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><code><?= e((string) $p['booking_reference']) ?></code></td>
                                    <td><?= e((string) $p['username']) ?><br><small style="color:#64748b;"><?= e((string) $p['email']) ?></small></td>
                                    <td>
                                        <strong style="text-transform: uppercase;"><?= e(str_replace('_', ' ', (string) $p['method'])) ?></strong><br>
                                        <small><?= e((string) ($p['transaction_reference'] ?? '-')) ?></small>
                                    </td>
                                    <td><strong><?= e(format_price($p['amount'])) ?></strong></td>
                                    <td>
                                        <?php if (!empty($p['receipt_path'])): ?>
                                            <a href="receipt.php?id=<?= (int) $p['id'] ?>" target="_blank" style="color: #2563eb; font-weight: 600;">View Receipt</a>
                                        <?php else: ?>
                                            <span style="color:#94a3b8;">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="gs-status-badge status-<?= e((string) $p['status']) ?>"><?= e(str_replace('_', ' ', (string) $p['status'])) ?></span></td>
                                    <td>
                                        <?php if (in_array($p['status'], ['pending', 'awaiting_approval'], true)): ?>
                                            <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                                                <form method="post" action="admin.php" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                    <input type="hidden" name="tab" value="payments">
                                                    <input type="hidden" name="action" value="approve_payment">
                                                    <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                                                    <button type="submit" class="gs-btn-room-book" style="border: none; cursor: pointer; padding: 0.35rem 0.7rem; font-size: 0.8rem;">Approve</button>
                                                </form>
                                                <form method="post" action="admin.php" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                    <input type="hidden" name="tab" value="payments">
                                                    <input type="hidden" name="action" value="reject_payment">
                                                    <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                                                    <button type="submit" class="gs-btn-logout" style="padding: 0.35rem 0.7rem; font-size: 0.8rem; color: #b91c1c; background: #fee2e2;">Reject</button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span style="color:#64748b; font-size:0.8rem;">Reviewed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($activeTab === 'users'): ?>
            <div class="gs-card">
                <div class="gs-table-wrap">
                    <table class="gs-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><strong><?= e((string) $u['username']) ?></strong></td>
                                    <td><?= e((string) $u['email']) ?></td>
                                    <td><?= e((string) ($u['phone'] ?? '-')) ?></td>
                                    <td><?= e(ucfirst((string) $u['role'])) ?></td>
                                    <td><span class="gs-status-badge status-<?= e((string) $u['status']) ?>"><?= e((string) $u['status']) ?></span></td>
                                    <td>
                                        <?php if ((int) $u['id'] !== $userId): ?>
                                            <form method="post" action="admin.php" class="inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="tab" value="users">
                                                <input type="hidden" name="action" value="toggle_user_status">
                                                <input type="hidden" name="target_user_id" value="<?= (int) $u['id'] ?>">
                                                <button type="submit" class="gs-btn-details" style="padding: 0.35rem 0.75rem; font-size: 0.8rem; cursor: pointer;">
                                                    <?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <small style="color:#64748b;">Current Admin</small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($activeTab === 'messages'): ?>
            <div class="gs-card">
                <div class="gs-table-wrap">
                    <table class="gs-table">
                        <thead>
                            <tr>
                                <th>From</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $m): ?>
                                <tr>
                                    <td><strong><?= e((string) $m['name']) ?></strong><br><small><?= e((string) $m['email']) ?></small></td>
                                    <td><?= e((string) $m['subject']) ?></td>
                                    <td style="max-width: 24rem;"><?= e((string) $m['message']) ?></td>
                                    <td><span class="gs-status-badge status-<?= e((string) $m['status']) ?>"><?= e((string) $m['status']) ?></span></td>
                                    <td>
                                        <?php if ($m['status'] === 'new'): ?>
                                            <form method="post" action="admin.php" class="inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="tab" value="messages">
                                                <input type="hidden" name="action" value="mark_message_reviewed">
                                                <input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>">
                                                <button type="submit" class="gs-btn-dark" style="padding: 0.35rem 0.7rem; font-size: 0.8rem;">Mark Reviewed</button>
                                            </form>
                                        <?php else: ?>
                                            <small style="color:#64748b;">Reviewed</small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
