<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_maps.php';
$titre_page = 'Créer un compte — ' . SITE_NOM;

if (is_customer_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? 'France');

    if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = "Merci de renseigner un nom, un email valide et un mot de passe d'au moins 6 caractères.";
    } elseif ($address !== '' && ($city !== '' || $postal_code !== '' || $country !== 'France')) {
        // Valider l'adresse si au moins un champ est rempli
        $addressCheck = validate_address($address, $city, $postal_code, $country);
        if (!$addressCheck['valid']) {
            $error = $addressCheck['error'] ?? 'Adresse invalide.';
        }
    }

    if (!$error) {
        $stmt = db()->prepare('SELECT id FROM customers WHERE email = :email');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $error = "Un compte existe déjà avec cet email.";
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                // Créer le compte client
                $insert = $pdo->prepare('INSERT INTO customers (email, password_hash, name, phone) VALUES (:email, :hash, :name, :phone)');
                $insert->execute([
                    'email' => $email,
                    'hash' => password_hash($password, PASSWORD_DEFAULT),
                    'name' => $name,
                    'phone' => $phone,
                ]);
                $customer_id = (int) $pdo->lastInsertId();

                // Vérifier si l'adresse est complète ou partiellement remplie
                $addressFields = [$address, $city, $postal_code, $country];
                $filledFields = array_filter($addressFields); // Vérifier que rien n'est vide
                $hasPartialAddress = !empty($filledFields) && count($filledFields) < 4;

                // Sauvegarder l'adresse de livraison si TOUS les champs sont remplis
                if ($address && $city && $postal_code && $country) {
                    $addr_insert = $pdo->prepare(
                        'INSERT INTO customer_addresses
                        (customer_id, label, full_name, phone, address, city, postal_code, country, is_default)
                        VALUES (:cid, :label, :name, :phone, :addr, :city, :code, :country, 1)'
                    );
                    $addr_insert->execute([
                        'cid' => $customer_id,
                        'label' => 'Principal',
                        'name' => $name,
                        'phone' => $phone,
                        'addr' => $address,
                        'city' => $city,
                        'code' => $postal_code,
                        'country' => $country
                    ]);
                } elseif ($hasPartialAddress) {
                    // Avertir que certains champs d'adresse manquent
                    $_SESSION['register_warning'] = 'Certains champs d\'adresse manquaient. Ton compte a été créé sans adresse sauvegardée.';
                }

                $pdo->commit();
                zm_login_session_regenerate();
                $_SESSION['customer_id'] = $customer_id;
                redirect(BASE_URL . '/index.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = "Erreur lors de la création du compte.";
                error_log('[REGISTER] Erreur : ' . $e->getMessage());
            }
        }
    }
}

require __DIR__ . '/../includes/site-header.php';
?>

<div class="container zm-section" style="padding-top:60px; max-width:540px;">
  <div class="zm-panel-card" data-aos="fade-up">
    <h1 class="h3 mb-4">Créer un compte</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>

      <h5 class="small text-uppercase text-secondary mb-3" style="letter-spacing:1px;">Infos compte <span class="text-danger">*</span> obligatoire</h5>

      <label class="form-label">Nom complet <span class="text-danger">*</span></label>
      <input type="text" name="name" class="form-control mb-3" required value="<?= e($_POST['name'] ?? '') ?>">

      <label class="form-label">Email <span class="text-danger">*</span></label>
      <input type="email" name="email" class="form-control mb-3" required value="<?= e($_POST['email'] ?? '') ?>">

      <label class="form-label">Téléphone</label>
      <input type="tel" name="phone" class="form-control mb-4" value="<?= e($_POST['phone'] ?? '') ?>">

      <label class="form-label">Mot de passe <span class="text-danger">*</span></label>
      <div class="input-group has-password-toggle">
        <input type="password" name="password" class="form-control" required minlength="6">
        <button class="btn btn-outline-secondary password-toggle" type="button" id="toggleRegisterPassword">
          <i class="bi bi-eye-slash"></i>
        </button>
      </div>

      <hr class="my-4">

      <h5 class="small text-uppercase text-secondary mb-3" style="letter-spacing:1px;">Adresse de livraison <span class="text-secondary" style="font-weight:normal;">(optionnel)</span></h5>
      <p class="small text-secondary mb-3">Renseigne <strong>complètement</strong> ton adresse pour l'éviter à chaque commande. Tu pourras l'ajouter ou en modifier une autre plus tard.</p>

      <label class="form-label">Adresse <span class="text-danger">*</span> <span class="text-secondary" style="font-weight:normal;">(pour sauvegarder)</span></label>
      <input type="text" name="address" id="register-address-input" class="form-control mb-3" value="<?= e($_POST['address'] ?? '') ?>" placeholder="Rue, avenue...">

      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-label">Pays <span class="text-secondary">(optionnel)</span></label>
          <input type="text" name="country" class="form-control" value="<?= e($_POST['country'] ?? 'France') ?>" placeholder="France">
        </div>
        <div class="col-6">
          <label class="form-label">Ville <span class="text-danger">*</span> <span class="text-secondary" style="font-weight:normal;">(pour sauvegarder)</span></label>
          <input type="text" name="city" class="form-control" value="<?= e($_POST['city'] ?? '') ?>" placeholder="Paris">
        </div>
      </div>

      <label class="form-label">Code postal <span class="text-danger">*</span> <span class="text-secondary" style="font-weight:normal;">(pour sauvegarder)</span></label>
      <input type="text" name="postal_code" class="form-control mb-4" value="<?= e($_POST['postal_code'] ?? '') ?>" placeholder="75001">

      <button type="submit" class="btn btn-brand w-100">Créer mon compte</button>
    </form>
    <p class="mt-3 small">Déjà un compte ? <a href="<?= BASE_URL ?>/account/login.php" class="text-decoration-none" style="color:var(--zm-orange);">Se connecter</a></p>
  </div>
</div>

<script>
// Google Places Autocomplete pour l'inscription
function initRegisterAddressAutocomplete() {
  const input = document.getElementById('register-address-input');
  if (!input || typeof google === 'undefined') return;

  const autocomplete = new google.maps.places.Autocomplete(input, {
    types: ['geocode'],
    language: 'fr'
  });

  autocomplete.addListener('place_changed', () => {
    const place = autocomplete.getPlace();
    if (!place.geometry) return;

    let address = '', city = '', postalCode = '', country = 'France';

    place.address_components?.forEach(component => {
      const types = component.types;
      if (types.includes('street_number')) {
        address = component.long_name + ' ' + address;
      } else if (types.includes('route')) {
        address += component.long_name;
      } else if (types.includes('postal_town') || types.includes('locality')) {
        city = component.long_name;
      } else if (types.includes('postal_code')) {
        postalCode = component.long_name;
      } else if (types.includes('country')) {
        country = component.long_name;
      }
    });

    document.querySelector('input[name="address"]').value = address.trim();
    document.querySelector('input[name="city"]').value = city;
    document.querySelector('input[name="postal_code"]').value = postalCode;
    document.querySelector('input[name="country"]').value = country;
  });
}

document.addEventListener('DOMContentLoaded', initRegisterAddressAutocomplete);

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

<?php require __DIR__ . '/../includes/site-footer.php'; ?>
