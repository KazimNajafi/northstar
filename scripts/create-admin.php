<?php
declare(strict_types=1);

/**
 * Secure CLI script to create or promote an administrator account.
 * Usage:
 *   php scripts/create-admin.php --name="Admin Name" --email="admin@northstar.pk" --password="StrongPassword!"
 *   or run interactively: php scripts/create-admin.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script must be run from the command line.\n");
}

$options = getopt('', ['name:', 'email:', 'password:']);
$name = is_string($options['name'] ?? null) ? trim($options['name']) : '';
$email = is_string($options['email'] ?? null) ? trim($options['email']) : '';
$password = is_string($options['password'] ?? null) ? $options['password'] : '';

if ($name === '') {
    echo 'Admin full name: ';
    $name = trim((string) fgets(STDIN));
}
if ($email === '') {
    echo 'Admin email: ';
    $email = trim((string) fgets(STDIN));
}
if ($password === '') {
    echo 'Admin password (min 10 chars): ';
    $password = rtrim((string) fgets(STDIN), "\r\n");
}

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
    fwrite(STDERR, "Error: Provide a valid name, email address, and password of at least 10 characters.\n");
    exit(1);
}

$pdo = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    "INSERT INTO users (username, email, password, role, status)
     VALUES (:username, :email, :password, 'admin', 'active')
     ON DUPLICATE KEY UPDATE username = VALUES(username), password = VALUES(password), role = 'admin', status = 'active'"
);
$stmt->execute([
    'username' => $name,
    'email' => $email,
    'password' => $hash,
]);

echo "Administrator account configured for {$email}.\n";
