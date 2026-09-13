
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
