<?php
// Actions sur le panier. Répond en JSON pour fetch(), sinon redirige (fonctionne sans JavaScript).
require_once __DIR__ . "/../config/boutique.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . url('panier.php'));
    exit;
}
verifierCsrf();

$action = (string) ($_POST['action'] ?? '');
$produitId = filter_var($_POST['produit_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$quantite = filter_var($_POST['quantite'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99]]);

$ok = true;
$message = '';
try {
    if (in_array($action, ['ajouter', 'modifier', 'retirer', 'plus_tard'], true) && $produitId === false) {
        throw new ErreurBoutique("Produit invalide.");
    }
    if ($quantite === false) {
        throw new ErreurBoutique("Quantité invalide.");
    }
    $produit = $produitId ? (produitsParIds([$produitId])[0] ?? null) : null;

    switch ($action) {
        case 'ajouter':
            if (!$produit) {
                throw new ErreurBoutique("Ce produit n'est plus disponible.");
            }
            $avant = panier()[$produitId] ?? 0;
            $apres = panierAjouter($produitId, max(1, $quantite));
            $demande = max(1, $quantite);
            if ($apres - $avant >= $demande) {
                $message = "« {$produit->nom} » ajouté au panier.";
            } elseif ($apres > $avant) {
                $message = "Seulement " . ($apres - $avant) . " ajouté(s) : quantité maximale atteinte pour « {$produit->nom} ».";
            } else {
                $message = "Quantité maximale déjà atteinte pour « {$produit->nom} » ($apres dans le panier).";
            }
            break;
        case 'modifier':
            $q = panierFixer($produitId, $quantite);
            $message = $q === 0 ? "Article retiré du panier." : ($q < $quantite ? "Quantité limitée à $q (stock disponible)." : "Quantité mise à jour.");
            break;
        case 'retirer':
            panierFixer($produitId, 0);
            $message = $produit ? "« {$produit->nom} » retiré du panier." : "Article retiré du panier.";
            break;
        case 'vider':
            panierVider();
            unset($_SESSION['code_promo']);
            $message = "Panier vidé.";
            break;
        case 'plus_tard':
            // Déplace l'article du panier vers les favoris
            if (!$produit) {
                throw new ErreurBoutique("Produit introuvable.");
            }
            if (!estFavori($produitId)) {
                favoriBasculer($produitId);
            }
            panierFixer($produitId, 0);
            $message = "« {$produit->nom} » est gardé dans tes favoris.";
            break;
        case 'code':
            $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
            if ($code === '') {
                throw new ErreurBoutique("Saisis un code promo.");
            }
            [$remise, $erreurCode] = calculerRemise($code, panierDetail()->sous_total);
            if ($erreurCode) {
                throw new ErreurBoutique($erreurCode);
            }
            $_SESSION['code_promo'] = $code;
            $message = "Code $code appliqué : −" . prix($remise) . ".";
            break;
        case 'retirer_code':
            unset($_SESSION['code_promo']);
            $message = "Code promo retiré.";
            break;
        case 'ensemble':
            $collectionId = filter_var($_POST['collection_id'] ?? '', FILTER_VALIDATE_INT);
            $n = 0;
            foreach ($collectionId ? produitsCollection($collectionId) : [] as $pc) {
                if ($pc->stock > 0 && !isset(panier()[$pc->id])) {
                    panierAjouter($pc->id, 1);
                    $n++;
                }
            }
            if ($n === 0) {
                throw new ErreurBoutique("Toutes les pièces disponibles sont déjà dans ton panier.");
            }
            $message = "$n pièce(s) de la collection ajoutée(s) au panier.";
            break;
        case 'recommander':
            // « Commander à nouveau » depuis l'historique d'un client
            $c = commandeParNumero((string) ($_POST['numero'] ?? ''));
            if (!$c || !clientId() || (int) $c->client_id !== clientId()) {
                throw new ErreurBoutique("Commande introuvable.");
            }
            $n = 0;
            foreach (commandeItems($c->id) as $item) {
                if ($item->produit_id) {
                    try {
                        panierAjouter($item->produit_id, $item->quantite);
                        $n++;
                    } catch (ErreurBoutique $ex) {
                        // pièce épuisée : ignorée
                    }
                }
            }
            $message = $n ? "$n article(s) remis dans ton panier." : "Ces pièces ne sont plus disponibles.";
            break;
        default:
            throw new ErreurBoutique("Action inconnue.");
    }
} catch (ErreurBoutique $ex) {
    $ok = false;
    $message = $ex->getMessage();
} catch (PDOException $ex) {
    error_log("Panier : " . $ex->getMessage());
    $ok = false;
    $message = "Erreur technique, réessaie dans un instant.";
}

if (veutJson()) {
    header('Content-Type: application/json; charset=utf-8');
    if (!$ok) {
        http_response_code(422);
    }
    echo json_encode(['ok' => $ok, 'message' => $message, 'nombre' => panierNombre()]);
    exit;
}

flash($ok ? 'success' : 'danger', $message);
header("Location: " . url(retourSur($_POST['retour'] ?? '', 'panier.php')));
exit;
