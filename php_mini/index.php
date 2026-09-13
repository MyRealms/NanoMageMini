<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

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
      <link rel="stylesheet" href="./static/css/mini_base.css" />
      <link rel="stylesheet" href="./static/css/mini_login.css" />
      <script src="./static/js/mini_shared.js" defer></script>
      <script src="./static/js/mini_login.js" defer></script>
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
  <link rel="stylesheet" href="./static/css/mini_base.css" />
  <link rel="stylesheet" href="./static/css/mini_desktop.css" />
  <script>window.NanoMageMiniSession = <?= json_encode($sessionPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
  <script src="./static/js/mini_shared.js" defer></script>
  <script src="./static/js/mini_desktop_core.js" defer></script>
  <script src="./static/js/mini_desktop_settings.js" defer></script>
  <script src="./static/js/mini_desktop_files.js" defer></script>
  <script src="./static/js/mini_desktop_windows.js" defer></script>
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
