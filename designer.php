<?php
// Page designer. Contenu éditorial de démonstration (projet de test).
require_once __DIR__ . "/config/boutique.php";

$designers = [
    'philippe-starck' => [
        'nom' => 'Philippe Starck',
        'accroche' => "façonne l'espace autour de nous.",
        'role' => 'Designer · Paris, France',
        'photo' => 'assets/img/designer-portrait.jpg',
        'photo_atelier' => 'assets/img/designer-atelier.jpg',
        'identite' => [
            'Pratique' => 'Design, architecture intérieure',
            'Avec furniteo depuis' => '2024',
            'Collection' => 'Línea',
            'Atelier partenaire' => 'Cantù, Italie',
        ],
        'citation' => "« Une chaise n'est jamais seulement une chaise. C'est une invitation à faire une pause, à se tourner vers quelqu'un, à rester. »",
        'bio' => [
            "Sa pratique navigue entre sculpture et usage. Depuis des décennies, il dessine des objets qui cherchent la forme la plus juste pour un geste quotidien : s'asseoir, poser, éclairer.",
            "Pour furniteo, il a choisi de partir d'une seule ligne. Une ligne qui descend du dossier, devient pied, puis assise, et qu'on peut suivre du doigt sans jamais la perdre.",
            "La collection Línea a été développée pendant deux ans avec un atelier de cintrage du bois à Cantù. Chaque pièce se démonte sans outil, se répare et se transmet.",
            "« Le meilleur compliment pour un meuble, c'est qu'on l'oublie. Qu'il soit là, utile, honnête, et qu'il vieillisse avec ceux qui l'utilisent. »",
        ],
        'frise' => [
            ['2022', 'Première rencontre', "Une visite de l'atelier de Cantù, et une conversation sur le bois cintré qui dure toute la nuit."],
            ['2023', 'Prototypes', "Douze versions de la chaise Línea, testées dans de vrais intérieurs à Copenhague, Paris et Milan."],
            ['2024', 'Le tabouret Papillon', "Deux ailes de chêne assemblées par des tenons apparents : la pièce qui fixe le langage de la collection."],
            ['2026', 'Lancement de Línea', "Édition de lancement : chaise, tabouret et tabouret haut, disponibles dans toute l'Europe."],
        ],
        'entretien' => [
            ["Pourquoi le bois cintré ?", "Parce qu'il garde la mémoire du geste. On chauffe, on plie, et la matière accepte la forme sans qu'on la force. C'est une technique ancienne, presque oubliée, et parfaitement moderne."],
            ["Qu'est-ce qu'un meuble réussi ?", "Un meuble qu'on peut comprendre en le regardant. On voit comment il tient, comment il se répare. Rien n'est caché."],
            ["Un conseil pour composer une pièce ?", "Commencer par l'endroit où l'on s'assoit. Tout le reste s'organise autour de ce point : la lumière, la table, le passage."],
        ],
        'collection' => 'linea',
    ],
];

$slug = (string) ($_GET['slug'] ?? 'philippe-starck');
$d = $designers[$slug] ?? null;
if (!$d) {
    http_response_code(404);
    header("Location: " . url('page.php?p=introuvable'));
    exit;
}
$pieces = produitsDesigner($d['nom']);
$coll = collection($d['collection']);

$titre = $d['nom'];
$description = $d['nom'] . ' ' . $d['accroche'];
require __DIR__ . "/includes/header.php";
?>

<div class="conteneur designer-heros">
  <div class="designer-heros__titre verre">
    <div>
      <ol class="fil" aria-label="Fil d'Ariane">
        <li><a href="<?= e(url()) ?>">Accueil</a></li>
        <li><a href="<?= e(url('page.php?p=designers')) ?>">Designers</a></li>
        <li aria-current="page"><?= e($d['nom']) ?></li>
      </ol>
      <p class="surtitre surtitre--rouille" style="margin-top:1.5rem"><?= e($d['role']) ?></p>
      <h1 style="margin-top:1rem"><?= e($d['nom']) ?></h1>
      <p class="titre-m" style="margin-top:1rem;color:var(--encre-2)"><?= e($d['accroche']) ?></p>
    </div>
    <dl class="fiche-identite">
      <?php foreach ($d['identite'] as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?>
    </dl>
  </div>
  <div class="designer-heros__photo">
    <img src="<?= e(url($d['photo'])) ?>" alt="Portrait de <?= e($d['nom']) ?>" width="552" height="556" fetchpriority="high">
  </div>
</div>

<section class="section" aria-label="Citation">
  <div class="conteneur">
    <blockquote class="citation-geante"><?= e($d['citation']) ?></blockquote>
    <p>— <?= e($d['nom']) ?></p>
  </div>
</section>

<section class="section section--sable" aria-labelledby="bio-titre">
  <div class="conteneur">
    <div class="tete-section"><h2 class="surtitre" id="bio-titre">Portrait</h2><span class="tete-section__num">/ 01</span></div>
    <div class="intro-editoriale" style="padding:0">
      <img src="<?= e(url($d['photo_atelier'])) ?>" alt="<?= e($d['nom']) ?> avec les tabourets Papillon et Ruban" width="2000" height="1333" loading="lazy" decoding="async" style="border-radius:var(--rayon-l);width:100%;height:100%;object-fit:cover;min-height:340px">
      <div>
        <p class="grand"><?= e($d['bio'][0]) ?></p>
        <div class="colonnes">
          <?php foreach (array_slice($d['bio'], 1) as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($pieces): ?>
<section class="section" aria-labelledby="pieces-titre">
  <div class="conteneur">
    <div class="tete-section"><p class="surtitre">Ses pièces pour furniteo</p><span class="tete-section__num">/ 02</span></div>
    <div class="section__intro">
      <h2 class="titre-l" id="pieces-titre">La collection <?= e($coll->nom ?? '') ?>.</h2>
      <?php if ($coll): ?><a class="lien-fleche" href="<?= e(url('collection.php?slug=' . $coll->slug)) ?>">Découvrir l'univers <?= e($coll->nom) ?> <?= icone('fleche', 16) ?></a><?php endif; ?>
    </div>
    <div class="grille-produits grille-produits--3">
      <?php foreach ($pieces as $p): require __DIR__ . "/includes/carte-produit.php"; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section section--pierre" aria-labelledby="frise-titre">
  <div class="conteneur faq">
    <div class="faq__intro">
      <p class="surtitre" style="margin-bottom:1rem">Parcours / 03</p>
      <h2 class="titre-l" id="frise-titre">De la première esquisse au lancement.</h2>
    </div>
    <ol class="frise">
      <?php foreach ($d['frise'] as [$annee, $titreEtape, $texte]): ?>
        <li class="verre"><b><?= e($annee) ?></b><div><strong><?= e($titreEtape) ?></strong><span><?= e($texte) ?></span></div></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="section" aria-labelledby="entretien-titre">
  <div class="conteneur faq">
    <div class="faq__intro">
      <p class="surtitre" style="margin-bottom:1rem">Entretien / 04</p>
      <h2 class="titre-l" id="entretien-titre">Trois questions à <?= e($d['nom']) ?>.</h2>
    </div>
    <dl class="entretien">
      <?php foreach ($d['entretien'] as [$q, $r]): ?><div class="verre"><dt><?= e($q) ?></dt><dd><?= e($r) ?></dd></div><?php endforeach; ?>
    </dl>
  </div>
  <p class="mention-fictive conteneur">Contenu éditorial de démonstration : biographie, entretien et collaboration sont fictifs (projet de test).</p>
</section>

<?php require __DIR__ . "/includes/footer.php"; ?>
