# Construit la version démo STATIQUE de furniteo (pour GitHub Pages) à partir du site local.
# Le site doit tourner sur http://localhost/furniteo/ (Apache + MySQL).
#
#   python construire.py <dossier_sortie> <chemin_public>
#   ex. : python construire.py ../../docs /furniteo/          (GitHub Pages, dépôt « furniteo »)
#         python construire.py C:/xampp/htdocs/furniteo-demo /furniteo-demo/   (test en local)
#
# Les pages sont rendues par le vrai PHP puis enregistrées en .html ; assets/demo/demo.js
# remplace ensuite le serveur dans le navigateur (panier, favoris, promos, commande…).
import html, json, re, shutil, subprocess, sys
from pathlib import Path
from urllib.parse import urlsplit, parse_qs
import requests

SITE = Path(__file__).resolve().parents[2]
SOURCE, PREFIXE = 'http://localhost/furniteo/', '/furniteo/'
SORTIE = Path(sys.argv[1]).resolve()
CIBLE = sys.argv[2] if len(sys.argv) > 2 else '/furniteo/'
assert CIBLE.startswith('/') and CIBLE.endswith('/'), 'chemin_public doit commencer et finir par /'

# Pages qui n'existent pas dans la démo (administration, actions serveur, pages liées à une vraie commande)
EXCLUS = ('admin/', 'login.php', 'actions/', 'api/', 'newsletter.php', 'facture.php', 'confirmation.php',
          'compte/deconnexion.php', 'compte/reinitialiser.php', 'compte/profil.php', 'compte/index.php')
A_SLUG = {'produit.php': 'slug', 'collection.php': 'slug', 'designer.php': 'slug', 'page.php': 'p'}


def destination(url):
    """URL locale du site PHP → (chemin du fichier .html à produire ou None, URL publique)."""
    morceaux = urlsplit(html.unescape(url))
    chemin, requete, ancre = morceaux.path[len(PREFIXE):], morceaux.query, morceaux.fragment
    suffixe = ('#' + ancre) if ancre else ''
    if chemin.startswith('assets/paquet.php'):
        return None, CIBLE + ('assets/site.css' if 'type=css' in requete else 'assets/site.js')
    if chemin.startswith(('assets/', 'uploads/')):
        return None, CIBLE + chemin
    if chemin in ('', 'index.php'):
        return 'index.html', CIBLE + suffixe
    if chemin == 'compte/':
        chemin = 'compte/connexion.php'
    if chemin == 'page.php' and requete == 'p=designers':   # redirigée par le PHP vers la page designer
        chemin, requete = 'designer.php', 'slug=philippe-starck'
    if chemin in A_SLUG and parse_qs(requete).get(A_SLUG[chemin]):
        fichier = chemin[:-4] + '-' + parse_qs(requete)[A_SLUG[chemin]][0] + '.html'
        return fichier, CIBLE + fichier + suffixe
    if chemin.endswith('.php'):
        fichier = chemin[:-4] + '.html'
        # Les filtres de la boutique restent dans l'URL : la démo les applique dans le navigateur
        return fichier, CIBLE + fichier + ('?' + requete if requete else '') + suffixe
    return None, CIBLE + chemin + ('?' + requete if requete else '') + suffixe


def source_de(fichier):
    """Fichier .html → URL PHP à télécharger."""
    if fichier == 'index.html':
        return SOURCE
    for php, cle in A_SLUG.items():
        if fichier.startswith(php[:-4] + '-'):
            return f"{SOURCE}{php}?{cle}={fichier[len(php) - 3:-5]}"
    return SOURCE + fichier[:-5] + '.php'


URL_LOCALE = re.compile(r'(?:http://localhost)?' + re.escape(PREFIXE) + r'[^"\'\s<>)]*')


def reecrire(page, liens):
    """Réécrit toutes les URL du site, note les pages liées, ajoute le bandeau et les scripts de la démo."""
    def remplacer(m):
        fichier, public = destination(m.group(0).replace('http://localhost', ''))
        if fichier and not fichier.startswith(EXCLUS) and fichier[:-5] + '.php' not in EXCLUS:
            liens.add(fichier)
        return html.escape(public, quote=False) if '&amp;' in m.group(0) else public
    page = URL_LOCALE.sub(remplacer, page)
    page = re.sub(r'(<script src="[^"]*assets/site\.js"[^>]*></script>)',
                  r'\1\n  <script src="' + CIBLE + r'assets/demo/donnees.js" defer></script>'
                  r'\n  <script src="' + CIBLE + r'assets/demo/demo.js" defer></script>', page, count=1)
    page = re.sub(r'(<body[^>]*>)', r'\1\n<div class="demo-bandeau" role="note" style="background:#111110;color:#f2efe8;'
                  r'font:500 12.5px/1.4 Inter,sans-serif;text-align:center;padding:.5rem 1rem">Version de démonstration : '
                  r'les commandes et les comptes ne sont pas réels, tout reste dans ton navigateur.</div>', page, count=1)
    return page


def enregistrer(fichier, contenu):
    chemin = SORTIE / fichier
    chemin.parent.mkdir(parents=True, exist_ok=True)
    chemin.write_text(contenu, encoding='utf-8')


def jeton(page):
    return re.search(r'name="csrf" value="([a-f0-9]+)"', page).group(1)


if SORTIE.exists():
    shutil.rmtree(SORTIE)
SORTIE.mkdir(parents=True)

# 1) Toutes les pages publiques, en suivant les liens depuis l'accueil (visiteur neuf : panier vide)
visiteur = requests.Session()
a_faire = ['index.html', 'boutique.html', 'contact.html', 'suivi.html', 'compte/connexion.html',
           'compte/inscription.html', 'compte/mot-de-passe-oublie.html', 'panier.html', '404.html', 'confirmation.html']
faites = set()
while a_faire:
    fichier = a_faire.pop(0)
    if fichier in faites:
        continue
    faites.add(fichier)
    r = visiteur.get(source_de(fichier), allow_redirects=False, timeout=30)
    if r.status_code not in (200, 404) or (r.status_code == 404 and fichier not in ('404.html', 'confirmation.html')):
        print(f'  ignorée ({r.status_code}) : {fichier}')
        continue
    liens = set()
    enregistrer(fichier, reecrire(r.text, liens))
    a_faire += sorted(liens - faites)
print(f'{len(faites)} pages parcourues')

# 2) Pages « à état » rendues avec TOUT le catalogue : la démo masque ensuite ce qui n'est pas dans le panier
plein = requests.Session()
accueil = plein.get(SOURCE + 'boutique.php', timeout=30).text
donnees = json.loads(subprocess.run(['C:/xampp/php/php.exe', str(SITE / 'install/demo/exporter-donnees.php')],
                                    capture_output=True, text=True, encoding='utf-8', check=True).stdout)
for p in donnees['produits']:
    entetes = {'Accept': 'application/json'}
    plein.post(SOURCE + 'actions/favori.php', data={'csrf': jeton(accueil), 'produit_id': p['id']}, headers=entetes)
    if p['stock'] > 0:
        plein.post(SOURCE + 'actions/panier.php', data={'csrf': jeton(accueil), 'action': 'ajouter', 'produit_id': p['id']}, headers=entetes)
for fichier, url in [('panier.html', 'panier.php'), ('commande.html', 'commande.php'), ('favoris.html', 'favoris.php'),
                     ('assets/demo/mini-panier.html', 'api/mini-panier.php')]:
    enregistrer(fichier, reecrire(plein.get(SOURCE + url, timeout=30).text, set()))

# 3) Feuilles de style et scripts regroupés, images, et la couche démo
(SORTIE / 'assets').mkdir(exist_ok=True)
(SORTIE / 'assets/site.css').write_text(visiteur.get(SOURCE + 'assets/paquet.php?type=css').text, encoding='utf-8')
(SORTIE / 'assets/site.js').write_text(visiteur.get(SOURCE + 'assets/paquet.php?type=js').text, encoding='utf-8')
shutil.copytree(SITE / 'assets/img', SORTIE / 'assets/img')
for f in (SITE / 'install/demo').glob('*.js'):
    shutil.copy(f, SORTIE / 'assets/demo' / f.name)
for p in donnees['produits']:
    p['url'] = destination(PREFIXE + 'produit.php?slug=' + p['slug'])[1]
    if not p['image'].startswith('http'):
        p['image'] = CIBLE + re.sub(r'^(assets/img/.*)\.jpg$', r'\1.webp', p['image'])
donnees['base'] = CIBLE
(SORTIE / 'assets/demo/donnees.js').write_text('window.FURNITEO_DEMO = ' + json.dumps(donnees, ensure_ascii=False) + ';\n', encoding='utf-8')
(SORTIE / '.nojekyll').write_text('')   # GitHub Pages : servir les fichiers tels quels
print('Démo construite dans', SORTIE)
