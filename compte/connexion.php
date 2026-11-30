<?php
require_once __DIR__ . "/../config/boutique.php";

$retour = retourSur($_GET['retour'] ?? $_POST['retour'] ?? '', 'compte/');
if (clientConnecte()) {
    header("Location: " . url($retour));
    exit;
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $motdepasse = (string) ($_POST['motdepasse'] ?? '');

    if (tentativesBloquees('client')) {
        $erreur = "Trop de tentatives. Patiente 15 minutes avant de réessayer.";
    } elseif ($email === '' || $motdepasse === '') {
        $erreur = "Saisis ton e-mail et ton mot de passe.";
    } else {
        $client = clientParEmail($email);
        if ($client && password_verify($motdepasse, $client->motdepasse)) {
            reinitialiserTentatives('client');
            ouvrirSessionClient($client);
            flash('success', "Bonjour {$client->prenom}, tu es connecté·e.");
            header("Location: " . url($retour));
            exit;
        }
        noterEchec('client');
        $erreur = "E-mail ou mot de passe incorrect.";
    }
}

$titre = 'Connexion';
$pageActive = 'compte';
require __DIR__ . "/../includes/header.php";
?>

<div class="auth">
  <div class="auth__img"><img src="<?= e(url('assets/img/pebble-chair.jpg')) ?>" alt="" width="1264" height="848"></div>
  <div class="auth__form">
    <h1>Connexion</h1>
    <p>Retrouve tes commandes, tes favoris et ton panier sur tous tes appareils.</p>

    <?php if ($erreur !== ''): ?>
      <div class="flash flash--danger" role="alert"><?= e($erreur) ?></div>
    <?php endif; ?>

    <form method="post" novalidate data-une-fois>
      <?= csrfChamp() ?>
      <input type="hidden" name="retour" value="<?= e($retour) ?>">
      <div class="champ">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
      </div>
      <div class="champ">
        <label for="motdepasse">Mot de passe</label>
        <input id="motdepasse" name="motdepasse" type="password" autocomplete="current-password" required>
        <a class="texte-petit" href="<?= e(url('compte/mot-de-passe-oublie.php')) ?>" style="justify-self:end">Mot de passe oublié ?</a>
      </div>
      <button class="btn btn--plein" type="submit">Se connecter</button>
    </form>
    <p class="auth__bas">Pas encore de compte ? <a href="<?= e(url('compte/inscription.php?retour=' . rawurlencode($retour))) ?>">Créer un compte</a></p>
  </div>
</div>

<?php $sansNewsletter = true; require __DIR__ . "/../includes/footer.php"; ?>
