<?php
// Carte produit réutilisable. Variables attendues : $p (produit), optionnel $chargementDiffere (bool).
$favori = estFavori($p->id);
$epuise = $p->stock <= 0;
?>
<article class="carte">
  <div class="carte__media">
    <a href="<?= e(urlProduit($p)) ?>" tabindex="-1" aria-hidden="true">
      <img src="<?= e(img($p->image)) ?>" alt="" width="600" height="800" loading="<?= ($chargementDiffere ?? true) ? 'lazy' : 'eager' ?>" decoding="async">
    </a>
    <?php if ($epuise): ?>
      <span class="badge badge--sombre">Épuisé</span>
    <?php elseif ($p->badge !== ''): ?>
      <span class="badge"><?= e($p->badge) ?></span>
    <?php endif; ?>
    <form class="carte__favori" action="<?= e(url('actions/favori.php')) ?>" method="post" data-favori>
      <?= csrfChamp() ?>
      <input type="hidden" name="produit_id" value="<?= (int) $p->id ?>">
      <input type="hidden" name="retour" value="<?= e(pageCourante()) ?>">
      <button class="icone-btn" type="submit" aria-pressed="<?= $favori ? 'true' : 'false' ?>">
        <span class="si-off"><?= icone('favori', 18) ?></span><span class="si-on"><?= icone('favori-plein', 18) ?></span>
        <span class="sr">Ajouter « <?= e($p->nom) ?> » aux favoris</span>
      </button>
    </form>
    <?php if (!$epuise): ?>
      <form class="carte__ajout" action="<?= e(url('actions/panier.php')) ?>" method="post" data-ajout-panier>
        <?= csrfChamp() ?>
        <input type="hidden" name="action" value="ajouter">
        <input type="hidden" name="produit_id" value="<?= (int) $p->id ?>">
        <button class="btn btn--clair btn--petit" type="submit">Ajouter au panier<span class="sr"> : <?= e($p->nom) ?></span></button>
      </form>
    <?php endif; ?>
  </div>
  <div class="carte__infos">
    <h3 class="carte__nom"><a href="<?= e(urlProduit($p)) ?>"><?= e($p->nom) ?></a></h3>
    <p class="carte__prix"><?= e(prix($p->prix)) ?></p>
    <p class="carte__meta"><?= e($p->categorie_nom ?? '') ?><?= $p->reference !== '' ? ' · ' . e($p->reference) : '' ?></p>
  </div>
</article>
