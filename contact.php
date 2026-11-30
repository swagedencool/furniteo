<?php
require_once __DIR__ . "/config/boutique.php";

$client = clientConnecte();
$v = [
    'nom' => $client ? $client['prenom'] . ' ' . $client['nom'] : '',
    'email' => $client['email'] ?? '',
    'sujet' => array_key_exists($_GET['sujet'] ?? '', SUJETS_CONTACT) ? $_GET['sujet'] : 'produit',
    'commande' => mb_substr((string) ($_GET['commande'] ?? ''), 0, 20),
    'message' => isset($_GET['piece']) ? "Bonjour, j'ai une question sur « " . mb_substr((string) $_GET['piece'], 0, 120) . " » : " : '',
];
$erreurs = [];
$envoye = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    foreach ($v as $k => $_) {
        $v[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    // Champ piège invisible : rempli uniquement par les robots
    $robot = trim((string) ($_POST['site_web'] ?? '')) !== '';

    if ($v['nom'] === '' || mb_strlen($v['nom']) > 120) $erreurs['nom'] = "Indique ton nom.";
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $erreurs['email'] = "Saisis une adresse e-mail valide.";
    if (!isset(SUJETS_CONTACT[$v['sujet']])) $erreurs['sujet'] = "Choisis un sujet.";
    if (mb_strlen($v['commande']) > 20) $erreurs['commande'] = "Numéro trop long.";
    if (mb_strlen($v['message']) < 15 || mb_strlen($v['message']) > 3000) $erreurs['message'] = "Ton message doit faire entre 15 et 3000 caractères.";
    if (!$erreurs && (time() - ($_SESSION['dernier_message'] ?? 0)) < 30) $erreurs['message'] = "Merci de patienter quelques secondes avant d'envoyer un autre message.";
    // Anti-spam par adresse IP : 5 messages maximum par tranche de 15 minutes
    if (!$erreurs && tentativesBloquees('contact')) $erreurs['general'] = "Trop de messages envoyés depuis ta connexion. Réessaie dans 15 minutes.";

    if (!$erreurs) {
        try {
            if (!$robot) {
                enregistrerMessage($v['nom'], $v['email'], $v['sujet'], $v['commande'], $v['message']);
            }
            noterEchec('contact');   // compte l'envoi dans la limite par IP
            $_SESSION['dernier_message'] = time();
            $envoye = true;
        } catch (PDOException $ex) {
            error_log("Contact : " . $ex->getMessage());
            $erreurs['general'] = "L'envoi a échoué, réessaie dans un instant.";
        }
    }
}

function champContact($nom, $libelle, $valeur, $erreurs, $attrs = '')
{
    $err = $erreurs[$nom] ?? null;
    return '<div class="champ"><label for="' . $nom . '">' . e($libelle) . '</label><input id="' . $nom . '" name="' . $nom . '" value="' . e($valeur) . '" ' . $attrs
        . ($err ? ' aria-invalid="true" aria-describedby="err-' . $nom . '"' : '') . '>' . ($err ? '<p class="erreur" id="err-' . $nom . '">' . e($err) . '</p>' : '') . '</div>';
}

$titre = 'Contact';
require __DIR__ . "/includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <ol class="fil" aria-label="Fil d'Ariane"><li><a href="<?= e(url()) ?>">Accueil</a></li><li aria-current="page">Contact</li></ol>
    <h1>Parlons de ton intérieur.</h1>
    <p>Une question sur une pièce, une livraison ou un projet ? Notre équipe répond sous 24 h ouvrées.</p>
  </div>
</div>

<div class="conteneur contact">
  <div class="contact__infos">
    <div class="verre"><h2>Showroom de Copenhague</h2><address>Frederiksgade 7<br>1265 København K<br>Lundi – samedi, 10 h – 18 h</address></div>
    <div class="verre"><h2>Service client</h2><p>Lundi – vendredi, 9 h – 18 h<br>Réponse sous 24 h ouvrées</p></div>
    <div class="verre"><h2>Avant d'écrire</h2><p><a href="<?= e(url('suivi.php')) ?>">Suivre ma commande</a> · <a href="<?= e(url('page.php?p=faq')) ?>">Questions fréquentes</a> · <a href="<?= e(url('page.php?p=retours')) ?>">Retours</a></p></div>
  </div>

  <div class="contact__form verre">
    <?php if ($envoye): ?>
      <div role="status">
        <span class="confirmation__icone"><?= icone('check', 26) ?></span>
        <h2 class="titre-m">Merci <?= e(explode(' ', $v['nom'])[0]) ?>, ton message est bien reçu.</h2>
        <p class="texte-doux" style="margin:1rem 0 1.5rem">Nous te répondrons à <?= e($v['email']) ?> sous 24 h ouvrées. (Projet de test : le message est enregistré, aucun e-mail n'est envoyé.)</p>
        <a class="btn" href="<?= e(url('boutique.php')) ?>">Retour à la collection</a>
      </div>
    <?php else: ?>
      <form method="post" novalidate data-une-fois>
        <?= csrfChamp() ?>
        <?php if (isset($erreurs['general'])): ?><div class="flash flash--danger" role="alert"><?= e($erreurs['general']) ?></div>
        <?php elseif ($erreurs): ?><div class="flash flash--danger" role="alert">Vérifie les champs signalés.</div><?php endif; ?>
        <div class="champs-2">
          <?= champContact('nom', 'Nom', $v['nom'], $erreurs, 'autocomplete="name" required') ?>
          <?= champContact('email', 'Adresse e-mail', $v['email'], $erreurs, 'type="email" autocomplete="email" required') ?>
        </div>
        <div class="champs-2">
          <div class="champ">
            <label for="sujet">Sujet</label>
            <select id="sujet" name="sujet"><?php foreach (SUJETS_CONTACT as $k => $l): ?><option value="<?= $k ?>"<?= $v['sujet'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
          </div>
          <?= champContact('commande', 'N° de commande (facultatif)', $v['commande'], $erreurs, 'autocomplete="off" placeholder="FUR-…"') ?>
        </div>
        <div class="champ">
          <label for="message">Message</label>
          <textarea id="message" name="message" rows="6" required maxlength="3000"<?= isset($erreurs['message']) ? ' aria-invalid="true" aria-describedby="err-message"' : '' ?>><?= e($v['message']) ?></textarea>
          <?php if (isset($erreurs['message'])): ?><p class="erreur" id="err-message"><?= e($erreurs['message']) ?></p><?php endif; ?>
        </div>
        <div class="sr" aria-hidden="true"><label for="site_web">Ne pas remplir</label><input id="site_web" name="site_web" tabindex="-1" autocomplete="off"></div>
        <button class="btn" type="submit">Envoyer le message</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . "/includes/footer.php"; ?>
