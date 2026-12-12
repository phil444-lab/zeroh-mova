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

<!-- Polices auto-hebergees (voir build-fonts.ps1) : plus de CDN Google, donc
     pas de second aller-retour reseau pour decouvrir les .woff2, et le
     preload les demarre en meme temps que la page. Sans cela, le texte
     s'affichait en police de secours puis etait repeint. -->
<link rel="preload" href="<?= BASE_URL ?>/assets/fonts/Inter-var-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= BASE_URL ?>/assets/fonts/BebasNeue-400-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/fonts/fonts-admin.css?v=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css?v=5">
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
      <?php $newContactMessages = count_new_contact_messages(); ?>
      <a href="<?= BASE_URL ?>/admin/messages.php" class="nav-link <?= ($active_nav ?? '') === 'messages' ? 'active' : '' ?>"><i class="bi bi-envelope"></i> Messages<?php if ($newContactMessages > 0): ?><span class="count-pill"><?= $newContactMessages ?></span><?php endif; ?></a>

      <div class="nav-section-title">Catalogue</div>
      <a href="<?= BASE_URL ?>/admin/products.php" class="nav-link <?= ($active_nav ?? '') === 'products' ? 'active' : '' ?>">
        <i class="bi bi-box-seam"></i> Produits
        <?php if ($lowStockCount > 0): ?><span class="count-pill"><?= $lowStockCount ?></span><?php endif; ?>
      </a>
      <a href="<?= BASE_URL ?>/admin/categories.php" class="nav-link <?= ($active_nav ?? '') === 'categories' ? 'active' : '' ?>"><i class="bi bi-tags"></i> Catégories</a>

      <div class="nav-section-title">Ventes</div>
      <a href="<?= BASE_URL ?>/admin/orders.php" class="nav-link <?= ($active_nav ?? '') === 'orders' ? 'active' : '' ?>"><i class="bi bi-receipt"></i> Commandes</a>
      <a href="<?= BASE_URL ?>/admin/iftz_orders.php" class="nav-link <?= ($active_nav ?? '') === 'iftz_orders' ? 'active' : '' ?>"><i class="bi bi-palette"></i> I FEEL THE ZEROH</a>
      <a href="<?= BASE_URL ?>/admin/shipping_rates.php" class="nav-link <?= ($active_nav ?? '') === 'shipping_rates' ? 'active' : '' ?>"><i class="bi bi-truck"></i> Grille de livraison</a>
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
    <div class="admin-topbar d-lg-none">
      <button class="btn btn-outline-brand btn-sm" onclick="document.getElementById('adminSidebar').classList.toggle('open')">
        <i class="bi bi-list"></i> Menu
      </button>
      <span class="fw-bold">ZEROH MOVA</span>
    </div>
    <div class="admin-content">
