<?php
declare(strict_types=1);

function __mini_runtime_write(string $path, string $content): void
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    if (!is_file($path)) {
        @file_put_contents($path, $content, LOCK_EX);
    }
}

function __mini_runtime_bootstrap(): void
{
    $root = __DIR__;
    foreach ([$root . '/storage', $root . '/storage/users', $root . '/storage/wallpapers'] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }

    __mini_runtime_write($root . '/.htaccess', base64_decode('RGlyZWN0b3J5SW5kZXggaW5kZXgucGhwCk9wdGlvbnMgLUluZGV4ZXMKCjxJZk1vZHVsZSBtb2RfcmV3cml0ZS5jPgpSZXdyaXRlRW5naW5lIE9uCgpSZXdyaXRlQ29uZCAle1RIRV9SRVFVRVNUfSBccy8rKC4qLyk/KD86aW5kZXh8bG9naW4pXC5waHAoPzpbP1xzXXwkKSBbTkNdClJld3JpdGVSdWxlIF4oPzppbmRleHxsb2dpbilcLnBocCQgLi8gW1I9MzAyLExdCjwvSWZNb2R1bGU+Cg=='));
    __mini_runtime_write($root . '/storage/.htaccess', base64_decode('UmVxdWlyZSBhbGwgZGVuaWVkCg=='));
}

__mini_runtime_bootstrap();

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
    return './?route=wallpaper&v=' . $stamp;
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

$__mini_route = (string) ($_GET['route'] ?? '');
if ($__mini_route === 'api') {
mini_require_login();
$user = mini_current_user();
if ($user === null) {
    mini_json_response(['ok' => false, 'error' => 'Oturum yok.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mini_json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$action = (string) ($_GET['action'] ?? '');

function mini_api_settings_response(string $user): void
{
    $settings = mini_read_settings($user);
    mini_json_response([
        'ok' => true,
        'settings' => $settings,
        'wallpaper_url' => mini_wallpaper_url($user, $settings),
    ]);
}

function mini_api_runtime_call(callable $callback): mixed
{
    try {
        return $callback();
    } catch (RuntimeException $e) {
        mini_json_response(['ok' => false, 'error' => $e->getMessage()], 422);
    }
}

if ($action === 'save_preferences') {
    $theme = (string) ($_POST['wallpaper_theme'] ?? 'white');
    $uiMode = (string) ($_POST['ui_mode'] ?? 'light');
    $allowedThemes = ['white', 'sakura', 'nature', 'sea', 'dark'];
    $allowedModes = ['light', 'dark'];

    if (!in_array($theme, $allowedThemes, true)) {
        $theme = 'white';
    }
    if (!in_array($uiMode, $allowedModes, true)) {
        $uiMode = 'light';
    }

    $settings = mini_read_settings($user);
    $settings['wallpaper_theme'] = $theme;
    $settings['ui_mode'] = $uiMode;
    $settings['use_custom_wallpaper'] = false;
    mini_write_settings($user, $settings);
    mini_api_settings_response($user);
}

if ($action === 'save_desktop_layout') {
    $key = trim((string) ($_POST['key'] ?? ''));
    $x = (int) ($_POST['x'] ?? -1);
    $y = (int) ($_POST['y'] ?? -1);
    if ($key === '' || $x < 0 || $y < 0) {
        mini_json_response(['ok' => false, 'error' => 'invalid_layout'], 422);
    }

    $settings = mini_read_settings($user);
    $layout = $settings['desktop_layout'] ?? [];
    if (!is_array($layout)) {
        $layout = [];
    }
    $layout[$key] = ['x' => $x, 'y' => $y];
    $settings['desktop_layout'] = $layout;
    $settings = mini_write_settings($user, $settings);
    mini_json_response(['ok' => true, 'settings' => $settings]);
}

if ($action === 'change_password') {
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');
    $error = null;

    if (!mini_update_password($user, $password, $confirm, $error)) {
        mini_json_response(['ok' => false, 'error' => $error ?: 'Sifre guncellenemedi.'], 422);
    }

    mini_json_response(['ok' => true]);
}

if ($action === 'upload_wallpaper') {
    $error = null;
    if (!mini_save_wallpaper_upload($user, $_FILES['wallpaper'] ?? [], $error)) {
        mini_json_response(['ok' => false, 'error' => $error ?: 'JPG yuklenemedi.'], 422);
    }
    mini_api_settings_response($user);
}

if ($action === 'list_files') {
    $path = (string) ($_POST['path'] ?? '');
    $entries = mini_api_runtime_call(fn() => mini_list_entries($user, $path));

    mini_json_response([
        'ok' => true,
        'path' => mini_normalize_virtual_path($path),
        'entries' => $entries,
    ]);
}

if ($action === 'read_text') {
    $path = (string) ($_POST['path'] ?? '');
    $file = mini_api_runtime_call(fn() => mini_read_text_file($user, $path));

    mini_json_response([
        'ok' => true,
        'file' => $file,
    ]);
}

if ($action === 'save_text') {
    $path = (string) ($_POST['path'] ?? '');
    $content = (string) ($_POST['content'] ?? '');
    $file = mini_api_runtime_call(fn() => mini_write_text_file($user, $path, $content));

    mini_json_response([
        'ok' => true,
        'file' => $file,
    ]);
}

if ($action === 'create_folder') {
    $parent = (string) ($_POST['parent'] ?? '');
    $name = (string) ($_POST['name'] ?? 'Yeni Klasör');
    $entry = mini_api_runtime_call(fn() => mini_create_folder($user, $parent, $name));

    mini_json_response(['ok' => true, 'entry' => $entry]);
}

if ($action === 'create_note') {
    $parent = (string) ($_POST['parent'] ?? '');
    $name = (string) ($_POST['name'] ?? 'Yeni Not.txt');
    $entry = mini_api_runtime_call(fn() => mini_create_text_file($user, $parent, $name));

    mini_json_response(['ok' => true, 'entry' => $entry]);
}

if ($action === 'move_entry') {
    $source = (string) ($_POST['source'] ?? '');
    $destination = (string) ($_POST['destination'] ?? '');
    $entry = mini_api_runtime_call(fn() => mini_move_entry($user, $source, $destination));

    mini_json_response(['ok' => true, 'entry' => $entry]);
}

if ($action === 'trash_entry') {
    $source = (string) ($_POST['source'] ?? '');
    $entry = mini_api_runtime_call(fn() => mini_trash_entry($user, $source));

    mini_json_response(['ok' => true, 'entry' => $entry]);
}

if ($action === 'rename_entry') {
    $source = (string) ($_POST['source'] ?? '');
    $newName = (string) ($_POST['new_name'] ?? '');
    $entry = mini_api_runtime_call(fn() => mini_rename_entry($user, $source, $newName));

    mini_json_response(['ok' => true, 'entry' => $entry]);
}

if ($action === 'upload_file') {
    $destination = (string) ($_POST['destination'] ?? '');
    $entry = mini_api_runtime_call(fn() => mini_save_uploaded_file($user, $destination, $_FILES['file'] ?? []));

    mini_json_response(['ok' => true, 'entry' => $entry]);
}

mini_json_response(['ok' => false, 'error' => 'Bilinmeyen istek.'], 404);
}
if ($__mini_route === 'image') {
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
}
if ($__mini_route === 'download') {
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
}
if ($__mini_route === 'wallpaper') {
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
}

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    mini_logout_user();
    header('Location: ./', true, 302);
    exit;
}

$enterDesktop = isset($_GET['enter']) && $_GET['enter'] === '1';

if (!mini_is_logged_in()) {
    $isSetup = !mini_has_users();
    $error = '';
    $usernameValue = '';
    $usernamePlaceholderPool = ['buyucu_dede', 'copkutusu_kral', 'piksel_cadi', 'uyusuk_mage', 'klasor_sovalye', 'sifre_avcisi'];
    $usernamePlaceholder = $usernamePlaceholderPool[random_int(0, count($usernamePlaceholderPool) - 1)];
    $submitLabel = $isSetup ? 'Kayıt Ol ve Başla' : 'Giriş Yap';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $usernameValue = trim((string) ($_POST['username'] ?? ''));
        $passwordValue = (string) ($_POST['password'] ?? '');
        $isAjax = isset($_GET['ajax']) && $_GET['ajax'] === '1';

        if ($isSetup) {
            if (mini_register_first_user($usernameValue, $passwordValue, $error)) {
                mini_login_user($usernameValue);
                $_SESSION['mini_desktop_grant'] = 1;
                if ($isAjax) {
                    mini_json_response(['ok' => true, 'redirect' => './?enter=1', 'mode' => 'setup']);
                }
                header('Location: ./?enter=1', true, 302);
                exit;
            }
        } else {
            if (mini_attempt_login($usernameValue, $passwordValue)) {
                mini_login_user($usernameValue);
                $_SESSION['mini_desktop_grant'] = 1;
                if ($isAjax) {
                    mini_json_response(['ok' => true, 'redirect' => './?enter=1', 'mode' => 'login']);
                }
                header('Location: ./?enter=1', true, 302);
                exit;
            }
            $error = 'Kullanıcı adı veya şifre hatalı.';
        }

        if ($isAjax) {
            mini_json_response(['ok' => false, 'error' => $error], 422);
        }
    }
    ?>
    <!doctype html>
    <html lang="tr">
    <head>
      <meta charset="utf-8" />
      <meta name="viewport" content="width=device-width, initial-scale=1" />
      <title>NanoMage Mini - Giriş</title>
      <style>
:root {
  --mini-bg: #f1efe8;
  --mini-ink: #1c2230;
  --mini-muted: rgba(28, 34, 48, 0.68);
  --mini-line: rgba(28, 34, 48, 0.12);
  --mini-panel: rgba(255, 252, 246, 0.88);
  --mini-panel-strong: rgba(255, 252, 246, 0.96);
  --mini-accent: #2f5f8a;
  --mini-accent-soft: #dce8f3;
  --mini-shadow: 0 24px 80px rgba(17, 24, 39, 0.14);
  --mini-radius: 22px;
  --mini-radius-sm: 14px;
  --mini-font-ui: "Segoe UI", "Trebuchet MS", sans-serif;
  --mini-font-display: "Georgia", "Times New Roman", serif;
}

* {
  box-sizing: border-box;
}

html,
body {
  min-height: 100%;
  margin: 0;
}

body {
  font-family: var(--mini-font-ui);
  color: var(--mini-ink);
  background: var(--mini-bg);
}

button,
a,
input {
  font: inherit;
}

button {
  border: 0;
  background: none;
}

.mini-shell {
  position: relative;
  min-height: 100vh;
  overflow: hidden;
}

.mini-backdrop {
  position: fixed;
  inset: 0;
  pointer-events: none;
}

.mini-loader {
  position: fixed;
  inset: 0;
  z-index: 20;
  display: grid;
  place-items: center;
  background: transparent;
  opacity: 0;
  pointer-events: none;
  transition: opacity 220ms ease;
}

.mini-loader-spinner {
  position: relative;
  width: 42px;
  height: 42px;
}

.mini-loader-spinner span {
  position: absolute;
  left: 50%;
  top: 50%;
  width: 4px;
  height: 12px;
  margin-left: -2px;
  margin-top: -18px;
  border-radius: 999px;
  background: rgba(17, 24, 39, 0.72);
  transform-origin: 50% 18px;
  animation: mini-loader-spin 1s linear infinite;
}

.mini-loader-spinner span:nth-child(1) { transform: rotate(0deg); animation-delay: -0.916s; }
.mini-loader-spinner span:nth-child(2) { transform: rotate(30deg); animation-delay: -0.833s; }
.mini-loader-spinner span:nth-child(3) { transform: rotate(60deg); animation-delay: -0.75s; }
.mini-loader-spinner span:nth-child(4) { transform: rotate(90deg); animation-delay: -0.666s; }
.mini-loader-spinner span:nth-child(5) { transform: rotate(120deg); animation-delay: -0.583s; }
.mini-loader-spinner span:nth-child(6) { transform: rotate(150deg); animation-delay: -0.5s; }
.mini-loader-spinner span:nth-child(7) { transform: rotate(180deg); animation-delay: -0.416s; }
.mini-loader-spinner span:nth-child(8) { transform: rotate(210deg); animation-delay: -0.333s; }
.mini-loader-spinner span:nth-child(9) { transform: rotate(240deg); animation-delay: -0.25s; }
.mini-loader-spinner span:nth-child(10) { transform: rotate(270deg); animation-delay: -0.166s; }
.mini-loader-spinner span:nth-child(11) { transform: rotate(300deg); animation-delay: -0.083s; }
.mini-loader-spinner span:nth-child(12) { transform: rotate(330deg); animation-delay: 0s; }

body.mini-booting .mini-loader {
  opacity: 1;
}

@keyframes mini-loader-spin {
  0%,
  39%,
  100% {
    opacity: 0.16;
  }

  40% {
    opacity: 1;
  }
}


.mini-backdrop-login {
  background:
    radial-gradient(circle at top left, rgba(66, 119, 166, 0.22), transparent 32%),
    radial-gradient(circle at bottom right, rgba(175, 195, 214, 0.32), transparent 30%),
    linear-gradient(135deg, #f4f1e7 0%, #ebe6d8 46%, #d8e1e8 100%);
}

.mini-emoji-field {
  position: fixed;
  inset: 0;
  z-index: 0;
  pointer-events: none;
  opacity: 0.74;
}

.mini-emoji {
  position: absolute;
  display: grid;
  place-items: center;
  width: 88px;
  height: 88px;
  margin-left: -44px;
  margin-top: -44px;
  font-size: 58px;
  filter: drop-shadow(0 8px 18px rgba(17, 24, 39, 0.08));
}

.mini-emoji-inner {
  width: 72px;
  height: 72px;
  margin-left: -36px;
  margin-top: -36px;
  font-size: 48px;
}

body.mini-booting .mini-login-brand-outside,
body.mini-booting .mini-login-card-macos {
  opacity: 0;
  animation: none;
  transform: none;
}

.mini-login-stage {
  position: relative;
  z-index: 1;
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 48px;
}

.mini-login-stack {
  position: relative;
  width: min(500px, calc(100vw - 48px));
}

.mini-login-brand-outside {
  margin-bottom: 14px;
  padding-left: 2px;
  text-align: left;
  font-size: 40px;
  line-height: 1;
  font-weight: 700;
  letter-spacing: -0.03em;
  font-family: var(--mini-font-display);
  color: var(--mini-ink);
  opacity: 0;
  animation: mini-brand-fade-in 520ms ease-out 140ms forwards;
}

.mini-login-card {
  position: relative;
  z-index: 1;
  width: 100%;
  border-radius: 8px;
  background: #ffffff;
  border: 1px solid #d1d5db;
  box-shadow: 0 12px 38px rgba(15, 23, 42, 0.22);
}

.mini-login-card-macos {
  min-height: 320px;
  display: grid;
  grid-template-rows: auto auto 1fr;
  opacity: 0;
  transform: translateY(96px) scale(0.96);
  animation: mini-login-window-pop 780ms cubic-bezier(.2,.9,.25,1) 40ms forwards;
}

.mini-login-windowbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 12px 18px 10px;
  border-bottom: 1px solid #e5e7eb;
}

.mini-login-pathbar {
  flex: 1 1 auto;
  min-width: 0;
  padding: 8px 10px;
  border: 1px solid #d7dde7;
  border-radius: 10px;
  background: #f8fafc;
  color: #1f2937;
  font-size: 12px;
  line-height: 1.1;
  font-weight: 600;
}

.mini-window-dots {
  display: flex;
  gap: 8px;
}

.mini-window-dots span {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  box-shadow: inset 0 0 0 1px rgba(17, 24, 39, 0.1);
}

.mini-window-dots span:nth-child(1) { background: #ef6b5d; }
.mini-window-dots span:nth-child(2) { background: #f0bc4e; }
.mini-window-dots span:nth-child(3) { background: #61c454; }

.mini-login-body {
  display: grid;
  gap: 20px;
  padding: 24px;
}

.mini-login-body-macos {
  padding: 22px 24px 20px;
}

.mini-form {
  display: grid;
  gap: 12px;
  height: 100%;
}

.mini-login-fields {
  display: grid;
  align-content: start;
  gap: 18px;
}

.mini-login-fields-full {
  width: min(100%, 300px);
  margin: 0 auto;
  grid-template-rows: auto auto auto;
}

.mini-login-helper {
  padding: 0 0 2px;
  color: var(--mini-muted);
  font-size: 12px;
  line-height: 1.45;
}

.hidden {
  display: none !important;
}

body.mini-login-transitioning .mini-login-stack {
  opacity: 0;
  transform: scale(0.985);
  transition: opacity 220ms ease, transform 220ms ease;
}

body.mini-login-transitioning .mini-login-card-macos,
body.mini-login-transitioning .mini-login-brand-outside {
  animation: none !important;
}

.mini-login-error {
  padding: 10px 12px;
  border: 1px solid #f3c7c3;
  background: #fff5f4;
  color: #8a2d25;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 700;
}

.mini-input-block {
  display: grid;
  gap: 6px;
}

.mini-label {
  font-size: 12px;
  font-weight: 700;
  color: var(--mini-muted);
}

.mini-input {
  min-height: 42px;
  padding: 0 12px;
  border-radius: 6px;
  border: 1px solid #d1d5db;
  background: #ffffff;
  color: var(--mini-ink);
  outline: none;
}

.mini-input:focus {
  border-color: rgba(47, 95, 138, 0.45);
  box-shadow: 0 0 0 4px rgba(47, 95, 138, 0.1);
}

.mini-login-actions {
  display: grid;
  gap: 12px;
}

.mini-login-actions-bottom {
  align-content: start;
  padding-top: 6px;
}

.mini-primary-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 44px;
  padding: 0 16px;
  border-radius: 14px;
  cursor: pointer;
  transition: transform 160ms ease, background-color 160ms ease, border-color 160ms ease;
  background: var(--mini-accent);
  color: white;
  text-decoration: none;
  box-shadow: 0 12px 24px rgba(47, 95, 138, 0.18);
}

.mini-primary-btn:hover {
  transform: translateY(-1px);
}

.mini-login-submit {
  width: 100%;
  min-height: 42px;
  border-radius: 6px;
}

@keyframes mini-login-window-pop {
  0% {
    opacity: 0;
    transform: translateY(96px) scale(0.96);
  }

  62% {
    opacity: 1;
    transform: translateY(-10px) scale(1);
  }

  100% {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes mini-brand-fade-in {
  0% { opacity: 0; }
  100% { opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
  .mini-login-brand-outside,
  .mini-login-card-macos {
    opacity: 1;
    transform: none;
    animation: none;
  }
}

@media (max-width: 980px) {
  .mini-login-stage {
    padding: 20px;
  }

  .mini-login-stack {
    width: min(420px, calc(100vw - 24px));
  }

  .mini-login-brand-outside {
    margin-bottom: 12px;
    font-size: 36px;
  }

  .mini-login-card-macos {
    min-height: auto;
  }

  .mini-emoji-field {
    opacity: 0.5;
  }

  .mini-emoji {
    width: 60px;
    height: 60px;
    margin-left: -30px;
    margin-top: -30px;
    font-size: 40px;
  }

  .mini-emoji-inner {
    width: 50px;
    height: 50px;
    margin-left: -25px;
    margin-top: -25px;
    font-size: 34px;
  }
}



.mini-desktop-shell {
  background: linear-gradient(180deg, #ffffff 0%, #f6f8fb 56%, #eef2f6 100%);
  color: #1c2230;
}

.mini-backdrop-desktop {
  background:
    radial-gradient(circle at top center, rgba(227, 234, 242, 0.72), transparent 32%),
    linear-gradient(180deg, #ffffff 0%, #f6f8fb 56%, #eef2f6 100%);
}

body.mini-booting #desktop-icons,
body.mini-booting .window,
body.mini-booting #taskbar {
  opacity: 0;
  animation: none;
  transform: none;
}

#desktop {
  position: relative;
  min-height: 100vh;
  background: transparent;
}

#desktop-icons {
  position: absolute;
  inset: 0;
  z-index: 2;
  pointer-events: none;
}

.icon {
  position: absolute;
  width: 108px;
  display: grid;
  place-items: center;
  gap: 6px;
  border-radius: 10px;
  padding: 8px;
  cursor: default;
  background: transparent;
  pointer-events: auto;
  touch-action: none;
  user-select: none;
}

.icon:hover,
.icon.selected {
  background: rgba(15, 23, 42, 0.06);
  outline: 1px solid rgba(15, 23, 42, 0.08);
}

.icon .glyph {
  width: 60px;
  height: 60px;
  border-radius: 0;
  display: grid;
  place-items: center;
  background: transparent;
  border: 0;
  box-shadow: none;
  font-size: 34px;
  line-height: 1;
  color: inherit;
}

.icon .label {
  font-size: 12px;
  text-align: center;
  line-height: 1.1;
  color: #253040;
  text-shadow: 0 1px 0 rgba(255, 255, 255, 0.75);
  max-width: 108px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.window {
  position: absolute;
  top: 24px;
  left: 80px;
  width: 900px;
  height: 560px;
  max-width: calc(100% - 160px);
  max-height: calc(100% - 160px);
  background: rgba(255, 255, 255, 0.96);
  border: 1px solid rgba(208, 216, 226, 0.96);
  border-radius: 14px;
  box-shadow: 0 24px 80px rgba(15, 23, 42, 0.14);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.window.maximized {
  left: 0 !important;
  top: 0 !important;
  width: 100% !important;
  height: 100% !important;
  max-width: 100% !important;
  max-height: 100% !important;
  border-radius: 0;
}

.window.hidden,
.window.is-minimized {
  display: none;
}

.titlebar {
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 10px 0 14px;
  background: rgba(255, 255, 255, 0.72);
  border-bottom: 1px solid rgba(208, 216, 226, 0.82);
  cursor: grab;
  user-select: none;
}

.titlebar .title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: rgba(28, 34, 48, 0.72);
  letter-spacing: 0.2px;
}

.title-ico {
  width: 18px;
  height: 18px;
  display: grid;
  place-items: center;
  font-size: 17px;
}

.titlebar-actions {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 2px 0;
}

.win-btn {
  width: 22px;
  height: 22px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.28);
  display: grid;
  place-items: center;
  padding: 0;
  font-size: 11px;
  font-weight: 700;
  line-height: 1;
  cursor: pointer;
}

.content {
  flex: 1;
  overflow: auto;
  background: rgba(248, 251, 255, 0.96);
}

.list {
  padding: 10px;
  min-height: 100%;
  box-sizing: border-box;
}

.row {
  display: grid;
  grid-template-columns: 40px 1fr 140px;
  gap: 10px;
  align-items: center;
  width: 100%;
  padding: 8px 10px;
  border-radius: 10px;
  border: 0;
  background: transparent;
  text-align: left;
  cursor: default;
}

.row:hover {
  background: rgba(15, 23, 42, 0.06);
}

.row .mini {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  color: #2f5f8a;
  font-size: 24px;
  line-height: 1;
}

.row .name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 13px;
  color: #111827;
}

.row .meta {
  color: rgba(55, 65, 81, 0.78);
  font-size: 12px;
  text-align: right;
}

#taskbar {
  position: absolute;
  left: 50%;
  bottom: 14px;
  transform: translateX(-50%);
  width: auto;
  max-width: calc(100vw - 22px);
  height: 76px;
  padding: 6px 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  border-radius: 20px;
  border: 1px solid rgba(204, 214, 226, 0.92);
  background: linear-gradient(180deg, rgba(244, 247, 251, 0.95) 0%, rgba(232, 237, 244, 0.98) 100%);
  box-shadow: 0 22px 70px rgba(15, 23, 42, 0.14);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  z-index: 5;
  min-width: 180px;
  opacity: 0;
  pointer-events: none;
  transform: translateX(-50%) translateY(22px);
  transition: opacity 180ms ease, transform 220ms ease;
}

.taskbar-windows {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-width: 0;
  min-height: 54px;
  padding: 0 2px;
  flex-wrap: wrap;
}

.taskbar-win-btn {
  width: auto;
  min-width: 54px;
  height: 54px;
  padding: 0 12px;
  border-radius: 16px;
  border: 1px solid rgba(203, 212, 224, 0.95);
  background: rgba(255, 255, 255, 0.86);
  color: #1c2230;
  display: grid;
  grid-auto-flow: column;
  place-items: center;
  gap: 8px;
  cursor: pointer;
  transition: transform 180ms ease, background 180ms ease;
}

.taskbar-win-btn:hover {
  background: rgba(255, 255, 255, 0.98);
  transform: translateY(-2px);
}

.taskbar-win-btn.active {
  border-color: rgba(36, 95, 190, 0.46);
  background: rgba(36, 95, 190, 0.12);
  box-shadow: inset 0 0 0 2px rgba(36, 95, 190, 0.18);
  transform: translateY(-2px);
}

.taskbar-win-icon {
  width: 40px;
  height: 40px;
  display: grid;
  place-items: center;
  font-size: 26px;
  line-height: 1;
}

.taskbar-win-text {
  max-width: 160px;
  font-size: 12px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.mini-pane {
  display: grid;
  gap: 14px;
  padding: 14px;
}

.mini-pane-title {
  font-size: 20px;
  font-weight: 700;
}

.mini-pane-copy {
  margin: 0;
  color: var(--mini-muted);
  line-height: 1.6;
}

.mini-image-pane {
  width: 100%;
  height: 100%;
  display: grid;
  place-items: center;
  background: #f8fbff;
}

.mini-image-view {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}

.mini-image-empty {
  color: var(--mini-muted);
  font-size: 14px;
}

@media (max-width: 980px) {
  #desktop-icons {
    left: 14px;
  }

  .window {
    left: 104px;
    width: calc(100% - 114px);
    height: calc(100% - 150px);
    max-width: none;
    max-height: none;
  }

  #taskbar {
    width: calc(100% - 24px);
  }
}
#taskbar.is-visible {
  opacity: 1;
  pointer-events: auto;
  transform: translateX(-50%) translateY(0);
}

.window.active {
  box-shadow: 0 28px 90px rgba(15, 23, 42, 0.18);
}

.window:not(.active) {
  box-shadow: 0 18px 54px rgba(15, 23, 42, 0.1);
}

.taskbar-win-btn.minimized {
  opacity: 0.58;
  transform: none;
}
.win-btn-min {
  background: rgba(255, 205, 96, 0.82);
  border-color: rgba(136, 98, 24, 0.52);
  color: rgba(0, 0, 0, 0.62);
}

.win-btn-max {
  background: rgba(115, 205, 108, 0.82);
  border-color: rgba(43, 110, 37, 0.52);
  color: rgba(0, 0, 0, 0.62);
}

.win-btn-close {
  background: rgba(255, 107, 107, 0.86);
  border-color: rgba(120, 29, 29, 0.56);
  color: rgba(0, 0, 0, 0.62);
}
.win-save-btn {
  min-height: 24px;
  padding: 0 10px;
  border-radius: 999px;
  border: 1px solid rgba(36, 95, 190, 0.28);
  background: rgba(36, 95, 190, 0.08);
  color: #214f79;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}

.win-save-btn:hover {
  background: rgba(36, 95, 190, 0.14);
}

.win-save-btn.hidden {
  display: none;
}

.mini-notepad {
  height: 100%;
  padding: 14px;
  background: rgba(248, 251, 255, 0.96);
}

.mini-notepad-editor {
  width: 100%;
  height: 100%;
  min-height: 300px;
  resize: none;
  border: 1px solid #d7dde7;
  border-radius: 12px;
  background: #ffffff;
  color: #1f2937;
  padding: 16px;
  font: 14px/1.6 "Segoe UI", "Trebuchet MS", sans-serif;
  outline: none;
}

.mini-notepad-editor:focus {
  border-color: rgba(47, 95, 138, 0.45);
  box-shadow: 0 0 0 4px rgba(47, 95, 138, 0.1);
}
body[data-wallpaper-theme="white"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top center, rgba(227, 234, 242, 0.72), transparent 32%),
    linear-gradient(180deg, #ffffff 0%, #f6f8fb 56%, #eef2f6 100%);
}

body[data-wallpaper-theme="sakura"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top left, rgba(255, 214, 230, 0.78), transparent 30%),
    linear-gradient(180deg, #fff7fb 0%, #fde7ef 52%, #f8d9e4 100%);
}

body[data-wallpaper-theme="nature"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top left, rgba(203, 237, 205, 0.76), transparent 28%),
    linear-gradient(180deg, #f7fff6 0%, #deefd8 48%, #c4dfbc 100%);
}

body[data-wallpaper-theme="sea"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top right, rgba(194, 236, 255, 0.78), transparent 30%),
    linear-gradient(180deg, #f6fdff 0%, #d7f1fa 50%, #bbdff0 100%);
}

body[data-wallpaper-theme="dark"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top center, rgba(70, 85, 112, 0.46), transparent 28%),
    linear-gradient(180deg, #18202d 0%, #131a24 48%, #0d1218 100%);
}

body[data-wallpaper-theme="dark"] .icon .label {
  color: #eef4fb;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.7);
}

body[data-wallpaper-theme="dark"] .icon:hover,
body[data-wallpaper-theme="dark"] .icon.selected {
  background: rgba(255, 255, 255, 0.08);
  outline-color: rgba(255, 255, 255, 0.12);
}

.mini-settings-page {
  display: grid;
  gap: 18px;
  padding: 16px;
}

.mini-settings-section {
  display: grid;
  gap: 14px;
  padding: 16px;
  border: 1px solid #e3e8ef;
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.04);
}

.mini-settings-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
}

.mini-settings-head-main {
  display: grid;
  gap: 4px;
}

.mini-mode-toggle {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 38px;
  padding: 0 12px;
  border-radius: 999px;
  border: 1px solid #d5deea;
  background: #ffffff;
  color: #1f2937;
  cursor: pointer;
  white-space: nowrap;
}

.mini-mode-toggle input {
  margin: 0;
}

.mini-wall-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.mini-wall-card,
.mini-logout-btn,
.mini-settings-save {
  min-height: 40px;
  padding: 0 14px;
  border-radius: 12px;
  border: 1px solid #d5deea;
  background: #ffffff;
  color: #1f2937;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  text-decoration: none;
}

.mini-wall-card {
  min-height: 74px;
  justify-content: flex-start;
  gap: 12px;
  padding: 12px;
  border-radius: 14px;
}

.mini-wall-card.is-active {
  border-color: rgba(36, 95, 190, 0.42);
  background: rgba(36, 95, 190, 0.1);
  color: #214f79;
}

.mini-wall-swatch {
  width: 44px;
  height: 44px;
  flex: 0 0 44px;
  border-radius: 12px;
  border: 1px solid rgba(31, 41, 55, 0.08);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.5);
}

.mini-wall-swatch.theme-white {
  background: linear-gradient(180deg, #ffffff 0%, #eef2f6 100%);
}

.mini-wall-swatch.theme-sakura {
  background: linear-gradient(180deg, #fff4f8 0%, #f8d9e4 100%);
}

.mini-wall-swatch.theme-nature {
  background: linear-gradient(180deg, #effae9 0%, #c4dfbc 100%);
}

.mini-wall-swatch.theme-sea {
  background: linear-gradient(180deg, #edfaff 0%, #bbdff0 100%);
}

.mini-wall-swatch.theme-dark {
  background: linear-gradient(180deg, #2a3445 0%, #0d1218 100%);
}

.mini-wall-swatch.theme-upload {
  background: linear-gradient(180deg, #f8fbff 0%, #e3ebf5 100%);
  color: #214f79;
  font-size: 24px;
  font-weight: 700;
}

.mini-upload-card {
  cursor: pointer;
}

.mini-wall-meta {
  display: grid;
  gap: 2px;
  text-align: left;
}

.mini-wall-meta strong {
  font-size: 14px;
  color: #111827;
}

.mini-wall-meta small {
  font-size: 12px;
  color: #607086;
}

.mini-settings-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.mini-hidden-input {
  display: none;
}

.hidden {
  display: none !important;
}

.mini-upload-status {
  position: absolute;
  left: 50%;
  bottom: 96px;
  transform: translateX(-50%);
  z-index: 8;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 12px;
  border: 1px solid rgba(203, 212, 224, 0.95);
  background: rgba(255, 255, 255, 0.94);
  box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
  font-size: 12px;
}

.mini-upload-status button {
  border: 1px solid rgba(203, 212, 224, 0.95);
  background: rgba(248, 250, 252, 0.98);
  color: #1c2230;
  border-radius: 10px;
  padding: 6px 10px;
  cursor: pointer;
}

.mini-context-menu {
  position: fixed;
  z-index: 2000;
  min-width: 190px;
  padding: 6px;
  border-radius: 14px;
  border: 1px solid rgba(203, 212, 224, 0.95);
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 18px 50px rgba(15, 23, 42, 0.16);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
}

.mini-context-item {
  width: 100%;
  min-height: 38px;
  padding: 0 12px;
  border-radius: 10px;
  text-align: left;
  cursor: pointer;
  color: #1f2937;
}

.mini-context-item:hover {
  background: rgba(36, 95, 190, 0.08);
}

.row.is-drop-target,
.list.is-drop-target,
#desktop.is-drop-target {
  outline: 2px dashed rgba(36, 95, 190, 0.42);
  outline-offset: -4px;
}

.row.is-dragging {
  opacity: 0.55;
}

.icon.is-dragging-icon {
  opacity: 0.8;
  z-index: 4;
}

.mini-settings-form {
  display: grid;
  gap: 10px;
}

.mini-account-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(280px, 0.85fr);
  gap: 14px;
}

.mini-account-card {
  display: grid;
  align-content: start;
  gap: 12px;
  padding: 14px;
  border: 1px solid #e3e8ef;
  border-radius: 14px;
  background: #fbfcfe;
}

.mini-account-card-title {
  font-size: 14px;
  font-weight: 700;
  color: #1f2937;
}

.mini-about-list {
  display: grid;
  gap: 10px;
}

.mini-about-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 10px;
  border-bottom: 1px solid #e8edf4;
  font-size: 13px;
  color: #607086;
}

.mini-about-row:last-child {
  padding-bottom: 0;
  border-bottom: 0;
}

.mini-about-row strong {
  color: #1f2937;
  font-size: 13px;
}

.mini-settings-form .mini-input {
  border-radius: 12px;
  background: #fbfcfe;
}

.mini-settings-save {
  background: var(--mini-accent);
  color: #ffffff;
  border-color: transparent;
}

.mini-logout-btn {
  background: rgba(255, 107, 107, 0.08);
  border-color: rgba(255, 107, 107, 0.24);
  color: #9a3030;
}

body[data-ui-mode="dark"] {
  color: #e7edf7;
}

body[data-ui-mode="dark"] .mini-backdrop-desktop {
  filter: brightness(0.78) saturate(0.92);
}

body[data-ui-mode="dark"] .icon .label {
  color: #eef4fb;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.7);
}

body[data-ui-mode="dark"] .window {
  background: rgba(24, 30, 42, 0.94);
  border-color: rgba(78, 91, 114, 0.58);
  box-shadow: 0 28px 90px rgba(0, 0, 0, 0.34);
}

body[data-ui-mode="dark"] .titlebar,
body[data-ui-mode="dark"] .content {
  background: rgba(17, 22, 31, 0.92);
}

body[data-ui-mode="dark"] .titlebar {
  border-bottom-color: rgba(78, 91, 114, 0.58);
}

body[data-ui-mode="dark"] .titlebar .title,
body[data-ui-mode="dark"] .row .name,
body[data-ui-mode="dark"] .mini-wall-meta strong {
  color: #eef4fb;
}

body[data-ui-mode="dark"] .row:hover {
  background: rgba(255, 255, 255, 0.06);
}

body[data-ui-mode="dark"] .row .meta,
body[data-ui-mode="dark"] .mini-pane-copy,
body[data-ui-mode="dark"] .mini-wall-meta small {
  color: #aeb8c8;
}

body[data-ui-mode="dark"] .mini-settings-section,
body[data-ui-mode="dark"] .mini-account-card,
body[data-ui-mode="dark"] .mini-notepad {
  background: rgba(24, 30, 42, 0.96);
  border-color: rgba(78, 91, 114, 0.52);
}

body[data-ui-mode="dark"] .mini-wall-card,
body[data-ui-mode="dark"] .mini-logout-btn,
body[data-ui-mode="dark"] .mini-mode-toggle,
body[data-ui-mode="dark"] .mini-settings-form .mini-input {
  background: rgba(17, 22, 31, 0.94);
  border-color: rgba(78, 91, 114, 0.52);
  color: #eef4fb;
}

body[data-ui-mode="dark"] .mini-settings-save {
  background: #2f5f8a;
}

body[data-ui-mode="dark"] .mini-account-card-title,
body[data-ui-mode="dark"] .mini-about-row strong {
  color: #eef4fb;
}

body[data-ui-mode="dark"] .mini-about-row {
  color: #aeb8c8;
  border-bottom-color: rgba(78, 91, 114, 0.4);
}

body[data-ui-mode="dark"] .mini-notepad-editor {
  background: rgba(17, 22, 31, 0.98);
  color: #eef4fb;
}

body[data-ui-mode="dark"] #taskbar {
  border-color: rgba(78, 91, 114, 0.58);
  background: linear-gradient(180deg, rgba(24, 30, 42, 0.96) 0%, rgba(17, 22, 31, 0.98) 100%);
  box-shadow: 0 22px 70px rgba(0, 0, 0, 0.34);
}

body[data-ui-mode="dark"] .taskbar-win-btn {
  background: rgba(17, 22, 31, 0.94);
  border-color: rgba(78, 91, 114, 0.52);
  color: #eef4fb;
}

body[data-ui-mode="dark"] .taskbar-win-btn:hover {
  background: rgba(28, 36, 50, 0.98);
}

body[data-ui-mode="dark"] .taskbar-win-btn.active {
  border-color: rgba(115, 159, 228, 0.54);
  background: rgba(47, 95, 138, 0.24);
  box-shadow: inset 0 0 0 2px rgba(115, 159, 228, 0.2);
}

@media (max-width: 780px) {
  .mini-settings-head {
    display: grid;
  }

  .mini-account-layout {
    grid-template-columns: 1fr;
  }

  .mini-wall-grid {
    grid-template-columns: 1fr;
  }

  .mini-settings-actions {
    display: grid;
    grid-template-columns: 1fr;
  }
}
</style>
      <script>
(function () {
  function finishMiniBoot() {
    window.setTimeout(function () {
      document.body.classList.remove('mini-booting');
      document.body.classList.add('mini-ready');
    }, 360);
  }

  function setMiniClock() {
    const el = document.getElementById('mini-clock');
    if (!el) return;
    const now = new Date();
    el.textContent = now.toLocaleTimeString('tr-TR', {
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    setMiniClock();
    window.setInterval(setMiniClock, 30000);
    finishMiniBoot();
  });
})();


(function () {
  const EMOJI_SETS = [
    ['\u2728', '\u{1FA84}', '\u{1F4BF}', '\u{1F9FF}', '\u{1FAE7}', '\u2B50'],
    ['\u{1F319}', '\u2601\uFE0F', '\u{1FA90}', '\u{1F4A0}', '\u{1F539}', '\u2744\uFE0F'],
    ['\u{1F3AF}', '\u{1F9E9}', '\u{1FAD0}', '\u{1F535}', '\u26AA', '\u{1FA99}'],
    ['\u{1F965}', '\u{1F9F6}', '\u{1F33C}', '\u{1FAB7}', '\u{1F538}', '\u{1F7E0}'],
  ];

  const EMOJI_LAYOUTS = [
    [
      { left: 11, top: 12, size: 'outer', rotate: -12 },
      { left: 24, top: 28, size: 'inner', rotate: 8 },
      { left: 49, top: 8, size: 'outer', rotate: -4 },
      { left: 84, top: 15, size: 'outer', rotate: 10 },
      { left: 93, top: 39, size: 'inner', rotate: -14 },
      { left: 12, top: 72, size: 'outer', rotate: 6 },
      { left: 79, top: 82, size: 'outer', rotate: -10 },
      { left: 43, top: 93, size: 'inner', rotate: 12 },
    ],
    [
      { left: 16, top: 10, size: 'outer', rotate: -10 },
      { left: 8, top: 46, size: 'inner', rotate: 14 },
      { left: 22, top: 84, size: 'outer', rotate: -8 },
      { left: 52, top: 6, size: 'inner', rotate: 4 },
      { left: 88, top: 13, size: 'outer', rotate: 9 },
      { left: 95, top: 58, size: 'outer', rotate: -12 },
      { left: 70, top: 88, size: 'inner', rotate: 10 },
      { left: 44, top: 96, size: 'outer', rotate: -6 },
    ],
    [
      { left: 9, top: 18, size: 'outer', rotate: -14 },
      { left: 26, top: 10, size: 'inner', rotate: 7 },
      { left: 78, top: 9, size: 'outer', rotate: 11 },
      { left: 93, top: 28, size: 'inner', rotate: -10 },
      { left: 7, top: 61, size: 'inner', rotate: 12 },
      { left: 17, top: 88, size: 'outer', rotate: -6 },
      { left: 90, top: 74, size: 'outer', rotate: 8 },
      { left: 58, top: 92, size: 'inner', rotate: -12 },
    ],
  ];

  function pickOne(list) {
    return list[Math.floor(Math.random() * list.length)];
  }

  function renderEmojiTargets() {
    const field = document.getElementById('mini-emoji-field');
    if (!field) return;
    const set = pickOne(EMOJI_SETS);
    const layout = pickOne(EMOJI_LAYOUTS);
    field.innerHTML = '';

    layout.forEach(function (slot, index) {
      const emoji = document.createElement('span');
      emoji.className = 'mini-emoji' + (slot.size === 'inner' ? ' mini-emoji-inner' : '');
      emoji.textContent = set[index % set.length];
      emoji.style.left = slot.left + '%';
      emoji.style.top = slot.top + '%';
      emoji.style.rotate = slot.rotate + 'deg';
      field.appendChild(emoji);
    });
  }

  function setError(message) {
    const errorEl = document.getElementById('mini-login-error');
    if (!errorEl) return;
    errorEl.textContent = message || '';
    errorEl.classList.toggle('hidden', !message);
  }

  function enterLoadingState() {
    document.body.classList.add('mini-login-transitioning', 'mini-booting');
  }

  function bindMiniLogin() {
    const form = document.getElementById('mini-login-form');
    const submit = document.getElementById('mini-login-submit');
    if (!form || !window.fetch) return;

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      setError('');
      if (submit) submit.disabled = true;

      const payload = new FormData(form);
      const requestUrl = form.action + (form.action.indexOf('?') === -1 ? '?ajax=1' : '&ajax=1');
      fetch(requestUrl, {
        method: 'POST',
        body: payload,
        headers: {
          'X-Requested-With': 'fetch'
        },
        credentials: 'same-origin'
      })
        .then(function (response) {
          return response.json().catch(function () {
            return { ok: false, error: 'Beklenmeyen sunucu cevabi.' };
          });
        })
        .then(function (data) {
          if (!data || !data.ok) {
            throw new Error((data && data.error) || 'Giriş başarısız.');
          }

          enterLoadingState();
          window.setTimeout(function () {
            window.location.href = data.redirect || './';
          }, 320);
        })
        .catch(function (error) {
          setError(error && error.message ? error.message : 'Giriş başarısız.');
        })
        .finally(function () {
          if (submit) submit.disabled = false;
        });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    renderEmojiTargets();
    bindMiniLogin();
  });
})();


  const ICONS = {
    explorer: "📁",
    notes: "📝",
    settings: "⚙️",
    trash: "🗑️",
    folder: "📁",
    image: "🖼️",
    text: "📄",
    app: "🧩"
  };

  const LABELS = {
    explorer: "Gezgin",
    notes: "Notlar",
    settings: "Ayarlar",
    trash: "Çöp Kutusu",
    folder: "Klasör",
    image: "Görsel"
  };

  const WALLPAPER_THEMES = {
    white: "Beyaz",
    sakura: "Sakura",
    nature: "Doga",
    sea: "Deniz",
    dark: "Karanlık"
  };

  const SESSION = window.NanoMageMiniSession || {};
  const SERVER_SETTINGS = Object.assign({
    wallpaper_theme: 'white',
    ui_mode: 'light',
    desktop_layout: {},
    has_custom_wallpaper: false,
    use_custom_wallpaper: false,
    wallpaper_updated_at: null
  }, SESSION.settings || {});

  const APP_VIEWS = {
    explorer: { icon: ICONS.explorer, title: 'Masaüstüm' },
    notes: { icon: ICONS.notes, title: 'notlar.txt' },
    settings: { icon: ICONS.settings, title: 'Ayarlar' },
    trash: { icon: ICONS.trash, title: 'Çöp Kutusu' },
    image: {
      icon: ICONS.image,
      title: 'Görsel',
      html: '<div class="mini-image-pane"><img class="mini-image-view hidden" data-role="image-view" alt="" /><div class="mini-image-empty" data-role="image-empty">Görsel yükleniyor.</div></div>'
    }
  };

  let nextWindowId = 1;
  let zCounter = 20;
  let dragState = null;
  let uploadController = null;
  let desktopIconDrag = null;
  const windows = new Map();
  const DESKTOP_GRID = { left: 18, top: 18, colWidth: 120, rowHeight: 104 };

  function getEl(id) { return document.getElementById(id); }
  function getTaskbarEl() { return getEl('taskbar'); }
  function getDesktopIconsEl() { return getEl('desktop-icons'); }
  function getDesktopEl() { return getEl('desktop'); }
  function getBackdropEl() { return document.querySelector('.mini-backdrop-desktop'); }
  function getContextMenuEl() { return getEl('mini-context-menu'); }
  function getUploadPicker() { return getEl('mini-upload-picker'); }
  function getUploadStatusEl() { return getEl('mini-upload-status'); }
  function getUploadStatusTextEl() { return getEl('mini-upload-status-text'); }
  function getUploadCancelEl() { return getEl('mini-upload-cancel'); }

  function apiPost(action, body, options) {
    const requestOptions = options || {};
    return fetch('./?route=api&action=' + encodeURIComponent(action), {
      method: 'POST',
      body: body,
      credentials: 'same-origin',
      signal: requestOptions.signal
    }).then(function (response) {
      return response.json().catch(function () {
        return { ok: false, error: 'Beklenmeyen sunucu cevabi.' };
      });
    });
  }

  function formDataFrom(fields) {
    const formData = new FormData();
    Object.keys(fields || {}).forEach(function (key) {
      const value = fields[key];
      if (value === undefined || value === null) return;
      formData.append(key, value);
    });
    return formData;
  }

  function apiPostFields(action, fields, options) { return apiPost(action, formDataFrom(fields), options); }

  function applyServerSettings(nextSettings, wallpaperUrl) {
    if (!nextSettings || typeof nextSettings !== 'object') return;
    Object.assign(SERVER_SETTINGS, nextSettings);
    SESSION.settings = SERVER_SETTINGS;
    if (typeof wallpaperUrl === 'string' || wallpaperUrl === null) SESSION.wallpaper_url = wallpaperUrl;
  }

  function applyWallpaperTheme(theme, customImage) {
    const body = document.body;
    const backdrop = getBackdropEl();
    const nextTheme = WALLPAPER_THEMES[theme] ? theme : 'white';
    body.dataset.wallpaperTheme = nextTheme;
    if (!backdrop) return;
    if (customImage) {
      backdrop.style.backgroundImage = 'linear-gradient(180deg, rgba(255,255,255,0.18), rgba(255,255,255,0.08)), url("' + customImage + '")';
      backdrop.style.backgroundSize = 'cover';
      backdrop.style.backgroundPosition = 'center';
      backdrop.style.backgroundRepeat = 'no-repeat';
    } else {
      backdrop.style.backgroundImage = '';
      backdrop.style.backgroundSize = '';
      backdrop.style.backgroundPosition = '';
      backdrop.style.backgroundRepeat = '';
    }
  }

  function applyUiMode(mode) { document.body.dataset.uiMode = mode === 'dark' ? 'dark' : 'light'; }
  function setTaskbarVisible(visible) { const taskbar = getTaskbarEl(); if (taskbar) taskbar.classList.toggle('is-visible', !!visible); }
  function escapeHtml(value) { return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
  function basename(path) { const parts = String(path || '').split('/'); return parts[parts.length - 1] || 'notlar.txt'; }
  function iconForType(type) { return ICONS[type] || ICONS.text; }
  function normalizePath(path) { return String(path || '').replace(/^\/+|\/+$/g, ''); }
  function isExternalFileDrag(event) {
    if (!(event && event.dataTransfer)) return false;
    if (event.dataTransfer.files && event.dataTransfer.files.length > 0) return true;
    return Array.from(event.dataTransfer.types || []).indexOf('Files') !== -1;
  }
  function noteEditorHtml() { return '<div class="mini-notepad"><textarea class="mini-notepad-editor" data-role="note-editor" spellcheck="false" placeholder="Buraya yaz..."></textarea></div>'; }
  function emptyPaneHtml(title, copy) { return '<div class="mini-pane"><div class="mini-pane-title">' + escapeHtml(title) + '</div><p class="mini-pane-copy">' + escapeHtml(copy) + '</p></div>'; }
  function templateHtml(id) { const tpl = getEl(id); return tpl ? tpl.innerHTML : ''; }
  function getWindowParts(win) { return { titleIco: win.querySelector('[data-role="title-ico"]'), titleText: win.querySelector('[data-role="title-text"]'), list: win.querySelector('[data-role="list"]'), saveBtn: win.querySelector('[data-action="save"]') }; }
  function setWindowTitle(record, icon, title) { const parts = getWindowParts(record.win); parts.titleIco.textContent = icon; parts.titleText.textContent = title; }
  function imageStreamUrl(path) { return './?route=image&path=' + encodeURIComponent(path || '') + '&v=' + Date.now(); }
  function downloadUrl(path) { return './?route=download&path=' + encodeURIComponent(path || ''); }
  function downloadEntry(path) {
    if (!path) return;
    const link = document.createElement('a');
    link.href = downloadUrl(path);
    link.rel = 'noopener';
    document.body.appendChild(link);
    link.click();
    link.remove();
  }
  function clearActiveDesktopIcons() { document.querySelectorAll('#desktop-icons .icon').forEach(function (item) { item.classList.remove('selected'); }); }

  function getDesktopLayout() { const layout = SERVER_SETTINGS.desktop_layout; return layout && typeof layout === 'object' ? layout : {}; }

  function desktopLayoutKeyForStatic(app) { return 'app:' + app; }
  function desktopLayoutKeyForEntry(path) { return 'entry:' + (path || ''); }

  function defaultDesktopPosition(index) {
    const left = DESKTOP_GRID.left + Math.floor(index / 7) * DESKTOP_GRID.colWidth;
    const top = DESKTOP_GRID.top + (index % 7) * DESKTOP_GRID.rowHeight;
    return { x: left, y: top };
  }

  function clampDesktopIconPosition(x, y, node) {
    const desktop = getDesktopEl();
    const width = node ? node.offsetWidth : 108;
    const height = node ? node.offsetHeight : 84;
    const maxX = Math.max(DESKTOP_GRID.left, (desktop ? desktop.clientWidth : window.innerWidth) - width - DESKTOP_GRID.left);
    const maxY = Math.max(DESKTOP_GRID.top, (desktop ? desktop.clientHeight : window.innerHeight) - height - 110);
    return {
      x: Math.min(Math.max(DESKTOP_GRID.left, x), maxX),
      y: Math.min(Math.max(DESKTOP_GRID.top, y), maxY)
    };
  }

  function desktopGridSize(node) {
    const pos = clampDesktopIconPosition(Infinity, Infinity, node);
    return {
      cols: Math.max(1, Math.floor((pos.x - DESKTOP_GRID.left) / DESKTOP_GRID.colWidth) + 1),
      rows: Math.max(1, Math.floor((pos.y - DESKTOP_GRID.top) / DESKTOP_GRID.rowHeight) + 1)
    };
  }

  function desktopCellKey(col, row) { return col + ':' + row; }

  function desktopPositionToCell(x, y, node) {
    const size = desktopGridSize(node);
    const col = Math.max(0, Math.min(size.cols - 1, Math.round((x - DESKTOP_GRID.left) / DESKTOP_GRID.colWidth)));
    const row = Math.max(0, Math.min(size.rows - 1, Math.round((y - DESKTOP_GRID.top) / DESKTOP_GRID.rowHeight)));
    return { col: col, row: row };
  }

  function desktopCellToPosition(col, row, node) {
    return clampDesktopIconPosition(
      DESKTOP_GRID.left + col * DESKTOP_GRID.colWidth,
      DESKTOP_GRID.top + row * DESKTOP_GRID.rowHeight,
      node
    );
  }

  function getOccupiedDesktopCells(excludeKey) {
    const occupied = new Set();
    document.querySelectorAll('#desktop-icons .icon[data-layout-key]').forEach(function (item) {
      if (excludeKey && item.dataset.layoutKey === excludeKey) return;
      const left = parseInt(item.style.left || item.offsetLeft || '0', 10);
      const top = parseInt(item.style.top || item.offsetTop || '0', 10);
      const cell = desktopPositionToCell(left, top, item);
      occupied.add(desktopCellKey(cell.col, cell.row));
    });
    return occupied;
  }

  function findNearestDesktopCell(x, y, node, excludeKey) {
    const target = desktopPositionToCell(x, y, node);
    const size = desktopGridSize(node);
    const occupied = getOccupiedDesktopCells(excludeKey);
    let best = null;
    for (let col = 0; col < size.cols; col += 1) {
      for (let row = 0; row < size.rows; row += 1) {
        const key = desktopCellKey(col, row);
        if (occupied.has(key)) continue;
        const score = Math.abs(col - target.col) + Math.abs(row - target.row);
        if (!best || score < best.score || (score === best.score && (col < best.col || (col === best.col && row < best.row)))) {
          best = { col: col, row: row, score: score };
        }
      }
    }
    return best || target;
  }

  function snapDesktopIconPosition(x, y, node, excludeKey) {
    const cell = findNearestDesktopCell(x, y, node, excludeKey);
    return desktopCellToPosition(cell.col, cell.row, node);
  }

  function applyDesktopIconPosition(node, key, fallbackIndex) {
    if (!node) return;
    const layout = getDesktopLayout();
    const saved = layout[key];
    const desired = saved && Number.isFinite(saved.x) && Number.isFinite(saved.y)
      ? clampDesktopIconPosition(Number(saved.x), Number(saved.y), node)
      : defaultDesktopPosition(fallbackIndex);
    const pos = snapDesktopIconPosition(desired.x, desired.y, node, key);
    node.style.left = pos.x + 'px';
    node.style.top = pos.y + 'px';
  }

  function saveDesktopIconPosition(key, x, y) {
    apiPostFields('save_desktop_layout', { key: key, x: String(x), y: String(y) }).then(function (data) {
      if (!(data && data.ok)) return;
      applyServerSettings(data.settings || {}, null);
    });
  }

  function stopDesktopIconDrag() {
    if (!desktopIconDrag) return;
    const state = desktopIconDrag;
    desktopIconDrag = null;
    state.node.classList.remove('is-dragging-icon');
    document.removeEventListener('pointermove', onDesktopIconDragMove);
    document.removeEventListener('pointerup', stopDesktopIconDrag);
    if (state.moved) {
      const pos = snapDesktopIconPosition(
        parseInt(state.node.style.left || '0', 10) || 0,
        parseInt(state.node.style.top || '0', 10) || 0,
        state.node,
        state.layoutKey
      );
      state.node.style.left = pos.x + 'px';
      state.node.style.top = pos.y + 'px';
      state.node.dataset.dragMoved = '1';
      window.setTimeout(function () { delete state.node.dataset.dragMoved; }, 80);
      saveDesktopIconPosition(state.layoutKey, pos.x, pos.y);
    }
  }

  function onDesktopIconDragMove(event) {
    if (!desktopIconDrag) return;
    const nextX = event.clientX - desktopIconDrag.offsetX;
    const nextY = event.clientY - desktopIconDrag.offsetY;
    const pos = snapDesktopIconPosition(nextX, nextY, desktopIconDrag.node, desktopIconDrag.layoutKey);
    desktopIconDrag.node.style.left = pos.x + 'px';
    desktopIconDrag.node.style.top = pos.y + 'px';
    desktopIconDrag.moved = true;
  }

  function bindDesktopIconMove(node, layoutKey) {
    node.addEventListener('pointerdown', function (event) {
      if (event.button !== 0) return;
      if (event.target.closest('.label') || event.target.closest('.glyph') || event.currentTarget === node) {
        const rect = node.getBoundingClientRect();
        desktopIconDrag = {
          node: node,
          layoutKey: layoutKey,
          offsetX: event.clientX - rect.left,
          offsetY: event.clientY - rect.top,
          moved: false
        };
        node.classList.add('is-dragging-icon');
        document.addEventListener('pointermove', onDesktopIconDragMove);
        document.addEventListener('pointerup', stopDesktopIconDrag);
      }
    });
  }

  function syncWallpaperSelection(scope) {
    const theme = SERVER_SETTINGS.wallpaper_theme || 'white';
    if (!scope) return;
    scope.querySelectorAll('[data-wall-theme]').forEach(function (btn) { btn.classList.toggle('is-active', btn.dataset.wallTheme === theme); });
  }

  function clearDropTargets() { document.querySelectorAll('.row.is-drop-target, .list.is-drop-target, #desktop.is-drop-target').forEach(function (el) { el.classList.remove('is-drop-target'); }); }

  function setUploadStatus(message, cancellable) {
    const wrap = getUploadStatusEl();
    const text = getUploadStatusTextEl();
    const cancel = getUploadCancelEl();
    if (!wrap || !text || !cancel) return;
    if (!message) {
      wrap.classList.add('hidden');
      text.textContent = '';
      cancel.classList.toggle('hidden', true);
      return;
    }
    text.textContent = message;
    cancel.classList.toggle('hidden', !cancellable);
    wrap.classList.remove('hidden');
  }

  function showTimedUploadStatus(message, cancellable, delay) {
    setUploadStatus(message, cancellable);
    if (!message || !delay) return;
    window.setTimeout(function () { setUploadStatus('', false); }, delay);
  }



  function savePreferences(payload, callback) {
    apiPost('save_preferences', payload).then(function (data) {
      if (!(data && data.ok)) return;
      applyServerSettings(data.settings, data.wallpaper_url || null);
      if (callback) callback();
    });
  }

  function syncWallpaperUi(scope) { applyWallpaperTheme(SERVER_SETTINGS.wallpaper_theme || 'white', SESSION.wallpaper_url || ''); syncWallpaperSelection(scope); }

  function saveWallpaperTheme(scope, theme) {
    applyWallpaperTheme(theme, '');
    syncWallpaperSelection(scope);
    savePreferences(formDataFrom({
      wallpaper_theme: theme,
      ui_mode: SERVER_SETTINGS.ui_mode || 'light'
    }), function () {
      syncWallpaperUi(scope);
    });
  }

  function bindSettingsModeToggle(scope) {
    const modeToggle = scope.querySelector('[data-ui-mode-toggle]');
    if (!modeToggle) return;
    modeToggle.checked = (SERVER_SETTINGS.ui_mode || 'light') === 'dark';
    modeToggle.addEventListener('change', function () {
      const nextMode = modeToggle.checked ? 'dark' : 'light';
      applyUiMode(nextMode);
      savePreferences(formDataFrom({
        ui_mode: nextMode,
        wallpaper_theme: SERVER_SETTINGS.wallpaper_theme || 'white'
      }));
    });
  }

  function bindSettingsWallpaperButtons(scope) {
    scope.querySelectorAll('[data-wall-theme]').forEach(function (btn) {
      btn.addEventListener('click', function () { saveWallpaperTheme(scope, btn.dataset.wallTheme || 'white'); });
    });
  }

  function bindSettingsWallpaperUpload(scope) {
    const upload = scope.querySelector('#mini-wallpaper-upload');
    if (!upload) return;
    upload.addEventListener('change', function () {
      const file = upload.files && upload.files[0];
      if (!file) return;
      if (!/^image\/jpe?g$/i.test(file.type)) { upload.value = ''; return; }
      apiPostFields('upload_wallpaper', { wallpaper: file }).then(function (data) {
        upload.value = '';
        if (!(data && data.ok)) return;
        applyServerSettings(data.settings, data.wallpaper_url || null);
        syncWallpaperUi(scope);
      });
    });
  }

  function bindSettingsPasswordForm(scope) {
    const saveBtn = scope.querySelector('[data-account-save]');
    if (!saveBtn) return;
    saveBtn.addEventListener('click', function () {
      const pass1 = scope.querySelector('#mini-settings-pass1');
      const pass2 = scope.querySelector('#mini-settings-pass2');
      const value1 = pass1 ? pass1.value.trim() : '';
      const value2 = pass2 ? pass2.value.trim() : '';
      if (value1.length < 4) return;
      apiPostFields('change_password', {
        password: value1,
        confirm: value2
      }).then(function (data) {
        if (!(data && data.ok)) return;
        if (pass1) pass1.value = '';
        if (pass2) pass2.value = '';
      });
    });
  }

  function bindSettingsLogout(scope) {
    const logoutBtn = scope.querySelector('[data-account-logout]');
    if (!logoutBtn) return;
    logoutBtn.addEventListener('click', function () { window.location.href = './?logout=1'; });
  }



  function openEntry(entry) {
    if (!entry) return;
    clearActiveDesktopIcons();
    if (entry.type === 'folder') return openMiniApp('explorer', { currentPath: entry.path || '' });
    if (entry.type === 'image') return openMiniApp('image', { filePath: entry.path || '' });
    openMiniApp('notes', { filePath: entry.path || 'notlar.txt' });
  }

  function buildEntryMenuActions(entry, refreshWinId) {
    return [
      { label: entry && entry.type === 'folder' ? 'Ac' : 'Dosyayi Ac', run: function () { openEntry(entry); } },
      { label: 'Yeniden Adlandir', run: function () { promptRenameEntry(entry, refreshWinId); } },
      { label: 'Çöp Kutusuna Taşı', run: function () { trashEntry(entry.path, refreshWinId); } }
    ];
  }

  function bindFolderDropTarget(node, destinationPath, refreshWinId) {
    node.addEventListener('dragover', function (event) {
      if (!dragState && !isExternalFileDrag(event)) return;
      event.preventDefault();
      node.classList.add('is-drop-target');
    });
    node.addEventListener('dragleave', function () {
      node.classList.remove('is-drop-target');
    });
    node.addEventListener('drop', function (event) {
      event.preventDefault();
      node.classList.remove('is-drop-target');
      handleDropOnPath(destinationPath, refreshWinId, event);
    });
  }

  function bindFileDragSource(node, sourcePath, sourceWinId, sourceType) {
    if (!sourcePath) return;
    node.addEventListener('dragstart', function (event) {
      dragState = { sourcePath: sourcePath, sourceWinId: sourceWinId || '', sourceType: sourceType || 'text' };
      node.classList.add('is-dragging');
      if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', sourcePath);
      }
    });
    node.addEventListener('dragend', function () {
      node.classList.remove('is-dragging');
      clearDropTargets();
      dragState = null;
    });
  }

  function promptCreateEntry(action, parentPath, promptText, defaultName, onSuccess) {
    const name = window.prompt(promptText, defaultName);
    if (!name) return;
    apiPostFields(action, {
      parent: parentPath || '',
      name: name
    }).then(function (data) {
      if (!(data && data.ok)) return;
      refreshFilesystemViews('');
      if (onSuccess) onSuccess(data.entry);
    });
  }

  function buildBlankAreaActions(path, refreshAction) {
    return [
      { label: 'Yeni Klasör', run: function () { promptCreateFolder(path || ''); } },
      { label: 'Not Defteri', run: function () { promptCreateNote(path || ''); } },
      { label: 'Dosya Yükle', run: function () { triggerUpload(path || ''); } },
      { label: 'Yenile', run: refreshAction }
    ];
  }

  function bindDesktopEntryNode(node, entry) {
    const layoutKey = desktopLayoutKeyForEntry(entry.path || '');
    node.addEventListener('click', function () {
      if (node.dataset.dragMoved === '1') return;
      openEntry(entry);
    });
    node.addEventListener('contextmenu', function (event) {
      event.preventDefault();
      showContextMenu(event.clientX, event.clientY, buildEntryMenuActions(entry, ''));
    });
    bindDesktopIconMove(node, layoutKey);
    if (entry.type === 'folder') bindFolderDropTarget(node, entry.path, '');
  }

  function createDesktopEntryNode(entry, index) {
    const button = document.createElement('button');
    button.className = 'icon';
    button.type = 'button';
    button.dataset.entryPath = entry.path || '';
    button.dataset.entryType = entry.type || 'text';
    button.dataset.layoutKey = desktopLayoutKeyForEntry(entry.path || '');
    button.innerHTML =
      '<span class="glyph" aria-hidden="true">' + iconForType(entry.type) + '</span>' +
      '<span class="label">' + escapeHtml(entry.name) + '</span>';
    bindDesktopEntryNode(button, entry);
    applyDesktopIconPosition(button, button.dataset.layoutKey, index);
    return button;
  }

  function renderDesktopEntries() {
    const host = getDesktopIconsEl();
    if (!host) return;
    host.querySelectorAll('[data-entry-path]').forEach(function (item) { item.remove(); });
    apiPostFields('list_files', { path: '' }).then(function (data) {
      if (!(data && data.ok)) return;
      (data.entries || []).forEach(function (entry) {
        host.appendChild(createDesktopEntryNode(entry, host.querySelectorAll('.icon').length - 1));
      });
    });
  }

  function refreshFilesystemViews(refreshWinId) {
    refreshExplorerWindows();
    renderDesktopEntries();
    if (refreshWinId) refreshWindow(refreshWinId);
  }

  function promptRenameEntry(entry, refreshWinId) {
    if (!entry || !entry.path) return;
    const currentName = basename(entry.path);
    const nextName = window.prompt('Yeni ad', currentName);
    if (!nextName) return;
    refreshFileAction('rename_entry', {
      source: entry.path,
      new_name: nextName
    }, refreshWinId);
  }

  function renderExplorerRows(path, rows) {
    const normalized = normalizePath(path);
    const html = [];
    if (normalized !== '' && normalized !== '.trash') {
      const parent = normalized.includes('/') ? normalized.split('/').slice(0, -1).join('/') : '';
      html.push('<button class="row" type="button" data-entry-type="folder" data-entry-path="' + escapeHtml(parent) + '"><div class="mini">↩</div><div class="name">..</div><div class="meta">Üst klasör</div></button>');
    }
    if (!rows.length) {
      html.push(emptyPaneHtml('Bu klasör boş', 'Kullanıcı dosyaları bu alanda görünecek.'));
      return html.join('');
    }
    rows.forEach(function (row) {
      html.push('<button class="row" type="button" draggable="true" data-entry-type="' + escapeHtml(row.type) + '" data-entry-path="' + escapeHtml(row.path) + '"><div class="mini">' + iconForType(row.type) + '</div><div class="name">' + escapeHtml(row.name) + '</div><div class="meta">' + escapeHtml(row.meta) + '</div></button>');
    });
    return html.join('');
  }

  function loadExplorer(record, path) {
    const parts = getWindowParts(record.win);
    parts.list.innerHTML = emptyPaneHtml('Yükleniyor', 'Klasör içeriği getiriliyor.');
    apiPostFields('list_files', { path: path || '' }).then(function (data) {
      if (!(data && data.ok)) {
        parts.list.innerHTML = emptyPaneHtml('Klasör açılamadı', (data && data.error) || 'Bilinmeyen hata.');
        return;
      }
      record.state.currentPath = data.path || '';
      setWindowTitle(record, record.app === 'trash' ? ICONS.trash : ICONS.explorer, record.app === 'trash' ? 'Çöp Kutusu' : (record.state.currentPath || 'Masaüstüm'));
      parts.list.innerHTML = renderExplorerRows(record.state.currentPath, data.entries || []);
      bindExplorerRows(record);
      bindExplorerDrop(record);
      bindExplorerContext(record);
    });
  }

  function loadNote(record, path) {
    const parts = getWindowParts(record.win);
    const normalizedPath = path || 'notlar.txt';
    parts.list.innerHTML = noteEditorHtml();
    apiPostFields('read_text', { path: normalizedPath }).then(function (data) {
      const editor = record.win.querySelector('[data-role="note-editor"]');
      if (!editor) return;
      if (!(data && data.ok)) {
        editor.value = '';
        record.state.filePath = normalizedPath;
        record.state.fileName = basename(normalizedPath);
        setWindowTitle(record, ICONS.notes, record.state.fileName);
        return;
      }
      record.state.filePath = data.file.path;
      record.state.fileName = data.file.name;
      editor.value = data.file.content || '';
      setWindowTitle(record, ICONS.notes, record.state.fileName);
    });
  }

  function loadImage(record, path) {
    const parts = getWindowParts(record.win);
    const normalizedPath = path || '';
    const image = record.win.querySelector('[data-role="image-view"]');
    const empty = record.win.querySelector('[data-role="image-empty"]');
    if (!image || !empty) {
      parts.list.innerHTML = emptyPaneHtml('Görsel açılamadı', 'Görüntü alanı bulunamadı.');
      return;
    }
    if (!normalizedPath) {
      image.classList.add('hidden');
      empty.classList.remove('hidden');
      empty.textContent = 'Görsel yolu bulunamadı.';
      return;
    }
    record.state.filePath = normalizedPath;
    record.state.fileName = basename(normalizedPath);
    setWindowTitle(record, ICONS.image, record.state.fileName);
    image.classList.add('hidden');
    empty.classList.remove('hidden');
    empty.textContent = 'Görsel yükleniyor.';
    image.alt = record.state.fileName;
    image.onerror = function () {
      image.classList.add('hidden');
      empty.classList.remove('hidden');
      empty.textContent = 'Görsel açılamadı.';
    };
    image.onload = function () {
      image.classList.remove('hidden');
      empty.classList.add('hidden');
    };
    image.src = imageStreamUrl(normalizedPath);
  }

  function bindExplorerRows(record) {
    record.win.querySelectorAll('[data-entry-path]').forEach(function (item) {
      const type = item.dataset.entryType || 'text';
      const path = item.dataset.entryPath || '';

      const entry = { path: path, type: type };

      item.addEventListener('click', function () {
        if (type === 'folder') { loadExplorer(record, path); return; }
        openEntry(entry);
      });

      item.addEventListener('contextmenu', function (event) {
        event.preventDefault();
        showContextMenu(event.clientX, event.clientY, buildEntryMenuActions(entry, record.id));
      });

      bindFileDragSource(item, path, record.id, type);
      if (type === 'folder') bindFolderDropTarget(item, path, record.id);
    });
  }

  function bindExplorerDrop(record) {
    const list = record.win.querySelector('[data-role="list"]');
    if (!list) return;
    list.addEventListener('dragover', function (event) {
      if (!dragState && !isExternalFileDrag(event)) return;
      event.preventDefault();
      list.classList.add('is-drop-target');
    });
    list.addEventListener('dragleave', function () { list.classList.remove('is-drop-target'); });
    list.addEventListener('drop', function (event) {
      event.preventDefault();
      list.classList.remove('is-drop-target');
      handleDropOnPath(record.state.currentPath || '', record.id, event);
    });
  }

  function bindExplorerContext(record) {
    const list = record.win.querySelector('[data-role="list"]');
    if (!list) return;
    list.addEventListener('contextmenu', function (event) {
      if (event.target.closest('[data-entry-path]')) return;
      event.preventDefault();
      showContextMenu(event.clientX, event.clientY, buildBlankAreaActions(record.state.currentPath || '', function () { refreshWindow(record.id); }));
    });
  }

  function moveEntry(sourcePath, destination, refreshWinId) { return refreshFileAction('move_entry', { source: sourcePath, destination: destination || '' }, refreshWinId); }
  function trashEntry(sourcePath, refreshWinId) { return refreshFileAction('trash_entry', { source: sourcePath }, refreshWinId); }

  function refreshFileAction(action, fields, refreshWinId) {
    return apiPostFields(action, fields).then(function (data) {
      if (!(data && data.ok)) return null;
      refreshFilesystemViews(refreshWinId);
      return data;
    });
  }

  function promptCreateFolder(parentPath) { promptCreateEntry('create_folder', parentPath, 'Klasör adı', 'Yeni Klasör'); }
  function promptCreateNote(parentPath) { promptCreateEntry('create_note', parentPath, 'Not dosya adi', 'Yeni Not.txt', function (entry) { openMiniApp('notes', { filePath: entry.path }); }); }

  function triggerUpload(destination) {
    const picker = getUploadPicker();
    if (!picker) return;
    picker.value = '';
    picker.dataset.destination = destination || '';
    picker.click();
  }

  function finishUpload(error, refreshWinId) {
    uploadController = null;
    if (error) {
      showTimedUploadStatus(error.name === 'AbortError' ? 'Yükleme iptal edildi.' : 'Yükleme başarısız oldu.', false, 1800);
      return;
    }
    showTimedUploadStatus('Yükleme tamamlandı.', false, 1200);
    refreshFilesystemViews(refreshWinId || '');
  }

  function bindUploadPicker() {
    const picker = getUploadPicker();
    if (!picker) return;
    picker.addEventListener('change', function () {
      const file = picker.files && picker.files[0];
      const destination = picker.dataset.destination || '';
      if (!file) return;
      uploadController = new AbortController();
      setUploadStatus('Dosya yukleniyor: ' + file.name, true);
      apiPostFields('upload_file', {
        destination: destination,
        file: file
      }, { signal: uploadController.signal }).then(function (data) {
        picker.value = '';
        if (!(data && data.ok)) {
          finishUpload(new Error('upload_failed'));
          return;
        }
        finishUpload(null, '');
      }).catch(function (error) {
        picker.value = '';
        finishUpload(error || new Error('upload_failed'));
      });
    });
  }

  function uploadExternalFiles(files, destination, refreshWinId) {
    const list = Array.from(files || []);
    if (!list.length) return;
    uploadController = new AbortController();
    setUploadStatus('Dosya yukleniyor...', true);
    let chain = Promise.resolve();
    list.forEach(function (file, index) {
      chain = chain.then(function () {
        setUploadStatus('Dosya yukleniyor (' + (index + 1) + '/' + list.length + '): ' + file.name, true);
        return apiPostFields('upload_file', {
          destination: destination || '',
          file: file
        }, { signal: uploadController.signal });
      });
    });
    chain.then(function () {
      finishUpload(null, refreshWinId);
    }).catch(function (error) {
      finishUpload(error || new Error('upload_failed'));
    });
  }

  function handleDropOnPath(destination, refreshWinId, event) {
    clearDropTargets();
    if (isExternalFileDrag(event)) return uploadExternalFiles(event.dataTransfer.files, destination, refreshWinId);
    if (!dragState || !dragState.sourcePath) return;
    if (dragState.sourcePath === destination) return;
    moveEntry(dragState.sourcePath, destination || '', refreshWinId);
    dragState = null;
  }

  function bindRootDropSurface(node, getBlockedTarget) {
    if (!node) return;
    node.addEventListener('dragover', function (event) {
      if (!dragState && !isExternalFileDrag(event)) return;
      if (getBlockedTarget && getBlockedTarget(event)) return;
      event.preventDefault();
      getDesktopEl().classList.add('is-drop-target');
    });
    node.addEventListener('drop', function (event) {
      if (getBlockedTarget && getBlockedTarget(event)) return;
      event.preventDefault();
      getDesktopEl().classList.remove('is-drop-target');
      handleDropOnPath('', '', event);
    });
  }

  function bindDesktopContext() {
    const desktop = getDesktopEl();
    const icons = getDesktopIconsEl();
    if (!desktop) return;
    desktop.addEventListener('contextmenu', function (event) {
      if (event.target.closest('.window') || event.target.closest('#desktop-icons')) return;
      event.preventDefault();
      showContextMenu(event.clientX, event.clientY, buildBlankAreaActions('', function () { refreshFilesystemViews(''); }));
    });
    desktop.addEventListener('dragleave', function (event) {
      if (event.target === desktop) desktop.classList.remove('is-drop-target');
    });
    bindRootDropSurface(desktop, function (event) { return event.target.closest('.window'); });
    if (icons) bindRootDropSurface(icons, function (event) { return event.target.closest('[data-entry-type="folder"]'); });
  }



  function cancelActiveUpload() { if (uploadController) { uploadController.abort(); uploadController = null; } setUploadStatus('', false); }

  function hideContextMenu() {
    const menu = getContextMenuEl();
    if (!menu) return;
    menu.classList.add('hidden');
    menu.innerHTML = '';
  }

  function showContextMenu(x, y, actions) {
    const menu = getContextMenuEl();
    if (!menu || !actions.length) return;
    menu.innerHTML = actions.map(function (action, index) {
      return '<button class="mini-context-item" type="button" data-context-index="' + index + '">' + escapeHtml(action.label) + '</button>';
    }).join('');
    menu.classList.remove('hidden');
    menu.style.left = x + 'px';
    menu.style.top = y + 'px';
    menu.querySelectorAll('[data-context-index]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const action = actions[Number(btn.dataset.contextIndex)];
        hideContextMenu();
        if (action) action.run();
      });
    });
  }

  function clampWindowPosition(left, top, win) {
    const margin = 12;
    const maxLeft = Math.max(margin, window.innerWidth - win.offsetWidth - margin);
    const maxTop = Math.max(margin, window.innerHeight - win.offsetHeight - 96);
    return { left: Math.min(Math.max(margin, left), maxLeft), top: Math.min(Math.max(margin, top), maxTop) };
  }

  function centerWindow(win, index) {
    if (!win || win.classList.contains('maximized')) return;
    const cascade = Math.min(index * 24, 120);
    const left = Math.round((window.innerWidth - win.offsetWidth) / 2 + cascade);
    const top = Math.round((window.innerHeight - win.offsetHeight) / 2 - 24 + cascade);
    const pos = clampWindowPosition(left, top, win);
    win.style.left = pos.left + 'px';
    win.style.top = pos.top + 'px';
  }

  function setActiveDesktopIcon(app) {
    document.querySelectorAll('#desktop-icons .icon').forEach(function (item) {
      item.classList.toggle('selected', item.dataset.app === app);
    });
  }

  function focusWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    windows.forEach(function (item, id) { item.win.classList.toggle('active', id === winId); });
    zCounter += 1;
    record.win.style.zIndex = String(zCounter);
    renderDock();
  }

  const WINDOW_REFRESHERS = {
    explorer: function (record) {
      loadExplorer(record, record.state.currentPath || '');
    },
    trash: function (record) {
      loadExplorer(record, '.trash');
    },
    notes: function (record) {
      loadNote(record, record.state.filePath || 'notlar.txt');
    }
  };

  function refreshWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    const refresher = WINDOW_REFRESHERS[record.app];
    if (refresher) refresher(record);
  }

  function refreshExplorerWindows() { windows.forEach(function (record) { if (record.app === 'explorer' || record.app === 'trash') refreshWindow(record.id); }); }

  function closeWindow(winId) { const record = windows.get(winId); if (!record) return; record.win.remove(); windows.delete(winId); renderDock(); }
  function minimizeWindow(winId) { const record = windows.get(winId); if (!record) return; record.minimized = true; record.win.classList.add('is-minimized'); renderDock(); }

  function toggleMaximizeWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    record.win.classList.toggle('maximized');
    focusWindow(winId);
  }

  function restoreWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    record.minimized = false;
    record.win.classList.remove('hidden', 'is-minimized');
    focusWindow(winId);
  }

  function dockTitleForRecord(record) {
    if (record.app === 'notes') return record.state.fileName || 'notlar.txt';
    if (record.app === 'image') return record.state.fileName || 'Görsel';
    if (record.app === 'explorer') return record.state.currentPath || 'Masaüstüm';
    if (record.app === 'trash') return 'Çöp Kutusu';
    return LABELS[record.app] || 'Pencere';
  }

  function renderDock() {
    const host = getEl('taskbar-windows');
    if (!host) return;
    const items = Array.from(windows.values());
    host.innerHTML = items.map(function (record) {
      const icon = (APP_VIEWS[record.app] && APP_VIEWS[record.app].icon) || ICONS.text;
      const title = escapeHtml(dockTitleForRecord(record));
      const classes = ['taskbar-win-btn'];
      if (record.win.classList.contains('active')) classes.push('active');
      if (record.minimized) classes.push('minimized');
      return '<button class="' + classes.join(' ') + '" type="button" data-win-id="' + escapeHtml(record.id) + '" title="' + title + '">' +
        '<span class="taskbar-win-icon" aria-hidden="true">' + icon + '</span>' +
        '<span class="taskbar-win-text">' + title + '</span>' +
      '</button>';
    }).join('');
    host.querySelectorAll('[data-win-id]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const record = windows.get(btn.dataset.winId || '');
        if (!record) return;
        if (record.minimized) {
          restoreWindow(record.id);
          return;
        }
        focusWindow(record.id);
      });
    });
    setTaskbarVisible(items.length > 0);
  }

  function bindGlobalUi() {
    document.addEventListener('click', function (event) { if (!event.target.closest('#mini-context-menu')) hideContextMenu(); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape') hideContextMenu(); });
    window.addEventListener('resize', hideContextMenu);
    const cancel = getUploadCancelEl();
    if (cancel) cancel.addEventListener('click', cancelActiveUpload);
  }

  function bindNoteSave(record) {
    const parts = getWindowParts(record.win);
    if (!parts.saveBtn) return;
    parts.saveBtn.classList.toggle('hidden', record.app !== 'notes');
    parts.saveBtn.onclick = null;
    if (record.app !== 'notes') return;
    parts.saveBtn.onclick = function () {
      const editor = record.win.querySelector('[data-role="note-editor"]');
      const content = editor ? editor.value : '';
      apiPostFields('save_text', {
        path: record.state.filePath || 'notlar.txt',
        content: content
      }).then(function (data) {
        if (!(data && data.ok)) return;
        record.state.filePath = data.file.path;
        record.state.fileName = data.file.name;
        setWindowTitle(record, ICONS.notes, record.state.fileName);
        refreshExplorerWindows();
      });
    };
  }

  function bindSettingsActions(record) {
    if (record.app !== 'settings') return;
    const scope = record.win;
    syncWallpaperSelection(scope);
    [bindSettingsModeToggle, bindSettingsWallpaperButtons, bindSettingsWallpaperUpload, bindSettingsPasswordForm, bindSettingsLogout].forEach(function (fn) { fn(scope); });
  }

  function renderExplorerWindow(record, path, loadingTitle, loadingCopy) {
    const parts = getWindowParts(record.win);
    parts.list.innerHTML = emptyPaneHtml(loadingTitle, loadingCopy);
    bindNoteSave(record);
    loadExplorer(record, path);
  }

  function renderNotesWindow(record) { const parts = getWindowParts(record.win); parts.list.innerHTML = noteEditorHtml(); bindNoteSave(record); loadNote(record, record.state.filePath || 'notlar.txt'); }

  function renderImageWindow(record, view) { const parts = getWindowParts(record.win); parts.list.innerHTML = view.html || ''; bindNoteSave(record); loadImage(record, record.state.filePath || ''); }

  function renderSettingsWindow(record) { const parts = getWindowParts(record.win); parts.list.innerHTML = templateHtml('mini-settings-template'); bindNoteSave(record); bindSettingsActions(record); }

  function renderFallbackWindow(record, view) { const parts = getWindowParts(record.win); parts.list.innerHTML = view.html || emptyPaneHtml('Hazır', 'İçerik yok.'); bindNoteSave(record); }

  const WINDOW_RENDERERS = {
    explorer: function (record) {
      renderExplorerWindow(record, record.state.currentPath || '', 'Hazırlanıyor', 'Kullanıcı klasörleri yükleniyor.');
    },
    trash: function (record) {
      renderExplorerWindow(record, '.trash', 'Hazırlanıyor', 'Çöp Kutusu yükleniyor.');
    },
    notes: function (record) {
      renderNotesWindow(record);
    },
    image: function (record, view) {
      renderImageWindow(record, view);
    },
    settings: function (record) {
      renderSettingsWindow(record);
    }
  };

  function renderWindowContent(record, app) {
    const view = APP_VIEWS[app] || APP_VIEWS.explorer;
    record.app = app;
    setWindowTitle(record, view.icon, view.title);
    const renderer = WINDOW_RENDERERS[app];
    if (renderer) return renderer(record, view);
    renderFallbackWindow(record, view);
  }

  function bindWindowShell(record) {
    const bar = record.win.querySelector('.titlebar');
    record.win.addEventListener('pointerdown', function () { focusWindow(record.id); });
    [['minimize', minimizeWindow], ['maximize', toggleMaximizeWindow], ['close', closeWindow]].forEach(function (entry) {
      const button = record.win.querySelector('[data-action="' + entry[0] + '"]');
      if (!button) return;
      button.addEventListener('click', function () {
        entry[1](record.id);
      });
    });
    if (bar) {
      bar.addEventListener('pointerdown', function (event) {
        if (event.button !== 0) return;
        if (event.target.closest('.titlebar-actions')) return;
        if (record.win.classList.contains('maximized')) return;
        const rect = record.win.getBoundingClientRect();
        dragState = { windowDrag: true, winId: record.id, offsetX: event.clientX - rect.left, offsetY: event.clientY - rect.top };
        focusWindow(record.id);
        document.addEventListener('pointermove', onWindowDragMove);
        document.addEventListener('pointerup', stopWindowDrag);
      });
    }
  }

  function onWindowDragMove(event) {
    if (!dragState || !dragState.windowDrag) return;
    const record = windows.get(dragState.winId);
    if (!record) return;
    const nextLeft = event.clientX - dragState.offsetX;
    const nextTop = event.clientY - dragState.offsetY;
    const pos = clampWindowPosition(nextLeft, nextTop, record.win);
    record.win.style.left = pos.left + 'px';
    record.win.style.top = pos.top + 'px';
  }

  function stopWindowDrag() { if (!dragState || !dragState.windowDrag) return; dragState = null; document.removeEventListener('pointermove', onWindowDragMove); document.removeEventListener('pointerup', stopWindowDrag); }

  function createWindowRecord(app, win, options) {
    return {
      id: 'mini-win-' + nextWindowId++,
      app: app,
      minimized: false,
      win: win,
      state: Object.assign({
        currentPath: '',
        filePath: 'notlar.txt',
        fileName: 'notlar.txt'
      }, options || {})
    };
  }

  function openMiniApp(app, options) {
    const tpl = getEl('window-template');
    const desktop = getDesktopEl();
    if (!tpl || !desktop) return;
    const fragment = tpl.content.cloneNode(true);
    const win = fragment.firstElementChild;
    const record = createWindowRecord(app, win, options);
    win.dataset.winId = record.id;
    desktop.appendChild(win);
    windows.set(record.id, record);
    bindWindowShell(record);
    renderWindowContent(record, app);
    win.classList.remove('hidden');
    centerWindow(win, windows.size - 1);
    focusWindow(record.id);
    setActiveDesktopIcon(app);
    renderDock();
  }

  function bindOpeners() {
    document.querySelectorAll('#desktop-icons [data-app]').forEach(function (item, index) {
      const app = item.dataset.app || 'explorer';
      const layoutKey = desktopLayoutKeyForStatic(app);
      item.dataset.layoutKey = layoutKey;
      bindDesktopIconMove(item, layoutKey);
      applyDesktopIconPosition(item, layoutKey, index);
      item.addEventListener('click', function () {
        if (item.dataset.dragMoved === '1') return;
        openMiniApp(item.dataset.app || 'explorer');
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    const theme = SERVER_SETTINGS.wallpaper_theme || 'white';
    const custom = SERVER_SETTINGS.use_custom_wallpaper ? (SESSION.wallpaper_url || '') : '';
    const uiMode = SERVER_SETTINGS.ui_mode || 'light';
    applyUiMode(uiMode);
    applyWallpaperTheme(theme, custom);
    bindOpeners();
    bindUploadPicker();
    bindDesktopContext();
    bindGlobalUi();
    renderDesktopEntries();
    renderDock();
  });
</script>
    </head>
    <body class="mini-shell mini-login-shell mini-booting" data-page="login" data-setup-mode="<?= $isSetup ? '1' : '0' ?>">
      <div class="mini-backdrop mini-backdrop-login"></div>
      <div class="mini-emoji-field" id="mini-emoji-field" aria-hidden="true"></div>
      <div class="mini-loader" aria-hidden="true">
        <div class="mini-loader-spinner">
          <span></span><span></span><span></span><span></span><span></span><span></span>
          <span></span><span></span><span></span><span></span><span></span><span></span>
        </div>
      </div>

      <main class="mini-login-stage">
        <div class="mini-login-stack">
          <div class="mini-login-brand-outside">NanoMage</div>
          <section class="mini-login-card mini-login-card-macos">
            <div class="mini-login-windowbar">
              <div class="mini-login-pathbar"><?= $isSetup ? 'İlk Kurulum' : 'Lütfen Giriş Yapın.' ?></div>
              <div class="mini-window-dots">
                <span></span><span></span><span></span>
              </div>
            </div>

            <div class="mini-login-body mini-login-body-macos">
              <form class="mini-form" id="mini-login-form" method="post" action="./" novalidate>
                <div class="mini-login-fields mini-login-fields-full">
                  <div class="mini-login-error<?= $error === '' ? ' hidden' : '' ?>" id="mini-login-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>

                  <div class="mini-input-block">
                    <label class="mini-label" for="mini-username">Kullanıcı Adı:</label>
                    <input id="mini-username" class="mini-input" name="username" type="text" value="<?= htmlspecialchars($usernameValue, ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars($usernamePlaceholder, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" required />
                  </div>

                  <div class="mini-input-block">
                    <label class="mini-label" for="mini-password">Şifre:</label>
                    <input id="mini-password" class="mini-input" name="password" type="password" placeholder="************" autocomplete="current-password" required />
                  </div>

                  <div class="mini-login-actions mini-login-actions-bottom">
                    <button class="mini-primary-btn mini-login-submit" id="mini-login-submit" type="submit"><?= $submitLabel ?></button>
                  </div>
                </div>
              </form>
            </div>
          </section>
        </div>
      </main>
    </body>
    </html>
    <?php
    exit;
}

if (!$enterDesktop || empty($_SESSION['mini_desktop_grant'])) {
    mini_logout_user();
    header('Location: ./', true, 302);
    exit;
}

unset($_SESSION['mini_desktop_grant']);

$currentUser = mini_current_user() ?: 'user';
$settings = mini_read_settings($currentUser);
$sessionPayload = [
    'user' => $currentUser,
    'settings' => $settings,
    'wallpaper_url' => mini_wallpaper_url($currentUser, $settings),
];
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>NanoMage Mini - Masaüstü</title>
  <style>
:root {
  --mini-bg: #f1efe8;
  --mini-ink: #1c2230;
  --mini-muted: rgba(28, 34, 48, 0.68);
  --mini-line: rgba(28, 34, 48, 0.12);
  --mini-panel: rgba(255, 252, 246, 0.88);
  --mini-panel-strong: rgba(255, 252, 246, 0.96);
  --mini-accent: #2f5f8a;
  --mini-accent-soft: #dce8f3;
  --mini-shadow: 0 24px 80px rgba(17, 24, 39, 0.14);
  --mini-radius: 22px;
  --mini-radius-sm: 14px;
  --mini-font-ui: "Segoe UI", "Trebuchet MS", sans-serif;
  --mini-font-display: "Georgia", "Times New Roman", serif;
}

* {
  box-sizing: border-box;
}

html,
body {
  min-height: 100%;
  margin: 0;
}

body {
  font-family: var(--mini-font-ui);
  color: var(--mini-ink);
  background: var(--mini-bg);
}

button,
a,
input {
  font: inherit;
}

button {
  border: 0;
  background: none;
}

.mini-shell {
  position: relative;
  min-height: 100vh;
  overflow: hidden;
}

.mini-backdrop {
  position: fixed;
  inset: 0;
  pointer-events: none;
}

.mini-loader {
  position: fixed;
  inset: 0;
  z-index: 20;
  display: grid;
  place-items: center;
  background: transparent;
  opacity: 0;
  pointer-events: none;
  transition: opacity 220ms ease;
}

.mini-loader-spinner {
  position: relative;
  width: 42px;
  height: 42px;
}

.mini-loader-spinner span {
  position: absolute;
  left: 50%;
  top: 50%;
  width: 4px;
  height: 12px;
  margin-left: -2px;
  margin-top: -18px;
  border-radius: 999px;
  background: rgba(17, 24, 39, 0.72);
  transform-origin: 50% 18px;
  animation: mini-loader-spin 1s linear infinite;
}

.mini-loader-spinner span:nth-child(1) { transform: rotate(0deg); animation-delay: -0.916s; }
.mini-loader-spinner span:nth-child(2) { transform: rotate(30deg); animation-delay: -0.833s; }
.mini-loader-spinner span:nth-child(3) { transform: rotate(60deg); animation-delay: -0.75s; }
.mini-loader-spinner span:nth-child(4) { transform: rotate(90deg); animation-delay: -0.666s; }
.mini-loader-spinner span:nth-child(5) { transform: rotate(120deg); animation-delay: -0.583s; }
.mini-loader-spinner span:nth-child(6) { transform: rotate(150deg); animation-delay: -0.5s; }
.mini-loader-spinner span:nth-child(7) { transform: rotate(180deg); animation-delay: -0.416s; }
.mini-loader-spinner span:nth-child(8) { transform: rotate(210deg); animation-delay: -0.333s; }
.mini-loader-spinner span:nth-child(9) { transform: rotate(240deg); animation-delay: -0.25s; }
.mini-loader-spinner span:nth-child(10) { transform: rotate(270deg); animation-delay: -0.166s; }
.mini-loader-spinner span:nth-child(11) { transform: rotate(300deg); animation-delay: -0.083s; }
.mini-loader-spinner span:nth-child(12) { transform: rotate(330deg); animation-delay: 0s; }

body.mini-booting .mini-loader {
  opacity: 1;
}

@keyframes mini-loader-spin {
  0%,
  39%,
  100% {
    opacity: 0.16;
  }

  40% {
    opacity: 1;
  }
}


.mini-backdrop-login {
  background:
    radial-gradient(circle at top left, rgba(66, 119, 166, 0.22), transparent 32%),
    radial-gradient(circle at bottom right, rgba(175, 195, 214, 0.32), transparent 30%),
    linear-gradient(135deg, #f4f1e7 0%, #ebe6d8 46%, #d8e1e8 100%);
}

.mini-emoji-field {
  position: fixed;
  inset: 0;
  z-index: 0;
  pointer-events: none;
  opacity: 0.74;
}

.mini-emoji {
  position: absolute;
  display: grid;
  place-items: center;
  width: 88px;
  height: 88px;
  margin-left: -44px;
  margin-top: -44px;
  font-size: 58px;
  filter: drop-shadow(0 8px 18px rgba(17, 24, 39, 0.08));
}

.mini-emoji-inner {
  width: 72px;
  height: 72px;
  margin-left: -36px;
  margin-top: -36px;
  font-size: 48px;
}

body.mini-booting .mini-login-brand-outside,
body.mini-booting .mini-login-card-macos {
  opacity: 0;
  animation: none;
  transform: none;
}

.mini-login-stage {
  position: relative;
  z-index: 1;
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 48px;
}

.mini-login-stack {
  position: relative;
  width: min(500px, calc(100vw - 48px));
}

.mini-login-brand-outside {
  margin-bottom: 14px;
  padding-left: 2px;
  text-align: left;
  font-size: 40px;
  line-height: 1;
  font-weight: 700;
  letter-spacing: -0.03em;
  font-family: var(--mini-font-display);
  color: var(--mini-ink);
  opacity: 0;
  animation: mini-brand-fade-in 520ms ease-out 140ms forwards;
}

.mini-login-card {
  position: relative;
  z-index: 1;
  width: 100%;
  border-radius: 8px;
  background: #ffffff;
  border: 1px solid #d1d5db;
  box-shadow: 0 12px 38px rgba(15, 23, 42, 0.22);
}

.mini-login-card-macos {
  min-height: 320px;
  display: grid;
  grid-template-rows: auto auto 1fr;
  opacity: 0;
  transform: translateY(96px) scale(0.96);
  animation: mini-login-window-pop 780ms cubic-bezier(.2,.9,.25,1) 40ms forwards;
}

.mini-login-windowbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 12px 18px 10px;
  border-bottom: 1px solid #e5e7eb;
}

.mini-login-pathbar {
  flex: 1 1 auto;
  min-width: 0;
  padding: 8px 10px;
  border: 1px solid #d7dde7;
  border-radius: 10px;
  background: #f8fafc;
  color: #1f2937;
  font-size: 12px;
  line-height: 1.1;
  font-weight: 600;
}

.mini-window-dots {
  display: flex;
  gap: 8px;
}

.mini-window-dots span {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  box-shadow: inset 0 0 0 1px rgba(17, 24, 39, 0.1);
}

.mini-window-dots span:nth-child(1) { background: #ef6b5d; }
.mini-window-dots span:nth-child(2) { background: #f0bc4e; }
.mini-window-dots span:nth-child(3) { background: #61c454; }

.mini-login-body {
  display: grid;
  gap: 20px;
  padding: 24px;
}

.mini-login-body-macos {
  padding: 22px 24px 20px;
}

.mini-form {
  display: grid;
  gap: 12px;
  height: 100%;
}

.mini-login-fields {
  display: grid;
  align-content: start;
  gap: 18px;
}

.mini-login-fields-full {
  width: min(100%, 300px);
  margin: 0 auto;
  grid-template-rows: auto auto auto;
}

.mini-login-helper {
  padding: 0 0 2px;
  color: var(--mini-muted);
  font-size: 12px;
  line-height: 1.45;
}

.hidden {
  display: none !important;
}

body.mini-login-transitioning .mini-login-stack {
  opacity: 0;
  transform: scale(0.985);
  transition: opacity 220ms ease, transform 220ms ease;
}

body.mini-login-transitioning .mini-login-card-macos,
body.mini-login-transitioning .mini-login-brand-outside {
  animation: none !important;
}

.mini-login-error {
  padding: 10px 12px;
  border: 1px solid #f3c7c3;
  background: #fff5f4;
  color: #8a2d25;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 700;
}

.mini-input-block {
  display: grid;
  gap: 6px;
}

.mini-label {
  font-size: 12px;
  font-weight: 700;
  color: var(--mini-muted);
}

.mini-input {
  min-height: 42px;
  padding: 0 12px;
  border-radius: 6px;
  border: 1px solid #d1d5db;
  background: #ffffff;
  color: var(--mini-ink);
  outline: none;
}

.mini-input:focus {
  border-color: rgba(47, 95, 138, 0.45);
  box-shadow: 0 0 0 4px rgba(47, 95, 138, 0.1);
}

.mini-login-actions {
  display: grid;
  gap: 12px;
}

.mini-login-actions-bottom {
  align-content: start;
  padding-top: 6px;
}

.mini-primary-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 44px;
  padding: 0 16px;
  border-radius: 14px;
  cursor: pointer;
  transition: transform 160ms ease, background-color 160ms ease, border-color 160ms ease;
  background: var(--mini-accent);
  color: white;
  text-decoration: none;
  box-shadow: 0 12px 24px rgba(47, 95, 138, 0.18);
}

.mini-primary-btn:hover {
  transform: translateY(-1px);
}

.mini-login-submit {
  width: 100%;
  min-height: 42px;
  border-radius: 6px;
}

@keyframes mini-login-window-pop {
  0% {
    opacity: 0;
    transform: translateY(96px) scale(0.96);
  }

  62% {
    opacity: 1;
    transform: translateY(-10px) scale(1);
  }

  100% {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes mini-brand-fade-in {
  0% { opacity: 0; }
  100% { opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
  .mini-login-brand-outside,
  .mini-login-card-macos {
    opacity: 1;
    transform: none;
    animation: none;
  }
}

@media (max-width: 980px) {
  .mini-login-stage {
    padding: 20px;
  }

  .mini-login-stack {
    width: min(420px, calc(100vw - 24px));
  }

  .mini-login-brand-outside {
    margin-bottom: 12px;
    font-size: 36px;
  }

  .mini-login-card-macos {
    min-height: auto;
  }

  .mini-emoji-field {
    opacity: 0.5;
  }

  .mini-emoji {
    width: 60px;
    height: 60px;
    margin-left: -30px;
    margin-top: -30px;
    font-size: 40px;
  }

  .mini-emoji-inner {
    width: 50px;
    height: 50px;
    margin-left: -25px;
    margin-top: -25px;
    font-size: 34px;
  }
}



.mini-desktop-shell {
  background: linear-gradient(180deg, #ffffff 0%, #f6f8fb 56%, #eef2f6 100%);
  color: #1c2230;
}

.mini-backdrop-desktop {
  background:
    radial-gradient(circle at top center, rgba(227, 234, 242, 0.72), transparent 32%),
    linear-gradient(180deg, #ffffff 0%, #f6f8fb 56%, #eef2f6 100%);
}

body.mini-booting #desktop-icons,
body.mini-booting .window,
body.mini-booting #taskbar {
  opacity: 0;
  animation: none;
  transform: none;
}

#desktop {
  position: relative;
  min-height: 100vh;
  background: transparent;
}

#desktop-icons {
  position: absolute;
  inset: 0;
  z-index: 2;
  pointer-events: none;
}

.icon {
  position: absolute;
  width: 108px;
  display: grid;
  place-items: center;
  gap: 6px;
  border-radius: 10px;
  padding: 8px;
  cursor: default;
  background: transparent;
  pointer-events: auto;
  touch-action: none;
  user-select: none;
}

.icon:hover,
.icon.selected {
  background: rgba(15, 23, 42, 0.06);
  outline: 1px solid rgba(15, 23, 42, 0.08);
}

.icon .glyph {
  width: 60px;
  height: 60px;
  border-radius: 0;
  display: grid;
  place-items: center;
  background: transparent;
  border: 0;
  box-shadow: none;
  font-size: 34px;
  line-height: 1;
  color: inherit;
}

.icon .label {
  font-size: 12px;
  text-align: center;
  line-height: 1.1;
  color: #253040;
  text-shadow: 0 1px 0 rgba(255, 255, 255, 0.75);
  max-width: 108px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.window {
  position: absolute;
  top: 24px;
  left: 80px;
  width: 900px;
  height: 560px;
  max-width: calc(100% - 160px);
  max-height: calc(100% - 160px);
  background: rgba(255, 255, 255, 0.96);
  border: 1px solid rgba(208, 216, 226, 0.96);
  border-radius: 14px;
  box-shadow: 0 24px 80px rgba(15, 23, 42, 0.14);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.window.maximized {
  left: 0 !important;
  top: 0 !important;
  width: 100% !important;
  height: 100% !important;
  max-width: 100% !important;
  max-height: 100% !important;
  border-radius: 0;
}

.window.hidden,
.window.is-minimized {
  display: none;
}

.titlebar {
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 10px 0 14px;
  background: rgba(255, 255, 255, 0.72);
  border-bottom: 1px solid rgba(208, 216, 226, 0.82);
  cursor: grab;
  user-select: none;
}

.titlebar .title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: rgba(28, 34, 48, 0.72);
  letter-spacing: 0.2px;
}

.title-ico {
  width: 18px;
  height: 18px;
  display: grid;
  place-items: center;
  font-size: 17px;
}

.titlebar-actions {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 2px 0;
}

.win-btn {
  width: 22px;
  height: 22px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.28);
  display: grid;
  place-items: center;
  padding: 0;
  font-size: 11px;
  font-weight: 700;
  line-height: 1;
  cursor: pointer;
}

.content {
  flex: 1;
  overflow: auto;
  background: rgba(248, 251, 255, 0.96);
}

.list {
  padding: 10px;
  min-height: 100%;
  box-sizing: border-box;
}

.row {
  display: grid;
  grid-template-columns: 40px 1fr 140px;
  gap: 10px;
  align-items: center;
  width: 100%;
  padding: 8px 10px;
  border-radius: 10px;
  border: 0;
  background: transparent;
  text-align: left;
  cursor: default;
}

.row:hover {
  background: rgba(15, 23, 42, 0.06);
}

.row .mini {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  color: #2f5f8a;
  font-size: 24px;
  line-height: 1;
}

.row .name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 13px;
  color: #111827;
}

.row .meta {
  color: rgba(55, 65, 81, 0.78);
  font-size: 12px;
  text-align: right;
}

#taskbar {
  position: absolute;
  left: 50%;
  bottom: 14px;
  transform: translateX(-50%);
  width: auto;
  max-width: calc(100vw - 22px);
  height: 76px;
  padding: 6px 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  border-radius: 20px;
  border: 1px solid rgba(204, 214, 226, 0.92);
  background: linear-gradient(180deg, rgba(244, 247, 251, 0.95) 0%, rgba(232, 237, 244, 0.98) 100%);
  box-shadow: 0 22px 70px rgba(15, 23, 42, 0.14);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  z-index: 5;
  min-width: 180px;
  opacity: 0;
  pointer-events: none;
  transform: translateX(-50%) translateY(22px);
  transition: opacity 180ms ease, transform 220ms ease;
}

.taskbar-windows {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-width: 0;
  min-height: 54px;
  padding: 0 2px;
  flex-wrap: wrap;
}

.taskbar-win-btn {
  width: auto;
  min-width: 54px;
  height: 54px;
  padding: 0 12px;
  border-radius: 16px;
  border: 1px solid rgba(203, 212, 224, 0.95);
  background: rgba(255, 255, 255, 0.86);
  color: #1c2230;
  display: grid;
  grid-auto-flow: column;
  place-items: center;
  gap: 8px;
  cursor: pointer;
  transition: transform 180ms ease, background 180ms ease;
}

.taskbar-win-btn:hover {
  background: rgba(255, 255, 255, 0.98);
  transform: translateY(-2px);
}

.taskbar-win-btn.active {
  border-color: rgba(36, 95, 190, 0.46);
  background: rgba(36, 95, 190, 0.12);
  box-shadow: inset 0 0 0 2px rgba(36, 95, 190, 0.18);
  transform: translateY(-2px);
}

.taskbar-win-icon {
  width: 40px;
  height: 40px;
  display: grid;
  place-items: center;
  font-size: 26px;
  line-height: 1;
}

.taskbar-win-text {
  max-width: 160px;
  font-size: 12px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.mini-pane {
  display: grid;
  gap: 14px;
  padding: 14px;
}

.mini-pane-title {
  font-size: 20px;
  font-weight: 700;
}

.mini-pane-copy {
  margin: 0;
  color: var(--mini-muted);
  line-height: 1.6;
}

.mini-image-pane {
  width: 100%;
  height: 100%;
  display: grid;
  place-items: center;
  background: #f8fbff;
}

.mini-image-view {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}

.mini-image-empty {
  color: var(--mini-muted);
  font-size: 14px;
}

@media (max-width: 980px) {
  #desktop-icons {
    left: 14px;
  }

  .window {
    left: 104px;
    width: calc(100% - 114px);
    height: calc(100% - 150px);
    max-width: none;
    max-height: none;
  }

  #taskbar {
    width: calc(100% - 24px);
  }
}
#taskbar.is-visible {
  opacity: 1;
  pointer-events: auto;
  transform: translateX(-50%) translateY(0);
}

.window.active {
  box-shadow: 0 28px 90px rgba(15, 23, 42, 0.18);
}

.window:not(.active) {
  box-shadow: 0 18px 54px rgba(15, 23, 42, 0.1);
}

.taskbar-win-btn.minimized {
  opacity: 0.58;
  transform: none;
}
.win-btn-min {
  background: rgba(255, 205, 96, 0.82);
  border-color: rgba(136, 98, 24, 0.52);
  color: rgba(0, 0, 0, 0.62);
}

.win-btn-max {
  background: rgba(115, 205, 108, 0.82);
  border-color: rgba(43, 110, 37, 0.52);
  color: rgba(0, 0, 0, 0.62);
}

.win-btn-close {
  background: rgba(255, 107, 107, 0.86);
  border-color: rgba(120, 29, 29, 0.56);
  color: rgba(0, 0, 0, 0.62);
}
.win-save-btn {
  min-height: 24px;
  padding: 0 10px;
  border-radius: 999px;
  border: 1px solid rgba(36, 95, 190, 0.28);
  background: rgba(36, 95, 190, 0.08);
  color: #214f79;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}

.win-save-btn:hover {
  background: rgba(36, 95, 190, 0.14);
}

.win-save-btn.hidden {
  display: none;
}

.mini-notepad {
  height: 100%;
  padding: 14px;
  background: rgba(248, 251, 255, 0.96);
}

.mini-notepad-editor {
  width: 100%;
  height: 100%;
  min-height: 300px;
  resize: none;
  border: 1px solid #d7dde7;
  border-radius: 12px;
  background: #ffffff;
  color: #1f2937;
  padding: 16px;
  font: 14px/1.6 "Segoe UI", "Trebuchet MS", sans-serif;
  outline: none;
}

.mini-notepad-editor:focus {
  border-color: rgba(47, 95, 138, 0.45);
  box-shadow: 0 0 0 4px rgba(47, 95, 138, 0.1);
}
body[data-wallpaper-theme="white"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top center, rgba(227, 234, 242, 0.72), transparent 32%),
    linear-gradient(180deg, #ffffff 0%, #f6f8fb 56%, #eef2f6 100%);
}

body[data-wallpaper-theme="sakura"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top left, rgba(255, 214, 230, 0.78), transparent 30%),
    linear-gradient(180deg, #fff7fb 0%, #fde7ef 52%, #f8d9e4 100%);
}

body[data-wallpaper-theme="nature"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top left, rgba(203, 237, 205, 0.76), transparent 28%),
    linear-gradient(180deg, #f7fff6 0%, #deefd8 48%, #c4dfbc 100%);
}

body[data-wallpaper-theme="sea"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top right, rgba(194, 236, 255, 0.78), transparent 30%),
    linear-gradient(180deg, #f6fdff 0%, #d7f1fa 50%, #bbdff0 100%);
}

body[data-wallpaper-theme="dark"] .mini-backdrop-desktop {
  background:
    radial-gradient(circle at top center, rgba(70, 85, 112, 0.46), transparent 28%),
    linear-gradient(180deg, #18202d 0%, #131a24 48%, #0d1218 100%);
}

body[data-wallpaper-theme="dark"] .icon .label {
  color: #eef4fb;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.7);
}

body[data-wallpaper-theme="dark"] .icon:hover,
body[data-wallpaper-theme="dark"] .icon.selected {
  background: rgba(255, 255, 255, 0.08);
  outline-color: rgba(255, 255, 255, 0.12);
}

.mini-settings-page {
  display: grid;
  gap: 18px;
  padding: 16px;
}

.mini-settings-section {
  display: grid;
  gap: 14px;
  padding: 16px;
  border: 1px solid #e3e8ef;
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.04);
}

.mini-settings-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14px;
}

.mini-settings-head-main {
  display: grid;
  gap: 4px;
}

.mini-mode-toggle {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 38px;
  padding: 0 12px;
  border-radius: 999px;
  border: 1px solid #d5deea;
  background: #ffffff;
  color: #1f2937;
  cursor: pointer;
  white-space: nowrap;
}

.mini-mode-toggle input {
  margin: 0;
}

.mini-wall-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.mini-wall-card,
.mini-logout-btn,
.mini-settings-save {
  min-height: 40px;
  padding: 0 14px;
  border-radius: 12px;
  border: 1px solid #d5deea;
  background: #ffffff;
  color: #1f2937;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  text-decoration: none;
}

.mini-wall-card {
  min-height: 74px;
  justify-content: flex-start;
  gap: 12px;
  padding: 12px;
  border-radius: 14px;
}

.mini-wall-card.is-active {
  border-color: rgba(36, 95, 190, 0.42);
  background: rgba(36, 95, 190, 0.1);
  color: #214f79;
}

.mini-wall-swatch {
  width: 44px;
  height: 44px;
  flex: 0 0 44px;
  border-radius: 12px;
  border: 1px solid rgba(31, 41, 55, 0.08);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.5);
}

.mini-wall-swatch.theme-white {
  background: linear-gradient(180deg, #ffffff 0%, #eef2f6 100%);
}

.mini-wall-swatch.theme-sakura {
  background: linear-gradient(180deg, #fff4f8 0%, #f8d9e4 100%);
}

.mini-wall-swatch.theme-nature {
  background: linear-gradient(180deg, #effae9 0%, #c4dfbc 100%);
}

.mini-wall-swatch.theme-sea {
  background: linear-gradient(180deg, #edfaff 0%, #bbdff0 100%);
}

.mini-wall-swatch.theme-dark {
  background: linear-gradient(180deg, #2a3445 0%, #0d1218 100%);
}

.mini-wall-swatch.theme-upload {
  background: linear-gradient(180deg, #f8fbff 0%, #e3ebf5 100%);
  color: #214f79;
  font-size: 24px;
  font-weight: 700;
}

.mini-upload-card {
  cursor: pointer;
}

.mini-wall-meta {
  display: grid;
  gap: 2px;
  text-align: left;
}

.mini-wall-meta strong {
  font-size: 14px;
  color: #111827;
}

.mini-wall-meta small {
  font-size: 12px;
  color: #607086;
}

.mini-settings-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.mini-hidden-input {
  display: none;
}

.hidden {
  display: none !important;
}

.mini-upload-status {
  position: absolute;
  left: 50%;
  bottom: 96px;
  transform: translateX(-50%);
  z-index: 8;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 12px;
  border: 1px solid rgba(203, 212, 224, 0.95);
  background: rgba(255, 255, 255, 0.94);
  box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
  font-size: 12px;
}

.mini-upload-status button {
  border: 1px solid rgba(203, 212, 224, 0.95);
  background: rgba(248, 250, 252, 0.98);
  color: #1c2230;
  border-radius: 10px;
  padding: 6px 10px;
  cursor: pointer;
}

.mini-context-menu {
  position: fixed;
  z-index: 2000;
  min-width: 190px;
  padding: 6px;
  border-radius: 14px;
  border: 1px solid rgba(203, 212, 224, 0.95);
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 18px 50px rgba(15, 23, 42, 0.16);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
}

.mini-context-item {
  width: 100%;
  min-height: 38px;
  padding: 0 12px;
  border-radius: 10px;
  text-align: left;
  cursor: pointer;
  color: #1f2937;
}

.mini-context-item:hover {
  background: rgba(36, 95, 190, 0.08);
}

.row.is-drop-target,
.list.is-drop-target,
#desktop.is-drop-target {
  outline: 2px dashed rgba(36, 95, 190, 0.42);
  outline-offset: -4px;
}

.row.is-dragging {
  opacity: 0.55;
}

.icon.is-dragging-icon {
  opacity: 0.8;
  z-index: 4;
}

.mini-settings-form {
  display: grid;
  gap: 10px;
}

.mini-account-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(280px, 0.85fr);
  gap: 14px;
}

.mini-account-card {
  display: grid;
  align-content: start;
  gap: 12px;
  padding: 14px;
  border: 1px solid #e3e8ef;
  border-radius: 14px;
  background: #fbfcfe;
}

.mini-account-card-title {
  font-size: 14px;
  font-weight: 700;
  color: #1f2937;
}

.mini-about-list {
  display: grid;
  gap: 10px;
}

.mini-about-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 10px;
  border-bottom: 1px solid #e8edf4;
  font-size: 13px;
  color: #607086;
}

.mini-about-row:last-child {
  padding-bottom: 0;
  border-bottom: 0;
}

.mini-about-row strong {
  color: #1f2937;
  font-size: 13px;
}

.mini-settings-form .mini-input {
  border-radius: 12px;
  background: #fbfcfe;
}

.mini-settings-save {
  background: var(--mini-accent);
  color: #ffffff;
  border-color: transparent;
}

.mini-logout-btn {
  background: rgba(255, 107, 107, 0.08);
  border-color: rgba(255, 107, 107, 0.24);
  color: #9a3030;
}

body[data-ui-mode="dark"] {
  color: #e7edf7;
}

body[data-ui-mode="dark"] .mini-backdrop-desktop {
  filter: brightness(0.78) saturate(0.92);
}

body[data-ui-mode="dark"] .icon .label {
  color: #eef4fb;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.7);
}

body[data-ui-mode="dark"] .window {
  background: rgba(24, 30, 42, 0.94);
  border-color: rgba(78, 91, 114, 0.58);
  box-shadow: 0 28px 90px rgba(0, 0, 0, 0.34);
}

body[data-ui-mode="dark"] .titlebar,
body[data-ui-mode="dark"] .content {
  background: rgba(17, 22, 31, 0.92);
}

body[data-ui-mode="dark"] .titlebar {
  border-bottom-color: rgba(78, 91, 114, 0.58);
}

body[data-ui-mode="dark"] .titlebar .title,
body[data-ui-mode="dark"] .row .name,
body[data-ui-mode="dark"] .mini-wall-meta strong {
  color: #eef4fb;
}

body[data-ui-mode="dark"] .row:hover {
  background: rgba(255, 255, 255, 0.06);
}

body[data-ui-mode="dark"] .row .meta,
body[data-ui-mode="dark"] .mini-pane-copy,
body[data-ui-mode="dark"] .mini-wall-meta small {
  color: #aeb8c8;
}

body[data-ui-mode="dark"] .mini-settings-section,
body[data-ui-mode="dark"] .mini-account-card,
body[data-ui-mode="dark"] .mini-notepad {
  background: rgba(24, 30, 42, 0.96);
  border-color: rgba(78, 91, 114, 0.52);
}

body[data-ui-mode="dark"] .mini-wall-card,
body[data-ui-mode="dark"] .mini-logout-btn,
body[data-ui-mode="dark"] .mini-mode-toggle,
body[data-ui-mode="dark"] .mini-settings-form .mini-input {
  background: rgba(17, 22, 31, 0.94);
  border-color: rgba(78, 91, 114, 0.52);
  color: #eef4fb;
}

body[data-ui-mode="dark"] .mini-settings-save {
  background: #2f5f8a;
}

body[data-ui-mode="dark"] .mini-account-card-title,
body[data-ui-mode="dark"] .mini-about-row strong {
  color: #eef4fb;
}

body[data-ui-mode="dark"] .mini-about-row {
  color: #aeb8c8;
  border-bottom-color: rgba(78, 91, 114, 0.4);
}

body[data-ui-mode="dark"] .mini-notepad-editor {
  background: rgba(17, 22, 31, 0.98);
  color: #eef4fb;
}

body[data-ui-mode="dark"] #taskbar {
  border-color: rgba(78, 91, 114, 0.58);
  background: linear-gradient(180deg, rgba(24, 30, 42, 0.96) 0%, rgba(17, 22, 31, 0.98) 100%);
  box-shadow: 0 22px 70px rgba(0, 0, 0, 0.34);
}

body[data-ui-mode="dark"] .taskbar-win-btn {
  background: rgba(17, 22, 31, 0.94);
  border-color: rgba(78, 91, 114, 0.52);
  color: #eef4fb;
}

body[data-ui-mode="dark"] .taskbar-win-btn:hover {
  background: rgba(28, 36, 50, 0.98);
}

body[data-ui-mode="dark"] .taskbar-win-btn.active {
  border-color: rgba(115, 159, 228, 0.54);
  background: rgba(47, 95, 138, 0.24);
  box-shadow: inset 0 0 0 2px rgba(115, 159, 228, 0.2);
}

@media (max-width: 780px) {
  .mini-settings-head {
    display: grid;
  }

  .mini-account-layout {
    grid-template-columns: 1fr;
  }

  .mini-wall-grid {
    grid-template-columns: 1fr;
  }

  .mini-settings-actions {
    display: grid;
    grid-template-columns: 1fr;
  }
}
</style>
  <script>window.NanoMageMiniSession = <?= json_encode($sessionPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
  <script>
(function () {
  function finishMiniBoot() {
    window.setTimeout(function () {
      document.body.classList.remove('mini-booting');
      document.body.classList.add('mini-ready');
    }, 360);
  }

  function setMiniClock() {
    const el = document.getElementById('mini-clock');
    if (!el) return;
    const now = new Date();
    el.textContent = now.toLocaleTimeString('tr-TR', {
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    setMiniClock();
    window.setInterval(setMiniClock, 30000);
    finishMiniBoot();
  });
})();


(function () {
  const EMOJI_SETS = [
    ['\u2728', '\u{1FA84}', '\u{1F4BF}', '\u{1F9FF}', '\u{1FAE7}', '\u2B50'],
    ['\u{1F319}', '\u2601\uFE0F', '\u{1FA90}', '\u{1F4A0}', '\u{1F539}', '\u2744\uFE0F'],
    ['\u{1F3AF}', '\u{1F9E9}', '\u{1FAD0}', '\u{1F535}', '\u26AA', '\u{1FA99}'],
    ['\u{1F965}', '\u{1F9F6}', '\u{1F33C}', '\u{1FAB7}', '\u{1F538}', '\u{1F7E0}'],
  ];

  const EMOJI_LAYOUTS = [
    [
      { left: 11, top: 12, size: 'outer', rotate: -12 },
      { left: 24, top: 28, size: 'inner', rotate: 8 },
      { left: 49, top: 8, size: 'outer', rotate: -4 },
      { left: 84, top: 15, size: 'outer', rotate: 10 },
      { left: 93, top: 39, size: 'inner', rotate: -14 },
      { left: 12, top: 72, size: 'outer', rotate: 6 },
      { left: 79, top: 82, size: 'outer', rotate: -10 },
      { left: 43, top: 93, size: 'inner', rotate: 12 },
    ],
    [
      { left: 16, top: 10, size: 'outer', rotate: -10 },
      { left: 8, top: 46, size: 'inner', rotate: 14 },
      { left: 22, top: 84, size: 'outer', rotate: -8 },
      { left: 52, top: 6, size: 'inner', rotate: 4 },
      { left: 88, top: 13, size: 'outer', rotate: 9 },
      { left: 95, top: 58, size: 'outer', rotate: -12 },
      { left: 70, top: 88, size: 'inner', rotate: 10 },
      { left: 44, top: 96, size: 'outer', rotate: -6 },
    ],
    [
      { left: 9, top: 18, size: 'outer', rotate: -14 },
      { left: 26, top: 10, size: 'inner', rotate: 7 },
      { left: 78, top: 9, size: 'outer', rotate: 11 },
      { left: 93, top: 28, size: 'inner', rotate: -10 },
      { left: 7, top: 61, size: 'inner', rotate: 12 },
      { left: 17, top: 88, size: 'outer', rotate: -6 },
      { left: 90, top: 74, size: 'outer', rotate: 8 },
      { left: 58, top: 92, size: 'inner', rotate: -12 },
    ],
  ];

  function pickOne(list) {
    return list[Math.floor(Math.random() * list.length)];
  }

  function renderEmojiTargets() {
    const field = document.getElementById('mini-emoji-field');
    if (!field) return;
    const set = pickOne(EMOJI_SETS);
    const layout = pickOne(EMOJI_LAYOUTS);
    field.innerHTML = '';

    layout.forEach(function (slot, index) {
      const emoji = document.createElement('span');
      emoji.className = 'mini-emoji' + (slot.size === 'inner' ? ' mini-emoji-inner' : '');
      emoji.textContent = set[index % set.length];
      emoji.style.left = slot.left + '%';
      emoji.style.top = slot.top + '%';
      emoji.style.rotate = slot.rotate + 'deg';
      field.appendChild(emoji);
    });
  }

  function setError(message) {
    const errorEl = document.getElementById('mini-login-error');
    if (!errorEl) return;
    errorEl.textContent = message || '';
    errorEl.classList.toggle('hidden', !message);
  }

  function enterLoadingState() {
    document.body.classList.add('mini-login-transitioning', 'mini-booting');
  }

  function bindMiniLogin() {
    const form = document.getElementById('mini-login-form');
    const submit = document.getElementById('mini-login-submit');
    if (!form || !window.fetch) return;

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      setError('');
      if (submit) submit.disabled = true;

      const payload = new FormData(form);
      const requestUrl = form.action + (form.action.indexOf('?') === -1 ? '?ajax=1' : '&ajax=1');
      fetch(requestUrl, {
        method: 'POST',
        body: payload,
        headers: {
          'X-Requested-With': 'fetch'
        },
        credentials: 'same-origin'
      })
        .then(function (response) {
          return response.json().catch(function () {
            return { ok: false, error: 'Beklenmeyen sunucu cevabi.' };
          });
        })
        .then(function (data) {
          if (!data || !data.ok) {
            throw new Error((data && data.error) || 'Giriş başarısız.');
          }

          enterLoadingState();
          window.setTimeout(function () {
            window.location.href = data.redirect || './';
          }, 320);
        })
        .catch(function (error) {
          setError(error && error.message ? error.message : 'Giriş başarısız.');
        })
        .finally(function () {
          if (submit) submit.disabled = false;
        });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    renderEmojiTargets();
    bindMiniLogin();
  });
})();


  const ICONS = {
    explorer: "📁",
    notes: "📝",
    settings: "⚙️",
    trash: "🗑️",
    folder: "📁",
    image: "🖼️",
    text: "📄",
    app: "🧩"
  };

  const LABELS = {
    explorer: "Gezgin",
    notes: "Notlar",
    settings: "Ayarlar",
    trash: "Çöp Kutusu",
    folder: "Klasör",
    image: "Görsel"
  };

  const WALLPAPER_THEMES = {
    white: "Beyaz",
    sakura: "Sakura",
    nature: "Doga",
    sea: "Deniz",
    dark: "Karanlık"
  };

  const SESSION = window.NanoMageMiniSession || {};
  const SERVER_SETTINGS = Object.assign({
    wallpaper_theme: 'white',
    ui_mode: 'light',
    desktop_layout: {},
    has_custom_wallpaper: false,
    use_custom_wallpaper: false,
    wallpaper_updated_at: null
  }, SESSION.settings || {});

  const APP_VIEWS = {
    explorer: { icon: ICONS.explorer, title: 'Masaüstüm' },
    notes: { icon: ICONS.notes, title: 'notlar.txt' },
    settings: { icon: ICONS.settings, title: 'Ayarlar' },
    trash: { icon: ICONS.trash, title: 'Çöp Kutusu' },
    image: {
      icon: ICONS.image,
      title: 'Görsel',
      html: '<div class="mini-image-pane"><img class="mini-image-view hidden" data-role="image-view" alt="" /><div class="mini-image-empty" data-role="image-empty">Görsel yükleniyor.</div></div>'
    }
  };

  let nextWindowId = 1;
  let zCounter = 20;
  let dragState = null;
  let uploadController = null;
  let desktopIconDrag = null;
  const windows = new Map();
  const DESKTOP_GRID = { left: 18, top: 18, colWidth: 120, rowHeight: 104 };

  function getEl(id) { return document.getElementById(id); }
  function getTaskbarEl() { return getEl('taskbar'); }
  function getDesktopIconsEl() { return getEl('desktop-icons'); }
  function getDesktopEl() { return getEl('desktop'); }
  function getBackdropEl() { return document.querySelector('.mini-backdrop-desktop'); }
  function getContextMenuEl() { return getEl('mini-context-menu'); }
  function getUploadPicker() { return getEl('mini-upload-picker'); }
  function getUploadStatusEl() { return getEl('mini-upload-status'); }
  function getUploadStatusTextEl() { return getEl('mini-upload-status-text'); }
  function getUploadCancelEl() { return getEl('mini-upload-cancel'); }

  function apiPost(action, body, options) {
    const requestOptions = options || {};
    return fetch('./?route=api&action=' + encodeURIComponent(action), {
      method: 'POST',
      body: body,
      credentials: 'same-origin',
      signal: requestOptions.signal
    }).then(function (response) {
      return response.json().catch(function () {
        return { ok: false, error: 'Beklenmeyen sunucu cevabi.' };
      });
    });
  }

  function formDataFrom(fields) {
    const formData = new FormData();
    Object.keys(fields || {}).forEach(function (key) {
      const value = fields[key];
      if (value === undefined || value === null) return;
      formData.append(key, value);
    });
    return formData;
  }

  function apiPostFields(action, fields, options) { return apiPost(action, formDataFrom(fields), options); }

  function applyServerSettings(nextSettings, wallpaperUrl) {
    if (!nextSettings || typeof nextSettings !== 'object') return;
    Object.assign(SERVER_SETTINGS, nextSettings);
    SESSION.settings = SERVER_SETTINGS;
    if (typeof wallpaperUrl === 'string' || wallpaperUrl === null) SESSION.wallpaper_url = wallpaperUrl;
  }

  function applyWallpaperTheme(theme, customImage) {
    const body = document.body;
    const backdrop = getBackdropEl();
    const nextTheme = WALLPAPER_THEMES[theme] ? theme : 'white';
    body.dataset.wallpaperTheme = nextTheme;
    if (!backdrop) return;
    if (customImage) {
      backdrop.style.backgroundImage = 'linear-gradient(180deg, rgba(255,255,255,0.18), rgba(255,255,255,0.08)), url("' + customImage + '")';
      backdrop.style.backgroundSize = 'cover';
      backdrop.style.backgroundPosition = 'center';
      backdrop.style.backgroundRepeat = 'no-repeat';
    } else {
      backdrop.style.backgroundImage = '';
      backdrop.style.backgroundSize = '';
      backdrop.style.backgroundPosition = '';
      backdrop.style.backgroundRepeat = '';
    }
  }

  function applyUiMode(mode) { document.body.dataset.uiMode = mode === 'dark' ? 'dark' : 'light'; }
  function setTaskbarVisible(visible) { const taskbar = getTaskbarEl(); if (taskbar) taskbar.classList.toggle('is-visible', !!visible); }
  function escapeHtml(value) { return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
  function basename(path) { const parts = String(path || '').split('/'); return parts[parts.length - 1] || 'notlar.txt'; }
  function iconForType(type) { return ICONS[type] || ICONS.text; }
  function normalizePath(path) { return String(path || '').replace(/^\/+|\/+$/g, ''); }
  function isExternalFileDrag(event) {
    if (!(event && event.dataTransfer)) return false;
    if (event.dataTransfer.files && event.dataTransfer.files.length > 0) return true;
    return Array.from(event.dataTransfer.types || []).indexOf('Files') !== -1;
  }
  function noteEditorHtml() { return '<div class="mini-notepad"><textarea class="mini-notepad-editor" data-role="note-editor" spellcheck="false" placeholder="Buraya yaz..."></textarea></div>'; }
  function emptyPaneHtml(title, copy) { return '<div class="mini-pane"><div class="mini-pane-title">' + escapeHtml(title) + '</div><p class="mini-pane-copy">' + escapeHtml(copy) + '</p></div>'; }
  function templateHtml(id) { const tpl = getEl(id); return tpl ? tpl.innerHTML : ''; }
  function getWindowParts(win) { return { titleIco: win.querySelector('[data-role="title-ico"]'), titleText: win.querySelector('[data-role="title-text"]'), list: win.querySelector('[data-role="list"]'), saveBtn: win.querySelector('[data-action="save"]') }; }
  function setWindowTitle(record, icon, title) { const parts = getWindowParts(record.win); parts.titleIco.textContent = icon; parts.titleText.textContent = title; }
  function imageStreamUrl(path) { return './?route=image&path=' + encodeURIComponent(path || '') + '&v=' + Date.now(); }
  function downloadUrl(path) { return './?route=download&path=' + encodeURIComponent(path || ''); }
  function downloadEntry(path) {
    if (!path) return;
    const link = document.createElement('a');
    link.href = downloadUrl(path);
    link.rel = 'noopener';
    document.body.appendChild(link);
    link.click();
    link.remove();
  }
  function clearActiveDesktopIcons() { document.querySelectorAll('#desktop-icons .icon').forEach(function (item) { item.classList.remove('selected'); }); }

  function getDesktopLayout() { const layout = SERVER_SETTINGS.desktop_layout; return layout && typeof layout === 'object' ? layout : {}; }

  function desktopLayoutKeyForStatic(app) { return 'app:' + app; }
  function desktopLayoutKeyForEntry(path) { return 'entry:' + (path || ''); }

  function defaultDesktopPosition(index) {
    const left = DESKTOP_GRID.left + Math.floor(index / 7) * DESKTOP_GRID.colWidth;
    const top = DESKTOP_GRID.top + (index % 7) * DESKTOP_GRID.rowHeight;
    return { x: left, y: top };
  }

  function clampDesktopIconPosition(x, y, node) {
    const desktop = getDesktopEl();
    const width = node ? node.offsetWidth : 108;
    const height = node ? node.offsetHeight : 84;
    const maxX = Math.max(DESKTOP_GRID.left, (desktop ? desktop.clientWidth : window.innerWidth) - width - DESKTOP_GRID.left);
    const maxY = Math.max(DESKTOP_GRID.top, (desktop ? desktop.clientHeight : window.innerHeight) - height - 110);
    return {
      x: Math.min(Math.max(DESKTOP_GRID.left, x), maxX),
      y: Math.min(Math.max(DESKTOP_GRID.top, y), maxY)
    };
  }

  function desktopGridSize(node) {
    const pos = clampDesktopIconPosition(Infinity, Infinity, node);
    return {
      cols: Math.max(1, Math.floor((pos.x - DESKTOP_GRID.left) / DESKTOP_GRID.colWidth) + 1),
      rows: Math.max(1, Math.floor((pos.y - DESKTOP_GRID.top) / DESKTOP_GRID.rowHeight) + 1)
    };
  }

  function desktopCellKey(col, row) { return col + ':' + row; }

  function desktopPositionToCell(x, y, node) {
    const size = desktopGridSize(node);
    const col = Math.max(0, Math.min(size.cols - 1, Math.round((x - DESKTOP_GRID.left) / DESKTOP_GRID.colWidth)));
    const row = Math.max(0, Math.min(size.rows - 1, Math.round((y - DESKTOP_GRID.top) / DESKTOP_GRID.rowHeight)));
    return { col: col, row: row };
  }

  function desktopCellToPosition(col, row, node) {
    return clampDesktopIconPosition(
      DESKTOP_GRID.left + col * DESKTOP_GRID.colWidth,
      DESKTOP_GRID.top + row * DESKTOP_GRID.rowHeight,
      node
    );
  }

  function getOccupiedDesktopCells(excludeKey) {
    const occupied = new Set();
    document.querySelectorAll('#desktop-icons .icon[data-layout-key]').forEach(function (item) {
      if (excludeKey && item.dataset.layoutKey === excludeKey) return;
      const left = parseInt(item.style.left || item.offsetLeft || '0', 10);
      const top = parseInt(item.style.top || item.offsetTop || '0', 10);
      const cell = desktopPositionToCell(left, top, item);
      occupied.add(desktopCellKey(cell.col, cell.row));
    });
    return occupied;
  }

  function findNearestDesktopCell(x, y, node, excludeKey) {
    const target = desktopPositionToCell(x, y, node);
    const size = desktopGridSize(node);
    const occupied = getOccupiedDesktopCells(excludeKey);
    let best = null;
    for (let col = 0; col < size.cols; col += 1) {
      for (let row = 0; row < size.rows; row += 1) {
        const key = desktopCellKey(col, row);
        if (occupied.has(key)) continue;
        const score = Math.abs(col - target.col) + Math.abs(row - target.row);
        if (!best || score < best.score || (score === best.score && (col < best.col || (col === best.col && row < best.row)))) {
          best = { col: col, row: row, score: score };
        }
      }
    }
    return best || target;
  }

  function snapDesktopIconPosition(x, y, node, excludeKey) {
    const cell = findNearestDesktopCell(x, y, node, excludeKey);
    return desktopCellToPosition(cell.col, cell.row, node);
  }

  function applyDesktopIconPosition(node, key, fallbackIndex) {
    if (!node) return;
    const layout = getDesktopLayout();
    const saved = layout[key];
    const desired = saved && Number.isFinite(saved.x) && Number.isFinite(saved.y)
      ? clampDesktopIconPosition(Number(saved.x), Number(saved.y), node)
      : defaultDesktopPosition(fallbackIndex);
    const pos = snapDesktopIconPosition(desired.x, desired.y, node, key);
    node.style.left = pos.x + 'px';
    node.style.top = pos.y + 'px';
  }

  function saveDesktopIconPosition(key, x, y) {
    apiPostFields('save_desktop_layout', { key: key, x: String(x), y: String(y) }).then(function (data) {
      if (!(data && data.ok)) return;
      applyServerSettings(data.settings || {}, null);
    });
  }

  function stopDesktopIconDrag() {
    if (!desktopIconDrag) return;
    const state = desktopIconDrag;
    desktopIconDrag = null;
    state.node.classList.remove('is-dragging-icon');
    document.removeEventListener('pointermove', onDesktopIconDragMove);
    document.removeEventListener('pointerup', stopDesktopIconDrag);
    if (state.moved) {
      const pos = snapDesktopIconPosition(
        parseInt(state.node.style.left || '0', 10) || 0,
        parseInt(state.node.style.top || '0', 10) || 0,
        state.node,
        state.layoutKey
      );
      state.node.style.left = pos.x + 'px';
      state.node.style.top = pos.y + 'px';
      state.node.dataset.dragMoved = '1';
      window.setTimeout(function () { delete state.node.dataset.dragMoved; }, 80);
      saveDesktopIconPosition(state.layoutKey, pos.x, pos.y);
    }
  }

  function onDesktopIconDragMove(event) {
    if (!desktopIconDrag) return;
    const nextX = event.clientX - desktopIconDrag.offsetX;
    const nextY = event.clientY - desktopIconDrag.offsetY;
    const pos = snapDesktopIconPosition(nextX, nextY, desktopIconDrag.node, desktopIconDrag.layoutKey);
    desktopIconDrag.node.style.left = pos.x + 'px';
    desktopIconDrag.node.style.top = pos.y + 'px';
    desktopIconDrag.moved = true;
  }

  function bindDesktopIconMove(node, layoutKey) {
    node.addEventListener('pointerdown', function (event) {
      if (event.button !== 0) return;
      if (event.target.closest('.label') || event.target.closest('.glyph') || event.currentTarget === node) {
        const rect = node.getBoundingClientRect();
        desktopIconDrag = {
          node: node,
          layoutKey: layoutKey,
          offsetX: event.clientX - rect.left,
          offsetY: event.clientY - rect.top,
          moved: false
        };
        node.classList.add('is-dragging-icon');
        document.addEventListener('pointermove', onDesktopIconDragMove);
        document.addEventListener('pointerup', stopDesktopIconDrag);
      }
    });
  }

  function syncWallpaperSelection(scope) {
    const theme = SERVER_SETTINGS.wallpaper_theme || 'white';
    if (!scope) return;
    scope.querySelectorAll('[data-wall-theme]').forEach(function (btn) { btn.classList.toggle('is-active', btn.dataset.wallTheme === theme); });
  }

  function clearDropTargets() { document.querySelectorAll('.row.is-drop-target, .list.is-drop-target, #desktop.is-drop-target').forEach(function (el) { el.classList.remove('is-drop-target'); }); }

  function setUploadStatus(message, cancellable) {
    const wrap = getUploadStatusEl();
    const text = getUploadStatusTextEl();
    const cancel = getUploadCancelEl();
    if (!wrap || !text || !cancel) return;
    if (!message) {
      wrap.classList.add('hidden');
      text.textContent = '';
      cancel.classList.toggle('hidden', true);
      return;
    }
    text.textContent = message;
    cancel.classList.toggle('hidden', !cancellable);
    wrap.classList.remove('hidden');
  }

  function showTimedUploadStatus(message, cancellable, delay) {
    setUploadStatus(message, cancellable);
    if (!message || !delay) return;
    window.setTimeout(function () { setUploadStatus('', false); }, delay);
  }



  function savePreferences(payload, callback) {
    apiPost('save_preferences', payload).then(function (data) {
      if (!(data && data.ok)) return;
      applyServerSettings(data.settings, data.wallpaper_url || null);
      if (callback) callback();
    });
  }

  function syncWallpaperUi(scope) { applyWallpaperTheme(SERVER_SETTINGS.wallpaper_theme || 'white', SESSION.wallpaper_url || ''); syncWallpaperSelection(scope); }

  function saveWallpaperTheme(scope, theme) {
    applyWallpaperTheme(theme, '');
    syncWallpaperSelection(scope);
    savePreferences(formDataFrom({
      wallpaper_theme: theme,
      ui_mode: SERVER_SETTINGS.ui_mode || 'light'
    }), function () {
      syncWallpaperUi(scope);
    });
  }

  function bindSettingsModeToggle(scope) {
    const modeToggle = scope.querySelector('[data-ui-mode-toggle]');
    if (!modeToggle) return;
    modeToggle.checked = (SERVER_SETTINGS.ui_mode || 'light') === 'dark';
    modeToggle.addEventListener('change', function () {
      const nextMode = modeToggle.checked ? 'dark' : 'light';
      applyUiMode(nextMode);
      savePreferences(formDataFrom({
        ui_mode: nextMode,
        wallpaper_theme: SERVER_SETTINGS.wallpaper_theme || 'white'
      }));
    });
  }

  function bindSettingsWallpaperButtons(scope) {
    scope.querySelectorAll('[data-wall-theme]').forEach(function (btn) {
      btn.addEventListener('click', function () { saveWallpaperTheme(scope, btn.dataset.wallTheme || 'white'); });
    });
  }

  function bindSettingsWallpaperUpload(scope) {
    const upload = scope.querySelector('#mini-wallpaper-upload');
    if (!upload) return;
    upload.addEventListener('change', function () {
      const file = upload.files && upload.files[0];
      if (!file) return;
      if (!/^image\/jpe?g$/i.test(file.type)) { upload.value = ''; return; }
      apiPostFields('upload_wallpaper', { wallpaper: file }).then(function (data) {
        upload.value = '';
        if (!(data && data.ok)) return;
        applyServerSettings(data.settings, data.wallpaper_url || null);
        syncWallpaperUi(scope);
      });
    });
  }

  function bindSettingsPasswordForm(scope) {
    const saveBtn = scope.querySelector('[data-account-save]');
    if (!saveBtn) return;
    saveBtn.addEventListener('click', function () {
      const pass1 = scope.querySelector('#mini-settings-pass1');
      const pass2 = scope.querySelector('#mini-settings-pass2');
      const value1 = pass1 ? pass1.value.trim() : '';
      const value2 = pass2 ? pass2.value.trim() : '';
      if (value1.length < 4) return;
      apiPostFields('change_password', {
        password: value1,
        confirm: value2
      }).then(function (data) {
        if (!(data && data.ok)) return;
        if (pass1) pass1.value = '';
        if (pass2) pass2.value = '';
      });
    });
  }

  function bindSettingsLogout(scope) {
    const logoutBtn = scope.querySelector('[data-account-logout]');
    if (!logoutBtn) return;
    logoutBtn.addEventListener('click', function () { window.location.href = './?logout=1'; });
  }



  function openEntry(entry) {
    if (!entry) return;
    clearActiveDesktopIcons();
    if (entry.type === 'folder') return openMiniApp('explorer', { currentPath: entry.path || '' });
    if (entry.type === 'image') return openMiniApp('image', { filePath: entry.path || '' });
    openMiniApp('notes', { filePath: entry.path || 'notlar.txt' });
  }

  function buildEntryMenuActions(entry, refreshWinId) {
    return [
      { label: entry && entry.type === 'folder' ? 'Ac' : 'Dosyayi Ac', run: function () { openEntry(entry); } },
      { label: 'Yeniden Adlandir', run: function () { promptRenameEntry(entry, refreshWinId); } },
      { label: 'Çöp Kutusuna Taşı', run: function () { trashEntry(entry.path, refreshWinId); } }
    ];
  }

  function bindFolderDropTarget(node, destinationPath, refreshWinId) {
    node.addEventListener('dragover', function (event) {
      if (!dragState && !isExternalFileDrag(event)) return;
      event.preventDefault();
      node.classList.add('is-drop-target');
    });
    node.addEventListener('dragleave', function () {
      node.classList.remove('is-drop-target');
    });
    node.addEventListener('drop', function (event) {
      event.preventDefault();
      node.classList.remove('is-drop-target');
      handleDropOnPath(destinationPath, refreshWinId, event);
    });
  }

  function bindFileDragSource(node, sourcePath, sourceWinId, sourceType) {
    if (!sourcePath) return;
    node.addEventListener('dragstart', function (event) {
      dragState = { sourcePath: sourcePath, sourceWinId: sourceWinId || '', sourceType: sourceType || 'text' };
      node.classList.add('is-dragging');
      if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', sourcePath);
      }
    });
    node.addEventListener('dragend', function () {
      node.classList.remove('is-dragging');
      clearDropTargets();
      dragState = null;
    });
  }

  function promptCreateEntry(action, parentPath, promptText, defaultName, onSuccess) {
    const name = window.prompt(promptText, defaultName);
    if (!name) return;
    apiPostFields(action, {
      parent: parentPath || '',
      name: name
    }).then(function (data) {
      if (!(data && data.ok)) return;
      refreshFilesystemViews('');
      if (onSuccess) onSuccess(data.entry);
    });
  }

  function buildBlankAreaActions(path, refreshAction) {
    return [
      { label: 'Yeni Klasör', run: function () { promptCreateFolder(path || ''); } },
      { label: 'Not Defteri', run: function () { promptCreateNote(path || ''); } },
      { label: 'Dosya Yükle', run: function () { triggerUpload(path || ''); } },
      { label: 'Yenile', run: refreshAction }
    ];
  }

  function bindDesktopEntryNode(node, entry) {
    const layoutKey = desktopLayoutKeyForEntry(entry.path || '');
    node.addEventListener('click', function () {
      if (node.dataset.dragMoved === '1') return;
      openEntry(entry);
    });
    node.addEventListener('contextmenu', function (event) {
      event.preventDefault();
      showContextMenu(event.clientX, event.clientY, buildEntryMenuActions(entry, ''));
    });
    bindDesktopIconMove(node, layoutKey);
    if (entry.type === 'folder') bindFolderDropTarget(node, entry.path, '');
  }

  function createDesktopEntryNode(entry, index) {
    const button = document.createElement('button');
    button.className = 'icon';
    button.type = 'button';
    button.dataset.entryPath = entry.path || '';
    button.dataset.entryType = entry.type || 'text';
    button.dataset.layoutKey = desktopLayoutKeyForEntry(entry.path || '');
    button.innerHTML =
      '<span class="glyph" aria-hidden="true">' + iconForType(entry.type) + '</span>' +
      '<span class="label">' + escapeHtml(entry.name) + '</span>';
    bindDesktopEntryNode(button, entry);
    applyDesktopIconPosition(button, button.dataset.layoutKey, index);
    return button;
  }

  function renderDesktopEntries() {
    const host = getDesktopIconsEl();
    if (!host) return;
    host.querySelectorAll('[data-entry-path]').forEach(function (item) { item.remove(); });
    apiPostFields('list_files', { path: '' }).then(function (data) {
      if (!(data && data.ok)) return;
      (data.entries || []).forEach(function (entry) {
        host.appendChild(createDesktopEntryNode(entry, host.querySelectorAll('.icon').length - 1));
      });
    });
  }

  function refreshFilesystemViews(refreshWinId) {
    refreshExplorerWindows();
    renderDesktopEntries();
    if (refreshWinId) refreshWindow(refreshWinId);
  }

  function promptRenameEntry(entry, refreshWinId) {
    if (!entry || !entry.path) return;
    const currentName = basename(entry.path);
    const nextName = window.prompt('Yeni ad', currentName);
    if (!nextName) return;
    refreshFileAction('rename_entry', {
      source: entry.path,
      new_name: nextName
    }, refreshWinId);
  }

  function renderExplorerRows(path, rows) {
    const normalized = normalizePath(path);
    const html = [];
    if (normalized !== '' && normalized !== '.trash') {
      const parent = normalized.includes('/') ? normalized.split('/').slice(0, -1).join('/') : '';
      html.push('<button class="row" type="button" data-entry-type="folder" data-entry-path="' + escapeHtml(parent) + '"><div class="mini">↩</div><div class="name">..</div><div class="meta">Üst klasör</div></button>');
    }
    if (!rows.length) {
      html.push(emptyPaneHtml('Bu klasör boş', 'Kullanıcı dosyaları bu alanda görünecek.'));
      return html.join('');
    }
    rows.forEach(function (row) {
      html.push('<button class="row" type="button" draggable="true" data-entry-type="' + escapeHtml(row.type) + '" data-entry-path="' + escapeHtml(row.path) + '"><div class="mini">' + iconForType(row.type) + '</div><div class="name">' + escapeHtml(row.name) + '</div><div class="meta">' + escapeHtml(row.meta) + '</div></button>');
    });
    return html.join('');
  }

  function loadExplorer(record, path) {
    const parts = getWindowParts(record.win);
    parts.list.innerHTML = emptyPaneHtml('Yükleniyor', 'Klasör içeriği getiriliyor.');
    apiPostFields('list_files', { path: path || '' }).then(function (data) {
      if (!(data && data.ok)) {
        parts.list.innerHTML = emptyPaneHtml('Klasör açılamadı', (data && data.error) || 'Bilinmeyen hata.');
        return;
      }
      record.state.currentPath = data.path || '';
      setWindowTitle(record, record.app === 'trash' ? ICONS.trash : ICONS.explorer, record.app === 'trash' ? 'Çöp Kutusu' : (record.state.currentPath || 'Masaüstüm'));
      parts.list.innerHTML = renderExplorerRows(record.state.currentPath, data.entries || []);
      bindExplorerRows(record);
      bindExplorerDrop(record);
      bindExplorerContext(record);
    });
  }

  function loadNote(record, path) {
    const parts = getWindowParts(record.win);
    const normalizedPath = path || 'notlar.txt';
    parts.list.innerHTML = noteEditorHtml();
    apiPostFields('read_text', { path: normalizedPath }).then(function (data) {
      const editor = record.win.querySelector('[data-role="note-editor"]');
      if (!editor) return;
      if (!(data && data.ok)) {
        editor.value = '';
        record.state.filePath = normalizedPath;
        record.state.fileName = basename(normalizedPath);
        setWindowTitle(record, ICONS.notes, record.state.fileName);
        return;
      }
      record.state.filePath = data.file.path;
      record.state.fileName = data.file.name;
      editor.value = data.file.content || '';
      setWindowTitle(record, ICONS.notes, record.state.fileName);
    });
  }

  function loadImage(record, path) {
    const parts = getWindowParts(record.win);
    const normalizedPath = path || '';
    const image = record.win.querySelector('[data-role="image-view"]');
    const empty = record.win.querySelector('[data-role="image-empty"]');
    if (!image || !empty) {
      parts.list.innerHTML = emptyPaneHtml('Görsel açılamadı', 'Görüntü alanı bulunamadı.');
      return;
    }
    if (!normalizedPath) {
      image.classList.add('hidden');
      empty.classList.remove('hidden');
      empty.textContent = 'Görsel yolu bulunamadı.';
      return;
    }
    record.state.filePath = normalizedPath;
    record.state.fileName = basename(normalizedPath);
    setWindowTitle(record, ICONS.image, record.state.fileName);
    image.classList.add('hidden');
    empty.classList.remove('hidden');
    empty.textContent = 'Görsel yükleniyor.';
    image.alt = record.state.fileName;
    image.onerror = function () {
      image.classList.add('hidden');
      empty.classList.remove('hidden');
      empty.textContent = 'Görsel açılamadı.';
    };
    image.onload = function () {
      image.classList.remove('hidden');
      empty.classList.add('hidden');
    };
    image.src = imageStreamUrl(normalizedPath);
  }

  function bindExplorerRows(record) {
    record.win.querySelectorAll('[data-entry-path]').forEach(function (item) {
      const type = item.dataset.entryType || 'text';
      const path = item.dataset.entryPath || '';

      const entry = { path: path, type: type };

      item.addEventListener('click', function () {
        if (type === 'folder') { loadExplorer(record, path); return; }
        openEntry(entry);
      });

      item.addEventListener('contextmenu', function (event) {
        event.preventDefault();
        showContextMenu(event.clientX, event.clientY, buildEntryMenuActions(entry, record.id));
      });

      bindFileDragSource(item, path, record.id, type);
      if (type === 'folder') bindFolderDropTarget(item, path, record.id);
    });
  }

  function bindExplorerDrop(record) {
    const list = record.win.querySelector('[data-role="list"]');
    if (!list) return;
    list.addEventListener('dragover', function (event) {
      if (!dragState && !isExternalFileDrag(event)) return;
      event.preventDefault();
      list.classList.add('is-drop-target');
    });
    list.addEventListener('dragleave', function () { list.classList.remove('is-drop-target'); });
    list.addEventListener('drop', function (event) {
      event.preventDefault();
      list.classList.remove('is-drop-target');
      handleDropOnPath(record.state.currentPath || '', record.id, event);
    });
  }

  function bindExplorerContext(record) {
    const list = record.win.querySelector('[data-role="list"]');
    if (!list) return;
    list.addEventListener('contextmenu', function (event) {
      if (event.target.closest('[data-entry-path]')) return;
      event.preventDefault();
      showContextMenu(event.clientX, event.clientY, buildBlankAreaActions(record.state.currentPath || '', function () { refreshWindow(record.id); }));
    });
  }

  function moveEntry(sourcePath, destination, refreshWinId) { return refreshFileAction('move_entry', { source: sourcePath, destination: destination || '' }, refreshWinId); }
  function trashEntry(sourcePath, refreshWinId) { return refreshFileAction('trash_entry', { source: sourcePath }, refreshWinId); }

  function refreshFileAction(action, fields, refreshWinId) {
    return apiPostFields(action, fields).then(function (data) {
      if (!(data && data.ok)) return null;
      refreshFilesystemViews(refreshWinId);
      return data;
    });
  }

  function promptCreateFolder(parentPath) { promptCreateEntry('create_folder', parentPath, 'Klasör adı', 'Yeni Klasör'); }
  function promptCreateNote(parentPath) { promptCreateEntry('create_note', parentPath, 'Not dosya adi', 'Yeni Not.txt', function (entry) { openMiniApp('notes', { filePath: entry.path }); }); }

  function triggerUpload(destination) {
    const picker = getUploadPicker();
    if (!picker) return;
    picker.value = '';
    picker.dataset.destination = destination || '';
    picker.click();
  }

  function finishUpload(error, refreshWinId) {
    uploadController = null;
    if (error) {
      showTimedUploadStatus(error.name === 'AbortError' ? 'Yükleme iptal edildi.' : 'Yükleme başarısız oldu.', false, 1800);
      return;
    }
    showTimedUploadStatus('Yükleme tamamlandı.', false, 1200);
    refreshFilesystemViews(refreshWinId || '');
  }

  function bindUploadPicker() {
    const picker = getUploadPicker();
    if (!picker) return;
    picker.addEventListener('change', function () {
      const file = picker.files && picker.files[0];
      const destination = picker.dataset.destination || '';
      if (!file) return;
      uploadController = new AbortController();
      setUploadStatus('Dosya yukleniyor: ' + file.name, true);
      apiPostFields('upload_file', {
        destination: destination,
        file: file
      }, { signal: uploadController.signal }).then(function (data) {
        picker.value = '';
        if (!(data && data.ok)) {
          finishUpload(new Error('upload_failed'));
          return;
        }
        finishUpload(null, '');
      }).catch(function (error) {
        picker.value = '';
        finishUpload(error || new Error('upload_failed'));
      });
    });
  }

  function uploadExternalFiles(files, destination, refreshWinId) {
    const list = Array.from(files || []);
    if (!list.length) return;
    uploadController = new AbortController();
    setUploadStatus('Dosya yukleniyor...', true);
    let chain = Promise.resolve();
    list.forEach(function (file, index) {
      chain = chain.then(function () {
        setUploadStatus('Dosya yukleniyor (' + (index + 1) + '/' + list.length + '): ' + file.name, true);
        return apiPostFields('upload_file', {
          destination: destination || '',
          file: file
        }, { signal: uploadController.signal });
      });
    });
    chain.then(function () {
      finishUpload(null, refreshWinId);
    }).catch(function (error) {
      finishUpload(error || new Error('upload_failed'));
    });
  }

  function handleDropOnPath(destination, refreshWinId, event) {
    clearDropTargets();
    if (isExternalFileDrag(event)) return uploadExternalFiles(event.dataTransfer.files, destination, refreshWinId);
    if (!dragState || !dragState.sourcePath) return;
    if (dragState.sourcePath === destination) return;
    moveEntry(dragState.sourcePath, destination || '', refreshWinId);
    dragState = null;
  }

  function bindRootDropSurface(node, getBlockedTarget) {
    if (!node) return;
    node.addEventListener('dragover', function (event) {
      if (!dragState && !isExternalFileDrag(event)) return;
      if (getBlockedTarget && getBlockedTarget(event)) return;
      event.preventDefault();
      getDesktopEl().classList.add('is-drop-target');
    });
    node.addEventListener('drop', function (event) {
      if (getBlockedTarget && getBlockedTarget(event)) return;
      event.preventDefault();
      getDesktopEl().classList.remove('is-drop-target');
      handleDropOnPath('', '', event);
    });
  }

  function bindDesktopContext() {
    const desktop = getDesktopEl();
    const icons = getDesktopIconsEl();
    if (!desktop) return;
    desktop.addEventListener('contextmenu', function (event) {
      if (event.target.closest('.window') || event.target.closest('#desktop-icons')) return;
      event.preventDefault();
      showContextMenu(event.clientX, event.clientY, buildBlankAreaActions('', function () { refreshFilesystemViews(''); }));
    });
    desktop.addEventListener('dragleave', function (event) {
      if (event.target === desktop) desktop.classList.remove('is-drop-target');
    });
    bindRootDropSurface(desktop, function (event) { return event.target.closest('.window'); });
    if (icons) bindRootDropSurface(icons, function (event) { return event.target.closest('[data-entry-type="folder"]'); });
  }



  function cancelActiveUpload() { if (uploadController) { uploadController.abort(); uploadController = null; } setUploadStatus('', false); }

  function hideContextMenu() {
    const menu = getContextMenuEl();
    if (!menu) return;
    menu.classList.add('hidden');
    menu.innerHTML = '';
  }

  function showContextMenu(x, y, actions) {
    const menu = getContextMenuEl();
    if (!menu || !actions.length) return;
    menu.innerHTML = actions.map(function (action, index) {
      return '<button class="mini-context-item" type="button" data-context-index="' + index + '">' + escapeHtml(action.label) + '</button>';
    }).join('');
    menu.classList.remove('hidden');
    menu.style.left = x + 'px';
    menu.style.top = y + 'px';
    menu.querySelectorAll('[data-context-index]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const action = actions[Number(btn.dataset.contextIndex)];
        hideContextMenu();
        if (action) action.run();
      });
    });
  }

  function clampWindowPosition(left, top, win) {
    const margin = 12;
    const maxLeft = Math.max(margin, window.innerWidth - win.offsetWidth - margin);
    const maxTop = Math.max(margin, window.innerHeight - win.offsetHeight - 96);
    return { left: Math.min(Math.max(margin, left), maxLeft), top: Math.min(Math.max(margin, top), maxTop) };
  }

  function centerWindow(win, index) {
    if (!win || win.classList.contains('maximized')) return;
    const cascade = Math.min(index * 24, 120);
    const left = Math.round((window.innerWidth - win.offsetWidth) / 2 + cascade);
    const top = Math.round((window.innerHeight - win.offsetHeight) / 2 - 24 + cascade);
    const pos = clampWindowPosition(left, top, win);
    win.style.left = pos.left + 'px';
    win.style.top = pos.top + 'px';
  }

  function setActiveDesktopIcon(app) {
    document.querySelectorAll('#desktop-icons .icon').forEach(function (item) {
      item.classList.toggle('selected', item.dataset.app === app);
    });
  }

  function focusWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    windows.forEach(function (item, id) { item.win.classList.toggle('active', id === winId); });
    zCounter += 1;
    record.win.style.zIndex = String(zCounter);
    renderDock();
  }

  const WINDOW_REFRESHERS = {
    explorer: function (record) {
      loadExplorer(record, record.state.currentPath || '');
    },
    trash: function (record) {
      loadExplorer(record, '.trash');
    },
    notes: function (record) {
      loadNote(record, record.state.filePath || 'notlar.txt');
    }
  };

  function refreshWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    const refresher = WINDOW_REFRESHERS[record.app];
    if (refresher) refresher(record);
  }

  function refreshExplorerWindows() { windows.forEach(function (record) { if (record.app === 'explorer' || record.app === 'trash') refreshWindow(record.id); }); }

  function closeWindow(winId) { const record = windows.get(winId); if (!record) return; record.win.remove(); windows.delete(winId); renderDock(); }
  function minimizeWindow(winId) { const record = windows.get(winId); if (!record) return; record.minimized = true; record.win.classList.add('is-minimized'); renderDock(); }

  function toggleMaximizeWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    record.win.classList.toggle('maximized');
    focusWindow(winId);
  }

  function restoreWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    record.minimized = false;
    record.win.classList.remove('hidden', 'is-minimized');
    focusWindow(winId);
  }

  function dockTitleForRecord(record) {
    if (record.app === 'notes') return record.state.fileName || 'notlar.txt';
    if (record.app === 'image') return record.state.fileName || 'Görsel';
    if (record.app === 'explorer') return record.state.currentPath || 'Masaüstüm';
    if (record.app === 'trash') return 'Çöp Kutusu';
    return LABELS[record.app] || 'Pencere';
  }

  function renderDock() {
    const host = getEl('taskbar-windows');
    if (!host) return;
    const items = Array.from(windows.values());
    host.innerHTML = items.map(function (record) {
      const icon = (APP_VIEWS[record.app] && APP_VIEWS[record.app].icon) || ICONS.text;
      const title = escapeHtml(dockTitleForRecord(record));
      const classes = ['taskbar-win-btn'];
      if (record.win.classList.contains('active')) classes.push('active');
      if (record.minimized) classes.push('minimized');
      return '<button class="' + classes.join(' ') + '" type="button" data-win-id="' + escapeHtml(record.id) + '" title="' + title + '">' +
        '<span class="taskbar-win-icon" aria-hidden="true">' + icon + '</span>' +
        '<span class="taskbar-win-text">' + title + '</span>' +
      '</button>';
    }).join('');
    host.querySelectorAll('[data-win-id]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const record = windows.get(btn.dataset.winId || '');
        if (!record) return;
        if (record.minimized) {
          restoreWindow(record.id);
          return;
        }
        focusWindow(record.id);
      });
    });
    setTaskbarVisible(items.length > 0);
  }

  function bindGlobalUi() {
    document.addEventListener('click', function (event) { if (!event.target.closest('#mini-context-menu')) hideContextMenu(); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape') hideContextMenu(); });
    window.addEventListener('resize', hideContextMenu);
    const cancel = getUploadCancelEl();
    if (cancel) cancel.addEventListener('click', cancelActiveUpload);
  }

  function bindNoteSave(record) {
    const parts = getWindowParts(record.win);
    if (!parts.saveBtn) return;
    parts.saveBtn.classList.toggle('hidden', record.app !== 'notes');
    parts.saveBtn.onclick = null;
    if (record.app !== 'notes') return;
    parts.saveBtn.onclick = function () {
      const editor = record.win.querySelector('[data-role="note-editor"]');
      const content = editor ? editor.value : '';
      apiPostFields('save_text', {
        path: record.state.filePath || 'notlar.txt',
        content: content
      }).then(function (data) {
        if (!(data && data.ok)) return;
        record.state.filePath = data.file.path;
        record.state.fileName = data.file.name;
        setWindowTitle(record, ICONS.notes, record.state.fileName);
        refreshExplorerWindows();
      });
    };
  }

  function bindSettingsActions(record) {
    if (record.app !== 'settings') return;
    const scope = record.win;
    syncWallpaperSelection(scope);
    [bindSettingsModeToggle, bindSettingsWallpaperButtons, bindSettingsWallpaperUpload, bindSettingsPasswordForm, bindSettingsLogout].forEach(function (fn) { fn(scope); });
  }

  function renderExplorerWindow(record, path, loadingTitle, loadingCopy) {
    const parts = getWindowParts(record.win);
    parts.list.innerHTML = emptyPaneHtml(loadingTitle, loadingCopy);
    bindNoteSave(record);
    loadExplorer(record, path);
  }

  function renderNotesWindow(record) { const parts = getWindowParts(record.win); parts.list.innerHTML = noteEditorHtml(); bindNoteSave(record); loadNote(record, record.state.filePath || 'notlar.txt'); }

  function renderImageWindow(record, view) { const parts = getWindowParts(record.win); parts.list.innerHTML = view.html || ''; bindNoteSave(record); loadImage(record, record.state.filePath || ''); }

  function renderSettingsWindow(record) { const parts = getWindowParts(record.win); parts.list.innerHTML = templateHtml('mini-settings-template'); bindNoteSave(record); bindSettingsActions(record); }

  function renderFallbackWindow(record, view) { const parts = getWindowParts(record.win); parts.list.innerHTML = view.html || emptyPaneHtml('Hazır', 'İçerik yok.'); bindNoteSave(record); }

  const WINDOW_RENDERERS = {
    explorer: function (record) {
      renderExplorerWindow(record, record.state.currentPath || '', 'Hazırlanıyor', 'Kullanıcı klasörleri yükleniyor.');
    },
    trash: function (record) {
      renderExplorerWindow(record, '.trash', 'Hazırlanıyor', 'Çöp Kutusu yükleniyor.');
    },
    notes: function (record) {
      renderNotesWindow(record);
    },
    image: function (record, view) {
      renderImageWindow(record, view);
    },
    settings: function (record) {
      renderSettingsWindow(record);
    }
  };

  function renderWindowContent(record, app) {
    const view = APP_VIEWS[app] || APP_VIEWS.explorer;
    record.app = app;
    setWindowTitle(record, view.icon, view.title);
    const renderer = WINDOW_RENDERERS[app];
    if (renderer) return renderer(record, view);
    renderFallbackWindow(record, view);
  }

  function bindWindowShell(record) {
    const bar = record.win.querySelector('.titlebar');
    record.win.addEventListener('pointerdown', function () { focusWindow(record.id); });
    [['minimize', minimizeWindow], ['maximize', toggleMaximizeWindow], ['close', closeWindow]].forEach(function (entry) {
      const button = record.win.querySelector('[data-action="' + entry[0] + '"]');
      if (!button) return;
      button.addEventListener('click', function () {
        entry[1](record.id);
      });
    });
    if (bar) {
      bar.addEventListener('pointerdown', function (event) {
        if (event.button !== 0) return;
        if (event.target.closest('.titlebar-actions')) return;
        if (record.win.classList.contains('maximized')) return;
        const rect = record.win.getBoundingClientRect();
        dragState = { windowDrag: true, winId: record.id, offsetX: event.clientX - rect.left, offsetY: event.clientY - rect.top };
        focusWindow(record.id);
        document.addEventListener('pointermove', onWindowDragMove);
        document.addEventListener('pointerup', stopWindowDrag);
      });
    }
  }

  function onWindowDragMove(event) {
    if (!dragState || !dragState.windowDrag) return;
    const record = windows.get(dragState.winId);
    if (!record) return;
    const nextLeft = event.clientX - dragState.offsetX;
    const nextTop = event.clientY - dragState.offsetY;
    const pos = clampWindowPosition(nextLeft, nextTop, record.win);
    record.win.style.left = pos.left + 'px';
    record.win.style.top = pos.top + 'px';
  }

  function stopWindowDrag() { if (!dragState || !dragState.windowDrag) return; dragState = null; document.removeEventListener('pointermove', onWindowDragMove); document.removeEventListener('pointerup', stopWindowDrag); }

  function createWindowRecord(app, win, options) {
    return {
      id: 'mini-win-' + nextWindowId++,
      app: app,
      minimized: false,
      win: win,
      state: Object.assign({
        currentPath: '',
        filePath: 'notlar.txt',
        fileName: 'notlar.txt'
      }, options || {})
    };
  }

  function openMiniApp(app, options) {
    const tpl = getEl('window-template');
    const desktop = getDesktopEl();
    if (!tpl || !desktop) return;
    const fragment = tpl.content.cloneNode(true);
    const win = fragment.firstElementChild;
    const record = createWindowRecord(app, win, options);
    win.dataset.winId = record.id;
    desktop.appendChild(win);
    windows.set(record.id, record);
    bindWindowShell(record);
    renderWindowContent(record, app);
    win.classList.remove('hidden');
    centerWindow(win, windows.size - 1);
    focusWindow(record.id);
    setActiveDesktopIcon(app);
    renderDock();
  }

  function bindOpeners() {
    document.querySelectorAll('#desktop-icons [data-app]').forEach(function (item, index) {
      const app = item.dataset.app || 'explorer';
      const layoutKey = desktopLayoutKeyForStatic(app);
      item.dataset.layoutKey = layoutKey;
      bindDesktopIconMove(item, layoutKey);
      applyDesktopIconPosition(item, layoutKey, index);
      item.addEventListener('click', function () {
        if (item.dataset.dragMoved === '1') return;
        openMiniApp(item.dataset.app || 'explorer');
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    const theme = SERVER_SETTINGS.wallpaper_theme || 'white';
    const custom = SERVER_SETTINGS.use_custom_wallpaper ? (SESSION.wallpaper_url || '') : '';
    const uiMode = SERVER_SETTINGS.ui_mode || 'light';
    applyUiMode(uiMode);
    applyWallpaperTheme(theme, custom);
    bindOpeners();
    bindUploadPicker();
    bindDesktopContext();
    bindGlobalUi();
    renderDesktopEntries();
    renderDock();
  });
</script>
</head>
<body class="mini-shell mini-desktop-shell mini-booting" data-page="desktop" data-mini-user="<?= htmlspecialchars($currentUser, ENT_QUOTES, 'UTF-8') ?>">
  <div class="mini-backdrop mini-backdrop-desktop"></div>
  <div class="mini-loader" aria-hidden="true">
    <div class="mini-loader-spinner">
      <span></span><span></span><span></span><span></span><span></span><span></span>
      <span></span><span></span><span></span><span></span><span></span><span></span>
    </div>
  </div>

  <main id="desktop" class="desktop mini-desktop-surface">
    <div id="desktop-icons" class="icons" aria-label="Masaüstü">
      <button class="icon" type="button" data-app="notes">
        <span class="glyph" aria-hidden="true">&#128221;</span>
        <span class="label">Notlar</span>
      </button>
      <button class="icon" type="button" data-app="settings">
        <span class="glyph" aria-hidden="true">&#9881;&#65039;</span>
        <span class="label">Ayarlar</span>
      </button>
      <button class="icon" type="button" data-app="trash">
        <span class="glyph" aria-hidden="true">&#128465;&#65039;</span>
        <span class="label">Çöp Kutusu</span>
      </button>
    </div>

    <div id="taskbar" class="taskbar">
      <div id="taskbar-windows" class="taskbar-windows"></div>
    </div>

    <input id="mini-upload-picker" type="file" class="mini-hidden-input" />
    <div id="mini-upload-status" class="mini-upload-status hidden" aria-live="polite">
      <span id="mini-upload-status-text">Dosya yükleniyor...</span>
      <button id="mini-upload-cancel" type="button">İptal</button>
    </div>
    <div id="mini-context-menu" class="mini-context-menu hidden" role="menu"></div>
  </main>

  <template id="window-template">
    <section class="window explorer-window hidden">
      <div class="titlebar">
        <div class="title">
          <span class="title-ico" data-role="title-ico" aria-hidden="true">&#128193;</span>
          <span class="title-text" data-role="title-text">Masaüstüm</span>
        </div>
        <div class="titlebar-actions">
          <button class="win-save-btn hidden" data-action="save" type="button" title="Kaydet">Kaydet</button>
          <button class="win-btn win-btn-min" data-action="minimize" type="button" title="Küçült">_</button>
          <button class="win-btn win-btn-max" data-action="maximize" type="button" title="Büyüt">+</button>
          <button class="win-btn win-btn-close" data-action="close" type="button" title="Kapat">X</button>
        </div>
      </div>

      <div class="content">
        <div class="list" data-role="list"></div>
      </div>
    </section>
  </template>

  <template id="mini-settings-template">
    <div class="mini-settings-page">
      <section class="mini-settings-section">
        <div class="mini-settings-head">
          <div class="mini-settings-head-main">
            <div class="mini-pane-title">Duvar Kağıdı</div>
            <div class="mini-pane-copy">Hazır temalardan birini seç veya kendi JPG dosyanı yükle.</div>
          </div>
          <label class="mini-mode-toggle">
            <input type="checkbox" data-ui-mode-toggle="1" />
            <span>Karanlık Mod</span>
          </label>
        </div>
        <div class="mini-wall-grid">
          <button class="mini-wall-card" type="button" data-wall-theme="white"><span class="mini-wall-swatch theme-white"></span><span class="mini-wall-meta"><strong>Beyaz</strong><small>Temiz sistem görünümü</small></span></button>
          <button class="mini-wall-card" type="button" data-wall-theme="sakura"><span class="mini-wall-swatch theme-sakura"></span><span class="mini-wall-meta"><strong>Sakura</strong><small>Pembe ve yumuşak</small></span></button>
          <button class="mini-wall-card" type="button" data-wall-theme="nature"><span class="mini-wall-swatch theme-nature"></span><span class="mini-wall-meta"><strong>Doğa</strong><small>Yeşil ve ferah</small></span></button>
          <button class="mini-wall-card" type="button" data-wall-theme="sea"><span class="mini-wall-swatch theme-sea"></span><span class="mini-wall-meta"><strong>Deniz</strong><small>Mavi ve serin</small></span></button>
          <button class="mini-wall-card" type="button" data-wall-theme="dark"><span class="mini-wall-swatch theme-dark"></span><span class="mini-wall-meta"><strong>Karanlık</strong><small>Düşük ışık modu</small></span></button>
          <label class="mini-wall-card mini-upload-card" for="mini-wallpaper-upload"><span class="mini-wall-swatch theme-upload">+</span><span class="mini-wall-meta"><strong>Özel JPG Yükle</strong><small>Kendi görselini seç</small></span></label>
        </div>
        <input id="mini-wallpaper-upload" class="mini-hidden-input" type="file" accept="image/jpeg,image/jpg" />
      </section>

      <section class="mini-settings-section">
        <div class="mini-settings-head">
          <div class="mini-pane-title">Hesap</div>
          <div class="mini-pane-copy">Hesap şifresini güncelle veya oturumu kapat.</div>
        </div>
        <div class="mini-account-layout">
          <div class="mini-account-card">
            <div class="mini-account-card-title">Hesap İşlemleri</div>
            <div class="mini-settings-form">
              <label class="mini-label" for="mini-settings-pass1">Yeni Şifre</label>
              <input id="mini-settings-pass1" class="mini-input" type="password" placeholder="Yeni şifre" />
              <label class="mini-label" for="mini-settings-pass2">Şifre Tekrar</label>
              <input id="mini-settings-pass2" class="mini-input" type="password" placeholder="Şifre tekrar" />
              <div class="mini-settings-actions">
                <button class="mini-primary-btn mini-settings-save" type="button" data-account-save="1">Şifreyi Kaydet</button>
                <button class="mini-logout-btn" type="button" data-account-logout="1">Çıkış Yap</button>
              </div>
            </div>
          </div>
          <div class="mini-account-card mini-about-card">
            <div class="mini-account-card-title">Hakkında</div>
            <div class="mini-about-list">
              <div class="mini-about-row"><span>Ürün</span><strong>NanoMage Mini</strong></div>
              <div class="mini-about-row"><span>Sürüm</span><strong>v0.1</strong></div>
              <div class="mini-about-row"><span>Tür</span><strong>Open Source Mini</strong></div>
              <div class="mini-about-row"><span>Yapı</span><strong>PHP / CSS / JS</strong></div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </template>
</body>
</html>