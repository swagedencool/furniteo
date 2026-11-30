<?php
require_once __DIR__ . "/config/boutique.php";

$commande = commandeParNumero((string) ($_GET['n'] ?? ''));
if (!peutVoirCommande($commande)) {
    http_response_code(404);
    $titre = 'Commande introuvable';
    require __DIR__ . "/includes/header.php";
    echo '<div class="confirmation"><h1>Commande introuvable.</h1><p class="texte-doux">Le lien est incorrect, ou cette commande appartient à un autre compte.</p>'
        . '<div class="actions-centre"><a class="btn" href="' . e(url('compte/')) . '">Mon compte</a></div></div>';
    require __DIR__ . "/includes/footer.php";
    exit;
}

$items = commandeItems($commande->id);
$recos = recommandations(array_filter(array_map(fn($i) => $i->produit_id, $items)), 4);

$titre = 'Commande ' . $commande->numero;
require __DIR__ . "/includes/header.php";
?>

<div class="confirmation">
  <span class="confirmation__icone"><?= icone('check', 28) ?></span>
  <h1>Merci <?= e($commande->prenom) ?>, ta commande est enregistrée.</h1>
  <p class="texte-doux">Commande <strong><?= e($commande->numero) ?></strong> du <?= e(dateFr($commande->created_at)) ?>.
    Statut : <span class="statut statut--<?= e($commande->statut) ?>"><?= e(STATUTS[$commande->statut] ?? $commande->statut) ?></span></p>


  <div class="boite">
    <h2>Articles</h2>
    <ul class="recap__articles">
      <?php foreach ($items as $i): ?>
        <li><img src="<?= e(img($i->image)) ?>" alt="" width="56" height="64"><span><?= e($i->nom) ?> <span class="texte-doux">× <?= (int) $i->quantite ?></span></span><span><?= e(prix($i->prix * $i->quantite)) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <dl class="recap" style="position:static;padding:1rem 0 0;background:none">
      <div><dt>Sous-total</dt><dd><?= e(prix($commande->sous_total)) ?></dd></div>
      <?php if ($commande->remise > 0): ?><div class="remise"><dt>Remise (<?= e($commande->code_promo) ?>)</dt><dd>−<?= e(prix($commande->remise)) ?></dd></div><?php endif; ?>
      <div><dt><?= e(LIVRAISONS[$commande->livraison]['label'] ?? 'Livraison') ?></dt><dd><?= $commande->frais_livraison > 0 ? e(prix($commande->frais_livraison)) : 'Offerte' ?></dd></div>
      <div class="recap__total"><dt>Total TTC</dt><dd><?= e(prix($commande->total)) ?></dd></div>
    </dl>
  </div>

  <div class="boite">
    <h2>Livraison</h2>
    <address class="texte-doux">
      <?= e($commande->prenom . ' ' . $commande->nom) ?><br>
      <?= e($commande->adresse) ?><br>
      <?= e($commande->code_postal . ' ' . $commande->ville) ?>, <?= e($commande->pays) ?><br>
      <?= e($commande->email) ?><?= $commande->telephone !== '' ? ' · ' . e($commande->telephone) : '' ?>
    </address>
  </div>

  <div class="actions-centre">
    <a class="btn" href="<?= e(url('boutique.php')) ?>">Continuer mes achats</a>
    <a class="btn btn--contour" href="<?= e(url('facture.php?n=' . rawurlencode($commande->numero))) ?>">Récapitulatif imprimable</a>
    <?php if (clientConnecte()): ?>
      <a class="btn btn--contour" href="<?= e(url('compte/')) ?>">Mes commandes</a>
    <?php else: ?>
      <a class="btn btn--contour" href="<?= e(url('compte/inscription.php?email=' . rawurlencode($commande->email))) ?>">Créer un compte pour suivre mes commandes</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($recos): ?>
<section class="section section--sable" aria-labelledby="recos-titre">
  <div class="conteneur">
    <h2 class="titre-l" id="recos-titre" style="margin-bottom:2rem">Pour accompagner ta commande</h2>
    <div class="grille-produits">
      <?php foreach ($recos as $p): require __DIR__ . "/includes/carte-produit.php"; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . "/includes/footer.php"; ?>
