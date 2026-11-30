<?php
// Suivi de commande sans compte : numéro + e-mail de la commande.
require_once __DIR__ . "/config/boutique.php";
require_once __DIR__ . "/includes/icones.php";

$commande = null;
$erreur = '';
$numero = strtoupper(trim((string) ($_POST['numero'] ?? $_GET['n'] ?? '')));
$email = trim((string) ($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    if (tentativesBloquees('suivi')) {
        $erreur = "Trop de tentatives. Réessaie dans 15 minutes.";
    } elseif ($numero === '' || $email === '') {
        $erreur = "Indique ton numéro de commande et ton adresse e-mail.";
    } else {
        $c = commandeParNumero($numero);
        // Même message dans les deux cas : on ne révèle pas si le numéro existe
        if ($c && hash_equals(mb_strtolower($c->email), mb_strtolower($email))) {
            reinitialiserTentatives('suivi');
            $_SESSION['commandes_vues'][] = $c->numero;
            $commande = $c;
        } else {
            noterEchec('suivi');
            $erreur = "Aucune commande ne correspond à ce numéro et cet e-mail.";
        }
    }
} elseif ($numero !== '') {
    $c = commandeParNumero($numero);
    if (peutVoirCommande($c)) {
        $commande = $c;
    }
}
$items = $commande ? commandeItems($commande->id) : [];

$titre = 'Suivre ma commande';
require __DIR__ . "/includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <h1>Suivre ma commande</h1>
    <p>Sans compte : ton numéro de commande (il commence par FUR-) et l'e-mail utilisé lors de l'achat.</p>
  </div>
</div>

<div class="conteneur contact">
  <form class="contact__form verre" method="post" novalidate>
    <?= csrfChamp() ?>
    <?php if ($erreur !== ''): ?><div class="flash flash--danger" role="alert"><?= e($erreur) ?></div><?php endif; ?>
    <div class="champ"><label for="numero">Numéro de commande</label><input id="numero" name="numero" required placeholder="FUR-261129-AB12CD" value="<?= e($numero) ?>" autocomplete="off"></div>
    <div class="champ"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" required autocomplete="email" value="<?= e($email) ?>"></div>
    <button class="btn btn--plein" type="submit">Voir ma commande</button>
    <p class="texte-petit texte-doux" style="margin-top:1rem">Tu as un compte ? <a href="<?= e(url('compte/')) ?>">Retrouve toutes tes commandes ici</a>.</p>
  </form>

  <div>
    <?php if ($commande): ?>
      <section class="verre" style="padding:1.75rem" aria-labelledby="cmd-titre">
        <h2 class="titre-m" id="cmd-titre">Commande <?= e($commande->numero) ?></h2>
        <p class="texte-doux texte-petit" style="margin-top:.3rem">Passée le <?= e(dateFr($commande->created_at)) ?> · <?= e(prix($commande->total)) ?></p>
        <?php if ($commande->statut === 'annulee'): ?>
          <div class="flash flash--warning" role="status">Cette commande a été annulée.</div>
        <?php else: ?>
          <ol class="suivi" aria-label="Avancement">
            <?php foreach (etapesSuivi($commande) as $et): ?>
              <li class="<?= $et['fait'] ? 'fait' : '' ?><?= $et['courant'] ? ' courant' : '' ?>"<?= $et['courant'] ? ' aria-current="step"' : '' ?>><?= e($et['libelle']) ?></li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
        <ul class="recap__articles">
          <?php foreach ($items as $i): ?><li><img src="<?= e(img($i->image)) ?>" alt="" width="56" height="64"><span><?= e($i->nom) ?> × <?= (int) $i->quantite ?></span><span><?= e(prix($i->prix * $i->quantite)) ?></span></li><?php endforeach; ?>
        </ul>
        <div class="actions-commande">
          <a class="btn btn--contour btn--petit" href="<?= e(url('facture.php?n=' . rawurlencode($commande->numero))) ?>">Récapitulatif imprimable</a>
          <a class="btn btn--contour btn--petit" href="<?= e(url('contact.php?sujet=commande&commande=' . rawurlencode($commande->numero))) ?>">Une question ?</a>
        </div>
      </section>
    <?php else: ?>
      <div class="contact__infos">
        <div class="verre"><h2>Où trouver mon numéro ?</h2><p>Il s'affiche sur la page de confirmation après ta commande et dans le récapitulatif imprimable.</p></div>
        <div class="verre"><h2>Délais habituels</h2><p>Pièces en stock : 5 à 8 jours ouvrés. Pièces fabriquées à la commande : 3 à 5 semaines.</p></div>
        <div class="verre"><h2>Besoin d'aide ?</h2><p><a href="<?= e(url('contact.php?sujet=commande')) ?>">Écris-nous</a>, nous répondons sous 24 h ouvrées.</p></div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . "/includes/footer.php"; ?>
