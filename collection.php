<?php
require_once __DIR__ . "/config/boutique.php";

$c = collection((string) ($_GET['slug'] ?? ''));
if (!$c) {
    header("Location: " . url('collections.php'));
    exit;
}
$produits = produitsCollection($c->id);
$autres = array_filter(collections(), fn($x) => $x->id !== $c->id);
$enStock = array_values(array_filter($produits, fn($p) => $p->stock > 0));
$totalEnsemble = array_sum(array_map(fn($p) => $p->prix, $enStock));
$prixMin = $produits ? min(array_map(fn($p) => $p->prix, $produits)) : 0;
$matieres = array_unique(array_filter(array_map(fn($p) => explode(',', $p->matiere)[0], $produits)));

$titre = 'Collection ' . $c->nom;
$description = $c->accroche;
$pageActive = 'collections';
require __DIR__ . "/includes/header.php";
?>

<header class="heros-page">
  <img src="<?= e(url($c->image)) ?>" alt="" width="1024" height="1024" fetchpriority="high">
  <div class="heros-page__carte">
    <ol class="fil" aria-label="Fil d'Ariane"><li><a href="<?= e(url()) ?>">Accueil</a></li><li><a href="<?= e(url('collections.php')) ?>">Collections</a></li><li aria-current="page"><?= e($c->nom) ?></li></ol>
    <p class="surtitre" style="margin-top:1.25rem"><?= e($c->saison) ?></p>
    <h1><?= e($c->nom) ?></h1>
    <p><?= e($c->accroche) ?></p>
    <a class="btn btn--clair" href="#pieces">Voir les <?= count($produits) ?> pièces <?= icone('fleche', 16) ?></a>
  </div>
</header>

<div class="conteneur">
  <section class="intro-editoriale" aria-labelledby="histoire-titre">
    <h2 class="surtitre" id="histoire-titre">L'histoire</h2>
    <div>
      <p class="grand"><?= e($c->description) ?></p>
      <div class="colonnes"><p><?= e($c->histoire) ?></p></div>
    </div>
  </section>

  <dl class="stats">
    <div class="verre"><dt><?= count($produits) ?></dt><dd>pièces dans la collection</dd></div>
    <div class="verre"><dt><?= e(prix($prixMin)) ?></dt><dd>à partir de</dd></div>
    <div class="verre"><dt><?= count($matieres) ?></dt><dd>matières : <?= e(implode(', ', array_map('mb_strtolower', array_slice($matieres, 0, 3)))) ?></dd></div>
    <div class="verre"><dt>10 ans</dt><dd>de garantie sur la structure</dd></div>
  </dl>

  <div class="lookbook">
    <figure><img src="<?= e(url($c->image)) ?>" alt="Ambiance de la collection <?= e($c->nom) ?>" width="1024" height="1024" loading="lazy" decoding="async"><figcaption>Copenhague — Minorque</figcaption></figure>
    <?php if ($c->image_2): ?><figure><img src="<?= e(url($c->image_2)) ?>" alt="" width="1264" height="848" loading="lazy" decoding="async"></figure><?php endif; ?>
    <?php if ($c->image_3): ?><figure><img src="<?= e(url($c->image_3)) ?>" alt="" width="1024" height="1024" loading="lazy" decoding="async"></figure><?php endif; ?>
  </div>
</div>

<section class="section section--sable" id="pieces" aria-labelledby="pieces-titre">
  <div class="conteneur">
    <div class="tete-section"><p class="surtitre">Les pièces</p><span class="tete-section__num"><?= count($produits) ?> pièces</span></div>
    <div class="ensemble">
      <div>
        <h2 class="titre-l" id="pieces-titre" style="margin-bottom:2rem">Composer avec <?= e($c->nom) ?>.</h2>
        <?php if (!$produits): ?>
          <div class="vide"><h2>Les pièces arrivent bientôt.</h2><p>Inscris-toi à la newsletter pour être prévenu·e du lancement.</p></div>
        <?php else: ?>
          <div class="grille-produits grille-produits--3">
            <?php foreach ($produits as $p): require __DIR__ . "/includes/carte-produit.php"; endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <?php if (count($enStock) > 1): ?>
        <aside class="ensemble__total verre" aria-labelledby="ensemble-titre">
          <h3 id="ensemble-titre">L'ensemble <?= e($c->nom) ?></h3>
          <p class="texte-doux texte-petit">Ajoute toutes les pièces disponibles en un clic.</p>
          <ul>
            <?php foreach ($enStock as $p): ?><li><span><?= e($p->nom) ?></span><span><?= e(prix($p->prix)) ?></span></li><?php endforeach; ?>
          </ul>
          <div class="recap__total" style="display:flex;justify-content:space-between;border-top:1px solid rgba(26,26,24,.1);padding-top:1rem;font-weight:500"><span>Total</span><span><?= e(prix($totalEnsemble)) ?></span></div>
          <form action="<?= e(url('actions/panier.php')) ?>" method="post" style="margin-top:1.25rem" data-une-fois>
            <?= csrfChamp() ?>
            <input type="hidden" name="action" value="ensemble">
            <input type="hidden" name="collection_id" value="<?= (int) $c->id ?>">
            <input type="hidden" name="retour" value="panier.php">
            <button class="btn btn--plein" type="submit">Ajouter l'ensemble au panier</button>
          </form>
        </aside>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($autres): ?>
<section class="section" aria-labelledby="autres-titre">
  <div class="conteneur">
    <h2 class="titre-l" id="autres-titre" style="margin-bottom:2rem">Autres collections</h2>
    <div class="cartes-collections">
      <?php foreach ($autres as $a): ?>
        <a class="carte-collection" href="<?= e(url('collection.php?slug=' . $a->slug)) ?>">
          <img src="<?= e(url($a->image)) ?>" alt="" width="1024" height="1024" loading="lazy" decoding="async">
          <span class="carte-collection__texte"><small><?= e($a->saison) ?></small><strong><?= e($a->nom) ?></strong><span><?= (int) $a->nb ?> pièces · <?= e($a->accroche) ?></span></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . "/includes/footer.php"; ?>
