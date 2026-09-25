# Docker Setup — ZEROH MOVA

Quick local development with Docker. Everything runs in containers (no local PHP/MySQL install needed).

## Prerequisites

- **Docker Desktop** — Download from [docker.com](https://www.docker.com/products/docker-desktop)
- That's it. ✅

## Quick Start

```bash
cd zeroh-mova

# 1. Première installation : créer la configuration locale (non versionnée)
cp includes/config.example.php includes/config.php        # macOS / Linux
# copy includes\config.example.php includes\config.php    # Windows (PowerShell / cmd)

# 2. Démarrer les conteneurs
docker-compose up
```

Open **http://localhost:8000** in your browser.

> **Étape 1 une seule fois.** `includes/config.php` contient tes clés API et n'est pas versionné : le modèle à jour est `includes/config.example.php`. Sans clés, le catalogue, le panier et l'admin fonctionnent ; seuls le paiement en ligne et l'envoi des reçus restent inactifs.
>
> Si le fichier est absent, le site affiche une page **« Configuration manquante »** avec la commande exacte à exécuter, au lieu d'une erreur PHP illisible.
>
> Les identifiants MySQL de Docker (`DB_HOST=mysql`, `DB_USER=root`, `DB_PASS=root`) sont injectés par les variables d'environnement du conteneur : il n'y a **rien à configurer** côté base.

---

## Commands

### Start & Stop

```bash
# Start the app (leaves it running in foreground)
docker-compose up

# Start in background (daemon mode)
docker-compose up -d

# Stop everything
docker-compose down
```

### View Logs

```bash
# View live logs
docker-compose logs -f php

# View database logs
docker-compose logs -f mysql
```

### Access Containers

```bash
# Open PHP shell (run commands inside container)
docker-compose exec php bash

# Run PHP commands
docker-compose exec php php -v

# Open MySQL shell
docker-compose exec mysql mysql -u root -proot zeroh_mova_db
```

### Database & PhpMyAdmin

#### Migrations (à lancer après un `git pull` qui ajoute des fichiers `database/migration_*.sql`)

```bash
# Applique les migrations manquantes (traçage automatique en base)
docker-compose exec php php database/migrate.php

# Voir l'état sans rien appliquer
docker-compose exec php php database/migrate.php --list
```

> Le dashboard admin affiche une bannière d'alerte tant que des migrations sont en attente.
> En local sans Docker : `php database/migrate.php`.

**Open PhpMyAdmin (Database GUI):**

```bash
# Visit in browser
http://localhost:8080

# Login:
# Username: root
# Password: root
```

**Or access MySQL from command line:**

```bash
# Open MySQL shell
docker-compose exec mysql mysql -u root -proot zeroh_mova_db

# Example queries:
mysql> SELECT * FROM products;
mysql> SELECT * FROM orders;
mysql> SELECT COUNT(*) FROM orders WHERE status='Paid';
mysql> exit
```

**Reset database (WARNING: deletes all data):**

```bash
docker-compose down -v
docker-compose up
```

---

## Testing the App

### Public Site (No Login)

Open **http://localhost:8000**

| Feature | URL |
|---------|-----|
| Home | http://localhost:8000 |
| Browse | http://localhost:8000/boutique.php |
| Cart | http://localhost:8000/panier.php |
| Contact | http://localhost:8000/contact.php |

### Admin Dashboard

| URL | Username | Password |
|-----|----------|----------|
| http://localhost:8000/admin | `admin` | `ZerohMova2026!` |

### Database Direct Access

```bash
# Open MySQL client
make db-shell

# Example queries
mysql> SELECT COUNT(*) FROM products;
mysql> SELECT * FROM admin_users;
mysql> exit
```

---

## Troubleshooting

### "Port 8000 already in use"

Change the port in `docker-compose.yml`:
```yaml
php:
  ports:
    - "8001:8000"  # Change 8001 to whatever port is free
```

Then access **http://localhost:8001**

### "MySQL connection refused"

Wait 10 seconds after starting — MySQL takes time to initialize. Check status:
```bash
docker-compose logs mysql | tail -20
```

Look for: `[System] ready for connections`

### "Database not loading"

Reset the database:
```bash
docker-compose down -v
docker-compose up
```

This removes all volumes and starts fresh.

### Docker not installed

Download from [docker.com/products/docker-desktop](https://www.docker.com/products/docker-desktop)

---

## For Your Brother

Share this with him:

```bash
# First time
git clone <repo-url>
cd zeroh-mova
docker-compose up

# That's it. Open http://localhost:8000
```

No need to install PHP, MySQL, or anything else. Docker handles it all.

---

## PhpMyAdmin (Database GUI) — Complete Guide

After running `docker-compose up`, open **http://localhost:8080** in your browser.

### Login

```
Username: root
Password: root
Database: zeroh_mova_db (optional, leave empty to see all databases)
```

### Browse Tables

Left sidebar → Click `zeroh_mova_db` → Select a table

**Common tables:**
- `products` — Your clothing catalog
- `orders` — Customer orders
- `order_items` — Line items in each order
- `customers` — Customer accounts
- `coupons` — Discount codes
- `packaging_rules` — Weight tiers mapping net order weight to packaging weight (kg)
- `shipping_zones` — Shipping zones (FR / EU / US_CA / WEST_AFRICA) and their countries
- `shipping_rates` — Carrier price grid per zone and gross-weight tier (Colissimo, FedEx)
- `admin_users` — Admin login credentials

### View Data

Click a table name (e.g., `orders`) to see all rows with:
- Order number
- Customer email
- Total price
- Status (Paid/Pending/Cancelled)
- Created date
- Shipping info

### Edit Data

1. Click the **pencil icon** on any row
2. Modify the values
3. Click **"Save"**

Example: Change a product price, update order status, add a promo code

### Delete Data

1. Click the **trash icon** on any row
2. Confirm deletion

⚠️ Be careful — deleted data cannot be recovered!

### Run SQL Queries

Click **"SQL"** tab at the top

**Useful queries:**

```sql
-- See all orders
SELECT * FROM orders;

-- See orders with status "Paid"
SELECT * FROM orders WHERE status = 'Paid';

-- Count total products
SELECT COUNT(*) as total_products FROM products;

-- See customers who spent the most
SELECT email, SUM(total_amount) as spent
FROM orders
WHERE status = 'Paid'
GROUP BY email
ORDER BY spent DESC
LIMIT 10;

-- See orders from today
SELECT * FROM orders 
WHERE DATE(created_at) = CURDATE();

-- Update a product price
UPDATE products SET price = 99.99 WHERE id = 5;

-- Delete all pending orders (older than 24 hours)
DELETE FROM orders 
WHERE status = 'pending_payment' 
AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR);
```

### Export/Import Data

**Export (Backup):**
1. Click a table
2. Click **"Export"** tab
3. Choose format (CSV, SQL, etc.)
4. Click **"Go"**

**Import (Restore):**
1. Click **"Import"** tab
2. Choose your file
3. Click **"Go"**

### Common Tasks

#### **Check if order was paid**
1. Click `orders` table
2. Find the order by email or order number
3. Check `status` column (should be "Paid")
4. Check `payment_status` column

#### **Add a test product**
1. Click `products` table
2. Click **"Insert"** button at top
3. Fill in:
   - `name`: "Test Product"
   - `slug`: "test-product"
   - `price`: "99.99"
   - `cost_price`: "30.00"
   - `weight_kg`: "0.280" (required — necklace 0.10 / beanie 0.20 / garment 0.28)
   - `active`: 1
4. Click **"Save"**

#### **View a customer's orders**
1. Click `orders` table
2. Look for rows with their email
3. See all their order history

#### **See which products are in an order**
1. Click `order_items` table
2. Filter by `order_id`
3. See product IDs and quantities

---

## Next Steps

1. ✅ Start: `docker-compose up`
2. ✅ Test: Open http://localhost:8000
3. ✅ Admin: http://localhost:8000/admin (admin / ZerohMova2026!)
4. ✅ Database GUI: http://localhost:8080 (PhpMyAdmin, user: root, pass: root)
5. ✅ Code: Edit files, they hot-reload in the container

---

## Production Deployment

See README.md → "Installation en local" for production setup on a VPS or Railway.
