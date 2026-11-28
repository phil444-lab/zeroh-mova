# ZEROH MOVA

> "Il n'existe aucun monde, aucune galaxie, où tu es destiné à échouer." — Zéro excuse, zéro doute, juste du mouvement vers l'avant.

Site e-commerce complet pour la marque de vêtements **ZEROH MOVA**, avec boutique publique, paiement Stripe, comptes clients optionnels, et un back-office complet de gestion (stock, fournisseurs, achats, partenaires, dépenses, codes promo, analytics).

Stack : **PHP 8 + MySQL/MariaDB**, **Bootstrap 5** (+ effets AOS / animations), **Chart.js** pour les graphiques, **Stripe** pour le paiement — sans framework ni build step (aucun `npm install` requis).

---

## Sommaire

- [Fonctionnalités](#fonctionnalités)
- [Prérequis](#prérequis)
- [Installation en local](#installation-en-local)
- [Compte admin par défaut](#compte-admin-par-défaut)
- [Avant la mise en ligne : checklist sécurité](#avant-la-mise-en-ligne--checklist-sécurité)
- [Configurer Stripe](#configurer-stripe)
- [Polices : pourquoi elles sont dans le projet](#polices--pourquoi-elles-sont-dans-le-projet)
- [Commande : récapitulatif + messagerie Instagram](#commande--récapitulatif--messagerie-instagram)
- [Structure du projet](#structure-du-projet)
- [Améliorations possibles](#améliorations-possibles)

---

## Fonctionnalités

### Boutique publique
- Page d'accueil avec le manifeste de la marque
- Catalogue produits avec tailles (XS–XL) et double photo par produit (changement au survol)
- Panier + code promo (% ou montant fixe)
- Paiement **sans création de compte obligatoire** via Stripe Checkout, en 3 clics (ajout panier → panier → payer)
- Compte client optionnel (inscription/connexion) avec historique de commandes
- Suivi de commande **sans compte** (`suivi.php`) : numéro de commande + email (obligatoire pour une commande passée sans compte, facultatif pour un client connecté consultant ses propres commandes) pour retrouver la carte de suivi (statut, timeline, articles, totaux, adresse)
- Page Contact : formulaire (nom, email, sujet, message) ; anti-spam invisible sans captcha (honeypot, délai minimum de 3 s, 3 messages max / 15 min) ; les messages sont traités et répondus depuis l'admin (réponse par email)

### Back-office admin (`/admin`)
- **Tableau de bord** : chiffre d'affaires, panier moyen, bénéfice net estimé (revenus − coût matière − achats − dépenses), graphiques (CA 30 jours, commandes par statut, top produits, répartition des coûts)
- **Produits** : CRUD complet, upload photos, gestion du stock par taille, coût de revient, **poids obligatoire** (collier 0,10 kg · bonnet 0,20 kg · habit 0,28 kg), alertes de stock bas
- **Commandes** : suivi et changement de statut, export CSV
- **Clients** : liste des comptes clients avec total dépensé, export CSV
- **Codes promo** : création de coupons (%/montant fixe), limite d'usage, date d'expiration, suivi d'utilisation
- **Expiration automatique** : les commandes « En attente de paiement » de plus de `ORDER_EXPIRY_HOURS` heures (24 h par défaut, `includes/config.php`) passent en « Annulée » au chargement des pages admin (throttlé à 1 exécution/heure). Les commandes payées ne sont jamais touchées, et un paiement validé après coup (webhook tardif) repasse toujours la commande en « Payée ».
- **Fournisseurs & Achats** : annuaire fournisseurs + historique des commandes d'achat et coûts
- **Partenaires** : influenceurs, revendeurs, collaborations, avec taux de commission
- **Dépenses** : suivi par catégorie avec graphique de répartition
- **Paramètres** : nom de la boutique, frais de port, seuil de stock bas, préfixe des commandes
- **Livraison** : le modèle de tarification (poids par article, tranches d'emballage, zones et grilles Colissimo/FedEx) est en base et exposé par `includes/shipping.php` — voir « Livraison : emballage & grille tarifaire ». Le checkout n'applique pas encore ces frais (total = sous-total − réduction)
- Le stock se décrémente automatiquement à chaque commande payée

---

## Prérequis

- PHP **8.0+** avec les extensions `pdo_mysql` et `curl`
- MySQL ou MariaDB
- Un compte [Stripe](https://dashboard.stripe.com) (mode test suffit pour développer)

Aucune installation de Node/npm n'est nécessaire : Bootstrap, les icônes, les polices, AOS et Chart.js sont chargés via CDN.

---

## Installation en local

```bash
git clone <url-du-repo> zeroh-mova
cd zeroh-mova
```

**1. Créer la configuration**

`includes/config.php` n'est **pas versionné** (il contient tes clés API et tes mots de passe) : chaque installation part du modèle versionné `includes/config.example.php`.

```bash
# macOS / Linux
cp includes/config.example.php includes/config.php
```

```powershell
# Windows (PowerShell ou cmd)
copy includes\config.example.php includes\config.php
```

Ouvre ensuite `includes/config.php` et remplace les `REMPLACE_MOI` par tes propres clés (Stripe, FedaPay, SMTP). **Aucune clé n'est obligatoire pour démarrer** : le catalogue, le panier et le back-office fonctionnent ; seuls le paiement en ligne et l'envoi des reçus restent inactifs.

> 💡 **Sous Docker**, ce fichier doit exister *avant* le `docker-compose up` (le dossier du projet est monté dans le conteneur) : la même commande, lancée à la racine du projet, suffit.
>
> Si tu l'oublies, l'application affiche une page « Configuration manquante » avec la commande exacte à exécuter — au lieu d'une erreur fatale illisible.

**2. Créer la base de données**

```bash
mysql -u root -e "SOURCE database/schema.sql"
```

> Si tu pars d'une base déjà existante (mise à jour d'une ancienne version du projet), applique simplement :
>
> **En local :**
> ```bash
> php database/migrate.php
> ```
>
> **Sous Docker** (base dans le conteneur, pas le MySQL local) :
> ```bash
> docker-compose exec php php database/migrate.php
> ```
>
> Le runner applique automatiquement les migrations manquantes, détecte les bases anciennes (dont la structure est déjà à jour mais qui n'ont pas de traçage) et enregistre ce qui a été fait dans la table `schema_migrations`. Vérifier l'état sans rien appliquer : `php database/migrate.php --list`.

### Ajouter une nouvelle migration

1. Crée `database/migration_<sujet>.sql` — en première ligne utile, ajoute la directive de détection :
   ```sql
   -- @check: SELECT EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'ma_colonne') AS applied
   ```
   (la requête doit renvoyer `1` quand la migration est DÉJÀ appliquée — elle sert aux bases créées avant l'introduction du traçage)
2. Écris le SQL ensuite (`CREATE TABLE IF NOT EXISTS`, `ALTER TABLE ADD COLUMN`, seed avec garde `WHERE NOT EXISTS`…).
3. C'est tout : `migrate.php` la découvre automatiquement, et le **dashboard admin affiche une bannière** tant que des migrations sont en attente.

**3. Configurer la connexion**

Dans `includes/config.php`, adapte si besoin :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'zeroh_mova_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Par défaut ces valeurs correspondent à une installation MySQL locale standard (XAMPP/MAMP/WAMP : `root` sans mot de passe).

> 🐳 **Sous Docker**, rien à changer : ces quatre valeurs sont automatiquement remplacées par les variables d'environnement du conteneur (`DB_HOST=mysql`, `DB_USER=root`, `DB_PASS=root`). Le même `config.php` fonctionne donc en local **et** sous Docker.

**4. Lancer le serveur**

```bash
php -S localhost:8000
```

Puis ouvrir **http://localhost:8000**

---

## Compte admin par défaut

- URL : `/admin/login.php`
- Identifiant : `admin`
- Mot de passe : `ZerohMova2026!`

**À changer dès que possible** (table `admin_users`, avec un hash généré via `password_hash()`).

---

## Avant la mise en ligne : checklist sécurité

Ces points sont **déjà en place dans le code**. La checklist sert surtout à ne
pas les défaire en répétant le déploiement.

### 1. Passer `APP_ENV` en production

Dans `includes/config.php` :

```php
define('APP_ENV', 'production');   // au lieu de 'local'
```

Avec `local`, `display_errors` vaut `1` : un simple warning afficherait à
n'importe quel visiteur le chemin des fichiers, la requête SQL fautive et les
valeurs de `config.php` (**clé secrète Stripe, mot de passe SMTP**). En
`production` les erreurs ne sont plus affichées mais restent dans le log
serveur (`error_log`), ce qui suffit à les diagnostiquer.

### 2. Ne jamais versionner `config.php`

Le fichier contient tous les secrets. Seul `config.example.php` est versionné.
Vérifie que `.gitignore` contient bien `includes/config.php`, et que
`includes/` n'est pas servi en écriture.

### 3. Régénérer les identifiants par défaut

- mot de passe admin : `ZerohMova2026!` (table `admin_users`)
- clés Stripe / FedaPay de **test** dans `config.php` (`sk_test_…`,
  `sk_sandbox_…`) : à remplacer par les clés `live` au moment du passage en
  production, sinon aucun paiement réel ne sera possible.

### 4. HTTPS obligatoire

Le mot de passe client transite dans le POST de connexion. Sans HTTPS, il est
en clair sur le réseau — comme le cookie de session, qui est ce qui protège
l'accès au compte et au panier.

### 5. Rotation des sessions

`zm_login_session_regenerate()` (dans `includes/functions.php`) change l'ID de
session à chaque connexion client, connexion admin et inscription. **Ne pas la
supprimer** : sans elle, un attaquant qui fixe à l'avance un identifiant de
session pourrait réutiliser cet identifiant après la connexion de la victime
et se retrouver connecté à son compte (*session fixation*).

Elle reporte volontairement le panier, le jeton CSRF et le message
d'inscription, pour qu'aucune de ces données ne soit perdue à la connexion.

### 6. Points protégés, pour ne pas les « simplifier » par erreur

| Point | Protection |
|---|---|
| Tous les POST (admin, compte, panier, coupons) | `csrf_verify()` |
| `api/cart_add.php` (appelé en `fetch`) | `csrf_verify()` via `window.ZM_CSRF` |
| `commande-recap.php` | numéro de commande **devinable** →Ownership vérifié (session ou client connecté) |
| `webhooks/stripe.php`, `webhooks/fedapay.php` | signature fournisseur, pas de CSRF (le navigateur n'y joue pas) |
| Requêtes SQL | `prepare()` + paramètres liés partout, `ATTR_EMULATE_PREPARES = false` |
| Affichage | `e()` (= `htmlspecialchars`) sur toute donnée affichée |

---

## Configurer Stripe

Le paiement passe par Stripe Checkout. Tant que les clés ne sont pas renseignées, le site fonctionne normalement (catalogue, panier, commandes enregistrées en base) mais le bouton "Payer maintenant" affiche un message d'erreur propre au lieu de planter.

1. Créer un compte sur https://dashboard.stripe.com
2. Récupérer les clés de test sur https://dashboard.stripe.com/test/apikeys
3. Renseigner dans `includes/config.php` :
   ```php
   define('STRIPE_SECRET_KEY', 'sk_test_...');
   define('STRIPE_PUBLISHABLE_KEY', 'pk_test_...');
   ```
4. *(Optionnel, pour un suivi fiable même si le client ferme l'onglet)* configurer un webhook Stripe pointant vers `/api/stripe_webhook.php` sur l'événement `checkout.session.completed`, et renseigner `STRIPE_WEBHOOK_SECRET`.
5. **Reçus email automatiques Stripe** : Stripe envoie son propre reçu par email après chaque paiement réussi (`customer_email` est déjà transmis par `api/create_checkout.php`), si le réglage est activé : Dashboard Stripe → **Settings → Business → Customer emails** → activer **« Successful payments »**. ⚠️ En **mode test**, Stripe n'envoie pas les reçus automatiquement (comportement voulu) — utilise le bouton **« Email receipt to customer »** sur la page du paiement pour tester. Ce reçu vient de Stripe et n'inclut pas le numéro de commande du site.

## Livraison : emballage & grille tarifaire

Les intégrations transporteurs temps réel **EasyShip** et **Shippo** ont été **retirées du
projet**. À la place, le tarif de livraison est calculé à partir d'un **modèle de données**
en base (`database/migration_shipping_rules.sql`, repris dans `database/schema.sql`) et
exposé par **`includes/shipping.php`** :

| Fonction | Rôle |
| --- | --- |
| `packaging_extra_weight($netKg)` | Supplément d'emballage (kg) pour un poids net |
| `shipping_gross_weight($netKg)` | Poids brut = poids net + emballage (poids facturé) |
| `shipping_quote($netKg, $zoneCode)` | Devis complet (transporteur, service, tarif, tranche) |
| `shipping_zone_for_country($pays)` | Zone correspondant à un pays du checkout |
| `cart_net_weight_kg()` / `cart_shipping_quote($pays)` | Même chose pour le panier en session |

**1. Poids obligatoire sur chaque article** — `products.weight_kg` (**Admin → Produits**,
colonne « Poids » de la liste, incluse dans l'export CSV). Repères : **collier 0,10 kg ·
bonnet 0,20 kg · habit 0,28 kg**. Le formulaire admin refuse l'enregistrement si le poids est
vide ou nul (défaut proposé : 0,28 kg).

**2. Tranches d'emballage** — table `packaging_rules` (poids **net** → supplément d'emballage) :

| Poids net | Supplément d'emballage |
| --- | --- |
| 0,00 – 0,50 kg | +0,05 kg |
| 0,51 – 1,50 kg | +0,15 kg |
| 1,51 – 3,00 kg | +0,30 kg |
| plus de 3,00 kg | +0,50 kg |

**3. Zones géographiques** — table `shipping_zones` : `FR` France métropolitaine · `EU` Europe
(Union européenne + Royaume-Uni / Londres) · `US_CA` États-Unis & Canada · `WEST_AFRICA`
Afrique de l'Ouest (tarif au kg : 15,00 € le kilo engagé, dégressif plafonné). Le pays
saisi au checkout (texte libre, ex. « Etats-Unis », « USA », « france ») est rapproché de la
colonne `countries`, sans tenir compte de la casse, des accents ni de la ponctuation.

**4. Grilles tarifaires** — table `shipping_rates`, comparées au **poids brut**
(net + emballage). Le poids brut maximum de chaque tranche est celui des grilles d'origine :

**Grille 1 — Colissimo (La Poste)**

| Poids brut maximum | 🇫🇷 France métropolitaine | 🇬🇧 🇪🇺 Europe (Londres & UE) |
| --- | --- | --- |
| jusqu'à 250 g | 4,95 € | 13,50 € |
| jusqu'à 500 g | 6,95 € | 14,50 € |
| jusqu'à 1 kg | 8,89 € | 17,90 € |
| jusqu'à 2 kg | 10,49 € | 21,20 € |
| jusqu'à 5 kg | 16,69 € | 29,00 € |

**Grille 2 — FedEx Express** (colis récupérés à l'entrepôt de Paris)

| Poids brut maximum | 🇺🇸 🇨🇦 États-Unis & Canada |
| --- | --- |
| jusqu'à 0,5 kg | 31,00 € |
| jusqu'à 1 kg | 35,50 € |
| jusqu'à 2 kg | 46,00 € |
| jusqu'à 3 kg | 55,00 € |
| jusqu'à 5 kg | 72,00 € |

**Grille 3 — Afrique de l'Ouest** (tarif au kg dégressif plafonné : **15,00 €** le kilo engagé, mais le prix de chaque tranche croît moins vite que le poids)

| Poids brut maximum | 🌍 Afrique de l'Ouest |
| --- | --- |
| jusqu'à 0,5 kg | 7,50 € |
| jusqu'à 1 kg | 15,00 € |
| jusqu'à 2 kg | 22,00 € |
| jusqu'à 3 kg | 28,00 € |
| jusqu'à 5 kg | 35,00 € |

- Exemple : un habit (0,28 kg net) ➔ +0,05 kg d'emballage ➔ **0,33 kg brut** ➔ France
  **6,95 €** (tranche 500 g), Europe **14,50 €**, États-Unis/Canada **31,00 €**,
  Afrique de l'Ouest **7,50 €**.
- Si plusieurs transporteurs couvrent une zone, `shipping_quote()` retient le **tarif le moins
  cher** de la tranche atteinte (les tranches s'ajoutent dans `Admin → phpMyAdmin` ou par
  migration, sans toucher au code).
- **Afrique de l'Ouest** : le transporteur n'est pas encore choisi, le tarif est donc porté par
  un libellé neutre (« Forfait ZEROH MOVA », `database/migration_shipping_west_africa_per_kg.sql`) —
  il suffit de remplacer `carrier` / `service` par le transporteur réel dans `shipping_rates`
  (Colissimo International, DHL, La Poste Afrique…) pour que le devis l'affiche.
- Modifier les prix de la grille Afrique (ou de toute autre zone) se fait directement en base ou
  dans **Admin → Ventes → Grille de livraison** : `shipping_quote()` relit `shipping_rates` à
  chaque devis, sans cache ni code à toucher.
- **Au-delà de 5 kg de poids brut**, aucune grille ne s'applique : `shipping_quote()` renvoie
  `null` et le tarif doit être établi manuellement (toutes zones confondues).
- La grille est administrable dans **Admin → Ventes → Grille de livraison** : modification, activation, suppression et ajout des zones et tarifs. Le checkout utilise l'adresse enregistrée sélectionnée ou, à défaut, l'adresse du formulaire ; le montant est recalculé côté serveur avant la commande.

## Reçu personnalisé ZEROH MOVA (envoyé par le site)

En plus du reçu Stripe, le site envoie **son propre reçu de marque** à chaque paiement réussi (carte, Google Pay…), via `includes/mailer.php` :

- Déclenché au point unique où la commande passe en `paid` : `mark_order_paid()` (appelé par le webhook Stripe **et** par `confirmation.php`) → un seul envoi garanti.
- **Anti-doublon** : la colonne `orders.receipt_sent_at` est remplie après l'envoi ; un reçu n'est jamais envoyé deux fois pour la même commande.
- **Jamais bloquant** : si l'envoi échoue, le paiement et le webhook continuent normalement (la raison est tracée dans le journal d'erreurs PHP standard du serveur, pas dans un fichier de l'app).
- **Reçu aux couleurs de la marque** : header sombre avec **logo** (embarqué en image inline CID via `MAIL_LOGO_PATH` dans `includes/config.php` — visible même si le site est hors ligne) et nom **ZEROH MOVA** en **Gravitas One** (web font Google Fonts chargée dans l'email ; repli sur Georgia pour les clients qui bloquent les web fonts, comme Gmail).
- **Envoi via SMTP** : renseigner `SMTP_HOST / SMTP_PORT / SMTP_USER / SMTP_PASS / SMTP_SECURE` dans `includes/config.php` et passer `SMTP_ENABLED = true` (Gmail avec mot de passe d'application, OVH…). Sans SMTP activé, l'app utilise `mail()` de PHP, qui ne fonctionne qu'en production via le relay de l'hébergeur.
- **Identité de marque dans l'email** : logo (`MAIL_LOGO_PATH`) et nom « ZEROH MOVA » embarqués en **images inline (CID)**. Le nom est **rendu en Gravitas One côté serveur** (GD + `assets/fonts/GravitasOne-Regular.ttf`, police OFL — `MAIL_BRAND_FONT`), car Gmail/Outlook suppriment les polices web : l'image garantit la police exacte dans toutes les messageries (repli texte Georgia si GD/TTF indisponible).
- **Lien « Suivre ma commande »** du reçu : en local il est auto-détecté (ex. `http://localhost:8000/account/dashboard.php`, même quand l'email est déclenché par le webhook dans `/api/`). En production, renseigner `SITE_URL` dans `includes/config.php` (ex. `define('SITE_URL', 'https://zerohmova.com');`).

Activation :
```bash
mysql -u root zeroh_mova_db < database/migration_mail.sql
```

Expéditeur configurable dans `includes/config.php` (`MAIL_FROM`, `MAIL_FROM_NAME`).

Une fois testé, remplacer les clés `sk_test_...`/`pk_test_...` par les clés `sk_live_...`/`pk_live_...` pour passer en production.

✅ **`includes/config.php` n'est pas suivi par Git** (voir [`.gitignore`](.gitignore)) : tes secrets restent en local. Le modèle versionné est `includes/config.example.php` — **pense à le tenir à jour** quand tu ajoutes une constante de configuration (nouvelle clé API, nouveau réglage…), sinon les autres installations ne l'auront pas.

⚠️ **Historique Git.** Avant le commit `ab2857e`, `includes/config.php` a été versionné : des clés réelles y sont donc encore lisibles dans l'historique du dépôt (mot de passe d'application Gmail, clés Stripe / FedaPay de test, anciens tokens transporteurs EasyShip / Shippo). Si le dépôt a été partagé ou poussé sur GitHub, **régénère ces clés** depuis leurs dashboards respectifs.

---

## Commande : récapitulatif + messagerie Instagram

Le tunnel de commande ne passe plus par une page de choix de paiement en ligne.
Le client choisit **son mode de paiement dans le panier**, valide un
**récapitulatif**, puis finalise avec la boutique sur la **messagerie
Instagram** du site.

```
panier.php           select « Mode de paiement » + bouton « Passer commande »
   ↓ api/create_checkout.php     crée la commande (statut pending_payment)
commande-recap.php   boîte de résumé (nom, adresse, montant, n° commande, paiement)
   ↓ api/confirm_order.php      le client valide → statut pending_confirmation
commande-validee.php confirmation + message prêt à envoyer sur Instagram
                     + bouton « J'ai effectué le paiement »
```

### Les pages de paiement en ligne restent accessibles

`payment-method.php`, `payment/stripe.php` et `payment/fedapay.php` sont
**conservées** : le lien « Payer en ligne maintenant » du récapitulatif y mène
pour qui préfère régler par carte (Stripe) ou Mobile Money (FedaPay).

### Modes de paiement disponibles

Définis dans `includes/paiement.php` (`zm_payment_methods()`), donc modifiables
à un seul endroit : `wero`, `mobile_money`, `apple_pay`, `google_pay`,
`paypal`, `virement`, `especes`. Le slug est **validé côté serveur** — le
navigateur ne peut pas imposer un libellé arbitraire. Seuls des noms courts
sont affichés, sans descriptif.

### Configurer le compte Instagram et les notifications

**Admin → Paramètres** (ou via la table `settings`) :

| Réglage | Rôle |
|---|---|
| `instagram_username` | Compte à contacter (ex. `zerohmova`). Génère le lien `ig.me/m/<compte>` et le bouton de partage. |
| `admin_notification_email` | *Supprimé.* Les notifications de commande partent désormais vers `MAIL_FROM` (includes/config.php), l'adresse d'entreprise qui écrit déjà aux clients. |
| `online_payments_enabled` | `0` par défaut. Tant que ce n'est pas `1`, le bouton « Payer en ligne maintenant » est **masqué** dans le récapitulatif. Les pages Stripe/FedaPay restent en place et redeviennent accessibles dès que le réglage passe à `1` (case à cocher dans Admin → Paramètres). |

### Si le mode de paiement n'apparaît pas dans le récapitulatif

Le récapitulatif affiche « Non précisé » quand `orders.payment_method` est vide.
Cela signifie que la migration n'est pas encore appliquée sur la base :

```bash
php database/migrate.php
```

Le tableau de bord admin signale aussi les migrations en attente. Le récapitulatif
reprend le mode de paiement sur la ligne de commande concernée, mais une
commande créée avant la migration n'a pas de valeur à afficher.

### ⚠️ Pourquoi le client doit-il envoyer le message lui-même ?

**Aucun site web ne peut écrire spontanément dans la boîte de réception
Instagram d'un compte.** Il n'existe pas d'API publique pour cela. Les trois
voies possibles :

| Option | Ce qu'il faut | Sans bot ? |
|---|---|---|
| **A. Message pré-composé + lien de DM** *(implémenté)* | Le site compose le message, la page de confirmation affiche un bouton `ig.me/m/<compte>` (ouvre la conversation), un bouton « Partager sur Instagram » (Web Share API, mobile) et un bouton « Copier ». | ✅ Oui, 0 configuration |
| **B. Instagram Messaging API (Meta)** — *pour un envoi 100 % automatique* | Compte Instagram **professionnel** (Entreprise/Créateur) → Page Facebook liée → app Meta (developers.facebook.com) → produit « Instagram Messaging API » → permission `instagram_business_messaging` → **Access Level Advanced** (revue Meta) → token → webhook de réponses. Puis `POST /{ig-user-id}/messages`. | ✅ Pas de bot, mais revue Meta (~7j) et compte pro obligatoire |
| **C. Plateforme tierce** (ManyChat, respond.io…) | Abonnement + connexion du compte. | ❌ Service externe |

**En attendant l'option B, l'option A est livrée** — et l'email de notification
admin sert de filet de sécurité : même si le client n'envoie jamais son message,
la commande est dans l'admin et vous êtes prévenu.

### Statuts

| Statut | Signification |
|---|---|
| `pending_payment` | Commande fantôme du récapitulatif, pas encore validée — affichée « En attente de validation ». Supprimée si le client revient au panier, annulée après `ORDER_EXPIRY_HOURS`. |
| `pending_confirmation` | **Commande validée, à régler** — affichée « En attente de paiement ». Volontairement exclue de l'expiration automatique (le règlement se fait en direct avec la boutique). |
| `paid` → `processing` → `shipped` → `delivered` | Flux normal, piloté par l'admin. |

Le règlement est suivi **exclusivement côté admin** (Admin → Commandes → statut) :
la commande passe de `pending_confirmation` à `paid` quand vous confirmez
l'encaissement. Le client n'a rien à faire de son côté une fois le message
envoyé sur Instagram.

### Vérifier le parcours

```bash
php database/migrate.php                        # appliquer les migrations
php -S 127.0.0.1:8899 -t .                      # lancer le site en local
php database/apercu_commande.php confirmation    # affiche le HTML de la confirmation
```

---

## Structure du projet

```
zeroh-mova/
├── index.php, boutique.php, produit.php, panier.php,   # site public
│   confirmation.php, contact.php, suivi.php
├── account/               # comptes clients (inscription, connexion, historique)
├── admin/                 # back-office (dashboard, produits, commandes, clients,
│   │                      #   fournisseurs, achats, partenaires, dépenses, codes promo, paramètres)
│   └── includes/          # layout + authentification admin
├── api/                   # endpoints AJAX/POST (panier, coupons, Stripe, webhook)
├── includes/              # config.example.php (modèle à copier en config.php — non versionné),
│   │                      #   connexion DB (PDO), moteur de migrations, fonctions communes,
│   │                      #   règles d'emballage & grille tarifaire de livraison (shipping.php),
│   │                      #   client Stripe, client FedaPay, envoi des e-mails
├── assets/
│   ├── css/               # style.css (site public), admin.css (back-office)
│   ├── fonts/             # polices auto-hébergées (.woff2 + @font-face générés)
│   ├── js/                # main.js (panier)
│   ├── images/
│   └── videos/            # vidéo de fond du Hero
├── build-fonts.ps1        # régénère assets/fonts/ (à lancer seulement pour
│                         #   mettre à jour une police)
└── database/
    ├── schema.sql          # schéma complet pour une installation neuve
    ├── migrate.php         # runner CLI des migrations : php database/migrate.php
    ├── migration_*.sql     # migrations incrémentales (auto-détectées par migrate.php)
    └── (traçage : table schema_migrations créée en base par le runner)
```

---

## Polices : pourquoi elles sont dans le projet

Les polices ne sont **pas** chargées depuis `fonts.googleapis.com`. Elles sont
dans `assets/fonts/` et référencées par `assets/fonts/fonts.css` (site) et
`assets/fonts/fonts-admin.css` (admin).

**Le problème corrigé.** Avec le CDN Google, le navigateur devait faire trois
allers-retours réseau *séquentiels* :

1. télécharger le CSS de Google (`fonts.googleapis.com/css2?...`) ;
2. **parsing ce CSS** pour seulement alors découvrir les URL des `.woff2` ;
3. télécharger les `.woff2`.

Entre l'étape 1 et l'étape 3, le navigateur a déjà de quoi peindre la page.
Avec `font-display: swap`, il peignait donc le texte en **police de secours**,
puis repeignait tout en Roboto quand la vraie police arrivait. C'est
exactement la fraction de seconde que tu voyais.

**La correction.** Les URL des `.woff2` étant connues dès le HTML grâce au
`<link rel="preload" as="font">`, le téléchargement démarre **en parallèle**
de la page : la police est en place avant le premier rendu.

```html
<link rel="preload" href=".../Roboto-400-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href=".../Oswald-var-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href=".../assets/fonts/fonts.css?v=3">
```

Seul le subset `latin` est préchargé ; le subset `latin-ext` (caractères
accentués) charge ensuite si besoin. `assets/fonts/.htaccess` met les
`.woff2` en cache 1 an (`immutable`).

### Régénérer les polices

Uniquement pour **mettre à jour** une police (changer de version, ajouter une
graisse) :

```powershell
# site public : Roboto (texte, 400) + Oswald (titres home, gras 700)
powershell -ExecutionPolicy Bypass -File .\build-fonts.ps1 -Profil site

# back-office : Inter + Bebas Neue
powershell -ExecutionPolicy Bypass -File .\build-fonts.ps1 -Profil admin
```

Le script télécharge les `.woff2`, **ne garde que les subsets `latin` et
`latin-ext`**, déduplique les polices variables (Inter et Oswald = un seul
fichier chacune) et écrit le CSS en UTF-8 sans BOM. Penser à incrémenter le `?v=` dans
`site-header.php`, `layout-header.php` et `admin/login.php` après une
régénération, sinon le navigateur garde l'ancien CSS en cache.

**Si tu changes de police**, pense aussi à vérifier la pile de repli : elle est
dans `style.css` (`body`, titres) et `admin.css` (`body`). Elle utilise
`system-ui` pour que le texte de secours reste proche en proportions.

---

## Améliorations possibles

Idées pour aller plus loin :

**Paiement & commandes**
- Envoi d'emails transactionnels complémentaires (changement de statut de commande, relance panier abandonné) — le **reçu de commande** est déjà implémenté (voir « Reçu personnalisé ZEROH MOVA »)
- Génération de factures PDF téléchargeables (le reçu actuel n'est pas une facture fiscale)
- Remboursements directement depuis l'admin (API Stripe Refunds)
- Plusieurs moyens de paiement (PayPal, virement, paiement à la livraison)
- Voir les moyens de paiements en Afrique (Wave, Momo)

**Catalogue**
- Variantes produit au-delà de la taille (couleur, matière)
- Avis clients / notation produits
- Liste de souhaits (wishlist)
- Recherche et filtres dans la boutique (par prix, taille, disponibilité)

**Marketing & fidélisation**
- Codes promo réservés à un client ou un segment (ex : premiers acheteurs)
- Programme de fidélité / points
- Newsletter et emailing marketing
- Génération automatique de liens de tracking pour les partenaires/influenceurs avec attribution des ventes

**Admin & analytics**
- Rôles admin multiples (ex : un compte "préparation de commandes" sans accès aux finances)
- Journal d'activité (qui a modifié quoi et quand)
- Comparaison de périodes sur le dashboard (mois vs mois précédent), prévisions de vente
- Alertes automatiques par email quand le stock passe sous le seuil critique

**Technique**
- Tests automatisés (unitaires + bout en bout)
- Dockerfile / docker-compose pour un environnement reproductible en une commande
- Passage à HTTPS et configuration pour un vrai hébergement (Apache/Nginx + PHP-FPM)
- Sauvegardes automatiques de la base de données
- Optimisation et redimensionnement automatique des images produits à l'upload
- Support multilingue (FR/EN) et multi-devise
