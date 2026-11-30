<?php
require_once __DIR__ . "/config/boutique.php";

$p = produit((string) ($_GET['slug'] ?? ''));
if (!$p) {
    http_response_code(404);
    $titre = 'Pièce introuvable';
    require __DIR__ . "/includes/header.php";
    echo '<div class="confirmation"><h1>Cette pièce est introuvable.</h1><p class="texte-doux">Elle a peut-être quitté la collection, ou le lien est incomplet.</p>'
        . '<div class="actions-centre"><a class="btn" href="' . e(url('boutique.php')) . '">Voir la collection</a></div></div>';
    require __DIR__ . "/includes/footer.php";
    exit;
}

$client = clientConnecte();
$erreursAvis = [];

// ---------- Alerte de retour en stock ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'alerte') {
    verifierCsrf();
    $emailAlerte = trim((string) ($_POST['email'] ?? ''));
    if (!filter_var($emailAlerte, FILTER_VALIDATE_EMAIL)) {
        flash('danger', "Cette adresse e-mail n'est pas valide.");
    } else {
        flash('success', inscrireAlerte($p->id, mb_strtolower($emailAlerte))
            ? "C'est noté : nous t'écrirons dès le retour en stock de « {$p->nom} »."
            : "Tu es déjà inscrit·e pour cette pièce.");
    }
    header("Location: " . urlProduit($p));
    exit;
}

// ---------- Dépôt d'un avis ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'avis') {
    verifierCsrf();
    if (!$client) {
        flash('warning', "Connecte-toi pour laisser un avis.");
        header("Location: " . url('compte/connexion.php?retour=' . rawurlencode('produit.php?slug=' . $p->slug)));
        exit;
    }
    $note = filter_var($_POST['note'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    $commentaire = trim((string) ($_POST['commentaire'] ?? ''));
    if ($note === false) {
        $erreursAvis['note'] = "Choisis une note de 1 à 5.";
    }
    if (mb_strlen($commentaire) < 10 || mb_strlen($commentaire) > 1000) {
        $erreursAvis['commentaire'] = "Ton avis doit faire entre 10 et 1000 caractères.";
    }
    if (!$erreursAvis) {
        enregistrerAvis($p->id, clientId(), $note, $commentaire);
        flash('success', "Merci, ton avis est publié.");
        header("Location: " . urlProduit($p) . "#avis");
        exit;
    }
}

enregistrerVue($p->id);
$avis = avisProduit($p->id);
$dejaAvis = $client ? array_values(array_filter($avis, fn($a) => (int) $a->client_id === clientId()))[0] ?? null : null;
$aAchete = $client && aCommande(clientId(), $p->id);
$recos = recommandations([$p->id], 4);
$vus = recemmentVus($p->id, 4);
$dansPanier = panier()[$p->id] ?? 0;
$maxAjout = max(1, min(QTE_MAX_LIGNE - $dansPanier, $p->stock));
$favori = estFavori($p->id);
$images = produitImages($p);
$coll = null;
foreach (collections() as $cx) {
    if ((int) $cx->id === (int) $p->collection_id) {
        $coll = $cx;
    }
}
$ensemble = $coll ? array_values(array_filter(produitsCollection($coll->id), fn($x) => $x->id !== $p->id)) : [];
$urlAbsolue = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . urlProduit($p);

// Données structurées (résultats enrichis Google) + Open Graph
$jsonLd = [
    '@context' => 'https://schema.org', '@type' => 'Product',
    'name' => $p->nom, 'description' => $p->description, 'sku' => $p->reference ?: (string) $p->id,
    'image' => array_map(fn($i) => img($i->image), $images),
    'brand' => ['@type' => 'Brand', 'name' => 'furniteo'],
    'offers' => ['@type' => 'Offer', 'priceCurrency' => 'EUR', 'price' => number_format((float) $p->prix, 2, '.', ''),
        'availability' => $p->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => $urlAbsolue],
];
if ($p->nb_avis > 0) {
    $jsonLd['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $p->note_moyenne, 'reviewCount' => (int) $p->nb_avis];
}
$meta = '<link rel="canonical" href="' . e($urlAbsolue) . '">'
    . '<meta property="og:type" content="product"><meta property="og:title" content="' . e($p->nom) . ' · furniteo">'
    . '<meta property="og:image" content="' . e(img($p->image)) . '"><meta property="og:description" content="' . e(mb_substr($p->description, 0, 155)) . '">'
    . '<script type="application/ld+json">' . json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';

$titre = $p->nom;
$description = mb_substr($p->description, 0, 155);
$pageActive = $p->categorie_slug ?? '';
require __DIR__ . "/includes/header.php";
?>

<div class="conteneur fiche">
  <div class="galerie" data-galerie>
    <div class="galerie__principale">
      <img src="<?= e(img($images[0]->image)) ?>" alt="<?= e($images[0]->alt) ?>" width="900" height="1125" fetchpriority="high" data-galerie-image>
      <?php if (count($images) > 1): ?><span class="galerie__compteur" aria-hidden="true" data-galerie-compteur>1 / <?= count($images) ?></span><?php endif; ?>
    </div>
    <?php if (count($images) > 1): ?>
      <div class="galerie__vignettes" role="group" aria-label="Photos de <?= e($p->nom) ?>">
        <?php foreach ($images as $i => $im): ?>
          <button type="button" data-src="<?= e(img($im->image)) ?>" data-alt="<?= e($im->alt) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
            <img src="<?= e(img($im->image)) ?>" alt="" width="76" height="92" loading="lazy" decoding="async"><span class="sr">Photo <?= $i + 1 ?> : <?= e($im->alt) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="fiche__infos">
    <ol class="fil" aria-label="Fil d'Ariane">
      <li><a href="<?= e(url('boutique.php')) ?>">Collection</a></li>
      <?php if ($p->categorie_slug): ?><li><a href="<?= e(url('boutique.php?categorie=' . rawurlencode($p->categorie_slug))) ?>"><?= e($p->categorie_nom) ?></a></li><?php endif; ?>
      <li aria-current="page"><?= e($p->nom) ?></li>
    </ol>

    <?php if ($p->badge !== ''): ?><p class="surtitre surtitre--rouille"><?= e($p->badge) ?></p><?php endif; ?>
    <h1><?= e($p->nom) ?></h1>
    <p class="fiche__sous-titre"><?= e($p->sous_titre) ?><?= $p->reference !== '' ? ' · ' . e($p->reference) : '' ?></p>
    <p class="fiche__designer">Dessiné par
      <?php if ($p->designer === 'Philippe Starck'): ?><a href="<?= e(url('designer.php?slug=philippe-starck')) ?>"><?= e($p->designer) ?></a><?php else: ?><?= e($p->designer) ?><?php endif; ?>
    </p>

    <?php if ($p->nb_avis > 0): ?>
      <p class="fiche__note"><?= etoiles($p->note_moyenne) ?> <a href="#avis"><?= e(str_replace('.', ',', $p->note_moyenne)) ?>/5 · <?= (int) $p->nb_avis ?> avis</a></p>
    <?php endif; ?>

    <p class="fiche__prix"><?= e(prix($p->prix)) ?></p>
    <p class="fiche__desc"><?= nl2br(e($p->description)) ?></p>

    <?php if ($p->stock <= 0): ?>
      <p class="stock stock--epuise">Épuisé pour le moment</p>
    <?php elseif ($p->stock <= 3): ?>
      <p class="stock stock--bas">Plus que <?= (int) $p->stock ?> en stock</p>
    <?php else: ?>
      <p class="stock">En stock</p>
    <?php endif; ?>

    <?php if ($p->stock > 0): ?>
      <div class="livraison-estimee verre">
        <?= icone('camion', 20) ?>
        <p>Livraison estimée <strong><?= e(estimationLivraison($p->delai_jours)) ?></strong>
          <small>Offerte partout en Europe · <?= $p->delai_jours > 10 ? 'fabriquée à la commande dans notre atelier' : 'expédiée depuis Copenhague' ?></small></p>
      </div>
    <?php else: ?>
      <div class="alerte-stock verre">
        <p><strong>Cette pièce revient bientôt.</strong> Laisse ton e-mail, on te prévient dès son retour.</p>
        <form method="post" action="<?= e(urlProduit($p)) ?>">
          <?= csrfChamp() ?>
          <input type="hidden" name="action" value="alerte">
          <label class="sr" for="email-alerte">Adresse e-mail</label>
          <input class="input" id="email-alerte" name="email" type="email" autocomplete="email" required placeholder="Adresse e-mail" value="<?= e(clientConnecte()['email'] ?? '') ?>">
          <button class="btn btn--petit" type="submit">Me prévenir</button>
        </form>
      </div>
    <?php endif; ?>

    <div class="fiche__achat">
      <?php if ($p->stock > 0 && $dansPanier < min(QTE_MAX_LIGNE, $p->stock)): ?>
        <form action="<?= e(url('actions/panier.php')) ?>" method="post" data-ajout-panier style="display:contents">
          <?= csrfChamp() ?>
          <input type="hidden" name="action" value="ajouter">
          <input type="hidden" name="produit_id" value="<?= (int) $p->id ?>">
          <div class="quantite">
            <button type="button" data-qte="-1"><?= icone('moins', 16) ?><span class="sr">Diminuer la quantité</span></button>
            <label class="sr" for="qte">Quantité</label>
            <input id="qte" name="quantite" type="number" min="1" max="<?= $maxAjout ?>" value="1" inputmode="numeric">
            <button type="button" data-qte="1"><?= icone('plus', 16) ?><span class="sr">Augmenter la quantité</span></button>
          </div>
          <button class="btn" type="submit">Ajouter au panier</button>
        </form>
      <?php elseif ($p->stock > 0): ?>
        <a class="btn" href="<?= e(url('panier.php')) ?>" style="grid-column:1/3">Quantité maximale dans le panier · Voir le panier</a>
      <?php else: ?>
        <button class="btn" type="button" disabled style="grid-column:1/3">Épuisé</button>
      <?php endif; ?>
      <form action="<?= e(url('actions/favori.php')) ?>" method="post" data-favori>
        <?= csrfChamp() ?>
        <input type="hidden" name="produit_id" value="<?= (int) $p->id ?>">
        <input type="hidden" name="retour" value="<?= e(pageCourante()) ?>">
        <button class="icone-btn btn-favori" type="submit" aria-pressed="<?= $favori ? 'true' : 'false' ?>">
          <span class="si-off"><?= icone('favori') ?></span><span class="si-on"><?= icone('favori-plein') ?></span>
          <span class="sr">Ajouter aux favoris</span>
        </button>
      </form>
    </div>
    <?php if ($dansPanier > 0): ?>
      <p class="texte-doux texte-petit">Déjà <?= (int) $dansPanier ?> dans ton <a href="<?= e(url('panier.php')) ?>">panier</a>.</p>
    <?php endif; ?>

    <div class="fiche__outils">
      <button class="lien-outil" type="button" data-partager data-url="<?= e($urlAbsolue) ?>" data-titre="<?= e($p->nom) ?>"><?= icone('fleche-haut', 14) ?> Partager</button>
      <a class="lien-outil" href="<?= e(url('contact.php?sujet=produit&piece=' . rawurlencode($p->nom))) ?>">Une question sur cette pièce ?</a>
      <a class="lien-outil" href="<?= e(url('materiaux.php')) ?>">Matières et entretien</a>
    </div>

    <dl class="caracteristiques">
      <?php if ($p->matiere !== ''): ?><div><dt>Matières</dt><dd><?= e($p->matiere) ?></dd></div><?php endif; ?>
      <?php if ($p->dimensions !== ''): ?><div><dt>Dimensions</dt><dd><?= e($p->dimensions) ?></dd></div><?php endif; ?>
      <?php if ($p->reference !== ''): ?><div><dt>Référence</dt><dd><?= e($p->reference) ?></dd></div><?php endif; ?>
      <div><dt>Garantie</dt><dd>10 ans sur la structure</dd></div>
    </dl>

    <ul class="garanties">
      <li><?= icone('camion', 18) ?> Livraison offerte partout en Europe</li>
      <li><?= icone('retour', 18) ?> 30 jours pour changer d'avis</li>
      <li><?= icone('outil', 18) ?> Pièces détachées disponibles 10 ans</li>
    </ul>

    <?php if ($coll): ?>
      <a class="collection-encart verre" href="<?= e(url('collection.php?slug=' . $coll->slug)) ?>">
        <img src="<?= e(url($coll->image)) ?>" alt="" width="110" height="80" loading="lazy" decoding="async">
        <span><small>Collection</small><strong><?= e($coll->nom) ?></strong> — <?= e($coll->accroche) ?></span>
      </a>
    <?php endif; ?>
  </div>
</div>

<?php if ($ensemble): ?>
<section class="section" aria-labelledby="ensemble-titre">
  <div class="conteneur">
    <div class="section__intro">
      <h2 class="titre-l" id="ensemble-titre">Compléter avec <?= e($coll->nom) ?></h2>
      <a class="lien-fleche" href="<?= e(url('collection.php?slug=' . $coll->slug)) ?>">Toute la collection <?= icone('fleche', 16) ?></a>
    </div>
    <div class="grille-produits">
      <?php foreach (array_slice($ensemble, 0, 4) as $p_e): $p_courant = $p; $p = $p_e; require __DIR__ . "/includes/carte-produit.php"; $p = $p_courant; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($recos): ?>
<section class="section section--sable" aria-labelledby="recos-titre">
  <div class="conteneur">
    <div class="section__intro">
      <h2 class="titre-l" id="recos-titre">Vous aimerez aussi</h2>
      <a class="lien-fleche" href="<?= e(url('boutique.php' . ($p->categorie_slug ? '?categorie=' . rawurlencode($p->categorie_slug) : ''))) ?>">Toute la catégorie <?= icone('fleche', 16) ?></a>
    </div>
    <div class="grille-produits">
      <?php foreach ($recos as $p_reco): $p_courant = $p; $p = $p_reco; require __DIR__ . "/includes/carte-produit.php"; $p = $p_courant; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section" id="avis" aria-labelledby="avis-titre">
  <div class="conteneur avis-grille">
    <div>
      <h2 class="titre-l" id="avis-titre">Avis clients</h2>
      <?php if ($p->nb_avis > 0): ?>
        <p class="fiche__note" style="font-size:15px"><?= etoiles($p->note_moyenne) ?> <?= e(str_replace('.', ',', $p->note_moyenne)) ?> sur 5 · <?= (int) $p->nb_avis ?> avis</p>
      <?php endif; ?>

      <?php if (!$client): ?>
        <p class="texte-doux" style="margin:1.5rem 0 1rem">Connecte-toi pour partager ton expérience avec cette pièce.</p>
        <a class="btn btn--contour" href="<?= e(url('compte/connexion.php?retour=' . rawurlencode('produit.php?slug=' . $p->slug . '#avis'))) ?>">Se connecter</a>
      <?php else: ?>
        <form method="post" action="<?= e(urlProduit($p)) ?>#avis" style="margin-top:1.5rem" novalidate>
          <?= csrfChamp() ?>
          <input type="hidden" name="action" value="avis">
          <h3 class="titre-m" style="margin-bottom:1rem"><?= $dejaAvis ? 'Modifier ton avis' : 'Laisser un avis' ?></h3>
          <?php if ($aAchete): ?><p class="texte-petit texte-doux" style="margin-bottom:1rem">Achat vérifié ✓</p><?php endif; ?>
          <fieldset class="choix-note"<?= isset($erreursAvis['note']) ? ' aria-describedby="err-note"' : '' ?>>
            <legend>Ta note</legend>
            <?php $noteChoisie = (int) ($_POST['note'] ?? ($dejaAvis->note ?? 0)); ?>
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <input type="radio" id="note-<?= $i ?>" name="note" value="<?= $i ?>"<?= $noteChoisie === $i ? ' checked' : '' ?>>
              <label for="note-<?= $i ?>"><?= icone('etoile', 24) ?><span class="sr"><?= $i ?> sur 5</span></label>
            <?php endfor; ?>
          </fieldset>
          <?php if (isset($erreursAvis['note'])): ?><p class="erreur texte-petit" id="err-note" style="color:var(--danger);margin:-.5rem 0 1rem"><?= e($erreursAvis['note']) ?></p><?php endif; ?>
          <div class="champ">
            <label for="commentaire">Ton avis</label>
            <textarea id="commentaire" name="commentaire" maxlength="1000" required<?= isset($erreursAvis['commentaire']) ? ' aria-invalid="true" aria-describedby="err-com"' : '' ?>><?= e($_POST['commentaire'] ?? ($dejaAvis->commentaire ?? '')) ?></textarea>
            <?php if (isset($erreursAvis['commentaire'])): ?><p class="erreur" id="err-com"><?= e($erreursAvis['commentaire']) ?></p><?php endif; ?>
          </div>
          <button class="btn" type="submit"><?= $dejaAvis ? 'Mettre à jour' : 'Publier mon avis' ?></button>
        </form>
      <?php endif; ?>
    </div>

    <div>
      <?php if (!$avis): ?>
        <div class="vide"><h3 class="titre-m" style="margin-bottom:.5rem">Pas encore d'avis.</h3><p style="margin:0">Sois la première personne à donner le tien.</p></div>
      <?php else: ?>
        <ul class="avis-liste">
          <?php foreach ($avis as $a): ?>
            <li>
              <?= etoiles($a->note) ?><span class="sr">Note : <?= (int) $a->note ?> sur 5</span>
              <p><?= nl2br(e($a->commentaire)) ?></p>
              <small><?= e($a->prenom) ?> <?= e($a->initiale) ?>. · <?= e(dateFr($a->created_at)) ?></small>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($vus): ?>
<section class="section section--sable" aria-labelledby="vus-titre">
  <div class="conteneur">
    <h2 class="titre-m" id="vus-titre" style="margin-bottom:1.5rem">Récemment consultés</h2>
    <div class="grille-produits">
      <?php foreach ($vus as $p_vu): $p_courant = $p; $p = $p_vu; require __DIR__ . "/includes/carte-produit.php"; $p = $p_courant; endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . "/includes/footer.php"; ?>
