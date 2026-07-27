// ZEROH MOVA — theme.js (bascule thème clair/sombre)

(function () {
  function iconFor(theme) {
    return theme === 'light' ? 'bi bi-moon-stars-fill' : 'bi bi-sun-fill';
  }

  function applyIcons(theme) {
    document.querySelectorAll('.theme-toggle i').forEach(function (icon) {
      icon.className = iconFor(theme);
    });
  }

  function setTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    try { localStorage.setItem('zm-theme', theme); } catch (e) {}
    applyIcons(theme);
  }

  document.addEventListener('DOMContentLoaded', function () {
    var current = document.documentElement.getAttribute('data-theme') || 'dark';
    applyIcons(current);

    document.querySelectorAll('.theme-toggle').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var now = document.documentElement.getAttribute('data-theme') || 'dark';
        var next = now === 'dark' ? 'light' : 'dark';
        setTheme(next);
        // Les graphiques Chart.js sont dessinés sur canvas avec les couleurs figées au
        // chargement : on recharge la page pour qu'ils reprennent les bonnes couleurs.
        if (document.querySelector('canvas')) {
          location.reload();
        }
      });
    });
  });
})();
