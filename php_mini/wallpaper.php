<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

mini_require_login();
$user = mini_current_user();
if ($user === null) {
    http_response_code(401);
    exit;
}

$settings = mini_read_settings($user);
$file = mini_wallpaper_file($user);
if (!($settings['has_custom_wallpaper'] ?? false) || !is_file($file)) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/jpeg');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
