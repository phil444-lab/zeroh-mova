</main>

<footer class="site-footer">
  <div class="container footer-inner">
    <div class="footer-brand">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpeg" alt="<?= e($nom_boutique ?? SITE_NOM) ?>">
      <p>ZEROH MOVA</p>
    </div>
    <p class="footer-tagline">"Il n'existe aucun monde, aucune galaxie, où tu es destiné à échouer."</p>
    <nav class="footer-nav">
      <a href="<?= BASE_URL ?>/index.php">Accueil</a>
      <a href="<?= BASE_URL ?>/boutique.php">Boutique</a>
      <a href="<?= BASE_URL ?>/suivi.php">Suivi de commande</a>
      <a href="<?= BASE_URL ?>/account/login.php">Mon compte</a>
    </nav>
    <p class="footer-copy">&copy; <?= date('Y') ?> ZEROH MOVA. Tous droits réservés.</p>
  </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
