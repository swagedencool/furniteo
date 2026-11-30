# Tests d'attaque contre le site local furniteo (http://localhost/furniteo uniquement).
import re, sys, urllib.request, urllib.parse, urllib.error, http.cookiejar

BASE = 'http://localhost/furniteo/'
resultats = []

def session():
    jar = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), PasDeRedirection())
    return op, jar

class PasDeRedirection(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None

def requete(op, chemin, donnees=None, entetes=None):
    corps = urllib.parse.urlencode(donnees).encode() if donnees is not None else None
    req = urllib.request.Request(BASE + chemin, data=corps, headers=entetes or {})
    try:
        r = op.open(req, timeout=15)
        return r.status, r.headers, r.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e:
        return e.code, e.headers, e.read().decode('utf-8', 'replace')

def jeton(html):
    m = re.search(r'name="csrf" value="([a-f0-9]+)"', html)
    return m.group(1) if m else ''

def verdict(nom, ok, detail=''):
    resultats.append((ok, nom, detail))

# 1. Force brute sur la connexion client, en changeant de cookie à CHAQUE essai
dernier = ''
for i in range(7):
    op, _ = session()
    _, _, page = requete(op, 'compte/connexion.php')
    _, _, rep = requete(op, 'compte/connexion.php', {'csrf': jeton(page), 'email': 'victime@exemple.test', 'motdepasse': f'faux{i}', 'retour': ''})
    dernier = rep
verdict('Force brute connexion client (cookie changé à chaque essai)', 'Trop de tentatives' in dernier,
        'bloqué au 6e essai' if 'Trop de tentatives' in dernier else 'NON BLOQUÉ')

# 2. Envoi de formulaire sans jeton CSRF
op, _ = session()
code, _, _ = requete(op, 'actions/panier.php', {'action': 'vider'})
verdict('Requête sans jeton CSRF (falsification de requête)', code == 403, f'HTTP {code}')

# 3. Injections SQL dans la recherche, la fiche produit, l'API
op, _ = session()
for chemin in ["boutique.php?q=%27%20OR%201%3D1%20--%20", "produit.php?slug=%27%20UNION%20SELECT%20motdepasse%20FROM%20admin--",
               "api/recherche.php?q=%27%3B%20DROP%20TABLE%20produits%3B--", "boutique.php?prix_min=1%20OR%201%3D1&tri=nom%3BDROP"]:
    code, _, html = requete(op, chemin)
    fuite = re.search(r'SQLSTATE|syntax|mysql|PDOException|\$2y\$', html, re.I)
    verdict(f'Injection SQL : {chemin[:45]}', not fuite and code in (200, 404), f'HTTP {code}, aucune fuite' if not fuite else 'FUITE')

# 4. XSS réfléchi dans la recherche
op, _ = session()
code, _, html = requete(op, 'boutique.php?q=%3Cscript%3Ealert(1)%3C%2Fscript%3E')
verdict('XSS réfléchi dans la recherche', '<script>alert(1)</script>' not in html and '&lt;script&gt;' in html, 'balise échappée')

# 5. Accès à l'administration sans être connecté
for chemin in ['admin/', 'admin/produits.php', 'admin/commandes.php', 'admin/clients.php', 'admin/promos.php', 'admin/messages.php']:
    op, _ = session()
    code, h, _ = requete(op, chemin)
    verdict(f'Accès admin sans connexion : {chemin}', code in (302, 403) and 'admin' not in (h.get('Location') or 'login'), f'HTTP {code} → {h.get("Location")}')

# 6. Accès aux commandes / récapitulatifs d'autrui
op, _ = session()
for chemin in ['confirmation.php?n=FUR-000000-AAAAAA', 'facture.php?n=FUR-000000-AAAAAA']:
    code, _, _ = requete(op, chemin)
    verdict(f'Commande d\'un autre client : {chemin.split("?")[0]}', code == 404, f'HTTP {code}')

# 7. Redirection ouverte vers un site pirate
op, _ = session()
_, _, page = requete(op, '')
code, h, _ = requete(op, 'newsletter.php', {'csrf': jeton(page), 'email': 'pas-un-email', 'retour': 'https://site-pirate.test/'})
loc = h.get('Location') or ''
verdict('Redirection ouverte (retour=https://site-pirate…)', 'site-pirate' not in loc, f'redirigé vers {loc}')

# 8. Fixation de session : l'attaquant impose son identifiant de session
op, jar = session()
code, h, _ = requete(op, 'compte/connexion.php', entetes={'Cookie': 'furniteo_session=identifiantchoisiparlattaquant1234567890ab'})
nouveau = h.get('Set-Cookie') or ''
verdict('Fixation de session (identifiant imposé)', 'identifiantchoisi' not in nouveau and 'furniteo_session=' in nouveau, 'identifiant imposé refusé, nouveau généré')

# 9. Erreurs PHP affichées (paramètre tableau inattendu)
op, _ = session()
code, _, html = requete(op, 'produit.php?slug[]=x')
verdict('Affichage d\'erreurs PHP (paramètre piégé)', not re.search(r'Warning|Notice|Fatal error|on line \d+|C:\\\\xampp', html), f'HTTP {code}, aucun message technique')

# 10. Remontée de dossier dans les pages
op, _ = session()
code, _, html = requete(op, 'page.php?p=..%2F..%2Fconfig%2Fidentifiants')
verdict('Remontée de dossier (page.php?p=../../config)', 'motdepasse' not in html and code == 404, f'HTTP {code}')

# 11. Fichiers sensibles
for chemin in ['config/identifiants.php', 'config/connexion.php', 'install/schema.sql', '.claude/skills/senior-backend/SKILL.md', '.htaccess', 'includes/header.php', 'uploads/']:
    op, _ = session()
    code, _, html = requete(op, chemin)
    verdict(f'Fichier sensible : {chemin}', code in (403, 404) and 'motdepasse' not in html, f'HTTP {code}')

# 12. En-têtes de sécurité
op, _ = session()
_, h, _ = requete(op, 'boutique.php')
for e in ['Content-Security-Policy', 'X-Frame-Options', 'X-Content-Type-Options', 'Referrer-Policy']:
    verdict(f'En-tête {e}', bool(h.get(e)), (h.get(e) or 'absent')[:60])
verdict('Version de PHP masquée', not h.get('X-Powered-By'), 'X-Powered-By absent')

ok = sum(1 for r in resultats if r[0])
for bon, nom, detail in resultats:
    print(('✅' if bon else '❌'), nom, '—', detail)
print(f'\n{ok} / {len(resultats)} tests réussis')
