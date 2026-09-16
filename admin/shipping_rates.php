<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/shipping.php';

$titre_page = 'Tarifs de livraison — Admin';
$active_nav = 'shipping_rates';

// ---------------------------------------------------------------------
// Formulaire : adresse de destination + poids du colis = appel EasyShip
// ---------------------------------------------------------------------
$defaults = [
    'dest_name'    => 'Client test',
    'dest_phone'   => '+33 6 12 34 56 78',
    'dest_addr'    => '10 Rue de Lyon',
    'dest_city'    => 'Paris',
    'dest_postal'  => '75012',
    'dest_country' => 'FR',
    'dest_weight'  => '0.5',
    'dest_value'   => '25',
    'dest_length'  => (string) (defined('EASYSHIP_PARCEL_DIMS') ? EASYSHIP_PARCEL_DIMS['length'] : 30),
    'dest_width'   => (string) (defined('EASYSHIP_PARCEL_DIMS') ? EASYSHIP_PARCEL_DIMS['width'] : 22),
    'dest_height'  => (string) (defined('EASYSHIP_PARCEL_DIMS') ? EASYSHIP_PARCEL_DIMS['height'] : 4),
];
$input = $defaults;

$providers = [];
$rate_error = null;
$saved_from = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    if (($_POST['action'] ?? '') === 'save_from') {
        // Adresse d'expédition : mêmes réglages ship_from_* que la page Réglages.
        set_setting('ship_from_name', trim($_POST['ship_from_name'] ?? ''));
        set_setting('ship_from_phone', trim($_POST['ship_from_phone'] ?? ''));
        set_setting('ship_from_address1', trim($_POST['ship_from_address1'] ?? ''));
        set_setting('ship_from_city', trim($_POST['ship_from_city'] ?? ''));
        set_setting('ship_from_state', trim($_POST['ship_from_state'] ?? ''));
        set_setting('ship_from_postal', trim($_POST['ship_from_postal'] ?? ''));
        set_setting('ship_from_country', strtoupper(trim($_POST['ship_from_country'] ?? '')));
        $saved_from = true;
    } else {
    foreach (array_keys($defaults) as $k) {
        if (isset($_POST[$k])) {
            $input[$k] = trim($_POST[$k]);
        }
    }
    $input['dest_country'] = strtoupper($input['dest_country'] ?? 'FR');
    $input['dest_weight']  = (string) max(0.1, (float) str_replace(',', '.', $input['dest_weight']));
    foreach (['dest_length', 'dest_width', 'dest_height'] as $dimKey) {
        $input[$dimKey] = (string) max(1.0, (float) str_replace(',', '.', $input[$dimKey] ?? '1'));
    }
    $parcelDims = [
        'length' => (float) $input['dest_length'],
        'width'  => (float) $input['dest_width'],
        'height' => (float) $input['dest_height'],
    ];

    if (!shipping_is_available()) {
        $rate_error = 'Aucun agrégateur configuré (EASYSHIP_API_TOKEN / SHIPPO_API_TOKEN dans includes/config.php).';
    } elseif (!easyship_origin_is_configured()) {
        $rate_error = "Adresse d'expédition incomplète : renseignez-la dans le formulaire ci-contre puis cliquez sur « Enregistrer ».";
    } else {
        $shipTo = [
            'name'          => $input['dest_name'],
            'phone'         => $input['dest_phone'],
            'address_line1' => $input['dest_addr'],
            'city'          => $input['dest_city'],
            'postal_code'   => $input['dest_postal'],
            'country_code'  => $input['dest_country'],
        ];
        $items = [
            ['name' => 'Article test', 'weight_kg' => (float) $input['dest_weight'], 'value' => (float) str_replace(',', '.', $input['dest_value'])],
        ];
        // Les deux agrégateurs interrogés indépendamment : chaque slot garde
        // ses tarifs OU son erreur (l'un peut échouer sans casser l'autre).
        $providers = shipping_get_all_rates($shipTo, $items, $parcelDims);
        if (!array_filter($providers, static fn ($s) => !empty($s['rates']))) {
            $rate_error = 'Aucun tarif retourné pour cette destination (tous agrégateurs confondus).';
        }
    }
    }
}

$from = easyship_origin_address();
$is_sandbox = defined('EASYSHIP_API_TOKEN') && str_starts_with(EASYSHIP_API_TOKEN, 'sand_');

require __DIR__ . '/includes/layout-header.php';
?>

<h1 class="h3 mb-4">Tarifs de livraison</h1>

<?php if ($saved_from): $toasts[] = ['message' => "Adresse d'expédition enregistrée.", 'variant' => 'success']; endif; ?>

<?php if ($rate_error): $toasts[] = ['message' => e($rate_error), 'variant' => 'danger', 'delay' => 6000]; endif; ?>

<div class="row g-4 mb-4">
  <div class="col-12">
    <?php if ($providers): ?>
      <?php
      // Tarif vainqueur toutes plateformes confondues (badge vert dans la
      // table du provider gagnant, encart récapitulatif au-dessus).
      $winner = shipping_cheapest($providers);
      $providerLabels = shipping_providers();
      ?>
      <?php if ($winner): ?>
        <div class="panel mb-3 d-flex align-items-center gap-2" style="border-left:4px solid #2ea043;">
          <i class="bi bi-trophy fs-4" style="color:#2ea043;"></i>
          <div>
            <strong>Tarif retenu (le moins cher des deux agrégateurs) :</strong>
            <?= e($winner['courier_name']) ?> —
            <strong><?= format_prix((float) $winner['amount']) ?></strong>
            <span class="badge bg-secondary ms-1"><?= e($providerLabels[$winner['engine']] ?? $winner['engine']) ?></span>
          </div>
        </div>
      <?php endif; ?>

      <?php foreach ($providers as $engine => $slot): ?>
        <?php $label = $providerLabels[$engine] ?? ucfirst($engine); ?>
        <div class="panel mb-3">
          <div class="panel-title d-flex align-items-center gap-2">
            <i class="bi bi-truck"></i> <?= e($label) ?>
            <?php if ($engine === 'easyship' && $is_sandbox): ?>
              <span class="badge bg-warning text-dark">sandbox — prix illustratifs</span>
            <?php elseif ($engine === 'shippo' && defined('SHIPPO_API_TOKEN') && str_starts_with(SHIPPO_API_TOKEN, 'shippo_test_')): ?>
              <span class="badge bg-warning text-dark">mode test — tarifs simulés</span>
            <?php endif; ?>
          </div>
          <?php if (!empty($slot['error'])): ?>
            <div class="alert alert-danger mb-0 py-2 small">
              <i class="bi bi-exclamation-triangle"></i> <?= e($slot['error']) ?>
            </div>
          <?php elseif (empty($slot['rates'])): ?>
            <p class="small text-secondary mb-0">Aucun tarif retourné par cet agrégateur pour cette destination.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-admin align-middle">
                <thead><tr><th>Transporteur</th><th>Délai</th><th class="text-end">Prix</th></tr></thead>
                <tbody>
                  <?php foreach ($slot['rates'] as $i => $r): ?>
                    <tr <?= ($winner && $winner['engine'] === $engine && $i === 0) ? 'class="table-warning"' : '' ?>>
                      <td><?= e($r['courier_name'] ?: 'Transporteur n°' . ($i + 1)) ?></td>
                      <td><?= ($r['min_delivery'] !== null && $r['max_delivery'] !== null)
                            ? (int) $r['min_delivery'] . '–' . (int) $r['max_delivery'] . ' j'
                            : '—' ?></td>
                      <td class="text-end fw-bold"><?= format_prix((float) $r['amount']) ?>
                        <?php if ($winner && $winner['engine'] === $engine && $i === 0): ?>
                          <span class="badge bg-success ms-1">moins cher</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <p class="small text-secondary mb-0"><?= count($slot['rates']) ?> tarif(s) renvoyé(s) par <?= e($label) ?>.</p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="panel text-center text-secondary">
        <i class="bi bi-truck display-6 d-block mb-2"></i>
        Renseigne une destination puis clique sur « Calculer les tarifs ».
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <form method="post" class="panel">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_from">
      <h2 class="h6 mb-3"><i class="bi bi-box-seam"></i> Adresse d'expédition</h2>

      <label class="form-label">Nom de l'expéditeur</label>
      <input type="text" name="ship_from_name" class="form-control mb-3" value="<?= e($from['name'] ?? '') ?>">

      <label class="form-label">Téléphone</label>
      <input type="text" name="ship_from_phone" class="form-control mb-3" value="<?= e($from['phone'] ?? '') ?>">

      <label class="form-label">Adresse (rue)</label>
      <input type="text" name="ship_from_address1" class="form-control mb-3" value="<?= e($from['address_line1'] ?? '') ?>">

      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-label">Ville</label>
          <input type="text" name="ship_from_city" class="form-control" value="<?= e($from['city'] ?? '') ?>">
        </div>
        <div class="col-6">
          <label class="form-label">Code postal</label>
          <input type="text" name="ship_from_postal" class="form-control" value="<?= e($from['postal_code'] ?? '') ?>">
        </div>
      </div>

      <div class="row g-2 mb-4">
        <div class="col-6">
          <label class="form-label">Région / État <span class="text-secondary">(optionnel)</span></label>
          <input type="text" name="ship_from_state" class="form-control" value="<?= e($from['state'] ?? '') ?>">
        </div>
        <div class="col-6">
          <label class="form-label">Pays <span class="text-secondary">(ISO-2)</span></label>
          <input type="text" name="ship_from_country" class="form-control" maxlength="2" value="<?= e($from['country_code'] ?? '') ?>">
        </div>
      </div>

      <button type="submit" class="btn btn-brand">Enregistrer</button>
    </form>
  </div>

  <div class="col-lg-6">
    <form method="post" class="panel">
      <?= csrf_field() ?>
      <h2 class="h6 mb-3"><i class="bi bi-geo-alt"></i> Destination</h2>
      <label class="form-label">Nom du destinataire</label>
      <input type="text" name="dest_name" class="form-control mb-3" value="<?= e($input['dest_name']) ?>">

      <label class="form-label">Téléphone</label>
      <input type="text" name="dest_phone" class="form-control mb-3" value="<?= e($input['dest_phone']) ?>">

      <label class="form-label">Adresse (rue)</label>
      <input type="text" name="dest_addr" class="form-control mb-3" value="<?= e($input['dest_addr']) ?>">

      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-label">Ville</label>
          <input type="text" name="dest_city" class="form-control" value="<?= e($input['dest_city']) ?>">
        </div>
        <div class="col-6">
          <label class="form-label">Code postal</label>
          <input type="text" name="dest_postal" class="form-control" value="<?= e($input['dest_postal']) ?>">
        </div>
      </div>

      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-label">Pays (ISO-2)</label>
          <input type="text" name="dest_country" class="form-control" maxlength="2" value="<?= e($input['dest_country']) ?>">
        </div>
        <div class="col-6">
          <label class="form-label">Poids du colis (kg)</label>
          <input type="text" name="dest_weight" class="form-control" value="<?= e($input['dest_weight']) ?>">
        </div>
      </div>

      <label class="form-label">Valeur déclarée (€)</label>
      <input type="text" name="dest_value" class="form-control mb-3" value="<?= e($input['dest_value']) ?>">

      <label class="form-label">Dimensions du colis (cm)</label>
      <div class="row g-2 mb-4">
        <div class="col-4">
          <input type="text" name="dest_length" class="form-control" inputmode="decimal" value="<?= e($input['dest_length']) ?>" aria-label="Longueur (cm)">
          <small class="text-secondary">Longueur</small>
        </div>
        <div class="col-4">
          <input type="text" name="dest_width" class="form-control" inputmode="decimal" value="<?= e($input['dest_width']) ?>" aria-label="Largeur (cm)">
          <small class="text-secondary">Largeur</small>
        </div>
        <div class="col-4">
          <input type="text" name="dest_height" class="form-control" inputmode="decimal" value="<?= e($input['dest_height']) ?>" aria-label="Hauteur (cm)">
          <small class="text-secondary">Hauteur</small>
        </div>
      </div>

      <button type="submit" class="btn btn-brand">Calculer les tarifs</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
