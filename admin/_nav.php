<?php
// En-tête commun des pages admin. Avant d'inclure : $titre, $pageActive ('tableau', 'produits', 'commandes', 'clients').
require_once __DIR__ . "/../includes/icones.php";
$pageActive = $pageActive ?? '';
$liensAdmin = [
    'tableau' => ['Tableau de bord', 'index.php'],
    'produits' => ['Produits', 'produits.php'],
    'commandes' => ['Commandes', 'commandes.php'],
    'clients' => ['Clients', 'clients.php'],
    'promos' => ['Codes promo', 'promos.php'],
    'messages' => ['Messages', 'messages.php'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title><?= e($titre ?? 'Admin') ?> · Admin furniteo</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(paquet('css')) ?>">
  <script src="<?= e(paquet('js')) ?>" defer></script>
</head>
<body class="admin" data-base="<?= e(base()) ?>">
<a class="lien-evitement" href="#contenu">Aller au contenu</a>
<header class="entete">
  <div class="conteneur entete__inner">
    <a class="logo" href="index.php">furniteo <span class="admin__tag">admin</span></a>
    <nav class="admin__nav" aria-label="Administration">
      <ul>
        <?php foreach ($liensAdmin as $cle => [$libelle, $lien]): ?>
          <li><a href="<?= $lien ?>"<?= $pageActive === $cle ? ' aria-current="page"' : '' ?>><?= e($libelle) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <div class="entete__actions">
      <a class="btn btn--contour btn--petit" href="<?= e(url()) ?>" target="_blank" rel="noopener">Voir le site</a>
      <form method="post" action="deconnexion.php">
        <?= csrfChamp() ?>
        <button type="submit" class="btn btn--petit">Se déconnecter</button>
      </form>
    </div>
  </div>
</header>
<main id="contenu" tabindex="-1" class="conteneur admin__main">
  <?php afficherFlash(); ?>
