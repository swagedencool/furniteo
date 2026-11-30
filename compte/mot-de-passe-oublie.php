<?php
require_once __DIR__ . "/../config/boutique.php";

$lienTest = null;
$envoye = false;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    if (tentativesBloquees('reinit')) {
        flash('danger', "Trop de demandes. Réessaie dans 15 minutes.");
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        noterEchec('reinit');   // compte chaque demande, réussie ou non
        $token = creerReinitialisation($email);
        // Projet de test : pas d'envoi d'e-mail, le lien est affiché à l'écran.
        if ($token) {
            $lienTest = url('compte/reinitialiser.php?jeton=' . $token);
        }
        $envoye = true;
    } else {
        flash('danger', "Saisis une adresse e-mail valide.");
    }
}

$titre = 'Mot de passe oublié';
$pageActive = 'compte';
$sansNewsletter = true;
require __DIR__ . "/../includes/header.php";
?>
<div class="auth">
  <div class="auth__img"><img src="<?= e(url('assets/img/pebble-chair.jpg')) ?>" alt="" width="1264" height="848"></div>
  <div class="auth__form">
    <h1>Mot de passe oublié</h1>
    <?php if ($envoye): ?>
      <p role="status">Si un compte existe pour <strong><?= e($email) ?></strong>, un lien de réinitialisation valable 1 heure vient d'être envoyé.</p>
      <?php if ($lienTest): ?>
        <div class="avertissement-paiement" style="margin-top:1.5rem">
          <span aria-hidden="true">ⓘ</span>
          <p><strong>Mode test, aucun e-mail envoyé.</strong> Voici le lien qui aurait été envoyé :<br><a href="<?= e($lienTest) ?>">Réinitialiser mon mot de passe</a></p>
        </div>
      <?php endif; ?>
      <p class="auth__bas"><a href="<?= e(url('compte/connexion.php')) ?>">Retour à la connexion</a></p>
    <?php else: ?>
      <p>Indique l'e-mail de ton compte : nous t'enverrons un lien pour choisir un nouveau mot de passe.</p>
      <form method="post" novalidate data-une-fois>
        <?= csrfChamp() ?>
        <div class="champ"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>"></div>
        <button class="btn btn--plein" type="submit">Recevoir le lien</button>
      </form>
      <p class="auth__bas"><a href="<?= e(url('compte/connexion.php')) ?>">Retour à la connexion</a></p>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . "/../includes/footer.php"; ?>
