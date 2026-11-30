<?php
// Ajoute / retire un favori. JSON pour fetch(), redirection sinon.
require_once __DIR__ . "/../config/boutique.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . url('favoris.php'));
    exit;
}
verifierCsrf();

$produitId = filter_var($_POST['produit_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$ok = true;
$favori = false;
try {
    if ($produitId === false) {
        throw new ErreurBoutique("Produit invalide.");
    }
    $favori = favoriBasculer($produitId);
    $message = $favori ? "Ajouté à tes favoris." : "Retiré de tes favoris.";
} catch (ErreurBoutique $ex) {
    $ok = false;
    $message = $ex->getMessage();
} catch (PDOException $ex) {
    error_log("Favori : " . $ex->getMessage());
    $ok = false;
    $message = "Erreur technique, réessaie dans un instant.";
}

if (veutJson()) {
    header('Content-Type: application/json; charset=utf-8');
    if (!$ok) {
        http_response_code(422);
    }
    echo json_encode(['ok' => $ok, 'favori' => $favori, 'message' => $message]);
    exit;
}

flash($ok ? 'success' : 'danger', $message);
header("Location: " . url(retourSur($_POST['retour'] ?? '', 'favoris.php')));
exit;
