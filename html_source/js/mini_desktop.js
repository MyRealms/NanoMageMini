(function () {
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

  const STORAGE_KEYS = {
    wallpaperTheme: 'nmmini_wallpaper_theme',
    wallpaperCustom: 'nmmini_wallpaper_custom',
    accountPassword: 'nmmini_account_password',
    uiMode: 'nmmini_ui_mode'
  };

  const APP_VIEWS = {
    explorer: {
      icon: ICONS.explorer,
      title: "Masaüstüm",
      status: "4 oge",
      rows: [
        { type: "text", name: "hosgeldin.txt", meta: "2 KB" },
        { type: "image", name: "duvar-kagidi.png", meta: "1.4 MB", open: "image" },
        { type: "folder", name: "Taslaklar", meta: "6 oge", open: "folder" },
        { type: "app", name: "Mini Notes", meta: "Uygulama", open: "notes" }
      ]
    },
    notes: {
      icon: ICONS.notes,
      title: "notlar.txt",
      status: "Duzenlenebilir not",
      note: true,
      html:
        '<div class="mini-notepad">' +
        '<textarea class="mini-notepad-editor" data-role="note-editor" spellcheck="false" placeholder="Buraya yaz...">Bugun yapilacaklar\n- NanoMage Mini desktop\n- Coklu pencere\n- Not defteri</textarea>' +
        '</div>'
    },
    settings: {
      icon: ICONS.settings,
      title: "Ayarlar",
      status: "Sistem ayarlari",
      settings: true,
      html:
        '<div class="mini-settings-page">' +
          '<section class="mini-settings-section">' +
            '<div class="mini-settings-head">' +
              '<div class="mini-settings-head-main">' +
                '<div class="mini-pane-title">Duvar Kağıdı</div>' +
                '<div class="mini-pane-copy">Hazır temalardan birini seç veya kendi JPG dosyanı yükle.</div>' +
              '</div>' +
              '<label class="mini-mode-toggle">' +
                '<input type="checkbox" data-ui-mode-toggle="1" />' +
                '<span>Karanlık Mod</span>' +
              '</label>' +
            '</div>' +
            '<div class="mini-wall-grid">' +
              '<button class="mini-wall-card" type="button" data-wall-theme="white">' +
                '<span class="mini-wall-swatch theme-white"></span>' +
                '<span class="mini-wall-meta"><strong>Beyaz</strong><small>Temiz sistem gorunumu</small></span>' +
              '</button>' +
              '<button class="mini-wall-card" type="button" data-wall-theme="sakura">' +
                '<span class="mini-wall-swatch theme-sakura"></span>' +
                '<span class="mini-wall-meta"><strong>Sakura</strong><small>Pembe ve yumusak</small></span>' +
              '</button>' +
              '<button class="mini-wall-card" type="button" data-wall-theme="nature">' +
                '<span class="mini-wall-swatch theme-nature"></span>' +
                '<span class="mini-wall-meta"><strong>Doga</strong><small>Yesil ve ferah</small></span>' +
              '</button>' +
              '<button class="mini-wall-card" type="button" data-wall-theme="sea">' +
                '<span class="mini-wall-swatch theme-sea"></span>' +
                '<span class="mini-wall-meta"><strong>Deniz</strong><small>Mavi ve serin</small></span>' +
              '</button>' +
              '<button class="mini-wall-card" type="button" data-wall-theme="dark">' +
                '<span class="mini-wall-swatch theme-dark"></span>' +
                '<span class="mini-wall-meta"><strong>Karanlık</strong><small>Düşük ışık modu</small></span>' +
              '</button>' +
              '<label class="mini-wall-card mini-upload-card" for="mini-wallpaper-upload">' +
                '<span class="mini-wall-swatch theme-upload">+</span>' +
                '<span class="mini-wall-meta"><strong>Özel JPG Yükle</strong><small>Kendi görselini seç</small></span>' +
              '</label>' +
            '</div>' +
            '<input id="mini-wallpaper-upload" class="mini-hidden-input" type="file" accept="image/jpeg,image/jpg" />' +
          '</section>' +
          '<section class="mini-settings-section">' +
            '<div class="mini-settings-head">' +
              '<div class="mini-pane-title">Hesap</div>' +
              '<div class="mini-pane-copy">Demo hesap sifresini guncelle veya oturumu kapat.</div>' +
            '</div>' +
            '<div class="mini-account-layout">' +
              '<div class="mini-account-card">' +
                '<div class="mini-account-card-title">Hesap Islemleri</div>' +
                '<div class="mini-settings-form">' +
                  '<label class="mini-label" for="mini-settings-pass1">Yeni Sifre</label>' +
                  '<input id="mini-settings-pass1" class="mini-input" type="password" placeholder="Yeni sifre" />' +
                  '<label class="mini-label" for="mini-settings-pass2">Sifre Tekrar</label>' +
                  '<input id="mini-settings-pass2" class="mini-input" type="password" placeholder="Sifre tekrar" />' +
                  '<div class="mini-settings-actions">' +
                    '<button class="mini-primary-btn mini-settings-save" type="button" data-account-save="1">Şifreyi Kaydet</button>' +
                    '<button class="mini-logout-btn" type="button" data-account-logout="1">Çıkış Yap</button>' +
                  '</div>' +
                '</div>' +
              '</div>' +
              '<div class="mini-account-card mini-about-card">' +
                '<div class="mini-account-card-title">Hakkında</div>' +
                '<div class="mini-about-list">' +
                  '<div class="mini-about-row"><span>Urun</span><strong>NanoMage Mini</strong></div>' +
                  '<div class="mini-about-row"><span>Sürüm</span><strong>v0.1</strong></div>' +
                  '<div class="mini-about-row"><span>Tür</span><strong>Open Source Mini</strong></div>' +
                  '<div class="mini-about-row"><span>Yapı</span><strong>HTML / CSS / JS</strong></div>' +
                '</div>' +
              '</div>' +
            '</div>' +
          '</section>' +
        '</div>'
    },
    trash: {
      icon: ICONS.trash,
      title: "Çöp Kutusu",
      status: "Bos",
      html:
        '<div class="mini-pane">' +
        '<div class="mini-pane-title">Çöp Kutusu Boş</div>' +
        '<p class="mini-pane-copy">Silinen oge yok.</p>' +
        '</div>'
    },
    folder: {
      icon: ICONS.folder,
      title: "Taslaklar",
      status: "2 oge",
      rows: [
        { type: "text", name: "fikirler.txt", meta: "1 KB" },
        { type: "text", name: "ui-plani.md", meta: "4 KB" }
      ]
    },
    image: {
      icon: ICONS.image,
      title: "duvar-kagidi.png",
      status: "1 gorsel",
      html:
        '<div class="mini-pane mini-image-pane">' +
        '<div class="mini-image-preview">🖼️</div>' +
        '<div class="mini-pane-copy">Görsel önizleme alanı.</div>' +
        '</div>'
    }
  };

  let nextWindowId = 1;
  let zCounter = 20;
  let dragState = null;
  const windows = new Map();

  function getEl(id) {
    return document.getElementById(id);
  }

  function getTaskbarEl() {
    return getEl('taskbar');
  }

  function getDesktopEl() {
    return getEl('desktop');
  }

  function getBackdropEl() {
    return document.querySelector('.mini-backdrop-desktop');
  }

  function safeGet(key, fallback) {
    try {
      const value = localStorage.getItem(key);
      return value == null ? fallback : value;
    } catch (_) {
      return fallback;
    }
  }

  function safeSet(key, value) {
    try {
      localStorage.setItem(key, value);
    } catch (_) {}
  }

  function safeRemove(key) {
    try {
      localStorage.removeItem(key);
    } catch (_) {}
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

  function applyUiMode(mode) {
    document.body.dataset.uiMode = mode === 'dark' ? 'dark' : 'light';
  }

  function syncWallpaperSelection(scope) {
    const theme = safeGet(STORAGE_KEYS.wallpaperTheme, 'white');
    if (!scope) return;
    scope.querySelectorAll('[data-wall-theme]').forEach(function (btn) {
      btn.classList.toggle('is-active', btn.dataset.wallTheme === theme);
    });
  }

  function setTaskbarVisible(visible) {
    const taskbar = getTaskbarEl();
    if (!taskbar) return;
    taskbar.classList.toggle('is-visible', !!visible);
  }

  function renderRows(rows) {
    return rows.map(function (row) {
      const icon = ICONS[row.type] || ICONS.text;
      const openAttr = row.open ? ' data-open-target="' + row.open + '"' : '';
      return (
        '<button class="row" type="button"' + openAttr + '>' +
          '<div class="mini">' + icon + '</div>' +
          '<div class="name">' + row.name + '</div>' +
          '<div class="meta">' + row.meta + '</div>' +
        '</button>'
      );
    }).join('');
  }

  function clampWindowPosition(left, top, win) {
    const margin = 12;
    const maxLeft = Math.max(margin, window.innerWidth - win.offsetWidth - margin);
    const maxTop = Math.max(margin, window.innerHeight - win.offsetHeight - 96);
    return {
      left: Math.min(Math.max(margin, left), maxLeft),
      top: Math.min(Math.max(margin, top), maxTop)
    };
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

  function getWindowParts(win) {
    return {
      titleIco: win.querySelector('[data-role="title-ico"]'),
      titleText: win.querySelector('[data-role="title-text"]'),
      list: win.querySelector('[data-role="list"]'),
      saveBtn: win.querySelector('[data-action="save"]')
    };
  }

  function setActiveDesktopIcon(app) {
    document.querySelectorAll('#desktop-icons .icon').forEach(function (item) {
      item.classList.toggle('selected', item.dataset.app === app);
    });
  }

  function focusWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;

    windows.forEach(function (item, id) {
      item.win.classList.toggle('active', id === winId);
    });

    zCounter += 1;
    record.win.style.zIndex = String(zCounter);
    renderDock();
  }

  function downloadTextFile(filename, content) {
    const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(function () {
      URL.revokeObjectURL(url);
    }, 0);
  }

  function closeWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    if (dragState && dragState.winId === winId) stopWindowDrag();
    record.win.remove();
    windows.delete(winId);
    renderDock();
  }

  function minimizeWindow(winId) {
    const record = windows.get(winId);
    if (!record) return;
    record.minimized = true;
    record.win.classList.add('is-minimized');
    renderDock();
  }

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

  function bindRowOpeners(record) {
    record.win.querySelectorAll('[data-open-target]').forEach(function (item) {
      item.addEventListener('click', function () {
        openMiniApp(item.dataset.openTarget || 'explorer');
      });
    });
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
      downloadTextFile('notlar.txt', content);
    };
  }

  function bindSettingsActions(record) {
    if (record.app !== 'settings') return;
    const scope = record.win;
    syncWallpaperSelection(scope);
    const modeToggle = scope.querySelector('[data-ui-mode-toggle]');
    if (modeToggle) {
      modeToggle.checked = safeGet(STORAGE_KEYS.uiMode, 'light') === 'dark';
      modeToggle.addEventListener('change', function () {
        const nextMode = modeToggle.checked ? 'dark' : 'light';
        safeSet(STORAGE_KEYS.uiMode, nextMode);
        applyUiMode(nextMode);
      });
    }

    scope.querySelectorAll('[data-wall-theme]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const theme = btn.dataset.wallTheme || 'white';
        safeSet(STORAGE_KEYS.wallpaperTheme, theme);
        safeRemove(STORAGE_KEYS.wallpaperCustom);
        applyWallpaperTheme(theme, '');
        syncWallpaperSelection(scope);
      });
    });

    const upload = scope.querySelector('#mini-wallpaper-upload');
    if (upload) {
      upload.addEventListener('change', function () {
        const file = upload.files && upload.files[0];
        if (!file) return;
        if (!/^image\/jpe?g$/i.test(file.type)) {
          upload.value = '';
          return;
        }
        const reader = new FileReader();
        reader.onload = function () {
          const dataUrl = typeof reader.result === 'string' ? reader.result : '';
          safeSet(STORAGE_KEYS.wallpaperTheme, 'white');
          safeSet(STORAGE_KEYS.wallpaperCustom, dataUrl);
          applyWallpaperTheme('white', dataUrl);
          syncWallpaperSelection(scope);
        };
        reader.readAsDataURL(file);
      });
    }

    const saveBtn = scope.querySelector('[data-account-save]');
    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        const pass1 = scope.querySelector('#mini-settings-pass1');
        const pass2 = scope.querySelector('#mini-settings-pass2');
        const value1 = pass1 ? pass1.value.trim() : '';
        const value2 = pass2 ? pass2.value.trim() : '';
        if (value1.length < 4) return;
        if (value1 !== value2) return;
        safeSet(STORAGE_KEYS.accountPassword, value1);
        if (pass1) pass1.value = '';
        if (pass2) pass2.value = '';
      });
    }

    const logoutBtn = scope.querySelector('[data-account-logout]');
    if (logoutBtn) {
      logoutBtn.addEventListener('click', function () {
        window.location.href = './login.html';
      });
    }
  }

  function renderWindowContent(record, app) {
    const view = APP_VIEWS[app] || APP_VIEWS.explorer;
    const parts = getWindowParts(record.win);
    record.app = app;
    parts.titleIco.textContent = view.icon;
    parts.titleText.textContent = view.title;
    parts.list.innerHTML = view.rows ? renderRows(view.rows) : (view.html || '');
    bindRowOpeners(record);
    bindNoteSave(record);
    bindSettingsActions(record);
  }

  function renderDock() {
    const host = getEl('taskbar-windows');
    if (!host) return;
    const entries = Array.from(windows.entries());
    if (!entries.length) {
      host.innerHTML = '';
      setTaskbarVisible(false);
      setActiveDesktopIcon('');
      return;
    }

    setTaskbarVisible(true);
    host.innerHTML = entries.map(function (entry) {
      const winId = entry[0];
      const record = entry[1];
      const label = LABELS[record.app] || 'Pencere';
      const icon = ICONS[record.app] || ICONS.explorer;
      const activeClass = record.win.classList.contains('active') ? ' active' : '';
      const minimizedClass = record.minimized ? ' minimized' : '';
      return (
        '<button class="taskbar-win-btn' + activeClass + minimizedClass + '" type="button" data-win-id="' + winId + '" title="' + label + '">' +
          '<span class="taskbar-win-icon">' + icon + '</span>' +
        '</button>'
      );
    }).join('');

    host.querySelectorAll('[data-win-id]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const winId = btn.dataset.winId;
        const record = windows.get(winId);
        if (!record) return;
        if (record.minimized) restoreWindow(winId);
        else focusWindow(winId);
      });
    });
  }

  function onWindowDragMove(event) {
    if (!dragState) return;
    const record = windows.get(dragState.winId);
    if (!record) return;
    const nextLeft = event.clientX - dragState.offsetX;
    const nextTop = event.clientY - dragState.offsetY;
    const pos = clampWindowPosition(nextLeft, nextTop, record.win);
    record.win.style.left = pos.left + 'px';
    record.win.style.top = pos.top + 'px';
  }

  function stopWindowDrag() {
    if (!dragState) return;
    dragState = null;
    document.removeEventListener('pointermove', onWindowDragMove);
    document.removeEventListener('pointerup', stopWindowDrag);
  }

  function bindWindowShell(record) {
    const bar = record.win.querySelector('.titlebar');
    const min = record.win.querySelector('[data-action="minimize"]');
    const max = record.win.querySelector('[data-action="maximize"]');
    const close = record.win.querySelector('[data-action="close"]');

    record.win.addEventListener('pointerdown', function () {
      focusWindow(record.id);
    });

    if (min) {
      min.addEventListener('click', function () {
        minimizeWindow(record.id);
      });
    }

    if (max) {
      max.addEventListener('click', function () {
        toggleMaximizeWindow(record.id);
      });
    }

    if (close) {
      close.addEventListener('click', function () {
        closeWindow(record.id);
      });
    }

    if (bar) {
      bar.addEventListener('pointerdown', function (event) {
        if (event.button !== 0) return;
        if (event.target.closest('.titlebar-actions')) return;
        if (record.win.classList.contains('maximized')) return;

        const rect = record.win.getBoundingClientRect();
        dragState = {
          winId: record.id,
          offsetX: event.clientX - rect.left,
          offsetY: event.clientY - rect.top
        };
        focusWindow(record.id);
        document.addEventListener('pointermove', onWindowDragMove);
        document.addEventListener('pointerup', stopWindowDrag);
      });
    }
  }

  function createWindow(app) {
    const tpl = getEl('window-template');
    const desktop = getDesktopEl();
    if (!tpl || !desktop) return null;

    const fragment = tpl.content.cloneNode(true);
    const win = fragment.firstElementChild;
    const winId = 'mini-win-' + nextWindowId++;
    win.dataset.winId = winId;
    desktop.appendChild(win);

    const record = {
      id: winId,
      app: app,
      minimized: false,
      win: win
    };

    windows.set(winId, record);
    bindWindowShell(record);
    renderWindowContent(record, app);
    win.classList.remove('hidden');
    centerWindow(win, windows.size - 1);
    focusWindow(winId);
    renderDock();
    return record;
  }

  function openMiniApp(app) {
    const record = createWindow(app);
    if (!record) return;
    setActiveDesktopIcon(app);
  }

  function bindOpeners() {
    document.querySelectorAll('#desktop-icons [data-app]').forEach(function (item) {
      item.addEventListener('click', function () {
        openMiniApp(item.dataset.app || 'explorer');
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    const theme = safeGet(STORAGE_KEYS.wallpaperTheme, 'white');
    const custom = safeGet(STORAGE_KEYS.wallpaperCustom, '');
    const uiMode = safeGet(STORAGE_KEYS.uiMode, 'light');
    applyUiMode(uiMode);
    applyWallpaperTheme(theme, custom);
    bindOpeners();
    renderDock();
  });
})();
