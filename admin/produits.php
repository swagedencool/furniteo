<?php
require_once __DIR__ . "/../config/commandes.php";
exigerAdmin();

// ---------- Suppression (POST + CSRF + confirmation côté client) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $id = filter_var($_POST['idproduit'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($id === false) {
        flash('danger', "Identifiant invalide.");
    } else {
        try {
            $p = produitAdmin($id);
            if ($p && supprimer($id) > 0) {
                // Supprime aussi l'image téléversée (jamais les images fournies avec le site)
                if (str_starts_with($p->image, 'uploads/') && is_file(__DIR__ . '/../' . $p->image)) {
                    @unlink(__DIR__ . '/../' . $p->image);
                }
                flash('success', "Produit « {$p->nom} » supprimé. Les commandes passées en gardent une copie.");
            } else {
                flash('warning', "Aucun produit avec l'identifiant $id.");
            }
        } catch (PDOException $ex) {
            error_log("Suppression produit : " . $ex->getMessage());
            flash('danger', "Erreur lors de la suppression.");
        }
    }
    header("Location: produits.php");
    exit;
}

$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
$produits = afficher($q);

$titre = 'Produits';
$pageActive = 'produits';
require __DIR__ . "/_nav.php";
?>
<div class="admin__titre">
  <h1 class="titre-l">Produits</h1>
  <a class="btn" href="produit.php"><?= icone('plus', 16) ?> Nouveau produit</a>
</div>

<form class="admin__recherche" method="get" role="search">
  <label class="sr" for="q">Rechercher un produit</label>
  <input class="input" id="q" name="q" type="search" placeholder="Nom ou référence…" value="<?= e($q) ?>">
  <button class="btn btn--contour btn--petit" type="submit">Rechercher</button>
  <?php if ($q !== ''): ?><a class="lien-discret" href="produits.php">Effacer</a><?php endif; ?>
</form>

<?php if (!$produits): ?>
  <div class="vide"><h2><?= $q !== '' ? 'Aucun produit pour « ' . e($q) . ' ».' : 'Aucun produit pour le moment.' ?></h2><a class="btn" href="produit.php">Ajouter un produit</a></div>
<?php else: ?>
  <div class="tableau-defile admin__carte">
    <table class="tableau">
      <caption class="sr">Liste des produits</caption>
      <thead><tr><th scope="col">Produit</th><th scope="col">Catégorie</th><th scope="col" class="num">Prix</th><th scope="col" class="num">Stock</th><th scope="col">État</th><th scope="col"><span class="sr">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($produits as $p): ?>
          <tr>
            <td>
              <div class="admin__produit">
                <img src="<?= e(img($p->image)) ?>" alt="" width="48" height="60" loading="lazy" decoding="async">
                <div><a href="produit.php?id=<?= (int) $p->id ?>"><?= e($p->nom) ?></a><small><?= e($p->reference ?: 'n°' . $p->id) ?></small></div>
              </div>
            </td>
            <td><?= e($p->categorie_nom ?? '—') ?></td>
            <td class="num"><?= e(prix($p->prix)) ?></td>
            <td class="num"><?= $p->stock <= 0 ? '<span class="statut statut--annulee">0</span>' : (int) $p->stock ?></td>
            <td><?= $p->actif ? 'En ligne' : '<span class="texte-doux">Masqué</span>' ?><?= $p->en_vedette ? ' · <span class="texte-doux">Vedette</span>' : '' ?></td>
            <td class="num admin__actions">
              <a class="lien-discret" href="produit.php?id=<?= (int) $p->id ?>">Modifier<span class="sr"> <?= e($p->nom) ?></span></a>
              <?php if ($p->actif): ?><a class="lien-discret" href="<?= e(urlProduit($p)) ?>" target="_blank" rel="noopener">Voir<span class="sr"> <?= e($p->nom) ?> sur le site</span></a><?php endif; ?>
              <form method="post" data-confirm="<?= e('Supprimer définitivement « ' . $p->nom . ' » ?') ?>">
                <?= csrfChamp() ?>
                <input type="hidden" name="idproduit" value="<?= (int) $p->id ?>">
                <button type="submit" class="lien-discret admin__danger">Supprimer<span class="sr"> <?= e($p->nom) ?></span></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

</main>
</body>
</html>
