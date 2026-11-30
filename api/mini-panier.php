<?php
// Fragment HTML du tiroir mini-panier (chargé par fetch après un ajout ou à l'ouverture).
require_once __DIR__ . "/../config/boutique.php";
require_once __DIR__ . "/../includes/icones.php";

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

$d = panierDetail();
$recos = recommandations(array_map(fn($l) => $l->produit->id, $d->lignes), 2);
?>
<?php if (!$d->lignes): ?>
  <div class="vide" style="margin-top:1rem">
    <h3 class="titre-m" style="margin-bottom:.5rem">Ton panier est vide.</h3>
    <p>Découvre nos pièces du moment.</p>
    <a class="btn" href="<?= e(url('boutique.php')) ?>">Explorer la collection</a>
  </div>
<?php else: ?>
  <ul class="tiroir__lignes">
    <?php foreach ($d->lignes as $l): $p = $l->produit; ?>
      <li>
        <img src="<?= e(img($p->image)) ?>" alt="" width="72" height="88">
        <div><a href="<?= e(urlProduit($p)) ?>"><?= e($p->nom) ?></a><small>Quantité : <?= (int) $l->quantite ?></small></div>
        <span><?= e(prix($l->total)) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($recos): ?>
    <div class="tiroir__recos">
      <h3>Souvent ajouté avec</h3>
      <ul class="tiroir__lignes">
        <?php foreach ($recos as $r): ?>
          <li>
            <img src="<?= e(img($r->image)) ?>" alt="" width="72" height="88">
            <div><a href="<?= e(urlProduit($r)) ?>"><?= e($r->nom) ?></a><small><?= e(prix($r->prix)) ?></small></div>
            <form action="<?= e(url('actions/panier.php')) ?>" method="post" data-ajout-panier>
              <?= csrfChamp() ?>
              <input type="hidden" name="action" value="ajouter">
              <input type="hidden" name="produit_id" value="<?= (int) $r->id ?>">
              <button class="icone-btn btn-favori" type="submit"><?= icone('plus', 16) ?><span class="sr">Ajouter <?= e($r->nom) ?> au panier</span></button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
  <div class="tiroir__bas">
    <?php if ($d->remise > 0): ?><p class="tiroir__mention remise">Code <?= e($d->code) ?> : −<?= e(prix($d->remise)) ?></p><?php endif; ?>
    <p class="tiroir__total"><span>Sous-total (<?= (int) $d->nombre ?> article<?= $d->nombre > 1 ? 's' : '' ?>)</span><span><?= e(prix($d->sous_total - $d->remise)) ?></span></p>
    <p class="tiroir__mention">Livraison offerte partout en Europe.</p>
    <a class="btn btn--plein" href="<?= e(url('commande.php')) ?>">Passer commande</a>
    <a class="btn btn--contour btn--plein" href="<?= e(url('panier.php')) ?>">Voir le panier</a>
  </div>
<?php endif; ?>
