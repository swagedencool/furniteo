<?php
require_once __DIR__ . "/../config/commandes.php";
exigerAdmin();

$statut = array_key_exists($_GET['statut'] ?? '', STATUTS) ? $_GET['statut'] : '';
$commandes = commandesAdmin($statut);

$titre = 'Commandes';
$pageActive = 'commandes';
require __DIR__ . "/_nav.php";
?>
<div class="admin__titre"><h1 class="titre-l">Commandes</h1></div>

<nav class="puces" aria-label="Filtrer par statut">
  <a class="puce"<?= $statut === '' ? ' aria-current="page"' : '' ?> href="commandes.php">Toutes</a>
  <?php foreach (STATUTS as $cle => $libelle): ?>
    <a class="puce"<?= $statut === $cle ? ' aria-current="page"' : '' ?> href="commandes.php?statut=<?= $cle ?>"><?= e($libelle) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (!$commandes): ?>
  <div class="vide"><h2>Aucune commande<?= $statut ? ' avec ce statut' : '' ?>.</h2><p>Les commandes passées sur le site apparaîtront ici.</p></div>
<?php else: ?>
  <div class="tableau-defile admin__carte">
    <table class="tableau">
      <caption class="sr">Liste des commandes</caption>
      <thead><tr><th scope="col">N°</th><th scope="col">Date</th><th scope="col">Client</th><th scope="col">Livraison</th><th scope="col">Statut</th><th scope="col" class="num">Articles</th><th scope="col" class="num">Total</th></tr></thead>
      <tbody>
        <?php foreach ($commandes as $c): ?>
          <tr>
            <td><a href="commande.php?id=<?= (int) $c->id ?>"><?= e($c->numero) ?></a></td>
            <td><?= e(dateFr($c->created_at)) ?></td>
            <td><?= e($c->prenom . ' ' . $c->nom) ?><br><small class="texte-doux"><?= e($c->email) ?><?= $c->client_id ? '' : ' · invité' ?></small></td>
            <td><?= e($c->ville . ', ' . $c->pays) ?></td>
            <td><span class="statut statut--<?= e($c->statut) ?>"><?= e(STATUTS[$c->statut] ?? $c->statut) ?></span></td>
            <td class="num"><?= (int) $c->nb_articles ?></td>
            <td class="num"><?= e(prix($c->total)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

</main>
</body>
</html>
