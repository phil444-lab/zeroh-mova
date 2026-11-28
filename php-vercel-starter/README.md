# PHP on Vercel — Starter (FrankenPHP + Docker)

Déploiement PHP officiel sur Vercel via un conteneur Docker (FrankenPHP = PHP + Caddy).

## Structure

```
php-vercel-starter/
├── .vercelignore
├── Caddyfile
├── composer.json
├── composer.lock
├── Dockerfile
└── public/
    └── index.php
```

## Prérequis

- Un compte [Vercel](https://vercel.com/)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) ou un daemon Docker en local
- PHP 8.4 + Composer 2 (pour le développement local)
- [Vercel CLI](https://vercel.com/docs/cli) (`npm i -g vercel`)

## Développement local

```bash
# 1. Installer les dépendances PHP
composer install

# 2. Lancer le serveur PHP intégré
php -S localhost:8000 -t public
```

Puis ouvrez http://localhost:8000

## Déploiement sur Vercel

### Option A : via le CLI (recommandé pour tester)

```bash
vercel login
vercel
```

Vercel détecte le `Dockerfile` à la racine, sélectionne le preset **Container**, construit l'image et la déploie comme une Function (auto-scaling, scale-to-zero).

### Option B : via Git push

1. Poussez le code sur un dépôt Git (GitHub, GitLab, Bitbucket…)
2. Importez le dépôt dans Vercel
3. Vercel détecte automatiquement le `Dockerfile` et utilise le preset Container
4. Déployez

## Variables d'environnement

Si vous devez surcharger le port, définissez `PORT` dans les paramètres du projet Vercel. Par défaut, Caddy écoute sur le port `80`.

## Routes disponibles

| URL | Méthode | Description |
|-----|---------|-------------|
| `/` | GET | Message de bienvenue JSON |
| `/health` | GET | Health check JSON |

## Notes importantes

- Aucun fichier `vercel.json` n'est requis si le `Dockerfile` se trouve à la racine et qu'aucun autre framework n'est détecté.
- Les fichiers écrits dans le conteneur ne sont pas persistants. Utilisez du stockage objet (Vercel Blob, S3, etc.) pour les uploads.
- Le dépôt communautaire `vercel-php` est archivé : pour les nouveaux projets, utilisez la voie conteneur ci-dessus.

## Licence

MIT