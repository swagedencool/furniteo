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
