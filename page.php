<?php
// Pages de contenu simples (liens du pied de page).
require_once __DIR__ . "/config/boutique.php";

$pages = [
    'histoire' => ['Notre histoire', "Fondée à Copenhague en 2018, furniteo dessine des pièces pensées pour durer plusieurs vies.", [
        ['Des éditions, pas des saisons', "Chaque pièce est développée pendant des années avec un atelier partenaire, puis reste au catalogue aussi longtemps qu'elle a du sens."],
        ['Un réseau d\'ateliers', "Nous travaillons avec 26 ateliers indépendants en Italie, au Portugal, au Danemark et en Espagne, choisis pour leur savoir-faire et leur transparence."],
    ]],
    'designers' => ['Designers', "Des designers qui travaillent entre sculpture et usage.", [
        ['Une collaboration longue', "Chaque designer développe sa collection avec un atelier unique, du premier croquis au prototype vécu chez l'habitant."],
    ]],
    'matieres' => ['Charte des matières', "Rien de caché, rien de précipité.", [
        ['Chêne et noyer FSC', "Sélectionnés à la main, jamais teintés pour imiter une autre essence."],
        ['Pierre traçable', "Extraite en Europe et finie pour révéler la matière, pas la déguiser."],
        ['Garnissage naturel', "Laine, lin, cuir et bouclé choisis pour le toucher, l'usure et la réparation."],
    ]],
    'showrooms' => ['Showrooms', "Venez vous asseoir avant de choisir.", [
        ['Copenhague', "Frederiksgade 7, 1265 København K. Du lundi au samedi, de 10 h à 18 h."],
    ]],
    'livraison' => ['Livraison', "La livraison est offerte partout en Europe.", [
        ['Livraison offerte', "Livraison au pied de l'immeuble en 5 à 8 jours ouvrés, dans les pays desservis : " . implode(', ', PAYS) . "."],
        ['Livraison en pièce et installation', "Pour " . prix(LIVRAISONS['installation']['prix']) . ", deux livreurs montent, installent la pièce et reprennent les emballages, sur un créneau de 2 heures."],
        ['Retours', "Tu disposes de 30 jours pour changer d'avis. La pièce doit être retournée dans son état d'origine."],
    ]],
    'entretien' => ['Guide d\'entretien', "Quelques gestes simples pour que chaque pièce embellisse avec le temps.", [
        ['Bois massif', "Dépoussiérer avec un chiffon sec. Nourrir à l'huile naturelle une à deux fois par an."],
        ['Bouclé et textiles', "Aspirer régulièrement avec une brosse douce. Traiter les taches immédiatement en tamponnant, sans frotter."],
        ['Pierre', "Essuyer avec un chiffon humide et un savon au pH neutre. Éviter les produits acides."],
    ]],
    'contact' => ['Contact', "Une question sur une pièce, une livraison ou un projet ?", [
        ['Service client', "Du lundi au vendredi, de 9 h à 18 h. Ce site est un projet de test : aucun message n'est réellement envoyé."],
    ]],
    'retours' => ['Retours et échanges', "30 jours pour changer d'avis, sans justification.", [
        ['Comment retourner une pièce ?', "Depuis ton compte ou via le formulaire de contact, indique ton numéro de commande. Nous organisons l'enlèvement à domicile sous 5 jours ouvrés."],
        ['Frais de retour', "Le retour est offert pour toute pièce livrée en France, Belgique et Luxembourg. Ailleurs en Europe, il est facturé 49 €."],
        ['Remboursement', "Le remboursement intervient sous 14 jours après contrôle de la pièce. (Projet de test : aucun paiement n'étant pris, aucun remboursement n'a lieu.)"],
        ['Pièces sur mesure', "Les pièces personnalisées (tissu ou finition spécifique) ne peuvent pas être retournées, mais restent couvertes par la garantie de 10 ans."],
    ]],
    'faq' => ['Questions fréquentes', "Tout ce qu'on nous demande le plus souvent.", [
        ['Quels sont les délais de livraison ?', "Les pièces en stock sont livrées en 5 à 8 jours ouvrés. Les pièces fabriquées à la commande (canapés, grandes tables) en 3 à 5 semaines. La date estimée est affichée sur chaque fiche produit."],
        ['La livraison est-elle vraiment offerte ?', "Oui, partout en Europe, au pied de l'immeuble. L'option livraison en pièce avec installation coûte " . prix(LIVRAISONS['installation']['prix']) . "."],
        ["Puis-je voir les pièces avant d'acheter ?", "Oui, dans notre showroom de Copenhague, du lundi au samedi. Nous envoyons aussi des échantillons de tissus et de bois sur demande."],
        ['Comment fonctionnent les codes promo ?', "Saisis ton code dans le panier : la remise est recalculée automatiquement. Un seul code par commande."],
        ['Comment suivre ma commande ?', "Depuis ton compte, ou sans compte via la page « Suivre ma commande » avec ton numéro et ton e-mail."],
        ['Proposez-vous des réparations ?', "Oui : pièces détachées garanties 10 ans, et notre atelier de Copenhague répare et retapisse toutes nos pièces."],
    ]],
    'confidentialite' => ['Politique de confidentialité', "Ce site est un projet de test.", [
        ['Données collectées', "Les données saisies (compte, commandes, newsletter) sont stockées uniquement dans la base locale de ce projet et ne sont transmises à personne."],
        ['Cookies', "Un seul cookie technique de session est utilisé pour le panier et la connexion."],
    ]],
    'cgv' => ['Conditions de vente', "Ce site est un projet de test : aucune vente réelle n'est conclue.", [
        ['Commandes', "Les commandes passées sont enregistrées avec le statut « en attente de paiement ». Aucun paiement n'est demandé ni débité."],
    ]],
    'accessibilite' => ['Accessibilité', "Nous visons la conformité WCAG 2.2 niveau AA.", [
        ['Navigation', "Le site se parcourt entièrement au clavier, avec un lien d'évitement vers le contenu et un focus toujours visible."],
    ]],
];

$cle = (string) ($_GET['p'] ?? '');
// Ces pages ont désormais leur propre gabarit
$deplacees = ['matieres' => 'materiaux.php', 'designers' => 'designer.php?slug=philippe-starck', 'contact' => 'contact.php'];
if (isset($deplacees[$cle])) {
    header("Location: " . url($deplacees[$cle]), true, 301);
    exit;
}
if (!isset($pages[$cle])) {
    http_response_code(404);
    $cle = null;
}
[$titre, $intro, $sections] = $cle ? $pages[$cle] : ['Page introuvable', "Cette page n'existe pas ou a été déplacée.", []];

require __DIR__ . "/includes/header.php";
?>

<div class="page-tete">
  <div class="conteneur">
    <ol class="fil" aria-label="Fil d'Ariane"><li><a href="<?= e(url()) ?>">Accueil</a></li><li aria-current="page"><?= e($titre) ?></li></ol>
    <h1><?= e($titre) ?></h1>
    <p><?= e($intro) ?></p>
  </div>
</div>

<div class="conteneur">
  <div class="prose">
    <?php foreach ($sections as [$h, $texte]): ?>
      <h2><?= e($h) ?></h2>
      <p><?= e($texte) ?></p>
    <?php endforeach; ?>
    <?php if (!$cle): ?><p><a class="btn" href="<?= e(url()) ?>">Retour à l'accueil</a></p><?php endif; ?>
  </div>
</div>

<?php require __DIR__ . "/includes/footer.php"; ?>
