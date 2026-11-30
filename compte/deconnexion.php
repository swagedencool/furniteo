<?php
require_once __DIR__ . "/../config/boutique.php";

// Déconnexion uniquement via POST + jeton CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && clientConnecte()) {
    verifierCsrf();
    fermerSessionClient();
    flash('info', "Tu es déconnecté·e. À bientôt !");
}
header("Location: " . url());
exit;
