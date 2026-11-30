<?php
require_once __DIR__ . "/../config/commandes.php";
exigerAdmin();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $statut = (string) ($_POST['statut'] ?? '');
    if (!isset(STATUTS[$statut])) {
        flash('danger', "Statut inconnu.");
    } else {
        try {
            changerStatut($id, $statut);
            flash('success', "Statut mis à jour : " . STATUTS[$statut] . ($statut === 'annulee' ? " (articles remis en stock)." : "."));
        } catch (ErreurBoutique | PDOException $ex) {
            error_log("Statut commande : " . $ex->getMessage());
            flash('danger', "Le statut n'a pas pu être modifié.");
        }
    }
    header("Location: commande.php?id=$id");
    exit;
}

$c = commandeParId($id);
if (!$c) {
    flash('warning', "Commande introuvable.");
    header("Location: commandes.php");
    exit;
}
$items = commandeItems($c->id);

$titre = 'Commande ' . $c->numero;
$pageActive = 'commandes';
require __DIR__ . "/_nav.php";
?>
<div class="admin__titre">
  <h1 class="titre-l">Commande <?= e($c->numero) ?></h1>
  <a class="lien-fleche" href="commandes.php"><?= icone('fleche-gauche', 14) ?> Toutes les commandes</a>
</div>

<div class="admin__deux">
  <section class="admin__carte" aria-labelledby="articles-titre">
    <h2 class="titre-m" id="articles-titre">Articles</h2>
    <div class="tableau-defile">
      <table class="tableau">
        <thead><tr><th scope="col">Article</th><th scope="col" class="num">Qté</th><th scope="col" class="num">Prix</th><th scope="col" class="num">Total</th></tr></thead>
        <tbody>
          <?php foreach ($items as $i): ?>
            <tr>
              <td><div class="admin__produit"><img src="<?= e(img($i->image)) ?>" alt="" width="48" height="60"><div><?= e($i->nom) ?><?= $i->produit_id ? '' : '<small>produit supprimé</small>' ?></div></div></td>
              <td class="num"><?= (int) $i->quantite ?></td>
              <td class="num"><?= e(prix($i->prix)) ?></td>
              <td class="num"><?= e(prix($i->prix * $i->quantite)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <dl class="recap" style="position:static;margin-top:1rem;background:none;padding:0;max-width:340px;margin-left:auto">
      <div><dt>Sous-total</dt><dd><?= e(prix($c->sous_total)) ?></dd></div>
      <div><dt><?= e(LIVRAISONS[$c->livraison]['label'] ?? $c->livraison) ?></dt><dd><?= e(prix($c->frais_livraison)) ?></dd></div>
      <div class="recap__total"><dt>Total TTC</dt><dd><?= e(prix($c->total)) ?></dd></div>
    </dl>
  </section>

  <div>
    <section class="admin__carte" aria-labelledby="statut-titre">
      <h2 class="titre-m" id="statut-titre">Statut</h2>
      <p style="margin:.5rem 0 1rem">Actuel : <span class="statut statut--<?= e($c->statut) ?>"><?= e(STATUTS[$c->statut] ?? $c->statut) ?></span></p>
      <form method="post">
        <?= csrfChamp() ?>
        <div class="champ">
          <label for="statut">Nouveau statut</label>
          <select id="statut" name="statut">
            <?php foreach (STATUTS as $cle => $libelle): ?><option value="<?= $cle ?>"<?= $c->statut === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
          </select>
          <p class="aide">Annuler remet les articles en stock.</p>
        </div>
        <button class="btn btn--petit" type="submit">Mettre à jour</button>
      </form>
    </section>

    <section class="admin__carte" aria-labelledby="client-titre">
      <h2 class="titre-m" id="client-titre">Client et livraison</h2>
      <address class="texte-doux" style="margin-top:.75rem">
        <strong style="color:var(--encre)"><?= e($c->prenom . ' ' . $c->nom) ?></strong><?= $c->client_id ? '' : ' (invité)' ?><br>
        <?= e($c->email) ?><?= $c->telephone !== '' ? '<br>' . e($c->telephone) : '' ?><br><br>
        <?= e($c->adresse) ?><br><?= e($c->code_postal . ' ' . $c->ville) ?><br><?= e($c->pays) ?>
      </address>
      <?php if ($c->note !== ''): ?><p style="margin-top:1rem"><strong>Note :</strong> <?= nl2br(e($c->note)) ?></p><?php endif; ?>
      <p class="texte-doux texte-petit" style="margin-top:1rem">Passée le <?= e(dateFr($c->created_at)) ?> à <?= e(date('H:i', strtotime($c->created_at))) ?></p>
    </section>
  </div>
</div>

</main>
</body>
</html>
