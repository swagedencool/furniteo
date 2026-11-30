<?php
// Tunnel de commande : coordonnées + livraison. AUCUN paiement (projet de test) :
// la commande est enregistrée avec le statut "en attente de paiement".
require_once __DIR__ . "/config/boutique.php";

$client = clientConnecte();
$profil = $client ? clientParId(clientId()) : null;

$livraison = array_key_exists($_POST['livraison'] ?? '', LIVRAISONS) ? $_POST['livraison'] : 'standard';
$erreurs = [];
$erreurGenerale = '';

$v = [
    'email' => $profil->email ?? '',
    'prenom' => $profil->prenom ?? '',
    'nom' => $profil->nom ?? '',
    'telephone' => $profil->telephone ?? '',
    'adresse' => $profil->adresse ?? '',
    'code_postal' => $profil->code_postal ?? '',
    'ville' => $profil->ville ?? '',
    'pays' => $profil->pays ?? 'France',
    'note' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    foreach ($v as $k => $_) {
        $v[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $erreurs['email'] = "Saisis une adresse e-mail valide, par exemple nom@domaine.fr.";
    if ($v['prenom'] === '' || mb_strlen($v['prenom']) > 80) $erreurs['prenom'] = "Indique ton prénom.";
    if ($v['nom'] === '' || mb_strlen($v['nom']) > 80) $erreurs['nom'] = "Indique ton nom.";
    if ($v['telephone'] !== '' && !preg_match('/^[0-9 +().-]{6,25}$/', $v['telephone'])) $erreurs['telephone'] = "Ce numéro de téléphone n'est pas valide.";
    if (mb_strlen($v['adresse']) < 5 || mb_strlen($v['adresse']) > 255) $erreurs['adresse'] = "Indique l'adresse de livraison (numéro et rue).";
    if (!preg_match('/^[A-Za-z0-9 -]{3,10}$/', $v['code_postal'])) $erreurs['code_postal'] = "Code postal invalide.";
    if ($v['ville'] === '' || mb_strlen($v['ville']) > 100) $erreurs['ville'] = "Indique la ville.";
    if (!in_array($v['pays'], PAYS, true)) $erreurs['pays'] = "Nous livrons uniquement dans les pays de la liste.";
    if (mb_strlen($v['note']) > 500) $erreurs['note'] = "500 caractères maximum.";

    if (!$erreurs) {
        try {
            $numero = creerCommande($v, $livraison);
            if ($client && !empty($_POST['memoriser'])) {
                db()->prepare("UPDATE clients SET telephone = ?, adresse = ?, code_postal = ?, ville = ?, pays = ? WHERE id = ?")
                    ->execute([$v['telephone'], $v['adresse'], $v['code_postal'], $v['ville'], $v['pays'], clientId()]);
            }
            header("Location: " . url('confirmation.php?n=' . rawurlencode($numero)));
            exit;
        } catch (ErreurBoutique $ex) {
            $erreurGenerale = $ex->getMessage();
        } catch (PDOException $ex) {
            error_log("Commande : " . $ex->getMessage());
            $erreurGenerale = "La commande n'a pas pu être enregistrée. Ton panier est intact, réessaie dans un instant.";
        }
    }
}

$detail = panierDetail($livraison);
if (!$detail->lignes) {
    flash('info', $erreurGenerale ?: "Ton panier est vide.");
    header("Location: " . url('panier.php'));
    exit;
}

// Champ texte avec libellé, erreur et attributs ARIA
function champ($nom, $libelle, $valeur, $erreurs, $attrs = '')
{
    $err = $erreurs[$nom] ?? null;
    $html = '<div class="champ"><label for="' . $nom . '">' . e($libelle) . '</label>';
    $html .= '<input id="' . $nom . '" name="' . $nom . '" value="' . e($valeur) . '" ' . $attrs
        . ($err ? ' aria-invalid="true" aria-describedby="err-' . $nom . '"' : '') . '>';
    if ($err) {
        $html .= '<p class="erreur" id="err-' . $nom . '">' . e($err) . '</p>';
    }
    return $html . '</div>';
}

$titre = 'Livraison';
$pageActive = 'panier';
require __DIR__ . "/includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <h1>Livraison</h1>
    <ol class="etapes" aria-label="Étapes de la commande">
      <li><b>1</b> <a href="<?= e(url('panier.php')) ?>">Panier</a></li>
      <li aria-current="step"><b>2</b> Livraison</li>
      <li><b>3</b> Confirmation</li>
    </ol>
  </div>
</div>

<form class="conteneur panier" method="post" action="<?= e(url('commande.php')) ?>" novalidate data-une-fois>
  <?= csrfChamp() ?>
  <div>
    <?php if ($erreurGenerale !== ''): ?>
      <div class="flash flash--danger" role="alert"><?= e($erreurGenerale) ?> <a href="<?= e(url('panier.php')) ?>">Voir le panier</a></div>
    <?php elseif ($erreurs): ?>
      <div class="flash flash--danger" role="alert">Vérifie les <?= count($erreurs) ?> champ<?= count($erreurs) > 1 ? 's' : '' ?> signalé<?= count($erreurs) > 1 ? 's' : '' ?> ci-dessous.</div>
    <?php endif; ?>
    <?php foreach ($detail->alertes as $alerte): ?>
      <div class="flash flash--warning" role="status"><?= e($alerte) ?></div>
    <?php endforeach; ?>

    <section class="bloc" aria-labelledby="contact-titre">
      <h2 id="contact-titre">Contact</h2>
      <?php if (!$client): ?>
        <p class="texte-doux texte-petit" style="margin:-.5rem 0 1rem">Déjà client ? <a href="<?= e(url('compte/connexion.php?retour=commande.php')) ?>">Connecte-toi</a> pour préremplir tes informations. Tu peux aussi commander sans compte.</p>
      <?php endif; ?>
      <?= champ('email', 'Adresse e-mail', $v['email'], $erreurs, 'type="email" autocomplete="email" required') ?>
      <?= champ('telephone', 'Téléphone (facultatif, pour le livreur)', $v['telephone'], $erreurs, 'type="tel" autocomplete="tel"') ?>
    </section>

    <section class="bloc" aria-labelledby="adresse-titre">
      <h2 id="adresse-titre">Adresse de livraison</h2>
      <div class="champs-2">
        <?= champ('prenom', 'Prénom', $v['prenom'], $erreurs, 'autocomplete="given-name" required') ?>
        <?= champ('nom', 'Nom', $v['nom'], $erreurs, 'autocomplete="family-name" required') ?>
      </div>
      <?= champ('adresse', 'Adresse', $v['adresse'], $erreurs, 'autocomplete="street-address" required') ?>
      <div class="champs-3">
        <?= champ('code_postal', 'Code postal', $v['code_postal'], $erreurs, 'autocomplete="postal-code" inputmode="text" required') ?>
        <?= champ('ville', 'Ville', $v['ville'], $erreurs, 'autocomplete="address-level2" required') ?>
      </div>
      <div class="champ">
        <label for="pays">Pays</label>
        <select id="pays" name="pays" autocomplete="country-name"<?= isset($erreurs['pays']) ? ' aria-invalid="true" aria-describedby="err-pays"' : '' ?>>
          <?php foreach (PAYS as $pays): ?>
            <option<?= $v['pays'] === $pays ? ' selected' : '' ?>><?= e($pays) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($erreurs['pays'])): ?><p class="erreur" id="err-pays"><?= e($erreurs['pays']) ?></p><?php endif; ?>
      </div>
      <?php if ($client): ?>
        <label class="case" style="display:flex;gap:.6rem;align-items:center;font-size:14px"><input type="checkbox" name="memoriser" value="1" checked style="width:18px;height:18px;accent-color:var(--encre)"> Enregistrer cette adresse dans mon compte</label>
      <?php endif; ?>
    </section>

    <section class="bloc" aria-labelledby="livraison-titre">
      <h2 id="livraison-titre">Mode de livraison</h2>
      <fieldset class="options-livraison">
        <legend class="sr">Choisis un mode de livraison</legend>
        <?php foreach (LIVRAISONS as $cle => $l): ?>
          <label class="option">
            <input type="radio" name="livraison" value="<?= $cle ?>"<?= $livraison === $cle ? ' checked' : '' ?>>
            <span><?= e($l['label']) ?><small><?= e($l['detail']) ?></small></span>
            <strong><?= $l['prix'] > 0 ? e(prix($l['prix'])) : 'Offerte' ?></strong>
          </label>
        <?php endforeach; ?>
      </fieldset>
      <div class="champ" style="margin-top:1.25rem">
        <label for="note">Instructions de livraison (facultatif)</label>
        <textarea id="note" name="note" maxlength="500" placeholder="Code d'accès, étage, ascenseur…"<?= isset($erreurs['note']) ? ' aria-invalid="true"' : '' ?>><?= e($v['note']) ?></textarea>
      </div>
    </section>
  </div>

  <aside class="recap" aria-labelledby="recap-titre">
    <h2 id="recap-titre">Ta commande</h2>
    <ul class="recap__articles">
      <?php foreach ($detail->lignes as $l): ?>
        <li><img src="<?= e(img($l->produit->image)) ?>" alt="" width="56" height="64"><span><?= e($l->produit->nom) ?> <span class="texte-doux">× <?= (int) $l->quantite ?></span></span><span><?= e(prix($l->total)) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <dl style="margin-top:1rem">
      <div><dt>Sous-total</dt><dd><?= e(prix($detail->sous_total)) ?></dd></div>
      <?php if ($detail->remise > 0): ?><div class="remise"><dt>Remise (<?= e($detail->code) ?>)</dt><dd>−<?= e(prix($detail->remise)) ?></dd></div><?php endif; ?>
      <div><dt>Livraison</dt><dd data-frais><?= $detail->frais > 0 ? e(prix($detail->frais)) : 'Offerte' ?></dd></div>
      <div class="recap__total"><dt>Total TTC</dt><dd data-total><?= e(prix($detail->total)) ?></dd></div>
    </dl>
    <div class="avertissement-paiement" style="margin:1.25rem 0 0">
      <span aria-hidden="true">ⓘ</span>
      <p><strong>Projet de test.</strong> Aucun paiement n'est demandé : ta commande sera enregistrée « en attente de paiement ».</p>
    </div>
    <button class="btn btn--plein" type="submit">Confirmer la commande</button>
    <p class="recap__note">En confirmant, tu acceptes nos <a href="<?= e(url('page.php?p=cgv')) ?>">conditions de vente</a>.</p>
  </aside>
</form>

<script nonce="<?= e(nonceCsp()) ?>">
  // Met à jour le total quand on change de mode de livraison (le serveur recalcule de toute façon)
  (() => {
    const sousTotal = <?= json_encode((float) ($detail->sous_total - $detail->remise)) ?>;
    const frais = <?= json_encode(array_map(fn($l) => $l['prix'], LIVRAISONS)) ?>;
    const fmt = (n) => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: n % 1 ? 2 : 0 }).format(n);
    document.querySelectorAll('[name="livraison"]').forEach((r) => r.addEventListener('change', () => {
      const f = frais[r.value] || 0;
      document.querySelector('[data-frais]').textContent = f ? fmt(f) : 'Offerte';
      document.querySelector('[data-total]').textContent = fmt(sousTotal + f);
    }));
  })();
</script>

<?php $sansNewsletter = true; require __DIR__ . "/includes/footer.php"; ?>
