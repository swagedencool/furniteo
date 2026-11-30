<?php
// En-tête commun. Avant d'inclure : $titre (string), $pageActive (slug de catégorie, 'nouveautes', 'compte'…),
// optionnel : $description, $classeBody.
require_once __DIR__ . "/icones.php";

$titre = $titre ?? 'Mobilier contemporain';
$pageActive = $pageActive ?? '';
$nbPanier = panierNombre();
$client = clientConnecte();
$navCategories = [
    ['nouveautes', 'Nouveautés', url('boutique.php?nouveautes=1')],
    ['assises', 'Assises', url('boutique.php?categorie=assises')],
    ['tables', 'Tables', url('boutique.php?categorie=tables')],
    ['luminaires', 'Luminaires', url('boutique.php?categorie=luminaires')],
    ['objets', 'Objets', url('boutique.php?categorie=objets')],
    ['collections', 'Collections', url('collections.php')],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> · furniteo</title>
  <meta name="description" content="<?= e($description ?? "Mobilier présent, jamais bruyant. Dessiné à Copenhague, fabriqué lentement par des ateliers européens.") ?>">
  <meta name="theme-color" content="#f2efe8">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <!-- Toutes les feuilles de style du site, regroupées et compressées (voir assets/paquet.php) -->
  <link rel="stylesheet" href="<?= e(paquet('css')) ?>">
  <?php if (!empty($meta)) echo $meta; ?>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='6' fill='%231a1a18'/><text x='16' y='22' font-family='Arial' font-size='18' font-weight='600' fill='%23f2efe8' text-anchor='middle'>f</text></svg>">
  <script nonce="<?= e(nonceCsp()) ?>">
    // ?capture : rendu figé pour les captures d'écran (vidéo de présentation) : ni intro, ni apparitions.
    var captureEcran = /[?&]capture\b/.test(location.search);
    // Le JavaScript est disponible : les effets d'apparition peuvent masquer les éléments au départ.
    if (!captureEcran) document.documentElement.classList.add('js');
    else document.addEventListener('DOMContentLoaded', function () {
      // En capture, toutes les images se chargent tout de suite (pas de chargement différé)
      document.querySelectorAll('img[loading="lazy"]').forEach(function (i) { i.loading = 'eager'; });
    });
    // Intro du logo : une seule fois par session, jamais si l'utilisateur limite les animations.
    // Posé avant l'affichage pour éviter de voir le site une fraction de seconde.
    try {
      if (!captureEcran && !sessionStorage.getItem('furniteo-intro') && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.documentElement.classList.add('avec-intro');
      }
    } catch (e) {}
  </script>
  <script src="<?= e(paquet('js')) ?>" defer></script>
</head>
<body class="<?= e($classeBody ?? '') ?>" data-base="<?= e(base()) ?>" data-csrf="<?= e(csrfToken()) ?>">
<div class="intro" id="intro" aria-hidden="true">
  <canvas></canvas>
  <button class="intro__passer" type="button" tabindex="-1">Passer</button>
</div>
<a class="lien-evitement" href="#contenu">Aller au contenu</a>

<div class="topbar">
  <div class="conteneur topbar__inner">
    <span>Édition 04 — Automne / Hiver 2026</span>
    <span class="topbar__centre">−10 % sur ta première commande avec le code <strong>BIENVENUE10</strong></span>
    <span class="topbar__droite"><a href="<?= e(url('suivi.php')) ?>">Suivre ma commande</a> · Livraison offerte en Europe</span>
  </div>
</div>

<header class="entete" id="entete">
  <div class="conteneur entete__inner">
    <button class="entete__burger icone-btn" type="button" aria-expanded="false" aria-controls="nav-principale" data-menu>
      <?= icone('menu', 22) ?><span class="sr">Ouvrir le menu</span>
    </button>

    <a class="logo" href="<?= e(url()) ?>">furniteo</a>

    <nav class="nav" id="nav-principale" aria-label="Catégories">
      <ul>
        <?php foreach ($navCategories as [$cle, $libelle, $lien]): ?>
          <li><a href="<?= e($lien) ?>"<?= $pageActive === $cle ? ' aria-current="page"' : '' ?>><?= e($libelle) ?></a></li>
        <?php endforeach; ?>
        <li class="nav__mobile-only"><a href="<?= e(url('favoris.php')) ?>">Favoris</a></li>
        <li class="nav__mobile-only"><a href="<?= e(url($client ? 'compte/' : 'compte/connexion.php')) ?>"><?= $client ? 'Mon compte' : 'Se connecter' ?></a></li>
      </ul>
    </nav>

    <div class="entete__actions">
      <a class="icone-btn" href="<?= e(url('boutique.php')) ?>#recherche" data-ouvrir-recherche aria-controls="panneau-recherche" aria-expanded="false">
        <?= icone('recherche') ?><span class="sr">Rechercher</span>
      </a>
      <a class="icone-btn entete__masque-mobile" href="<?= e(url($client ? 'compte/' : 'compte/connexion.php')) ?>"<?= $pageActive === 'compte' ? ' aria-current="page"' : '' ?>>
        <?= icone('compte') ?><span class="sr"><?= $client ? 'Mon compte (' . e($client['prenom']) . ')' : 'Se connecter' ?></span>
      </a>
      <a class="icone-btn entete__masque-mobile" href="<?= e(url('favoris.php')) ?>"<?= $pageActive === 'favoris' ? ' aria-current="page"' : '' ?>>
        <?= icone('favori') ?><span class="sr">Favoris</span>
      </a>
      <a class="icone-btn panier-lien" href="<?= e(url('panier.php')) ?>"<?= $pageActive === 'panier' ? ' aria-current="page"' : '' ?>>
        <?= icone('panier') ?>
        <span class="panier-lien__nb" data-panier-nb><?= (int) $nbPanier ?></span>
        <span class="sr">article(s) dans le panier</span>
      </a>
    </div>
  </div>

  <div class="recherche" id="panneau-recherche" hidden>
    <form class="conteneur recherche__form" action="<?= e(url('boutique.php')) ?>" method="get" role="search">
      <label class="sr" for="recherche-q">Rechercher un produit</label>
      <?= icone('recherche') ?>
      <input id="recherche-q" name="q" type="search" placeholder="Rechercher une pièce, une matière…" autocomplete="off"
             aria-autocomplete="list" aria-controls="recherche-suggestions" data-recherche>
      <button class="icone-btn" type="button" data-fermer-recherche><?= icone('fermer') ?><span class="sr">Fermer la recherche</span></button>
    </form>
    <div class="conteneur">
      <ul class="recherche__suggestions" id="recherche-suggestions" role="listbox" aria-label="Suggestions" hidden></ul>
      <p class="recherche__etat" role="status" aria-live="polite" data-recherche-etat></p>
    </div>
  </div>
</header>

<div class="tiroir-fond" data-tiroir-fond hidden></div>
<aside class="tiroir" id="mini-panier" aria-labelledby="mini-panier-titre" role="dialog" aria-modal="true" hidden data-tiroir>
  <div class="tiroir__tete">
    <h2 id="mini-panier-titre">Ton panier</h2>
    <button class="icone-btn" type="button" data-fermer-tiroir><?= icone('fermer') ?><span class="sr">Fermer le panier</span></button>
  </div>
  <div class="tiroir__corps" data-tiroir-corps aria-live="polite"></div>
</aside>

<div class="toast" role="status" aria-live="polite" data-toast hidden></div>

<main id="contenu" tabindex="-1">
<?php if (!empty($_SESSION['flash'])): ?><div class="conteneur"><?php afficherFlash(); ?></div><?php endif; ?>
