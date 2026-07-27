<?php
// Attend $titre_page et $active_nav définis avant l'include.
$lowStockCount = count_low_stock_items();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($titre_page ?? 'Admin — ' . SITE_NOM) ?></title>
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

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<link rel="icon" href="<?= BASE_URL ?>/assets/images/logo.jpeg">
</head>
<body>
<div class="admin-wrapper">
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="brand">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpeg" alt="ZEROH MOVA">
      <div>
        <div class="name">ZEROH MOVA</div>
        <div class="sub">Admin</div>
      </div>
    </div>
    <div class="admin-nav">
      <div class="nav-section-title">Vue d'ensemble</div>
      <a href="<?= BASE_URL ?>/admin/index.php" class="nav-link <?= ($active_nav ?? '') === 'dashboard' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i> Tableau de bord</a>

      <div class="nav-section-title">Catalogue</div>
      <a href="<?= BASE_URL ?>/admin/products.php" class="nav-link <?= ($active_nav ?? '') === 'products' ? 'active' : '' ?>">
        <i class="bi bi-box-seam"></i> Produits
        <?php if ($lowStockCount > 0): ?><span class="count-pill"><?= $lowStockCount ?></span><?php endif; ?>
      </a>

      <div class="nav-section-title">Ventes</div>
      <a href="<?= BASE_URL ?>/admin/orders.php" class="nav-link <?= ($active_nav ?? '') === 'orders' ? 'active' : '' ?>"><i class="bi bi-receipt"></i> Commandes</a>
      <a href="<?= BASE_URL ?>/admin/customers.php" class="nav-link <?= ($active_nav ?? '') === 'customers' ? 'active' : '' ?>"><i class="bi bi-people"></i> Clients</a>
      <a href="<?= BASE_URL ?>/admin/coupons.php" class="nav-link <?= ($active_nav ?? '') === 'coupons' ? 'active' : '' ?>"><i class="bi bi-tags"></i> Codes promo</a>

      <div class="nav-section-title">Approvisionnement</div>
      <a href="<?= BASE_URL ?>/admin/suppliers.php" class="nav-link <?= ($active_nav ?? '') === 'suppliers' ? 'active' : '' ?>"><i class="bi bi-truck"></i> Fournisseurs</a>
      <a href="<?= BASE_URL ?>/admin/purchase_orders.php" class="nav-link <?= ($active_nav ?? '') === 'purchase_orders' ? 'active' : '' ?>"><i class="bi bi-cart-check"></i> Achats</a>

      <div class="nav-section-title">Partenariats</div>
      <a href="<?= BASE_URL ?>/admin/partners.php" class="nav-link <?= ($active_nav ?? '') === 'partners' ? 'active' : '' ?>"><i class="bi bi-hand-thumbs-up"></i> Partenaires</a>

      <div class="nav-section-title">Finances</div>
      <a href="<?= BASE_URL ?>/admin/expenses.php" class="nav-link <?= ($active_nav ?? '') === 'expenses' ? 'active' : '' ?>"><i class="bi bi-cash-stack"></i> Dépenses</a>

      <div class="nav-section-title">Système</div>
      <a href="<?= BASE_URL ?>/admin/settings.php" class="nav-link <?= ($active_nav ?? '') === 'settings' ? 'active' : '' ?>"><i class="bi bi-gear"></i> Paramètres</a>
    </div>
    <div class="bottom-links">
      <a href="<?= BASE_URL ?>/index.php" target="_blank" class="sidebar-btn sidebar-btn-outline"><i class="bi bi-box-arrow-up-right"></i> Voir le site</a>
      <a href="<?= BASE_URL ?>/admin/logout.php" class="sidebar-btn sidebar-btn-danger"><i class="bi bi-door-closed"></i> Déconnexion</a>
    </div>
  </aside>

  <div class="admin-main">
    <div class="admin-topbar">
      <button class="btn btn-outline-brand btn-sm d-lg-none" onclick="document.getElementById('adminSidebar').classList.toggle('open')">
        <i class="bi bi-list"></i> Menu
      </button>
      <span class="fw-bold d-lg-none">ZEROH MOVA</span>
      <span class="d-none d-lg-block"></span>
      <button type="button" class="theme-toggle" aria-label="Changer de thème"><i class="bi bi-sun-fill"></i></button>
    </div>
    <div class="admin-content">
