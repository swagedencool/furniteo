<?php
// Récapitulatif de commande imprimable (pas une facture légale : aucun paiement dans ce projet de test).
require_once __DIR__ . "/config/boutique.php";

$c = commandeParNumero((string) ($_GET['n'] ?? ''));
if (!peutVoirCommande($c)) {
    http_response_code(404);
    exit("Commande introuvable.");
}
$items = commandeItems($c->id);

$titre = 'Récapitulatif ' . $c->numero;
$sansNewsletter = true;
require __DIR__ . "/includes/header.php";
?>
<div class="conteneur">
  <p class="ne-pas-imprimer" style="display:flex;gap:.75rem;margin-top:2rem;justify-content:center">
    <button class="btn" type="button" data-imprimer>Imprimer ou enregistrer en PDF</button>
    <a class="btn btn--contour" href="<?= e(url('confirmation.php?n=' . rawurlencode($c->numero))) ?>">Retour à la commande</a>
  </p>
  <article class="facture">
    <div class="facture__tete">
      <div>
        <p class="logo">furniteo</p>
        <address class="texte-doux texte-petit" style="margin-top:.5rem">Frederiksgade 7<br>1265 København K, Danemark</address>
      </div>
      <div style="text-align:right">
        <h1>Récapitulatif de commande</h1>
        <p class="texte-petit">N° <strong><?= e($c->numero) ?></strong><br>du <?= e(dateFr($c->created_at)) ?><br>Statut : <?= e(STATUTS[$c->statut] ?? $c->statut) ?></p>
      </div>
    </div>
    <div class="champs-2" style="margin-bottom:2rem">
      <div><p class="surtitre" style="margin-bottom:.5rem">Livrer à</p>
        <address class="texte-petit"><?= e($c->prenom . ' ' . $c->nom) ?><br><?= e($c->adresse) ?><br><?= e($c->code_postal . ' ' . $c->ville) ?><br><?= e($c->pays) ?></address></div>
      <div><p class="surtitre" style="margin-bottom:.5rem">Contact</p>
        <p class="texte-petit"><?= e($c->email) ?><?= $c->telephone !== '' ? '<br>' . e($c->telephone) : '' ?></p></div>
    </div>
    <table class="tableau">
      <thead><tr><th scope="col">Article</th><th scope="col" class="num">Qté</th><th scope="col" class="num">Prix unitaire</th><th scope="col" class="num">Total</th></tr></thead>
      <tbody>
        <?php foreach ($items as $i): ?><tr><td><?= e($i->nom) ?></td><td class="num"><?= (int) $i->quantite ?></td><td class="num"><?= e(prix($i->prix)) ?></td><td class="num"><?= e(prix($i->prix * $i->quantite)) ?></td></tr><?php endforeach; ?>
      </tbody>
    </table>
    <dl class="recap" style="max-width:340px;margin-left:auto;margin-top:1rem">
      <div><dt>Sous-total</dt><dd><?= e(prix($c->sous_total)) ?></dd></div>
      <?php if ($c->remise > 0): ?><div><dt>Remise (<?= e($c->code_promo) ?>)</dt><dd>−<?= e(prix($c->remise)) ?></dd></div><?php endif; ?>
      <div><dt><?= e(LIVRAISONS[$c->livraison]['label'] ?? 'Livraison') ?></dt><dd><?= $c->frais_livraison > 0 ? e(prix($c->frais_livraison)) : 'Offerte' ?></dd></div>
      <div class="recap__total"><dt>Total TTC</dt><dd><?= e(prix($c->total)) ?></dd></div>
    </dl>
    <p class="texte-doux texte-petit" style="margin-top:2.5rem">Document de démonstration, sans valeur de facture : aucun paiement n'est encaissé sur ce projet de test.</p>
  </article>
</div>
<?php require __DIR__ . "/includes/footer.php"; ?>
