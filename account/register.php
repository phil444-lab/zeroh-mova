<?php
require_once __DIR__ . '/../includes/functions.php';
$titre_page = 'Créer un compte — ' . SITE_NOM;

if (is_customer_logged_in()) {
    redirect(BASE_URL . '/account/dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = "Merci de renseigner un nom, un email valide et un mot de passe d'au moins 6 caractères.";
    } else {
        $stmt = db()->prepare('SELECT id FROM customers WHERE email = :email');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $error = "Un compte existe déjà avec cet email.";
        } else {
            $insert = db()->prepare('INSERT INTO customers (email, password_hash, name, phone) VALUES (:email, :hash, :name, :phone)');
            $insert->execute([
                'email' => $email,
                'hash' => password_hash($password, PASSWORD_DEFAULT),
                'name' => $name,
                'phone' => $phone,
            ]);
            $_SESSION['customer_id'] = (int) db()->lastInsertId();
            redirect(BASE_URL . '/account/dashboard.php');
        }
    }
}

require __DIR__ . '/../includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px; max-width:480px;">
  <div class="zm-panel-card" data-aos="fade-up">
    <h1 class="h3 mb-4">Créer un compte</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label class="form-label">Nom complet</label>
      <input type="text" name="name" class="form-control mb-3" required value="<?= e($_POST['name'] ?? '') ?>">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control mb-3" required value="<?= e($_POST['email'] ?? '') ?>">
      <label class="form-label">Téléphone</label>
      <input type="tel" name="phone" class="form-control mb-3" value="<?= e($_POST['phone'] ?? '') ?>">
      <label class="form-label">Mot de passe</label>
      <input type="password" name="password" class="form-control mb-4" required minlength="6">
      <button type="submit" class="btn btn-brand w-100">Créer mon compte</button>
    </form>
    <p class="mt-3 small">Déjà un compte ? <a href="<?= BASE_URL ?>/account/login.php" class="text-decoration-none" style="color:var(--zm-orange);">Se connecter</a></p>
  </div>
</div>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
