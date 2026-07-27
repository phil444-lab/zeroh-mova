# ZEROH MOVA

Site e-commerce (PHP / MySQL / CSS / JS) pour la marque ZEROH MOVA.

## Lancer le site en local

MySQL doit tourner (via XAMPP, déjà installé). Depuis ce dossier :

```bash
php -S localhost:8000
```

Puis ouvrir http://localhost:8000

## Base de données

- Nom : `zeroh_mova_db`
- Import du schéma : `mysql --default-character-set=utf8mb4 -u root < database/schema.sql`
- Connexion configurée dans `includes/config.php` (root / sans mot de passe, comme XAMPP par défaut)

## Compte admin par défaut

- URL : `/admin/login.php`
- Identifiant : `admin`
- Mot de passe : `ZerohMova2026!`

**À changer dès que possible** (directement en base, table `admin_users`, avec un hash généré via `password_hash()`).

## Paiement Stripe

Le paiement (sans création de compte) passe par Stripe Checkout. Pour l'activer :

1. Créer un compte sur https://dashboard.stripe.com
2. Récupérer les clés de test sur https://dashboard.stripe.com/test/apikeys
3. Renseigner dans `includes/config.php` :
   - `STRIPE_SECRET_KEY`
   - `STRIPE_PUBLISHABLE_KEY`
4. (Optionnel, pour un suivi fiable même si le client ferme l'onglet) configurer un webhook Stripe pointant vers `/api/stripe_webhook.php`, événement `checkout.session.completed`, et renseigner `STRIPE_WEBHOOK_SECRET`.

Tant que les clés ne sont pas renseignées, le bouton "Payer maintenant" affiche un message d'erreur propre au lieu de planter — la commande est bien enregistrée en base, seul le paiement Stripe est bloqué.

Une fois testé en mode test, remplacer les clés `sk_test_...` / `pk_test_...` par les clés `sk_live_...` / `pk_live_...` pour passer en production.

## Parcours d'achat (règle des 3 clics)

1. Sélection de la taille + "Ajouter au panier" (boutique ou fiche produit)
2. Clic sur "Panier"
3. Clic sur "Payer maintenant" → redirection Stripe

Le paiement ne nécessite jamais la création d'un compte. Un compte client est disponible en option (`/account/register.php`) pour retrouver l'historique des commandes.

## Suivi de commande

`/suivi.php` — le client entre son numéro de commande + l'email utilisé à la commande.

## Gestion des produits (admin)

`/admin/products.php` — ajout/modification de produits, gestion du stock par taille (XS à XL), upload de photos.
