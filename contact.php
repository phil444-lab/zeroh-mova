<?php
require_once __DIR__ . '/includes/functions.php';
$titre_page = t('contact.titre', [SITE_NOM]);

$error = null;

// ---------------------------------------------------------------------------
// Anti-spam léger, sans captcha : invisible pour les vrais visiteurs.
//  1. Honeypot : champ « website » caché en CSS — les robots le remplissent.
//  2. Délai minimum : un envoi moins de 3 s après l'affichage vient d'un script.
//  3. Anti-flood : 3 messages max par tranche de 15 min (compteur de session,
//     alimenté uniquement par les vraies insertions).
//  4. Filtre de contenu : liens externes et mots-clés de démarchage
//     (zm_message_est_spam()).
// Les signaux 1 et 2 identifient un robot avec certitude : on simule le succès
// (redirection ?sent=1 sans insertion) pour ne pas l'informer. Le flood, lui,
// peut concerner un vrai visiteur → erreur visible.
// ---------------------------------------------------------------------------
const ZM_CONTACT_MIN_SECONDS  = 3;    // délai mini entre affichage du formulaire et envoi
const ZM_CONTACT_FLOOD_MAX    = 3;    // messages maximum…
const ZM_CONTACT_FLOOD_WINDOW = 900;  // …par tranche de 15 minutes

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = $_POST['subject'] ?? '';
    $message = trim($_POST['message'] ?? '');

    $sujetsValides = in_array($subject, ['commande', 'info', 'autre'], true);

    // Anti-flood : on ne conserve que les envois dans la fenêtre glissante
    $envois = $_SESSION['contact_envois'] ?? [];
    $envois = array_values(array_filter($envois, static fn ($t) => (time() - $t) < ZM_CONTACT_FLOOD_WINDOW));
    $_SESSION['contact_envois'] = $envois;

    // Honeypot rempli, ou formulaire rendu il y a moins de 3 s → robot
    $robot = ($_POST['website'] ?? '') !== ''
        || !isset($_SESSION['contact_form_ts'])
        || (time() - (int) $_SESSION['contact_form_ts']) < ZM_CONTACT_MIN_SECONDS;

    // Bornes calées sur les colonnes de contact_messages (VARCHAR 120/190,
    // TEXT) + plafond raisonnable pour le message.
    if (count($envois) >= ZM_CONTACT_FLOOD_MAX) {
        $error = t('contact.error_flood');
    } elseif ($robot || zm_message_est_spam($name, $email, $message)) {
        // On repousse la base de temps : un robot en boucle restera « trop rapide ».
        $_SESSION['contact_form_ts'] = time();
        redirect(BASE_URL . '/contact.php?sent=1'); // succès factice, rien n'est inséré
    } elseif (
        $name === '' || mb_strlen($name) > 120
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190
        || !$sujetsValides
        || $message === '' || mb_strlen($message) > 5000
    ) {
        $error = t('contact.error_champs');
    } else {
        db()->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (:name, :email, :subject, :message)')
            ->execute(['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message]);
        $_SESSION['contact_envois'][] = time();
        redirect(BASE_URL . '/contact.php?sent=1');
    }
}

// À chaque affichage du formulaire (GET, ou re-render après une erreur) on
// repart de zéro : le prochain POST devra être postérieur de 3 s au rendu.
$_SESSION['contact_form_ts'] = time();

require __DIR__ . '/includes/site-header.php';
?>

<section class="zm-section" style="padding-top:60px;">
  <div class="container" style="max-width:680px;">
    <h1 class="zm-section-title" data-aos="fade-up"><?= t('contact.h1') ?></h1>
    <p class="text-center text-secondary mb-5" data-aos="fade-up">
      <?= t('contact.intro') ?>
    </p>

    <?php if (!empty($_GET['sent'])): ?>
      <div data-zm-flash="<?= t('contact.flash_success') ?>" data-zm-flash-type="success" hidden></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div data-zm-flash="<?= e($error) ?>" data-zm-flash-type="error" hidden></div>
    <?php endif; ?>

    <div class="zm-panel-card" data-aos="fade-up">
      <form method="post">
        <?= csrf_field() ?>
        <!-- Anti-spam : champ piège invisible pour les humains (position hors
             écran) mais rempli mécaniquement par les robots. aria-hidden : les
             lecteurs d'écran l'ignorent ; sans CSS, le libellé « Ne pas
             remplir » reste lisible pour ne pas piéger l'utilisateur. -->
        <div aria-hidden="true" style="position:absolute; left:-9999px; top:-9999px;">
          <label for="website">Ne pas remplir ce champ</label>
          <input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">
        </div>
        <div class="mb-3">
          <label class="form-label"><?= t('contact.label_nom') ?></label>
          <input type="text" name="name" class="form-control" required maxlength="120" placeholder="<?= e(t('contact.placeholder_nom')) ?>" value="<?= e($_POST['name'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label"><?= t('contact.label_email') ?></label>
          <input type="email" name="email" class="form-control" required maxlength="190" placeholder="<?= e(t('contact.placeholder_email')) ?>" value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label"><?= t('contact.label_sujet') ?></label>
          <select name="subject" class="form-select" required>
            <?php foreach (['commande' => t('contact.sujet.commande'), 'info' => t('contact.sujet.info'), 'autre' => t('contact.sujet.autre')] as $value => $label): ?>
              <option value="<?= $value ?>"<?= ($_POST['subject'] ?? '') === $value ? ' selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-4">
          <label class="form-label"><?= t('contact.label_message') ?></label>
          <textarea name="message" class="form-control" rows="6" required maxlength="5000" placeholder="<?= e(t('contact.placeholder_message')) ?>"><?= e($_POST['message'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-brand w-100"><?= t('contact.btn_envoyer') ?></button>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>