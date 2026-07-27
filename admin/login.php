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
<script>
(function () {
  try {
    var saved = localStorage.getItem('zm-theme');
    document.documentElement.setAttribute('data-theme', saved === 'light' ? 'light' : 'dark');
  } catch (e) {
    document.documentElement.setAttribute('data-theme', 'dark');
  }
})();
</script>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body>
<div class="admin-login-wrap">
  <div class="panel" style="width:100%; max-width:400px;">
    <div class="text-center mb-4">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpeg" style="width:56px; filter:drop-shadow(0 0 10px rgba(255,106,0,0.5));" class="mb-2">
      <h1 style="font-family:'Bebas Neue',sans-serif; letter-spacing:3px;" class="h3 mb-0">ZEROH MOVA</h1>
      <p class="text-secondary small text-uppercase" style="letter-spacing:1px;">Espace admin</p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label class="form-label">Identifiant</label>
      <input type="text" name="username" class="form-control mb-3" required autofocus>
      <label class="form-label">Mot de passe</label>
      <input type="password" name="password" class="form-control mb-4" required>
      <button type="submit" class="btn btn-brand w-100">Se connecter</button>
    </form>
  </div>
</div>
</body>
</html>
