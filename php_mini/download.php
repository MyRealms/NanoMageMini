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
    $file = mini_read_download_info($user, $path);
} catch (RuntimeException $e) {
    http_response_code(match ($e->getMessage()) {
        'not_found' => 404,
        default => 422,
    });
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    exit;
}

$name = str_replace(["\r", "\n", '"'], ['', '', "'"], $file['name']);
header('Content-Type: ' . $file['mime']);
header('Content-Length: ' . (string) $file['size']);
header("Content-Disposition: attachment; filename=\"{$name}\"");
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($file['full_path']);
exit;
