<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('nmmini_session');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

function mini_read_json_file(string $file, array $default = []): array
{
    if (!is_file($file)) {
        return $default;
    }

    $raw = file_get_contents($file);
    if (!is_string($raw) || $raw === '') {
        return $default;
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

function mini_write_json_file(string $file, array $payload): void
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    file_put_contents(
        $file,
        json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );
}

function mini_uploaded_tmp_path(array $file, int $maxBytes, ?string &$error = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Yükleme başarısız.';
        return null;
    }

    $tmp = $file['tmp_name'] ?? '';
    if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
        $error = 'Gecersiz yukleme.';
        return null;
    }

    if (($file['size'] ?? 0) > $maxBytes) {
        $error = 'Dosya cok buyuk.';
        return null;
    }

    return $tmp;
}

function mini_detect_mime(string $path): string
{
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detected = finfo_file($finfo, $path);
            finfo_close($finfo);
            if (is_string($detected)) {
                return $detected;
            }
        }
    }

    $detected = @mime_content_type($path);
    return is_string($detected) ? $detected : '';
}

function mini_storage_dir(): string
{
    return __DIR__ . '/storage';
}

function mini_users_file(): string
{
    return mini_storage_dir() . '/users.json';
}

function mini_fold_username(string $username): string
{
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($username, 'UTF-8');
    }
    return strtolower($username);
}

function mini_wallpaper_dir(): string
{
    return mini_storage_dir() . '/wallpapers';
}

function mini_users_root_dir(): string
{
    return mini_storage_dir() . '/users';
}

function mini_ensure_storage(): void
{
    $dir = mini_storage_dir();
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $wallpaperDir = mini_wallpaper_dir();
    if (!is_dir($wallpaperDir)) {
        mkdir($wallpaperDir, 0775, true);
    }
    $usersDir = mini_users_root_dir();
    if (!is_dir($usersDir)) {
        mkdir($usersDir, 0775, true);
    }
}

function mini_read_users(): array
{
    return mini_read_json_file(mini_users_file(), []);
}

function mini_write_users(array $users): void
{
    mini_ensure_storage();
    mini_write_json_file(mini_users_file(), array_values($users));
}

function mini_has_users(): bool
{
    return count(mini_read_users()) > 0;
}

function mini_find_user(string $username): ?array
{
    foreach (mini_read_users() as $user) {
        if (!is_array($user)) {
            continue;
        }
        if (($user['username'] ?? null) === $username) {
            return $user;
        }
    }

    return null;
}

function mini_settings_file(string $username): string
{
    return mini_storage_dir() . '/settings_' . sha1(mini_fold_username($username)) . '.json';
}

function mini_user_root(string $username): string
{
    return mini_users_root_dir() . '/' . sha1(mini_fold_username($username));
}

function mini_ensure_user_root(string $username): string
{
    mini_ensure_storage();
    $root = mini_user_root($username);
    if (!is_dir($root)) {
        mkdir($root, 0775, true);
    }

    foreach (['Belgeler', 'Resimler', 'Inbox', '.trash'] as $folder) {
        $path = $root . '/' . $folder;
        if (!is_dir($path)) {
            mkdir($path, 0775, true);
        }
    }

    $noteFile = $root . '/notlar.txt';
    if (!is_file($noteFile)) {
        file_put_contents($noteFile, "NanoMage Mini notlari\n", LOCK_EX);
    }

    return $root;
}

function mini_default_settings(): array
{
    return [
        'wallpaper_theme' => 'white',
        'ui_mode' => 'light',
        'desktop_layout' => [],
        'has_custom_wallpaper' => false,
        'use_custom_wallpaper' => false,
        'wallpaper_updated_at' => null,
    ];
}

function mini_read_settings(string $username): array
{
    $defaults = mini_default_settings();
    return array_merge($defaults, mini_read_json_file(mini_settings_file($username), []));
}

function mini_write_settings(string $username, array $settings): array
{
    mini_ensure_storage();
    $merged = array_merge(mini_default_settings(), $settings);
    mini_write_json_file(mini_settings_file($username), $merged);
    return $merged;
}

function mini_validate_username(string $username): ?string
{
    $username = trim($username);
    if ($username === '') {
        return 'Kullanıcı adı gerekli.';
    }
    if (mb_strlen($username, 'UTF-8') < 3 || mb_strlen($username, 'UTF-8') > 40) {
        return 'Kullanıcı adı 3-40 karakter olmalı.';
    }
    if (!preg_match('/^[\p{L}\p{N}._\- ]+$/u', $username)) {
        return 'Kullanıcı adı Türkçe karakterler dahil harf, rakam, boşluk, nokta, tire ve alt çizgi kullanabilir.';
    }

    return null;
}

function mini_validate_password(string $password): ?string
{
    if (mb_strlen($password, '8bit') < 8) {
        return 'Şifre en az 8 karakter olmalı.';
    }
    if (mb_strlen($password, '8bit') > 128) {
        return 'Sifre cok uzun.';
    }

    return null;
}

function mini_update_password(string $username, string $password, string $confirm, ?string &$error = null): bool
{
    if ($password !== $confirm) {
        $error = 'Sifreler ayni degil.';
        return false;
    }

    $error = mini_validate_password($password);
    if ($error !== null) {
        return false;
    }

    $users = mini_read_users();
    foreach ($users as &$user) {
        if (!is_array($user) || ($user['username'] ?? null) !== $username) {
            continue;
        }
        $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $user['updated_at'] = gmdate('c');
        mini_write_users($users);
        return true;
    }
    unset($user);

    $error = 'Kullanıcı bulunamadı.';
    return false;
}

function mini_current_user(): ?string
{
    $user = $_SESSION['mini_user'] ?? null;
    return is_string($user) && $user !== '' ? $user : null;
}

function mini_is_logged_in(): bool
{
    return mini_current_user() !== null;
}

function mini_login_user(string $username): void
{
    session_regenerate_id(true);
    $_SESSION['mini_user'] = $username;
}

function mini_logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        $cookieOptions = [
            'expires' => time() - 3600,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?: '',
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ];
        setcookie(session_name(), '', $cookieOptions);
    }
    session_destroy();
    session_write_close();
}

function mini_attempt_login(string $username, string $password): bool
{
    $user = mini_find_user($username);
    if ($user === null) {
        return false;
    }

    $hash = $user['password_hash'] ?? '';
    return is_string($hash) && $hash !== '' && password_verify($password, $hash);
}

function mini_register_first_user(string $username, string $password, ?string &$error = null): bool
{
    if (mini_has_users()) {
        $error = 'Ilk kurulum tamamlanmis.';
        return false;
    }

    $error = mini_validate_username($username);
    if ($error !== null) {
        return false;
    }

    $error = mini_validate_password($password);
    if ($error !== null) {
        return false;
    }

    mini_write_users([
        [
            'username' => trim($username),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => gmdate('c'),
        ],
    ]);
    mini_write_settings(trim($username), mini_default_settings());
    mini_ensure_user_root(trim($username));

    return true;
}

function mini_require_login(): void
{
    if (mini_is_logged_in()) {
        return;
    }

    header('Location: ./', true, 302);
    exit;
}

function mini_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function mini_wallpaper_file(string $username): string
{
    return mini_wallpaper_dir() . '/' . sha1(mini_fold_username($username)) . '.jpg';
}

function mini_has_custom_wallpaper(string $username): bool
{
    return is_file(mini_wallpaper_file($username));
}

function mini_wallpaper_url(string $username, array $settings): ?string
{
    if (!($settings['has_custom_wallpaper'] ?? false) || !($settings['use_custom_wallpaper'] ?? false)) {
        return null;
    }
    if (!mini_has_custom_wallpaper($username)) {
        return null;
    }

    $stamp = rawurlencode((string) ($settings['wallpaper_updated_at'] ?? '0'));
    return './wallpaper.php?v=' . $stamp;
}

function mini_save_wallpaper_upload(string $username, array $file, ?string &$error = null): bool
{
    $tmp = mini_uploaded_tmp_path($file, 6 * 1024 * 1024, $error);
    if ($tmp === null) {
        if ($error === 'Dosya cok buyuk.') {
            $error = 'JPG cok buyuk.';
        } elseif ($error === 'Yükleme başarısız.') {
            $error = 'JPG yuklenemedi.';
        }
        return false;
    }

    $mime = mini_detect_mime($tmp);
    if ($mime !== 'image/jpeg') {
        $error = 'Sadece JPG kabul edilir.';
        return false;
    }

    mini_ensure_storage();
    $target = mini_wallpaper_file($username);
    if (!move_uploaded_file($tmp, $target)) {
        $error = 'JPG kaydedilemedi.';
        return false;
    }

    $settings = mini_read_settings($username);
    $settings['has_custom_wallpaper'] = true;
    $settings['use_custom_wallpaper'] = true;
    $settings['wallpaper_updated_at'] = gmdate('c');
    mini_write_settings($username, $settings);
    return true;
}

function mini_normalize_virtual_path(string $path): string
{
    $path = trim(str_replace('\\', '/', $path));
    if ($path === '' || $path === '/') {
        return '';
    }

    $parts = array_values(array_filter(explode('/', $path), static function ($part): bool {
        return $part !== '';
    }));

    $clean = [];
    foreach ($parts as $part) {
        if ($part === '.' || $part === '..') {
            throw new RuntimeException('invalid_path');
        }
        $clean[] = $part;
    }

    return implode('/', $clean);
}

function mini_resolve_user_path(string $username, string $virtualPath = ''): string
{
    $root = mini_ensure_user_root($username);
    $normalized = mini_normalize_virtual_path($virtualPath);
    if ($normalized === '') {
        return $root;
    }

    return $root . '/' . $normalized;
}

function mini_list_entries(string $username, string $virtualPath = ''): array
{
    $dir = mini_resolve_user_path($username, $virtualPath);
    if (!is_dir($dir)) {
        throw new RuntimeException('not_found');
    }

    $items = [];
    $scan = scandir($dir);
    if ($scan === false) {
        return $items;
    }

    foreach ($scan as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }
        if ($virtualPath === '' && str_starts_with($name, '.')) {
            continue;
        }
        $full = $dir . '/' . $name;
        $type = is_dir($full) ? 'folder' : mini_detect_file_type($name);
        $items[] = [
            'name' => $name,
            'type' => $type,
            'meta' => is_dir($full) ? 'Klasör' : mini_human_size((int) filesize($full)),
            'path' => ltrim(($virtualPath === '' ? '' : $virtualPath . '/') . $name, '/'),
        ];
    }

    usort($items, static function (array $a, array $b): int {
        if ($a['type'] === 'folder' && $b['type'] !== 'folder') {
            return -1;
        }
        if ($a['type'] !== 'folder' && $b['type'] === 'folder') {
            return 1;
        }
        return strcasecmp($a['name'], $b['name']);
    });

    return $items;
}

function mini_detect_file_type(string $name): string
{
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        return 'image';
    }
    if ($ext === 'txt') {
        return 'text';
    }
    return 'file';
}

function mini_read_image_info(string $username, string $virtualPath): array
{
    $normalized = mini_normalize_virtual_path($virtualPath);
    if ($normalized === '') {
        throw new RuntimeException('invalid_path');
    }

    $full = mini_resolve_user_path($username, $normalized);
    if (!is_file($full)) {
        throw new RuntimeException('not_found');
    }

    $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        throw new RuntimeException('not_supported');
    }

    $size = @filesize($full);
    if (!is_int($size) || $size < 0 || $size > 20 * 1024 * 1024) {
        throw new RuntimeException('too_large');
    }

    $mime = mini_detect_mime($full);
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mime, $allowed, true)) {
        throw new RuntimeException('invalid_image');
    }

    return [
        'path' => $normalized,
        'name' => basename($full),
        'mime' => $mime,
        'full_path' => $full,
        'size' => $size,
    ];
}

function mini_human_size(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / (1024 * 1024), 1) . ' MB';
}

function mini_read_text_file(string $username, string $virtualPath): array
{
    $full = mini_resolve_user_path($username, $virtualPath);
    if (!is_file($full)) {
        throw new RuntimeException('not_found');
    }

    $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
    if ($ext !== 'txt') {
        throw new RuntimeException('not_supported');
    }

    $content = file_get_contents($full);
    if (!is_string($content)) {
        $content = '';
    }

    return [
        'path' => mini_normalize_virtual_path($virtualPath),
        'name' => basename($full),
        'content' => $content,
    ];
}

function mini_write_text_file(string $username, string $virtualPath, string $content): array
{
    $normalized = mini_normalize_virtual_path($virtualPath);
    if ($normalized === '') {
        throw new RuntimeException('invalid_path');
    }

    $full = mini_resolve_user_path($username, $normalized);
    $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
    if ($ext !== 'txt') {
        throw new RuntimeException('not_supported');
    }

    $parent = dirname($full);
    if (!is_dir($parent)) {
        mkdir($parent, 0775, true);
    }

    file_put_contents($full, $content, LOCK_EX);

    return [
        'path' => $normalized,
        'name' => basename($full),
        'size' => mini_human_size((int) filesize($full)),
    ];
}

function mini_validate_entry_name(string $name): ?string
{
    $name = trim($name);
    if ($name === '') {
        return 'empty_name';
    }
    if ($name === '.' || $name === '..') {
        return 'invalid_name';
    }
    if (preg_match('/[\\\\\\/\\x00-\\x1F]/u', $name)) {
        return 'invalid_name';
    }
    if (str_starts_with($name, '.')) {
        return 'invalid_name';
    }
    if (mb_strlen($name, 'UTF-8') > 120) {
        return 'name_too_long';
    }

    return null;
}

function mini_join_virtual_path(string $base, string $name): string
{
    $base = mini_normalize_virtual_path($base);
    $name = trim($name);
    return ltrim(($base === '' ? '' : $base . '/') . $name, '/');
}

function mini_unique_target_path(string $fullPath): string
{
    if (!file_exists($fullPath)) {
        return $fullPath;
    }

    $dir = dirname($fullPath);
    $name = basename($fullPath);
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $stem = $ext === '' ? $name : substr($name, 0, -1 * (strlen($ext) + 1));
    $index = 2;

    do {
        $candidate = $dir . '/' . $stem . ' (' . $index . ')' . ($ext === '' ? '' : '.' . $ext);
        $index += 1;
    } while (file_exists($candidate));

    return $candidate;
}

function mini_create_folder(string $username, string $parentPath, string $name): array
{
    $error = mini_validate_entry_name($name);
    if ($error !== null) {
        throw new RuntimeException($error);
    }

    $virtualPath = mini_join_virtual_path($parentPath, $name);
    $fullPath = mini_resolve_user_path($username, $virtualPath);
    if (file_exists($fullPath)) {
        throw new RuntimeException('already_exists');
    }

    mkdir($fullPath, 0775, true);

    return [
        'path' => $virtualPath,
        'name' => basename($fullPath),
        'type' => 'folder',
    ];
}

function mini_create_text_file(string $username, string $parentPath, string $name): array
{
    $name = trim($name);
    if (!str_contains($name, '.')) {
        $name .= '.txt';
    }

    $error = mini_validate_entry_name($name);
    if ($error !== null) {
        throw new RuntimeException($error);
    }

    $virtualPath = mini_join_virtual_path($parentPath, $name);
    $fullPath = mini_resolve_user_path($username, $virtualPath);
    if (file_exists($fullPath)) {
        throw new RuntimeException('already_exists');
    }

    file_put_contents($fullPath, '', LOCK_EX);

    return [
        'path' => $virtualPath,
        'name' => basename($fullPath),
        'type' => 'text',
    ];
}

function mini_move_entry(string $username, string $sourcePath, string $destinationDir): array
{
    $sourceNormalized = mini_normalize_virtual_path($sourcePath);
    $destNormalized = mini_normalize_virtual_path($destinationDir);
    if ($sourceNormalized === '' || $sourceNormalized === '.trash') {
        throw new RuntimeException('invalid_path');
    }

    $sourceFull = mini_resolve_user_path($username, $sourceNormalized);
    if (!file_exists($sourceFull)) {
        throw new RuntimeException('not_found');
    }

    $destFullDir = mini_resolve_user_path($username, $destNormalized);
    if (!is_dir($destFullDir)) {
        throw new RuntimeException('not_found');
    }

    $targetFull = mini_unique_target_path($destFullDir . '/' . basename($sourceFull));
    $sourceReal = realpath($sourceFull);
    $destReal = realpath($destFullDir);
    if ($sourceReal !== false && $destReal !== false && is_dir($sourceFull) && str_starts_with($destReal . DIRECTORY_SEPARATOR, $sourceReal . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('invalid_destination');
    }

    if (!rename($sourceFull, $targetFull)) {
        throw new RuntimeException('move_failed');
    }

    $targetVirtual = ltrim(($destNormalized === '' ? '' : $destNormalized . '/') . basename($targetFull), '/');
    return [
      'path' => $targetVirtual,
      'name' => basename($targetFull),
    ];
}

function mini_trash_entry(string $username, string $sourcePath): array
{
    return mini_move_entry($username, $sourcePath, '.trash');
}

function mini_rename_entry(string $username, string $sourcePath, string $newName): array
{
    $sourceNormalized = mini_normalize_virtual_path($sourcePath);
    if ($sourceNormalized === '' || $sourceNormalized === '.trash') {
        throw new RuntimeException('invalid_path');
    }

    $sourceFull = mini_resolve_user_path($username, $sourceNormalized);
    if (!file_exists($sourceFull)) {
        throw new RuntimeException('not_found');
    }

    $newName = trim($newName);
    $error = mini_validate_entry_name($newName);
    if ($error !== null) {
        throw new RuntimeException($error);
    }

    if (!is_dir($sourceFull)) {
        $oldExt = strtolower((string) pathinfo($sourceFull, PATHINFO_EXTENSION));
        $newExt = strtolower((string) pathinfo($newName, PATHINFO_EXTENSION));
        if ($oldExt !== $newExt) {
            throw new RuntimeException('extension_change_not_allowed');
        }
    }

    $parentVirtual = '';
    if (str_contains($sourceNormalized, '/')) {
        $parentVirtual = implode('/', array_slice(explode('/', $sourceNormalized), 0, -1));
    }
    $targetVirtual = mini_join_virtual_path($parentVirtual, $newName);
    if ($targetVirtual === $sourceNormalized) {
        return [
            'path' => $sourceNormalized,
            'name' => basename($sourceFull),
            'type' => is_dir($sourceFull) ? 'folder' : mini_detect_file_type($sourceFull),
        ];
    }

    $targetFull = mini_resolve_user_path($username, $targetVirtual);
    if (file_exists($targetFull)) {
        throw new RuntimeException('already_exists');
    }

    if (!rename($sourceFull, $targetFull)) {
        throw new RuntimeException('rename_failed');
    }

    return [
        'path' => $targetVirtual,
        'name' => basename($targetFull),
        'type' => is_dir($targetFull) ? 'folder' : mini_detect_file_type($targetFull),
    ];
}

function mini_save_uploaded_file(string $username, string $destinationDir, array $file): array
{
    $uploadError = null;
    $tmp = mini_uploaded_tmp_path($file, 12 * 1024 * 1024, $uploadError);
    if ($tmp === null) {
        if ($uploadError === 'Dosya cok buyuk.') {
            throw new RuntimeException('too_large');
        }
        throw new RuntimeException($uploadError === 'Gecersiz yukleme.' ? 'invalid_upload' : 'upload_failed');
    }

    $original = (string) ($file['name'] ?? 'dosya');
    $original = trim(str_replace(["\\", "/"], '', $original));
    $error = mini_validate_entry_name($original);
    if ($error !== null) {
        throw new RuntimeException($error);
    }

    $destNormalized = mini_normalize_virtual_path($destinationDir);
    $destFullDir = mini_resolve_user_path($username, $destNormalized);
    if (!is_dir($destFullDir)) {
        throw new RuntimeException('not_found');
    }

    $targetFull = mini_unique_target_path($destFullDir . '/' . $original);
    if (!move_uploaded_file($tmp, $targetFull)) {
        throw new RuntimeException('upload_failed');
    }

    $targetVirtual = ltrim(($destNormalized === '' ? '' : $destNormalized . '/') . basename($targetFull), '/');
    return [
        'path' => $targetVirtual,
        'name' => basename($targetFull),
        'type' => is_dir($targetFull) ? 'folder' : mini_detect_file_type($targetFull),
    ];
}

function mini_read_download_info(string $username, string $virtualPath): array
{
    $normalized = mini_normalize_virtual_path($virtualPath);
    if ($normalized === '' || $normalized === '.trash') {
        throw new RuntimeException('invalid_path');
    }

    $full = mini_resolve_user_path($username, $normalized);
    if (!is_file($full)) {
        throw new RuntimeException('not_found');
    }

    $size = @filesize($full);
    if (!is_int($size) || $size < 0) {
        throw new RuntimeException('not_readable');
    }

    return [
        'path' => $normalized,
        'name' => basename($full),
        'mime' => mini_detect_mime($full) ?: 'application/octet-stream',
        'size' => $size,
        'full_path' => $full,
    ];
}
