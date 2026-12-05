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
    // Détection fiable du bonnet Mova Cap (taille unique TU) : attribut data
    // explicite posé par le PHP. On ne se fie PAS à sizeButtons.length qui
    // pourrait être faussée par un cache ou un rendu DOM différent (iOS).
    var isMovaCap = card.dataset.isMovcap === '1';

    // Le bouton "Ajouter au panier" est activé d'emblée pour les bonnets
    // (pas de taille à choisir). Pour les autres produits, il se déverrouille
    // dès qu'une taille est cliquée ci-dessous.
    if (isMovaCap && addBtn) {
      selectedSize = 'TU';
      addBtn.disabled = false;
    }

    sizeButtons.forEach(function (btn) {
      // Détection « long sleeve » : attribut data-long-sleeve="1" ou texte
      // du bouton contenant « long sleeve » (insensible à la casse).
      var isLongSleeve = btn.dataset.longSleeve === '1'
        || /long\s*sleeve/i.test(btn.textContent || '');

      // Message « disponible fin décembre » : uniquement pour certaines
      // tailles de sleeves selon la couleur (attribut data-late-december="1").
      var isLateDecember = btn.dataset.lateDecember === '1';

      // Survol : message « disponible à partir du 20 décembre » (une fois
      // par bouton et par chargement de page pour ne pas spammer).
      btn.addEventListener('mouseenter', function () {
        if (isLongSleeve && isLateDecember && !btn.dataset.lsShown) {
          btn.dataset.lsShown = '1';
          showToast(zmTr('toast.sleeve_disponible'), 'info');
        }
      });

      btn.addEventListener('click', function () {
        sizeButtons.forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        selectedSize = btn.dataset.size;
        if (addBtn) addBtn.disabled = false;

        // Clic sur une taille long sleeve concernée : même message.
        if (isLongSleeve && isLateDecember) {
          showToast(zmTr('toast.sleeve_disponible'), 'info');
        }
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
        // Aucun bouton de taille sur la fiche (ex. bonnet Mova Cap, taille
        // unique « TU ») : aucune sélection requise, on ajoute directement.
        // Ce garde-fou rend l'ajout au panier fiable même si l'état n'a pas
        // encore été initialisé au moment du clic (cas observé sur iOS Safari).
        if (!selectedSize && sizeButtons.length > 0 && !isMovaCap) {
          showToast(zmTr('toast.choisir_taille'), 'warning');
          return;
        }
        if (!selectedSize) selectedSize = 'TU';

        // --- Personnalisation par noms (article "I FEEL THE ZEROH") ---
        var nomsEl = card.querySelector('#personnalisation-noms');
        var personnalisationNoms = null;
        if (nomsEl) {
          var nomsBrut = nomsEl.value || '';
          var nomsTab = nomsBrut.split(/[\r\n]+/).map(function (n) { return n.trim(); }).filter(function (n) { return n !== ''; });
          if (nomsTab.length !== qty) {
            showToast(zmTr('toast.personnalisation_noms', [nomsTab.length, qty]), 'warning');
          }
          personnalisationNoms = nomsTab;
        }

        addBtn.disabled = true;
        var productId = card.dataset.productId;

        // Incrémentation optimiste : le badge panier bouge immédiatement,
        // sans attendre la réponse du serveur. La vraie valeur recalera
        // le compteur dès que l'API aura répondu.
        var badgeActuel = document.getElementById('cart-count') || document.getElementById('cart-count-mobile');
        var countActuel = badgeActuel ? parseInt(badgeActuel.textContent, 10) || 0 : 0;
        updateCartCount(countActuel + qty);

        // --- Couleur du motif (unie ou dégradé), lue depuis le panel présent
        //     sur la page produit (si le produit a un motif SVG recolorable). ---
        var colorMode = null, colorValue = null, colorAngle = null;
        var colorPanel = card.querySelector('[data-pdp-colors]');
        if (colorPanel) {
          var modeSolid = colorPanel.querySelector('[data-mode="solid"]');
          var modeGrad  = colorPanel.querySelector('[data-mode="gradient"]');
          colorMode = (modeGrad && modeGrad.classList.contains('active')) ? 'gradient' : 'solid';

          if (colorMode === 'solid') {
            // Pastille active > sélecteur couleur > champ texte hexadécimal.
            var activeSwatch = colorPanel.querySelector('.zm-solid-chip.active[data-color], .zm-swatch.active[data-color]');
            var picker = colorPanel.querySelector('[data-zm-picker]');
            var hexInput = colorPanel.querySelector('[data-zm-hex]');
            if (activeSwatch) {
              colorValue = activeSwatch.getAttribute('data-color');
            } else if (picker) {
              colorValue = picker.value;
            } else if (hexInput) {
              colorValue = hexInput.value;
            }
          } else {
            var g1 = colorPanel.querySelector('[data-zm-grad-color1]');
            var gm = colorPanel.querySelector('[data-zm-grad-color-mid]');
            var g2 = colorPanel.querySelector('[data-zm-grad-color2]');
            var angleInput = colorPanel.querySelector('[data-zm-angle]');
            var colors = [];
            try { colors = JSON.parse(colorPanel.dataset.zmGradColors || '[]'); } catch (e) {}
            if (colors.length < 2) {
              colors = [];
              if (g1) colors.push(g1.value);
              if (gm) colors.push(gm.value);
              if (g2) colors.push(g2.value);
            }
            colorValue = JSON.stringify(colors);
            colorAngle = angleInput ? parseInt(angleInput.value, 10) || 0 : null;
          }
        }

        var formData = new URLSearchParams();
        formData.set('product_id', productId);
        formData.set('size', selectedSize);
        formData.set('qty', qty);
        formData.set('csrf_token', window.ZM_CSRF);
        if (personnalisationNoms) formData.set('personnalisation_noms', JSON.stringify(personnalisationNoms));
        if (colorMode) formData.set('color_mode', colorMode);
        if (colorValue) formData.set('color_value', colorValue);
        if (colorAngle !== null && colorAngle !== undefined) formData.set('color_angle', colorAngle);

        fetch(window.ZM_BASE_URL + 'api/cart_add.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: formData.toString()
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            addBtn.disabled = false;
            if (data.ok) {
              showToast(qty > 1 ? zmTr('toast.ajout_panier_multiple', [qty]) : zmTr('toast.ajout_panier'), 'success');
              updateCartCount(data.count);
            } else {
              showToast(data.error || zmTr('toast.erreur'), 'error');
            }
          })
          .catch(function () {
            addBtn.disabled = false;
            showToast(zmTr('toast.reseau'), 'error');
          });
      });

      // // Validation en temps réel du champ noms (si présent).
      // var nomsEl = card.querySelector('#personnalisation-noms');
      // if (nomsEl) {
      //   var nomsCompteEl = card.querySelector('#noms-compte');
      //   nomsEl.addEventListener('input', function () {
      //     var nomsBrut = nomsEl.value || '';
      //     var nomsTab = nomsBrut.split(/[\r\n]+/).map(function (n) { return n.trim(); }).filter(function (n) { return n !== ''; });
      //     // Le bouton d'ajout reste toujours activé : pas de blocage sur le nombre de noms.
      //     if (nomsCompteEl) {
      //       var correspond = nomsTab.length === qty;
      //       nomsCompteEl.textContent = nomsTab.length + ' nom(s) saisi(s) / ' + qty + ' article(s)';
      //       if (!correspond) {
      //         nomsCompteEl.textContent += ' — tu peux continuer quand même';
      //       }
      //       nomsCompteEl.className = 'mt-2 small ' + (correspond ? 'text-success' : 'text-warning');
      //     }
      //   });
      //   nomsEl.dispatchEvent(new Event('input'));
      // }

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
  // Met à jour TOUS les badges panier (desktop dans le nav + icône mobile à gauche du burger).
  document.querySelectorAll('#cart-count, #cart-count-mobile').forEach(function (el) {
    el.textContent = count;
    if (count > 0) {
      el.classList.remove('d-none');
    } else {
      el.classList.add('d-none');
    }
  });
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

// Traduction côté client : s'appuie sur window.ZM_TR injecté par
// site-footer.php (clé → libellé traduit ; placeholders %s remplacés
// dans l'ordre par params). Retourne la clé elle-même si introuvable.
function zmTr(key, params) {
  var msg = (window.ZM_TR && window.ZM_TR[key] !== undefined)
    ? window.ZM_TR[key]
    : key;
  if (params && params.length) {
    params.forEach(function (p) {
      msg = msg.replace('%s', p);
    });
  }
  return msg;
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
        showToast(data.error || zmTr('toast.commande_introuvable'), 'error');
      }
    } catch (err) {
      showToast(zmTr('toast.reseau'), 'error');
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

// Loader fiche produit « I FEEL THE ZEROH » : disparaît quand la page
// (et ses ressources) est totalement chargée.
window.addEventListener('load', function () {
  var loader = document.getElementById('zm-pdp-loader');
  if (loader) {
    loader.classList.add('zm-pdp-loader-hidden');
    setTimeout(function () { loader.style.display = 'none'; }, 300);
  }
});

/* ============================================================
   LIGHTBOX — visionneuse d'images plein écran (avec zoom)
   Toute <img data-lightbox="groupe"> devient cliquable : clic =
   ouverture dans un overlay sombre, avec navigation (précédente /
   suivante), clavier (Échap, ←, →) et fermeture au clic sur le
   fond. Aucune dépendance externe : le DOM de la lightbox est
   construit à la demande au premier clic.
   Activation : ajouter simplement l'attribut data-lightbox
   (avec un nom de groupe, ex. data-lightbox="pdp") sur les
   images voulues. Les images d'un même groupe forment une série
   navigable, dans l'ordre du document.

   ZOOM (souple, de 100 % à 800 %) :
   - molette de la souris / pincement du pavé tactile : zoom centré
     sur le curseur ;
   - pincement à deux doigts sur mobile : zoom + déplacement ;
   - double-clic / double-tap : alterne 100 % ↔ 250 % à l'endroit touché ;
   - glisser (souris ou doigt) : déplace l'image quand elle est zoomée ;
   - boutons − / % / + en bas (le % remet à 100 %) ;
   - clavier : + et − pour zoomer, 0 pour remettre à 100 %, flèches
     pour se déplacer dans l'image zoomée (sinon : image précédente /
     suivante).
   ============================================================ */
(function () {
  'use strict';

  // Sélection déléguée : on écoute les clics sur le document entier et on
  // remonte à l'image cliquée via closest(). Cela couvre aussi les images
  // injectées après le chargement de la page.
  var overlay = null;
  var innerEl = null;
  var imgEl = null;
  var captionEl = null;
  var counterEl = null;
  var btnPrev = null;
  var btnNext = null;
  var btnClose = null;
  var btnZoomIn = null;
  var btnZoomOut = null;
  var btnZoomLabel = null;
  var serie = [];   // images du groupe courant (mêmes data-lightbox)
  var index = 0;    // image affichée dans la série
  var lastFocus = null; // élément à restituer le focus à la fermeture
  var showToken = 0;    // invalide les affichages asynchrones périmés

  // Cache « URL de fichier → data URI ». Le fond (WebP) n'est téléchargé
  // et converti qu'une fois, même si on ouvre la lightbox plusieurs fois.
  var dataUriCache = {};

  // ---- État du zoom ------------------------------------------------
  var MIN_ZOOM = 1;
  var MAX_ZOOM = 8;
  var DOUBLE_TAP_ZOOM = 2.5;
  var Z = { s: 1, x: 0, y: 0 };   // échelle + décalage (px) de l'image
  var pointers = {};              // doigts / souris actuellement posés
  var pinch = null;               // { dist, midX, midY } pendant un pincement
  var drag = null;                // { x, y, moved } pendant un glissement
  var lastTap = { t: 0, x: 0, y: 0 };

  function buildOverlay() {
    overlay = document.createElement('div');
    overlay.className = 'zm-lightbox';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Visionneuse d\'images');
    overlay.hidden = true;

    // Structure : image + légende + compteur + boutons (fermer,
    // précédente, suivante) + barre de zoom. Les <i class="bi">
    // réutilisent Bootstrap Icons déjà chargé par site-header.php.
    overlay.innerHTML =
      '<div class="zm-lightbox-inner">' +
        '<img class="zm-lightbox-img" alt="" draggable="false">' +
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
      '</button>' +
      '<div class="zm-lightbox-tools" role="group" aria-label="Zoom">' +
        '<button type="button" class="zm-lightbox-btn zm-lightbox-zoomout" aria-label="Dézoomer">' +
          '<i class="bi bi-dash-lg"></i>' +
        '</button>' +
        '<button type="button" class="zm-lightbox-zoomlabel" aria-label="Remettre à 100 %">100 %</button>' +
        '<button type="button" class="zm-lightbox-btn zm-lightbox-zoomin" aria-label="Zoomer">' +
          '<i class="bi bi-plus-lg"></i>' +
        '</button>' +
      '</div>';

    document.body.appendChild(overlay);

    innerEl = overlay.querySelector('.zm-lightbox-inner');
    imgEl = overlay.querySelector('.zm-lightbox-img');
    captionEl = overlay.querySelector('.zm-lightbox-caption');
    counterEl = overlay.querySelector('.zm-lightbox-counter');
    btnPrev = overlay.querySelector('.zm-lightbox-prev');
    btnNext = overlay.querySelector('.zm-lightbox-next');
    btnClose = overlay.querySelector('.zm-lightbox-close');
    btnZoomIn = overlay.querySelector('.zm-lightbox-zoomin');
    btnZoomOut = overlay.querySelector('.zm-lightbox-zoomout');
    btnZoomLabel = overlay.querySelector('.zm-lightbox-zoomlabel');

    // Fermeture : clic sur le fond (overlay ou zone vide autour de l'image)
    // ou bouton ✕. Un clic sur l'image ne ferme plus : il sert au zoom.
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay || e.target === innerEl ||
          e.target === btnClose || btnClose.contains(e.target)) {
        close();
      }
    });
    btnPrev.addEventListener('click', function () { step(-1); });
    btnNext.addEventListener('click', function () { step(1); });

    // Boutons de zoom : centrés sur le milieu de l'écran, avec animation.
    btnZoomIn.addEventListener('click', function () { zoomFromCenter(1.5); });
    btnZoomOut.addEventListener('click', function () { zoomFromCenter(1 / 1.5); });
    btnZoomLabel.addEventListener('click', function () { resetZoom(true); });

    // Molette (et pincement du pavé tactile, qui arrive avec ctrlKey) :
    // zoom progressif centré sur le curseur.
    overlay.addEventListener('wheel', function (e) {
      e.preventDefault();
      var dy = e.deltaMode === 1 ? e.deltaY * 16 : e.deltaY;
      var factor = Math.exp(-dy * (e.ctrlKey ? 0.01 : 0.0018));
      applyTransform(e.clientX, e.clientY, Z.s * factor, 0, 0, false);
    }, { passive: false });

    // Pointeurs (souris + doigts) : glissement, pincement, double-tap.
    imgEl.style.touchAction = 'none';
    imgEl.addEventListener('pointerdown', onPointerDown);
    imgEl.addEventListener('pointermove', onPointerMove);
    imgEl.addEventListener('pointerup', onPointerUp);
    imgEl.addEventListener('pointercancel', onPointerUp);
    window.addEventListener('resize', function () {
      if (overlay && !overlay.hidden) applyTransform(0, 0, Z.s, 0, 0, false);
    });
  }

  /* ---------- Zoom : calculs ---------- */

  function clamp(v, lo, hi) { return Math.min(hi, Math.max(lo, v)); }

  // Centre de l'image SANS décalage (position naturelle dans la page).
  function baseCenter() {
    var r = imgEl.getBoundingClientRect();
    return { x: r.left + r.width / 2 - Z.x, y: r.top + r.height / 2 - Z.y };
  }

  // Applique un nouveau zoom (newS) autour du point écran (cx, cy), puis un
  // déplacement (dx, dy). Le point sous le curseur reste immobile pendant
  // le zoom, ce qui donne la sensation « on zoome là où l'on regarde ».
  function applyTransform(cx, cy, newS, dx, dy, animated) {
    var b = baseCenter();
    newS = clamp(newS, MIN_ZOOM, MAX_ZOOM);
    if (newS <= MIN_ZOOM + 0.001) {
      Z.s = 1; Z.x = 0; Z.y = 0;
    } else {
      var k = newS / Z.s;
      Z.x = cx - b.x - k * (cx - b.x - Z.x) + dx;
      Z.y = cy - b.y - k * (cy - b.y - Z.y) + dy;
      Z.s = newS;
      // Limites : l'image zoomée ne peut pas quitter l'écran. Si elle est
      // plus petite que l'écran sur un axe, elle reste centrée sur cet axe.
      var w = imgEl.offsetWidth * Z.s;
      var h = imgEl.offsetHeight * Z.s;
      var vw = window.innerWidth;
      var vh = window.innerHeight;
      if (w <= vw) { Z.x = 0; }
      else { Z.x = clamp(Z.x, vw - b.x - w / 2, w / 2 - b.x); }
      if (h <= vh) { Z.y = 0; }
      else { Z.y = clamp(Z.y, vh - b.y - h / 2, h / 2 - b.y); }
    }
    paintZoom(animated);
  }

  function paintZoom(animated) {
    imgEl.style.transition = animated ? 'transform 0.2s ease' : 'none';
    imgEl.style.transform = 'translate(' + Z.x + 'px,' + Z.y + 'px) scale(' + Z.s + ')';
    var zoomed = Z.s > 1.001;
    overlay.classList.toggle('is-zoomed', zoomed);
    imgEl.style.cursor = zoomed ? (drag && drag.moved ? 'grabbing' : 'grab') : 'zoom-in';
    btnZoomLabel.textContent = Math.round(Z.s * 100) + ' %';
    btnZoomOut.disabled = Z.s <= MIN_ZOOM + 0.001;
    btnZoomIn.disabled = Z.s >= MAX_ZOOM - 0.001;
  }

  function zoomFromCenter(factor) {
    applyTransform(window.innerWidth / 2, window.innerHeight / 2, Z.s * factor, 0, 0, true);
  }

  function resetZoom(animated) {
    Z.s = 1; Z.x = 0; Z.y = 0;
    pointers = {}; pinch = null; drag = null;
    if (imgEl) paintZoom(animated);
  }

  /* ---------- Zoom : souris, doigts ---------- */

  function pointerList() {
    return Object.keys(pointers).map(function (id) { return pointers[id]; });
  }

  function pinchState() {
    var p = pointerList();
    return {
      dist: Math.hypot(p[0].x - p[1].x, p[0].y - p[1].y) || 1,
      midX: (p[0].x + p[1].x) / 2,
      midY: (p[0].y + p[1].y) / 2
    };
  }

  function onPointerDown(e) {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    imgEl.setPointerCapture(e.pointerId);
    pointers[e.pointerId] = { x: e.clientX, y: e.clientY };
    var n = Object.keys(pointers).length;
    if (n === 2) { pinch = pinchState(); drag = null; }
    else if (n === 1) { drag = { x: e.clientX, y: e.clientY, moved: false }; }
    e.preventDefault();
  }

  function onPointerMove(e) {
    var p = pointers[e.pointerId];
    if (!p) return;
    var prevX = p.x, prevY = p.y;
    p.x = e.clientX; p.y = e.clientY;

    if (pinch && Object.keys(pointers).length === 2) {
      // Pincement : zoom proportionnel à l'écart des doigts + suivi du milieu.
      var now = pinchState();
      applyTransform(now.midX, now.midY, Z.s * (now.dist / pinch.dist),
        now.midX - pinch.midX, now.midY - pinch.midY, false);
      pinch = now;
    } else if (drag) {
      if (!drag.moved && Math.hypot(e.clientX - drag.x, e.clientY - drag.y) > 4) {
        drag.moved = true;
      }
      if (Z.s > 1.001 && drag.moved) {
        applyTransform(0, 0, Z.s, e.clientX - prevX, e.clientY - prevY, false);
      }
    }
  }

  function onPointerUp(e) {
    if (!pointers[e.pointerId]) return;
    var wasTap = drag && !drag.moved && Object.keys(pointers).length === 1 &&
      e.type === 'pointerup';
    delete pointers[e.pointerId];
    var left = Object.keys(pointers);

    if (pinch && left.length < 2) {
      pinch = null;
      // Il reste un doigt : on repart en mode glissement depuis sa position.
      if (left.length === 1) {
        var rest = pointers[left[0]];
        drag = { x: rest.x, y: rest.y, moved: true };
      } else { drag = null; }
    } else if (left.length === 0) {
      var swipeDx = drag ? e.clientX - drag.x : 0;
      var swipeDy = drag ? e.clientY - drag.y : 0;
      drag = null;
      // Swipe horizontal pour changer d'image quand l'image n'est pas zoomée.
      // Swipe vers la gauche (dx < 0) = image suivante ; vers la droite (dx > 0) = image précédente.
      if (!pinch && Z.s <= 1.001 && Math.abs(swipeDx) > 60 &&
          Math.abs(swipeDx) > Math.abs(swipeDy) * 1.5) {
        step(swipeDx > 0 ? -1 : 1);
        lastTap.t = 0; // annule un éventuel double-tap
      }
    }
    paintZoom(false);

    // Double-clic / double-tap : bascule entre 100 % et 250 % au point touché.
    if (wasTap) {
      var t = Date.now();
      if (t - lastTap.t < 320 && Math.hypot(e.clientX - lastTap.x, e.clientY - lastTap.y) < 30) {
        if (Z.s > 1.001) { resetZoom(true); }
        else { applyTransform(e.clientX, e.clientY, DOUBLE_TAP_ZOOM, 0, 0, true); }
        lastTap.t = 0;
      } else {
        lastTap = { t: t, x: e.clientX, y: e.clientY };
      }
    }
  }

  /* ---------- Contenu de la série ---------- */

  // Source d'une vignette de la série : une balise image classique ou un
  // conteneur en ligne (SVG injecté dans le HTML) marqué par data-lightbox-src.
  function zmSrcOf(el) {
    return el.getAttribute('data-lightbox-src') || el.currentSrc || el.src;
  }
  function zmAltOf(el) {
    return el.getAttribute('data-lightbox-caption') || el.getAttribute('alt')
      || el.getAttribute('aria-label') || '';
  }

  function serieOf(img) {
    // Tous les elements partageant le même data-lightbox forment la
    // série navigable, dans l'ordre du document (images ou SVG en ligne).
    var group = img.getAttribute('data-lightbox');
    var all = document.querySelectorAll('[data-lightbox="' + group + '"]');
    return Array.prototype.slice.call(all);
  }

  // Télécharge un fichier image et le convertit en data URI (base64).
  // Résultat mis en cache ; en cas d'échec on retire l'entrée du cache
  // pour pouvoir réessayer à la prochaine ouverture.
  function zmToDataUri(url) {
    if (dataUriCache[url]) return dataUriCache[url];
    var p = fetch(url)
      .then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.blob();
      })
      .then(function (blob) {
        return new Promise(function (resolve, reject) {
          var fr = new FileReader();
          fr.onload = function () { resolve(fr.result); };
          fr.onerror = reject;
          fr.readAsDataURL(blob);
        });
      });
    p.catch(function () { delete dataUriCache[url]; });
    dataUriCache[url] = p;
    return p;
  }

  // Un SVG chargé dans un <img> (via data:) n'a PAS le droit de charger de
  // fichiers externes : la photo de fond (WebP) disparaissait donc et la
  // lightbox affichait un fond blanc. On intègre ici chaque <image> du SVG
  // directement dans le code (data URI) avant de l'afficher.
  function zmInlineImages(clone) {
    var images = clone.querySelectorAll('image');
    return Promise.all(Array.prototype.map.call(images, function (im) {
      var ref = im.getAttribute('href') || im.getAttribute('xlink:href');
      if (!ref || ref.indexOf('data:') === 0) return null;
      return zmToDataUri(ref).then(function (uri) {
        if (im.hasAttribute('href')) im.setAttribute('href', uri);
        if (im.hasAttribute('xlink:href')) im.setAttribute('xlink:href', uri);
      }).catch(function () { /* image introuvable : on laisse l'original */ });
    }));
  }

  // Sérialise le SVG en ligne tel qu'il est colorié dans la page.
  // Une fois chargé dans un <img>, le CSS de la page ne s'applique plus : on
  // embarque donc les MÊMES règles de couleur dans un <style> du SVG, pour que
  // la lightbox soit identique au customizer.
  // Renvoie une PROMESSE (le fond doit d'abord être converti en data URI).
  function zmSerializeColoredSvg(svgEl) {
    var wrap = svgEl.closest ? svgEl.closest('.zm-pdp-svg') : null;
    var clone = svgEl.cloneNode(true);

    if (wrap && wrap.classList.contains('zm-recolor') && clone.querySelector('#logo')) {
      var isGrad = wrap.classList.contains('zm-gradient');
      var color = (svgEl.style.getPropertyValue('--zm-pdp-color') || '').trim()
        || svgEl.querySelector('#logo').getAttribute('fill') || '#EE156C';

      var shapes = '#logo :is(path,circle,ellipse,polygon,polyline,line,rect,text,tspan,use)' +
        ':not([data-zm-nofill]):not(:is(defs,clipPath,mask,pattern,filter,symbol,marker) *)';
      var css = isGrad
        ? shapes + '{fill:inherit !important}'   // #logo garde son fill="url(#grad-logo-N)" d'origine
        : '#logo:not([data-zm-nofill]){fill:' + color + ' !important}' +
          shapes + '{fill:' + color + ' !important}';

      var style = document.createElementNS('http://www.w3.org/2000/svg', 'style');
      style.textContent = css;
      clone.insertBefore(style, clone.firstChild);
    }

    return zmInlineImages(clone).then(function () {
      return new XMLSerializer().serializeToString(clone);
    });
  }

  function show(i) {
    if (!serie.length) return;
    index = (i + serie.length) % serie.length; // boucle circulaire
    var img = serie[index];
    var token = ++showToken; // un affichage plus récent annule celui-ci

    resetZoom(false); // chaque image repart à 100 %

    // Source pleine taille : pour un SVG inline modifié (couleur du motif),
    // on sérialise le SVG actuel du DOM afin que la lightbox affiche la
    // version coloriée, pas le fichier original sur le serveur.
    var svgEl = img.querySelector ? img.querySelector('svg') : null;
    if (svgEl) {
      imgEl.removeAttribute('src');
      zmSerializeColoredSvg(svgEl).then(function (markup) {
        // Si l'utilisateur a changé d'image ou fermé entre-temps, on ignore.
        if (token !== showToken) return;
        imgEl.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(markup);
      });
    } else {
      imgEl.src = zmSrcOf(img);
    }

    var caption = zmAltOf(img);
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

    // Préchargement des voisines pour une navigation instantanée
    // (images classiques uniquement ; les SVG en ligne sont préparés à la demande).
    [index + 1, index - 1].forEach(function (n) {
      var j = (n + serie.length) % serie.length;
      if (serie[j].querySelector && serie[j].querySelector('svg')) return;
      var preload = new Image();
      preload.src = zmSrcOf(serie[j]);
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
    showToken++; // annule toute sérialisation SVG encore en cours
    overlay.classList.remove('is-open');
    document.documentElement.style.overflow = '';
    // Fin de la transition avant de masquer (display:none) : sinon
    // l'opacité ne pourrait plus être animée à la réouverture.
    var hide = function () {
      overlay.hidden = true;
      imgEl.removeAttribute('src');
      resetZoom(false);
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
    var img = e.target.closest ? e.target.closest('[data-lightbox]') : null;
    if (!img) return;
    e.preventDefault();
    open(img);
  });

  // Navigation et zoom au clavier quand la lightbox est ouverte.
  document.addEventListener('keydown', function (e) {
    if (!overlay || overlay.hidden) return;
    var zoomed = Z.s > 1.001;
    if (e.key === 'Escape') { close(); }
    else if (e.key === '+' || e.key === '=') { e.preventDefault(); zoomFromCenter(1.5); }
    else if (e.key === '-' || e.key === '_') { e.preventDefault(); zoomFromCenter(1 / 1.5); }
    else if (e.key === '0') { e.preventDefault(); resetZoom(true); }
    else if (e.key === 'ArrowLeft') {
      if (zoomed) { e.preventDefault(); applyTransform(0, 0, Z.s, 80, 0, false); }
      else { step(-1); }
    }
    else if (e.key === 'ArrowRight') {
      if (zoomed) { e.preventDefault(); applyTransform(0, 0, Z.s, -80, 0, false); }
      else { step(1); }
    }
    else if (e.key === 'ArrowUp' && zoomed) { e.preventDefault(); applyTransform(0, 0, Z.s, 0, 80, false); }
    else if (e.key === 'ArrowDown' && zoomed) { e.preventDefault(); applyTransform(0, 0, Z.s, 0, -80, false); }
  });

  // Focus clavier direct sur une image (Tab) : Entrée/Espace ouvre.
  document.addEventListener('keypress', function (e) {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    var img = e.target.closest ? e.target.closest('[data-lightbox]') : null;
    if (!img) return;
    e.preventDefault();
    open(img);
  });
})();

/* ============================================================
   FICHE PRODUIT — sélecteur de couleur du motif (SVG en ligne)
   - Unie : pastilles + sélecteur libre + code hexadécimal
   - Dégradé : presets (2 à 5 couleurs) ou dégradé perso à 2-3
     couleurs, angle piloté par le curseur
   Tolérant : les éléments optionnels (code hexadécimal, couleur
   du milieu, presets) peuvent être absents du HTML.
   ============================================================ */
(function () {
  'use strict';

  function formatPrix(montant) {
    return Number(montant).toLocaleString('fr-FR', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    }) + ' €';
  }

  var panel = document.querySelector('[data-pdp-colors]');
  if (!panel) return;

  var SVG_NS = 'http://www.w3.org/2000/svg';
  var ORIGINAL = '#EE156C';

  // Tous les motifs SVG de la page (chaque image SVG de la galerie a son propre #logo).
  // Le changement de couleur s'applique à tous en même temps.
  var logos = document.querySelectorAll('.zm-pdp-svg #logo');
  if (!logos.length) return; // le motif SVG n'est pas présent

  // Le conteneur est marqué « recolorable » : c'est ce que la lightbox
  // regarde pour reproduire la couleur / le dégradé choisis.
  logos.forEach(function (logo) {
    var svgWrap = logo.closest('.zm-pdp-svg');
    if (svgWrap) svgWrap.classList.add('zm-recolor');
  });

  // Dégradé : on récupère/crée #grad-logo dans CHAQUE svg.
  var gradBySvg = new Map();
  var gradCounter = 0;
  logos.forEach(function (logo) {
    var svg = logo.ownerSVGElement;
    // getElementById n'existe pas sur un élément SVG (seulement sur Document/DocumentFragment).
    // On utilise querySelector qui cherche dans les descendants du svg (y compris <defs>).
    var grad = svg.querySelector('#grad-logo');
    if (!grad) {
      var defs = svg.querySelector('defs');
      if (!defs) {
        defs = document.createElementNS(SVG_NS, 'defs');
        svg.insertBefore(defs, svg.firstChild);
      }
      grad = document.createElementNS(SVG_NS, 'linearGradient');
      grad.setAttribute('gradientUnits', 'userSpaceOnUse');
      defs.appendChild(grad);
    }
    grad.setAttribute('id', 'grad-logo-' + (++gradCounter)); // id unique par SVG
    gradBySvg.set(svg, grad);
  });

  var btnSolid = panel.querySelector('[data-mode="solid"]');
  var btnGrad = panel.querySelector('[data-mode="gradient"]');
  var panSolid = panel.querySelector('.zm-panel-solid');
  var panGrad = panel.querySelector('.zm-panel-gradient');

  // --- Mise à jour du prix affiché selon le mode (unie / dégradé +5 €) ---
  var details = panel.closest('[data-pdp-details]');
  var priceEl = details ? details.querySelector('.zm-price') : null;
  var surchargeEl = details ? details.querySelector('.zm-pdp-surcharge') : null;
  var basePrice = priceEl && priceEl.dataset.pdpBasePrice ? parseFloat(priceEl.dataset.pdpBasePrice) : 0;

  function updatePdpPrice() {
    if (!priceEl || !surchargeEl) return;
    if (state.mode === 'gradient') {
      surchargeEl.classList.remove('d-none');
      priceEl.textContent = formatPrix(basePrice + 5);
    } else {
      surchargeEl.classList.add('d-none');
      priceEl.textContent = formatPrix(basePrice);
    }
  }

  // Pastilles unies : ancienne (.zm-solid-chip) ou nouvelle (.zm-swatch) classe
  var swatches = panel.querySelectorAll('.zm-solid-chip[data-color], .zm-swatch[data-color]');
  var picker = panel.querySelector('[data-zm-picker]');
  var hexInput = panel.querySelector('[data-zm-hex]');
  var btnReset = panel.querySelector('[data-zm-reset]');

  var presets = panel.querySelectorAll('[data-zm-gradient]');
  var g1 = panel.querySelector('[data-zm-grad-color1]');
  var gm = panel.querySelector('[data-zm-grad-color-mid]'); // optionnel
  var g2 = panel.querySelector('[data-zm-grad-color2]');
  var angleInput = panel.querySelector('[data-zm-angle]');
  var angleText = panel.querySelector('[data-zm-angle-text]');

  if (!btnSolid || !btnGrad || !panSolid || !panGrad || !g1 || !g2 || !angleInput) return;

  // preset = null → le dégradé vient des sélecteurs ; sinon, des couleurs du preset
  var state = { mode: 'solid', color: ORIGINAL, preset: null };
  var applyingPreset = false;

  function isHex(v) { return /^#[0-9a-f]{6}$/i.test(v); }

  function mix(a, b) {
    var out = '#';
    for (var i = 1; i < 7; i += 2) {
      var v = Math.round((parseInt(a.substr(i, 2), 16) + parseInt(b.substr(i, 2), 16)) / 2);
      out += ('0' + v.toString(16)).slice(-2);
    }
    return out;
  }

  // Couleurs lues sur les sélecteurs perso (2 ou 3 selon le HTML)
  function pickerColors() {
    return gm ? [g1.value, gm.value, g2.value] : [g1.value, g2.value];
  }

  function setActiveSwatch(color) {
    var c = color.toLowerCase();
    swatches.forEach(function (s) {
      s.classList.toggle('active', s.getAttribute('data-color').toLowerCase() === c);
    });
    if (picker) picker.value = c;
    if (hexInput && document.activeElement !== hexInput) hexInput.value = color.toUpperCase();
  }

  function applySolid(color) {
    state.mode = 'solid';
    state.color = color;
    logos.forEach(function (logo) {
      var svg = logo.ownerSVGElement;
      var svgWrap = logo.closest('.zm-pdp-svg');
      logo.setAttribute('fill', color);
      svg.style.setProperty('--zm-pdp-color', color);
      if (svgWrap) svgWrap.classList.remove('zm-gradient');
      logo.querySelectorAll('[fill]').forEach(function (el) { el.removeAttribute('fill'); });
    });
    panSolid.hidden = false;
    panGrad.hidden = true;
    btnSolid.classList.add('active');
    btnGrad.classList.remove('active');
    setActiveSwatch(color);
    updatePdpPrice();
  }

  function applyGradient() {
    state.mode = 'gradient';
    logos.forEach(function (logo) {
      var svgWrap = logo.closest('.zm-pdp-svg');
      if (svgWrap) svgWrap.classList.add('zm-gradient');
      var svg = logo.ownerSVGElement;
      svg.style.removeProperty('--zm-pdp-color');
      logo.setAttribute('fill', 'url(#' + gradBySvg.get(svg).id + ')');
    });
    panSolid.hidden = true;
    panGrad.hidden = false;
    btnSolid.classList.remove('active');
    btnGrad.classList.add('active');
    swatches.forEach(function (s) { s.classList.remove('active'); });
    refreshGradient();
    updatePdpPrice();
  }

  function refreshGradient() {
    var colors = state.preset ? state.preset : pickerColors();
    panel.dataset.zmGradColors = JSON.stringify(colors);

    logos.forEach(function (logo) {
      var svg = logo.ownerSVGElement;
      var grad = gradBySvg.get(svg);
      if (!grad) return;

      // Reconstruit les <stop> (nombre variable selon le preset)
      grad.querySelectorAll('stop').forEach(function (s) { grad.removeChild(s); });
      colors.forEach(function (c, i) {
        var stop = document.createElementNS(SVG_NS, 'stop');
        stop.setAttribute('offset', (i / (colors.length - 1) * 100) + '%');
        stop.setAttribute('stop-color', c);
        grad.appendChild(stop);
      });

      var bb = logo.getBBox();
      // Si le SVG est dans un conteneur caché (display:none, onglet ou carrousel inactif),
      // getBBox() renvoie 0 pour tout : on tombe sur la viewBox du SVG comme repère de secours.
      if (!bb.width || !bb.height) {
        var viewBox = svg.getAttribute('viewBox');
        if (viewBox) {
          var vb = viewBox.split(/[\s,]+/).map(Number);
          bb = { x: vb[0] || 0, y: vb[1] || 0, width: vb[2] || 0, height: vb[3] || 0 };
        }
      }
      // Toujours pas de dimensions valides : on abandonne pour ce SVG,
      // le dégradé sera recalculé à l'affichage (refreshGradient() rappelé plus tard).
      if (!bb.width || !bb.height) return;
      var cx = bb.x + bb.width / 2;
      var cy = bb.y + bb.height / 2;
      var rad = parseInt(angleInput.value, 10) * Math.PI / 180;
      // angle 0° = gauche -> droite, 90° = haut -> bas (y vers le bas en SVG)
      var dx = Math.cos(rad);
      var dy = Math.sin(rad);
      // Longueur = projection du rectangle sur la direction du dégradé :
      // première et dernière couleur atteintes pile aux bords du motif.
      var GRAD_SPAN = 0.85; // 1 = bord à bord, <1 = dégradé plus serré et plus marqué
      var len = (Math.abs(bb.width * dx) + Math.abs(bb.height * dy)) * GRAD_SPAN;
      grad.setAttribute('x1', (cx - dx * len / 2).toFixed(2));
      grad.setAttribute('y1', (cy - dy * len / 2).toFixed(2));
      grad.setAttribute('x2', (cx + dx * len / 2).toFixed(2));
      grad.setAttribute('y2', (cy + dy * len / 2).toFixed(2));
    });
    if (angleText) angleText.textContent = angleInput.value;
  }

  function markPreset(btn) {
    presets.forEach(function (p) { p.classList.toggle('active', p === btn); });
  }

  function choosePreset(btn) {
    var colors = btn.getAttribute('data-colors').split(',');
    state.preset = colors;

    // Synchronise les sélecteurs perso (début / milieu s'il existe / fin)
    g1.value = colors[0].toLowerCase();
    g2.value = colors[colors.length - 1].toLowerCase();
    if (gm) {
      gm.value = (colors.length > 2
        ? colors[Math.floor((colors.length - 1) / 2)]
        : mix(colors[0], colors[1])).toLowerCase();
    }
    angleInput.value = parseInt(btn.getAttribute('data-angle'), 10) || 0;

    markPreset(btn);
    refreshGradient();

    // Prévient le cadran éventuel (il se repeint sur « input » des sélecteurs)
    applyingPreset = true;
    g1.dispatchEvent(new Event('input', { bubbles: true }));
    applyingPreset = false;
  }

  /* ---------- Événements : unie ---------- */
  swatches.forEach(function (s) {
    s.addEventListener('click', function () { applySolid(s.getAttribute('data-color')); });
  });
  if (picker) picker.addEventListener('input', function () { applySolid(picker.value); });
  if (hexInput) {
    hexInput.addEventListener('input', function () {
      var v = hexInput.value.trim();
      if (v.charAt(0) !== '#') v = '#' + v;
      if (isHex(v)) applySolid(v);
    });
    hexInput.addEventListener('blur', function () { hexInput.value = state.color.toUpperCase(); });
  }
  if (btnReset) btnReset.addEventListener('click', function () { applySolid(ORIGINAL); });

  /* ---------- Événements : dégradé ---------- */
  presets.forEach(function (p) {
    p.addEventListener('click', function () { choosePreset(p); });
  });

  // Modifier un sélecteur perso quitte le preset
  [g1, gm, g2].forEach(function (inp) {
    if (!inp) return;
    inp.addEventListener('input', function () {
      if (applyingPreset) return;
      state.preset = null;
      markPreset(null);
      refreshGradient();
    });
  });
  angleInput.addEventListener('input', refreshGradient);

  /* ---------- Événements : mode ---------- */
  btnSolid.addEventListener('click', function () { applySolid(state.color); });
  btnGrad.addEventListener('click', applyGradient);

  // Initialisation
  applySolid(ORIGINAL);
})();