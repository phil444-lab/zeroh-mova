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
- [Configurer Stripe](#configurer-stripe)
- [Structure du projet](#structure-du-projet)
- [Thème clair / sombre](#thème-clair--sombre)
- [Améliorations possibles](#améliorations-possibles)

---

## Fonctionnalités

### Boutique publique
- Page d'accueil avec le manifeste de la marque
- Catalogue produits avec tailles (XS–XL) et double photo par produit (changement au survol)
- Panier + code promo (% ou montant fixe)
- Paiement **sans création de compte obligatoire** via Stripe Checkout, en 3 clics (ajout panier → panier → payer)
- Compte client optionnel (inscription/connexion) avec historique de commandes
- Suivi de commande public (numéro de commande + email, sans compte)
- Thème clair / sombre au choix du visiteur (mémorisé)

### Back-office admin (`/admin`)
- **Tableau de bord** : chiffre d'affaires, panier moyen, bénéfice net estimé (revenus − coût matière − achats − dépenses), graphiques (CA 30 jours, commandes par statut, top produits, répartition des coûts)
- **Produits** : CRUD complet, upload photos, gestion du stock par taille, coût de revient, alertes de stock bas
- **Commandes** : suivi et changement de statut, export CSV
- **Clients** : liste des comptes clients avec total dépensé, export CSV
- **Codes promo** : création de coupons (%/montant fixe), limite d'usage, date d'expiration, suivi d'utilisation
- **Fournisseurs & Achats** : annuaire fournisseurs + historique des commandes d'achat et coûts
- **Partenaires** : influenceurs, revendeurs, collaborations, avec taux de commission
- **Dépenses** : suivi par catégorie avec graphique de répartition
- **Paramètres** : nom de la boutique, frais de port, seuil de stock bas, préfixe des commandes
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

**1. Créer la base de données**

```bash
mysql -u root -e "SOURCE database/schema.sql"
```

> Si tu pars d'une base déjà existante (mise à jour d'une ancienne version du projet), applique aussi la migration :
> ```bash
> mysql -u root zeroh_mova_db < database/migration_v2.sql
> ```

**2. Configurer la connexion**

Ouvre [`includes/config.php`](includes/config.php) et adapte si besoin :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'zeroh_mova_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Par défaut ces valeurs correspondent à une installation MySQL locale standard (XAMPP/MAMP/WAMP : `root` sans mot de passe).

**3. Lancer le serveur**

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

Une fois testé, remplacer les clés `sk_test_...`/`pk_test_...` par les clés `sk_live_...`/`pk_live_...` pour passer en production.

⚠️ **`includes/config.php` est suivi par Git.** Avant d'y mettre de vraies clés Stripe live, passe le dépôt GitHub en privé ou sors les secrets dans un fichier ignoré par Git.

---

## Structure du projet

```
zeroh-mova/
├── index.php, boutique.php, produit.php, panier.php,   # site public
│   confirmation.php, suivi.php
├── account/               # comptes clients (inscription, connexion, historique)
├── admin/                 # back-office (dashboard, produits, commandes, clients,
│   │                      #   fournisseurs, achats, partenaires, dépenses, codes promo, paramètres)
│   └── includes/          # layout + authentification admin
├── api/                   # endpoints AJAX/POST (panier, coupons, Stripe, webhook)
├── includes/              # config, connexion DB (PDO), fonctions communes, client Stripe
├── assets/
│   ├── css/               # style.css (site public), admin.css (back-office)
│   ├── js/                # main.js (panier), theme.js (thème clair/sombre)
│   └── images/             
└── database/
    ├── schema.sql          # schéma complet pour une installation neuve
    └── migration_v2.sql    # migration pour une base déjà existante
```

---

## Thème clair / sombre

Un bouton (☀️/🌙) dans la navbar du site public et dans la barre du haut de l'admin permet de basculer entre thème sombre (par défaut) et clair. La préférence est mémorisée (`localStorage`) et partagée entre le site public et l'admin.

---

## Améliorations possibles

Idées pour aller plus loin :

**Paiement & commandes**
- Envoi réel d'emails transactionnels (confirmation de commande, changement de statut, relance panier abandonné) — actuellement aucun email n'est envoyé, seul un message est affiché à l'écran
- Génération de factures PDF téléchargeables
- Remboursements directement depuis l'admin (API Stripe Refunds)
- Plusieurs moyens de paiement (PayPal, virement, paiement à la livraison)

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
