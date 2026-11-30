<?php
require_once __DIR__ . "/../config/commandes.php";
exigerAdmin();

$erreurs = [];
$v = ['code' => '', 'type' => 'pourcent', 'valeur' => '', 'minimum' => '0', 'description' => '', 'expire_le' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'basculer') {
        db()->prepare("UPDATE codes_promo SET actif = 1 - actif WHERE code = ?")->execute([(string) ($_POST['code'] ?? '')]);
        flash('success', "Code mis à jour.");
        header("Location: promos.php");
        exit;
    }
    if ($action === 'supprimer') {
        db()->prepare("DELETE FROM codes_promo WHERE code = ?")->execute([(string) ($_POST['code'] ?? '')]);
        flash('success', "Code supprimé.");
        header("Location: promos.php");
        exit;
    }

    foreach ($v as $k => $_) {
        $v[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $v['code'] = strtoupper($v['code']);
    $v['valeur'] = str_replace(',', '.', $v['valeur']);
    $v['minimum'] = str_replace(',', '.', $v['minimum'] ?: '0');

    if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $v['code'])) $erreurs['code'] = "3 à 30 caractères : lettres, chiffres, - ou _.";
    elseif (codePromo($v['code'])) $erreurs['code'] = "Ce code existe déjà.";
    if (!in_array($v['type'], ['pourcent', 'montant'], true)) $erreurs['type'] = "Type invalide.";
    if (!is_numeric($v['valeur']) || $v['valeur'] <= 0 || ($v['type'] === 'pourcent' && $v['valeur'] > 90)) $erreurs['valeur'] = "Valeur positive (90 % maximum).";
    if (!is_numeric($v['minimum']) || $v['minimum'] < 0) $erreurs['minimum'] = "Montant minimum invalide.";
    if ($v['expire_le'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v['expire_le'])) $erreurs['expire_le'] = "Date invalide.";
    if (mb_strlen($v['description']) > 160) $erreurs['description'] = "160 caractères maximum.";

    if (!$erreurs) {
        db()->prepare("INSERT INTO codes_promo (code, type, valeur, minimum, description, expire_le) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$v['code'], $v['type'], $v['valeur'], $v['minimum'], $v['description'], $v['expire_le'] ?: null]);
        flash('success', "Code {$v['code']} créé.");
        header("Location: promos.php");
        exit;
    }
}

$codes = codesPromoAdmin();
$titre = 'Codes promo';
$pageActive = 'promos';
require __DIR__ . "/_nav.php";
?>
<div class="admin__titre"><h1 class="titre-l">Codes promo</h1></div>

<div class="admin__deux">
  <div class="tableau-defile admin__carte">
    <?php if (!$codes): ?>
      <p class="texte-doux">Aucun code pour l'instant.</p>
    <?php else: ?>
    <table class="tableau">
      <caption class="sr">Codes promo</caption>
      <thead><tr><th scope="col">Code</th><th scope="col">Remise</th><th scope="col">Conditions</th><th scope="col" class="num">Utilisé</th><th scope="col"><span class="sr">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($codes as $c): $expire = $c->expire_le && $c->expire_le < date('Y-m-d'); ?>
          <tr>
            <td><strong><?= e($c->code) ?></strong><br><small class="texte-doux"><?= e($c->description) ?></small></td>
            <td><?= $c->type === 'pourcent' ? e(rtrim(rtrim($c->valeur, '0'), '.')) . ' %' : e(prix($c->valeur)) ?></td>
            <td class="texte-petit"><?= $c->minimum > 0 ? 'Dès ' . e(prix($c->minimum)) : 'Sans minimum' ?><br>
              <?php if (!$c->actif): ?><span class="statut statut--annulee">Désactivé</span>
              <?php elseif ($expire): ?><span class="statut statut--annulee">Expiré le <?= e(dateFr($c->expire_le)) ?></span>
              <?php else: ?><span class="statut statut--livree">Actif<?= $c->expire_le ? ' jusqu\'au ' . e(dateFr($c->expire_le)) : '' ?></span><?php endif; ?></td>
            <td class="num"><?= (int) $c->utilisations ?></td>
            <td class="num admin__actions">
              <form method="post"><?= csrfChamp() ?><input type="hidden" name="action" value="basculer"><input type="hidden" name="code" value="<?= e($c->code) ?>"><button class="lien-discret" type="submit"><?= $c->actif ? 'Désactiver' : 'Activer' ?><span class="sr"> <?= e($c->code) ?></span></button></form>
              <form method="post" data-confirm="Supprimer ce code ?"><?= csrfChamp() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="code" value="<?= e($c->code) ?>"><button class="lien-discret admin__danger" type="submit">Supprimer<span class="sr"> <?= e($c->code) ?></span></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <form class="admin__carte" method="post" novalidate>
    <?= csrfChamp() ?>
    <h2 class="titre-m">Nouveau code</h2>
    <?php foreach (['code' => 'Code', 'valeur' => 'Valeur', 'minimum' => 'Achat minimum (€)', 'description' => 'Description', 'expire_le' => 'Expire le (facultatif)'] as $k => $l): ?>
      <?php if ($k === 'valeur'): ?>
        <div class="champ"><label for="type">Type</label><select id="type" name="type"><option value="pourcent"<?= $v['type'] === 'pourcent' ? ' selected' : '' ?>>Pourcentage</option><option value="montant"<?= $v['type'] === 'montant' ? ' selected' : '' ?>>Montant fixe (€)</option></select></div>
      <?php endif; ?>
      <div class="champ">
        <label for="<?= $k ?>"><?= e($l) ?></label>
        <input id="<?= $k ?>" name="<?= $k ?>" value="<?= e($v[$k]) ?>"<?= $k === 'expire_le' ? ' type="date"' : '' ?><?= isset($erreurs[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '' ?>>
        <?php if (isset($erreurs[$k])): ?><p class="erreur" id="err-<?= $k ?>"><?= e($erreurs[$k]) ?></p><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <button class="btn btn--plein" type="submit">Créer le code</button>
  </form>
</div>
</main>
</body>
</html>
