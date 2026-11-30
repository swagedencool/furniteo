<?php
require_once __DIR__ . "/config/boutique.php";

$liste = collections();

$titre = 'Collections';
$pageActive = 'collections';
require __DIR__ . "/includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <ol class="fil" aria-label="Fil d'Ariane"><li><a href="<?= e(url()) ?>">Accueil</a></li><li aria-current="page">Collections</li></ol>
    <h1>Collections</h1>
    <p>Chaque collection est développée sur plusieurs années avec un atelier unique, puis reste au catalogue aussi longtemps qu'elle le mérite.</p>
  </div>
</div>

<div class="conteneur" style="padding-top:2.5rem;padding-bottom:var(--section)">
  <?php if (!$liste): ?>
    <div class="vide"><h2>Aucune collection pour le moment.</h2><a class="btn" href="<?= e(url('boutique.php')) ?>">Voir toutes les pièces</a></div>
  <?php else: ?>
    <div class="cartes-collections">
      <?php foreach ($liste as $a): ?>
        <a class="carte-collection" href="<?= e(url('collection.php?slug=' . $a->slug)) ?>" style="min-height:560px">
          <img src="<?= e(url($a->image)) ?>" alt="" width="1024" height="1024" loading="lazy" decoding="async">
          <span class="carte-collection__texte"><small><?= e($a->saison) ?></small><strong><?= e($a->nom) ?></strong><span><?= (int) $a->nb ?> pièces · <?= e($a->accroche) ?></span></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . "/includes/footer.php"; ?>
