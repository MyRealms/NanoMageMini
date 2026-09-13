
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
