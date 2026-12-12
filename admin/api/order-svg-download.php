<?php
/**
 * ZEROH MOVA — Téléchargement des fichiers de production d'un article
 * « I FEEL THE ZEROH » : les SVG du produit, recolorés avec la couleur
 * (unie ou dégradé) choisie pour CETTE ligne de commande, + un .txt récap.
 *
 * Accessible uniquement à l'admin, et uniquement quand la commande est
 * validée ET payée, ou encore en attente de paiement (onglet Production).
 *
 * Paramètres GET :
 *   - order_id : ID de la commande (orders.id)
 *   - item_id  : (facultatif) ID de la ligne de commande (order_items.id).
 *                Sans item_id, l'archive contient TOUS les articles
 *                « I FEEL THE ZEROH » de la commande.
 *
 * Retour : archive ZIP en téléchargement.
 */
require_once __DIR__ . '/../includes/auth.php';          // admin/includes/auth.php
require_once __DIR__ . '/../../includes/functions.php';  // racine/includes/functions.php

require_admin_login();

// --- Paramètres ---
$orderId = (int) ($_GET['order_id'] ?? 0);
$itemId  = (int) ($_GET['item_id'] ?? 0);
if ($orderId <= 0) {
    http_response_code(400);
    exit('Paramètres invalides.');
}

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    exit('Extension PHP zip non activée sur le serveur.');
}

$pdo = db();

// --- Commande : doit exister, être validée ET payée ---
$st = $pdo->prepare('SELECT * FROM orders WHERE id = :id');
$st->execute(['id' => $orderId]);
$order = $st->fetch();
if (!$order) {
    http_response_code(404);
    exit('Commande introuvable.');
}
if (!zm_order_is_paid_and_validated($order)
    && !in_array($order['status'] ?? '', ['pending_payment', 'pending_confirmation'], true)) {
    http_response_code(403);
    exit('La commande doit être payée ou en attente de paiement.');
}

// --- Lignes de commande à produire ---
if ($itemId > 0) {
    $st = $pdo->prepare('SELECT * FROM order_items WHERE id = :id AND order_id = :o');
    $st->execute(['id' => $itemId, 'o' => $orderId]);
    $item = $st->fetch();
    if (!$item) {
        http_response_code(404);
        exit('Article introuvable.');
    }
    if (!zm_is_ifeelthezeroh_item($item)) {
        http_response_code(403);
        exit('Cet article n\'est pas un « I FEEL THE ZEROH ».');
    }
    $prodItems = [$item];
} else {
    $st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :o ORDER BY id');
    $st->execute(['o' => $orderId]);
    $prodItems = array_values(array_filter($st->fetchAll(), 'zm_is_ifeelthezeroh_item'));
    if (!$prodItems) {
        http_response_code(403);
        exit('Cette commande ne contient aucun article « I FEEL THE ZEROH ».');
    }
}

// --- Couleur par défaut du motif (#F97316) si aucune n'est enregistrée ---
// Cela concerne les anciennes commandes : le SVG doit quand même être recoloré.
foreach ($prodItems as &$pi) {
    if (($pi['color_mode'] ?? '') === '' || trim((string) ($pi['color_value'] ?? '')) === '') {
        $pi['color_mode'] = 'solid';
        $pi['color_value'] = '#F97316';
        $pi['couleur_defaut'] = true;
    }
}
unset($pi);

// --- Nom de base des fichiers (art{id} = unique par ligne de commande) ---
$safeNumber = preg_replace('#[^a-zA-Z0-9._-]#', '_', (string) $order['order_number']);

// --- Archive ZIP ---
$tmp = tempnam(sys_get_temp_dir(), 'zm_iftz_');
if ($tmp === false) {
    http_response_code(500);
    exit('Fichier temporaire impossible.');
}
$zip = new ZipArchive();
if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
    @unlink($tmp);
    http_response_code(500);
    exit('Impossible de créer l\'archive.');
}

$ajoutes = 0;

foreach ($prodItems as $item) {
    // --- Images du produit (fallback : produit de référence si product_id NULL) ---
    $productId = (int) ($item['product_id'] ?? 0);
    if ($productId <= 0) {
        $ref = get_product_by_slug('i-feel-the-zeroh');
        $productId = $ref ? (int) $ref['id'] : 0;
    }
    $images = $productId > 0 ? get_product_images($productId) : [];
    if (!$images) {
        continue; // article ignoré, les autres sont quand même ajoutés
    }

    $safeSize = preg_replace('#[^a-zA-Z0-9._-]#', '_', (string) $item['size']);
    $baseName = "{$safeNumber}_IFTZ_{$safeSize}_art{$item['id']}";

    // Chaque SVG est recoloré avec la couleur de CETTE ligne de commande.
    // Les images vides ou illisibles (fichier déplacé, JPEG) sont ignorées :
    // sinon l'archive contiendrait des fichiers .svg de 0 octet.
    $i = 0;
    $fichiers = 0;
    foreach ($images as $img) {
        $path = (string) ($img['path'] ?? '');
        $svg = '';
        if ($path !== '') {
            if (preg_match('#^https?://#i', $path)) {
                $svg = zm_fetch_remote($path);
            } else {
                $svg = (string) @file_get_contents(__DIR__ . '/../../' . ltrim($path, '/'));
            }
        }
        if (trim($svg) === '' || stripos($svg, '<svg') === false) {
            continue;
        }
        $i++;
        $zip->addFromString(sprintf('%s_image-%d.svg', $baseName, $i), zm_svg_apply_color($svg, $item));
        $fichiers++;
    }

    if ($fichiers === 0) {
        continue; // aucun fichier exploitable pour cet article
    }

    // --- Fichier récap (couleur + noms) ---
    $noms    = zm_get_personnalisation_noms($item);
    $couleur = zm_format_couleur_pour_production($item)
        . (empty($item['couleur_defaut']) ? '' : ' (couleur par défaut)');
    $txt = "ZEROH MOVA — Fichiers de production\n"
        . "Commande : {$order['order_number']}\n"
        . "Article  : {$item['product_name']} — taille {$item['size']} — qté {$item['quantity']}\n"
        . "Couleur appliquée dans les SVG : {$couleur}\n"
        . "Angle lu en base : " . (($item['color_angle'] ?? null) === null ? 'NULL (90° par défaut)' : (int) $item['color_angle'] . '°') . "\n"
        . 'Noms : ' . ($noms ? implode(', ', $noms) : 'Aucun') . "\n";
    $zip->addFromString($baseName . '_couleur-appliquee.txt', $txt);

    $ajoutes++;
}

if ($ajoutes === 0) {
    $zip->close();
    @unlink($tmp);
    http_response_code(404);
    exit('Aucune image du produit trouvée.');
}

$zip->close();

// --- Envoi ---
$nomArchive = count($prodItems) === 1
    ? $baseName . '_fichiers-production.zip'
    : $safeNumber . '_fichiers-production.zip';

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $nomArchive . '"');
header('Content-Length: ' . filesize($tmp));
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
readfile($tmp);
@unlink($tmp);
exit;
