(function () {
  const EMOJI_SETS = [
    ['✨', '🪄', '💿', '🧿', '🫧', '⭐'],
    ['🌙', '☁️', '🪐', '💠', '🔹', '❄️'],
    ['🎯', '🧩', '🫐', '🔵', '⚪', '🪙'],
    ['🍥', '🧶', '🌼', '🪷', '🔸', '🟠'],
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

  function bindMiniLogin() {
    const form = document.getElementById('mini-login-form');
    if (!form) return;
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      window.location.href = './desktop.html';
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    renderEmojiTargets();
    bindMiniLogin();
  });
})();
