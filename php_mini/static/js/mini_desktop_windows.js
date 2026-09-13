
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
