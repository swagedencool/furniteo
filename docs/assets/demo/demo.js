// furniteo — couche « démo » pour la version statique (GitHub Pages).
// Remplace le serveur PHP dans le navigateur : panier, favoris, codes promo, recherche et commande
// sont gérés ici et enregistrés dans le localStorage du visiteur. Le reste du site (app.js) est inchangé :
// ses appels fetch() vers actions/… et api/… sont simplement interceptés.
(() => {
  'use strict';

  const D = window.FURNITEO_DEMO;
  const BASE = D.base;
  const P = new Map(D.produits.map((p) => [p.id, p]));
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const page = location.pathname.slice(BASE.length) || 'index.html';
  const params = new URLSearchParams(location.search);

  // ---------- État du visiteur ----------
  const CLE = 'furniteo-demo';
  let etat;
  try { etat = JSON.parse(localStorage.getItem(CLE)) || {}; } catch { etat = {}; }
  // Données de démo éphémères : tout est effacé 24 h après la première visite
  const DUREE_VIE = 24 * 60 * 60 * 1000;
  if (!etat.cree_le || Date.now() - etat.cree_le > DUREE_VIE) etat = { cree_le: Date.now() };
  etat = { panier: {}, favoris: [], code: null, commandes: [], ...etat };
  const sauver = () => localStorage.setItem(CLE, JSON.stringify(etat));

  // ---------- Formats identiques au PHP ----------
  const prix = (n) => new Intl.NumberFormat('fr-FR', {
    style: 'currency', currency: 'EUR', minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: n % 1 ? 2 : 0,
  }).format(n);
  const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  const dateFr = (iso) => { const d = new Date(iso); return `${d.getDate()} ${MOIS[d.getMonth()]} ${d.getFullYear()}`; };
  const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const sansAccents = (t) => String(t ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  const pluriel = (n, mot) => `${n} ${mot}${n > 1 ? 's' : ''}`;

  class ErreurBoutique extends Error {}

  // ---------- Panier (mêmes règles que config/boutique.php) ----------
  function fixer(id, quantite) {
    let q = Math.max(0, quantite | 0);
    if (q > 0) {
      const p = P.get(id);
      if (!p || p.stock <= 0) throw new ErreurBoutique("Ce produit n'est plus disponible.");
      q = Math.min(q, p.stock, D.qte_max);
    }
    if (q === 0) delete etat.panier[id]; else etat.panier[id] = q;
    sauver();
    return q;
  }
  const nombre = () => Object.values(etat.panier).reduce((a, b) => a + b, 0);

  function calculerRemise(code, sousTotal) {
    const c = D.codes.find((x) => x.code === code);
    if (!c) return [0, "Ce code n'existe pas."];
    if (c.expire_le && c.expire_le < new Date().toISOString().slice(0, 10)) return [0, `Ce code a expiré le ${dateFr(c.expire_le)}.`];
    if (sousTotal < +c.minimum) return [0, `Ce code est valable dès ${prix(+c.minimum)} d'achat.`];
    const r = c.type === 'pourcent' ? Math.round(sousTotal * c.valeur) / 100 : +c.valeur;
    return [Math.min(r, sousTotal), null];
  }

  function detail(livraison = 'standard') {
    const lignes = Object.entries(etat.panier)
      .map(([id, q]) => ({ p: P.get(+id), q }))
      .filter((l) => l.p && l.p.stock > 0)
      .map((l) => ({ ...l, q: Math.min(l.q, l.p.stock), total: l.p.prix * Math.min(l.q, l.p.stock) }));
    const sousTotal = lignes.reduce((s, l) => s + l.total, 0);
    let remise = 0, code = etat.code, erreurCode = null;
    if (code && lignes.length) {
      [remise, erreurCode] = calculerRemise(code, sousTotal);
      if (erreurCode) code = null;
    }
    const frais = lignes.length ? (D.livraisons[livraison]?.prix || 0) : 0;
    return { lignes, nombre: lignes.reduce((s, l) => s + l.q, 0), sous_total: sousTotal, code, remise, erreurCode, frais,
      total: sousTotal - remise + frais };
  }

  // Équivalent de actions/panier.php
  function actionPanier(f) {
    const action = f.get('action');
    const id = parseInt(f.get('produit_id'), 10);
    const quantite = parseInt(f.get('quantite') ?? '1', 10) || 0;
    const p = P.get(id);
    let message = '';
    try {
      switch (action) {
        case 'ajouter': {
          if (!p) throw new ErreurBoutique("Ce produit n'est plus disponible.");
          const avant = etat.panier[id] || 0, demande = Math.max(1, quantite);
          const apres = fixer(id, avant + demande);
          message = apres - avant >= demande ? `« ${p.nom} » ajouté au panier.`
            : apres > avant ? `Seulement ${apres - avant} ajouté(s) : quantité maximale atteinte pour « ${p.nom} ».`
              : `Quantité maximale déjà atteinte pour « ${p.nom} » (${apres} dans le panier).`;
          break;
        }
        case 'modifier': {
          const q = fixer(id, quantite);
          message = q === 0 ? 'Article retiré du panier.' : q < quantite ? `Quantité limitée à ${q} (stock disponible).` : 'Quantité mise à jour.';
          break;
        }
        case 'retirer':
          fixer(id, 0);
          message = p ? `« ${p.nom} » retiré du panier.` : 'Article retiré du panier.';
          break;
        case 'vider':
          etat.panier = {}; etat.code = null; sauver();
          message = 'Panier vidé.';
          break;
        case 'plus_tard':
          if (!p) throw new ErreurBoutique('Produit introuvable.');
          if (!etat.favoris.includes(id)) etat.favoris.push(id);
          fixer(id, 0);
          message = `« ${p.nom} » est gardé dans tes favoris.`;
          break;
        case 'code': {
          const code = String(f.get('code') || '').trim().toUpperCase();
          if (!code) throw new ErreurBoutique('Saisis un code promo.');
          const [remise, erreur] = calculerRemise(code, detail().sous_total);
          if (erreur) throw new ErreurBoutique(erreur);
          etat.code = code; sauver();
          message = `Code ${code} appliqué : −${prix(remise)}.`;
          break;
        }
        case 'retirer_code':
          etat.code = null; sauver();
          message = 'Code promo retiré.';
          break;
        case 'ensemble': {
          const cid = parseInt(f.get('collection_id'), 10);
          let n = 0;
          D.produits.filter((x) => x.collection_id === cid && x.stock > 0 && !etat.panier[x.id]).forEach((x) => { fixer(x.id, 1); n++; });
          if (!n) throw new ErreurBoutique('Toutes les pièces disponibles sont déjà dans ton panier.');
          message = `${n} pièce(s) de la collection ajoutée(s) au panier.`;
          break;
        }
        default:
          throw new ErreurBoutique('Action inconnue.');
      }
      return { ok: true, message, nombre: nombre() };
    } catch (e) {
      if (!(e instanceof ErreurBoutique)) throw e;
      return { ok: false, message: e.message, nombre: nombre() };
    }
  }

  function actionFavori(f) {
    const id = parseInt(f.get('produit_id'), 10);
    if (!P.has(id)) return { ok: false, message: 'Produit invalide.' };
    const favori = !etat.favoris.includes(id);
    etat.favoris = favori ? [...etat.favoris, id] : etat.favoris.filter((x) => x !== id);
    sauver();
    return { ok: true, favori, message: favori ? 'Ajouté à tes favoris.' : 'Retiré de tes favoris.' };
  }

  // Équivalent de api/recherche.php (insensible à la casse et aux accents, comme MySQL)
  function correspond(p, q, large) {
    const champs = large ? [p.nom, p.description, p.matiere, p.sous_titre, p.designer, p.collection] : [p.nom, p.matiere, p.categorie_nom];
    return champs.some((c) => sansAccents(c).includes(q));
  }
  function recherche(brut) {
    const q = sansAccents(String(brut || '').trim().slice(0, 80));
    if (q.length < 2) return { resultats: [], total: 0 };
    const resultats = D.produits.filter((p) => correspond(p, q, false))
      .sort((a, b) => (sansAccents(b.nom).includes(q) - sansAccents(a.nom).includes(q)) || a.nom.localeCompare(b.nom))
      .slice(0, 6)
      .map((p) => ({ nom: p.nom, url: p.url, image: p.image, prix: prix(p.prix), categorie: p.categorie_nom || '' }));
    return { resultats, total: D.produits.filter((p) => correspond(p, q, true)).length };
  }

  // Tiroir mini-panier : le fragment a été rendu avec tout le catalogue, on ne garde que le panier
  let fragmentMini;
  async function miniPanier() {
    const d = detail();
    if (!d.lignes.length) {
      return `<div class="vide" style="margin-top:1rem"><h3 class="titre-m" style="margin-bottom:.5rem">Ton panier est vide.</h3>
        <p>Découvre nos pièces du moment.</p><a class="btn" href="${BASE}boutique.html">Explorer la collection</a></div>`;
    }
    fragmentMini ??= await (await fetchOriginal(BASE + 'assets/demo/mini-panier.html')).text();
    const div = document.createElement('div');
    div.innerHTML = fragmentMini;
    $$('.tiroir__lignes li', div).forEach((li) => {
      const l = d.lignes.find((x) => x.p.url === $('a', li).getAttribute('href'));
      if (!l) { li.remove(); return; }
      $('small', li).textContent = `Quantité : ${l.q}`;
      li.lastElementChild.textContent = prix(l.total);
    });
    $('.tiroir__recos', div)?.remove();
    $$('.tiroir__mention.remise', div).forEach((x) => x.remove());
    if (d.remise > 0) $('.tiroir__total', div).insertAdjacentHTML('beforebegin', `<p class="tiroir__mention remise">Code ${esc(d.code)} : −${prix(d.remise)}</p>`);
    const [libelle, montant] = $$('.tiroir__total span', div);
    libelle.textContent = `Sous-total (${pluriel(d.nombre, 'article')})`;
    montant.textContent = prix(d.sous_total - d.remise);
    return div.innerHTML;
  }

  // ---------- Interception des appels au « serveur » ----------
  const fetchOriginal = window.fetch.bind(window);
  const json = (o) => new Response(JSON.stringify(o), { status: o.ok === false ? 422 : 200, headers: { 'Content-Type': 'application/json' } });
  window.fetch = async (url, options = {}) => {
    const u = String(url);
    if (/actions\/panier\.(php|html)/.test(u)) return json(actionPanier(options.body));
    if (/actions\/favori\.(php|html)/.test(u)) return json(actionFavori(options.body));
    if (/api\/mini-panier\.php/.test(u)) return new Response(await miniPanier(), { headers: { 'Content-Type': 'text/html' } });
    if (/api\/recherche\.php/.test(u)) return json(recherche(new URL(u, location.href).searchParams.get('q')));
    return fetchOriginal(url, options);
  };

  // ---------- Messages ----------
  const toast = $('[data-toast]');
  let toastTimer;
  function montrer(message, erreur = false) {
    if (!toast || !message) return;
    toast.textContent = message;
    toast.classList.toggle('toast--erreur', erreur);
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.hidden = true; }, 4500);
  }
  const FLASH = 'furniteo-demo-flash';
  const flashPourPageSuivante = (r) => sessionStorage.setItem(FLASH, JSON.stringify(r));
  try { const f = JSON.parse(sessionStorage.getItem(FLASH)); if (f) montrer(f.message, !f.ok); } catch { /* rien */ }
  sessionStorage.removeItem(FLASH);

  function synchroniser() {
    $$('[data-panier-nb]').forEach((el) => { el.textContent = nombre(); });
    $$('form[data-favori]').forEach((f) => {
      $('button', f).setAttribute('aria-pressed', String(etat.favoris.includes(+$('[name="produit_id"]', f).value)));
    });
  }

  // ---------- Formulaires envoyés au « serveur » (POST) ----------
  const MESSAGES = {
    newsletter: "Merci ! Ton inscription est enregistrée. (Démo : aucun e-mail n'est envoyé.)",
    contact: "Message envoyé, l'équipe te répond sous 24 h. (Démo : le message n'est envoyé à personne.)",
    alerte: 'C\'est noté : tu seras prévenu·e dès le retour en stock. (Démo)',
    avis: 'Merci pour ton avis ! (Démo : il n\'est pas publié.)',
    compte: 'Dans la démo, les comptes clients sont désactivés : tu peux commander sans compte.',
  };
  document.addEventListener('submit', (ev) => {
    const f = ev.target;
    if (f.method !== 'post' || f.matches('[data-ajout-panier], [data-favori]')) return;
    ev.preventDefault();
    ev.stopImmediatePropagation();
    const donnees = new FormData(f);

    if (/actions\/panier/.test(f.getAttribute('action') || '')) {
      const r = actionPanier(donnees);
      if (page === 'panier.html') { rendrePanier(); montrer(r.message, !r.ok); return; }
      synchroniser();
      montrer(r.message, !r.ok);
      return;
    }
    // Validation du navigateur (les formulaires du site sont en « novalidate » : le PHP validait)
    f.noValidate = false;
    if (!f.reportValidity()) { f.noValidate = true; return; }
    f.noValidate = true;

    if (page === 'commande.html') { passerCommande(f, donnees); return; }
    if (page === 'suivi.html') {
      const c = etat.commandes.find((x) => x.numero === String(donnees.get('numero')).trim().toUpperCase());
      montrer(c ? `Commande ${c.numero} : en attente de paiement (démo, ${pluriel(c.lignes.length, 'article')}).`
        : 'Commande introuvable dans cette démo. Passe une commande pour essayer le suivi.', !c);
      return;
    }
    const type = f.matches('[data-newsletter]') ? 'newsletter' : page.startsWith('compte/') ? 'compte'
      : donnees.get('action') === 'alerte' ? 'alerte' : donnees.get('action') === 'avis' ? 'avis' : 'contact';
    montrer(MESSAGES[type], type === 'compte');
    if (type !== 'compte') f.reset();
  }, true);

  // ---------- Page Panier ----------
  function blocVide(titre, texte) {
    return `<div class="conteneur" style="padding-top:2.5rem;padding-bottom:var(--section)"><div class="vide"><h2>${titre}</h2>
      <p>${texte}</p><a class="btn" href="${BASE}boutique.html">Explorer la collection</a></div></div>`;
  }
  function rendrePanier() {
    synchroniser();
    const d = detail();
    const conteneur = $('.conteneur.panier');
    if (!conteneur) return;
    if (!d.lignes.length) {
      conteneur.outerHTML = blocVide('Ton panier est vide.', 'Parcours la collection et ajoute les pièces qui te parlent.');
      return;
    }
    $$('.ligne', conteneur).forEach((li) => {
      const id = +$('[name="produit_id"]', li).value;
      const l = d.lignes.find((x) => x.p.id === id);
      li.hidden = !l;
      if (!l) return;
      const input = $('input[name="quantite"]', li);
      input.value = l.q;
      $('[data-qte="-1"]', li).disabled = l.q <= 1;
      $('[data-qte="1"]', li).disabled = l.q >= +input.max;
      $('.ligne__prix', li).innerHTML = prix(l.total) + (l.q > 1 ? `<small>${l.q} × ${prix(l.p.prix)}</small>` : '');
    });
    const recap = $('aside.recap', conteneur);
    $('dl', recap).innerHTML = `<div><dt>Sous-total (${pluriel(d.nombre, 'article')})</dt><dd>${prix(d.sous_total)}</dd></div>`
      + (d.remise > 0 ? `<div class="remise"><dt>Remise (${esc(d.code)})</dt><dd>−${prix(d.remise)}</dd></div>` : '')
      + `<div><dt>Livraison</dt><dd>Offerte</dd></div><div class="recap__total"><dt>Total TTC</dt><dd>${prix(d.total)}</dd></div>`;
    $$('.promo-actif, .promo-form, .promo-erreur', recap).forEach((x) => x.remove());
    const action = `${BASE}actions/panier.html`;
    $('dl', recap).insertAdjacentHTML('afterend', d.code
      ? `<div class="promo-actif"><span>Code <strong>${esc(d.code)}</strong> appliqué</span><form action="${action}" method="post">
          <input type="hidden" name="action" value="retirer_code"><button class="lien-discret" type="submit">Retirer<span class="sr"> le code promo</span></button></form></div>`
      : `<form class="promo-form" action="${action}" method="post"><input type="hidden" name="action" value="code">
          <label class="sr" for="code-promo">Code promo</label><input id="code-promo" name="code" placeholder="Code promo" autocomplete="off" maxlength="30">
          <button class="btn btn--contour btn--petit" type="submit">Appliquer</button></form>`);
  }

  // ---------- Page Commande ----------
  function rendreCommande() {
    const d = detail();
    if (!d.lignes.length) { location.replace(BASE + 'panier.html'); return; }
    $('.recap__articles').innerHTML = d.lignes.map((l) => `<li><img src="${l.p.image}" alt="" width="56" height="64">
      <span>${esc(l.p.nom)} <span class="texte-doux">× ${l.q}</span></span><span>${prix(l.total)}</span></li>`).join('');
    const majTotal = () => {
      const liv = $('[name="livraison"]:checked')?.value || 'standard';
      const dl = detail(liv);
      $('.recap dl').innerHTML = `<div><dt>Sous-total</dt><dd>${prix(dl.sous_total)}</dd></div>`
        + (dl.remise > 0 ? `<div class="remise"><dt>Remise (${esc(dl.code)})</dt><dd>−${prix(dl.remise)}</dd></div>` : '')
        + `<div><dt>Livraison</dt><dd data-frais>${dl.frais ? prix(dl.frais) : 'Offerte'}</dd></div>`
        + `<div class="recap__total"><dt>Total TTC</dt><dd data-total>${prix(dl.total)}</dd></div>`;
    };
    majTotal();
    $$('[name="livraison"]').forEach((r) => r.addEventListener('change', majTotal));
  }
  function passerCommande(f, donnees) {
    const livraison = donnees.get('livraison') || 'standard';
    const d = detail(livraison);
    if (!d.lignes.length) { location.replace(BASE + 'panier.html'); return; }
    const aleatoire = Array.from(crypto.getRandomValues(new Uint8Array(6)), (n) => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[n % 32]).join('');
    const maintenant = new Date();
    const commande = {
      numero: `FUR-${maintenant.toISOString().slice(2, 10).replaceAll('-', '')}-${aleatoire}`,
      date: maintenant.toISOString(), livraison,
      ...Object.fromEntries(['email', 'telephone', 'prenom', 'nom', 'adresse', 'code_postal', 'ville', 'pays'].map((k) => [k, String(donnees.get(k) || '').trim()])),
      lignes: d.lignes.map((l) => ({ nom: l.p.nom, image: l.p.image, prix: l.p.prix, q: l.q })),
      sous_total: d.sous_total, remise: d.remise, code: d.code, frais: d.frais, total: d.total,
    };
    etat.commandes = [commande, ...etat.commandes].slice(0, 20);
    etat.panier = {}; etat.code = null;
    sauver();
    location.href = `${BASE}confirmation.html?n=${encodeURIComponent(commande.numero)}`;
  }

  // ---------- Page Confirmation ----------
  function rendreConfirmation() {
    const c = etat.commandes.find((x) => x.numero === params.get('n'));
    const zone = $('.confirmation');
    if (!c || !zone) return;
    document.title = `Commande ${c.numero} · furniteo`;
    zone.innerHTML = `<span class="confirmation__icone"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
      <h1>Merci ${esc(c.prenom)}, ta commande est enregistrée.</h1>
      <p class="texte-doux">Commande <strong>${esc(c.numero)}</strong> du ${dateFr(c.date)}.
        Statut : <span class="statut statut--en_attente_paiement">En attente de paiement</span></p>
      <div class="boite"><h2>Articles</h2><ul class="recap__articles">${c.lignes.map((l) => `<li><img src="${l.image}" alt="" width="56" height="64">
        <span>${esc(l.nom)} <span class="texte-doux">× ${l.q}</span></span><span>${prix(l.prix * l.q)}</span></li>`).join('')}</ul>
        <dl class="recap" style="position:static;padding:1rem 0 0;background:none">
          <div><dt>Sous-total</dt><dd>${prix(c.sous_total)}</dd></div>
          ${c.remise > 0 ? `<div class="remise"><dt>Remise (${esc(c.code)})</dt><dd>−${prix(c.remise)}</dd></div>` : ''}
          <div><dt>${esc(D.livraisons[c.livraison]?.label || 'Livraison')}</dt><dd>${c.frais ? prix(c.frais) : 'Offerte'}</dd></div>
          <div class="recap__total"><dt>Total TTC</dt><dd>${prix(c.total)}</dd></div></dl></div>
      <div class="boite"><h2>Livraison</h2><address class="texte-doux">${esc(c.prenom)} ${esc(c.nom)}<br>${esc(c.adresse)}<br>
        ${esc(c.code_postal)} ${esc(c.ville)}, ${esc(c.pays)}<br>${esc(c.email)}${c.telephone ? ' · ' + esc(c.telephone) : ''}</address></div>
      <div class="actions-centre"><a class="btn" href="${BASE}boutique.html">Continuer mes achats</a>
        <button class="btn btn--contour" type="button" data-imprimer>Imprimer le récapitulatif</button></div>`;
  }

  // ---------- Page Favoris ----------
  function rendreFavoris() {
    const grille = $('[data-liste-favoris]');
    $$('.carte', grille || document.createElement('div')).forEach((carte) => {
      if (!etat.favoris.includes(+$('[name="produit_id"]', carte).value)) carte.remove();
    });
    const n = grille ? grille.children.length : 0;
    const intro = $('.page-tete p');
    if (intro) intro.textContent = `${pluriel(n, 'pièce')} mise${n > 1 ? 's' : ''} de côté.`;
    if (grille && !n) grille.parentElement.outerHTML = blocVide("Aucun favori pour l'instant.", "Touche l'icône signet sur une pièce pour la retrouver ici.");
  }

  // ---------- Boutique : filtres, tri et recherche appliqués dans le navigateur ----------
  async function rendreBoutique() {
    const f = {
      q: (params.get('q') || '').trim().slice(0, 80), categorie: params.get('categorie') || '',
      prix_min: params.get('prix_min') ? +params.get('prix_min') : null, prix_max: params.get('prix_max') ? +params.get('prix_max') : null,
      dispo: !!params.get('dispo'), nouveautes: !!params.get('nouveautes'), tri: params.get('tri') || 'nouveautes',
    };
    const cat = D.categories.find((c) => c.slug === f.categorie);
    if (!cat) f.categorie = '';
    const q = sansAccents(f.q);
    const liste = D.produits.filter((p) => (!q || correspond(p, q, true)) && (!f.categorie || p.categorie === f.categorie)
      && (f.prix_min === null || p.prix >= f.prix_min) && (f.prix_max === null || p.prix <= f.prix_max)
      && (!f.dispo || p.stock > 0) && (!f.nouveautes || p.en_vedette || p.badge))
      .sort({ prix_asc: (a, b) => a.prix - b.prix, prix_desc: (a, b) => b.prix - a.prix, nom: (a, b) => a.nom.localeCompare(b.nom) }[f.tri] || ((a, b) => a.rang - b.rang));

    // Titres et navigation
    const titre = f.q ? `Recherche « ${f.q} »` : cat ? cat.nom : f.nouveautes ? 'Nouveautés' : 'Toute la collection';
    document.title = `${titre} · furniteo`;
    $('.page-tete h1').textContent = titre;
    $('.page-tete p').textContent = cat?.description || 'Des pièces discrètement expressives, composées pour vivre ensemble ou seules.';
    const fil = $('.fil');
    if (fil && (cat || f.q || f.nouveautes)) {
      fil.innerHTML = `<li><a href="${BASE}">Accueil</a></li><li><a href="${BASE}boutique.html">Collection</a></li><li aria-current="page">${esc(titre)}</li>`;
    }
    $$('#nav-principale a').forEach((a) => {
      const h = a.getAttribute('href');
      const actif = (cat && h.endsWith('categorie=' + cat.slug)) || (f.nouveautes && !cat && h.endsWith('nouveautes=1'));
      if (actif) a.setAttribute('aria-current', 'page'); else if (h.includes('boutique.html')) a.removeAttribute('aria-current');
    });
    $$('.filtres__cats a').forEach((a) => {
      const h = a.getAttribute('href');
      if (cat ? h.endsWith('categorie=' + cat.slug) : !h.includes('categorie=')) a.setAttribute('aria-current', 'page');
      else a.removeAttribute('aria-current');
    });

    // Les deux formulaires (filtres, tri) gardent la recherche et la catégorie en cours
    $$('form[method="get"]', $('.catalogue')).forEach((form) => {
      for (const k of ['q', 'categorie']) {
        if (f[k] && !form.elements[k]) form.insertAdjacentHTML('afterbegin', `<input type="hidden" name="${k}" value="${esc(f[k])}">`);
      }
    });
    const formFiltres = $('#recherche');
    if (formFiltres) {
      formFiltres.elements.prix_min.value = f.prix_min ?? '';
      formFiltres.elements.prix_max.value = f.prix_max ?? '';
      formFiltres.elements.dispo.checked = f.dispo;
      formFiltres.elements.nouveautes.checked = f.nouveautes;
    }
    const tri = $('select[name="tri"]');
    if (tri) {
      tri.value = f.tri;
      for (const k of ['prix_min', 'prix_max', 'dispo', 'nouveautes']) {
        if (params.get(k) && !tri.form.elements[k]) tri.form.insertAdjacentHTML('afterbegin', `<input type="hidden" name="${k}" value="${esc(params.get(k))}">`);
      }
    }
    $('#resultats-titre').textContent = pluriel(liste.length, 'pièce');

    // Filtres actifs (puces)
    $('.puces')?.remove();
    const sans = (cle) => { const u = new URLSearchParams(params); u.delete(cle); u.delete('page'); return `${BASE}boutique.html${u.size ? '?' + u : ''}`; };
    const actifs = [
      f.q && [`« ${f.q} »`, 'q'], f.prix_min !== null && [`Dès ${prix(f.prix_min)}`, 'prix_min'],
      f.prix_max !== null && [`Jusqu'à ${prix(f.prix_max)}`, 'prix_max'], f.dispo && ['En stock', 'dispo'], f.nouveautes && ['Nouveautés', 'nouveautes'],
    ].filter(Boolean);
    if (actifs.length) {
      $('.barre-outils').insertAdjacentHTML('afterend', `<ul class="puces" aria-label="Filtres actifs">${actifs.map(([l, k]) =>
        `<li><a class="puce" href="${sans(k)}">${esc(l)} ×<span class="sr"> (retirer ce filtre)</span></a></li>`).join('')}
        <li><a class="puce" href="${BASE}boutique.html${cat ? '?categorie=' + cat.slug : ''}">Tout effacer</a></li></ul>`);
    }

    // Cartes produits : bibliothèque de toutes les cartes, rendue par le vrai PHP (page favoris complète)
    const doc = new DOMParser().parseFromString(await (await fetchOriginal(BASE + 'favoris.html')).text(), 'text/html');
    const cartes = new Map($$('[data-liste-favoris] .carte', doc).map((c) => [+$('[name="produit_id"]', c).value, c]));
    $('.pagination')?.remove();
    const section = $('section[aria-labelledby="resultats-titre"]');
    $('.vide', section)?.remove();
    let grille = $('.grille-produits', section);
    if (!liste.length) {
      grille?.remove();
      section.insertAdjacentHTML('beforeend', `<div class="vide"><h2>Aucune pièce ne correspond.</h2><p>${f.q
        ? `Rien pour « ${esc(f.q)} ». Vérifie l'orthographe ou essaie un mot plus général (« chêne », « lampe », « bouclé »).`
        : 'Élargis la fourchette de prix ou retire un filtre.'}</p><a class="btn" href="${BASE}boutique.html">Voir toute la collection</a></div>`);
      return;
    }
    if (!grille) { section.insertAdjacentHTML('beforeend', '<div class="grille-produits grille-produits--3"></div>'); grille = $('.grille-produits', section); }
    grille.replaceChildren(...liste.map((p) => document.importNode(cartes.get(p.id), true)).filter(Boolean));
    synchroniser();
  }

  // ---------- Au chargement de chaque page ----------
  synchroniser();
  if (page === 'panier.html') rendrePanier();
  else if (page === 'commande.html') rendreCommande();
  else if (page === 'confirmation.html') rendreConfirmation();
  else if (page === 'favoris.html') rendreFavoris();
  else if (page === 'boutique.html') rendreBoutique();
})();
