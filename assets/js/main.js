// ZEROH MOVA — main.js

// Base d'URL des endpoints API, exposée par site-footer.php (ex. '/').
// Fallback racine : les chemins relatifs casserait depuis des sous-dossiers
// (ex. /account/dashboard.php).
window.ZM_BASE_URL = window.ZM_BASE_URL || '/';
// Jeton CSRF injecté par site-footer.php (window.ZM_CSRF), pour les fetch().
window.ZM_CSRF = window.ZM_CSRF || '';


document.addEventListener('DOMContentLoaded', function () {

  // -------------------------------------------------------------------
  // Bouton « en cours d'envoi » sur les formulaires qui naviguent
  // -------------------------------------------------------------------
  // « Envoyer le message », « Passer commande », « Valider ma commande »…
  // : le navigateur part vers le serveur, qui peut mettre une seconde à
  // répondre. Sans retour visuel, le bouton ne bouge pas et l'utilisateur
  // reclique (donc en double). On ajoute donc un état « chargement »
  // au bouton qui a déclenché l'envoi.
  //
  // Volontairement minimal : UNE classe CSS (`.zm-btn-loading`, anneau
  // déjà défini en CSS) et rien d'autre : pas de HTML reconstruit, pas de
  // minuterie, pas de blocage du thread. Le libellé reste affiché, donc
  // le bouton ne change pas de largeur et ne saute pas sous le curseur.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.tagName !== 'FORM') return;

    // Formulaires gérés en AJAX (recherche de commande, quantité) : ils
    // appellent preventDefault(), le navigateur ne navigue pas, donc
    // aucune attente visible — l'anneau serait trompeur. Ce listener est
    // en phase de bulle, donc après le leur : defaultPrevented est à jour.
    if (e.defaultPrevented) return;
    // Formulaires envoyés par un autre mécanisme (upload, cible parente).
    if (form.target && form.target !== '_self') return;

    // Le bouton réellement cliqué (e.submitter) plutôt que le premier
    // trouvé dans le formulaire : un formulaire peut en contenir plusieurs.
    var btn = e.submitter
      || form.querySelector('button[type="submit"], input[type="submit"]');
    // `data-zm-no-loading` permet de désactiver l'effet au cas par cas.
    if (!btn || btn.dataset.zmNoLoading !== undefined) return;

    // Une seule classe : c'est `.zm-btn-loading` qui pose `pointer-events:
    // none` (anti double-clic), l'opacité et l'anneau.
    btn.classList.add('zm-btn-loading');
  });

  // Retour arrière depuis le cache du navigateur (« pageshow » avec
  // persisted) : la page est restaurée à l'identique, mais le bouton est
  // resté en état « chargement ». On le remet à l'état normal.
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    document.querySelectorAll('.zm-btn-loading').forEach(function (btn) {
      btn.classList.remove('zm-btn-loading');
    });
  });

  // Filtres catégories de la boutique : sur mobile la rangée défile
  // horizontalement (voir style.css ≤ 768 px). On amène la catégorie
  // ACTIVE dans le champ de vision au chargement — sans `scrollIntoView`,
  // qui ferait aussi bouger le scroll VERTICAL de la page. On règle
  // `scrollLeft` à la main : seul le défilement horizontal bouge.
  var catFilters = document.querySelector('.zm-cat-filters');
  if (catFilters && catFilters.scrollWidth > catFilters.clientWidth) {
    var activeCat = catFilters.querySelector('.zm-cat-filter.active');
    if (activeCat) {
      catFilters.scrollLeft =
        activeCat.offsetLeft - (catFilters.clientWidth - activeCat.clientWidth) / 2;
    }
  }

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
          body: 'product_id=' + encodeURIComponent(productId)
            + '&size=' + encodeURIComponent(selectedSize)
            + '&qty=' + qty
            + '&csrf_token=' + encodeURIComponent(window.ZM_CSRF)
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

  // Boutons quantité du panier.

  // Deux ralentissements corrigés ici :
  // 1. enchaînement rapide des clics : chaque appel HTTP partait, les
  //    réponses pouvaient se chevaucher et revenir dans le désordre
  //    (quantité affichée fausse). On n'envoie plus la requête tant que la
  //    précédente n'est pas terminée, et on rejoue le clic après ;
  // 2. l'utilisateur n'avait AUCUN retour pendant l'aller-retour réseau
  //    (bouton qui ne bougeait pas). La nouvelle quantité s'affiche
  //    immédiatement et le bouton passe en « en cours », puis on confirme
  //    (ou on restaure la valeur réelle) quand le serveur répond.
  document.querySelectorAll('.zm-qty-btn').forEach(function (btn) {
    var busy = false;   // une requête en cours ?
    var again = false;  // un clic est arrivé pendant la requête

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

      // Retour visuel immédiat : la quantité affichée change tout de suite,
      // sans attendre l'aller-retour réseau.
      if (qtyEl) qtyEl.textContent = next;
      btn.classList.add('zm-busy');

      // Requête encore en vol : on ne la relance pas en parallèle (les
      // réponses pourraient revenir dans le désordre), on note qu'il
      // faudra renvoyer la nouvelle valeur une fois la première revenue.
      if (busy) { again = true; return; }
      send();
    });

    function send() {
      var form = btn.closest('form.zm-qty-form');
      var csrfInput = form.querySelector('input[name="csrf_token"]');
      var keyInput = form.querySelector('input[name="key"]');
      var qtyEl = form.querySelector('.zm-qty-value');
      // La valeur affichée EST la valeur demandée : elle a déjà été mise à
      // jour au clic, on n'a plus qu'à la renvoyer.
      var target = qtyEl ? parseInt(qtyEl.textContent, 10) : 0;

      var formData = new URLSearchParams();
      formData.set('csrf_token', csrfInput.value);
      formData.set('key', keyInput.value);
      formData.set('qty', target);
      var country = document.getElementById('ship-country');
      if (country) formData.set('country', country.value);

      busy = true;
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
          // Quelle que soit la réponse, on recale l'affichage sur ce que le
          // serveur a réellement enregistré (bornes 0-20, suppression…),
          // pour ne jamais laisser une valeur optimiste divergente.
          if (qtyEl && typeof res.qty !== 'undefined') qtyEl.textContent = res.qty;
          if (!res.ok) return;

          updateCartCount(res.count);

          var item = form.closest('.zm-cart-item');
          if (res.removed) {
            if (item && item.parentNode) item.parentNode.removeChild(item);
            // Plus aucune ligne → recharge pour afficher l'état panier vide
            var remaining = document.querySelectorAll('.zm-cart-item').length;
            if (remaining === 0) { window.location.reload(); return; }
          } else {
            var lineTotalEl = document.getElementById('line-subtotal-' + keyInput.value);
            if (lineTotalEl) lineTotalEl.textContent = formatPrice(res.line_subtotal);
          }
          updateSummary(res);
        })
        .catch(function () { window.location.reload(); })
        .then(function () {
          busy = false;
          btn.classList.remove('zm-busy');
          // Un clic a été fait pendant l'appel : la valeur affichée a
          // changé, on la renvoie maintenant.
          if (again) { again = false; send(); }
        });
    }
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

  // Disparition automatique.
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

/* ============================================================
   LIGHTBOX — visionneuse d'images plein écran
   Toute <img data-lightbox="groupe"> devient cliquable : clic =
   ouverture dans un overlay sombre, avec navigation (précédente /
   suivante), clavier (Échap, ←, →) et fermeture au clic sur le
   fond. Aucune dépendance externe : le DOM de la lightbox est
   construit à la demande au premier clic.
   Activation : ajouter simplement l'attribut data-lightbox
   (avec un nom de groupe, ex. data-lightbox="pdp") sur les
   images voulues. Les images d'un même groupe forment une série
   navigable, dans l'ordre du document.
   ============================================================ */
(function () {
  'use strict';

  // Sélection déléguée : on écoute les clics sur le document entier et on
  // remonte à l'image cliquée via closest(). Cela couvre aussi les images
  // injectées après le chargement de la page.
  var overlay = null;
  var imgEl = null;
  var captionEl = null;
  var counterEl = null;
  var btnPrev = null;
  var btnNext = null;
  var btnClose = null;
  var serie = [];   // images du groupe courant (mêmes data-lightbox)
  var index = 0;    // image affichée dans la série
  var lastFocus = null; // élément à restituer le focus à la fermeture

  function buildOverlay() {
    overlay = document.createElement('div');
    overlay.className = 'zm-lightbox';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Visionneuse d\'images');
    overlay.hidden = true;

    // Structure : image + légende + compteur + 3 boutons (fermer,
    // précédente, suivante). Les <i class="bi"> réutilisent Bootstrap
    // Icons déjà chargé par site-header.php.
    overlay.innerHTML =
      '<div class="zm-lightbox-inner">' +
        '<img class="zm-lightbox-img" alt="">' +
        '<p class="zm-lightbox-caption"></p>' +
      '</div>' +
      '<span class="zm-lightbox-counter" aria-hidden="true"></span>' +
      '<button type="button" class="zm-lightbox-btn zm-lightbox-close" aria-label="Fermer">' +
        '<i class="bi bi-x-lg"></i>' +
      '</button>' +
      '<button type="button" class="zm-lightbox-btn zm-lightbox-prev" aria-label="Image précédente">' +
        '<i class="bi bi-chevron-left"></i>' +
      '</button>' +
      '<button type="button" class="zm-lightbox-btn zm-lightbox-next" aria-label="Image suivante">' +
        '<i class="bi bi-chevron-right"></i>' +
      '</button>';

    document.body.appendChild(overlay);

    imgEl = overlay.querySelector('.zm-lightbox-img');
    captionEl = overlay.querySelector('.zm-lightbox-caption');
    counterEl = overlay.querySelector('.zm-lightbox-counter');
    btnPrev = overlay.querySelector('.zm-lightbox-prev');
    btnNext = overlay.querySelector('.zm-lightbox-next');
    btnClose = overlay.querySelector('.zm-lightbox-close');

    // Fermeture : clic sur le fond ou sur l'image (attente commune d'une
    // lightbox), ou bouton ✕.
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay || e.target === imgEl ||
          e.target === btnClose || btnClose.contains(e.target)) {
        close();
      }
    });
    btnPrev.addEventListener('click', function () { step(-1); });
    btnNext.addEventListener('click', function () { step(1); });
  }

  function serieOf(img) {
    // Toutes les images partageant le même data-lightbox forment la
    // série navigable, dans l'ordre du document.
    var group = img.getAttribute('data-lightbox');
    var all = document.querySelectorAll('img[data-lightbox="' + group + '"]');
    return Array.prototype.slice.call(all);
  }

  function show(i) {
    if (!serie.length) return;
    index = (i + serie.length) % serie.length; // boucle circulaire
    var img = serie[index];

    // Source pleine taille : data-lightbox-src si fournie (ex. variante
    // non recadrée), sinon la source déjà chargée par le navigateur.
    imgEl.src = img.getAttribute('data-lightbox-src') || img.currentSrc || img.src;
    imgEl.alt = img.alt || '';

    var caption = img.getAttribute('data-lightbox-caption') || img.alt || '';
    captionEl.textContent = caption;
    captionEl.hidden = !caption;

    if (serie.length > 1) {
      counterEl.textContent = (index + 1) + ' / ' + serie.length;
      btnPrev.hidden = false;
      btnNext.hidden = false;
    } else {
      counterEl.textContent = '';
      btnPrev.hidden = true;
      btnNext.hidden = true;
    }

    // Préchargement des voisines pour une navigation instantanée.
    [index + 1, index - 1].forEach(function (n) {
      var j = (n + serie.length) % serie.length;
      var preload = new Image();
      preload.src = serie[j].getAttribute('data-lightbox-src')
        || serie[j].currentSrc || serie[j].src;
    });
  }

  function step(delta) {
    show(index + delta);
  }

  function open(img) {
    if (!overlay) buildOverlay();
    serie = serieOf(img);
    lastFocus = document.activeElement;
    overlay.hidden = false;
    // Double rAF : laisser le navigateur prendre en compte display:flex
    // avant d'animer l'opacité (sinon pas de transition).
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        overlay.classList.add('is-open');
      });
    });
    document.documentElement.style.overflow = 'hidden'; // anti-scroll arrière-plan
    show(serie.indexOf(img));
    btnClose.focus();
  }

  function close() {
    if (!overlay) return;
    overlay.classList.remove('is-open');
    document.documentElement.style.overflow = '';
    // Fin de la transition avant de masquer (display:none) : sinon
    // l'opacité ne pourrait plus être animée à la réouverture.
    var hide = function () {
      overlay.hidden = true;
      imgEl.removeAttribute('src');
    };
    overlay.addEventListener('transitionend', hide, { once: true });
    // Filet de sécurité si la transition ne se déclenche pas.
    setTimeout(function () {
      if (overlay && !overlay.hidden) hide();
    }, 350);
    if (lastFocus && typeof lastFocus.focus === 'function') {
      lastFocus.focus();
    }
  }

  document.addEventListener('click', function (e) {
    var img = e.target.closest ? e.target.closest('img[data-lightbox]') : null;
    if (!img) return;
    e.preventDefault();
    open(img);
  });

  // Ouverture et navigation au clavier quand la lightbox est ouverte.
  document.addEventListener('keydown', function (e) {
    if (!overlay || overlay.hidden) return;
    if (e.key === 'Escape') { close(); }
    else if (e.key === 'ArrowLeft') { step(-1); }
    else if (e.key === 'ArrowRight') { step(1); }
  });

  // Focus clavier direct sur une image (Tab) : Entrée/Espace ouvre.
  document.addEventListener('keypress', function (e) {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    var img = e.target.closest ? e.target.closest('img[data-lightbox]') : null;
    if (!img) return;
    e.preventDefault();
    open(img);
  });
})();
