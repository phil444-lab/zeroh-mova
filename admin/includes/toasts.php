<?php
// Toasts Bootstrap 5 (remplacent les alerts de confirmation/flash).
// Une page empile ses messages avant d'inclure le footer :
//   $toasts[] = ['message' => 'Enregistré.', 'variant' => 'success'];
// variant : success | danger | warning | info — delay optionnel en ms.
// Un helper global zmToast(message, variant) permet aussi d'en créer
// après le chargement (AJAX, actions JS).
$toasts = $toasts ?? [];
?>
<div class="toast-container position-fixed top-0 end-0 p-3" id="zmToasts" style="z-index:2000;">
  <?php foreach ($toasts as $t): ?>
    <div class="toast align-items-center text-bg-<?= e($t['variant'] ?? 'success') ?> border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="<?= (int) ($t['delay'] ?? 4000) ?>">
      <div class="d-flex">
        <div class="toast-body"><?= $t['message'] ?? '' ?></div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<script>
(function () {
  'use strict';
  function show(el) {
    if (window.bootstrap && el) { new window.bootstrap.Toast(el).show(); }
  }
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#zmToasts .toast').forEach(show);
  });
  window.zmToast = function (message, variant, delay) {
    var container = document.getElementById('zmToasts');
    if (!container) { return; }
    var el = document.createElement('div');
    el.className = 'toast align-items-center text-bg-' + (variant || 'success') + ' border-0 shadow';
    el.setAttribute('role', 'alert');
    el.setAttribute('aria-live', 'assertive');
    el.setAttribute('aria-atomic', 'true');
    el.setAttribute('data-bs-delay', String(delay || 4000));
    el.innerHTML = '<div class="d-flex"><div class="toast-body"></div>'
      + '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button></div>';
    el.querySelector('.toast-body').textContent = message;
    container.appendChild(el);
    show(el);
  };
})();
</script>