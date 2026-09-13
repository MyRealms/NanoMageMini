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
