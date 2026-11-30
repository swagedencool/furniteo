<?php
require_once __DIR__ . "/config/boutique.php";

$matieres = [
    ['Chêne et noyer FSC', 'assets/img/matiere-bois.jpg', 1024, 512,
     "Des bois certifiés FSC, sélectionnés planche par planche pour leur veinage. Jamais teintés pour imiter une autre essence : un chêne reste un chêne.",
     ['Origine' => 'Forêts gérées, France et Slovénie', 'Atelier' => 'Cantù, Italie', 'Finition' => 'Huile naturelle, sans solvant', 'Durée de vie' => 'Plusieurs générations'], 'chêne'],
    ['Pierre de lave et travertin', 'assets/img/matiere-pierre.jpg', 593, 505,
     "Extraites en Europe à moins de 300 km de l'atelier qui les façonne. Adoucies plutôt que polies, pour garder la texture et la lumière naturelle de la pierre.",
     ['Origine' => 'Auvergne (lave), Toscane (travertin)', 'Atelier' => 'Carrare, Italie', 'Finition' => 'Adoucie, hydrofuge minéral', 'Durée de vie' => 'Illimitée'], 'pierre'],
    ['Bouclé et laine', 'assets/img/matiere-boucle.jpg', 632, 551,
     "Un bouclé dense, tissé à partir de laines européennes non mulesées. Il résiste au boulochage et se patine avec douceur.",
     ['Origine' => 'Laine portugaise et néo-zélandaise', 'Atelier' => 'Guimarães, Portugal', 'Résistance' => '60 000 tours Martindale', 'Entretien' => 'Housses déhoussables'], 'bouclé'],
    ['Cuir tanné végétal', 'assets/img/matiere-cuir.jpg', 410, 328,
     "Des peaux pleine fleur, sous-produits de l'élevage alimentaire, tannées aux extraits d'écorce. Sans chrome, elles se patinent au lieu de s'user.",
     ['Origine' => 'Toscane, Italie', 'Tannage' => 'Végétal, 40 jours en fosse', 'Certification' => 'Leather Working Group', 'Entretien' => 'Baume nourrissant 2 fois/an'], 'cuir'],
    ['Bronze coulé à la main', 'assets/img/raku-floor-lamp.jpg', 848, 1264,
     "Coulé à la cire perdue puis patiné à la main. Chaque pièce porte la trace de son moule et ne ressemble à aucune autre.",
     ['Origine' => 'Bronze recyclé à 85 %', 'Fonderie' => 'Pietrasanta, Italie', 'Technique' => 'Cire perdue', 'Finition' => 'Patine brune à chaud'], 'bronze'],
    ['Papier washi et bambou', 'assets/img/suspension-lune.jpg', 1264, 848,
     "Un papier de fibres de mûrier tendu sur une structure de bambou. Il diffuse une lumière chaude, jamais éblouissante.",
     ['Origine' => 'Gifu, Japon', 'Atelier' => 'Artisans papetiers', 'Ampoule' => 'LED E27, 2 700 K', 'Entretien' => 'Plumeau doux uniquement'], 'washi'],
];

$ateliers = [
    ['Cantù', 'Italie', 'Cintrage et menuiserie du bois massif', 'Depuis 2018'],
    ['Carrare', 'Italie', 'Taille et adoucissage de la pierre', 'Depuis 2019'],
    ['Pietrasanta', 'Italie', 'Fonderie d\'art, bronze à la cire perdue', 'Depuis 2021'],
    ['Guimarães', 'Portugal', 'Tissage du bouclé et des laines', 'Depuis 2018'],
    ['Santa Croce', 'Italie', 'Tannerie végétale', 'Depuis 2020'],
    ['Copenhague', 'Danemark', 'Prototypes, contrôle qualité, réparations', 'Siège'],
];

$etapes = [
    ['Sélection', "Chaque lot de matière est choisi sur place, jamais sur catalogue."],
    ['Façonnage', "Les gestes difficiles restent manuels : cintrage, taille, couture."],
    ['Finition', "Huiles, cires et patines naturelles, sans vernis plastique."],
    ['Contrôle', "Chaque pièce est inspectée et signée par l'artisan qui l'a terminée."],
    ['Suivi', "Pièces détachées et réparations garanties pendant au moins dix ans."],
];

$titre = 'Charte des matières';
$description = "Bois FSC, pierre traçable, bouclé, cuir végétal : l'origine et l'entretien de chaque matière furniteo.";
require __DIR__ . "/includes/header.php";
?>

<header class="heros-page">
  <img src="<?= e(url('assets/img/atelier.jpg')) ?>" alt="" width="848" height="1264" fetchpriority="high" style="object-position:center 35%">
  <div class="heros-page__carte">
    <ol class="fil" aria-label="Fil d'Ariane"><li><a href="<?= e(url()) ?>">Accueil</a></li><li aria-current="page">Matières</li></ol>
    <h1>Rien de caché.<br>Rien de précipité.</h1>
    <p>Notre charte des matières : d'où vient chaque bois, chaque pierre, chaque fil, qui les travaille, et comment les faire durer.</p>
  </div>
</header>

<dl class="engagements">
  <div class="verre"><dt><strong>100 %</strong></dt><dd><span>des bois certifiés FSC</span></dd></div>
  <div class="verre"><dt><strong>300 km</strong></dt><dd><span>rayon maximal entre carrière et atelier</span></dd></div>
  <div class="verre"><dt><strong>0</strong></dt><dd><span>teinture imitant une autre essence</span></dd></div>
  <div class="verre"><dt><strong>10 ans</strong></dt><dd><span>de pièces détachées garanties</span></dd></div>
</dl>

<section class="section" aria-labelledby="matieres-titre">
  <div class="conteneur">
    <div class="tete-section"><p class="surtitre">Nos matières</p><span class="tete-section__num">/ 01</span></div>
    <div class="section__intro">
      <h2 class="titre-l" id="matieres-titre">Choisies pour le toucher, l'usure et la réparation.</h2>
      <p class="texte-doux texte-petit" style="max-width:24em">Six familles de matières, toutes tracées jusqu'à leur origine.</p>
    </div>
    <div class="grille-matieres">
      <?php foreach ($matieres as [$nom, $image, $l, $h, $texte, $details, $q]): ?>
        <article class="carte-matiere verre">
          <img src="<?= e(url($image)) ?>" alt="" width="<?= $l ?>" height="<?= $h ?>" loading="lazy" decoding="async">
          <div class="carte-matiere__corps">
            <h3><?= e($nom) ?></h3>
            <p><?= e($texte) ?></p>
            <dl><?php foreach ($details as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd><?php endforeach; ?></dl>
            <a class="lien-fleche" href="<?= e(url('boutique.php?q=' . rawurlencode($q))) ?>">Voir les pièces<span class="sr"> en <?= e($nom) ?></span> <?= icone('fleche', 14) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--sable" aria-labelledby="fabrication-titre">
  <div class="conteneur">
    <div class="tete-section"><p class="surtitre">Fabrication</p><span class="tete-section__num">/ 02</span></div>
    <h2 class="titre-l" id="fabrication-titre" style="margin-bottom:2rem">Cinq étapes, aucune raccourcie.</h2>
    <ol class="etapes-fabrication">
      <?php foreach ($etapes as [$t, $txt]): ?><li class="verre"><strong><?= e($t) ?></strong><span><?= e($txt) ?></span></li><?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="section section--encre" aria-labelledby="ateliers-titre">
  <div class="conteneur faq">
    <div>
      <div class="tete-section"><p class="surtitre">Traçabilité</p><span class="tete-section__num" style="color:var(--gris-clair)">/ 03</span></div>
      <h2 class="titre-l" id="ateliers-titre">Nos ateliers partenaires.</h2>
      <p style="color:#cfccc2;margin-top:1.25rem;max-width:30em">Chaque fiche produit indique l'atelier qui fabrique la pièce. Nous visitons chacun d'eux au moins deux fois par an.</p>
      <ul class="labels">
        <?php foreach (['FSC® bois certifiés', 'Leather Working Group', 'OEKO-TEX® Standard 100', 'Conforme REACH'] as $label): ?>
          <li class="verre-sombre"><?= e($label) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="tableau-defile">
      <table class="ateliers">
        <caption class="sr">Ateliers partenaires</caption>
        <thead><tr><th scope="col">Ville</th><th scope="col">Pays</th><th scope="col">Savoir-faire</th><th scope="col">Partenaire</th></tr></thead>
        <tbody>
          <?php foreach ($ateliers as $a): ?><tr><td><?= e($a[0]) ?></td><td><?= e($a[1]) ?></td><td><?= e($a[2]) ?></td><td><?= e($a[3]) ?></td></tr><?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="entretien-titre">
  <div class="conteneur faq">
    <div class="faq__intro">
      <p class="surtitre" style="margin-bottom:1rem">Entretien / 04</p>
      <h2 class="titre-l" id="entretien-titre">Faire durer chaque pièce.</h2>
      <p>Quelques gestes suffisent. Pour tout le reste, notre atelier de Copenhague répare et reconditionne.</p>
      <a class="btn btn--contour" href="<?= e(url('contact.php?sujet=retour')) ?>" style="margin-top:1.5rem">Demander une réparation</a>
    </div>
    <div class="faq__liste">
      <?php
      $soins = [
          ['Bois massif', "Dépoussiérer avec un chiffon sec. Nourrir à l'huile naturelle une à deux fois par an. Essuyer immédiatement les liquides."],
          ['Pierre', "Un chiffon humide et un savon au pH neutre. Éviter le vinaigre, le citron et les produits acides."],
          ['Bouclé et textiles', "Aspirer avec une brosse douce chaque semaine. Tamponner les taches sans frotter. Housses lavables à 30 °C."],
          ['Cuir', "Épousseter, puis appliquer un baume nourrissant deux fois par an. Éloigner des sources de chaleur directe."],
          ['Bronze', "Un chiffon doux et sec. La patine évolue avec le temps : c'est voulu."],
      ];
      foreach ($soins as $i => [$q, $r]): ?>
        <details<?= $i === 0 ? ' open' : '' ?>>
          <summary><small>0<?= $i + 1 ?></small><span><?= e($q) ?></span><span class="si-ferme"><?= icone('plus', 16) ?></span><span class="si-ouvert"><?= icone('moins', 16) ?></span></summary>
          <p><?= e($r) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . "/includes/footer.php"; ?>
