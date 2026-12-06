<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

$next = safe_next_path(get_string('next') !== '' ? get_string('next') : post_string('next'));

if (is_logged_in()) {
    header('Location: ' . ($next ?? (is_admin() ? 'admin.php' : 'home.php')));
    exit;
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(post_string('email'));
    $password = post_string('password');

    if (!csrf_is_valid()) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        try {
            $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
            $stmt = $pdo->prepare(
                'SELECT id, username, email, password, role, status
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user === false || !password_verify($password, (string) $user['password'])) {
                $error = 'Invalid email address or password.';
            } elseif (($user['status'] ?? 'active') !== 'active') {
                $error = 'Your account is currently inactive. Please contact support.';
            } else {
                sign_in_user($user);
                if (($user['role'] ?? 'user') === 'admin') {
                    header('Location: ' . ($next ?? 'admin.php'));
                } else {
                    header('Location: ' . ($next ?? 'home.php'));
                }
                exit;
            }
        } catch (Throwable $exception) {
            $error = database_error_message($exception);
        }
    }
}

$pageTitle = 'Login | Northstar Guest House';
$currentPage = 'login.php';

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>

<section class="gs-page-section" style="display: flex; align-items: center; justify-content: center;">
    <div class="gs-auth-card" style="width: 100%;">
        <h2 style="font-size: 1.9rem; font-weight: 800; text-align: center; margin-bottom: 0.35rem;">Welcome Back</h2>
        <p style="text-align: center; color: #64748b; margin-bottom: 1.75rem;">Sign in to your account to continue</p>

        <?php if ($error !== ''): ?>
            <div class="gs-alert gs-alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php<?= $next !== null ? '?next=' . rawurlencode($next) : '' ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <?php if ($next !== null): ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
            <?php endif; ?>

            <div class="gs-form-group">
                <label for="login_email" class="gs-label">Email</label>
                <input id="login_email" name="email" type="email" class="gs-input" placeholder="Enter your email" value="<?= e($email) ?>" required autocomplete="email">
            </div>

            <div class="gs-form-group">
                <label for="login_password" class="gs-label">Password</label>
                <input id="login_password" name="password" type="password" class="gs-input" placeholder="Enter your password" required autocomplete="current-password">
            </div>

            <button type="submit" class="gs-btn-submit">Login</button>

            <p style="text-align: center; color: #475569; margin-top: 1.25rem; font-size: 0.92rem;">
                Don't have an account?
                <a href="signin.php<?= $next !== null ? '?next=' . rawurlencode($next) : '' ?>" style="color: #b48a06; font-weight: 700;">Register</a>
            </p>
        </form>
    </div>
</section>

<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
