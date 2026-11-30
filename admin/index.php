<?php
require_once __DIR__ . "/../config/commandes.php";
exigerAdmin();

$s = statistiques();
$recentes = array_slice(commandesAdmin(), 0, 6);

$titre = 'Tableau de bord';
$pageActive = 'tableau';
require __DIR__ . "/_nav.php";
?>
<h1 class="titre-l">Tableau de bord</h1>

<div class="kpis">
  <div class="kpi"><p>Chiffre d'affaires (hors annulées)</p><strong><?= e(prix($s->ca)) ?></strong></div>
  <div class="kpi"><p>Commandes</p><strong><?= $s->commandes ?></strong><small><?= $s->en_attente ?> en attente de paiement</small></div>
  <div class="kpi"><p>Clients</p><strong><?= $s->clients ?></strong><small><?= $s->newsletter ?> abonné(s) newsletter</small></div>
  <div class="kpi"><p>Produits</p><strong><?= $s->produits ?></strong><small><?= $s->ruptures ?> en rupture · <?= $s->alertes ?> alerte(s) stock</small></div>
  <a class="kpi" href="messages.php" style="text-decoration:none"><p>Messages non lus</p><strong><?= $s->messages ?></strong><small>Voir les messages →</small></a>
</div>

<div class="admin__deux">
  <section class="admin__carte" aria-labelledby="recentes-titre">
    <div class="admin__carte-tete"><h2 id="recentes-titre">Dernières commandes</h2><a class="lien-fleche" href="commandes.php">Tout voir <?= icone('fleche', 14) ?></a></div>
    <?php if (!$recentes): ?>
      <p class="texte-doux">Aucune commande pour l'instant.</p>
    <?php else: ?>
      <div class="tableau-defile">
        <table class="tableau">
          <thead><tr><th scope="col">N°</th><th scope="col">Client</th><th scope="col">Statut</th><th scope="col" class="num">Total</th></tr></thead>
          <tbody>
            <?php foreach ($recentes as $c): ?>
              <tr>
                <td><a href="commande.php?id=<?= (int) $c->id ?>"><?= e($c->numero) ?></a></td>
                <td><?= e($c->prenom . ' ' . $c->nom) ?></td>
                <td><span class="statut statut--<?= e($c->statut) ?>"><?= e(STATUTS[$c->statut] ?? $c->statut) ?></span></td>
                <td class="num"><?= e(prix($c->total)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <div>
    <section class="admin__carte" aria-labelledby="stock-titre">
      <div class="admin__carte-tete"><h2 id="stock-titre">Stock bas (≤ 3)</h2></div>
      <?php if (!$s->stock_bas): ?>
        <p class="texte-doux">Tous les stocks sont confortables.</p>
      <?php else: ?>
        <ul class="admin__liste">
          <?php foreach ($s->stock_bas as $p): ?>
            <li><a href="produit.php?id=<?= (int) $p->id ?>"><?= e($p->nom) ?></a><span class="statut <?= $p->stock <= 0 ? 'statut--annulee' : 'statut--en_attente_paiement' ?>"><?= $p->stock <= 0 ? 'Épuisé' : (int) $p->stock . ' restant(s)' ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="admin__carte" aria-labelledby="top-titre">
      <div class="admin__carte-tete"><h2 id="top-titre">Meilleures ventes</h2></div>
      <?php if (!$s->top): ?>
        <p class="texte-doux">Pas encore de ventes.</p>
      <?php else: ?>
        <ul class="admin__liste">
          <?php foreach ($s->top as $t): ?>
            <li><span><?= e($t->nom) ?></span><span><?= (int) $t->qte ?> vendu(s) · <?= e(prix($t->ca)) ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</div>

</main>
</body>
</html>
