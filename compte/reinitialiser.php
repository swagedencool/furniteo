<?php
require_once __DIR__ . "/../config/boutique.php";

$jeton = (string) ($_GET['jeton'] ?? $_POST['jeton'] ?? '');
$valide = $jeton !== '' && reinitialisationValide($jeton);
$erreur = '';

if ($valide && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $mdp = (string) ($_POST['motdepasse'] ?? '');
    if (mb_strlen($mdp) < 8) {
        $erreur = "8 caractères minimum.";
    } elseif ($mdp !== (string) ($_POST['confirmation'] ?? '')) {
        $erreur = "Les deux mots de passe ne sont pas identiques.";
    } elseif (appliquerReinitialisation($jeton, $mdp)) {
        flash('success', "Mot de passe modifié. Tu peux te connecter.");
        header("Location: " . url('compte/connexion.php'));
        exit;
    } else {
        $valide = false;
    }
}

$titre = 'Nouveau mot de passe';
$pageActive = 'compte';
$sansNewsletter = true;
require __DIR__ . "/../includes/header.php";
?>
<div class="auth">
  <div class="auth__img"><img src="<?= e(url('assets/img/pebble-chair.jpg')) ?>" alt="" width="1264" height="848"></div>
  <div class="auth__form">
    <h1>Nouveau mot de passe</h1>
    <?php if (!$valide): ?>
      <div class="flash flash--danger" role="alert">Ce lien n'est plus valide (expiré ou déjà utilisé).</div>
      <a class="btn" href="<?= e(url('compte/mot-de-passe-oublie.php')) ?>">Demander un nouveau lien</a>
    <?php else: ?>
      <p>Choisis un nouveau mot de passe pour ton compte.</p>
      <?php if ($erreur): ?><div class="flash flash--danger" role="alert"><?= e($erreur) ?></div><?php endif; ?>
      <form method="post" novalidate>
        <?= csrfChamp() ?>
        <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
        <div class="champ"><label for="motdepasse">Nouveau mot de passe</label><input id="motdepasse" name="motdepasse" type="password" autocomplete="new-password" minlength="8" required aria-describedby="aide-mdp"><p class="aide" id="aide-mdp">8 caractères minimum.</p></div>
        <div class="champ"><label for="confirmation">Confirmer le mot de passe</label><input id="confirmation" name="confirmation" type="password" autocomplete="new-password" required></div>
        <button class="btn btn--plein" type="submit">Enregistrer</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . "/../includes/footer.php"; ?>
