<?php
// Exporte le catalogue en JSON pour la version démo statique (GitHub Pages).
// Usage (ligne de commande uniquement) : php exporter-donnees.php > donnees.json
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../../config/boutique.php';

$produits = db()->query("SELECT p.id, p.slug, p.nom, p.prix, p.stock, p.reference, p.sous_titre, p.badge, p.matiere,
                                p.designer, p.description, p.en_vedette, p.image, p.collection_id, c.slug AS categorie, c.nom AS categorie_nom,
                                co.nom AS collection
                         FROM produits p
                         LEFT JOIN categories c ON c.id = p.categorie_id
                         LEFT JOIN collections co ON co.id = p.collection_id
                         WHERE p.actif = 1
                         ORDER BY p.en_vedette DESC, p.created_at DESC, p.id DESC")->fetchAll(PDO::FETCH_ASSOC);

foreach ($produits as $rang => &$p) {
    $p['id'] = (int) $p['id'];
    $p['prix'] = (float) $p['prix'];
    $p['stock'] = (int) $p['stock'];
    $p['collection_id'] = (int) $p['collection_id'];
    $p['en_vedette'] = (bool) $p['en_vedette'];
    $p['rang'] = $rang;              // ordre du tri « Nouveautés »
    $p['description'] = mb_substr(strip_tags((string) $p['description']), 0, 600);
}
unset($p);

echo json_encode([
    'produits' => $produits,
    'categories' => db()->query("SELECT slug, nom, description FROM categories ORDER BY position, nom")->fetchAll(PDO::FETCH_ASSOC),
    'codes' => db()->query("SELECT code, type, valeur + 0 AS valeur, minimum + 0 AS minimum, expire_le FROM codes_promo WHERE actif = 1")->fetchAll(PDO::FETCH_ASSOC),
    'livraisons' => LIVRAISONS,
    'qte_max' => QTE_MAX_LIGNE,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
