<?php
// Attend $titre_page et $active_nav définis avant l'include.
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($titre_page ?? 'Admin — ' . SITE_NOM) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.jpeg">
</head>
<body>
<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="logo">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpeg" alt="ZEROH MOVA" style="width:32px; margin-bottom:8px;">
      <div style="font-weight:900; letter-spacing:1px;">ZEROH MOVA</div>
      <div style="font-size:0.7rem; color:var(--grey); text-transform:uppercase;">Admin</div>
    </div>
    <nav>
      <a href="<?= BASE_URL ?>/admin/index.php" class="<?= ($active_nav ?? '') === 'dashboard' ? 'active' : '' ?>">Tableau de bord</a>
      <a href="<?= BASE_URL ?>/admin/products.php" class="<?= ($active_nav ?? '') === 'products' ? 'active' : '' ?>">Produits</a>
      <a href="<?= BASE_URL ?>/admin/orders.php" class="<?= ($active_nav ?? '') === 'orders' ? 'active' : '' ?>">Commandes</a>
      <a href="<?= BASE_URL ?>/index.php" target="_blank">Voir le site ↗</a>
      <a href="<?= BASE_URL ?>/admin/logout.php">Déconnexion</a>
    </nav>
  </aside>
  <div class="admin-content">
