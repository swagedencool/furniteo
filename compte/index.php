<?php
require_once __DIR__ . "/../config/boutique.php";

$client = clientConnecte();
if (!$client) {
    header("Location: " . url('compte/connexion.php?retour=compte/'));
    exit;
}

// Annulation par le client : uniquement tant que la commande attend le paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'annuler') {
    verifierCsrf();
    $c = commandeParNumero((string) ($_POST['numero'] ?? ''));
    if ($c && (int) $c->client_id === clientId() && $c->statut === 'en_attente_paiement') {
        changerStatut($c->id, 'annulee');
        flash('success', "Commande {$c->numero} annulée. Les articles ont été remis en stock.");
    } else {
        flash('danger', "Cette commande ne peut plus être annulée. Contacte-nous si besoin.");
    }
    header("Location: " . url('compte/?n=' . rawurlencode($_POST['numero'] ?? '')));
    exit;
}

$commandes = commandesClient(clientId());
$detail = null;
if (isset($_GET['n'])) {
    $c = commandeParNumero((string) $_GET['n']);
    if ($c && (int) $c->client_id === clientId()) {
        $detail = $c;
        $items = commandeItems($c->id);
    }
}

$titre = $detail ? 'Commande ' . $detail->numero : 'Mes commandes';
$pageActive = 'compte';
$ongletCompte = 'commandes';
require __DIR__ . "/../includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <h1>Bonjour <?= e($client['prenom']) ?></h1>
    <p><?= e($client['email']) ?></p>
  </div>
</div>

<div class="conteneur compte">
  <?php require __DIR__ . "/_nav.php"; ?>

  <section aria-labelledby="commandes-titre">
    <?php if ($detail): ?>
      <a class="lien-fleche" href="<?= e(url('compte/')) ?>" style="margin-bottom:1.5rem"><?= icone('fleche-gauche', 16) ?> Toutes mes commandes</a>
      <h2 class="titre-m" id="commandes-titre">Commande <?= e($detail->numero) ?></h2>
      <p class="texte-doux" style="margin:.5rem 0 1.5rem"><?= e(dateFr($detail->created_at)) ?> · <span class="statut statut--<?= e($detail->statut) ?>"><?= e(STATUTS[$detail->statut] ?? $detail->statut) ?></span></p>
      <?php if ($detail->statut !== 'annulee'): ?>
        <ol class="suivi" aria-label="Avancement de la commande">
          <?php foreach (etapesSuivi($detail) as $et): ?>
            <li class="<?= $et['fait'] ? 'fait' : '' ?><?= $et['courant'] ? ' courant' : '' ?>"<?= $et['courant'] ? ' aria-current="step"' : '' ?>><?= e($et['libelle']) ?></li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
      <div class="tableau-defile">
        <table class="tableau tableau--empile">
          <thead><tr><th scope="col">Article</th><th scope="col" class="num">Qté</th><th scope="col" class="num">Prix</th><th scope="col" class="num">Total</th></tr></thead>
          <tbody>
            <?php foreach ($items as $i): ?>
              <tr>
                <td><?php if ($i->slug): ?><a href="<?= e(url('produit.php?slug=' . rawurlencode($i->slug))) ?>"><?= e($i->nom) ?></a><?php else: ?><?= e($i->nom) ?><?php endif; ?></td>
                <td class="num">× <?= (int) $i->quantite ?></td>
                <td class="num"><?= e(prix($i->prix)) ?></td>
                <td class="num"><?= e(prix($i->prix * $i->quantite)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <dl class="recap" style="position:static;margin-top:1.5rem;max-width:380px;margin-left:auto">
        <div><dt>Sous-total</dt><dd><?= e(prix($detail->sous_total)) ?></dd></div>
        <?php if ($detail->remise > 0): ?><div class="remise"><dt>Remise (<?= e($detail->code_promo) ?>)</dt><dd>−<?= e(prix($detail->remise)) ?></dd></div><?php endif; ?>
        <div><dt>Livraison</dt><dd><?= $detail->frais_livraison > 0 ? e(prix($detail->frais_livraison)) : 'Offerte' ?></dd></div>
        <div class="recap__total"><dt>Total TTC</dt><dd><?= e(prix($detail->total)) ?></dd></div>
      </dl>
      <div class="actions-commande">
        <a class="btn btn--contour btn--petit" href="<?= e(url('facture.php?n=' . rawurlencode($detail->numero))) ?>">Récapitulatif imprimable</a>
        <form action="<?= e(url('actions/panier.php')) ?>" method="post">
          <?= csrfChamp() ?>
          <input type="hidden" name="action" value="recommander">
          <input type="hidden" name="numero" value="<?= e($detail->numero) ?>">
          <input type="hidden" name="retour" value="panier.php">
          <button class="btn btn--contour btn--petit" type="submit">Commander à nouveau</button>
        </form>
        <?php if ($detail->statut === 'en_attente_paiement'): ?>
          <form method="post" data-confirm="Annuler cette commande ?">
            <?= csrfChamp() ?>
            <input type="hidden" name="action" value="annuler">
            <input type="hidden" name="numero" value="<?= e($detail->numero) ?>">
            <button class="btn btn--petit" type="submit" style="background:var(--danger);border-color:var(--danger)">Annuler la commande</button>
          </form>
        <?php endif; ?>
        <a class="btn btn--contour btn--petit" href="<?= e(url('contact.php?sujet=commande&commande=' . rawurlencode($detail->numero))) ?>">Une question ?</a>
      </div>
      <div class="boite">
        <h2>Adresse de livraison</h2>
        <address class="texte-doux"><?= e($detail->prenom . ' ' . $detail->nom) ?><br><?= e($detail->adresse) ?><br><?= e($detail->code_postal . ' ' . $detail->ville) ?>, <?= e($detail->pays) ?></address>
      </div>
    <?php else: ?>
      <h2 class="titre-m" id="commandes-titre" style="margin-bottom:1.5rem">Mes commandes</h2>
      <?php if (isset($_GET['n'])): ?>
        <div class="flash flash--warning" role="status">Cette commande est introuvable dans ton compte.</div>
      <?php endif; ?>
      <?php if (!$commandes): ?>
        <div class="vide">
          <h2>Aucune commande pour l'instant.</h2>
          <p>Tes commandes apparaîtront ici dès ta première pièce.</p>
          <a class="btn" href="<?= e(url('boutique.php')) ?>">Explorer la collection</a>
        </div>
      <?php else: ?>
        <div class="tableau-defile">
          <table class="tableau tableau--empile">
            <thead><tr><th scope="col">Commande</th><th scope="col">Date</th><th scope="col">Statut</th><th scope="col" class="num">Articles</th><th scope="col" class="num">Total</th></tr></thead>
            <tbody>
              <?php foreach ($commandes as $c): ?>
                <tr>
                  <td><a href="<?= e(url('compte/?n=' . rawurlencode($c->numero))) ?>"><?= e($c->numero) ?></a></td>
                  <td><?= e(dateFr($c->created_at)) ?></td>
                  <td><span class="statut statut--<?= e($c->statut) ?>"><?= e(STATUTS[$c->statut] ?? $c->statut) ?></span></td>
                  <td class="num"><?= (int) $c->nb_articles ?></td>
                  <td class="num"><?= e(prix($c->total)) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . "/../includes/footer.php"; ?>
