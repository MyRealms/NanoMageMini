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
