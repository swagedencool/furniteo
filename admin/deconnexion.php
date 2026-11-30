<?php

require_once __DIR__ . "/../config/auth.php";

// Déconnexion uniquement via POST + jeton CSRF (sinon une simple image <img src=".../deconnexion.php">
// sur un autre site pourrait déconnecter l'admin).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && estConnecte()) {
    verifierCsrf();

    $_SESSION = [];

    // On supprime aussi le cookie de session côté navigateur
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();

    header("Location: ../");
    exit;
}

header("Location: ../login.php");
exit;
