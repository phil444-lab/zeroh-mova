<?php
require_once __DIR__ . '/../includes/functions.php';
$titre_page = t('login.titre', [SITE_NOM]);

if (is_customer_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM customers WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $customer = $stmt->fetch();

    if ($customer && password_verify($password, $customer['password_hash'])) {
        zm_login_session_regenerate();
        $_SESSION['customer_id'] = (int) $customer['id'];
        redirect(BASE_URL . '/index.php');
    } else {
        $error = t('login.error_identifiants');
    }
}

require __DIR__ . '/../includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px; max-width:480px;">
  <div class="zm-panel-card" data-aos="fade-up">
    <h1 class="h3 mb-4"><?= t('login.h1') ?></h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label class="form-label"><?= t('login.label_email') ?></label>
      <input type="email" name="email" class="form-control mb-3" required value="<?= e($_POST['email'] ?? '') ?>">
      <label class="form-label"><?= t('login.label_password') ?></label>
      <div class="input-group has-password-toggle">
        <input type="password" name="password" class="form-control" required>
        <button class="btn btn-outline-secondary password-toggle" type="button" id="toggleLoginPassword">
          <i class="bi bi-eye-slash"></i>
        </button>
      </div>
      <button type="submit" class="btn btn-brand w-100 mt-3"><?= t('login.btn_connecter') ?></button>
    </form>
    <p class="mt-3 small"><?= t('login.pas_encore_compte') ?> <a href="<?= BASE_URL ?>/account/register.php" class="text-decoration-none" style="color:var(--zm-orange);"><?= t('login.lien_creer_compte') ?></a></p>
    <p class="mt-1 text-secondary text-center" style="font-size:1.1rem;"><?= t('login.tu_peux_aussi') ?> <a href="<?= BASE_URL ?>/panier.php" style="color:var(--zm-orange);"><?= t('login.commander_sans_compte') ?></a> <?= t('login.et') ?> <a href="<?= BASE_URL ?>/suivi.php" style="color:var(--zm-orange);"><?= t('login.suivre_commande') ?></a>.</p>
  </div>
</div>

<script>
  // Toggle affichage/masquage mot de passe
  document.querySelectorAll('.password-toggle').forEach(btn => {
    btn.addEventListener('click', function () {
      const input = this.previousElementSibling;
      const icon = this.querySelector('i');
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
      } else {
        input.type = 'password';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
      }
    });
  });
</script>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
