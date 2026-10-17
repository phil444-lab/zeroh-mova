<?php
/**
 * ZEROH MOVA — Conditions générales d'utilisation (CGU) et de vente (CGV).
 *
 * Rédigées à partir du fonctionnement réel du site :
 *  - commande en 3 clics, compte client OPTIONNEL (panier.php, api/create_checkout.php)
 *  - modes de paiement du catalogue (includes/paiement.php), règlement convenu
 *    avec la boutique via la messagerie Instagram (pas de paiement en ligne)
 *  - expiration des commandes non payées après ORDER_EXPIRY_HOURS (24 h)
 *  - livraison par poids et zones (includes/shipping.php), retrait en main propre
 *  - suivi sans compte (suivi.php), contact (contact.php)
 * Seuls les champs [À COMPLÉTER] (identité, médiateur) sont à renseigner avant mise en ligne.
 */
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Conditions générales d’utilisation et de vente — ' . SITE_NOM;
require __DIR__ . '/includes/site-header.php';
?>
<section class="zm-section" style="padding-top:60px;">
  <div class="container" style="max-width:860px;">
    <h1 class="zm-section-title" data-aos="fade-up">Conditions générales<br><span style="font-size:.5em;">d'utilisation et de vente</span></h1>
    <p class="text-center text-secondary mb-5" data-aos="fade-up">
      Les présentes conditions s'appliquent à toute utilisation du site et à toute commande passée sur
      <?= e(SITE_NOM) ?>. Dernière mise à jour : <?= date('d/m/Y') ?>.
    </p>

    <!-- ============================ CGU ============================ -->
    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h4 mb-4" style="color:var(--zm-orange);">Partie I — Conditions générales d'utilisation</h2>

      <h3 class="h6 mt-3 mb-2">Article 1 — Objet et acceptation</h3>
      <p>
        Le site <?= e(SITE_NOM) ?> est une boutique en ligne de vêtements et accessoires de la marque ZEROH MOVA :
        consultation du catalogue, ajout au panier, commande (avec ou sans création de compte), suivi de commande,
        contact avec la marque.
      </p>
      <p>
        Le fait de naviguer sur le site et/ou de passer commande vaut acceptation pleine et entière des présentes
        conditions générales d'utilisation et de vente. Si vous n'acceptez pas ces conditions, nous vous invitons
        à ne pas utiliser le site.
      </p>

      <h3 class="h6 mt-3 mb-2">Article 2 — Accès au site</h3>
      <p>
        L'accès au catalogue, au panier et au suivi de commande est libre et ne nécessite aucun compte.
        La création d'un compte client est <strong>facultative</strong> : elle permet simplement de retrouver
        son historique de commandes et d'enregistrer une adresse de livraison.
      </p>
      <p class="mb-0">
        Le site est accessible 24 h/24, 7 j/7, sauf interruptions nécessaires à la maintenance, aux mises à jour
        ou à des cas de force majeure. ZEROH MOVA s'efforce de maintenir le site accessible, sans garantie
        de disponibilité permanente.
      </p>

      <h3 class="h6 mt-3 mb-2">Article 3 — Compte client</h3>
      <p>
        Lors de l'inscription, vous vous engagez à fournir des informations exactes (nom, adresse email valide,
        mot de passe d'au moins 6 caractères) et à les tenir à jour. Vous êtes responsable de la confidentialité
        de vos identifiants : en cas d'utilisation non autorisée, contactez-nous sans délai via la page
        <a href="<?= BASE_URL ?>/contact.php" style="color:var(--zm-orange);">Contact</a>.
      </p>
      <p class="mb-0">
        Une commande peut être passée et suivie sans compte : pour cela, seul le numéro de commande
        (préfixe paramétrable, « ZM » par défaut) associé à l'adresse email utilisée lors de la commande est demandé.
        Conservez donc précieusement votre email de confirmation.
      </p>

      <h3 class="h6 mt-3 mb-2">Article 4 — Obligations de l'utilisateur</h3>
      <p class="mb-2">Il est interdit de :</p>
      <ul class="mb-3">
        <li>utiliser le site à des fins frauduleuses ou illicites ;</li>
        <li>tenter d'accéder aux zones protégées du site (back-office, fichiers de configuration) ou d'en compromettre la sécurité ;</li>
        <li>extraire massivement ou réutiliser les contenus (textes, photographies, catalogues) sans autorisation écrite, notamment à des fins de revente ;</li>
        <li>transmettre tout contenu portant atteinte aux droits de tiers ou à l'ordre public.</li>
      </ul>
      <p class="mb-0">
        Tout manquement peut entraîner la suspension ou la suppression du compte client et, le cas échéant,
        des poursuites judiciaires.
      </p>

      <h3 class="h6 mt-3 mb-2">Article 5 — Propriété intellectuelle</h3>
      <p class="mb-0">
        Le manifeste de la marque, les textes, le logo, la charte graphique et les photographies présents sur
        le site sont protégés. Toute utilisation non autorisée est interdite (voir
        <a href="<?= BASE_URL ?>/mentions-legales.php" style="color:var(--zm-orange);">mentions légales</a>).
      </p>

      <h3 class="h6 mt-3 mb-2">Article 6 — Responsabilité et liens externes</h3>
      <p class="mb-0">
        ZEROH MOVA ne saurait être tenu responsable d'un dommage résultant d'une mauvaise utilisation du site,
        d'une interruption, ou de l'accès à des services tiers référencés par des liens (réseaux sociaux notamment Instagram). 
        Les informations produits sont fournies « telles quelles ».
      </p>
    </div>

    <!-- ============================ CGV ============================ -->
    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h4 mb-4" style="color:var(--zm-orange);">Partie II — Conditions générales de vente</h2>

      <h3 class="h6 mt-3 mb-2">Article 7 — Champ d'application</h3>
      <p class="mb-0">
        Les présentes CGV régissent les ventes de produits (vêtements et accessoires) proposés par ZEROH MOVA
        sur son site, auprès de consommateurs particuliers. Toute commande implique leur acceptation sans réserve.
        ZEROH MOVA se réserve le droit de modifier ses CGV : la version applicable est celle en vigueur au jour
        de la commande.
      </p>

      <h3 class="h6 mt-3 mb-2">Article 8 — Produits et disponibilité</h3>
      <p>
        Les produits sont décrits avec leur plus grande exactitude (dénomination, tailles XS à XL, photographies).
        Les photographies sont non contractuelles : de légères variations de couleur sont possibles selon l'écran.
      </p>
      <p class="mb-0">
        Les articles sont proposés dans la limite des stocks disponibles. Le stock est décrémenté à la validation
        de chaque commande payée ; en cas de rupture entre la mise en ligne et votre commande, nous vous
        en informerons par email et le montant correspondant ne sera pas retenu.
      </p>

      <h3 class="h6 mt-3 mb-2">Article 9 — Prix</h3>
      <p>
        Les prix sont indiqués en euros. La livraison est chiffrée et affichée <strong>avant validation</strong>
        de la commande, en fonction du poids du colis et de la destination (voir article 12). Un éventuel code promo
        (pourcentage ou montant fixe) est déduit du sous-total.
      </p>
      <p>
        TVA : en application du régime de la franchise en base de TVA, la TVA n'est pas facturée
        (article 293 B du CGI).
      </p>
      <p class="mb-0">
        Les prix peuvent être modifiés à tout moment ; celui affiché dans le récapitulatif de commande
        au moment de la validation est le seul applicable.
      </p>

      <h3 class="h6 mt-3 mb-2">Article 10 — Commande</h3>
      <p>Le parcours de commande est le suivant :</p>
      <ol class="mb-3">
        <li>ajout du ou des articles au panier (taille, quantité, éventuel code promo) ;</li>
        <li>choix du mode de livraison (livraison à l'adresse saisie ou retrait en main propre) et du mode de paiement ;</li>
        <li>vérification du récapitulatif (coordonnées, adresse, articles, frais de livraison, total) ;</li>
        <li>validation de la commande, qui génère un numéro de commande ;</li>
        <li>confirmation par email (reçu de commande), puis envoi du récapitulatif à la boutique si le règlement
            se fait hors site (messagerie Instagram).</li>
      </ol>
      <p class="mb-0">
        Une commande non réglée dans les <strong>24 heures</strong> est automatiquement annulée par le système
        (les commandes réglées ne sont jamais annulées). Il suffit alors de repasser commande.
      </p>

      <h3 class="h6 mt-3 mb-2">Article 11 — Paiement</h3>
      <p><strong>a) Modes proposés dans le panier.</strong> Le client choisit son mode de paiement parmi :</p>
      <ul>
        <li>Wero ;</li>
        <li>Mobile Money ;</li>
        <li>Apple Pay ;</li>
        <li>Google Pay ;</li>
        <li>PayPal ;</li>
        <li>virement bancaire ;</li>
        <li>espèces (règlement en espèces convenu lors du retrait ou de la remise).</li>
      </ul>
      <p class="mb-0"><strong>b) Règlement via la boutique.</strong> Aucun paiement en ligne n'est proposé sur le
        site : après validation, le site compose un message de commande que le client adresse à la boutique via la
        messagerie Instagram du compte ZEROH MOVA, où le règlement et la remise sont convenus (notamment pour les
        modes « espèces », « virement », « Mobile Money » et « Wero »). La commande n'est considérée comme ferme
        qu'après réception effective du paiement convenu avec la boutique ; en cas d'échec, il suffit de
        reprendre contact avec la boutique.</p>

      <h3 class="h6 mt-3 mb-2">Article 12 — Livraison</h3>
      <p>
        Les zones de livraison desservies et leur barème (calculé selon le poids brut du colis, emballage compris)
        sont affichés lors du passage de commande. Les principales destinations sont :
        <strong>France métropolitaine</strong>, <strong>Europe</strong>, <strong>États-Unis &amp; Canada</strong>
        et <strong>Afrique de l'Ouest</strong>, expédiées via Colissimo (La Poste), FedEx ou un transporteur
        partenaire selon la destination.
      </p>
      <ul>
        <li>Les frais de livraison sont calculés automatiquement puis réaffichés avant validation de la commande.</li>
        <li><strong>Retrait en main propre</strong> possible, sans frais : le lieu et l'horaire sont communiqués
            sur la messagerie Instagram (l'adresse du point de retrait n'est pas affichée sur le site).</li>
        <li>Au-delà de 5 kg de poids brut, aucun tarif automatique n'est proposé : contactez-nous pour un devis.</li>
        <li>Les délais d'expédition et de livraison sont communiqués à la confirmation de la commande et
            couvrent le traitement (préparation, remise au transporteur) ainsi que le transport.</li>
      </ul>
      <p class="mb-0">
        En cas de colis retourné à cause d'une adresse erronée ou d'une absence prolongée, les frais de
        réacheminement peuvent être à la charge du client. Vérifiez soigneusement l'adresse saisie
        (le site propose une autocomplétion d'adresse à l'inscription et au paiement).
      </p>

      <h3 class="h6 mt-3 mb-2">Article 13 — Droit de rétractation</h3>
      <p>
        Conformément au code de la consommation, vous disposez d'un délai de <strong>14 jours</strong> à compter
        de la réception de votre commande pour nous notifier votre décision de rétractation, sans avoir à
        justifier de motifs. Pour cela, contactez-nous via la
        <a href="<?= BASE_URL ?>/contact.php" style="color:var(--zm-orange);">page Contact</a>
        en indiquant votre numéro de commande.
      </p>
      <p>
        Les articles doivent nous être renvoyés dans un délai de 14 jours suivant la notification, complets,
        non portés, non lavés, dans leur état d'origine et leur emballage. Les frais de retour sont à la charge
        du client, sauf article défectueux ou erreur de notre part.
      </p>
      <p class="mb-0">
        Le remboursement intervient sous <strong>14 jours</strong> au plus tard après réception du retour
        (ou de la preuve d'expédition), par le moyen de paiement utilisé lors de la commande.
        Sont exclues du droit de rétractation les catégories de produits prévues par l'article
        L221-28 du code de la consommation (notamment les articles descellés non retourables pour des raisons
        d'hygiène).
      </p>

      <h3 class="h6 mt-3 mb-2">Article 14 — Garanties</h3>
      <p class="mb-0">
        Tous les articles bénéficient de la <strong>garantie légale de conformité</strong> (2 ans) et de la
        <strong>garantie des vices cachés</strong>. Pour tout souci (article défectueux, taille non conforme,
        colis endommagé), contactez-nous via la page Contact sous 14 jours avec votre numéro de commande et,
        si possible, une photo : nous proposerons un échange, une réparation ou un remboursement.
      </p>

      <h3 class="h6 mt-3 mb-2">Article 15 — Réclamations et litiges</h3>
      <p>
        Toute réclamation passe par la page
        <a href="<?= BASE_URL ?>/contact.php" style="color:var(--zm-orange);">Contact</a>
        (réponse sous 24 h à 48 h) ou par la messagerie Instagram du compte. Conservez votre numéro de commande :
        il permet de retrouver votre commande, même sans compte (page « Suivi de commande »).
      </p>
      <p>
        À défaut de résolution amiable, et conformément aux articles L611-1 et suivants du code de la
        consommation, vous pouvez recourir gratuitement au médiateur de la consommation dont nous relevons :
      </p>
      <p class="mb-3"><span style="color:var(--zm-orange); font-weight:600;">[À COMPLÉTER : nom et coordonnées du médiateur de la consommation]</span></p>
      <p class="mb-0">
        Les présentes conditions sont soumises au droit français. En cas de litige, et à défaut d'accord amiable,
        les tribunaux français seront seuls compétents, sans préjudice des dispositions impératives
        applicables au consommateur résidant dans un État membre de l'Union européenne.
      </p>
    </div>

    <div class="zm-panel-card" data-aos="fade-up">
      <h2 class="h6 mb-2">Acceptation</h2>
      <p class="mb-0 small text-secondary">
        En validant une commande sur <?= e(SITE_NOM) ?>, vous déclarez avoir pris connaissance des présentes
        conditions générales d'utilisation et de vente et les accepter sans réserve. Un exemplaire peut être
        conservé : imprimez ou sauvegardez la page et votre email de confirmation.
      </p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>


