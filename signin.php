<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

$next = safe_next_path(get_string('next') !== '' ? get_string('next') : post_string('next'));

if (is_logged_in()) {
    header('Location: ' . ($next ?? 'home.php'));
    exit;
}

$username = '';
$email = '';
$phone = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(post_string('username'));
    $email = trim(post_string('email'));
    $phone = trim(post_string('phone'));
    $password = post_string('password');

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } elseif ($username === '' || mb_strlen($username) < 2 || mb_strlen($username) > 80) {
        $error = 'Please enter your full name (2 to 80 characters).';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        try {
            $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';

            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
            $checkStmt->execute(['email' => $email, 'username' => $username]);
            if ($checkStmt->fetch() !== false) {
                $error = 'An account with this name or email address already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $pdo->prepare(
                    'INSERT INTO users (username, email, phone, password, role, status)
                     VALUES (:username, :email, :phone, :password, :role, :status)'
                );
                $insertStmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'password' => $hash,
                    'role' => 'user',
                    'status' => 'active',
                ]);

                $newId = (int) $pdo->lastInsertId();
                sign_in_user([
                    'id' => $newId,
                    'username' => $username,
                    'role' => 'user',
                ]);

                header('Location: ' . ($next ?? 'home.php'));
                exit;
            }
        } catch (Throwable $exception) {
            $error = database_error_message($exception);
        }
    }
}

$pageTitle = 'Create Account | Northstar Guest House';
$currentPage = 'signin.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section" style="display: flex; align-items: center; justify-content: center;">
    <div class="gs-auth-card" style="width: 100%;">
        <h2 style="font-size: 1.9rem; font-weight: 800; text-align: center; margin-bottom: 0.35rem;">Create Account</h2>
        <p style="text-align: center; color: #64748b; margin-bottom: 1.75rem;">Join Northstar Guest House for easy room reservations</p>

        <?php if ($error !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="signin.php<?= $next !== null ? '?next=' . rawurlencode($next) : '' ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <?php if ($next !== null): ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
            <?php endif; ?>

            <div class="gs-form-group">
                <label for="reg_username" class="gs-label">Full Name</label>
                <input id="reg_username" name="username" type="text" class="gs-input" placeholder="Your Full Name" value="<?= e($username) ?>" required autocomplete="name">
            </div>

            <div class="gs-form-group">
                <label for="reg_email" class="gs-label">Email</label>
                <input id="reg_email" name="email" type="email" class="gs-input" placeholder="you@example.com" value="<?= e($email) ?>" required autocomplete="email">
            </div>

            <div class="gs-form-group">
                <label for="reg_phone" class="gs-label">Phone (Optional)</label>
                <input id="reg_phone" name="phone" type="tel" class="gs-input" placeholder="+92 3XX XXXXXXX" value="<?= e($phone) ?>" autocomplete="tel">
            </div>

            <div class="gs-form-group">
                <label for="reg_password" class="gs-label">Password</label>
                <input id="reg_password" name="password" type="password" class="gs-input" placeholder="At least 8 characters" required autocomplete="new-password">
            </div>

            <button type="submit" class="gs-btn-submit">Register</button>

            <p style="text-align: center; color: #475569; margin-top: 1.25rem; font-size: 0.92rem;">
                Already have an account?
                <a href="login.php<?= $next !== null ? '?next=' . rawurlencode($next) : '' ?>" style="color: #b48a06; font-weight: 700;">Login</a>
            </p>
        </form>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
