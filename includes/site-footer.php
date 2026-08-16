</main>

<footer class="zm-footer">
  <div class="container">
    <div class="row gy-4 align-items-center text-center text-md-start">
      <div class="col-md-4 text-center">
        <img src="<?= BASE_URL ?>/assets/images/logo.jpeg" alt="<?= e($nom_boutique ?? SITE_NOM) ?>" class="zm-footer-logo mb-2">
        <p class="zm-footer-brand">ZEROH MOVA</p>
      </div>
      <div class="col-md-4 text-center">
        <p class="zm-footer-tagline">"Il n'existe aucun monde, aucune galaxie,<br>où tu es destiné à échouer."</p>
      </div>
      <div class="col-md-4">
        <nav class="d-flex justify-content-center justify-content-md-end gap-4 zm-footer-nav">
          <a href="<?= BASE_URL ?>/index.php" title="Accueil" aria-label="Accueil"><i class="bi bi-house-door"></i></a>
          <a href="<?= BASE_URL ?>/boutique.php" title="Boutique" aria-label="Boutique"><i class="bi bi-bag"></i></a>
          <a href="<?= BASE_URL ?>/index.php#manifeste" title="Le Manifeste" aria-label="Le Manifeste"><i class="bi bi-file-earmark-text"></i></a>
          <a href="<?= BASE_URL ?>/suivi.php" title="Suivi de commande" aria-label="Suivi de commande"><i class="bi bi-truck"></i></a>
          <a href="<?= BASE_URL ?>/account/login.php" title="Mon compte" aria-label="Mon compte"><i class="bi bi-person"></i></a>
        </nav>
      </div>
    </div>
    <hr class="zm-footer-divider">
    <p class="zm-footer-copy text-center mb-0">&copy; <?= date('Y') ?> ZEROH MOVA. Tous droits réservés.</p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
  AOS.init({ duration: 700, once: true, offset: 60 });
</script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
