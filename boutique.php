<?php
require_once __DIR__ . "/config/boutique.php";

// ---------- Lecture et validation des filtres (tout vient de l'URL : partageable) ----------
$nombre = fn($v) => ($v === null || $v === '' || !is_numeric($v) || $v < 0) ? null : (float) $v;

$filtres = [
    'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80),
    'categorie' => (string) ($_GET['categorie'] ?? ''),
    'prix_min' => $nombre($_GET['prix_min'] ?? null),
    'prix_max' => $nombre($_GET['prix_max'] ?? null),
    'dispo' => !empty($_GET['dispo']),
    'nouveautes' => !empty($_GET['nouveautes']),
    'tri' => array_key_exists($_GET['tri'] ?? '', TRIS) ? $_GET['tri'] : 'nouveautes',
    'page' => max(1, (int) ($_GET['page'] ?? 1)),
];

$collectionTrouvee = $filtres['q'] !== '' ? collectionParNom($filtres['q']) : null;
$categorieCourante = $filtres['categorie'] !== '' ? categorie($filtres['categorie']) : null;
if ($filtres['categorie'] !== '' && !$categorieCourante) {
    $filtres['categorie'] = '';
}

[$produits, $total] = rechercherProduits($filtres);
$nbPages = max(1, (int) ceil($total / PAR_PAGE));
$categoriesListe = categories();

// Construit une URL de la boutique en modifiant certains filtres
function lienFiltres(array $filtres, array $changements)
{
    $f = array_merge($filtres, $changements);
    if (!array_key_exists('page', $changements)) {
        $f['page'] = 1;
    }
    $params = array_filter([
        'q' => $f['q'],
        'categorie' => $f['categorie'],
        'prix_min' => $f['prix_min'],
        'prix_max' => $f['prix_max'],
        'dispo' => $f['dispo'] ? 1 : null,
        'nouveautes' => $f['nouveautes'] ? 1 : null,
        'tri' => $f['tri'] !== 'nouveautes' ? $f['tri'] : null,
        'page' => $f['page'] > 1 ? $f['page'] : null,
    ], fn($v) => $v !== null && $v !== '' && $v !== false);
    return url('boutique.php' . ($params ? '?' . http_build_query($params) : ''));
}

if ($filtres['q'] !== '') {
    $titre = "Recherche « {$filtres['q']} »";
} elseif ($categorieCourante) {
    $titre = $categorieCourante->nom;
} elseif ($filtres['nouveautes']) {
    $titre = 'Nouveautés';
} else {
    $titre = 'Toute la collection';
}
$pageActive = $filtres['nouveautes'] ? 'nouveautes' : ($categorieCourante->slug ?? '');

$actifs = [];
if ($filtres['q'] !== '') $actifs[] = ['« ' . $filtres['q'] . ' »', ['q' => '']];
if ($filtres['prix_min'] !== null) $actifs[] = ['Dès ' . prix($filtres['prix_min']), ['prix_min' => null]];
if ($filtres['prix_max'] !== null) $actifs[] = ['Jusqu\'à ' . prix($filtres['prix_max']), ['prix_max' => null]];
if ($filtres['dispo']) $actifs[] = ['En stock', ['dispo' => false]];
if ($filtres['nouveautes']) $actifs[] = ['Nouveautés', ['nouveautes' => false]];

require __DIR__ . "/includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <ol class="fil" aria-label="Fil d'Ariane">
      <li><a href="<?= e(url()) ?>">Accueil</a></li>
      <?php if ($categorieCourante || $filtres['q'] !== '' || $filtres['nouveautes']): ?>
        <li><a href="<?= e(url('boutique.php')) ?>">Collection</a></li>
        <li aria-current="page"><?= e($titre) ?></li>
      <?php else: ?>
        <li aria-current="page">Collection</li>
      <?php endif; ?>
    </ol>
    <h1><?= e($titre) ?></h1>
    <p><?= e($categorieCourante->description ?? 'Des pièces discrètement expressives, composées pour vivre ensemble ou seules.') ?></p>
  </div>
</div>

<div class="conteneur catalogue">
  <aside aria-label="Filtres">
    <form class="filtres" method="get" action="<?= e(url('boutique.php')) ?>" id="recherche">
      <?php if ($filtres['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($filtres['q']) ?>"><?php endif; ?>
      <?php if ($filtres['categorie'] !== ''): ?><input type="hidden" name="categorie" value="<?= e($filtres['categorie']) ?>"><?php endif; ?>
      <?php if ($filtres['tri'] !== 'nouveautes'): ?><input type="hidden" name="tri" value="<?= e($filtres['tri']) ?>"><?php endif; ?>

      <nav class="filtres__cats" aria-label="Catégories" style="margin-bottom:1.75rem">
        <p class="filtres__titre">Catégories</p>
        <ul>
          <li><a href="<?= e(lienFiltres($filtres, ['categorie' => ''])) ?>"<?= !$categorieCourante ? ' aria-current="page"' : '' ?>><span>Tout</span></a></li>
          <?php foreach ($categoriesListe as $c): ?>
            <li><a href="<?= e(lienFiltres($filtres, ['categorie' => $c->slug])) ?>"<?= ($categorieCourante && $categorieCourante->id === $c->id) ? ' aria-current="page"' : '' ?>><span><?= e($c->nom) ?></span><span><?= (int) $c->nb ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>

      <fieldset>
        <legend>Prix (€)</legend>
        <div class="filtres__prix">
          <div><label class="sr" for="prix_min">Prix minimum</label><input id="prix_min" name="prix_min" type="number" min="0" step="10" placeholder="Min" inputmode="numeric" value="<?= e($filtres['prix_min']) ?>"></div>
          <div><label class="sr" for="prix_max">Prix maximum</label><input id="prix_max" name="prix_max" type="number" min="0" step="10" placeholder="Max" inputmode="numeric" value="<?= e($filtres['prix_max']) ?>"></div>
        </div>
      </fieldset>

      <fieldset>
        <legend>Affiner</legend>
        <label class="case"><input type="checkbox" name="dispo" value="1"<?= $filtres['dispo'] ? ' checked' : '' ?>> En stock uniquement</label>
        <label class="case" style="margin-top:.5rem"><input type="checkbox" name="nouveautes" value="1"<?= $filtres['nouveautes'] ? ' checked' : '' ?>> Nouveautés</label>
      </fieldset>

      <button class="btn btn--contour btn--petit" type="submit">Appliquer les filtres</button>
    </form>
  </aside>

  <section aria-labelledby="resultats-titre">
    <div class="barre-outils">
      <p id="resultats-titre" role="status"><?= $total ?> pièce<?= $total > 1 ? 's' : '' ?></p>
      <form method="get" action="<?= e(url('boutique.php')) ?>">
        <?php foreach (['q', 'categorie', 'prix_min', 'prix_max'] as $k): if ($filtres[$k] !== null && $filtres[$k] !== ''): ?>
          <input type="hidden" name="<?= $k ?>" value="<?= e($filtres[$k]) ?>">
        <?php endif; endforeach; ?>
        <?php if ($filtres['dispo']): ?><input type="hidden" name="dispo" value="1"><?php endif; ?>
        <?php if ($filtres['nouveautes']): ?><input type="hidden" name="nouveautes" value="1"><?php endif; ?>
        <label>Trier par
          <select name="tri" data-envoi-auto>
            <?php foreach (TRIS as $cle => $libelle): ?>
              <option value="<?= $cle ?>"<?= $filtres['tri'] === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <noscript><button class="btn btn--petit" type="submit">Trier</button></noscript>
      </form>
    </div>

    <?php if ($collectionTrouvee): ?>
      <a class="banniere-collection verre" href="<?= e(url('collection.php?slug=' . $collectionTrouvee->slug)) ?>" style="text-decoration:none">
        <img src="<?= e(url($collectionTrouvee->image)) ?>" alt="" width="220" height="140">
        <div>
          <p class="surtitre"><?= e($collectionTrouvee->saison) ?></p>
          <h2>Collection <?= e($collectionTrouvee->nom) ?></h2>
          <p><?= e($collectionTrouvee->accroche) ?></p>
        </div>
        <span class="btn btn--contour btn--petit">Découvrir l'univers <?= icone('fleche', 14) ?></span>
      </a>
    <?php endif; ?>

    <?php if ($actifs): ?>
      <ul class="puces" aria-label="Filtres actifs">
        <?php foreach ($actifs as [$libelle, $retrait]): ?>
          <li><a class="puce" href="<?= e(lienFiltres($filtres, $retrait)) ?>"><?= e($libelle) ?> <?= icone('fermer', 12) ?><span class="sr"> (retirer ce filtre)</span></a></li>
        <?php endforeach; ?>
        <li><a class="puce" href="<?= e(url('boutique.php' . ($categorieCourante ? '?categorie=' . rawurlencode($categorieCourante->slug) : ''))) ?>">Tout effacer</a></li>
      </ul>
    <?php endif; ?>

    <?php if (!$produits): ?>
      <div class="vide">
        <h2>Aucune pièce ne correspond.</h2>
        <p><?= $filtres['q'] !== '' ? 'Rien pour « ' . e($filtres['q']) . ' ». Vérifie l\'orthographe ou essaie un mot plus général (« chêne », « lampe », « bouclé »).' : 'Élargis la fourchette de prix ou retire un filtre.' ?></p>
        <a class="btn" href="<?= e(url('boutique.php')) ?>">Voir toute la collection</a>
      </div>
    <?php else: ?>
      <div class="grille-produits grille-produits--3">
        <?php foreach ($produits as $p): ?>
          <?php require __DIR__ . "/includes/carte-produit.php"; ?>
        <?php endforeach; ?>
      </div>

      <?php if ($nbPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
          <?php if ($filtres['page'] > 1): ?>
            <a href="<?= e(lienFiltres($filtres, ['page' => $filtres['page'] - 1])) ?>"><?= icone('fleche-gauche', 16) ?><span class="sr">Page précédente</span></a>
          <?php endif; ?>
          <?php for ($i = 1; $i <= $nbPages; $i++): ?>
            <?php if ($i === $filtres['page']): ?>
              <span aria-current="page"><?= $i ?></span>
            <?php else: ?>
              <a href="<?= e(lienFiltres($filtres, ['page' => $i])) ?>"><span class="sr">Page </span><?= $i ?></a>
            <?php endif; ?>
          <?php endfor; ?>
          <?php if ($filtres['page'] < $nbPages): ?>
            <a href="<?= e(lienFiltres($filtres, ['page' => $filtres['page'] + 1])) ?>"><?= icone('fleche', 16) ?><span class="sr">Page suivante</span></a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . "/includes/footer.php"; ?>
