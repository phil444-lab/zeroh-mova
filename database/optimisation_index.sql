-- ============================================================================
-- Index de performance — ZEROH MOVA (TiDB Cloud / MySQL)
-- À exécuter sur la base de production. Aucun changement de structure PHP.
-- Objectif : réduire le nombre d'allers-retours et le temps de lecture
-- sur la base distante (TiDB Cloud).
-- ============================================================================

-- Accès rapide aux images d'un produit (cart_lines(), get_product_images(), boutique.php)
CREATE INDEX IF NOT EXISTS idx_product_images_product_id ON product_images (product_id, sort_order);

-- Accès rapide aux tailles d'un produit (get_product_sizes())
CREATE INDEX IF NOT EXISTS idx_product_sizes_product_id ON product_sizes (product_id);

-- Commandes d'un client (historique compte, current_customer())
CREATE INDEX IF NOT EXISTS idx_orders_customer_id ON orders (customer_id);

-- Lignes de commande par commande (suivi de commande, mark_order_paid())
CREATE INDEX IF NOT EXISTS idx_order_items_order_id ON order_items (order_id);

-- Produits par catégorie (sous-requête dans get_categories())
CREATE INDEX IF NOT EXISTS idx_product_categories_category_id ON product_categories (category_id);

-- Expiration des commandes abandonnées (expire_stale_orders())
CREATE INDEX IF NOT EXISTS idx_orders_status_payment_created ON orders (status, payment_status, created_at);

-- Sessions (lecture/écriture à chaque hit quand stockées en TiDB)
CREATE INDEX IF NOT EXISTS idx_sessions_expiry ON sessions (expiry);
