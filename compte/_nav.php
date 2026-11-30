<?php // Menu de l'espace client. Avant d'inclure : $ongletCompte = 'commandes' | 'profil'. ?>
<nav class="compte__nav" aria-label="Mon compte">
  <ul>
    <li><a href="<?= e(url('compte/')) ?>"<?= $ongletCompte === 'commandes' ? ' aria-current="page"' : '' ?>>Mes commandes</a></li>
    <li><a href="<?= e(url('compte/profil.php')) ?>"<?= $ongletCompte === 'profil' ? ' aria-current="page"' : '' ?>>Mes informations</a></li>
    <li><a href="<?= e(url('favoris.php')) ?>">Mes favoris</a></li>
    <li>
      <form method="post" action="<?= e(url('compte/deconnexion.php')) ?>">
        <?= csrfChamp() ?>
        <button type="submit">Se déconnecter</button>
      </form>
    </li>
  </ul>
</nav>
