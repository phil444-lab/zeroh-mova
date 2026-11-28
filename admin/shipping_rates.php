<?php
require_once __DIR__ . '/includes/auth.php';
$active_nav = 'shipping_rates';
$titre_page = 'Grille de livraison — Admin';

$error = null;
$success = null;
$decimal = static function ($value): float {
    return round((float) str_replace(',', '.', trim((string) $value)), 3);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'save_zone') {
            $id = (int) ($_POST['zone_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $countries = trim($_POST['countries'] ?? '');
            $active = isset($_POST['is_active']) ? 1 : 0;
            if ($name === '' || $countries === '') {
                throw new RuntimeException('Le nom et la liste des pays sont obligatoires.');
            }
            if ($id > 0) {
                $stmt = db()->prepare('UPDATE shipping_zones SET name=:name, countries=:countries, is_active=:active WHERE id=:id');
                $stmt->execute(compact('name', 'countries', 'active', 'id'));
            } else {
                $code = strtoupper(trim($_POST['code'] ?? ''));
                if (!preg_match('/^[A-Z0-9_]{2,30}$/', $code)) {
                    throw new RuntimeException('Le code doit contenir 2 à 30 lettres, chiffres ou tirets bas.');
                }
                $stmt = db()->prepare('INSERT INTO shipping_zones (code,name,countries,is_active) VALUES (:code,:name,:countries,:active)');
                $stmt->execute(compact('code', 'name', 'countries', 'active'));
            }
            $success = 'Zone enregistrée.';
        } elseif ($action === 'save_rate') {
            $id = (int) ($_POST['rate_id'] ?? 0);
            $zone_id = (int) ($_POST['zone_id'] ?? 0);
            $carrier = trim($_POST['carrier'] ?? '');
            $service = trim($_POST['service'] ?? '');
            $min = $decimal($_POST['min_weight_kg'] ?? 0);
            $maxRaw = trim((string) ($_POST['max_weight_kg'] ?? ''));
            $max = $maxRaw === '' ? null : $decimal($maxRaw);
            $price = round((float) str_replace(',', '.', $_POST['price'] ?? ''), 2);
            $currency = strtoupper(trim($_POST['currency'] ?? 'EUR'));
            $active = isset($_POST['is_active']) ? 1 : 0;
            if ($zone_id < 1 || $carrier === '' || $service === '' || $min < 0 || ($max !== null && $max <= $min) || $price < 0 || !preg_match('/^[A-Z]{3}$/', $currency)) {
                throw new RuntimeException('Vérifiez la zone, le transporteur, le service, les bornes et le prix. Le maximum doit être supérieur au minimum.');
            }
            if ($id > 0) {
                $stmt = db()->prepare('UPDATE shipping_rates SET zone_id=:zone_id,carrier=:carrier,service=:service,min_weight_kg=:min,max_weight_kg=:max,price=:price,currency=:currency,is_active=:active WHERE id=:id');
                $params = compact('zone_id', 'carrier', 'service', 'min', 'max', 'price', 'currency', 'active', 'id');
            } else {
                $stmt = db()->prepare('INSERT INTO shipping_rates (zone_id,carrier,service,min_weight_kg,max_weight_kg,price,currency,is_active) VALUES (:zone_id,:carrier,:service,:min,:max,:price,:currency,:active)');
                $params = compact('zone_id', 'carrier', 'service', 'min', 'max', 'price', 'currency', 'active');
            }
            $stmt->execute($params);
            $success = 'Tarif enregistré.';
        } elseif ($action === 'save_packaging') {
            $id = (int) ($_POST['packaging_id'] ?? 0);
            $label = trim($_POST['label'] ?? '');
            $min = $decimal($_POST['min_weight_kg'] ?? -1);
            $maxRaw = trim((string) ($_POST['max_weight_kg'] ?? ''));
            $max = $maxRaw === '' ? null : $decimal($maxRaw);
            $extra = $decimal($_POST['extra_weight_kg'] ?? -1);

            if ($label === '' || $min < 0 || ($max !== null && $max <= $min) || $extra < 0) {
                throw new RuntimeException('Vérifiez le libellé, les bornes de poids et le supplément. Le maximum doit être supérieur au minimum.');
            }

            $check = db()->prepare('SELECT id, min_weight_kg, max_weight_kg, extra_weight_kg FROM packaging_rules WHERE id <> :id ORDER BY min_weight_kg ASC');
            $check->execute(['id' => $id]);
            $rules = array_map(static function (array $rule): array {
                $rule['min'] = (float) $rule['min_weight_kg'];
                $rule['max'] = $rule['max_weight_kg'] === null ? null : (float) $rule['max_weight_kg'];
                $rule['extra'] = (float) $rule['extra_weight_kg'];
                return $rule;
            }, $check->fetchAll());
            $rules[] = ['id' => $id, 'min' => $min, 'max' => $max, 'extra' => $extra];
            usort($rules, static fn (array $a, array $b): int => $a['min'] <=> $b['min']);

            if (count($rules) !== count(array_unique(array_column($rules, 'min')))) {
                throw new RuntimeException('Deux tranches ne peuvent pas commencer au même poids minimum.');
            }
            if (abs($rules[0]['min']) > 0.000001) {
                throw new RuntimeException('Une règle doit commencer exactement à 0 kg.');
            }
            foreach ($rules as $index => $rule) {
                if ($rule['extra'] < 0 || ($rule['max'] !== null && $rule['max'] <= $rule['min'])) {
                    throw new RuntimeException('Chaque tranche doit avoir un supplément positif ou nul et un maximum supérieur au minimum.');
                }
                if ($index > 0) {
                    $previousMax = $rules[$index - 1]['max'];
                    if ($previousMax === null) {
                        throw new RuntimeException('Une tranche sans limite doit toujours être la dernière.');
                    }
                    if (abs($previousMax - $rule['min']) > 0.000001) {
                        throw new RuntimeException('Les tranches doivent être continues : le minimum suivant doit être égal au maximum précédent.');
                    }
                }
                if ($rule['max'] === null && $index !== array_key_last($rules)) {
                    throw new RuntimeException('Seule la dernière tranche peut avoir un maximum sans limite.');
                }
            }

            if ($id > 0) {
                $stmt = db()->prepare('UPDATE packaging_rules SET label=:label,min_weight_kg=:min,max_weight_kg=:max,extra_weight_kg=:extra WHERE id=:id');
                $stmt->execute(compact('label', 'min', 'max', 'extra', 'id'));
            } else {
                $stmt = db()->prepare('INSERT INTO packaging_rules (label,min_weight_kg,max_weight_kg,extra_weight_kg) VALUES (:label,:min,:max,:extra)');
                $stmt->execute(compact('label', 'min', 'max', 'extra'));
            }

            // L'ordre de lecture est l'ordre des poids ; la colonne de tri reste
            // synchronisée sans modifier les autres valeurs de la règle.
            $ordered = db()->query('SELECT id FROM packaging_rules ORDER BY min_weight_kg ASC')->fetchAll();
            $sort = db()->prepare('UPDATE packaging_rules SET sort_order=:sort_order WHERE id=:id');
            foreach ($ordered as $position => $orderedRule) {
                $sort->execute(['sort_order' => $position + 1, 'id' => $orderedRule['id']]);
            }
            $success = 'Règle d’emballage enregistrée.';
        } elseif ($action === 'delete_packaging') {
            $id = (int) ($_POST['packaging_id'] ?? 0);
            $rule = db()->prepare('SELECT min_weight_kg FROM packaging_rules WHERE id=:id');
            $rule->execute(['id' => $id]);
            $selectedRule = $rule->fetch();
            if (!$selectedRule) {
                throw new RuntimeException('Règle d’emballage introuvable.');
            }
            if ((float) $selectedRule['min_weight_kg'] === 0.0) {
                throw new RuntimeException('La règle de départ à 0 kg ne peut pas être supprimée.');
            }
            $last = db()->query('SELECT id FROM packaging_rules ORDER BY min_weight_kg DESC LIMIT 1')->fetchColumn();
            if ((int) $last !== $id) {
                throw new RuntimeException('Une règle intermédiaire ne peut pas être supprimée seule : rendez d’abord sa tranche précédente illimitée ou ajustez les bornes.');
            }
            db()->prepare('DELETE FROM packaging_rules WHERE id=:id')->execute(['id' => $id]);
            $success = 'Règle d’emballage supprimée.';
        } elseif ($action === 'toggle_zone') {
            $id = (int) ($_POST['zone_id'] ?? 0);
            $stmt = db()->prepare('UPDATE shipping_zones SET is_active = 1 - is_active WHERE id=:id');
            $stmt->execute(['id' => $id]);
            $success = 'Activité de la zone mise à jour.';
        } elseif ($action === 'delete_zone') {
            $id = (int) ($_POST['zone_id'] ?? 0);
            $stmt = db()->prepare('DELETE FROM shipping_zones WHERE id=:id');
            $stmt->execute(['id' => $id]);
            $success = 'Zone supprimée avec ses tarifs.';
        } elseif ($action === 'toggle_rate') {
            $id = (int) ($_POST['rate_id'] ?? 0);
            $stmt = db()->prepare('UPDATE shipping_rates SET is_active = 1 - is_active WHERE id=:id');
            $stmt->execute(['id' => $id]);
            $success = 'Activité du tarif mise à jour.';
        } elseif ($action === 'delete_rate') {
            $id = (int) ($_POST['rate_id'] ?? 0);
            $stmt = db()->prepare('DELETE FROM shipping_rates WHERE id=:id');
            $stmt->execute(['id' => $id]);
            $success = 'Tarif supprimé.';
        }
    } catch (Throwable $e) {
        $error = $e instanceof PDOException && $e->getCode() === '23000'
            ? 'Cette tranche existe déjà ou entre en conflit avec une autre tranche de la grille.'
            : $e->getMessage();
    }
}

$zones = get_shipping_zones(false);
$rates = get_shipping_rates(null, false);
$packagingRules = db()->query('SELECT * FROM packaging_rules ORDER BY min_weight_kg ASC')->fetchAll();
$editRate = null;
$editZone = null;
$editPackaging = null;
if (isset($_GET['edit_rate'])) {
    foreach ($rates as $rate) {
        if ((int) $rate['id'] === (int) $_GET['edit_rate']) { $editRate = $rate; break; }
    }
}
if (isset($_GET['edit_zone'])) {
    foreach ($zones as $zone) {
        if ((int) $zone['id'] === (int) $_GET['edit_zone']) { $editZone = $zone; break; }
    }
}
if (isset($_GET['edit_packaging'])) {
    foreach ($packagingRules as $rule) {
        if ((int) $rule['id'] === (int) $_GET['edit_packaging']) { $editPackaging = $rule; break; }
    }
}

require __DIR__ . '/includes/layout-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">Grille de livraison</h1><p class="text-secondary mb-0">Tarifs par zone, service et tranche de poids brut.</p></div>
  <a href="<?= BASE_URL ?>/admin/settings.php" class="btn btn-outline-brand">Réglages</a>
</div>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="panel mb-4" id="packaging-rules">
  <h2 class="h5 mb-3">Poids des emballages</h2>
  <p class="text-secondary small">Le poids net total des articles est calculé avec les quantités du panier, puis le supplément de la tranche applicable est ajouté une seule fois. Les tranches doivent être continues, commencer à 0 kg et seule la dernière peut dépasser sans limite.</p>
  <div class="table-responsive mb-4">
    <table class="table table-admin align-middle">
      <thead><tr><th>Libellé</th><th>Poids net</th><th>Supplément ajouté</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($packagingRules as $rule): ?>
        <tr>
          <td><?= e($rule['label']) ?></td>
          <td>
            <?= (float) $rule['min_weight_kg'] === 0.0 ? '0' : number_format((float) $rule['min_weight_kg'], 3, ',', ' ') . ' kg' ?>
            <?php if ($rule['max_weight_kg'] !== null): ?>
              à <?= number_format((float) $rule['max_weight_kg'], 3, ',', ' ') ?> kg
            <?php else: ?>
              et au-delà
            <?php endif; ?>
          </td>
          <td><strong>+ <?= number_format((float) $rule['extra_weight_kg'], 3, ',', ' ') ?> kg</strong></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-brand" href="?edit_packaging=<?= (int) $rule['id'] ?>#packaging-form">Modifier</a>
            <?php if ((float) $rule['min_weight_kg'] > 0 && (int) end($packagingRules)['id'] === (int) $rule['id']): ?>
              <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette tranche d’emballage ?');">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete_packaging"><input type="hidden" name="packaging_id" value="<?= (int) $rule['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Supprimer</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div id="packaging-form" class="border-top pt-4">
    <h3 class="h6 mb-3"><?= $editPackaging ? 'Modifier la règle' : 'Ajouter une règle' ?></h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_packaging">
      <input type="hidden" name="packaging_id" value="<?= (int) ($editPackaging['id'] ?? 0) ?>">
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Libellé</label><input class="form-control" name="label" maxlength="80" required value="<?= e($editPackaging['label'] ?? '') ?>" placeholder="Ex. Jusqu’à 0,50 kg net"></div>
        <div class="col-md-2"><label class="form-label">Minimum (kg)</label><input class="form-control" type="number" name="min_weight_kg" min="0" step="0.001" required value="<?= e($editPackaging['min_weight_kg'] ?? '0.000') ?>"></div>
        <div class="col-md-2"><label class="form-label">Maximum (kg)</label><input class="form-control" type="number" name="max_weight_kg" min="0" step="0.001" value="<?= e($editPackaging['max_weight_kg'] ?? '') ?>" placeholder="Illimité"></div>
        <div class="col-md-2"><label class="form-label">Supplément (kg)</label><input class="form-control" type="number" name="extra_weight_kg" min="0" step="0.001" required value="<?= e($editPackaging['extra_weight_kg'] ?? '') ?>"></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-brand w-100">Enregistrer</button></div>
      </div>
      <div class="form-text mt-2">Le minimum suivant doit correspondre au maximum de cette tranche. Laisser le maximum vide uniquement pour la dernière tranche.</div>
      <?php if ($editPackaging): ?><a class="btn btn-link" href="<?= BASE_URL ?>/admin/shipping_rates.php#packaging-rules">Annuler la modification</a><?php endif; ?>
    </form>
  </div>
</div>

<div class="panel mb-4">
  <h2 class="h5 mb-3">Zones desservies</h2>
  <p class="text-secondary small">Séparez les libellés de pays et leurs alias par des virgules. Le premier libellé de chaque zone est proposé dans le sélecteur du panier.</p>
  <div class="table-responsive"><table class="table table-admin align-middle">
    <thead><tr><th>Code</th><th>Zone</th><th>Pays acceptés</th><th>État</th><th></th></tr></thead><tbody>
    <?php foreach ($zones as $zone): ?><tr>
      <td><code><?= e($zone['code']) ?></code></td><td><?= e($zone['name']) ?></td><td class="small"><?= e($zone['countries']) ?></td>
      <td><span class="badge <?= $zone['is_active'] ? 'bg-success' : 'bg-secondary' ?>"><?= $zone['is_active'] ? 'Active' : 'Inactive' ?></span></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-brand" href="?edit_zone=<?= (int) $zone['id'] ?>#zone-form">Modifier</a>
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_zone"><input type="hidden" name="zone_id" value="<?= (int) $zone['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= $zone['is_active'] ? 'Désactiver' : 'Activer' ?></button></form>
        <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette zone et tous ses tarifs ?');"><?= csrf_field() ?><input type="hidden" name="action" value="delete_zone"><input type="hidden" name="zone_id" value="<?= (int) $zone['id'] ?>"><button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
      </td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="panel mb-4" id="zone-form">
  <h2 class="h5 mb-3"><?= $editZone ? 'Modifier la zone' : 'Ajouter une zone' ?></h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_zone"><input type="hidden" name="zone_id" value="<?= (int) ($editZone['id'] ?? 0) ?>">
    <div class="row g-3">
      <div class="col-md-3"><label class="form-label">Code</label><input class="form-control" name="code" maxlength="30" value="<?= e($editZone['code'] ?? '') ?>" <?= $editZone ? 'readonly' : 'required' ?>></div>
      <div class="col-md-9"><label class="form-label">Nom de la zone</label><input class="form-control" name="name" required value="<?= e($editZone['name'] ?? '') ?>"></div>
      <div class="col-12"><label class="form-label">Pays (séparés par des virgules)</label><input class="form-control" name="countries" required value="<?= e($editZone['countries'] ?? '') ?>"></div>
      <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="zone-active" <?= !isset($editZone['is_active']) || $editZone['is_active'] ? 'checked' : '' ?>><label class="form-check-label" for="zone-active">Zone active</label></div></div>
    </div>
    <button class="btn btn-brand mt-3">Enregistrer la zone</button><?php if ($editZone): ?> <a href="<?= BASE_URL ?>/admin/shipping_rates.php" class="btn btn-link">Annuler</a><?php endif; ?>
  </form>
</div>
<div class="panel mb-4">
  <h2 class="h5 mb-3">Tarifs</h2>
  <p class="text-secondary small">Le poids est comparé à la première borne supérieure qui le couvre : 0,25 kg appartient donc à la tranche « jusqu’à 0,25 kg ». Pour une tranche illimitée, laissez le maximum vide.</p>
  <div class="table-responsive"><table class="table table-admin align-middle">
    <thead><tr><th>Zone</th><th>Transporteur / service</th><th>Poids brut</th><th>Tarif</th><th>État</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($rates as $rate): ?><tr>
      <td><?= e($rate['zone_name']) ?></td>
      <td><strong><?= e($rate['carrier']) ?></strong><br><span class="small text-secondary"><?= e($rate['service']) ?></span></td>
      <td><?= number_format((float) $rate['min_weight_kg'], 3, ',', ' ') ?> – <?= $rate['max_weight_kg'] === null ? 'sans limite' : number_format((float) $rate['max_weight_kg'], 3, ',', ' ') ?> kg</td>
      <td><?= e(number_format((float) $rate['price'], 2, ',', ' ')) ?> <?= e($rate['currency']) ?></td>
      <td><span class="badge <?= $rate['is_active'] ? 'bg-success' : 'bg-secondary' ?>"><?= $rate['is_active'] ? 'Actif' : 'Inactif' ?></span></td>
      <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-brand" href="?edit_rate=<?= (int) $rate['id'] ?>#rate-form">Modifier</a>
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_rate"><input type="hidden" name="rate_id" value="<?= (int) $rate['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= $rate['is_active'] ? 'Désactiver' : 'Activer' ?></button></form>
        <form method="post" class="d-inline" onsubmit="return confirm('Supprimer définitivement ce tarif ?');"><?= csrf_field() ?><input type="hidden" name="action" value="delete_rate"><input type="hidden" name="rate_id" value="<?= (int) $rate['id'] ?>"><button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
      </td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="panel" id="rate-form">
  <h2 class="h5 mb-3"><?= $editRate ? 'Modifier le tarif' : 'Ajouter un tarif' ?></h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_rate"><input type="hidden" name="rate_id" value="<?= (int) ($editRate['id'] ?? 0) ?>">
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">Zone</label><select class="form-select" name="zone_id" required><option value="">Choisir</option><?php foreach ($zones as $zone): ?><option value="<?= (int) $zone['id'] ?>" <?= (int) ($editRate['zone_id'] ?? 0) === (int) $zone['id'] ? 'selected' : '' ?>><?= e($zone['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label">Transporteur</label><input class="form-control" name="carrier" required maxlength="80" value="<?= e($editRate['carrier'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Service</label><input class="form-control" name="service" required maxlength="120" value="<?= e($editRate['service'] ?? '') ?>"></div>
      <div class="col-md-3"><label class="form-label">Minimum (kg)</label><input class="form-control" name="min_weight_kg" type="number" min="0" step="0.001" required value="<?= e($editRate['min_weight_kg'] ?? '0.000') ?>"></div>
      <div class="col-md-3"><label class="form-label">Maximum (kg)</label><input class="form-control" name="max_weight_kg" type="number" min="0" step="0.001" value="<?= e($editRate['max_weight_kg'] ?? '') ?>"><div class="form-text">Vide = sans limite</div></div>
      <div class="col-md-3"><label class="form-label">Prix</label><input class="form-control" name="price" type="number" min="0" step="0.01" required value="<?= e($editRate['price'] ?? '') ?>"></div>
      <div class="col-md-3"><label class="form-label">Devise</label><input class="form-control text-uppercase" name="currency" maxlength="3" required value="<?= e($editRate['currency'] ?? 'EUR') ?>"></div>
      <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="rate-active" <?= !isset($editRate['is_active']) || $editRate['is_active'] ? 'checked' : '' ?>><label class="form-check-label" for="rate-active">Tarif actif</label></div></div>
    </div>
    <button class="btn btn-brand mt-3">Enregistrer le tarif</button><?php if ($editRate): ?> <a href="<?= BASE_URL ?>/admin/shipping_rates.php" class="btn btn-link">Annuler</a><?php endif; ?>
  </form>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
