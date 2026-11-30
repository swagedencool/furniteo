</main>

<?php if (empty($sansNewsletter)): ?>
<section class="newsletter" aria-labelledby="newsletter-titre">
  <div class="newsletter__img">
    <img src="<?= e(url('assets/img/newsletter-chair.jpg')) ?>" alt="" width="1024" height="1024" loading="lazy" decoding="async">
  </div>
  <div class="newsletter__corps">
    <p class="surtitre">furniteo Notes · Lettres occasionnelles</p>
    <h2 class="titre-xl" id="newsletter-titre">Objets nouveaux, techniques anciennes, pièces réfléchies.</h2>
    <form class="newsletter__form" action="<?= e(url('newsletter.php')) ?>" method="post" data-newsletter>
      <?= csrfChamp() ?>
      <input type="hidden" name="retour" value="<?= e(pageCourante()) ?>">
      <label class="sr" for="newsletter-email">Adresse e-mail</label>
      <input id="newsletter-email" name="email" type="email" placeholder="Adresse e-mail" autocomplete="email" required>
      <button type="submit">S'inscrire <?= icone('fleche', 16) ?></button>
    </form>
    <?php if (!empty($_SESSION['newsletter'])): [$nlType, $nlMsg] = $_SESSION['newsletter']; unset($_SESSION['newsletter']); ?>
      <p class="flash flash--<?= e($nlType) ?>" role="<?= $nlType === 'danger' ? 'alert' : 'status' ?>" style="max-width:640px;background:rgba(249,249,244,.6)"><?= e($nlMsg) ?></p>
    <?php endif; ?>
    <p class="newsletter__mention">En vous inscrivant, vous acceptez notre <a href="<?= e(url('page.php?p=confidentialite')) ?>">politique de confidentialité</a>. Désinscription à tout moment.</p>
  </div>
</section>
<?php endif; ?>

<footer class="pied">
  <div class="conteneur">
    <div class="pied__haut">
      <div class="pied__marque">
        <a class="logo logo--clair" href="<?= e(url()) ?>">furniteo</a>
        <p>Du mobilier durable pour des espaces réfléchis. Dessiné à Copenhague, fabriqué partout en Europe.</p>
        <ul class="pied__social">
          <li><a class="icone-btn icone-btn--rond" href="https://www.instagram.com/" rel="noopener"><?= icone('instagram', 16) ?><span class="sr">Instagram</span></a></li>
          <li><a class="icone-btn icone-btn--rond" href="https://x.com/" rel="noopener"><?= icone('x', 16) ?><span class="sr">X</span></a></li>
          <li><a class="icone-btn icone-btn--rond" href="https://www.linkedin.com/" rel="noopener"><?= icone('linkedin', 16) ?><span class="sr">LinkedIn</span></a></li>
        </ul>
      </div>
      <nav class="pied__col" aria-label="Collection">
        <h2>Collection</h2>
        <ul>
          <li><a href="<?= e(url('boutique.php?nouveautes=1')) ?>">Nouveautés</a></li>
          <li><a href="<?= e(url('boutique.php?categorie=assises')) ?>">Assises</a></li>
          <li><a href="<?= e(url('boutique.php?categorie=tables')) ?>">Tables</a></li>
          <li><a href="<?= e(url('boutique.php?categorie=luminaires')) ?>">Luminaires</a></li>
          <li><a href="<?= e(url('boutique.php?categorie=objets')) ?>">Objets</a></li>
          <li><a href="<?= e(url('collections.php')) ?>">Collections</a></li>
        </ul>
      </nav>
      <nav class="pied__col" aria-label="La maison">
        <h2>La maison</h2>
        <ul>
          <li><a href="<?= e(url('page.php?p=histoire')) ?>">Notre histoire</a></li>
          <li><a href="<?= e(url('designer.php?slug=philippe-starck')) ?>">Designers</a></li>
          <li><a href="<?= e(url('materiaux.php')) ?>">Matières</a></li>
          <li><a href="<?= e(url('page.php?p=showrooms')) ?>">Showrooms</a></li>
        </ul>
      </nav>
      <nav class="pied__col" aria-label="Service client">
        <h2>Service client</h2>
        <ul>
          <li><a href="<?= e(url('page.php?p=livraison')) ?>">Livraison</a></li>
          <li><a href="<?= e(url('page.php?p=entretien')) ?>">Guide d'entretien</a></li>
          <li><a href="<?= e(url('contact.php')) ?>">Contact</a></li>
          <li><a href="<?= e(url('suivi.php')) ?>">Suivre ma commande</a></li>
          <li><a href="<?= e(url('page.php?p=retours')) ?>">Retours et échanges</a></li>
          <li><a href="<?= e(url('page.php?p=faq')) ?>">Questions fréquentes</a></li>
          <li><a href="<?= e(url('compte/')) ?>">Mon compte</a></li>
        </ul>
      </nav>
      <div class="pied__col">
        <h2>Copenhague</h2>
        <address>Frederiksgade 7<br>1265 København K<br>Lun–sam · 10h–18h</address>
      </div>
    </div>
    <p class="pied__geant" aria-hidden="true">furniteo</p>
    <div class="pied__bas">
      <span>© <?= date('Y') ?> furniteo · Projet de test, aucun paiement réel</span>
      <ul>
        <li><a href="<?= e(url('page.php?p=confidentialite')) ?>">Confidentialité</a></li>
        <li><a href="<?= e(url('page.php?p=cgv')) ?>">Conditions</a></li>
        <li><a href="<?= e(url('page.php?p=accessibilite')) ?>">Accessibilité</a></li>
        <li><span>FR / EUR</span></li>
      </ul>
    </div>
  </div>
</footer>
</body>
</html>
