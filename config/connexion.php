<?php
// Connexion à la base avec un utilisateur DÉDIÉ au site (jamais root).
// Les identifiants sont dans config/identifiants.php (non versionné, accès web interdit).
// Modèle : config/identifiants.exemple.php

$fichierIdentifiants = __DIR__ . "/identifiants.php";
if (!is_file($fichierIdentifiants)) {
    error_log("Connexion BDD : config/identifiants.php manquant (copier identifiants.exemple.php).");
    die("Erreur de connexion à la base de données.");
}
$bdd = require $fichierIdentifiants;

if (($bdd['utilisateur'] ?? '') === 'root') {
    error_log("Connexion BDD : refus d'utiliser le compte root pour le site.");
    die("Erreur de connexion à la base de données.");
}

try {
    $access = new PDO(
        "mysql:host={$bdd['hote']};dbname={$bdd['base']};charset=utf8mb4",
        $bdd['utilisateur'],
        $bdd['motdepasse'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Vraies requêtes préparées côté MySQL (plus sûr)
            PDO::ATTR_EMULATE_PREPARES => false,
            // Connexion réutilisée d'une page à l'autre au lieu d'en ouvrir une neuve à chaque visite :
            // sous forte affluence, évite d'épuiser les ports réseau et accélère chaque page.
            PDO::ATTR_PERSISTENT => true,
        ]
    );
} catch (PDOException $e) {
    // On log le détail côté serveur, on n'affiche rien de sensible au visiteur
    error_log("Connexion BDD : " . $e->getMessage());
    die("Erreur de connexion à la base de données.");
} finally {
    unset($bdd);   // le mot de passe ne reste pas en mémoire globale
}
