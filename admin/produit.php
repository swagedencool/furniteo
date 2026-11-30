<?php
// Création et modification d'un produit (image par URL/chemin ou par téléversement).
require_once __DIR__ . "/../config/commandes.php";
exigerAdmin();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$existant = $id ? produitAdmin($id) : null;
if ($id && !$existant) {
    flash('warning', "Produit introuvable.");
    header("Location: produits.php");
    exit;
}

$categoriesListe = categories();
$collectionsListe = collections();
$d = $existant ? (array) $existant : [
    'image' => '', 'nom' => '', 'slug' => '', 'prix' => '', 'description' => '', 'categorie_id' => $categoriesListe[0]->id ?? null,
    'reference' => '', 'sous_titre' => '', 'badge' => '', 'matiere' => '', 'dimensions' => '', 'stock' => 10, 'en_vedette' => 0, 'actif' => 1,
    'collection_id' => null, 'designer' => 'Studio furniteo', 'delai_jours' => 7,
];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();

    // On stocke les valeurs BRUTES (trim seulement). L'échappement se fait à l'affichage avec e().
    foreach (['image', 'nom', 'slug', 'description', 'reference', 'sous_titre', 'badge', 'matiere', 'dimensions', 'designer'] as $c) {
        $d[$c] = trim((string) ($_POST[$c] ?? ''));
    }
    $d['prix'] = str_replace([',', ' '], ['.', ''], trim((string) ($_POST['prix'] ?? '')));   // accepte 19,99
    $d['stock'] = trim((string) ($_POST['stock'] ?? ''));
    $d['categorie_id'] = filter_var($_POST['categorie_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
    $d['collection_id'] = filter_var($_POST['collection_id'] ?? '', FILTER_VALIDATE_INT) ?: null;
    $d['delai_jours'] = filter_var($_POST['delai_jours'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]);
    if ($d['delai_jours'] === false) $erreurs['delai_jours'] = "Entre 1 et 120 jours ouvrés.";
    if ($d['designer'] === '') $d['designer'] = 'Studio furniteo';
    if (mb_strlen($d['designer']) > 80) $erreurs['designer'] = "80 caractères maximum.";
    $d['en_vedette'] = empty($_POST['en_vedette']) ? 0 : 1;
    $d['actif'] = empty($_POST['actif']) ? 0 : 1;
    $d['slug'] = slugifier($d['slug'] !== '' ? $d['slug'] : $d['nom']);

    if ($d['nom'] === '' || mb_strlen($d['nom']) > 120) $erreurs['nom'] = "Nom obligatoire (120 caractères max).";
    if (!is_numeric($d['prix']) || $d['prix'] < 0 || $d['prix'] > 1000000) $erreurs['prix'] = "Le prix doit être un nombre positif.";
    if (filter_var($d['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]) === false) $erreurs['stock'] = "Le stock doit être un entier positif.";
    if ($d['description'] === '') $erreurs['description'] = "La description est obligatoire.";
    if ($d['categorie_id'] && !in_array($d['categorie_id'], array_map(fn($c) => (int) $c->id, $categoriesListe), true)) $erreurs['categorie_id'] = "Catégorie inconnue.";
    if (!slugLibre($d['slug'], $id)) $erreurs['slug'] = "Cette adresse est déjà utilisée par un autre produit.";
    foreach (['reference' => 20, 'sous_titre' => 160, 'badge' => 40, 'matiere' => 120, 'dimensions' => 120] as $c => $max) {
        if (mb_strlen($d[$c]) > $max) $erreurs[$c] = "$max caractères maximum.";
    }

    // Téléversement : on vérifie le vrai type du fichier (pas l'extension envoyée par le navigateur)
    $fichier = $_FILES['fichier'] ?? null;
    $nouvelleImage = null;
    if ($fichier && $fichier['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            $erreurs['fichier'] = "Le téléversement a échoué (fichier trop lourd ?).";
        } elseif ($fichier['size'] > 5 * 1024 * 1024) {
            $erreurs['fichier'] = "5 Mo maximum.";
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
            if (!isset($types[$mime]) || !getimagesize($fichier['tmp_name'])) {
                $erreurs['fichier'] = "Formats acceptés : JPG, PNG ou WebP.";
            } else {
                $nouvelleImage = 'uploads/' . $d['slug'] . '-' . bin2hex(random_bytes(4)) . '.' . $types[$mime];
            }
        }
    }
    if (!$nouvelleImage && $d['image'] === '') {
        $erreurs['image'] = "Ajoute une image (fichier ou URL).";
    } elseif (!$nouvelleImage && !preg_match('#^(https?://|assets/|uploads/)#i', $d['image'])) {
        $erreurs['image'] = "L'URL doit commencer par http(s)://, ou être un chemin assets/… ou uploads/…";
    }

    if (!$erreurs) {
        try {
            if ($nouvelleImage) {
                if (!move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../' . $nouvelleImage)) {
                    throw new ErreurBoutique("Impossible d'enregistrer l'image.");
                }
                $d['image'] = $nouvelleImage;
            }
            if ($existant) {
                modifierProduit($id, $d);
                flash('success', "Produit « {$d['nom']} » mis à jour.");
            } else {
                $id = ajouterProduit($d);
                flash('success', "Produit « {$d['nom']} » ajouté.");
            }
            // Post/Redirect/Get : évite le doublon si on rafraîchit la page
            header("Location: produits.php");
            exit;
        } catch (ErreurBoutique | PDOException $ex) {
            error_log("Produit admin : " . $ex->getMessage());
            $erreurs['general'] = "Erreur lors de l'enregistrement du produit.";
        }
    }
}

function champAdmin($nom, $libelle, $valeur, $erreurs, $attrs = '', $aide = '')
{
    $err = $erreurs[$nom] ?? null;
    $decrit = trim(($aide ? "aide-$nom " : '') . ($err ? "err-$nom" : ''));
    return '<div class="champ"><label for="' . $nom . '">' . e($libelle) . '</label>'
        . '<input id="' . $nom . '" name="' . $nom . '" value="' . e($valeur) . '" ' . $attrs
        . ($err ? ' aria-invalid="true"' : '') . ($decrit ? ' aria-describedby="' . $decrit . '"' : '') . '>'
        . ($aide ? '<p class="aide" id="aide-' . $nom . '">' . e($aide) . '</p>' : '')
        . ($err ? '<p class="erreur" id="err-' . $nom . '">' . e($err) . '</p>' : '') . '</div>';
}

$titre = $existant ? 'Modifier ' . $existant->nom : 'Nouveau produit';
$pageActive = 'produits';
require __DIR__ . "/_nav.php";
?>
<div class="admin__titre">
  <h1 class="titre-l"><?= e($existant ? 'Modifier « ' . $existant->nom . ' »' : 'Nouveau produit') ?></h1>
  <a class="lien-fleche" href="produits.php"><?= icone('fleche-gauche', 14) ?> Retour aux produits</a>
</div>

<?php if (isset($erreurs['general'])): ?>
  <div class="flash flash--danger" role="alert"><?= e($erreurs['general']) ?></div>
<?php elseif ($erreurs): ?>
  <div class="flash flash--danger" role="alert">Corrige les <?= count($erreurs) ?> champ(s) signalé(s).</div>
<?php endif; ?>

<form class="admin__form" method="post" enctype="multipart/form-data" novalidate data-une-fois>
  <?= csrfChamp() ?>
  <div class="admin__carte">
    <h2 class="titre-m">Informations</h2>
    <?= champAdmin('nom', 'Nom du produit', $d['nom'], $erreurs, 'maxlength="120" required') ?>
    <?= champAdmin('sous_titre', 'Sous-titre (finition, coloris…)', $d['sous_titre'], $erreurs, 'maxlength="160"') ?>
    <div class="champ">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="5" required<?= isset($erreurs['description']) ? ' aria-invalid="true" aria-describedby="err-description"' : '' ?>><?= e($d['description']) ?></textarea>
      <?php if (isset($erreurs['description'])): ?><p class="erreur" id="err-description"><?= e($erreurs['description']) ?></p><?php endif; ?>
    </div>
    <div class="champs-2">
      <?= champAdmin('matiere', 'Matières', $d['matiere'], $erreurs, 'maxlength="120"') ?>
      <?= champAdmin('dimensions', 'Dimensions', $d['dimensions'], $erreurs, 'maxlength="120" placeholder="L 200 × P 90 × H 75 cm"') ?>
    </div>
  </div>

  <div>
    <div class="admin__carte">
      <h2 class="titre-m">Vente</h2>
      <div class="champs-2">
        <?= champAdmin('prix', 'Prix (€)', $d['prix'], $erreurs, 'inputmode="decimal" required') ?>
        <?= champAdmin('stock', 'Stock', $d['stock'], $erreurs, 'type="number" min="0" step="1" required') ?>
      </div>
      <div class="champ">
        <label for="categorie_id">Catégorie</label>
        <select id="categorie_id" name="categorie_id">
          <?php foreach ($categoriesListe as $c): ?><option value="<?= (int) $c->id ?>"<?= (int) $d['categorie_id'] === (int) $c->id ? ' selected' : '' ?>><?= e($c->nom) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="champs-2">
        <?= champAdmin('reference', 'Référence', $d['reference'], $erreurs, 'maxlength="20" placeholder="VLR 000"') ?>
        <?= champAdmin('badge', 'Badge', $d['badge'], $erreurs, 'maxlength="40" placeholder="Nouveau, Édition de 40…"') ?>
      </div>
      <div class="champ">
        <label for="collection_id">Collection</label>
        <select id="collection_id" name="collection_id">
          <option value="">Aucune</option>
          <?php foreach ($collectionsListe as $c): ?><option value="<?= (int) $c->id ?>"<?= (int) $d['collection_id'] === (int) $c->id ? ' selected' : '' ?>><?= e($c->nom) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="champs-2">
        <?= champAdmin('designer', 'Designer', $d['designer'], $erreurs, 'maxlength="80"') ?>
        <?= champAdmin('delai_jours', 'Délai de livraison (jours ouvrés)', $d['delai_jours'], $erreurs, 'type="number" min="1" max="120"') ?>
      </div>
      <?= champAdmin('slug', 'Adresse de la page', $d['slug'], $erreurs, 'maxlength="140"', 'Laisser vide pour la générer depuis le nom.') ?>
      <label class="case-admin"><input type="checkbox" name="actif" value="1"<?= $d['actif'] ? ' checked' : '' ?>> En ligne (visible sur le site)</label>
      <label class="case-admin"><input type="checkbox" name="en_vedette" value="1"<?= $d['en_vedette'] ? ' checked' : '' ?>> Mettre en avant (nouveautés de l'accueil)</label>
    </div>

    <div class="admin__carte">
      <h2 class="titre-m">Image</h2>
      <?php if ($d['image'] !== ''): ?>
        <img class="admin__apercu" src="<?= e(img($d['image'])) ?>" alt="Image actuelle" width="240" height="300">
      <?php endif; ?>
      <div class="champ">
        <label for="fichier">Téléverser une image</label>
        <input id="fichier" name="fichier" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="aide-fichier<?= isset($erreurs['fichier']) ? ' err-fichier' : '' ?>">
        <p class="aide" id="aide-fichier">JPG, PNG ou WebP, 5 Mo max. Remplace l'URL ci-dessous.</p>
        <?php if (isset($erreurs['fichier'])): ?><p class="erreur" id="err-fichier"><?= e($erreurs['fichier']) ?></p><?php endif; ?>
      </div>
      <?= champAdmin('image', 'ou URL / chemin de l\'image', $d['image'], $erreurs, 'maxlength="500"') ?>
    </div>

    <button type="submit" class="btn btn--plein"><?= $existant ? 'Enregistrer les modifications' : 'Ajouter le produit' ?></button>
  </div>
</form>

</main>
</body>
</html>
