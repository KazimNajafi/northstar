<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
require_login();

$paymentId = (int) ($_GET['id'] ?? 0);
if ($paymentId <= 0) {
    http_response_code(404);
    exit('Receipt not found.');
}

try {
    $pdo = require __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
    $stmt = $pdo->prepare('SELECT user_id, receipt_path FROM payments WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $paymentId]);
    $payment = $stmt->fetch();

    if ($payment === false || empty($payment['receipt_path'])) {
        http_response_code(404);
        exit('Receipt not found.');
    }

    if (!is_admin() && (int) $payment['user_id'] !== current_user_id()) {
        http_response_code(403);
        exit('Access denied.');
    }

    $safeRel = ltrim(str_replace(['..', '\\'], ['', '/'], (string) $payment['receipt_path']), '/');
    $fullPath = realpath(__DIR__ . DIRECTORY_SEPARATOR . $safeRel);
    $uploadsRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'receipts');

    if ($fullPath === false || $uploadsRoot === false || !str_starts_with($fullPath, $uploadsRoot) || !is_file($fullPath)) {
        http_response_code(404);
        exit('Receipt file not found.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($fullPath);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        http_response_code(403);
        exit('Unsupported file type.');
    }

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . (string) filesize($fullPath));
    readfile($fullPath);
    exit;
} catch (Throwable $exception) {
    http_response_code(500);
    exit('Unable to load receipt.');
}
