// ZEROH MOVA — main.js

// Base d'URL des endpoints API, exposée par site-footer.php (ex. '/').
// Fallback racine : les chemins relatifs casserait depuis des sous-dossiers
// (ex. /account/dashboard.php).
window.ZM_BASE_URL = window.ZM_BASE_URL || '/';

console.log('[ZEROH MOVA] main.js chargé');
document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.getElementById('navToggle');
  var nav = document.getElementById('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      nav.classList.toggle('open');
    });
  }

  document.querySelectorAll('[data-add-to-cart]').forEach(function (card) {
    var sizeButtons = card.querySelectorAll('.size-btn');
    var addBtn = card.querySelector('[data-add-btn]');
    var selectedSize = null;

    sizeButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        sizeButtons.forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        selectedSize = btn.dataset.size;
        if (addBtn) addBtn.disabled = false;
      });
    });

    // Sélecteur de quantité (page produit) : borné 1..20, comme le panier.
    var qtyWrap = card.querySelector('[data-pdp-qty]');
    var qtyValueEl = qtyWrap ? qtyWrap.querySelector('[data-pdp-qty-value]') : null;
    var qty = 1;

    if (qtyWrap) {
      qtyWrap.querySelectorAll('[data-pdp-step]').forEach(function (b) {
        b.addEventListener('click', function () {
          var step = parseInt(b.dataset.pdpStep, 10) || 0;
          var next = Math.min(20, Math.max(1, qty + step));
          if (next === qty) return;
          qty = next;
          if (qtyValueEl) qtyValueEl.textContent = qty;
        });
      });
    }

    if (addBtn) {
      addBtn.addEventListener('click', function () {
        if (!selectedSize) {
          showToast('Choisis une taille.', 'warning');
          return;
        }
        addBtn.disabled = true;
        var productId = card.dataset.productId;

        fetch(window.ZM_BASE_URL + 'api/cart_add.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: 'product_id=' + encodeURIComponent(productId) + '&size=' + encodeURIComponent(selectedSize) + '&qty=' + qty
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            addBtn.disabled = false;
            if (data.ok) {
              showToast(qty > 1 ? qty + ' articles ajout\u00E9s au panier !' : 'Ajout\u00E9 au panier !', 'success');
              updateCartCount(data.count);
            } else {
              showToast(data.error || 'Erreur.', 'error');
            }
          })
          .catch(function () {
            addBtn.disabled = false;
            showToast('Erreur réseau.', 'error');
          });
      });
    }
  });

  document.querySelectorAll('.zm-qty-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var form = btn.closest('form.zm-qty-form');
      if (!form) return;

      var csrfInput = form.querySelector('input[name="csrf_token"]');
      var keyInput = form.querySelector('input[name="key"]');
      if (!csrfInput || !keyInput) return;

      var step = parseInt(btn.dataset.step, 10) || 0;
      var qtyEl = form.querySelector('.zm-qty-value');
      var current = qtyEl ? parseInt(qtyEl.textContent, 10) : 0;
      var next = current + step;
      if (next < 0) next = 0;
      if (next > 20) next = 20;
      if (next === current) return;

      var formData = new URLSearchParams();
      formData.set('csrf_token', csrfInput.value);
      formData.set('key', keyInput.value);
      formData.set('qty', next);
      var country = document.getElementById('ship-country');
      if (country) formData.set('country', country.value);

      fetch(window.ZM_BASE_URL + 'api/cart_update.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData.toString()
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res.ok) return;
          updateCartCount(res.count);

          var item = form.closest('.zm-cart-item');
          if (res.removed) {
            if (item && item.parentNode) item.parentNode.removeChild(item);
            // Plus aucune ligne → recharge pour afficher l'état panier vide
            var remaining = document.querySelectorAll('.zm-cart-item').length;
            if (remaining === 0) { window.location.reload(); return; }
          } else {
            if (qtyEl) qtyEl.textContent = res.qty;
            var lineTotalEl = document.getElementById('line-subtotal-' + keyInput.value);
            if (lineTotalEl) lineTotalEl.textContent = formatPrice(res.line_subtotal);
          }
          updateSummary(res);
        })
        .catch(function () { window.location.reload(); });
    });
  });
});

function updateCartCount(count) {
  var el = document.getElementById('cart-count');
  if (!el) return;
  el.textContent = count;
  if (count > 0) {
    el.classList.remove('d-none');
  } else {
    el.classList.add('d-none');
  }
}

function formatPrice(n) {
  var s = n.toFixed(2).replace('.', ',');
  s = s.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1\u00A0');
  return s + '\u00A0\u20AC';
}

function updateSummary(res) {
  var s = document.getElementById('sum-subtotal');
  if (s) s.textContent = formatPrice(res.subtotal);

  var dEl = document.getElementById('sum-discount');
  var dVal = document.getElementById('sum-discount-val');
  if (dEl && dVal) {
    if (res.discount > 0) {
      dVal.textContent = '\u2212' + formatPrice(res.discount);
      dEl.style.display = '';
    } else {
      dEl.style.display = 'none';
    }
  }

  var t = document.getElementById('sum-total');
  if (t) t.textContent = formatPrice(res.total);

  var shippingRow = document.getElementById('sum-shipping-row');
  var shipping = document.getElementById('sum-shipping');
  if (shippingRow && shipping) {
    if (res.shipping === null || typeof res.shipping === 'undefined') {
      shippingRow.style.display = 'none';
    } else {
      shipping.textContent = formatPrice(res.shipping);
      shippingRow.style.display = '';
    }
  }
}

function showToast(message, type) {
  var container = document.getElementById('zm-toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'zm-toast-container';
    container.className = 'zm-toast-container';
    container.setAttribute('aria-live', 'polite');
    document.body.appendChild(container);
  }

  var toast = document.createElement('div');
  toast.className = 'zm-toast ' + (type || 'info');

  var icon = document.createElement('i');
  // Icônes Bootstrap Icons (police d'icônes, centrage fiable) plutôt que des
  // caractères texte dont le glyphe flotte dans le cercle selon la police.
  icon.className = 'zm-toast-icon bi ' + (type === 'success' ? 'bi-check-lg'
    : (type === 'error' ? 'bi-x-lg' : 'bi-exclamation-lg'));
  icon.setAttribute('aria-hidden', 'true');

  var text = document.createElement('span');
  text.textContent = message;

  toast.appendChild(icon);
  toast.appendChild(text);
  container.appendChild(toast);

  console.log('[ZEROH MOVA] toast affiché :', type, '-', message);

  // Disparition automatique
  setTimeout(function () {
    if (container.contains(toast)) container.removeChild(toast);
  }, 2600);
}

// ---------------------------------------------------------------------
// Messages flash serveur (session) : rendus en toast au chargement.
// Les pages déposent un div invisible <div data-zm-flash="message"
// data-zm-flash-type="error"> au lieu d'un bloc d'alerte statique dans
// le flux de la page (ex. erreurs de checkout, code promo, suivi).
// ---------------------------------------------------------------------
document.addEventListener('DOMContentLoaded', function () {
  var flashes = document.querySelectorAll('[data-zm-flash]');
  for (var i = 0; i < flashes.length; i++) {
    showToast(flashes[i].getAttribute('data-zm-flash'),
      flashes[i].getAttribute('data-zm-flash-type') || 'info');
  }
});

// ---------------------------------------------------------------------
// Suivi de commande : la carte à droite se remplit sans recharger la page
// (clic sur « Suivre » dans le tableau, ou recherche manuelle)
// ---------------------------------------------------------------------
(function () {
  const zone = document.getElementById('suivi-card-zone');
  if (!zone) return;

  // Jeton CSRF : formulaire de suivi s'il existe, sinon n'importe quel champ
  // caché de la page (ex. dashboard client avec les boutons « Suivre »).
  const csrfInput = document.querySelector('#suivi-manual-form input[name="csrf_token"]')
    || document.querySelector('input[name="csrf_token"]');

  async function track(orderNumber, email, btn) {
    const fd = new FormData();
    fd.append('order_number', orderNumber);
    if (email) fd.append('email', email);
    if (csrfInput) fd.append('csrf_token', csrfInput.value);

    const original = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.textContent = '...'; }
    try {
      const res = await fetch(window.ZM_BASE_URL + 'api/order_details.php', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      const data = await res.json();
      if (data.ok) {
        zone.innerHTML = data.html;
        if (typeof AOS !== 'undefined' && AOS.refreshHard) AOS.refreshHard();
      } else {
        showToast(data.error || 'Commande introuvable.', 'error');
      }
    } catch (err) {
      showToast('Erreur réseau.', 'error');
    } finally {
      if (btn) { btn.disabled = false; btn.innerHTML = original; }
    }
  }

  // Boutons « Suivre » du tableau (commandes du client connecté)
  document.querySelectorAll('.js-track-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      track(btn.dataset.order, btn.dataset.email || '', btn);
    });
  });

  // Recherche manuelle (numéro + email) — interceptée en AJAX, POST sinon
  const manual = document.getElementById('suivi-manual-form');
  if (manual) {
    manual.addEventListener('submit', function (e) {
      e.preventDefault();
      track(
        manual.order_number.value.trim(),
        manual.email.value.trim(),
        manual.querySelector('button[type="submit"]')
      );
    });
  }
})();

/* ============================================================
   FICHE PRODUIT — galerie bornee a la hauteur des details
   La colonne d'images (gauche) ne depasse jamais la hauteur de
   la colonne de details (droite) : max-height synchronise via
   ResizeObserver, scroll interne fin si plus d'images.
   ============================================================ */
(function () {
  'use strict';

  var gallery = document.querySelector('[data-pdp-gallery]');
  var details = document.querySelector('[data-pdp-details]');
  if (!gallery || !details || typeof ResizeObserver === 'undefined') {
    return; // sans JS ou page non concernee : empilement vertical standard
  }

  function zmSyncGalleryHeight() {
    if (window.innerWidth < 992) {
      gallery.style.maxHeight = ''; // mobile : grille 2 colonnes compacte
      return;
    }
    var h = details.offsetHeight;
    if (h > 0) {
      gallery.style.maxHeight = Math.round(h) + 'px';
    }
  }

  new ResizeObserver(zmSyncGalleryHeight).observe(details);
  window.addEventListener('resize', zmSyncGalleryHeight);
  window.addEventListener('load', zmSyncGalleryHeight);
  zmSyncGalleryHeight();
})();
