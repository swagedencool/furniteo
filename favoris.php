<?php
require_once __DIR__ . "/config/boutique.php";

$favoris = produitsParIds(favorisIds());
$client = clientConnecte();

$titre = 'Favoris';
$pageActive = 'favoris';
require __DIR__ . "/includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <h1 tabindex="-1">Favoris</h1>
    <p><?= count($favoris) ?> pièce<?= count($favoris) > 1 ? 's' : '' ?> mise<?= count($favoris) > 1 ? 's' : '' ?> de côté.
      <?php if (!$client && $favoris): ?>
        <a href="<?= e(url('compte/connexion.php?retour=favoris.php')) ?>">Connecte-toi</a> pour les retrouver sur tous tes appareils.
      <?php endif; ?>
    </p>
  </div>
</div>

<div class="conteneur" style="padding-top:2.5rem;padding-bottom:var(--section)">
  <?php if (!$favoris): ?>
    <div class="vide">
      <h2>Aucun favori pour l'instant.</h2>
      <p>Touche l'icône signet sur une pièce pour la retrouver ici.</p>
      <a class="btn" href="<?= e(url('boutique.php')) ?>">Explorer la collection</a>
    </div>
  <?php else: ?>
    <div class="grille-produits" data-liste-favoris>
      <?php foreach ($favoris as $p): require __DIR__ . "/includes/carte-produit.php"; endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . "/includes/footer.php"; ?>
