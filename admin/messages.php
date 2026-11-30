<?php
require_once __DIR__ . "/../config/commandes.php";
exigerAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
    if (($_POST['action'] ?? '') === 'lu') {
        db()->prepare("UPDATE messages SET lu = 1 - lu WHERE id = ?")->execute([$id]);
    }
    header("Location: messages.php");
    exit;
}

$messages = messagesAdmin();
$alertes = alertesAdmin();

$titre = 'Messages';
$pageActive = 'messages';
require __DIR__ . "/_nav.php";
?>
<div class="admin__titre"><h1 class="titre-l">Messages</h1></div>

<?php if (!$messages): ?>
  <div class="vide"><h2>Aucun message.</h2><p>Les messages envoyés depuis la page Contact apparaîtront ici.</p></div>
<?php else: ?>
  <div style="display:grid;gap:1rem">
    <?php foreach ($messages as $m): ?>
      <article class="admin__carte" style="<?= $m->lu ? 'opacity:.7' : '' ?>">
        <div class="admin__carte-tete">
          <h2><?= e(SUJETS_CONTACT[$m->sujet] ?? $m->sujet) ?><?= $m->lu ? '' : ' <span class="statut statut--en_attente_paiement">Nouveau</span>' ?></h2>
          <span class="texte-petit texte-doux"><?= e(dateFr($m->created_at)) ?> à <?= e(date('H:i', strtotime($m->created_at))) ?></span>
        </div>
        <p class="texte-petit"><strong><?= e($m->nom) ?></strong> · <a href="mailto:<?= e($m->email) ?>"><?= e($m->email) ?></a><?= $m->commande !== '' ? ' · commande ' . e($m->commande) : '' ?></p>
        <p style="margin:.75rem 0 1rem;white-space:pre-line;overflow-wrap:anywhere"><?= e($m->message) ?></p>
        <form method="post"><?= csrfChamp() ?><input type="hidden" name="action" value="lu"><input type="hidden" name="id" value="<?= (int) $m->id ?>">
          <button class="btn btn--contour btn--petit" type="submit"><?= $m->lu ? 'Marquer comme non lu' : 'Marquer comme lu' ?></button></form>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<h2 class="titre-m" style="margin:3rem 0 1rem">Alertes de retour en stock (<?= count($alertes) ?>)</h2>
<?php if (!$alertes): ?>
  <p class="texte-doux">Aucune alerte.</p>
<?php else: ?>
  <div class="tableau-defile admin__carte">
    <table class="tableau">
      <thead><tr><th scope="col">Produit</th><th scope="col">E-mail</th><th scope="col">Date</th><th scope="col" class="num">Stock actuel</th></tr></thead>
      <tbody>
        <?php foreach ($alertes as $a): ?><tr><td><?= e($a->nom) ?></td><td><?= e($a->email) ?></td><td><?= e(dateFr($a->created_at)) ?></td><td class="num"><?= (int) $a->stock ?></td></tr><?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</main>
</body>
</html>
