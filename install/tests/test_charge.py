# Test de montée en charge du site local furniteo (http://localhost/furniteo uniquement).
# Simule des visiteurs simultanés qui naviguent comme de vrais clients :
# accueil → boutique → fiche produit → recherche instantanée → ajout au panier → panier.
# Usage : python test_charge.py            (paliers 10, 50, 100, 200, 400 visiteurs)
#         python test_charge.py 20 100 300 (paliers personnalisés)
import re, sys, time, random, threading, statistics, subprocess
import urllib.request, urllib.parse, urllib.error, http.cookiejar
import requests
from concurrent.futures import ThreadPoolExecutor

BASE = 'http://localhost/furniteo/'
DUREE_PALIER = 20  # secondes par palier
PALIERS = [int(x) for x in sys.argv[1:]] or [10, 50, 100, 200, 400]
MYSQL = r'C:\xampp\mysql\bin\mysql.exe'

# Récupère la liste des produits une fois
html = urllib.request.urlopen(BASE + 'boutique.php', timeout=20).read().decode()
SLUGS = sorted(set(re.findall(r'produit\.php\?slug=([a-z0-9-]+)', html)))
IDS = sorted(set(re.findall(r'name="produit_id" value="(\d+)"', html)))
RECHERCHES = ['lampe', 'table', 'chaise', 'fauteuil', 'vase', 'canap', 'bois']


def mysql_stat(nom):
    try:
        out = subprocess.run([MYSQL, '-u', 'root', '-N', '-e', f"SHOW GLOBAL STATUS LIKE '{nom}'"],
                             capture_output=True, text=True, timeout=10).stdout.split()
        return int(out[1])
    except Exception:
        return -1


class Mesures:
    def __init__(self):
        self.verrou = threading.Lock()
        self.temps, self.erreurs, self.codes = [], 0, {}

    def noter(self, duree, code):
        with self.verrou:
            self.temps.append(duree)
            self.codes[code] = self.codes.get(code, 0) + 1
            if code != 200:
                self.erreurs += 1


def visiteur(fin, m):
    """Un visiteur avec sa propre session qui enchaîne un parcours d'achat tant que le palier dure."""
    while time.time() < fin:
        # Une session = un navigateur : cookies gardés et connexion réutilisée (keep-alive), comme un vrai visiteur
        nav = requests.Session()

        def get(chemin, donnees=None, entetes=None):
            t = time.perf_counter()
            try:
                if donnees is None:
                    r = nav.get(BASE + chemin, headers=entetes, timeout=30)
                else:
                    r = nav.post(BASE + chemin, data=donnees, headers=entetes, timeout=30)
                corps, code = r.text, r.status_code
                if code == 200 and 'Erreur de connexion' in corps[:300]:
                    code = 'BDD'
            except Exception:
                corps, code = '', 'échec'
            m.noter(time.perf_counter() - t, code)
            return corps

        page = get('')
        if time.time() >= fin: break
        get('boutique.php')
        get('produit.php?slug=' + random.choice(SLUGS))
        get('api/recherche.php?q=' + random.choice(RECHERCHES), entetes={'Accept': 'application/json'})
        jeton = re.search(r'name="csrf" value="([a-f0-9]+)"', page)
        if jeton and IDS:
            d = {'csrf': jeton.group(1), 'action': 'ajouter', 'produit_id': random.choice(IDS), 'quantite': 1}
            get('actions/panier.php', d, {'Accept': 'application/json'})
        get('panier.php')
        nav.close()


def palier(n):
    m = Mesures()
    fin = time.time() + DUREE_PALIER
    debut = time.time()
    with ThreadPoolExecutor(max_workers=n) as pool:
        for _ in range(n):
            pool.submit(visiteur, fin, m)
    duree = time.time() - debut
    t = sorted(m.temps) or [0]
    p95 = t[int(len(t) * 0.95) - 1] if len(t) > 1 else t[0]
    return {
        'visiteurs': n, 'requetes': len(m.temps), 'par_seconde': len(m.temps) / duree,
        'median_ms': statistics.median(t) * 1000, 'p95_ms': p95 * 1000, 'max_ms': t[-1] * 1000,
        'erreurs': m.erreurs, 'taux_erreur': 100 * m.erreurs / max(1, len(m.temps)), 'codes': m.codes,
    }


print(f'{len(SLUGS)} produits trouvés · paliers : {PALIERS} visiteurs simultanés · {DUREE_PALIER} s chacun\n')
print(f"{'Visiteurs':>9} | {'Requêtes':>8} | {'Req/s':>6} | {'Médiane':>8} | {'95 %':>8} | {'Max':>8} | {'Erreurs':>8} | MySQL connexions max")
resultats = []
for n in PALIERS:
    r = palier(n)
    r['mysql_max'] = mysql_stat('Max_used_connections')
    resultats.append(r)
    print(f"{r['visiteurs']:>9} | {r['requetes']:>8} | {r['par_seconde']:>6.0f} | {r['median_ms']:>6.0f}ms | "
          f"{r['p95_ms']:>6.0f}ms | {r['max_ms']:>6.0f}ms | {r['taux_erreur']:>7.1f}% | {r['mysql_max']}")
    if r['taux_erreur'] > 20:
        print('\nPlus de 20 % d\'erreurs : arrêt de la montée en charge.')
        break
    time.sleep(3)

print('\nCodes HTTP du dernier palier :', resultats[-1]['codes'])
print('MySQL toujours en vie :', mysql_stat('Uptime') > 0)
