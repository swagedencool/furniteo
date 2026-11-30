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
