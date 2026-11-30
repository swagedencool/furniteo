<?php
// Connexion à l'administration (les clients se connectent via compte/connexion.php).
require_once "config/commandes.php";

// Déjà connecté : inutile de revoir le formulaire
if (estConnecte()) {
    header("Location: admin/");
    exit;
}

$erreur = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();

    $email = trim($_POST['email'] ?? '');
    // PAS de htmlspecialchars sur un mot de passe : ça modifierait sa valeur.
    // La requête est préparée, donc il n'y a aucun risque d'injection SQL.
    $motdepasse = $_POST['motdepasse'] ?? '';

    if (tentativesBloquees('admin')) {
        $erreur = "Trop de tentatives. Réessaie dans 15 minutes.";
    } elseif ($email === '' || $motdepasse === '') {
        $erreur = "Merci de remplir tous les champs.";
    } else {
        try {
            $admin = getAdmin($email, $motdepasse);
        } catch (PDOException $ex) {
            error_log("Login : " . $ex->getMessage());
            $admin = false;
        }

        if ($admin) {
            reinitialiserTentatives('admin');
            // Nouvel identifiant de session après connexion : empêche la fixation de session
            session_regenerate_id(true);
            $_SESSION['edenswagaura'] = $admin;
            header("Location: admin/");
            exit;
        }
        noterEchec('admin');
        $erreur = "Compte admin non reconnu";
    }
}

$titre = 'Administration';
require __DIR__ . "/includes/header.php";
?>

<div class="auth">
  <div class="auth__img"><img src="<?= e(url('assets/img/atelier.jpg')) ?>" alt="" width="848" height="1264"></div>
  <div class="auth__form">
    <p class="surtitre surtitre--rouille" style="margin-bottom:1rem">Espace réservé</p>
    <h1>Administration</h1>
    <p>Connexion réservée à l'équipe. Client ? <a href="<?= e(url('compte/connexion.php')) ?>">Connecte-toi ici</a>.</p>

    <?php if ($erreur !== ""): ?>
      <div class="flash flash--danger" role="alert"><?= e($erreur) ?></div>
    <?php endif; ?>

    <form method="post" novalidate data-une-fois>
      <?= csrfChamp() ?>
      <div class="champ">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="champ">
        <label for="motdepasse">Mot de passe</label>
        <input type="password" id="motdepasse" name="motdepasse" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn btn--plein">Se connecter</button>
    </form>
  </div>
</div>

<?php $sansNewsletter = true; require __DIR__ . "/includes/footer.php"; ?>
