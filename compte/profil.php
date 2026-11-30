<?php
require_once __DIR__ . "/../config/boutique.php";

if (!clientConnecte()) {
    header("Location: " . url('compte/connexion.php?retour=compte/profil.php'));
    exit;
}

$profil = clientParId(clientId());
$v = [
    'prenom' => $profil->prenom, 'nom' => $profil->nom, 'telephone' => $profil->telephone,
    'adresse' => $profil->adresse, 'code_postal' => $profil->code_postal, 'ville' => $profil->ville, 'pays' => $profil->pays,
];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();

    if (($_POST['action'] ?? '') === 'motdepasse') {
        $actuel = (string) ($_POST['actuel'] ?? '');
        $nouveau = (string) ($_POST['nouveau'] ?? '');
        if (!password_verify($actuel, $profil->motdepasse)) {
            $erreurs['actuel'] = "Mot de passe actuel incorrect.";
        } elseif (mb_strlen($nouveau) < 8) {
            $erreurs['nouveau'] = "8 caractères minimum.";
        } else {
            db()->prepare("UPDATE clients SET motdepasse = ? WHERE id = ?")->execute([password_hash($nouveau, PASSWORD_DEFAULT), clientId()]);
            session_regenerate_id(true);
            flash('success', "Mot de passe modifié.");
            header("Location: " . url('compte/profil.php'));
            exit;
        }
    } else {
        foreach ($v as $k => $_) {
            $v[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        if ($v['prenom'] === '' || mb_strlen($v['prenom']) > 80) $erreurs['prenom'] = "Indique ton prénom.";
        if ($v['nom'] === '' || mb_strlen($v['nom']) > 80) $erreurs['nom'] = "Indique ton nom.";
        if ($v['telephone'] !== '' && !preg_match('/^[0-9 +().-]{6,25}$/', $v['telephone'])) $erreurs['telephone'] = "Numéro invalide.";
        if ($v['code_postal'] !== '' && !preg_match('/^[A-Za-z0-9 -]{3,10}$/', $v['code_postal'])) $erreurs['code_postal'] = "Code postal invalide.";
        if (!in_array($v['pays'], PAYS, true)) $erreurs['pays'] = "Pays non desservi.";
        if (mb_strlen($v['adresse']) > 255 || mb_strlen($v['ville']) > 100) $erreurs['adresse'] = "Adresse trop longue.";

        if (!$erreurs) {
            db()->prepare("UPDATE clients SET prenom = ?, nom = ?, telephone = ?, adresse = ?, code_postal = ?, ville = ?, pays = ? WHERE id = ?")
                ->execute([$v['prenom'], $v['nom'], $v['telephone'], $v['adresse'], $v['code_postal'], $v['ville'], $v['pays'], clientId()]);
            $_SESSION['client']['prenom'] = $v['prenom'];
            $_SESSION['client']['nom'] = $v['nom'];
            flash('success', "Informations enregistrées.");
            header("Location: " . url('compte/profil.php'));
            exit;
        }
    }
}

function champProfil($nom, $libelle, $valeur, $erreurs, $attrs = '')
{
    $err = $erreurs[$nom] ?? null;
    return '<div class="champ"><label for="' . $nom . '">' . e($libelle) . '</label>'
        . '<input id="' . $nom . '" name="' . $nom . '" value="' . e($valeur) . '" ' . $attrs
        . ($err ? ' aria-invalid="true" aria-describedby="err-' . $nom . '"' : '') . '>'
        . ($err ? '<p class="erreur" id="err-' . $nom . '">' . e($err) . '</p>' : '') . '</div>';
}

$titre = 'Mes informations';
$pageActive = 'compte';
$ongletCompte = 'profil';
require __DIR__ . "/../includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <h1>Mes informations</h1>
    <p><?= e($profil->email) ?> · client depuis le <?= e(dateFr($profil->created_at)) ?></p>
  </div>
</div>

<div class="conteneur compte">
  <?php require __DIR__ . "/_nav.php"; ?>

  <div style="max-width:640px">
    <form class="bloc" method="post" novalidate>
      <?= csrfChamp() ?>
      <h2 class="titre-m" style="margin-bottom:1.25rem">Coordonnées et adresse</h2>
      <div class="champs-2">
        <?= champProfil('prenom', 'Prénom', $v['prenom'], $erreurs, 'autocomplete="given-name" required') ?>
        <?= champProfil('nom', 'Nom', $v['nom'], $erreurs, 'autocomplete="family-name" required') ?>
      </div>
      <?= champProfil('telephone', 'Téléphone', $v['telephone'], $erreurs, 'type="tel" autocomplete="tel"') ?>
      <?= champProfil('adresse', 'Adresse', $v['adresse'], $erreurs, 'autocomplete="street-address"') ?>
      <div class="champs-3">
        <?= champProfil('code_postal', 'Code postal', $v['code_postal'], $erreurs, 'autocomplete="postal-code"') ?>
        <?= champProfil('ville', 'Ville', $v['ville'], $erreurs, 'autocomplete="address-level2"') ?>
      </div>
      <div class="champ">
        <label for="pays">Pays</label>
        <select id="pays" name="pays" autocomplete="country-name">
          <?php foreach (PAYS as $pays): ?><option<?= $v['pays'] === $pays ? ' selected' : '' ?>><?= e($pays) ?></option><?php endforeach; ?>
        </select>
      </div>
      <button class="btn" type="submit">Enregistrer</button>
    </form>

    <form class="bloc" method="post" novalidate>
      <?= csrfChamp() ?>
      <input type="hidden" name="action" value="motdepasse">
      <h2 class="titre-m" style="margin-bottom:1.25rem">Mot de passe</h2>
      <?= champProfil('actuel', 'Mot de passe actuel', '', $erreurs, 'type="password" autocomplete="current-password" required') ?>
      <?= champProfil('nouveau', 'Nouveau mot de passe (8 caractères minimum)', '', $erreurs, 'type="password" autocomplete="new-password" minlength="8" required') ?>
      <button class="btn btn--contour" type="submit">Changer le mot de passe</button>
    </form>
  </div>
</div>

<?php require __DIR__ . "/../includes/footer.php"; ?>
