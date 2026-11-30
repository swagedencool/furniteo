<?php
require_once __DIR__ . "/../config/commandes.php";
exigerAdmin();

$clients = clientsAdmin();
$abonnes = abonnesNewsletter();

$titre = 'Clients';
$pageActive = 'clients';
require __DIR__ . "/_nav.php";
?>
<div class="admin__titre"><h1 class="titre-l">Clients</h1></div>

<?php if (!$clients): ?>
  <div class="vide"><h2>Aucun client inscrit.</h2><p>Les comptes créés sur le site apparaîtront ici.</p></div>
<?php else: ?>
  <div class="tableau-defile admin__carte">
    <table class="tableau">
      <caption class="sr">Clients inscrits</caption>
      <thead><tr><th scope="col">Nom</th><th scope="col">E-mail</th><th scope="col">Ville</th><th scope="col">Inscription</th><th scope="col" class="num">Commandes</th><th scope="col" class="num">Total</th></tr></thead>
      <tbody>
        <?php foreach ($clients as $cl): ?>
          <tr>
            <td><?= e($cl->prenom . ' ' . $cl->nom) ?></td>
            <td><?= e($cl->email) ?></td>
            <td><?= e($cl->ville ?: '—') ?></td>
            <td><?= e(dateFr($cl->created_at)) ?></td>
            <td class="num"><?= (int) $cl->nb_commandes ?></td>
            <td class="num"><?= e(prix($cl->total_depense)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<h2 class="titre-m" style="margin:3rem 0 1rem">Newsletter (<?= count($abonnes) ?>)</h2>
<?php if (!$abonnes): ?>
  <p class="texte-doux">Aucun abonné pour l'instant.</p>
<?php else: ?>
  <div class="tableau-defile admin__carte">
    <table class="tableau">
      <thead><tr><th scope="col">E-mail</th><th scope="col">Inscription</th></tr></thead>
      <tbody>
        <?php foreach ($abonnes as $a): ?><tr><td><?= e($a->email) ?></td><td><?= e(dateFr($a->created_at)) ?></td></tr><?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

</main>
</body>
</html>
