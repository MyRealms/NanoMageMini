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
    return fetch('./api.php?action=' + encodeURIComponent(action), {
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
  function imageStreamUrl(path) { return './image.php?path=' + encodeURIComponent(path || '') + '&v=' + Date.now(); }
  function downloadUrl(path) { return './download.php?path=' + encodeURIComponent(path || ''); }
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
