// ZEROH MOVA — main.js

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
    var msg = card.querySelector('.mini-msg');
    var selectedSize = null;

    sizeButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        sizeButtons.forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        selectedSize = btn.dataset.size;
        if (addBtn) addBtn.disabled = false;
      });
    });

    if (addBtn) {
      addBtn.addEventListener('click', function () {
        if (!selectedSize) {
          if (msg) msg.textContent = 'Choisis une taille.';
          return;
        }
        addBtn.disabled = true;
        var productId = card.dataset.productId;

        fetch('api/cart_add.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: 'product_id=' + encodeURIComponent(productId) + '&size=' + encodeURIComponent(selectedSize)
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            addBtn.disabled = false;
            if (data.ok) {
              if (msg) msg.textContent = 'Ajouté au panier !';
              updateCartCount(data.count);
            } else {
              if (msg) msg.textContent = data.error || 'Erreur.';
            }
          })
          .catch(function () {
            addBtn.disabled = false;
            if (msg) msg.textContent = 'Erreur réseau.';
          });
      });
    }
  });

  function updateCartCount(count) {
    var el = document.getElementById('cart-count');
    if (!el) return;
    el.textContent = count;
    if (count > 0) {
      el.classList.remove('hidden');
    } else {
      el.classList.add('hidden');
    }
  }
});
