<?php
// Logique de la boutique : catalogue, panier, favoris, recommandations, clients, commandes.
// Toutes les requêtes sont préparées. Aucun paiement : une commande reste "en attente de paiement".

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/connexion.php";

// Erreur métier affichable au visiteur. PDOException N'en hérite PAS :
// une erreur SQL ne peut donc jamais être montrée telle quelle.
class ErreurBoutique extends RuntimeException
{
}

const QTE_MAX_LIGNE = 10;
const PAR_PAGE = 12;

const LIVRAISONS = [
    'standard' => ['label' => 'Livraison offerte', 'detail' => 'Partout en Europe, 5 à 8 jours ouvrés', 'prix' => 0],
    'installation' => ['label' => 'Livraison en pièce et installation', 'detail' => 'Créneau de 2 h, emballages repris', 'prix' => 149],
];

const PAYS = ['France', 'Belgique', 'Suisse', 'Luxembourg', 'Allemagne', 'Italie', 'Espagne', 'Pays-Bas', 'Danemark'];

const STATUTS = [
    'en_attente_paiement' => 'En attente de paiement',
    'confirmee' => 'Confirmée',
    'expediee' => 'Expédiée',
    'livree' => 'Livrée',
    'annulee' => 'Annulée',
];

const TRIS = [
    'nouveautes' => 'Nouveautés',
    'prix_asc' => 'Prix croissant',
    'prix_desc' => 'Prix décroissant',
    'nom' => 'Nom (A-Z)',
];

function db()
{
    global $access;
    return $access;
}

// ---------- URLs ----------
// Chemin web du dossier du site (ex. "/furniteo/"), calculé une fois.
function base()
{
    static $base = null;
    if ($base === null) {
        $racine = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $site = str_replace('\\', '/', dirname(__DIR__));
        $base = ($racine !== '' && stripos($site, $racine) === 0)
            ? rtrim(substr($site, strlen($racine)), '/') . '/'
            : '/furniteo/';
    }
    return $base;
}

function url($chemin = '')
{
    $chemin = ltrim($chemin, '/');
    // Images du site : la version WebP (10 fois plus légère) est servie quand elle existe
    if (str_starts_with($chemin, 'assets/img/') && str_ends_with($chemin, '.jpg')) {
        $webp = substr($chemin, 0, -4) . '.webp';
        if (is_file(dirname(__DIR__) . '/' . $webp)) {
            $chemin = $webp;
        }
    }
    return base() . $chemin;
}

// URL du paquet CSS ou JS regroupé, versionnée par la date du fichier source le plus récent
function paquet($type)
{
    $sources = $type === 'js' ? ['js/app.js', 'js/intro.js', 'js/effets.js']
        : ['css/style.css', 'css/glass.css', 'css/pages.css', 'css/typo.css', 'css/intro.css', 'css/effets.css'];
    $version = max(array_map(fn($f) => (int) @filemtime(dirname(__DIR__) . '/assets/' . $f), $sources));
    return url('assets/paquet.php?type=' . $type . '&v=' . $version);
}

// Une image produit peut être une URL externe, un chemin absolu ou un chemin relatif au site
function img($chemin)
{
    $chemin = (string) $chemin;
    if (preg_match('#^https?://#i', $chemin) || str_starts_with($chemin, '/')) {
        return $chemin;
    }
    return url($chemin);
}

// Page courante relative au site (ex. "boutique.php?categorie=tables"), pour revenir après une action
function pageCourante()
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return ltrim(str_starts_with($uri, base()) ? substr($uri, strlen(base())) : '', '/');
}

function urlProduit($p)
{
    return url('produit.php?slug=' . rawurlencode($p->slug));
}

// ---------- Formatage ----------
function prix($montant)
{
    $montant = (float) $montant;
    $decimales = floor($montant) == $montant ? 0 : 2;
    return number_format($montant, $decimales, ',', "\u{202F}") . "\u{00A0}€";
}

function dateFr($date)
{
    $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $mois[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function slugifier($texte)
{
    $texte = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $texte);
    $texte = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $texte));
    return trim($texte, '-') ?: 'produit';
}

// ---------- Catalogue ----------
const COLONNES_PRODUIT = "p.*, c.slug AS categorie_slug, c.nom AS categorie_nom";

function categories()
{
    $sql = "SELECT c.*, COUNT(p.id) AS nb
            FROM categories c LEFT JOIN produits p ON p.categorie_id = c.id AND p.actif = 1
            GROUP BY c.id ORDER BY c.position, c.nom";
    return db()->query($sql)->fetchAll(PDO::FETCH_OBJ);
}

function categorie($slug)
{
    $req = db()->prepare("SELECT * FROM categories WHERE slug = ?");
    $req->execute([$slug]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

function produit($slug)
{
    $req = db()->prepare("SELECT " . COLONNES_PRODUIT . ",
              (SELECT ROUND(AVG(note), 1) FROM avis WHERE produit_id = p.id) AS note_moyenne,
              (SELECT COUNT(*) FROM avis WHERE produit_id = p.id) AS nb_avis
            FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
            WHERE p.slug = ? AND p.actif = 1");
    $req->execute([$slug]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

// Produits par id, renvoyés dans l'ordre des ids demandés
function produitsParIds(array $ids, $actifsSeulement = true)
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    $marques = implode(',', array_fill(0, count($ids), '?'));
    $req = db()->prepare("SELECT " . COLONNES_PRODUIT . " FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
                          WHERE p.id IN ($marques)" . ($actifsSeulement ? " AND p.actif = 1" : ""));
    $req->execute($ids);
    $parId = [];
    foreach ($req->fetchAll(PDO::FETCH_OBJ) as $p) {
        $parId[$p->id] = $p;
    }
    $resultat = [];
    foreach ($ids as $id) {
        if (isset($parId[$id])) {
            $resultat[] = $parId[$id];
        }
    }
    return $resultat;
}

// Recherche + filtres + tri + pagination. Retourne [produits, total].
function rechercherProduits(array $f)
{
    $where = ["p.actif = 1"];
    $params = [];

    if (!empty($f['q'])) {
        $where[] = "(p.nom LIKE ? OR p.description LIKE ? OR p.matiere LIKE ? OR p.sous_titre LIKE ? OR p.designer LIKE ?
                     OR p.collection_id IN (SELECT id FROM collections WHERE nom LIKE ?))";
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }
    if (!empty($f['categorie'])) {
        $where[] = "c.slug = ?";
        $params[] = $f['categorie'];
    }
    if (isset($f['prix_min']) && $f['prix_min'] !== null) {
        $where[] = "p.prix >= ?";
        $params[] = $f['prix_min'];
    }
    if (isset($f['prix_max']) && $f['prix_max'] !== null) {
        $where[] = "p.prix <= ?";
        $params[] = $f['prix_max'];
    }
    if (!empty($f['dispo'])) {
        $where[] = "p.stock > 0";
    }
    if (!empty($f['nouveautes'])) {
        $where[] = "(p.en_vedette = 1 OR p.badge <> '')";
    }

    $ordre = match ($f['tri'] ?? 'nouveautes') {
        'prix_asc' => "p.prix ASC",
        'prix_desc' => "p.prix DESC",
        'nom' => "p.nom ASC",
        default => "p.en_vedette DESC, p.created_at DESC, p.id DESC",
    };

    $from = "FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id WHERE " . implode(' AND ', $where);

    $req = db()->prepare("SELECT COUNT(*) $from");
    $req->execute($params);
    $total = (int) $req->fetchColumn();

    $page = max(1, (int) ($f['page'] ?? 1));
    $offset = ($page - 1) * PAR_PAGE;
    $req = db()->prepare("SELECT " . COLONNES_PRODUIT . " $from ORDER BY $ordre LIMIT " . PAR_PAGE . " OFFSET " . (int) $offset);
    $req->execute($params);

    return [$req->fetchAll(PDO::FETCH_OBJ), $total];
}

function nouveautes($limite = 4)
{
    $req = db()->prepare("SELECT " . COLONNES_PRODUIT . " FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
                          WHERE p.actif = 1 ORDER BY p.en_vedette DESC, (p.badge <> '') DESC, p.created_at DESC, p.id ASC LIMIT " . (int) $limite);
    $req->execute();
    return $req->fetchAll(PDO::FETCH_OBJ);
}

function suggestions($q, $limite = 6)
{
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $req = db()->prepare("SELECT " . COLONNES_PRODUIT . " FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
                          WHERE p.actif = 1 AND (p.nom LIKE ? OR p.matiere LIKE ? OR c.nom LIKE ?)
                          ORDER BY (p.nom LIKE ?) DESC, p.nom LIMIT " . (int) $limite);
    $req->execute([$like, $like, $like, addcslashes($q, '%_\\') . '%']);
    return $req->fetchAll(PDO::FETCH_OBJ);
}

// ---------- Recommandations ----------
// 1) produits souvent commandés avec ceux-ci, 2) même catégorie, 3) pièces en vedette.
function recommandations(array $idsSource, $limite = 4)
{
    $idsSource = array_values(array_unique(array_map('intval', $idsSource)));
    $choisis = [];

    if ($idsSource) {
        $m = implode(',', array_fill(0, count($idsSource), '?'));

        // Achetés ensemble
        $req = db()->prepare("SELECT ci2.produit_id, COUNT(*) AS n
                              FROM commande_items ci1
                              JOIN commande_items ci2 ON ci2.commande_id = ci1.commande_id
                              JOIN produits p ON p.id = ci2.produit_id AND p.actif = 1 AND p.stock > 0
                              WHERE ci1.produit_id IN ($m) AND ci2.produit_id NOT IN ($m)
                              GROUP BY ci2.produit_id ORDER BY n DESC LIMIT " . (int) $limite);
        $req->execute(array_merge($idsSource, $idsSource));
        $choisis = $req->fetchAll(PDO::FETCH_COLUMN);

        // Même catégorie
        if (count($choisis) < $limite) {
            $exclus = array_merge($idsSource, $choisis);
            $me = implode(',', array_fill(0, count($exclus), '?'));
            $req = db()->prepare("SELECT p.id FROM produits p
                                  WHERE p.actif = 1 AND p.stock > 0 AND p.id NOT IN ($me)
                                    AND p.categorie_id IN (SELECT categorie_id FROM produits WHERE id IN ($m))
                                  ORDER BY p.en_vedette DESC, RAND() LIMIT " . (int) ($limite - count($choisis)));
            $req->execute(array_merge($exclus, $idsSource));
            $choisis = array_merge($choisis, $req->fetchAll(PDO::FETCH_COLUMN));
        }
    }

    // Complément : pièces en vedette
    if (count($choisis) < $limite) {
        $exclus = array_merge($idsSource, $choisis, [0]);
        $me = implode(',', array_fill(0, count($exclus), '?'));
        $req = db()->prepare("SELECT id FROM produits WHERE actif = 1 AND stock > 0 AND id NOT IN ($me)
                              ORDER BY en_vedette DESC, created_at DESC LIMIT " . (int) ($limite - count($choisis)));
        $req->execute($exclus);
        $choisis = array_merge($choisis, $req->fetchAll(PDO::FETCH_COLUMN));
    }

    return produitsParIds($choisis);
}

// Produits récemment consultés (session)
function enregistrerVue($id)
{
    $vus = array_values(array_diff($_SESSION['vus'] ?? [], [(int) $id]));
    array_unshift($vus, (int) $id);
    $_SESSION['vus'] = array_slice($vus, 0, 8);
}

function recemmentVus($sauf = 0, $limite = 4)
{
    $ids = array_values(array_diff($_SESSION['vus'] ?? [], [(int) $sauf]));
    return produitsParIds(array_slice($ids, 0, $limite));
}

// ---------- Panier ----------
// Visiteur : stocké en session. Client connecté : stocké en base (retrouvé sur un autre appareil).
function panier()
{
    if ($cid = clientId()) {
        $req = db()->prepare("SELECT produit_id, quantite FROM panier_items WHERE client_id = ?");
        $req->execute([$cid]);
        return array_map('intval', $req->fetchAll(PDO::FETCH_KEY_PAIR));
    }
    return $_SESSION['panier'] ?? [];
}

function panierNombre()
{
    return array_sum(panier());
}

// Fixe la quantité d'une ligne (0 = supprimer). Retourne la quantité réellement enregistrée.
function panierFixer($produitId, $quantite)
{
    $produitId = (int) $produitId;
    $quantite = max(0, (int) $quantite);

    if ($quantite > 0) {
        $p = produitsParIds([$produitId])[0] ?? null;
        if (!$p || $p->stock <= 0) {
            throw new ErreurBoutique("Ce produit n'est plus disponible.");
        }
        $quantite = min($quantite, (int) $p->stock, QTE_MAX_LIGNE);
    }

    if ($cid = clientId()) {
        if ($quantite === 0) {
            db()->prepare("DELETE FROM panier_items WHERE client_id = ? AND produit_id = ?")->execute([$cid, $produitId]);
        } else {
            db()->prepare("INSERT INTO panier_items (client_id, produit_id, quantite) VALUES (?, ?, ?)
                           ON DUPLICATE KEY UPDATE quantite = VALUES(quantite)")->execute([$cid, $produitId, $quantite]);
        }
    } else {
        if ($quantite === 0) {
            unset($_SESSION['panier'][$produitId]);
        } else {
            $_SESSION['panier'][$produitId] = $quantite;
        }
    }
    return $quantite;
}

function panierAjouter($produitId, $quantite = 1)
{
    $actuelle = panier()[(int) $produitId] ?? 0;
    return panierFixer($produitId, $actuelle + max(1, (int) $quantite));
}

function panierVider()
{
    if ($cid = clientId()) {
        db()->prepare("DELETE FROM panier_items WHERE client_id = ?")->execute([$cid]);
    }
    $_SESSION['panier'] = [];
}

// Lignes détaillées + totaux. Les produits supprimés ou épuisés sont signalés.
function panierDetail($livraison = 'standard')
{
    $panier = panier();
    $produits = produitsParIds(array_keys($panier));
    $lignes = [];
    $sousTotal = 0;
    $alertes = [];

    foreach ($produits as $p) {
        $qte = $panier[$p->id];
        if ($p->stock <= 0) {
            $alertes[] = "« {$p->nom} » n'est plus en stock et a été retiré du panier.";
            panierFixer($p->id, 0);
            continue;
        }
        if ($qte > $p->stock) {
            $qte = panierFixer($p->id, $p->stock);
            $alertes[] = "Il ne reste que {$p->stock} « {$p->nom} » : quantité ajustée.";
        }
        $total = $p->prix * $qte;
        $sousTotal += $total;
        $lignes[] = (object) ['produit' => $p, 'quantite' => $qte, 'total' => $total];
    }

    // Produits disparus du catalogue
    foreach (array_diff(array_keys($panier), array_map(fn($p) => (int) $p->id, $produits)) as $idDisparu) {
        panierFixer($idDisparu, 0);
        $alertes[] = "Un article n'est plus disponible et a été retiré du panier.";
    }

    $frais = $lignes ? (LIVRAISONS[$livraison]['prix'] ?? 0) : 0;

    // Code promo mémorisé en session : revalidé à chaque calcul (montant minimum, expiration…)
    $code = $_SESSION['code_promo'] ?? null;
    $remise = 0;
    $erreurCode = null;
    if ($code && $lignes) {
        [$remise, $erreurCode] = calculerRemise($code, $sousTotal);
        if ($erreurCode) {
            $code = null;
        }
    }

    return (object) [
        'lignes' => $lignes,
        'nombre' => array_sum(array_map(fn($l) => $l->quantite, $lignes)),
        'sous_total' => $sousTotal,
        'code' => $code,
        'remise' => $remise,
        'erreur_code' => $erreurCode,
        'frais' => $frais,
        'total' => max(0, $sousTotal - $remise) + $frais,
        'alertes' => $alertes,
    ];
}

// ---------- Codes promo ----------
function codePromo($code)
{
    $req = db()->prepare("SELECT * FROM codes_promo WHERE code = ?");
    $req->execute([strtoupper(trim((string) $code))]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

// Retourne [montant de la remise, message d'erreur ou null]
function calculerRemise($code, $sousTotal)
{
    $c = codePromo($code);
    if (!$c || !$c->actif) {
        return [0, "Ce code n'existe pas."];
    }
    if ($c->expire_le && $c->expire_le < date('Y-m-d')) {
        return [0, "Ce code a expiré le " . dateFr($c->expire_le) . "."];
    }
    if ($sousTotal < $c->minimum) {
        return [0, "Ce code est valable dès " . prix($c->minimum) . " d'achat."];
    }
    $remise = $c->type === 'pourcent' ? round($sousTotal * $c->valeur / 100, 2) : (float) $c->valeur;
    return [min($remise, $sousTotal), null];
}

// ---------- Livraison estimée (jours ouvrés, hors week-end) ----------
function ajouterJoursOuvres($jours, $depuis = null)
{
    $t = $depuis ?? time();
    while ($jours > 0) {
        $t = strtotime('+1 day', $t);
        if ((int) date('N', $t) < 6) {
            $jours--;
        }
    }
    return $t;
}

function estimationLivraison($delaiJours)
{
    $jours = ['lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];
    $f = fn($t) => $jours[(int) date('N', $t) - 1] . ' ' . dateFr(date('Y-m-d', $t));
    $min = ajouterJoursOuvres(max(1, (int) $delaiJours - 2));
    $max = ajouterJoursOuvres((int) $delaiJours + 1);
    return "entre le " . preg_replace('/ \d{4}$/', '', $f($min)) . " et le " . preg_replace('/ \d{4}$/', '', $f($max));
}

// ---------- Collections ----------
function collections()
{
    return db()->query("SELECT c.*, COUNT(p.id) AS nb FROM collections c
                        LEFT JOIN produits p ON p.collection_id = c.id AND p.actif = 1
                        GROUP BY c.id ORDER BY c.position")->fetchAll(PDO::FETCH_OBJ);
}

function collection($slug)
{
    $req = db()->prepare("SELECT * FROM collections WHERE slug = ?");
    $req->execute([$slug]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

function produitsCollection($collectionId)
{
    $req = db()->prepare("SELECT " . COLONNES_PRODUIT . " FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
                          WHERE p.collection_id = ? AND p.actif = 1 ORDER BY p.en_vedette DESC, p.prix DESC");
    $req->execute([$collectionId]);
    return $req->fetchAll(PDO::FETCH_OBJ);
}

// Collection dont le nom correspond exactement à une recherche (« Serein » → page de collection)
function collectionParNom($q)
{
    $req = db()->prepare("SELECT * FROM collections WHERE nom = ? OR slug = ?");
    $req->execute([$q, slugifier($q)]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

function produitsDesigner($designer)
{
    $req = db()->prepare("SELECT " . COLONNES_PRODUIT . " FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
                          WHERE p.designer = ? AND p.actif = 1 ORDER BY p.prix DESC");
    $req->execute([$designer]);
    return $req->fetchAll(PDO::FETCH_OBJ);
}

// ---------- Galerie produit (image principale en premier) ----------
function produitImages($p)
{
    $req = db()->prepare("SELECT image, alt FROM produit_images WHERE produit_id = ? ORDER BY position, id");
    $req->execute([$p->id]);
    $images = [(object) ['image' => $p->image, 'alt' => $p->nom]];
    foreach ($req->fetchAll(PDO::FETCH_OBJ) as $i) {
        if ($i->image !== $p->image) {
            $images[] = $i;
        }
    }
    return $images;
}

// ---------- Alertes retour en stock ----------
function inscrireAlerte($produitId, $email)
{
    $req = db()->prepare("INSERT IGNORE INTO alertes_stock (produit_id, email) VALUES (?, ?)");
    $req->execute([$produitId, $email]);
    return $req->rowCount() > 0;
}

// ---------- Messages de contact ----------
const SUJETS_CONTACT = [
    'commande' => 'Suivi de commande',
    'produit' => 'Question sur une pièce',
    'livraison' => 'Livraison et installation',
    'retour' => 'Retour ou échange',
    'pro' => 'Projet professionnel',
    'autre' => 'Autre demande',
];

function enregistrerMessage($nom, $email, $sujet, $commande, $message)
{
    db()->prepare("INSERT INTO messages (nom, email, sujet, commande, message) VALUES (?, ?, ?, ?, ?)")
        ->execute([$nom, $email, $sujet, $commande, $message]);
}

// ---------- Mot de passe oublié ----------
// Retourne le jeton en clair (à envoyer par e-mail) ; seul son hash est stocké. null si l'e-mail est inconnu.
function creerReinitialisation($email)
{
    $client = clientParEmail($email);
    if (!$client) {
        return null;
    }
    $token = bin2hex(random_bytes(32));
    db()->prepare("UPDATE reinitialisations SET utilise = 1 WHERE client_id = ?")->execute([$client->id]);
    db()->prepare("INSERT INTO reinitialisations (client_id, token_hash, expire_le) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))")
        ->execute([$client->id, hash('sha256', $token)]);
    return $token;
}

function reinitialisationValide($token)
{
    $req = db()->prepare("SELECT * FROM reinitialisations WHERE token_hash = ? AND utilise = 0 AND expire_le > NOW()");
    $req->execute([hash('sha256', (string) $token)]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

function appliquerReinitialisation($token, $motdepasse)
{
    $r = reinitialisationValide($token);
    if (!$r) {
        return false;
    }
    db()->prepare("UPDATE clients SET motdepasse = ? WHERE id = ?")->execute([password_hash($motdepasse, PASSWORD_DEFAULT), $r->client_id]);
    db()->prepare("UPDATE reinitialisations SET utilise = 1 WHERE id = ?")->execute([$r->id]);
    return true;
}

// ---------- Statut de commande (partagé client / admin) ----------
// Annuler une commande remet les articles en stock (une seule fois).
function changerStatut($id, $statut)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $req = $pdo->prepare("SELECT statut FROM commandes WHERE id = ? FOR UPDATE");
        $req->execute([$id]);
        $ancien = $req->fetchColumn();
        if ($ancien === false) {
            throw new ErreurBoutique("Commande introuvable.");
        }
        if ($ancien !== $statut) {
            $sens = ($statut === 'annulee') ? 1 : (($ancien === 'annulee') ? -1 : 0);
            if ($sens !== 0) {
                $pdo->prepare("UPDATE produits p JOIN commande_items ci ON ci.produit_id = p.id
                               SET p.stock = GREATEST(0, p.stock + ? * ci.quantite) WHERE ci.commande_id = ?")
                    ->execute([$sens, $id]);
            }
            $pdo->prepare("UPDATE commandes SET statut = ? WHERE id = ?")->execute([$statut, $id]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Étapes de suivi affichées au client
function etapesSuivi($commande)
{
    $ordre = ['en_attente_paiement', 'confirmee', 'expediee', 'livree'];
    $atteint = array_search($commande->statut, $ordre, true);
    $libelles = ['Commande reçue', 'Confirmée', 'Expédiée', 'Livrée'];
    $etapes = [];
    foreach ($libelles as $i => $l) {
        $etapes[] = ['libelle' => $l, 'fait' => $atteint !== false && $i <= $atteint, 'courant' => $atteint === $i];
    }
    return $etapes;
}

// ---------- Favoris ----------
function favorisIds()
{
    if ($cid = clientId()) {
        $req = db()->prepare("SELECT produit_id FROM favoris WHERE client_id = ? ORDER BY created_at DESC");
        $req->execute([$cid]);
        return array_map('intval', $req->fetchAll(PDO::FETCH_COLUMN));
    }
    return $_SESSION['favoris'] ?? [];
}

function estFavori($produitId)
{
    static $ids = null;
    $ids ??= favorisIds();
    return in_array((int) $produitId, $ids, true);
}

// Ajoute ou retire. Retourne true si le produit est maintenant en favori.
function favoriBasculer($produitId)
{
    $produitId = (int) $produitId;
    if (!produitsParIds([$produitId])) {
        throw new ErreurBoutique("Produit introuvable.");
    }
    $deja = in_array($produitId, favorisIds(), true);

    if ($cid = clientId()) {
        if ($deja) {
            db()->prepare("DELETE FROM favoris WHERE client_id = ? AND produit_id = ?")->execute([$cid, $produitId]);
        } else {
            db()->prepare("INSERT IGNORE INTO favoris (client_id, produit_id) VALUES (?, ?)")->execute([$cid, $produitId]);
        }
    } else {
        $ids = $_SESSION['favoris'] ?? [];
        $_SESSION['favoris'] = $deja ? array_values(array_diff($ids, [$produitId])) : array_merge([$produitId], $ids);
    }
    return !$deja;
}

// ---------- Clients ----------
function clientParEmail($email)
{
    $req = db()->prepare("SELECT * FROM clients WHERE email = ?");
    $req->execute([$email]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

function clientParId($id)
{
    $req = db()->prepare("SELECT * FROM clients WHERE id = ?");
    $req->execute([$id]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

function creerClient($prenom, $nom, $email, $motdepasse)
{
    $req = db()->prepare("INSERT INTO clients (prenom, nom, email, motdepasse) VALUES (?, ?, ?, ?)");
    $req->execute([$prenom, $nom, $email, password_hash($motdepasse, PASSWORD_DEFAULT)]);
    return (int) db()->lastInsertId();
}

// Ouvre la session client et fusionne le panier / les favoris du visiteur
function ouvrirSessionClient($client)
{
    $panierVisiteur = $_SESSION['panier'] ?? [];
    $favorisVisiteur = $_SESSION['favoris'] ?? [];

    session_regenerate_id(true);
    $_SESSION['client'] = ['id' => (int) $client->id, 'prenom' => $client->prenom, 'nom' => $client->nom, 'email' => $client->email];
    unset($_SESSION['panier'], $_SESSION['favoris']);

    foreach ($panierVisiteur as $pid => $qte) {
        try {
            panierAjouter($pid, $qte);
        } catch (ErreurBoutique $e) {
            // produit devenu indisponible : on l'ignore
        }
    }
    $ins = db()->prepare("INSERT IGNORE INTO favoris (client_id, produit_id) SELECT ?, id FROM produits WHERE id = ?");
    foreach ($favorisVisiteur as $pid) {
        $ins->execute([$client->id, $pid]);
    }
}

function fermerSessionClient()
{
    unset($_SESSION['client'], $_SESSION['panier'], $_SESSION['favoris']);
    session_regenerate_id(true);
}

// ---------- Commandes ----------
// Crée la commande dans une transaction : verrouille les stocks, vérifie, décrémente, vide le panier.
function creerCommande(array $infos, $livraison)
{
    $panier = panier();
    if (!$panier) {
        throw new ErreurBoutique("Ton panier est vide.");
    }
    if (!isset(LIVRAISONS[$livraison])) {
        throw new ErreurBoutique("Mode de livraison inconnu.");
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $ids = array_keys($panier);
        $m = implode(',', array_fill(0, count($ids), '?'));
        $req = $pdo->prepare("SELECT id, nom, image, prix, stock FROM produits WHERE id IN ($m) AND actif = 1 FOR UPDATE");
        $req->execute($ids);
        $produits = $req->fetchAll(PDO::FETCH_OBJ);

        if (count($produits) !== count($ids)) {
            throw new ErreurBoutique("Un article de ton panier n'est plus disponible. Vérifie ton panier.");
        }

        $sousTotal = 0;
        foreach ($produits as $p) {
            if ($panier[$p->id] > $p->stock) {
                throw new ErreurBoutique("Stock insuffisant pour « {$p->nom} » (il en reste {$p->stock}).");
            }
            $sousTotal += $p->prix * $panier[$p->id];
        }
        $frais = LIVRAISONS[$livraison]['prix'];
        $code = $_SESSION['code_promo'] ?? null;
        $remise = 0;
        if ($code) {
            [$remise, $erreurCode] = calculerRemise($code, $sousTotal);
            if ($erreurCode) {
                unset($_SESSION['code_promo']);
                throw new ErreurBoutique("Code promo retiré : $erreurCode");
            }
        }
        $numero = 'FUR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $pdo->prepare("INSERT INTO commandes (numero, client_id, email, prenom, nom, telephone, adresse, code_postal, ville, pays, livraison, code_promo, note, sous_total, remise, frais_livraison, total)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([
                $numero, clientId(), $infos['email'], $infos['prenom'], $infos['nom'], $infos['telephone'],
                $infos['adresse'], $infos['code_postal'], $infos['ville'], $infos['pays'], $livraison, $code, $infos['note'],
                $sousTotal, $remise, $frais, $sousTotal - $remise + $frais,
            ]);
        $commandeId = (int) $pdo->lastInsertId();   // à lire AVANT toute autre requête
        if ($code) {
            $pdo->prepare("UPDATE codes_promo SET utilisations = utilisations + 1 WHERE code = ?")->execute([$code]);
        }

        $insLigne = $pdo->prepare("INSERT INTO commande_items (commande_id, produit_id, nom, image, prix, quantite) VALUES (?, ?, ?, ?, ?, ?)");
        $majStock = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");
        foreach ($produits as $p) {
            $insLigne->execute([$commandeId, $p->id, $p->nom, $p->image, $p->prix, $panier[$p->id]]);
            $majStock->execute([$panier[$p->id], $p->id]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    panierVider();
    unset($_SESSION['code_promo']);
    // Autorise ce visiteur (même sans compte) à revoir sa confirmation
    $_SESSION['commandes_vues'][] = $numero;
    return $numero;
}

function commandeParNumero($numero)
{
    $req = db()->prepare("SELECT * FROM commandes WHERE numero = ?");
    $req->execute([$numero]);
    return $req->fetch(PDO::FETCH_OBJ) ?: null;
}

function commandeItems($commandeId)
{
    $req = db()->prepare("SELECT ci.*, p.slug FROM commande_items ci LEFT JOIN produits p ON p.id = ci.produit_id WHERE ci.commande_id = ?");
    $req->execute([$commandeId]);
    return $req->fetchAll(PDO::FETCH_OBJ);
}

function commandesClient($clientId)
{
    $req = db()->prepare("SELECT c.*, (SELECT SUM(quantite) FROM commande_items WHERE commande_id = c.id) AS nb_articles
                          FROM commandes c WHERE client_id = ? ORDER BY created_at DESC");
    $req->execute([$clientId]);
    return $req->fetchAll(PDO::FETCH_OBJ);
}

// Le visiteur a-t-il le droit de voir cette commande ?
function peutVoirCommande($commande)
{
    if (!$commande) {
        return false;
    }
    if ($commande->client_id && (int) $commande->client_id === clientId()) {
        return true;
    }
    return in_array($commande->numero, $_SESSION['commandes_vues'] ?? [], true);
}

// ---------- Avis ----------
function avisProduit($produitId)
{
    $req = db()->prepare("SELECT a.*, cl.prenom, LEFT(cl.nom, 1) AS initiale FROM avis a JOIN clients cl ON cl.id = a.client_id
                          WHERE a.produit_id = ? ORDER BY a.created_at DESC");
    $req->execute([$produitId]);
    return $req->fetchAll(PDO::FETCH_OBJ);
}

function aCommande($clientId, $produitId)
{
    $req = db()->prepare("SELECT 1 FROM commande_items ci JOIN commandes c ON c.id = ci.commande_id
                          WHERE c.client_id = ? AND ci.produit_id = ? AND c.statut <> 'annulee' LIMIT 1");
    $req->execute([$clientId, $produitId]);
    return (bool) $req->fetchColumn();
}

function enregistrerAvis($produitId, $clientId, $note, $commentaire)
{
    db()->prepare("INSERT INTO avis (produit_id, client_id, note, commentaire) VALUES (?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire), created_at = NOW()")
        ->execute([$produitId, $clientId, $note, $commentaire]);
}

// ---------- Newsletter ----------
// Retourne true si l'adresse est nouvelle
function inscrireNewsletter($email)
{
    $req = db()->prepare("INSERT IGNORE INTO newsletter (email) VALUES (?)");
    $req->execute([$email]);
    return $req->rowCount() > 0;
}
