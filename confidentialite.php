<?php
/**
 * ZEROH MOVA — Politique de confidentialité (RGPD).
 *
 * Fidèle au code : aucun traceur publicitaire ni outil de mesure d'audience sur le
 * site public ; cookie de session PHP uniquement ; CDN jsdelivr/unpkg (CSS/JS) ;
 * Google Maps Places seulement si GOOGLE_MAPS_API_KEY est renseigné ; aucun
 * paiement en ligne (règlement convenu avec la boutique) ; emails
 * Champs [À COMPLÉTER] : identité du responsable et coordonnées.
 */
require_once __DIR__ . '/includes/functions.php';
$titre_page = 'Politique de confidentialité — ' . SITE_NOM;
require __DIR__ . '/includes/site-header.php';
?>
<section class="zm-section" style="padding-top:60px;">
  <div class="container" style="max-width:860px;">
    <h1 class="zm-section-title" data-aos="fade-up">Politique de confidentialité</h1>
    <p class="text-center text-secondary mb-5" data-aos="fade-up">
      Cette page explique quelles données sont collectées sur <?= e(SITE_NOM) ?>, pourquoi, combien de temps
      elles sont conservées et comment exercer vos droits. Dernière mise à jour : <?= date('d/m/Y') ?>.
    </p>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">1. Responsable du traitement</h2>
      <p class="mb-2"><strong>Responsable :</strong> ZEROH MOVA — entrepreneur individuel (micro-entreprise) domicilié en France.</p>
      <p class="mb-2"><strong>Identité et adresse :</strong> <span style="color:var(--zm-orange); font-weight:600;">[À COMPLÉTER : nom, prénom, adresse postale]</span></p>
      <p class="mb-0"><strong>Contact :</strong> formulaire du <a href="<?= BASE_URL ?>/contact.php" style="color:var(--zm-orange);">site Contact</a> (réponse sous 24 h à 48 h).</p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">2. Données collectées</h2>

      <p class="mb-1"><strong>a) Commandes</strong> — que vous commandiez en invité ou avec un compte :</p>
      <ul class="mb-3">
        <li>coordonnées : nom complet, adresse email, numéro de téléphone ;</li>
        <li>adresse de livraison : rue/quartier, ville, code postal, pays (ou mention « retrait en main propre ») ;</li>
        <li>détail de la commande : articles, tailles, quantités, prix, code promo éventuel, total, numéro de commande ;</li>
        <li>situation de la commande : statut (en attente, payée, expédiée, livrée, annulée), moyen de paiement choisi,
            message de commande Instagram composé pour la boutique ;</li>
        <li>historique des échanges liés au suivi de commande.</li>
      </ul>
      <p class="mb-1"><strong>Aucun paiement en ligne n'est proposé sur le site</strong> : le règlement est convenu
        avec la boutique et aucune donnée de carte bancaire n'est collectée ni enregistrée.</p>

      <p class="mb-1"><strong>b) Compte client (facultatif)</strong> :</p>
      <ul class="mb-3">
        <li>adresse email, nom, téléphone, mot de passe (stocké sous forme chiffrée — il ne peut jamais être lu) ;</li>
        <li>adresses de livraison sauvegardées, si vous avez choisi de les renseigner à l'inscription.</li>
      </ul>

      <p class="mb-1"><strong>c) Formulaire de contact</strong> :</p>
      <ul class="mb-3">
        <li>nom, adresse email, sujet, message (traités depuis l'espace de la boutique et répondus par email).</li>
      </ul>

      <p class="mb-1"><strong>d) Données techniques (tous les visiteurs)</strong> :</p>
      <ul class="mb-0">
        <li>cookie de session technique : indispensable au panier,
            à la connexion et à la protection anti-fraude (jeton de sécurité, limitation des envois du formulaire contact) ;</li>
        <li>journal d'erreurs du serveur (dépannage technique, conservé par l'hébergeur).</li>
      </ul>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">3. Finalités et bases légales</h2>
      <ul class="mb-0">
        <li><strong>Exécution du contrat</strong> (art. 6.1.b RGPD) : préparer, livrer et faire suivre vos commandes,
            gérer votre compte, vous envoyer confirmations et reçus, répondre à vos demandes de retour ou de réclamation.</li>
        <li><strong>Obligation légale</strong> (art. 6.1.c RGPD) : conservation des pièces de vente et de
            l'historique comptable.</li>
        <li><strong>Intérêt légitime</strong> (art. 6.1.f RGPD) : sécurité du site (anti-spam, prévention des abus,
            journal d'erreurs), amélioration du service et preuve des transactions.</li>
        <li><strong>Consentement</strong> (art. 6.1.a RGPD) : requis uniquement si des cookies optionnels étaient
            ajoutés à l'avenir — le site n'en utilise aujourd'hui aucun.</li>
      </ul>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">4. Cookies et traceurs</h2>
      <p>
        Le site ne dépose <strong>aucun cookie publicitaire</strong>, <strong>aucun outil de mesure d'audience</strong>
        (Google Analytics et assimilés) et <strong>aucun pixel de reciblage</strong>. Le seul cookie posé est le
        cookie de session strictement nécessaire au fonctionnement (panier, connexion, sécurité) — exempt de
        consentement au titre de la réglementation européenne sur les cookies.
      </p>
      <p>Services tiers susceptibles de recevoir votre adresse IP lors du chargement du site :</p>
      <ul class="mb-3">
        <li><strong>jsDelivr et unpkg</strong> (fichiers CSS/JS publics : Bootstrap, icônes, animations) ;</li>
        <li><strong>Instagram</strong> (lien du pied de page, si vous y cliquez).</li>
      </ul>
      <p class="mb-0">Les polices d'écriture sont hébergées localement par le site : aucune requête n'est envoyée
        à Google Fonts.</p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">5. Destinataires des données</h2>
      <p>Vos données sont accessibles exclusivement à :</p>
      <ul class="mb-3">
        <li>l'exploitant de la boutique ZEROH MOVA (espace de gestion sécurisé) ;</li>
        <li>le prestataire d'envoi d'emails (relais SMTP) qui achemine les reçus et les réponses de contact ;</li>
        <li>le transporteur (Colissimo / La Poste, FedEx ou partenaire selon la destination) — nom, adresse
            et téléphone figurant sur l'étiquette du colis ;</li>
        <li>l'hébergeur du site et ses journaux techniques.</li>
      </ul>
      <p class="mb-0">Aucune donnée n'est vendue, louée ni transmise à des fins publicitaires.</p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">6. Durées de conservation</h2>
      <ul class="mb-0">
        <li><strong>Commandes et pièces de vente</strong> : conservation le temps de la relation commerciale,
            puis pendant les durées imposées par les obligations comptables et légales
            (jusqu'à 10 ans pour les pièces justificatives).</li>
        <li><strong>Compte client</strong> : jusqu'à sa suppression, que vous pouvez demander à tout moment via
            la page Contact (les commandes déjà payées sont conservées, dissociées du compte, pour obligation légale).</li>
        <li><strong>Messages de contact</strong> : jusqu'au traitement de la demande, puis archivage le temps
            du suivi de l'échange.</li>
        <li><strong>Cookies de session</strong> : durée de la session de navigation (fermeture du navigateur).</li>
        <li><strong>Journal d'erreurs serveur</strong> : selon la politique de l'hébergeur.</li>
      </ul>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">7. Transferts hors Union européenne</h2>
      <p class="mb-0">
        Vos données sont traitées au sein de l'Union européenne par l'hébergeur du site. Peuvent recevoir des
        données hors UE, selon votre usage : le transporteur retenu pour votre destination, Meta/Instagram si vous
        cliquez vers la messagerie de la boutique, et Google Maps si vous utilisez l'autocomplétion d'adresse.
        Ces transferts éventuels sont encadrés par les mécanismes prévus par le RGPD (clauses contractuelles
        types ou décision d'adéquation de la Commission européenne).
      </p>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">8. Sécurité</h2>
      <ul class="mb-0">
        <li>mots de passe stockés sous forme chiffrée (fonction de hachage du serveur) — jamais en clair ;</li>
        <li>requêtes SQL préparées (protection contre les injections) et jetons de vérification (CSRF) sur tous
            les formulaires ;</li>
        <li>accès à l'espace d'administration restreint par authentification ;</li>
        <li>clés API et mots de passe rangés dans un fichier de configuration non accessible publiquement ni
            versionné ;</li>
        <li>site à servir en HTTPS en production (échanges chiffrés).</li>
      </ul>
    </div>

    <div class="zm-panel-card mb-4" data-aos="fade-up">
      <h2 class="h5 mb-3">9. Vos droits</h2>
      <p>
        Conformément au RGPD et à la loi Informatique et Libertés, vous disposez des droits d'accès,
        de rectification, d'effacement, de limitation, de portabilité et d'opposition sur vos données,
        ainsi que du droit de définir des directives relatives à leur sort après votre décès.
      </p>
      <p class="mb-0">
        Pour les exercer, utilisez la page <a href="<?= BASE_URL ?>/contact.php" style="color:var(--zm-orange);">Contact</a>
        en précisant votre demande (et votre adresse email de commande le cas échéant) : nous vous répondons
        sous 30 jours. Si vous estimez, après réponse, que vos droits ne sont pas respectés, vous pouvez saisir
        la <strong>CNIL</strong> (3 place de Fontenoy, TSA 80715, 75334 Paris Cedex 07 —
        <a href="https://www.cnil.fr" target="_blank" rel="noopener noreferrer" style="color:var(--zm-orange);">www.cnil.fr</a>).
      </p>
    </div>

    <div class="zm-panel-card" data-aos="fade-up">
      <h2 class="h5 mb-2">10. Évolution de cette politique</h2>
      <p class="mb-0 small text-secondary">
        Cette politique peut évoluer pour refléter un changement du site ou de la réglementation. La date de
        dernière mise à jour en haut de page fait foi. Aucun cookie de mesure d'audience ni outil publicitaire
        ne sera ajouté sans information préalable.
      </p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>


