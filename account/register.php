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

<div class="container narrow">
  <div class="card">
    <h1>Créer un compte</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label>Nom complet</label>
      <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>">
      <label>Email</label>
      <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
      <label>Téléphone</label>
      <input type="tel" name="phone" value="<?= e($_POST['phone'] ?? '') ?>">
      <label>Mot de passe</label>
      <input type="password" name="password" required minlength="6">
      <button type="submit" class="btn btn-block">Créer mon compte</button>
    </form>
    <p style="margin-top:16px; font-size:0.85rem;">Déjà un compte ? <a href="<?= BASE_URL ?>/account/login.php" style="color:var(--orange);">Se connecter</a></p>
  </div>
</div>

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
