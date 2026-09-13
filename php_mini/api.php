<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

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
