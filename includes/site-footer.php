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
        <div class="d-flex justify-content-center justify-content-md-end">
          <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer" class="zm-footer-ig" title="Instagram" aria-label="Instagram ZEROH MOVA">
            <i class="bi bi-instagram"></i>
          </a>
        </div>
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
<script>window.ZM_BASE_URL = "<?= e(BASE_URL) ?>/";</script>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=12"></script>
</body>
</html>
