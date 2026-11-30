/* app.js */
// furniteo — amélioration progressive : tout fonctionne aussi sans JavaScript (formulaires classiques).
(() => {
  'use strict';

  const base = document.body.dataset.base || '/';
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

  // ---------- Comportements sans JavaScript « inline » (compatibles avec la politique CSP stricte) ----------
  // form[data-confirm] : demande confirmation avant l'envoi (suppression, annulation, vider le panier)
  document.addEventListener('submit', (ev) => {
    const form = ev.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
      ev.preventDefault();
      ev.stopImmediatePropagation();
    }
  }, true);
  // select[data-envoi-auto] : envoie le formulaire dès qu'on change d'option (tri du catalogue)
  document.addEventListener('change', (ev) => {
    if (ev.target.matches('select[data-envoi-auto]')) ev.target.form.requestSubmit();
  });
  // [data-imprimer] : bouton « Imprimer » du récapitulatif de commande
  document.addEventListener('click', (ev) => {
    if (ev.target.closest('[data-imprimer]')) window.print();
  });

  // ---------- Toast ----------
  const toast = $('[data-toast]');
  let toastTimer;
  function afficherToast(message, { lien, erreur = false } = {}) {
    if (!toast) return;
    toast.replaceChildren(document.createTextNode(message));
    if (lien) {
      const a = document.createElement('a');
      a.href = lien.href;
      a.textContent = lien.texte;
      toast.append(a);
    }
    toast.classList.toggle('toast--erreur', erreur);
    toast.hidden = false;
    toast.classList.add('est-cache');
    requestAnimationFrame(() => toast.classList.remove('est-cache'));
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.classList.add('est-cache');
      setTimeout(() => { toast.hidden = true; }, 300);
    }, 4500);
  }

  function majCompteurPanier(nb) {
    $$('[data-panier-nb]').forEach((el) => { el.textContent = nb; });
  }

  async function envoyer(form) {
    // getAttribute : un champ name="action" masquerait la propriété form.action
    const reponse = await fetch(form.getAttribute('action'), {
      method: 'POST',
      body: new FormData(form),
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
    });
    let donnees;
    try { donnees = await reponse.json(); } catch { donnees = null; }
    if (!reponse.ok || !donnees || !donnees.ok) {
      throw new Error((donnees && donnees.message) || 'Une erreur est survenue. Réessaie.');
    }
    return donnees;
  }

  // ---------- Ajout au panier ----------
  document.addEventListener('submit', async (ev) => {
    const form = ev.target;

    if (form.matches('[data-ajout-panier]')) {
      ev.preventDefault();
      const bouton = form.querySelector('[type="submit"]');
      if (bouton.classList.contains('est-occupe')) return;
      bouton.classList.add('est-occupe');
      bouton.setAttribute('aria-busy', 'true');
      try {
        const d = await envoyer(form);
        majCompteurPanier(d.nombre);
        afficherToast(d.message);
        ouvrirTiroir(bouton);
      } catch (err) {
        afficherToast(err.message, { erreur: true });
      } finally {
        bouton.classList.remove('est-occupe');
        bouton.removeAttribute('aria-busy');
      }
      return;
    }

    if (form.matches('[data-favori]')) {
      ev.preventDefault();
      const bouton = form.querySelector('button');
      try {
        const d = await envoyer(form);
        // Tous les boutons du même produit sur la page
        const id = form.querySelector('[name="produit_id"]').value;
        $$(`[data-favori] [name="produit_id"][value="${CSS.escape(id)}"]`).forEach((inp) => {
          inp.form.querySelector('button').setAttribute('aria-pressed', d.favori ? 'true' : 'false');
        });
        afficherToast(d.message, d.favori ? { lien: { href: base + 'favoris.php', texte: 'Voir mes favoris' } } : {});
        // Sur la page favoris, la carte retirée disparaît
        if (!d.favori && form.closest('[data-liste-favoris]')) {
          const carte = form.closest('.carte');
          const liste = carte.parentElement;
          carte.remove();
          if (!liste.children.length) location.reload();
          else $('h1')?.focus();
        }
      } catch (err) {
        afficherToast(err.message, { erreur: true });
        bouton.focus();
      }
      return;
    }

    // Anti double-envoi sur les formulaires importants
    if (form.matches('[data-une-fois]')) {
      if (form.dataset.envoye) { ev.preventDefault(); return; }
      form.dataset.envoye = '1';
      $$('[type="submit"]', form).forEach((b) => b.classList.add('est-occupe'));
    }
  });

  // ---------- Sélecteurs de quantité ----------
  document.addEventListener('click', (ev) => {
    const bouton = ev.target.closest('[data-qte]');
    if (!bouton) return;
    const groupe = bouton.closest('.quantite');
    const input = $('input', groupe);
    const min = Number(input.min || 1);
    const max = Number(input.max || 99);
    const valeur = Math.min(max, Math.max(min, Number(input.value || min) + Number(bouton.dataset.qte)));
    if (valeur === Number(input.value)) return;
    input.value = valeur;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  function majBoutonsQuantite(groupe) {
    const input = $('input', groupe);
    const v = Number(input.value);
    const moins = $('[data-qte="-1"]', groupe);
    const plus = $('[data-qte="1"]', groupe);
    if (moins) moins.disabled = v <= Number(input.min || 1);
    if (plus) plus.disabled = v >= Number(input.max || 99);
  }
  $$('.quantite').forEach(majBoutonsQuantite);

  // Panier : la quantité modifiée est enregistrée automatiquement
  let qteTimer;
  document.addEventListener('change', (ev) => {
    const groupe = ev.target.closest('.quantite');
    if (groupe) majBoutonsQuantite(groupe);
    const form = ev.target.closest('form[data-auto]');
    if (form) {
      clearTimeout(qteTimer);
      qteTimer = setTimeout(() => form.requestSubmit(), 350);
    }
  });

  // ---------- Menu mobile ----------
  const burger = $('[data-menu]');
  const nav = $('#nav-principale');
  if (burger && nav) {
    burger.addEventListener('click', () => {
      const ouvert = nav.classList.toggle('est-ouvert');
      burger.setAttribute('aria-expanded', String(ouvert));
      $('.sr', burger).textContent = ouvert ? 'Fermer le menu' : 'Ouvrir le menu';
    });
    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && nav.classList.contains('est-ouvert')) {
        nav.classList.remove('est-ouvert');
        burger.setAttribute('aria-expanded', 'false');
        burger.focus();
      }
    });
  }

  // ---------- Tiroir mini-panier ----------
  const tiroir = $('[data-tiroir]');
  const tiroirFond = $('[data-tiroir-fond]');
  const tiroirCorps = $('[data-tiroir-corps]');
  let tiroirRetour = null;

  async function chargerTiroir() {
    tiroirCorps.setAttribute('aria-busy', 'true');
    try {
      const r = await fetch(base + 'api/mini-panier.php', { credentials: 'same-origin' });
      if (!r.ok) throw new Error();
      tiroirCorps.innerHTML = await r.text();
    } catch {
      tiroirCorps.innerHTML = '';
      const p = document.createElement('p');
      p.className = 'flash flash--danger';
      p.textContent = 'Impossible de charger le panier. ';
      const a = document.createElement('a');
      a.href = base + 'panier.php';
      a.textContent = 'Ouvrir la page panier';
      p.append(a);
      tiroirCorps.append(p);
    } finally {
      tiroirCorps.removeAttribute('aria-busy');
    }
  }

  async function ouvrirTiroir(declencheur) {
    if (!tiroir) return;
    if (tiroir.hidden) tiroirRetour = declencheur || document.activeElement;
    tiroir.hidden = false;
    tiroirFond.hidden = false;
    document.body.style.overflow = 'hidden';
    $('[data-fermer-tiroir]', tiroir).focus();
    await chargerTiroir();
  }

  function fermerTiroir() {
    if (!tiroir || tiroir.hidden) return;
    tiroir.hidden = true;
    tiroirFond.hidden = true;
    document.body.style.overflow = '';
    if (tiroirRetour && document.contains(tiroirRetour)) tiroirRetour.focus();
  }

  if (tiroir) {
    $('[data-fermer-tiroir]', tiroir).addEventListener('click', fermerTiroir);
    tiroirFond.addEventListener('click', fermerTiroir);
    document.addEventListener('keydown', (ev) => {
      if (tiroir.hidden) return;
      if (ev.key === 'Escape') fermerTiroir();
      // Garde le focus dans le tiroir
      if (ev.key === 'Tab') {
        const f = $$('a[href], button:not([disabled]), input, [tabindex]:not([tabindex="-1"])', tiroir);
        if (!f.length) return;
        if (ev.shiftKey && document.activeElement === f[0]) { ev.preventDefault(); f[f.length - 1].focus(); }
        else if (!ev.shiftKey && document.activeElement === f[f.length - 1]) { ev.preventDefault(); f[0].focus(); }
      }
    });
    // L'icône panier ouvre le tiroir (Ctrl/Cmd+clic ouvre toujours la page)
    $$('.panier-lien').forEach((lien) => lien.addEventListener('click', (ev) => {
      if (ev.ctrlKey || ev.metaKey || ev.shiftKey || location.pathname.endsWith('/panier.php')) return;
      ev.preventDefault();
      ouvrirTiroir(lien);
    }));
  }

  // ---------- Galerie produit ----------
  $$('[data-galerie]').forEach((g) => {
    const principale = $('[data-galerie-image]', g);
    const compteur = $('[data-galerie-compteur]', g);
    const boutons = $$('.galerie__vignettes button', g);
    boutons.forEach((b, i) => b.addEventListener('click', () => {
      principale.style.opacity = '0';
      setTimeout(() => {
        principale.src = b.dataset.src;
        principale.alt = b.dataset.alt;
        principale.style.opacity = '1';
      }, 150);
      boutons.forEach((x) => x.removeAttribute('aria-current'));
      b.setAttribute('aria-current', 'true');
      if (compteur) compteur.textContent = `${i + 1} / ${boutons.length}`;
    }));
    g.addEventListener('keydown', (ev) => {
      const i = boutons.findIndex((b) => b.getAttribute('aria-current') === 'true');
      if (ev.key === 'ArrowRight' && boutons[i + 1]) { boutons[i + 1].click(); boutons[i + 1].focus(); }
      if (ev.key === 'ArrowLeft' && boutons[i - 1]) { boutons[i - 1].click(); boutons[i - 1].focus(); }
    });
  });

  // ---------- Partage ----------
  $$('[data-partager]').forEach((b) => b.addEventListener('click', async () => {
    const donnees = { title: b.dataset.titre, url: b.dataset.url };
    try {
      if (navigator.share) { await navigator.share(donnees); return; }
      await navigator.clipboard.writeText(donnees.url);
      afficherToast('Lien copié dans le presse-papiers.');
    } catch (err) {
      if (err.name !== 'AbortError') afficherToast('Copie impossible : ' + donnees.url, { erreur: true });
    }
  }));

  // ---------- Recherche instantanée ----------
  const panneau = $('#panneau-recherche');
  const ouvrir = $('[data-ouvrir-recherche]');
  const champ = $('[data-recherche]');
  const liste = $('#recherche-suggestions');
  const etat = $('[data-recherche-etat]');

  function fermerRecherche(rendreFocus = true) {
    panneau.hidden = true;
    ouvrir.setAttribute('aria-expanded', 'false');
    if (rendreFocus) ouvrir.focus();
  }

  if (panneau && ouvrir && champ) {
    ouvrir.addEventListener('click', (ev) => {
      ev.preventDefault();
      if (!panneau.hidden) { fermerRecherche(); return; }
      panneau.hidden = false;
      ouvrir.setAttribute('aria-expanded', 'true');
      champ.focus();
    });
    $('[data-fermer-recherche]').addEventListener('click', () => fermerRecherche());
    panneau.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape') fermerRecherche();
    });

    let rechercheTimer;
    let controleur;
    let indexActif = -1;

    function options() { return $$('[role="option"]', liste); }
    function activer(i) {
      const opts = options();
      opts.forEach((o, j) => o.setAttribute('aria-selected', j === i ? 'true' : 'false'));
      indexActif = i;
      if (opts[i]) champ.setAttribute('aria-activedescendant', opts[i].id);
      else champ.removeAttribute('aria-activedescendant');
    }

    champ.addEventListener('input', () => {
      clearTimeout(rechercheTimer);
      const q = champ.value.trim();
      if (q.length < 2) {
        liste.hidden = true;
        liste.replaceChildren();
        etat.textContent = '';
        return;
      }
      rechercheTimer = setTimeout(async () => {
        controleur?.abort();
        controleur = new AbortController();
        etat.textContent = 'Recherche…';
        try {
          const r = await fetch(base + 'api/recherche.php?q=' + encodeURIComponent(q), { signal: controleur.signal, headers: { Accept: 'application/json' } });
          if (!r.ok) throw new Error();
          const d = await r.json();
          liste.replaceChildren(...d.resultats.map((p, i) => {
            const li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.id = 'suggestion-' + i;
            const a = document.createElement('a');
            a.href = p.url;
            a.tabIndex = -1;
            const img = document.createElement('img');
            img.src = p.image; img.alt = ''; img.width = 56; img.height = 56;
            const texte = document.createElement('span');
            texte.textContent = p.nom;
            const meta = document.createElement('small');
            meta.textContent = p.categorie;
            texte.append(meta);
            const prix = document.createElement('span');
            prix.textContent = p.prix;
            a.append(img, texte, prix);
            li.append(a);
            return li;
          }));
          liste.hidden = d.resultats.length === 0;
          indexActif = -1;
          etat.textContent = d.resultats.length
            ? `${d.total} résultat${d.total > 1 ? 's' : ''}. Entrée pour tout voir, flèches pour choisir.`
            : `Aucune pièce ne correspond à « ${q} ». Essaie « chêne », « lampe » ou « bouclé ».`;
        } catch (err) {
          if (err.name !== 'AbortError') etat.textContent = 'La recherche instantanée est indisponible. Appuie sur Entrée pour lancer la recherche.';
        }
      }, 220);
    });

    champ.addEventListener('keydown', (ev) => {
      const opts = options();
      if (!opts.length || liste.hidden) return;
      if (ev.key === 'ArrowDown') { ev.preventDefault(); activer((indexActif + 1) % opts.length); }
      else if (ev.key === 'ArrowUp') { ev.preventDefault(); activer((indexActif - 1 + opts.length) % opts.length); }
      else if (ev.key === 'Enter' && indexActif >= 0) { ev.preventDefault(); location.href = $('a', opts[indexActif]).href; }
    });
  }
})();

;
/* intro.js */
// Intro du logo à l'ouverture du site (une fois par session).
// Le script en <head> ajoute la classe .avec-intro avant l'affichage, ce qui montre le voile #intro sans flash.
(() => {
  'use strict';

  const racine = document.documentElement;
  const voile = document.getElementById('intro');
  if (!voile || !racine.classList.contains('avec-intro')) return;

  const LOGO = 'furniteo';
  const canvas = voile.querySelector('canvas');
  const ctx = canvas.getContext('2d');
  const tampon = document.createElement('canvas');
  const tctx = tampon.getContext('2d');
  const FIN = 3.1;   // secondes avant le fondu vers le site

  const clamp = (v) => Math.min(1, Math.max(0, v));
  const prog = (t, a, b) => clamp((t - a) / (b - a));
  const easeOutExpo = (x) => (x === 1 ? 1 : 1 - Math.pow(2, -10 * x));
  const easeInOutCubic = (x) => (x < .5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
  const easeOutCubic = (x) => 1 - Math.pow(1 - x, 3);

  let termine = false;
  let debut = 0;

  function dimensionner() {
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = tampon.width = Math.max(1, Math.round(innerWidth * dpr));
    canvas.height = tampon.height = Math.max(1, Math.round(innerHeight * dpr));
  }

  function dessiner(t) {
    // Fenêtre pas encore dimensionnée (onglet en arrière-plan) : on retente au prochain rendu
    if (canvas.width < 2 || canvas.height < 2) dimensionner();
    const W = canvas.width, H = canvas.height;
    if (W < 2 || H < 2) return;
    ctx.clearRect(0, 0, W, H);

    // Halo chaud qui s'allume
    const g = ctx.createRadialGradient(W / 2, H / 2, 0, W / 2, H / 2, Math.max(W, H) * .55);
    g.addColorStop(0, 'rgba(198, 170, 144, 0.16)');
    g.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx.globalAlpha = easeOutCubic(prog(t, 0, 1.8));
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, W, H);
    ctx.globalAlpha = 1;

    // Taille du logo : proportionnelle à l'écran, sans dépasser en hauteur
    const taille = Math.min(W * 0.19, H * 0.26);
    const zoom = 1.05 - 0.05 * easeOutCubic(prog(t, 0, FIN + 0.8));

    tctx.setTransform(1, 0, 0, 1, 0, 0);
    tctx.clearRect(0, 0, W, H);
    tctx.translate(W / 2, H / 2);
    tctx.scale(zoom, zoom);
    tctx.font = `700 ${taille}px Inter`;
    tctx.letterSpacing = `${-0.06 * taille}px`;
    const largeur = tctx.measureText(LOGO).width;
    const x0 = -largeur / 2;
    const base = taille * 0.36;

    for (let i = 0; i < LOGO.length; i++) {
      const p = easeOutExpo(prog(t, 0.2 + i * 0.075, 1.45 + i * 0.075));
      if (p <= 0) continue;
      tctx.save();
      tctx.globalAlpha = p;
      tctx.filter = p < 1 ? `blur(${(1 - p) * taille * 0.09}px)` : 'none';
      tctx.fillStyle = '#f2efe8';
      tctx.fillText(LOGO[i], x0 + tctx.measureText(LOGO.slice(0, i)).width, base + (1 - p) * taille * 0.28);
      tctx.restore();
    }

    // Reflet de lumière
    const pr = prog(t, 1.55, 2.6);
    if (pr > 0 && pr < 1) {
      const cx = x0 - taille + (largeur + 2 * taille) * easeInOutCubic(pr);
      const r = tctx.createLinearGradient(cx - taille * .7, 0, cx + taille * .7, 0);
      r.addColorStop(0, 'rgba(255,255,255,0)');
      r.addColorStop(.5, 'rgba(255,246,232,0.95)');
      r.addColorStop(1, 'rgba(255,255,255,0)');
      tctx.save();
      tctx.globalCompositeOperation = 'source-atop';
      tctx.globalAlpha = 0.55;
      tctx.fillStyle = r;
      tctx.fillRect(x0 - taille * 2, -taille, largeur + taille * 4, taille * 2);
      tctx.restore();
    }

    ctx.drawImage(tampon, 0, 0);
  }

  function terminer() {
    if (termine) return;
    termine = true;
    try { sessionStorage.setItem('furniteo-intro', '1'); } catch (e) { /* navigation privée */ }
    voile.classList.add('intro--sortie');
    const nettoyer = () => {
      racine.classList.remove('avec-intro');
      voile.remove();
    };
    voile.addEventListener('transitionend', nettoyer, { once: true });
    setTimeout(nettoyer, 1200);   // au cas où transitionend ne se déclenche pas
  }

  function boucle(now) {
    if (termine) return;
    const t = (now - debut) / 1000;
    dessiner(t);
    if (t >= FIN) terminer();
    else requestAnimationFrame(boucle);
  }

  // Passer l'intro : clic, touche, ou bouton dédié
  voile.addEventListener('click', terminer);
  document.addEventListener('keydown', (e) => { if (!termine && (e.key === 'Escape' || e.key === 'Enter' || e.key === ' ')) terminer(); });

  dimensionner();
  addEventListener('resize', dimensionner);

  // On attend la police (1,2 s max), sinon on démarre quand même
  const police = document.fonts ? document.fonts.load('700 100px Inter') : Promise.resolve();
  Promise.race([police, new Promise((ok) => setTimeout(ok, 1200))]).finally(() => {
    debut = performance.now();
    requestAnimationFrame(boucle);
  });
})();

;
/* effets.js */
// Effets visuels : apparitions au défilement, titres mot par mot, compteurs,
// parallaxe du héros, en-tête au défilement, lueur qui suit la souris.
(() => {
  'use strict';

  // Sans la classe .js (mode capture d'écran), aucun effet : la page s'affiche telle quelle
  if (!document.documentElement.classList.contains('js')) return;

  const calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

  // ---------- 1. Marquer ce qui doit apparaître ----------
  const blocs = [
    '.tete-section', '.section__intro > :not(h2)', '.manifeste__grille > .surtitre', '.chiffres > *',
    '.histoire__cote > div', '.faq__intro', '.faq__liste details', '.liste-matieres li',
    '.matieres__corps > p', '.portrait__texte > *:not(h2)', '.newsletter__corps > *:not(h2)',
    '.intro-editoriale .colonnes', '.stats > div', '.engagements > div', '.carte-matiere',
    '.etapes-fabrication li', '.frise li', '.entretien > div', '.labels li', '.ateliers tbody tr',
    '.contact__infos > div', '.banniere-collection', '.ensemble__total', '.avis-liste li',
    '.caracteristiques > div', '.garanties li', '.pied__col', '.cartes-collections > *',
  ];
  const images = ['.histoire__grille > img', '.histoire__cote > img', '.matieres__img', '.portrait__grande',
    '.lookbook figure', '.tuile', '.newsletter__img', '.designer-heros__photo'];
  const titres = ['.manifeste__phrase', '.section__intro > h2', '.histoire__titre h2', '.matieres__corps h2',
    '.portrait__texte h2', '.faq__intro h2', '.newsletter__corps h2', '.intro-editoriale p.grand',
    '.page-tete h1', '.designer-heros__titre h1', '.citation-geante', 'section > .conteneur > h2.titre-l'];

  $$(blocs.join(',')).forEach((el) => el.setAttribute('data-revele', ''));
  $$(images.join(',')).forEach((el) => el.setAttribute('data-revele', 'image'));

  // Grilles : les éléments arrivent en cascade
  $$('.grille-produits, .grille-matieres, .etapes-fabrication, .stats, .engagements, .cartes-collections, .frise, .chiffres').forEach((grille) => {
    [...grille.children].forEach((enfant, i) => {
      if (!enfant.hasAttribute('data-revele')) enfant.setAttribute('data-revele', '');
      enfant.style.setProperty('--delai', `${Math.min(i, 8) * 0.08}s`);
    });
  });
  $$('.faq__liste details, .liste-matieres li, .caracteristiques > div, .garanties li, .ateliers tbody tr, .pied__col').forEach((el, i, tous) => {
    const rang = tous.filter((x) => x.parentElement === el.parentElement).indexOf(el);
    el.style.setProperty('--delai', `${Math.min(rang, 8) * 0.07}s`);
  });

  // ---------- 2. Titres découpés en mots (texte seul : on ne touche pas au HTML enrichi) ----------
  $$(titres.join(',')).forEach((titre) => {
    if (titre.children.length && !titre.querySelector('br')) return;
    const morceaux = [];
    titre.childNodes.forEach((n) => {
      if (n.nodeType === Node.TEXT_NODE) morceaux.push(...n.textContent.split(/(\s+)/));
      else if (n.nodeName === 'BR') morceaux.push('\n');
    });
    titre.setAttribute('aria-label', titre.textContent.replace(/\s+/g, ' ').trim());
    titre.textContent = '';
    let i = 0;
    morceaux.forEach((m) => {
      if (m === '\n') { titre.append(document.createElement('br')); return; }
      if (/^\s+$/.test(m) || m === '') { titre.append(document.createTextNode(' ')); return; }
      const mot = document.createElement('span');
      mot.className = 'mot';
      mot.setAttribute('aria-hidden', 'true');
      const interieur = document.createElement('span');
      interieur.textContent = m;
      mot.style.setProperty('--i', i++);
      mot.append(interieur);
      titre.append(mot);
    });
    titre.querySelectorAll('.mot > span').forEach((s) => { s.style.transitionDelay = `calc(${s.parentElement.style.getPropertyValue('--i')} * 45ms)`; });
    titre.setAttribute('data-revele', 'mots');
  });

  // ---------- 3. Déclenchement à l'entrée dans l'écran ----------
  const tous = $$('[data-revele]');
  // Une fois apparu, l'élément rend la main à ses propres effets de survol (élévation, zoom)
  const reveler = (el) => {
    el.classList.add('est-visible');
    if (el.getAttribute('data-revele') === 'mots') return;
    const delai = parseFloat(getComputedStyle(el).getPropertyValue('--delai')) || 0;
    setTimeout(() => { el.removeAttribute('data-revele'); el.classList.remove('est-visible'); }, 1700 + delai * 1000);
  };
  if (calme || !('IntersectionObserver' in window)) {
    tous.forEach((el) => el.classList.add('est-visible'));
  } else {
    const obs = new IntersectionObserver((entrees) => {
      entrees.forEach((e) => {
        if (e.isIntersecting) {
          obs.unobserve(e.target);
          reveler(e.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    tous.forEach((el) => obs.observe(el));
    // Ce qui est déjà à l'écran au chargement apparaît tout de suite
    requestAnimationFrame(() => tous.forEach((el) => {
      const r = el.getBoundingClientRect();
      if (r.top < innerHeight && r.bottom > 0) { obs.unobserve(el); reveler(el); }
    }));
  }

  // ---------- 4. Compteurs (26, 14, 10 ans…) ----------
  const compteurs = $$('.chiffres dt, .stats dt, .engagements strong').filter((el) => /\d/.test(el.textContent));
  const animerCompteur = (el) => {
    const texte = el.textContent;
    const m = texte.match(/^(\D*)(\d[\d\s ]*\d|\d)(.*)$/s);
    if (!m) return;
    const cible = parseInt(m[2].replace(/\D/g, ''), 10);
    if (!cible || calme) return;
    const t0 = performance.now(), duree = 1400;
    const pas = (now) => {
      const p = Math.min(1, (now - t0) / duree);
      const v = Math.round(cible * (1 - Math.pow(1 - p, 4)));
      el.textContent = m[1] + v.toLocaleString('fr-FR') + m[3];
      if (p < 1) requestAnimationFrame(pas); else el.textContent = texte;
    };
    requestAnimationFrame(pas);
  };
  if ('IntersectionObserver' in window) {
    const obsC = new IntersectionObserver((entrees) => entrees.forEach((e) => {
      if (e.isIntersecting) { animerCompteur(e.target); obsC.unobserve(e.target); }
    }), { threshold: 0.6 });
    compteurs.forEach((el) => { el.setAttribute('data-compteur', ''); obsC.observe(el); });
  }

  // ---------- 5. Parallaxe du héros + en-tête au défilement ----------
  const entete = document.querySelector('.entete');
  const parallaxes = $$('.heros__media img, .heros-page > img');
  let attente = false;
  const auDefilement = () => {
    attente = false;
    const y = scrollY;
    if (entete) entete.classList.toggle('est-defile', y > 40);
    if (!calme) parallaxes.forEach((img) => {
      const r = img.parentElement.getBoundingClientRect();
      if (r.bottom > 0 && r.top < innerHeight) img.style.setProperty('--parallaxe', `${(-r.top * 0.12).toFixed(1)}px`);
    });
  };
  addEventListener('scroll', () => { if (!attente) { attente = true; requestAnimationFrame(auDefilement); } }, { passive: true });
  auDefilement();

  // ---------- 6. Lueur qui suit la souris sur les panneaux de verre ----------
  if (!calme && matchMedia('(hover: hover)').matches) {
    $$('.tuile, .carte-collection, .carte-matiere, .stats > div, .engagements > div, .frise li, .entretien > div, .etapes-fabrication li, .contact__infos > div')
      .forEach((el) => {
        el.setAttribute('data-lueur', '');
        el.addEventListener('pointermove', (e) => {
          const r = el.getBoundingClientRect();
          el.style.setProperty('--mx', `${e.clientX - r.left}px`);
          el.style.setProperty('--my', `${e.clientY - r.top}px`);
        });
      });
  }
})();

;
