<?php
require_once __DIR__ . "/../config/boutique.php";

$retour = retourSur($_GET['retour'] ?? $_POST['retour'] ?? '', 'compte/');
if (clientConnecte()) {
    header("Location: " . url($retour));
    exit;
}

$v = ['prenom' => '', 'nom' => '', 'email' => trim((string) ($_GET['email'] ?? ''))];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    foreach ($v as $k => $_) {
        $v[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $motdepasse = (string) ($_POST['motdepasse'] ?? '');

    if ($v['prenom'] === '' || mb_strlen($v['prenom']) > 80) $erreurs['prenom'] = "Indique ton prénom.";
    if ($v['nom'] === '' || mb_strlen($v['nom']) > 80) $erreurs['nom'] = "Indique ton nom.";
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['email']) > 190) $erreurs['email'] = "Saisis une adresse e-mail valide.";
    if (mb_strlen($motdepasse) < 8) $erreurs['motdepasse'] = "8 caractères minimum.";

    if (!$erreurs) {
        $email = mb_strtolower($v['email']);
        if (clientParEmail($email)) {
            $erreurs['email'] = "Un compte existe déjà avec cette adresse. Connecte-toi plutôt.";
        } else {
            try {
                $id = creerClient($v['prenom'], $v['nom'], $email, $motdepasse);
                ouvrirSessionClient(clientParId($id));
                flash('success', "Bienvenue {$v['prenom']} ! Ton compte est créé.");
                header("Location: " . url($retour));
                exit;
            } catch (PDOException $ex) {
                error_log("Inscription : " . $ex->getMessage());
                $erreurs['general'] = "La création du compte a échoué, réessaie dans un instant.";
            }
        }
    }
}

function champCompte($nom, $libelle, $valeur, $erreurs, $attrs)
{
    $err = $erreurs[$nom] ?? null;
    return '<div class="champ"><label for="' . $nom . '">' . e($libelle) . '</label>'
        . '<input id="' . $nom . '" name="' . $nom . '" value="' . e($valeur) . '" ' . $attrs
        . ($err ? ' aria-invalid="true" aria-describedby="err-' . $nom . '"' : '') . '>'
        . ($err ? '<p class="erreur" id="err-' . $nom . '">' . e($err) . '</p>' : '') . '</div>';
}

$titre = 'Créer un compte';
$pageActive = 'compte';
require __DIR__ . "/../includes/header.php";
?>

<div class="auth">
  <div class="auth__img"><img src="<?= e(url('assets/img/serein-living.jpg')) ?>" alt="" width="1024" height="1024"></div>
  <div class="auth__form">
    <h1>Créer un compte</h1>
    <p>Suis tes commandes, garde tes favoris et laisse des avis.</p>

    <?php if (isset($erreurs['general'])): ?>
      <div class="flash flash--danger" role="alert"><?= e($erreurs['general']) ?></div>
    <?php elseif ($erreurs): ?>
      <div class="flash flash--danger" role="alert">Corrige les champs signalés ci-dessous.</div>
    <?php endif; ?>

    <form method="post" novalidate data-une-fois>
      <?= csrfChamp() ?>
      <input type="hidden" name="retour" value="<?= e($retour) ?>">
      <div class="champs-2">
        <?= champCompte('prenom', 'Prénom', $v['prenom'], $erreurs, 'autocomplete="given-name" required') ?>
        <?= champCompte('nom', 'Nom', $v['nom'], $erreurs, 'autocomplete="family-name" required') ?>
      </div>
      <?= champCompte('email', 'Adresse e-mail', $v['email'], $erreurs, 'type="email" autocomplete="email" required') ?>
      <div class="champ">
        <label for="motdepasse">Mot de passe</label>
        <input id="motdepasse" name="motdepasse" type="password" autocomplete="new-password" minlength="8" required aria-describedby="aide-mdp<?= isset($erreurs['motdepasse']) ? ' err-motdepasse' : '' ?>"<?= isset($erreurs['motdepasse']) ? ' aria-invalid="true"' : '' ?>>
        <p class="aide" id="aide-mdp">8 caractères minimum.</p>
        <?php if (isset($erreurs['motdepasse'])): ?><p class="erreur" id="err-motdepasse"><?= e($erreurs['motdepasse']) ?></p><?php endif; ?>
      </div>
      <button class="btn btn--plein" type="submit">Créer mon compte</button>
    </form>
    <p class="auth__bas">Déjà un compte ? <a href="<?= e(url('compte/connexion.php?retour=' . rawurlencode($retour))) ?>">Se connecter</a></p>
  </div>
</div>

<?php $sansNewsletter = true; require __DIR__ . "/../includes/footer.php"; ?>
