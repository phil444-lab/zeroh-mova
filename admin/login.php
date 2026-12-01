<?php
require_once __DIR__ . '/../includes/functions.php';
$titre_page = 'Connexion admin — ' . SITE_NOM;

// Forcer HTTPS avant toute sortie.
zm_force_https();

if (is_admin_logged_in()) {
    redirect(BASE_URL . '/admin/index.php');
}

$error = null;

$ip = zm_login_client_ip();
$keyIp = zm_login_key('ip', $ip);

// Verrouillage par IP : bloquer avant même de traiter le formulaire.
$limitIp = zm_login_rate_limit($keyIp);
if ($limitIp['blocked']) {
    $error = 'Trop de tentatives échouées depuis votre IP. Réessayez dans '
        . $limitIp['retry_after'] . ' seconde(s).';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && csrf_verify($_POST['csrf_token'] ?? null)
    && !$limitIp['blocked']) {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $keyUser = zm_login_key('user', $username);

    // Verrouillage par identifiant saisi (même compte inexistant : évite l'énumération).
    $limitUser = zm_login_rate_limit($keyUser);
    if ($limitUser['blocked']) {
        $error = 'Trop de tentatives pour cet identifiant. Réessayez dans '
            . $limitUser['retry_after'] . ' seconde(s).';
    } else {
        $stmt = db()->prepare('SELECT * FROM admin_users WHERE username = :u');
        $stmt->execute(['u' => $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            // Succès : effacer les compteurs d'échecs (IP + identifiant).
            zm_login_clear($keyIp);
            zm_login_clear($keyUser);

            if (!empty($admin['totp_enabled']) && !empty($admin['totp_secret'])) {
                // 2FA activée : demander le code TOTP avant d'ouvrir la session admin.
                $_SESSION['admin_2fa_user_id'] = (int) $admin['id'];
                redirect(BASE_URL . '/admin/login-2fa.php');
            }

            zm_login_session_regenerate();
            $_SESSION['admin_id'] = (int) $admin['id'];
            redirect(BASE_URL . '/admin/index.php');
        } else {
            // Échec : enregistrer pour IP + identifiant. Message identique
            // que le compte existe ou non (évite l'énumération).
            zm_login_record_fail($keyIp);
            if ($username !== '') {
                zm_login_record_fail($keyUser);
            }
            $error = 'Identifiants incorrects.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($titre_page) ?></title>
<!-- Meme chargement que le reste de l'admin : polices locales + preload,
     donc aucun repeint de la police au premier rendu. -->
<link rel="preload" href="<?= BASE_URL ?>/assets/fonts/Inter-var-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= BASE_URL ?>/assets/fonts/BebasNeue-400-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/fonts/fonts-admin.css?v=1">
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
    <?php if ($error): $toasts[] = ['message' => e($error), 'variant' => 'danger', 'delay' => 6000]; endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <label class="form-label">Identifiant</label>
      <input type="text" name="username" class="form-control mb-3" required autofocus>
      <label class="form-label">Mot de passe</label>
      <div class="input-group has-password-toggle">
        <input type="password" name="password" class="form-control" required>
        <button class="btn btn-outline-secondary password-toggle" type="button" id="toggleAdminLoginPassword">
          <i class="bi bi-eye-slash"></i>
        </button>
      </div>
      <button type="submit" class="btn btn-brand w-100 mt-3">Se connecter</button>
    </form>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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
<?php require __DIR__ . '/includes/toasts.php'; ?>
</body>
</html>
