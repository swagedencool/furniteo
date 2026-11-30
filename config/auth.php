<?php
// Fonctions communes : session, sécurité, messages.
// À inclure avec require_once en haut de chaque page qui a besoin de la session.

// ---------- Durcissement de PHP pour ce site ----------
ini_set('display_errors', '0');          // jamais de message d'erreur technique affiché au visiteur
ini_set('log_errors', '1');              // les erreurs vont dans le journal du serveur
ini_set('session.use_strict_mode', '1'); // refuse un identifiant de session inventé (fixation de session)
ini_set('session.use_only_cookies', '1');
ini_set('session.sid_length', '48');
header_remove('X-Powered-By');           // ne pas annoncer la version de PHP

if (session_status() === PHP_SESSION_NONE) {
    // Cookie de session non accessible en JavaScript, même site uniquement, « secure » dès qu'on passe en HTTPS
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('furniteo_session');
    session_start();
}

// ---------- En-têtes de sécurité (envoyés avant tout affichage) ----------
// Nonce : jeton aléatoire par page, seuls les <script> qui le portent peuvent s'exécuter.
function nonceCsp()
{
    static $nonce = null;
    return $nonce ??= base64_encode(random_bytes(16));
}

if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . nonceCsp() . "'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data: https:; connect-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');
}

// Session admin : expire après 30 minutes d'inactivité
if (!empty($_SESSION['edenswagaura'])) {
    if (time() - ($_SESSION['admin_activite'] ?? time()) > 1800) {
        unset($_SESSION['edenswagaura'], $_SESSION['admin_activite']);
    } else {
        $_SESSION['admin_activite'] = time();
    }
}

// Échappe une valeur pour l'afficher en HTML (à utiliser à CHAQUE affichage)
function e($valeur)
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

// ---------- Administrateur ----------
function estConnecte()
{
    return !empty($_SESSION['edenswagaura']);
}

// Bloque la page si l'admin n'est pas connecté. Le exit est INDISPENSABLE :
// sans lui, PHP continue d'exécuter le reste du script malgré la redirection.
function exigerAdmin()
{
    if (!estConnecte()) {
        header("Location: ../login.php");
        exit;
    }
}

// ---------- Client ----------
function clientConnecte()
{
    return $_SESSION['client'] ?? null;
}

function clientId()
{
    return isset($_SESSION['client']['id']) ? (int) $_SESSION['client']['id'] : null;
}

// ---------- CSRF ----------
function csrfToken()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Champ caché à mettre dans chaque formulaire POST
function csrfChamp()
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

// À appeler au début du traitement de chaque POST
function verifierCsrf()
{
    $token = $_POST['csrf'] ?? '';
    $attendu = $_SESSION['csrf'] ?? '';
    // Un jeton vide est TOUJOURS refusé : sinon, une session neuve (sans jeton) accepterait
    // un formulaire forgé envoyé avec un jeton vide (hash_equals('', '') vaut true).
    if (!is_string($token) || $attendu === '' || strlen($token) !== 64 || !hash_equals($attendu, $token)) {
        http_response_code(403);
        if (veutJson()) {
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode(['ok' => false, 'message' => "Session expirée, recharge la page."]));
        }
        exit("Requête invalide (jeton CSRF manquant ou périmé). Retourne en arrière et recharge la page.");
    }
}

// La requête vient-elle de notre JavaScript (fetch) ?
function veutJson()
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

// ---------- Messages flash (affichés une seule fois, après une redirection) ----------
function flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function afficherFlash()
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $role = $f['type'] === 'danger' ? 'alert' : 'status';
        echo '<div class="flash flash--' . e($f['type']) . '" role="' . $role . '">' . e($f['message']) . '</div>';
    }
}

// ---------- Limitation des tentatives (connexion, suivi, mot de passe oublié…) ----------
// Comptées PAR ADRESSE IP en base de données : supprimer son cookie ne remet plus le compteur à zéro.
// 5 échecs en 15 minutes = blocage 15 minutes. Repli sur la session si la base est indisponible.
const TENTATIVES_MAX = 5;
const TENTATIVES_FENETRE = 900;

function ipClient()
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function tentativesBloquees($cle)
{
    if (function_exists('db')) {
        try {
            $req = db()->prepare("SELECT COUNT(*) FROM tentatives WHERE ip = ? AND cle = ? AND quand > DATE_SUB(NOW(), INTERVAL ? SECOND)");
            $req->execute([ipClient(), $cle, TENTATIVES_FENETRE]);
            return (int) $req->fetchColumn() >= TENTATIVES_MAX;
        } catch (PDOException $e) {
            error_log('Tentatives : ' . $e->getMessage());
        }
    }
    $t = $_SESSION['tentatives'][$cle] ?? ['n' => 0, 'depuis' => time()];
    return time() - $t['depuis'] <= TENTATIVES_FENETRE && $t['n'] >= TENTATIVES_MAX;
}

function noterEchec($cle)
{
    $t = $_SESSION['tentatives'][$cle] ?? ['n' => 0, 'depuis' => time()];
    if (time() - $t['depuis'] > TENTATIVES_FENETRE) {
        $t = ['n' => 0, 'depuis' => time()];
    }
    $t['n']++;
    $_SESSION['tentatives'][$cle] = $t;
    if (function_exists('db')) {
        try {
            db()->prepare("INSERT INTO tentatives (ip, cle) VALUES (?, ?)")->execute([ipClient(), $cle]);
            // Ménage : on ne garde pas l'historique au-delà d'une journée
            db()->prepare("DELETE FROM tentatives WHERE quand < DATE_SUB(NOW(), INTERVAL 1 DAY)")->execute();
        } catch (PDOException $e) {
            error_log('Tentatives : ' . $e->getMessage());
        }
    }
}

function reinitialiserTentatives($cle)
{
    unset($_SESSION['tentatives'][$cle]);
    if (function_exists('db')) {
        try {
            db()->prepare("DELETE FROM tentatives WHERE ip = ? AND cle = ?")->execute([ipClient(), $cle]);
        } catch (PDOException $e) {
            error_log('Tentatives : ' . $e->getMessage());
        }
    }
}

// Redirection interne uniquement (évite les redirections ouvertes vers un autre site)
function retourSur($cible, $defaut)
{
    $cible = (string) $cible;
    if ($cible === '' || !preg_match('~^[a-zA-Z0-9_\-./?=&%#]+$~', $cible) || str_starts_with($cible, '//') || str_contains($cible, '..')) {
        return $defaut;
    }
    return $cible;
}
