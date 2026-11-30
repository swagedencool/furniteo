# furniteo

Boutique en ligne de mobilier contemporain, développée en **PHP 8 / MySQL sans framework** :
catalogue, panier, codes promo, commande, espace client et administration, avec un design « verre dépoli ».

**▶ Démo en ligne : https://swagedencool.github.io/furniteo/**

![Page d'accueil de furniteo](.github/apercu.jpg)

> La démo en ligne est une version statique : les pages sont générées par le vrai PHP, puis un script
> rejoue le serveur dans le navigateur (panier, favoris, promos, commande). Rien n'est envoyé nulle part
> et les données du visiteur s'effacent d'elles-mêmes après 24 h.
> Essaie le code promo **BIENVENUE10**.

## Fonctionnalités

**Côté client**
- Catalogue filtrable (catégorie, prix, disponibilité, nouveautés), tri et recherche instantanée
- Fiches produits avec galerie, stock en direct et alerte de retour en stock
- Panier avec mini-panier, quantités limitées au stock, codes promo (pourcentage ou montant, minimum, expiration)
- Panier fusionné à la connexion et retrouvé sur tous les appareils
- Tunnel de commande, confirmation, facture imprimable, suivi de commande
- Favoris, produits vus récemment, espace client, mot de passe oublié

**Côté administration**
- Tableau de bord, produits (avec envoi de photos), commandes et statuts, clients, codes promo, messages

**Expérience**
- Design en verre dépoli, intro animée du logo, transitions entre les pages, apparitions au défilement
- Pages éditoriales : designer, matériaux, collections

## Sécurité

Audit complet, détaillé dans [SECURITE.md](SECURITE.md). Un script rejoue **31 attaques**, toutes bloquées :

- Requêtes SQL toujours préparées, affichages échappés (XSS), jeton CSRF sur chaque formulaire
- Mots de passe hachés (bcrypt), sessions durcies, limitation des tentatives par adresse IP
- En-têtes de sécurité (CSP avec nonce, anti-clickjacking…), fichiers sensibles inaccessibles
- La base est utilisée avec un compte dédié aux droits limités, **jamais root**

```
python install/tests/tests_attaques.py
```

## Montée en charge

`install/tests/test_charge.py` simule des visiteurs qui font tous un parcours d'achat complet en même temps.
Sur un simple PC sous XAMPP : **800 visiteurs simultanés, 0 % d'erreur**, environ 450 pages par seconde.

## Installation locale (XAMPP)

1. Copier le projet dans `C:\xampp\htdocs\furniteo`
2. Créer la base et les tables :
   ```
   C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE furniteo CHARACTER SET utf8mb4"
   C:\xampp\mysql\bin\mysql -u root furniteo < install\schema.sql
   ```
   puis, dans l'ordre, `schema-v2.sql`, `schema-v3-index.sql`, `schema-v4-securite.sql` et `schema-v5-admin.sql`.
3. Créer le compte MySQL du site et copier `config/identifiants.exemple.php` en `config/identifiants.php`
   (les instructions sont dans le fichier)
4. Ouvrir http://localhost/furniteo/

## Régénérer la démo statique

```
python install/demo/construire.py docs /furniteo/
```

## Technologies

PHP 8.2 · MariaDB / MySQL · HTML, CSS et JavaScript sans bibliothèque · Apache (XAMPP)
