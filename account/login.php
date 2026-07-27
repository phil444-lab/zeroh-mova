<?php
require_once __DIR__ . '/../includes/functions.php';
$titre_page = 'Connexion — ' . SITE_NOM;

if (is_customer_logged_in()) {
    redirect(BASE_URL . '/account/dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM customers WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $customer = $stmt->fetch();

    if ($customer && password_verify($password, $customer['password_hash'])) {
        $_SESSION['customer_id'] = (int) $customer['id'];
        redirect(BASE_URL . '/account/dashboard.php');
    } else {
        $error = "Email ou mot de passe incorrect.";
    }
}

require __DIR__ . '/../includes/site-header.php';
?>

<div class="container narrow">
  <div class="card">
    <h1>Se connecter</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label>Email</label>
      <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
      <label>Mot de passe</label>
      <input type="password" name="password" required>
      <button type="submit" class="btn btn-block">Se connecter</button>
    </form>
    <p style="margin-top:16px; font-size:0.85rem;">Pas encore de compte ? <a href="<?= BASE_URL ?>/account/register.php" style="color:var(--orange);">Créer un compte</a></p>
    <p style="margin-top:8px; font-size:0.8rem; color:var(--grey);">Tu peux aussi <a href="<?= BASE_URL ?>/panier.php" style="color:var(--orange);">payer sans créer de compte</a>.</p>
  </div>
</div>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
