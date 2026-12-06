<?php
declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_trans_sid', '0');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

function get_string(string $key): string
{
    $value = $_GET[$key] ?? '';

    return is_string($value) ? $value : '';
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_is_valid(): bool
{
    $savedToken = $_SESSION['csrf_token'] ?? null;
    $submittedToken = $_POST['csrf_token'] ?? null;

    return is_string($savedToken)
        && is_string($submittedToken)
        && hash_equals($savedToken, $submittedToken);
}

function sign_in_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['role'] = (string) ($user['role'] ?? 'user');
    unset($_SESSION['csrf_token']);
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['username']) && (int) $_SESSION['user_id'] > 0;
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function is_admin(): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_login(?string $nextPath = null): void
{
    if (!is_logged_in()) {
        $location = 'login.php';
        if ($nextPath !== null && safe_next_path($nextPath) !== null) {
            $location .= '?next=' . rawurlencode($nextPath);
        }
        header('Location: ' . $location);
        exit;
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

function get_flash(string $type): string
{
    $msg = $_SESSION['flash'][$type] ?? '';
    unset($_SESSION['flash'][$type]);

    return is_string($msg) ? $msg : '';
}

function database_error_message(Throwable $exception): string
{
    error_log('Northstar database operation failed: ' . $exception->getMessage());

    return 'Northstar Guest House cannot complete this request right now. Please try again shortly.';
}

function format_price(float|int|string $amount): string
{
    return 'Rs ' . number_format((float) $amount, 0);
}

/**
 * Accept a single travel date within the next two years.
 */
function parse_travel_date(string $value, ?DateTimeImmutable $today = null): ?string
{
    $value = trim($value);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    if ($date === false || $date->format('Y-m-d') !== $value) {
        return null;
    }

    $today = $today ?? new DateTimeImmutable('today');
    $latest = $today->modify('+730 days');

    if ($date < $today || $date > $latest) {
        return null;
    }

    return $date->format('Y-m-d');
}

/**
 * Validate check-in and check-out dates for a guest house stay.
 * Returns ['check_in' => 'Y-m-d', 'check_out' => 'Y-m-d', 'nights' => int] or null.
 */
function parse_booking_dates(string $checkInRaw, string $checkOutRaw, ?DateTimeImmutable $today = null): ?array
{
    $today = $today ?? new DateTimeImmutable('today');
    $checkInStr = parse_travel_date($checkInRaw, $today);
    if ($checkInStr === null) {
        return null;
    }

    $checkOutRaw = trim($checkOutRaw);
    $checkOutDate = DateTimeImmutable::createFromFormat('!Y-m-d', $checkOutRaw);
    if ($checkOutDate === false || $checkOutDate->format('Y-m-d') !== $checkOutRaw) {
        return null;
    }

    $checkInDate = new DateTimeImmutable($checkInStr);
    if ($checkOutDate <= $checkInDate) {
        return null;
    }

    $nights = (int) $checkInDate->diff($checkOutDate)->days;
    if ($nights < 1 || $nights > 60) {
        return null;
    }

    return [
        'check_in' => $checkInDate->format('Y-m-d'),
        'check_out' => $checkOutDate->format('Y-m-d'),
        'nights' => $nights,
    ];
}

function parse_guest_count(string $value, int $maxGuests = 12): ?int
{
    $guests = filter_var(trim($value), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => max(1, $maxGuests)],
    ]);

    return $guests === false ? null : $guests;
}

function format_travel_date(string $value): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    if ($date === false) {
        return $value;
    }

    return $date->format('j M Y');
}

function generate_booking_reference(): string
{
    return 'NS-' . strtoupper(bin2hex(random_bytes(4)));
}

/**
 * Allow a post-authentication redirect only to safe local pages.
 */
function safe_next_path(string $value): ?string
{
    if (!preg_match('#^(?:book\.php|home\.php|room\.php|rooms\.php|payment\.php|my-payments\.php|admin\.php)(?:\?[A-Za-z0-9._~%&=+-]*)?$#', $value)) {
        return null;
    }

    return $value;
}

/**
 * Validate an uploaded image file (receipt or room photo).
 * Returns ['ok' => bool, 'ext' => string, 'error' => string].
 */
function validate_image_upload(array $file, int $maxBytes = 5242880): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'ext' => '', 'error' => 'Invalid file upload parameters.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'ext' => '', 'error' => 'File upload failed. Please choose a valid image.'];
    }

    if (!isset($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
        return ['ok' => false, 'ext' => '', 'error' => 'Upload verification failed.'];
    }

    if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > $maxBytes) {
        return ['ok' => false, 'ext' => '', 'error' => 'Image file must be under 5 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file((string) $file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'ext' => '', 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
    }

    $imageInfo = @getimagesize((string) $file['tmp_name']);
    if ($imageInfo === false) {
        return ['ok' => false, 'ext' => '', 'error' => 'Uploaded file is not a valid image.'];
    }

    return ['ok' => true, 'ext' => $allowedMimes[$mime], 'error' => ''];
}
