<?php
require_once __DIR__ . "/config/boutique.php";

$detail = panierDetail();
$idsPanier = array_map(fn($l) => $l->produit->id, $detail->lignes);
$recos = recommandations($idsPanier, 4);

$titre = 'Panier';
$pageActive = 'panier';
require __DIR__ . "/includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <h1>Panier</h1>
    <ol class="etapes" aria-label="Étapes de la commande">
      <li aria-current="step"><b>1</b> Panier</li>
      <li><b>2</b> Livraison</li>
      <li><b>3</b> Confirmation</li>
    </ol>
  </div>
</div>

<div class="conteneur">
  <?php foreach ($detail->alertes as $alerte): ?>
    <div class="flash flash--warning" role="status"><?= e($alerte) ?></div>
  <?php endforeach; ?>
</div>

<?php if (!$detail->lignes): ?>
  <div class="conteneur" style="padding-top:2.5rem;padding-bottom:var(--section)">
    <div class="vide">
      <h2>Ton panier est vide.</h2>
      <p>Parcours la collection et ajoute les pièces qui te parlent.</p>
      <a class="btn" href="<?= e(url('boutique.php')) ?>">Explorer la collection</a>
    </div>
  </div>
<?php else: ?>
  <div class="conteneur panier">
    <section aria-labelledby="articles-titre">
      <h2 class="sr" id="articles-titre">Articles</h2>
      <ul class="lignes">
        <?php foreach ($detail->lignes as $l): $p = $l->produit; ?>
          <li class="ligne">
            <a href="<?= e(urlProduit($p)) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(img($p->image)) ?>" alt="" width="110" height="138" loading="lazy" decoding="async"></a>
            <div>
              <h2><a href="<?= e(urlProduit($p)) ?>"><?= e($p->nom) ?></a></h2>
              <p class="ligne__meta"><?= e($p->sous_titre) ?><?= $p->reference !== '' ? ' · ' . e($p->reference) : '' ?></p>
              <p class="ligne__meta"><?= e(prix($p->prix)) ?> l'unité<?= $p->stock <= 3 ? ' · plus que ' . (int) $p->stock . ' en stock' : '' ?></p>
              <div class="ligne__actions">
                <form action="<?= e(url('actions/panier.php')) ?>" method="post" data-auto>
                  <?= csrfChamp() ?>
                  <input type="hidden" name="action" value="modifier">
                  <input type="hidden" name="produit_id" value="<?= (int) $p->id ?>">
                  <div class="quantite quantite--petite">
                    <button type="button" data-qte="-1"><?= icone('moins', 14) ?><span class="sr">Diminuer la quantité de <?= e($p->nom) ?></span></button>
                    <label class="sr" for="qte-<?= (int) $p->id ?>">Quantité de <?= e($p->nom) ?></label>
                    <input id="qte-<?= (int) $p->id ?>" name="quantite" type="number" min="1" max="<?= min(QTE_MAX_LIGNE, (int) $p->stock) ?>" value="<?= (int) $l->quantite ?>" inputmode="numeric">
                    <button type="button" data-qte="1"><?= icone('plus', 14) ?><span class="sr">Augmenter la quantité de <?= e($p->nom) ?></span></button>
                  </div>
                  <noscript><button class="lien-discret" type="submit">Mettre à jour</button></noscript>
                </form>
                <form action="<?= e(url('actions/panier.php')) ?>" method="post">
                  <?= csrfChamp() ?>
                  <input type="hidden" name="action" value="retirer">
                  <input type="hidden" name="produit_id" value="<?= (int) $p->id ?>">
                  <button class="lien-discret" type="submit">Retirer<span class="sr"> <?= e($p->nom) ?> du panier</span></button>
                </form>
                <form action="<?= e(url('actions/panier.php')) ?>" method="post">
                  <?= csrfChamp() ?>
                  <input type="hidden" name="action" value="plus_tard">
                  <input type="hidden" name="produit_id" value="<?= (int) $p->id ?>">
                  <button class="lien-discret" type="submit">Garder pour plus tard<span class="sr"> : <?= e($p->nom) ?></span></button>
                </form>
              </div>
            </div>
            <p class="ligne__prix"><?= e(prix($l->total)) ?><?php if ($l->quantite > 1): ?><small><?= (int) $l->quantite ?> × <?= e(prix($p->prix)) ?></small><?php endif; ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
      <div style="display:flex;justify-content:space-between;gap:1rem;margin-top:1.25rem;flex-wrap:wrap">
        <a class="lien-fleche" href="<?= e(url('boutique.php')) ?>"><?= icone('fleche-gauche', 16) ?> Continuer mes achats</a>
        <form action="<?= e(url('actions/panier.php')) ?>" method="post" data-confirm="Vider tout le panier ?">
          <?= csrfChamp() ?>
          <input type="hidden" name="action" value="vider">
          <button class="lien-discret" type="submit">Vider le panier</button>
        </form>
      </div>
    </section>

    <aside class="recap" aria-labelledby="recap-titre">
      <h2 id="recap-titre">Récapitulatif</h2>
      <dl>
        <div><dt>Sous-total (<?= (int) $detail->nombre ?> article<?= $detail->nombre > 1 ? 's' : '' ?>)</dt><dd><?= e(prix($detail->sous_total)) ?></dd></div>
        <?php if ($detail->remise > 0): ?><div class="remise"><dt>Remise (<?= e($detail->code) ?>)</dt><dd>−<?= e(prix($detail->remise)) ?></dd></div><?php endif; ?>
        <div><dt>Livraison</dt><dd>Offerte</dd></div>
        <div class="recap__total"><dt>Total TTC</dt><dd><?= e(prix($detail->total)) ?></dd></div>
      </dl>
      <?php if ($detail->code): ?>
        <div class="promo-actif">
          <span>Code <strong><?= e($detail->code) ?></strong> appliqué</span>
          <form action="<?= e(url('actions/panier.php')) ?>" method="post">
            <?= csrfChamp() ?>
            <input type="hidden" name="action" value="retirer_code">
            <input type="hidden" name="retour" value="panier.php">
            <button class="lien-discret" type="submit">Retirer<span class="sr"> le code promo</span></button>
          </form>
        </div>
      <?php else: ?>
        <form class="promo-form" action="<?= e(url('actions/panier.php')) ?>" method="post">
          <?= csrfChamp() ?>
          <input type="hidden" name="action" value="code">
          <input type="hidden" name="retour" value="panier.php">
          <label class="sr" for="code-promo">Code promo</label>
          <input id="code-promo" name="code" placeholder="Code promo" autocomplete="off" maxlength="30">
          <button class="btn btn--contour btn--petit" type="submit">Appliquer</button>
        </form>
        <?php if ($detail->erreur_code): ?><p class="promo-erreur" role="alert"><?= e($detail->erreur_code) ?></p><?php endif; ?>
      <?php endif; ?>

      <a class="btn btn--plein" href="<?= e(url('commande.php')) ?>">Passer commande <?= icone('fleche', 16) ?></a>
      <p class="recap__note">Option livraison en pièce avec installation à l'étape suivante. Projet de test : aucun paiement ne sera demandé.</p>
      <ul class="reassurance">
        <li><?= icone('camion', 16) ?> Livraison offerte partout en Europe</li>
        <li><?= icone('retour', 16) ?> 30 jours pour changer d'avis</li>
        <li><?= icone('outil', 16) ?> Garantie 10 ans sur la structure</li>
      </ul>

    </aside>
  </div>
<?php endif; ?>

<?php if ($recos): ?>
<section class="section section--sable" aria-labelledby="recos-titre">
  <div class="conteneur">
    <div class="section__intro">
      <h2 class="titre-l" id="recos-titre"><?= $detail->lignes ? 'Pour compléter ta pièce' : 'Nos pièces du moment' ?></h2>
    </div>
    <div class="grille-produits">
      <?php foreach ($recos as $p): require __DIR__ . "/includes/carte-produit.php"; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . "/includes/footer.php"; ?>
