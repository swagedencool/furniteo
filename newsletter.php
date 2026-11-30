<?php
require_once __DIR__ . "/config/boutique.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . url());
    exit;
}
verifierCsrf();

$email = trim((string) ($_POST['email'] ?? ''));
// Message affiché sous le formulaire de la newsletter (pied de page), pas en haut de page
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $_SESSION['newsletter'] = ['danger', "Cette adresse e-mail n'est pas valide."];
} elseif (tentativesBloquees('newsletter')) {
    // Anti-robot : 5 inscriptions maximum par adresse IP toutes les 15 minutes
    $_SESSION['newsletter'] = ['danger', "Trop d'inscriptions depuis ta connexion. Réessaie dans 15 minutes."];
} else {
    noterEchec('newsletter');
    try {
        $_SESSION['newsletter'] = ['success', inscrireNewsletter(mb_strtolower($email))
            ? "Merci ! Tu recevras nos prochaines lettres."
            : "Cette adresse est déjà inscrite."];
    } catch (PDOException $ex) {
        error_log("Newsletter : " . $ex->getMessage());
        $_SESSION['newsletter'] = ['danger', "L'inscription a échoué, réessaie dans un instant."];
    }
}

$retour = retourSur($_POST['retour'] ?? '', '');
header("Location: " . url($retour) . '#newsletter-titre');
exit;
