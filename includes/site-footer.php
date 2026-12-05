</main>

<footer class="zm-footer">
  <div class="container">
    <div class="row gy-4 align-items-center text-center text-md-start">
      <div class="col-md-4 text-center">
        <img src="<?= BASE_URL ?>/assets/images/logo.jpeg" alt="<?= e($nom_boutique ?? SITE_NOM) ?>" class="zm-footer-logo mb-2">
        <p class="zm-footer-brand">ZEROH MOVA</p>
      </div>
      <div class="col-md-4 text-center">
        <p class="zm-footer-tagline"><?= t('footer.tagline') ?></p>
      </div>
      <div class="col-md-4">
        <div class="d-flex justify-content-center">
          <a href="https://www.instagram.com/zeroh_mova/" target="_blank" rel="noopener noreferrer" class="zm-footer-ig" title="Instagram zeroh_mova" aria-label="Instagram ZEROH MOVA (@zeroh_mova)">
            <i class="bi bi-instagram"></i>
          </a>
        </div>
      </div>
    </div>
    <hr class="zm-footer-divider">
    <!-- Liens légaux : mentions-legales.php, conditions-generales.php, confidentialite.php -->
    <p class="zm-footer-legal text-center mb-3">
      <a href="<?= BASE_URL ?>/mentions-legales.php"><?= t('footer.mentions_legales') ?></a>
      <span aria-hidden="true">·</span>
      <a href="<?= BASE_URL ?>/conditions-generales.php"><?= t('footer.cgu_cgv') ?></a>
      <span aria-hidden="true">·</span>
      <a href="<?= BASE_URL ?>/confidentialite.php"><?= t('footer.confidentialite') ?></a>
    </p>
    <p class="zm-footer-copy text-center mb-0"><?= sprintf(t('footer.copyright'), date('Y')) ?></p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
  /* AOS est lourd : il écoute le défilement et déclenche une transition sur
     chaque élément marqué `data-aos`. Réglages resserrés pour que les
     apparitions se fassent rapidement :
     - duration 700 → 400 ms : 700 ms se lisait comme un « chargement » ;
     - offset 60 → 24 : les éléments se déclenchent plus tôt, donc moins
       d'attente avant de voir le contenu quand on descend ;
     - ease-out : l'élément est en place plus tôt dans l'animation ;
     - disable quand l'utilisateur a demandé moins d'animations, ou sur
       petits écrans tactiles où AOS dégradait le défilement sans apporter
       grand-chose. */
  AOS.init({
    duration: 400,
    offset: 24,
    once: true,
    easing: 'ease-out-cubic',
    disable: function () {
      return window.matchMedia('(prefers-reduced-motion: reduce)').matches
        || window.matchMedia('(hover: none)').matches;
    }
  });
</script>
<script>window.ZM_BASE_URL = "<?= e(BASE_URL) ?>/";</script>
<script>
  /* Jeton CSRF exposé au JS pour les appels fetch() (ajout au panier).
     Le HTML/php ne fait QUE le lire : le jeton reste généré par le serveur
     (csrf_token() dans includes/functions.php), il n'est jamais choisi par le
     client. Sans lui, un site tiers pourrait adding des articles au panier
     d'un visiteur sans son consentement. */
  window.ZM_CSRF = <?= json_encode(csrf_token()) ?>;
</script>
<script>
  window.ZM_LANG = <?= json_encode(zm_langue()) ?>;
  /* Libellés exposés au JS pour les toasts et messages côté client.
     Clés traduites côté serveur selon la langue active (zm_langue()). */
  window.ZM_TR = <?= json_encode([
      'toast.sleeve_disponible' => t('panier.sleeve_disponible_titre'),
      'toast.choisir_taille' => t('panier.toast_choisir_taille'),
      'toast.personnalisation_noms' => t('panier.toast_personnalisation_noms'),
      'toast.ajout_panier' => t('panier.toast_ajout_panier'),
      'toast.ajout_panier_multiple' => t('panier.toast_ajout_panier_multiple'),
      'toast.erreur' => t('panier.toast_erreur'),
      'toast.reseau' => t('panier.toast_reseau'),
      'toast.commande_introuvable' => t('panier.toast_commande_introuvable'),
  ]) ?>;
</script>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
