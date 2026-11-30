<?php
// Requêtes réservées à l'administration.

require_once __DIR__ . "/boutique.php";

// Retourne les infos de l'admin si email + mot de passe sont bons, sinon false.
function getAdmin($email, $password)
{
    // On cherche par email uniquement : le mot de passe est vérifié en PHP contre le hash.
    $req = db()->prepare("SELECT email, pseudo, motdepasse FROM admin WHERE email = ?");
    $req->execute([$email]);
    $admin = $req->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['motdepasse'])) {
        // On ne garde JAMAIS le hash en session
        return ['email' => $admin['email'], 'pseudo' => $admin['pseudo']];
    }
    return false;
}

// ---------- Produits ----------
const CHAMPS_PRODUIT = ['image', 'nom', 'slug', 'prix', 'description', 'categorie_id', 'collection_id', 'designer', 'delai_jours', 'reference', 'sous_titre', 'badge', 'matiere', 'dimensions', 'stock', 'en_vedette', 'actif'];

function ajouterProduit(array $d)
{
    $cols = implode(', ', CHAMPS_PRODUIT);
    $marques = implode(', ', array_fill(0, count(CHAMPS_PRODUIT), '?'));
    db()->prepare("INSERT INTO produits ($cols) VALUES ($marques)")
        ->execute(array_map(fn($c) => $d[$c], CHAMPS_PRODUIT));
    return (int) db()->lastInsertId();
}

function modifierProduit($id, array $d)
{
    $set = implode(', ', array_map(fn($c) => "$c = ?", CHAMPS_PRODUIT));
    $valeurs = array_map(fn($c) => $d[$c], CHAMPS_PRODUIT);
    $valeurs[] = $id;
    db()->prepare("UPDATE produits SET $set WHERE id = ?")->execute($valeurs);
}

function produitAdmin($id)
{
    $req = db()->prepare("SELECT * FROM produits WHERE id = ?");
    $req->execute([$id]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

function slugLibre($slug, $saufId = 0)
{
    $req = db()->prepare("SELECT COUNT(*) FROM produits WHERE slug = ? AND id <> ?");
    $req->execute([$slug, $saufId]);
    return (int) $req->fetchColumn() === 0;
}

function afficher($q = '')
{
    $sql = "SELECT p.*, c.nom AS categorie_nom FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id";
    $params = [];
    if ($q !== '') {
        $sql .= " WHERE p.nom LIKE ? OR p.reference LIKE ?";
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $params = [$like, $like];
    }
    $req = db()->prepare($sql . " ORDER BY p.id DESC");
    $req->execute($params);
    return $req->fetchAll(PDO::FETCH_OBJ);
}

// Retourne le nombre de lignes supprimées (0 si l'id n'existe pas).
// Les commandes passées gardent leur copie du nom et du prix.
function supprimer($id)
{
    $req = db()->prepare("DELETE FROM produits WHERE id = ?");
    $req->execute([$id]);
    return $req->rowCount();
}

// ---------- Commandes ----------
function commandesAdmin($statut = '')
{
    $sql = "SELECT c.*, (SELECT SUM(quantite) FROM commande_items WHERE commande_id = c.id) AS nb_articles FROM commandes c";
    $params = [];
    if ($statut !== '' && isset(STATUTS[$statut])) {
        $sql .= " WHERE c.statut = ?";
        $params[] = $statut;
    }
    $req = db()->prepare($sql . " ORDER BY c.created_at DESC");
    $req->execute($params);
    return $req->fetchAll(PDO::FETCH_OBJ);
}

function commandeParId($id)
{
    $req = db()->prepare("SELECT * FROM commandes WHERE id = ?");
    $req->execute([$id]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

// ---------- Tableau de bord ----------
function statistiques()
{
    $pdo = db();
    return (object) [
        'ca' => (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut <> 'annulee'")->fetchColumn(),
        'commandes' => (int) $pdo->query("SELECT COUNT(*) FROM commandes")->fetchColumn(),
        'en_attente' => (int) $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente_paiement'")->fetchColumn(),
        'clients' => (int) $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn(),
        'produits' => (int) $pdo->query("SELECT COUNT(*) FROM produits")->fetchColumn(),
        'ruptures' => (int) $pdo->query("SELECT COUNT(*) FROM produits WHERE stock <= 0")->fetchColumn(),
        'stock_bas' => $pdo->query("SELECT id, nom, stock FROM produits WHERE stock <= 3 ORDER BY stock, nom LIMIT 8")->fetchAll(PDO::FETCH_OBJ),
        'top' => $pdo->query("SELECT ci.nom, SUM(ci.quantite) AS qte, SUM(ci.quantite * ci.prix) AS ca
                              FROM commande_items ci JOIN commandes c ON c.id = ci.commande_id AND c.statut <> 'annulee'
                              GROUP BY ci.nom ORDER BY qte DESC LIMIT 5")->fetchAll(PDO::FETCH_OBJ),
        'newsletter' => (int) $pdo->query("SELECT COUNT(*) FROM newsletter")->fetchColumn(),
        'messages' => (int) $pdo->query("SELECT COUNT(*) FROM messages WHERE lu = 0")->fetchColumn(),
        'alertes' => (int) $pdo->query("SELECT COUNT(*) FROM alertes_stock")->fetchColumn(),
    ];
}

function clientsAdmin()
{
    return db()->query("SELECT cl.*, COUNT(c.id) AS nb_commandes, COALESCE(SUM(CASE WHEN c.statut <> 'annulee' THEN c.total END), 0) AS total_depense
                        FROM clients cl LEFT JOIN commandes c ON c.client_id = cl.id
                        GROUP BY cl.id ORDER BY cl.created_at DESC")->fetchAll(PDO::FETCH_OBJ);
}

function messagesAdmin()
{
    return db()->query("SELECT * FROM messages ORDER BY lu, created_at DESC")->fetchAll(PDO::FETCH_OBJ);
}

function alertesAdmin()
{
    return db()->query("SELECT a.*, p.nom, p.stock FROM alertes_stock a JOIN produits p ON p.id = a.produit_id ORDER BY a.created_at DESC")->fetchAll(PDO::FETCH_OBJ);
}

function codesPromoAdmin()
{
    return db()->query("SELECT * FROM codes_promo ORDER BY actif DESC, code")->fetchAll(PDO::FETCH_OBJ);
}

function abonnesNewsletter()
{
    return db()->query("SELECT * FROM newsletter ORDER BY created_at DESC")->fetchAll(PDO::FETCH_OBJ);
}
