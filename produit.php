<?php
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
$product = $slug ? get_product_by_slug($slug) : null;

if (!$product) {
    http_response_code(404);
    $titre_page = 'Produit introuvable — ' . SITE_NOM;
    require __DIR__ . '/includes/site-header.php';
    echo '<div class="container zm-section text-center"><p>' . t('produit.ce_produit_n_existe_pas') . '</p><a href="' . BASE_URL . '/boutique.php" class="btn btn-brand">' . t('btn.retour_boutique') . '</a></div>';
    require __DIR__ . '/includes/site-footer.php';
    exit;
}

$titre_page = e($product['name']) . ' — ' . SITE_NOM;
$images = get_product_images($product['id']);
$sizes = get_product_sizes($product['id']);
// Stock à zéro sur toutes les tailles : le bouton devient « Épuisé ».
$estEpuise = zm_produit_epuise($sizes);
$isMovaCap = str_contains((string)($product['slug'] ?? ''), 'mova-cap');
$productCategories = get_product_categories($product['id']);
// Description dans la langue active (anglaise si renseignée en admin).
$descriptionAffichee = zm_product_description($product);

// Détection catégorie Pretty Mova : le guide des tailles n'est affiché
// que pour les produits de cette catégorie.
$estPrettyMova = false;
foreach ($productCategories as $cat) {
    if ($cat['slug'] === 'pretty-mova') {
        $estPrettyMova = true;
        break;
    }
}

// Bande défilante précommande : affichée uniquement pour l'article « I FEEL THE ZEROH ».
// Masquée si toutes les tailles sont épuisées : la précommande n'a plus de sens.
$showPreorderBanner = zm_produit_requiert_noms($product) && !$estEpuise;

// ---------------------------------------------------------------------
// Données SEO : méta dynamiques + JSON-LD Product + Breadcrumb
// ---------------------------------------------------------------------
$firstImage = $images[0]['path'] ?? null;
$seoImage = $firstImage ? image_url($firstImage) : (BASE_URL . '/assets/images/logo.jpeg');

$breadcrumbItems = [
    ['name' => t('breadcrumb.accueil'), 'url' => zm_seo_canonical('index.php')],
    ['name' => t('breadcrumb.boutique'), 'url' => zm_seo_canonical('boutique.php')],
    ['name' => e($product['name']), 'url' => zm_seo_canonical('produit.php?slug=' . urlencode((string) $product['slug']))],
];

$GLOBALS['seo'] = [
    'title' => e($product['name']) . ' — ' . SITE_NOM,
    'description' => (string) strip_tags(substr($descriptionAffichee, 0, 160)) . ' — ' . e(get_setting('shop_name', SITE_NOM)),
    'image' => $seoImage,
    'canonical' => zm_seo_canonical('produit.php?slug=' . urlencode((string) $product['slug'])),
    'robots' => 'index, follow',
];

$GLOBALS['seo_json_ld'] = zm_json_ld_product(array_merge($product, ['description' => $descriptionAffichee]), $images)
    . zm_json_ld_breadcrumb($breadcrumbItems);

require __DIR__ . '/includes/site-header.php';
?>

<?php if ($showPreorderBanner): ?>
  <?php $textePrecommande = t('boutique.precommande_banniere'); ?>
  <div class="zm-preorder-marquee">
    <div class="zm-marquee-track">
      <span class="zm-marquee-content"><i class="bi bi-bell-fill me-2"></i><?= e($textePrecommande) ?></span>
      <span class="zm-marquee-content"><i class="bi bi-bell-fill me-2"></i><?= e($textePrecommande) ?></span>
      <span class="zm-marquee-content"><i class="bi bi-bell-fill me-2"></i><?= e($textePrecommande) ?></span>
      <span class="zm-marquee-content"><i class="bi bi-bell-fill me-2"></i><?= e($textePrecommande) ?></span>
    </div>
  </div>
<?php endif; ?>

<div class="container zm-section" style="padding-top:60px;">
  <?php if ((string)($product['slug'] ?? '') === 'i-feel-the-zeroh'): ?>
  <div id="zm-pdp-loader" class="zm-pdp-loader" role="status" aria-label="Chargement de la fiche">
    <div class="zm-pdp-loader-spinner" aria-hidden="true"></div>
    <div class="zm-pdp-loader-text">ZEROH MOVA VISION</div>
  </div>
  <?php endif; ?>
  <p class="zm-breadcrumb">
    <a href="<?= BASE_URL ?>/index.php"><?= t('breadcrumb.accueil') ?></a>
    <span class="sep">/</span>
    <a href="<?= BASE_URL ?>/boutique.php"><?= t('breadcrumb.boutique') ?></a>
    <span class="sep">/</span>
    <span class="current"><?= e($product['name']) ?></span>
  </p>
  <div class="row g-5">
    <div class="col-lg-6 zm-gallery" data-aos="fade-right" data-pdp-gallery>
      <?php $loop_index = 0; ?>
      <?php $svg_index = 0; ?>
      <?php foreach ($images as $img): ?>
        <?php $loop_index++; ?>
        <?php $isSvg = pathinfo($img['path'], PATHINFO_EXTENSION) === 'svg'; ?>
        <?php if ($isSvg): ?>
          <?php $svg_index++; ?>
          <?php $isFirstSvg = $svg_index === 1; ?>
          <!-- Tous les SVG sont injectés en ligne pour pouvoir être recolorés par le JS.
               Les non-premiers sont cachés (attribut hidden) pour ne pas encombrer la galerie,
               mais restent dans le DOM (et dans la série de la lightbox). -->
          <figure data-lightbox="pdp"
                data-lightbox-src="<?= e(image_url($img['path'])) ?>"
                data-lightbox-caption="<?= e($product['name']) ?>"
                role="button" tabindex="0"
                aria-label="Agrandir l'image <?= e($product['name']) ?>"
                class="zm-pdp-svg zm-recolor<?= !$isFirstSvg ? ' hidden' : '' ?>">
            <?php
              $svgPath = $img['path'];
              $isRemoteSvg = preg_match('#^https?://#i', $svgPath);

              // Lire le contenu SVG : fichier local ou URL distante (Cloudinary après migration).
              if ($isRemoteSvg) {
                  $svg = @file_get_contents($svgPath);
                  if ($svg === false) {
                      $ch = curl_init($svgPath);
                      curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => false]);
                      $svg = curl_exec($ch) ?: false;
                      curl_close($ch);
                  }
              } else {
                  $svg = @file_get_contents(__DIR__ . '/' . $svgPath);
              }

              if ($svg === false) {
                  // Le SVG est illisible : repli sur une balise img classique.
              ?>
            <img src="<?= e(image_url($svgPath)) ?>" alt="<?= e($product['name']) ?>"
                 data-lightbox="pdp" role="button" tabindex="0"
                 aria-label="Agrandir l'image <?= e($product['name']) ?>"
                 decoding="async" <?= $loop_index === 1 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            <?php
                  $skipSvg = true;
              } else {
                  $skipSvg = false;
                  // Déterminer l'URL de base pour réécrire les références relatives (.webp embarquées).
                  if ($isRemoteSvg) {
                      // URL Cloudinary : https://res.cloudinary.com/zo80qty4/image/upload/v1795880299/zeroh-mova/products/FICHIER.svg
                      if (preg_match('#^(https?://[^/]+/image/upload/v\d+/.+/)#', $svgPath, $m)) {
                          $svgRoot = $m[1]; // finie par /
                      } else {
                          $svgRoot = '';
                      }
                  } else {
                      $svgBase = rtrim((string) BASE_URL, '/');
                      if ($svgBase !== '' && !preg_match('#^https?://#i', $svgBase)) {
                          $svgBase = '/' . ltrim($svgBase, '/');
                      }
                      $svgDir = dirname($svgPath); // ex. assets/images/products
                      $svgRoot = $svgBase . '/' . $svgDir . '/';
                  } // fin if/else distant vs local
              } // fin else ($svg lisible)
              ?>
              <?php if (!$skipSvg): ?>
                  <?php
                      $svg = preg_replace(
                  '{(xlink:)?href="([^"]+\.webp)"}',
                  '${1}href="' . $svgRoot . '${2}"',
                  $svg
              );

              // Remplit le cadre 3/4 sans déformer (léger recadrage latéral, le teeshirt reste centré)
              if (!preg_match('/<svg\b[^>]*preserveAspectRatio/i', $svg)) {
                  $svg = preg_replace('/<svg\b/i', '<svg preserveAspectRatio="xMidYMid slice"', $svg, 1);
              }
              // Supprime le filtre de grain (taches visibles sur la photo de fond)
              $svg = preg_replace('{<g filter="url\(#filter0_n[^"]*\)">\s*(<rect[^>]*/>)\s*</g>}s', '$1', $svg);
              $svg = preg_replace('{<filter id="filter0_n.*?</filter>}s', '', $svg);
              echo $svg;
                  ?>
              <?php endif; ?>
          </figure>
        <?php else: ?>
          <!-- Seule la première photo est chargée en priorité (c'est celle
               visible sans défiler) ; les suivantes attendent d'approcher de
               l'écran, pour que la fiche s'affiche immédiatement.
               data-lightbox="pdp" : clic sur l'image = ouverture dans la
               visionneuse plein écran (voir main.js, module LIGHTBOX) ;
               toutes les images de la fiche forment une série navigable. -->
          <img src="<?= e(image_cdn_url($img['path'], 800)) ?>" alt="<?= e($product['name']) ?>" width="800" height="800"
               data-lightbox="pdp" role="button" tabindex="0"
               aria-label="Agrandir l'image <?= e($product['name']) ?>"
               decoding="async" <?= $loop_index === 1 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <div class="col-lg-6" data-aos="fade-left" data-add-to-cart data-product-id="<?= (int) $product['id'] ?>" data-pdp-details <?= $isMovaCap ? 'data-is-movcap="1"' : '' ?>>
      <h1 class="display-5"><?= e($product['name']) ?></h1>
      <span class="zm-price fs-3 d-block mb-3" data-pdp-base-price="<?= (float) $product['price'] ?>"><?= format_prix((float) $product['price']) ?></span>
<span class="zm-pdp-surcharge text-muted small d-none mt-1"><?= t('produit.surcharge_degrade') ?></span>
      <p class="text-secondary"><?= nl2br(e($descriptionAffichee)) ?></p>

      <!-- Taille et Quantité sur la même ligne -->
      <div class="pdp-options-row">
        <?php
        $isSleeve = str_contains((string)($product['slug'] ?? ''), 'sleeve');
        $slugLower = strtolower((string)($product['slug'] ?? ''));
        $nameLower = strtolower((string)($product['name'] ?? ''));
        if (str_contains($slugLower, 'black') || str_contains($nameLower, 'noir')) {
            $productColor = 'black';
        } elseif (str_contains($slugLower, 'red') || str_contains($nameLower, 'rouge')) {
            $productColor = 'red';
        } elseif (str_contains($slugLower, 'pink') || str_contains($nameLower, 'rose')) {
            $productColor = 'pink';
        } else {
            $productColor = 'other';
        }
        $lateDecemberSizes = [];
        if ($isSleeve) {
            switch ($productColor) {
                case 'black': $lateDecemberSizes = ['S', 'L', 'M']; break;
                case 'red':   $lateDecemberSizes = ['S', 'M']; break;
                case 'pink':  $lateDecemberSizes = ['S', 'L', 'M']; break;
            }
        }
        ?>
        <?php if (!$isMovaCap): ?>
        <div class="pdp-option-col">
          <label class="form-label"><?= t('produit.taille') ?></label>
          <div class="size-row">
            <?php foreach ($sizes as $s): ?>
              <button type="button" class="size-btn" data-size="<?= e($s['size']) ?>" <?= $isSleeve ? 'data-long-sleeve="1"' : '' ?> <?= in_array($s['size'], $lateDecemberSizes) ? 'data-late-december="1"' : '' ?> <?= $s['stock'] <= 0 ? 'disabled' : '' ?>><?= e($s['size']) ?></button>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <div class="pdp-option-col">
          <label class="form-label"><?= t('produit.quantite') ?></label>
          <div class="zm-pdp-qty" data-pdp-qty>
            <button type="button" class="btn btn-brand-outline btn-sm zm-qty-btn" data-pdp-step="-1" aria-label="<?= t('produit.diminuer_quantite') ?>"><i class="bi bi-dash"></i></button>
            <span class="zm-qty-value fw-bold" data-pdp-qty-value>1</span>
            <button type="button" class="btn btn-brand-outline btn-sm zm-qty-btn" data-pdp-step="1" aria-label="<?= t('produit.augmenter_quantite') ?>"><i class="bi bi-plus"></i></button>
          </div>

        </div>
      </div>

      <?php
      // La section « Couleur du motif » ne s'affiche que si le produit a au moins une image SVG
      $hasSvgImage = false;
      foreach ($images as $imgCheck) {
        if (pathinfo($imgCheck['path'], PATHINFO_EXTENSION) === 'svg') {
          $hasSvgImage = true;
          break;
        }
      }
      // Personnalisation par noms : affichée uniquement pour l'article "I FEEL THE ZEROH".
      $requiertNoms = zm_produit_requiert_noms($product);
      if ($hasSvgImage || $requiertNoms): ?>
        <?php if ($requiertNoms): ?>
          <!-- Champ obligatoire : un nom par exemplaire commandé (article "I FEEL THE ZEROH"). -->
          <label class="form-label mt-4"><?= t('produit.noms_personnaliser_obligatoire') ?></label>
          <p class="form-text small mb-2"><?= t('produit.noms_aide') ?></p>
          <textarea class="form-control" name="personnalisation_noms" id="personnalisation-noms" rows="3" required
                    placeholder="<?= e(t('produit.noms_placeholder')) ?>"></textarea>
          <div class="mt-2 small text-secondary" id="noms-compte"></div>
        <?php endif; ?>
        <?php if ($hasSvgImage): ?>
        <?php
        // [nom, couleurs (2 à 5), angle]
        $gradPresets = [
          ['Coucher de soleil', ['#FF9A1F', '#FF3D6E'], 45],
          ['Lagon',             ['#00E6A8', '#14B8E6', '#8B5CF6'], 45],
          ['Océan',             ['#00C6FF', '#0072FF'], 45],
          ['Pastel',            ['#DDF57A', '#C8A2FF'], 45],
          ['Arc-en-ciel',       ['#FF3B3B', '#FFD23B', '#3BFF6A', '#3BB0FF', '#B03BFF'], 45],
          ['Chrome',            ['#F2F2F5', '#8A8D96', '#EDEDF0', '#9A9DA6'], 45],
          ['Feu',               ['#FFC107', '#FF6A00', '#E00000'], 45],
          ['Rose pêche',        ['#FFC9B8', '#F7B0CF', '#C3A6EE'], 45],
        ];
        ?>
        <!-- Sélecteur de couleur du motif du vêtement (côté client, sans framework).
             mb-4 : espace garanti avant le bouton « Ajouter au panier ». -->
        <label class="form-label mt-4"><?= t('produit.couleur_motif') ?></label>
        <div class="zm-pdp-colors mb-4" data-pdp-colors>
          <div class="zm-color-mode" role="group" aria-label="Mode de couleur du motif">
            <button type="button" class="zm-mode-btn active" data-mode="solid"><?= t('produit.mode_unie') ?></button>
            <button type="button" class="zm-mode-btn" data-mode="gradient"><?= t('produit.mode_degrade') ?></button>
          </div>

          <!-- ========== Couleurs unies ========== -->
          <div class="zm-color-panel zm-panel-solid">
            <p class="zm-sub-title"><?= t('produit.couleurs') ?></p>
            <div class="zm-swatches" aria-label="Couleurs unies du motif">
              <?php
              $solidColors = [
                '#EE156C' => "Rose d'origine", '#FF0000' => 'Noir', '#FFFFFF' => 'Blanc',
                '#F97316' => 'Orange', '#2563EB' => 'Bleu', '#10B981' => 'Vert',
              ];
              foreach ($solidColors as $hex => $label): ?>
                <button type="button"
                        class="zm-chip zm-solid-chip<?= $hex === '#EE156C' ? ' active' : '' ?>"
                        data-color="<?= $hex ?>"
                        style="background:<?= $hex ?>"
                        title="<?= e($label) ?>" aria-label="<?= e($label) ?>"></button>
              <?php endforeach; ?>
            </div>

            <p class="zm-sub-title"><?= t('produit.ta_propre_couleur') ?></p>
            <div class="zm-own-color">
              <label class="zm-chip zm-chip-picker" title="<?= t('produit.choisir_couleur') ?>">
                <input type="color" value="#ee156c" data-zm-picker aria-label="<?= t('produit.choisir_couleur') ?>">
              </label>
              <input type="text" class="zm-hex" value="#EE156C" maxlength="7"
                     spellcheck="false" autocomplete="off" data-zm-hex
                     aria-label="<?= t('produit.code_couleur') ?>">
            </div>

            <button type="button" class="zm-btn-reset" data-zm-reset><?= t('produit.reinitialiser') ?></button>
          </div>

          <!-- ========== Dégradés ========== -->
          <div class="zm-color-panel zm-panel-gradient" hidden>
            <p class="zm-sub-title"><?= t('produit.direction_degrade') ?></p>
            <div class="zm-angle-slider">
              <span class="zm-angle-label"><?= t('produit.angle_degrade') ?>: <b data-zm-angle-text>45</b>°</span>
              <input type="range" min="0" max="360" step="5" value="45" data-zm-angle>
            </div>

            <p class="zm-sub-title"><?= t('produit.degrades_preddefinis') ?></p>
            <div class="zm-presets" role="group" aria-label="Dégradés prédéfinis">
              <?php foreach ($gradPresets as $p): ?>
                <button type="button" class="zm-chip"
                        data-zm-gradient
                        data-colors="<?= e(implode(',', $p[1])) ?>"
                        data-angle="<?= (int) $p[2] ?>"
                        title="<?= e($p[0]) ?>" aria-label="<?= e($p[0]) ?>"
                        style="background:linear-gradient(<?= (int) $p[2] + 90 ?>deg, <?= e(implode(', ', $p[1])) ?>)"></button>
              <?php endforeach; ?>
            </div>

            <p class="zm-sub-title"><?= t('produit.ton_propre_degrade') ?></p>
            <div class="zm-own-grad">
              <label class="zm-chip zm-chip-picker" title="<?= t('produit.couleur_debut') ?>">
                <input type="color" value="#ee156c" data-zm-grad-color1 aria-label="<?= t('produit.couleur_debut') ?>">
              </label>
              <label class="zm-chip zm-chip-picker" title="<?= t('produit.couleur_milieu') ?>">
                <input type="color" value="#f44441" data-zm-grad-color-mid aria-label="<?= t('produit.couleur_milieu') ?>">
              </label>
              <label class="zm-chip zm-chip-picker" title="<?= t('produit.couleur_fin') ?>">
                <input type="color" value="#f97316" data-zm-grad-color2 aria-label="<?= t('produit.couleur_fin') ?>">
              </label>
            </div>
          </div>
        </div>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($estPrettyMova): ?>
      <!-- Guide des tailles : menu déroulant avant le bouton « Ajouter au panier » -->
      <div class="accordion mt-4 mb-4" id="accordionGuideTailles">
        <div class="accordion-item border-0 shadow-sm">
          <h2 class="accordion-header" id="headingGuideTailles">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseGuideTailles" aria-expanded="false" aria-controls="collapseGuideTailles" style="background: var(--zm-orange); color: #0a0a0a; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border: none; box-shadow: none;">
              <i class="bi bi-rulers me-2"></i><?= t('produit.guide_tailles') ?>
            </button>
          </h2>
          <div id="collapseGuideTailles" class="accordion-collapse collapse" aria-labelledby="headingGuideTailles" data-bs-parent="#accordionGuideTailles">
            <div class="accordion-body p-3">
              <div class="table-responsive">
                <table class="table table-sm table-bordered text-center align-middle mb-0">
                  <thead class="table-dark">
                    <tr>
                      <th></th>
                      <th>36 <br><span class="small fw-normal">XS</span></th>
                      <th>38 <br><span class="small fw-normal">S</span></th>
                      <th>40 <br><span class="small fw-normal">M</span></th>
                      <th>42 <br><span class="small fw-normal">L</span></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <th class="text-start fw-bold">Taille (FR)</th>
                      <td>36</td><td>38</td><td>40</td><td>42</td>
                    </tr>
                    <tr>
                      <th class="text-start fw-bold">Taille (Int.)</th>
                      <td>XS</td><td>S</td><td>M</td><td>L</td>
                    </tr>
                    <tr>
                      <th class="text-start fw-bold">Poitrine (cm)</th>
                      <td>70</td><td>76</td><td>82</td><td>88</td>
                    </tr>
                    <tr>
                      <th class="text-start fw-bold">Tour de taille (cm)</th>
                      <td>58</td><td>64</td><td>70</td><td>76</td>
                    </tr>
                    <tr>
                      <th class="text-start fw-bold">Hanches (cm)</th>
                      <td>87–93</td><td>93–99</td><td>99–105</td><td>105–111</td>
                    </tr>
                    <tr>
                      <th class="text-start fw-bold">Carrure (cm)</th>
                      <td>35</td><td>36</td><td>37</td><td>38</td>
                    </tr>
                    <tr>
                      <th class="text-start fw-bold">Longueur (cm)</th>
                      <td>48,5</td><td>50</td><td>51,5</td><td>53</td>
                    </tr>
                    <tr>
                      <th class="text-start fw-bold">Manches (cm)</th>
                      <td>16,5</td><td>17,2</td><td>17,9</td><td>18,6</td>
                    </tr>
                  </tbody>
                </table>
                <!-- <p class="mb-0 small text-muted mt-2">Mesures exprimées en centimètres (cm).</p> -->
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Espace entre le guide des tailles et le bouton d'ajout au panier -->
      <?php if ($estEpuise): ?>
        <!-- Toutes les tailles sont à zéro : bouton bloqué, rouge adouci. -->
        <button type="button" class="btn btn-epuise btn-lg w-100 mt-4" disabled aria-disabled="true"><?= t('btn.epuise') ?></button>
      <?php else: ?>
        <button type="button" class="btn btn-brand btn-lg w-100 mt-4" data-add-btn <?= $isMovaCap ? '' : 'disabled' ?>><?= t('btn.ajouter_au_panier') ?></button>
      <?php endif; ?>

      <p class="mt-4 d-lg-none">
        <a href="<?= BASE_URL ?>/panier.php" class="btn btn-brand-outline"><?= t('btn.voir_mon_panier') ?> <i class="bi bi-arrow-right ms-1"></i></a>
      </p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
