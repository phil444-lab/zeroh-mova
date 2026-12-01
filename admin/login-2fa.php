<?php
// Deuxième étape de la connexion admin : vérification du code TOTP (2FA).
// Accessible uniquement si $_SESSION['admin_2fa_user_id'] a été positionné
// par admin/login.php après validation du mot de passe.
require_once __DIR__ . '/../includes/functions.php';
zm_force_https();

$userId = (int) ($_SESSION['admin_2fa_user_id'] ?? 0);
if ($userId <= 0) {
    redirect(BASE_URL . '/admin/login.php');
}

// Charger l'utilisateur concerné (vérifier que la 2FA est bien activée).
$stmt = db()->prepare('SELECT id, username, totp_secret, totp_enabled FROM admin_users WHERE id = :id');
$stmt->execute(['id' => $userId]);
$admin = $stmt->fetch();

if (!$admin || !zm_totp_is_enabled($admin)) {
    // 2FA non activée pour ce compte : ouvrir la session directement.
    unset($_SESSION['admin_2fa_user_id']);
    zm_login_session_regenerate();
    $_SESSION['admin_id'] = (int) $admin['id'];
    redirect(BASE_URL . '/admin/index.php');
}

$titre_page = 'Vérification en deux étapes — ' . SITE_NOM;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $code = trim($_POST['totp_code'] ?? '');

    if (zm_totp_verify($admin['totp_secret'], $code)) {
        // Succès : ouvrir la session admin et supprimer le jeton 2FA en attente.
        unset($_SESSION['admin_2fa_user_id']);
        zm_login_session_regenerate();
        $_SESSION['admin_id'] = (int) $admin['id'];
        redirect(BASE_URL . '/admin/index.php');
    }

    $error = 'Code de vérification invalide.';
}

require __DIR__ . '/includes/layout-header.php';
?>

<h1 class="h3 mb-4">Vérification en deux étapes</h1>

<div class="panel">
  <p>Entrez le code à 6 chiffres généré par votre application d'authentification (Google Authenticator ou équivalent) pour le compte <strong><?= e($admin['username']) ?></strong>.</p>

  <?php if ($error): $toasts[] = ['message' => e($error), 'variant' => 'danger', 'delay' => 6000]; endif; ?>

  <form method="post" style="max-width:340px;">
    <?= csrf_field() ?>
    <label class="form-label">Code de vérification (6 chiffres)</label>
    <input type="text" name="totp_code" class="form-control mb-3" inputmode="numeric" maxlength="6" pattern="\d{6}" required autofocus>
    <p class="form-text small">Le code est valable 30 secondes. S'il ne fonctionne pas, attendez le nouveau code généré par l'application.</p>
    <button type="submit" class="btn btn-brand w-100">Vérifier le code</button>
  </form>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>