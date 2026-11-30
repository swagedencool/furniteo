# Rapport de sécurité — furniteo

*Audit réalisé le 29 novembre 2026 sur le site local `http://localhost/furniteo/`.*

## En bref

Le site a été relu fichier par fichier puis **attaqué pour de vrai** par un script de test
(31 attaques). Une faille a été trouvée et corrigée. **Résultat final : 31 tests réussis sur 31.**

Il reste **3 réglages de XAMPP** (hors du site) à faire de ton côté, décrits en fin de rapport.

---

## 1. Ce qui était déjà solide

| Risque | Protection en place |
|---|---|
| Injection SQL | Toutes les requêtes sont préparées (`?`), aucune valeur n'est collée dans le SQL |
| XSS (script injecté) | Les 130 affichages du site passent par `e()` (échappement HTML) |
| Falsification de formulaire (CSRF) | Jeton secret vérifié sur chaque formulaire |
| Mots de passe | Chiffrés avec `password_hash` (bcrypt), jamais stockés en clair |
| Accès aux commandes d'autrui | Chaque commande est vérifiée contre son propriétaire |
| Prix et remises | Toujours recalculés côté serveur, jamais repris du navigateur |
| Images téléversées (admin) | Vrai type vérifié, 5 Mo max, nom aléatoire, dossier sans exécution de PHP |
| Redirections | Seulement vers des pages du site (pas de redirection vers un site pirate) |
| Base de données | Utilisateur dédié `furniteo_app` sans droits de structure (pas de `root`) |

## 2. Ce qui a été corrigé ou renforcé

| # | Problème | Gravité | Correction |
|---|---|---|---|
| 1 | **Faille CSRF** : une session neuve acceptait un formulaire forgé avec un jeton vide | **Élevée** | Un jeton vide ou mal formé est toujours refusé |
| 2 | Force brute : la limite de 5 essais était stockée dans la session, contournable en supprimant son cookie | Élevée | Comptage **par adresse IP** en base (table `tentatives`) : connexion, suivi de commande, mot de passe oublié, contact, newsletter |
| 3 | Messages d'erreur PHP affichés au visiteur (chemins du serveur) | Moyenne | Erreurs masquées, envoyées dans le journal |
| 4 | Identifiant de session imposable (fixation de session) | Moyenne | Mode strict des sessions, cookie renommé, `HttpOnly` + `SameSite` |
| 5 | Aucun en-tête de sécurité | Moyenne | Politique de contenu stricte (CSP avec jeton par page), anti-clickjacking, `nosniff`, `Referrer-Policy`, `Permissions-Policy` |
| 6 | Fichiers internes lisibles (`.claude/`, `.gitignore`…) | Moyenne | Fichiers cachés, `.sql`, `.md`, `config/`, `includes/`, `install/` bloqués |
| 7 | Admin accessible depuis tout le Wi-Fi | Moyenne | `admin/` et `login.php` réservés à cet ordinateur |
| 8 | Session admin sans expiration | Faible | Déconnexion après 30 min d'inactivité |
| 9 | Version de PHP annoncée (`X-Powered-By`) | Faible | Masquée |
| 10 | JavaScript écrit dans le HTML (`onclick`, `onsubmit`…) | Faible | Déplacé dans `app.js` pour permettre la CSP stricte |

## 3. Les attaques testées (31 / 31 bloquées)

- Force brute sur la connexion **en changeant de cookie à chaque essai** → bloquée au 6ᵉ essai
- Formulaire envoyé sans jeton CSRF → refusé (403)
- 4 injections SQL (recherche, fiche produit, API, filtres) → aucune fuite
- Script injecté dans la recherche → affiché comme du texte, jamais exécuté
- 6 pages d'administration ouvertes sans être connecté → renvoi vers la connexion
- Commande et récapitulatif d'un autre client → page introuvable
- Redirection vers un site pirate → reste sur furniteo
- Identifiant de session imposé → refusé, un nouveau est créé
- Paramètre piégé pour provoquer une erreur PHP → aucun message technique
- Remontée de dossier (`../../config`) → page introuvable
- 7 fichiers sensibles (identifiants, SQL, configuration…) → inaccessibles
- 5 en-têtes de sécurité → tous présents

Le script de test est rejouable à tout moment pour vérifier qu'une modification n'a rien cassé.

## 4. À faire de ton côté (réglages XAMPP)

Ces réglages concernent tout XAMPP, pas seulement furniteo : je ne les ai pas modifiés sans ton accord.

1. **Mettre un mot de passe au compte MySQL `root`** (il n'en a aucun).
   N'importe quel programme de ta machine peut aujourd'hui lire ou effacer toutes tes bases.
   *phpMyAdmin → Comptes d'utilisateurs → root → Modifier le mot de passe*, puis reporter ce mot de passe
   dans `C:\xampp\phpMyAdmin\config.inc.php`.
2. **Masquer la version d'Apache** : dans `C:\xampp\apache\conf\extra\httpd-default.conf`,
   remplacer `ServerTokens Full` par `ServerTokens Prod`, puis redémarrer Apache.
3. **Réserver Apache et MySQL à ta machine** si tu n'as pas besoin d'y accéder depuis ton téléphone :
   - `httpd.conf` : `Listen 80` → `Listen 127.0.0.1:80`
   - `my.ini` (section `[mysqld]`) : ajouter `bind-address=127.0.0.1`

Et un ménage : **supprimer le dossier `C:\xampp\htdocs\testshop`**, l'ancienne copie du site,
toujours en ligne sur `/testshop/` et qui ne bénéficie pas de ces protections.

## 5. Avant une mise en ligne publique

- Passer le site en **HTTPS** (certificat Let's Encrypt) : le cookie de session deviendra automatiquement `secure`.
- Activer l'en-tête `Strict-Transport-Security` une fois le HTTPS en place.
- Changer le mot de passe administrateur pour une phrase longue et unique.
- Faire des **sauvegardes automatiques** de la base de données.
- Garder PHP, Apache et MariaDB **à jour**.
