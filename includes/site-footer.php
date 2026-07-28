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
        <nav class="d-flex flex-column flex-md-row justify-content-md-end gap-2 gap-md-4 zm-footer-nav">
          <a href="<?= BASE_URL ?>/index.php">Accueil</a>
          <a href="<?= BASE_URL ?>/boutique.php">Boutique</a>
          <a href="<?= BASE_URL ?>/index.php#manifeste">Manifeste</a>
          <a href="<?= BASE_URL ?>/suivi.php">Suivi</a>
          <a href="<?= BASE_URL ?>/account/login.php">Mon compte</a>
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
