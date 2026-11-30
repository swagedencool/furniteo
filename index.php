<?php
require_once __DIR__ . "/config/boutique.php";

$nouveautes = nouveautes(4);
$cats = [];
foreach (categories() as $c) {
    $cats[$c->slug] = $c;
}
$vedette = produit('arc-no-02-canape-modulable');
$linea = produit('linea-chaise');

$titre = 'Mobilier contemporain';
require __DIR__ . "/includes/header.php";
?>

<section class="heros" aria-labelledby="heros-titre">
  <div class="conteneur heros__haut">
    <h1 class="heros__marque" id="heros-titre">furniteo</h1>
    <div class="heros__texte">
      <p>Un mobilier présent, jamais bruyant. Dessiné à Copenhague et fabriqué lentement par des ateliers partout en Europe.</p>
      <a class="btn" href="<?= e(url('boutique.php')) ?>">Explorer la collection <?= icone('fleche-haut', 16) ?></a>
    </div>
  </div>
  <div class="heros__media">
    <img src="<?= e(url('assets/img/hero-arc-sofa.jpg')) ?>" alt="Le canapé modulable Arc No. 02 en bouclé, dans un salon en béton face à la mer" width="1584" height="672" fetchpriority="high">
    <div class="conteneur heros__legende">
      <?php if ($vedette): ?>
        <a href="<?= e(urlProduit($vedette)) ?>">
          <strong><?= e($vedette->nom) ?></strong>
          <span><?= e($vedette->sous_titre) ?> · à partir de <?= e(prix($vedette->prix)) ?></span>
        </a>
      <?php endif; ?>
      <div class="heros__compteur" aria-hidden="true"><span>01</span><i></i><span>04</span></div>
    </div>
  </div>
</section>

<section class="manifeste" aria-labelledby="manifeste-titre">
  <div class="conteneur">
    <div class="tete-section">
      <h2 class="surtitre" id="manifeste-titre">Le point de vue furniteo</h2>
      <span class="tete-section__num">/ 01</span>
    </div>
    <div class="manifeste__grille">
      <p class="surtitre surtitre--rouille">Vivre avec soin</p>
      <p class="manifeste__phrase">Nous fabriquons les héritages de demain : sculpturaux dans leur silhouette, généreux à l'usage, honnêtes dans chaque matière.</p>
    </div>
    <div class="chiffres">
      <div><p>Fondée à Copenhague en 2018. Chaque édition se développe sur des années, pas des saisons, et reste dans la collection aussi longtemps qu'elle le mérite.</p></div>
      <dl><dt>26</dt><dd>Ateliers indépendants</dd></dl>
      <dl><dt>14</dt><dd>Pays livrés</dd></dl>
      <dl><dt>10 ans</dt><dd>Garantie structure</dd></dl>
    </div>
  </div>
</section>

<section class="section section--sable" aria-labelledby="nouveautes-titre">
  <div class="conteneur">
    <div class="tete-section">
      <p class="surtitre">Nouveautés</p>
      <span class="tete-section__num">/ 02</span>
    </div>
    <div class="section__intro">
      <h2 class="titre-l" id="nouveautes-titre">Un nouveau langage du confort.</h2>
      <a class="lien-fleche" href="<?= e(url('boutique.php?nouveautes=1')) ?>">Voir toutes les nouveautés <?= icone('fleche', 16) ?></a>
    </div>
    <div class="grille-produits">
      <?php foreach ($nouveautes as $p): ?>
        <?php require __DIR__ . "/includes/carte-produit.php"; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--pierre" aria-labelledby="histoire-titre">
  <div class="conteneur">
    <div class="tete-section">
      <p class="surtitre">Histoire de collection · Serein 04</p>
      <span class="tete-section__num">/ 03</span>
    </div>
    <div class="histoire__titre">
      <h2 id="histoire-titre">L'espace entre l'objet et l'architecture</h2>
      <p>A/H 2026<br>Copenhague — Minorque</p>
    </div>
    <div class="histoire__grille">
      <img src="<?= e(url('assets/img/serein-living.jpg')) ?>" alt="Canapé et fauteuils Serein en cuir cognac dans un salon en béton brut" width="1024" height="1024" loading="lazy" decoding="async">
      <div class="histoire__cote">
        <img src="<?= e(url('assets/img/pebble-chair.jpg')) ?>" alt="Fauteuil Pebble en bouclé près d'une fenêtre" width="1264" height="848" loading="lazy" decoding="async">
        <div>
          <h3>Une géométrie douce pour des pièces qui respirent.</h3>
          <p>Serein est une étude d'horizons bas, de courbes généreuses et de matières qui embellissent au toucher. Chaque pièce occupe l'espace sans le remplir.</p>
          <a class="btn btn--contour" href="<?= e(url('collection.php?slug=serein')) ?>">Découvrir la collection Serein <?= icone('fleche-haut', 16) ?></a>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="categories-titre">
  <div class="conteneur">
    <div class="tete-section">
      <p class="surtitre">Explorer par catégorie</p>
      <span class="tete-section__num">/ 04</span>
    </div>
    <div class="section__intro">
      <h2 class="titre-l" id="categories-titre">Pensé pour les rituels d'une pièce.</h2>
      <p class="texte-doux texte-petit" style="max-width:22em">Des pièces discrètement expressives, composées pour vivre ensemble ou seules.</p>
    </div>
    <div class="categories">
      <?php
      $tuiles = [
          ['assises', 'assets/img/serein-living.jpg', 'tuile--grande', 1024, 1024],
          ['tables', 'assets/img/cat-tables.jpg', '', 1264, 848],
          ['luminaires', 'assets/img/cat-lighting.jpg', '', 1264, 848],
      ];
      foreach ($tuiles as $i => [$slug, $image, $classe, $l, $h]):
          $c = $cats[$slug] ?? null;
          if (!$c) continue;
          if ($i === 1) echo '<div class="categories__droite">';
      ?>
        <a class="tuile <?= $classe ?>" href="<?= e(url('boutique.php?categorie=' . $slug)) ?>">
          <img src="<?= e(url($image)) ?>" alt="" width="<?= $l ?>" height="<?= $h ?>" loading="lazy" decoding="async">
          <span class="tuile__texte">
            <span><strong><?= e($c->nom) ?></strong><small><?= (int) $c->nb ?> pièce<?= $c->nb > 1 ? 's' : '' ?></small></span>
            <span class="tuile__fleche"><?= icone('fleche-haut', 14) ?></span>
          </span>
        </a>
      <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="section section--encre" aria-labelledby="matieres-titre">
  <div class="conteneur">
    <div class="tete-section">
      <p class="surtitre">Fabriqué en conscience</p>
      <span class="tete-section__num" style="color:var(--gris-clair)">/ 05</span>
    </div>
    <div class="matieres">
      <figure class="matieres__img" style="margin:0">
        <img src="<?= e(url('assets/img/atelier.jpg')) ?>" alt="Un artisan façonne une pièce de bois à la main dans un atelier" width="848" height="1264" loading="lazy" decoding="async">
        <figcaption>Cantù, Italie — façonnage de la structure Arc à la main</figcaption>
      </figure>
      <div class="matieres__corps">
        <h2 id="matieres-titre">Rien de caché.<br>Rien de précipité.</h2>
        <p>Nous travaillons avec de petits ateliers spécialisés, où le savoir des matières passe d'une paire de mains à l'autre. Chaque assemblage peut être compris, entretenu et réparé.</p>
        <ul class="liste-matieres">
          <li><small>01</small><strong>Chêne et noyer FSC</strong><span>Sélectionnés à la main, jamais teintés pour imiter une autre essence.</span></li>
          <li><small>02</small><strong>Pierre traçable</strong><span>Extraite en Europe et finie pour révéler la matière, pas la déguiser.</span></li>
          <li><small>03</small><strong>Garnissage naturel</strong><span>Laine, lin, cuir et bouclé choisis pour le toucher, l'usure et la réparation.</span></li>
        </ul>
        <a class="lien-fleche" href="<?= e(url('materiaux.php')) ?>">Lire notre charte des matières <?= icone('fleche', 16) ?></a>
      </div>
    </div>
  </div>
</section>

<section class="section section--sable" aria-labelledby="portrait-titre">
  <div class="conteneur">
    <div class="tete-section">
      <p class="surtitre">Portrait d'atelier</p>
      <span class="tete-section__num">/ 06</span>
    </div>
    <div class="portrait">
      <div class="portrait__texte">
        <h2 id="portrait-titre">Philippe Starck façonne l'espace autour de nous.</h2>
        <p class="surtitre surtitre--rouille">Designer · Paris, France</p>
        <blockquote>« Une chaise n'est jamais seulement une chaise. C'est une invitation à faire une pause, à se tourner vers quelqu'un, à rester. »</blockquote>
        <p>Sa pratique navigue entre sculpture et usage. Sa première collection pour furniteo suit une ligne continue à travers le chêne massif, le jonc tressé et le bronze coulé à la main.</p>
        <a class="lien-fleche" href="<?= e(url('designer.php?slug=philippe-starck')) ?>">Rencontrer le designer <?= icone('fleche', 16) ?></a>
      </div>
      <img class="portrait__grande" src="<?= e(url('assets/img/designer-portrait.jpg')) ?>" alt="Portrait du designer en veste noire à côté d'une vasque sculpturale" width="552" height="556" loading="lazy" decoding="async">
      <?php if ($linea): $p = $linea; ?>
        <div><?php require __DIR__ . "/includes/carte-produit.php"; ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="faq-titre">
  <div class="conteneur">
    <div class="tete-section">
      <p class="surtitre">Principes de design / FAQ</p>
      <span class="tete-section__num">/ 07</span>
    </div>
    <div class="faq">
      <div class="faq__intro">
        <h2 class="titre-l" id="faq-titre">Ce qui devrait être ordinaire.</h2>
        <p>Durabilité, transparence et service ne sont pas des options. C'est là que commence la beauté utile.</p>
      </div>
      <div class="faq__liste">
        <?php
        $faq = [
            ['Dessiné au-delà des saisons', "Nous ne publions une pièce que lorsqu'elle est aboutie. Chaque modèle reste disponible, réparable et suivi, plutôt que remplacé par la collection suivante."],
            ['Des matières à l\'origine connue', "Bois certifiés FSC, pierres extraites en Europe, textiles tracés jusqu'à la filature : chaque fiche produit indique la matière et son origine."],
            ['Conçu pour être réparé', "Assemblages mécaniques, housses déhoussables et pièces détachées disponibles pendant au moins dix ans."],
            ['Confort testé en conditions réelles', "Chaque assise est vécue pendant des mois dans de vrais intérieurs avant d'entrer en production."],
            ['Livré avec soin', "Livraison offerte partout en Europe, ou livraison en pièce avec installation et reprise des emballages."],
        ];
        foreach ($faq as $i => [$q, $r]): ?>
          <details<?= $i === 0 ? ' open' : '' ?>>
            <summary><small>0<?= $i + 1 ?></small><span><?= e($q) ?></span><span class="si-ferme"><?= icone('plus', 16) ?></span><span class="si-ouvert"><?= icone('moins', 16) ?></span></summary>
            <p><?= e($r) ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . "/includes/footer.php"; ?>
