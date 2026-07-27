<?php
require_once __DIR__ . '/../includes/functions.php';
$titre_page = 'Connexion admin — ' . SITE_NOM;

if (is_admin_logged_in()) {
    redirect(BASE_URL . '/admin/index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM admin_users WHERE username = :u');
    $stmt->execute(['u' => $username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_id'] = (int) $admin['id'];
        redirect(BASE_URL . '/admin/index.php');
    } else {
        $error = "Identifiants incorrects.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($titre_page) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="container narrow">
  <div class="card">
    <h1 style="text-align:center;">ZEROH MOVA</h1>
    <p style="text-align:center; text-transform:uppercase; font-size:0.8rem; letter-spacing:1px; margin-bottom:24px;">Espace admin</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label>Identifiant</label>
      <input type="text" name="username" required autofocus>
      <label>Mot de passe</label>
      <input type="password" name="password" required>
      <button type="submit" class="btn btn-block">Se connecter</button>
    </form>
  </div>
</div>
</body>
</html>
