<?php
require_once __DIR__ . "/config/boutique.php";
http_response_code(404);
$titre = 'Page introuvable';
$suggestions = nouveautes(4);
require __DIR__ . "/includes/header.php";
?>
<div class="confirmation">
  <p class="surtitre surtitre--rouille">Erreur 404</p>
  <h1 style="margin-top:1rem">Cette page a quitté la pièce.</h1>
  <p class="texte-doux">Le lien est peut-être incomplet, ou la page a été déplacée.</p>
  <form class="promo-form" action="<?= e(url('boutique.php')) ?>" method="get" role="search" style="max-width:460px;margin:0 auto 1.5rem">
    <label class="sr" for="q404">Rechercher une pièce</label>
    <input id="q404" name="q" type="search" placeholder="Rechercher une pièce…" style="text-transform:none">
    <button class="btn btn--petit" type="submit">Rechercher</button>
  </form>
  <div class="actions-centre"><a class="btn btn--contour" href="<?= e(url()) ?>">Retour à l'accueil</a></div>
</div>
<section class="section section--sable" aria-labelledby="sugg-titre">
  <div class="conteneur">
    <h2 class="titre-l" id="sugg-titre" style="margin-bottom:2rem">Nos pièces du moment</h2>
    <div class="grille-produits"><?php foreach ($suggestions as $p): require __DIR__ . "/includes/carte-produit.php"; endforeach; ?></div>
  </div>
</section>
<?php require __DIR__ . "/includes/footer.php"; ?>
