<?php
// Suggestions de la recherche instantanée (lecture seule, JSON).
require_once __DIR__ . "/../config/boutique.php";

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
if (mb_strlen($q) < 2) {
    echo json_encode(['resultats' => [], 'total' => 0]);
    exit;
}

try {
    $resultats = array_map(fn($p) => [
        'nom' => $p->nom,
        'url' => urlProduit($p),
        'image' => img($p->image),
        'prix' => prix($p->prix),
        'categorie' => $p->categorie_nom ?? '',
    ], suggestions($q, 6));
    [, $total] = rechercherProduits(['q' => $q]);
    echo json_encode(['resultats' => $resultats, 'total' => $total], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (PDOException $ex) {
    error_log("Recherche : " . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['resultats' => [], 'total' => 0]);
}
