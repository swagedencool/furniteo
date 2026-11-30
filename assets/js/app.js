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
