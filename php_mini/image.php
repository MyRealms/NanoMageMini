<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

mini_require_login();
$user = mini_current_user();
if ($user === null) {
    http_response_code(401);
    exit;
}

$path = (string) ($_GET['path'] ?? '');

try {
    $image = mini_read_image_info($user, $path);
} catch (RuntimeException $e) {
    http_response_code(match ($e->getMessage()) {
        'not_found' => 404,
        'too_large' => 413,
        default => 422,
    });
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    exit;
}

header('Content-Type: ' . $image['mime']);
header('Content-Length: ' . (string) $image['size']);
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($image['full_path']);
exit;
