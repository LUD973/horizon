// Contrôles d'écran communs : tests avant mise en ligne (maquettes) et veilleur du site en ligne.
// Chaque contrôle renvoie une liste d'anomalies lisibles (chaîne vide = rien à signaler).

/** Attache la collecte des erreurs de script d'une page. */
export function watchErrors(page, ignore = []) {
  const errs = [];
  const skip = (m) => ignore.some((r) => r.test(m));
  page.on('pageerror', (e) => { if (!skip(e.message)) errs.push('Erreur de script : ' + e.message.split('\n')[0]); });
  page.on('console', (m) => {
    if (m.type() === 'error' && !skip(m.text()) && !/Failed to load resource|net::ERR|favicon/i.test(m.text())) errs.push('Console : ' + m.text().slice(0, 200));
  });
  return errs;
}

/** Débordement horizontal, blocs qui se chevauchent, écran vide. */
export async function layout(page, opts = {}) {
  return page.evaluate((o) => {
    const out = [];
    const W = document.documentElement.clientWidth;
    const sw = document.documentElement.scrollWidth;
    if (sw > W + 1) {
      // Les éléments qui dépassent alors que leur parent tient dans l'écran : ce sont les fautifs.
      const bad = [];
      document.querySelectorAll('body *').forEach((e) => {
        const r = e.getBoundingClientRect();
        if (r.width === 0 || r.right <= W + 1) return;
        let p = e.parentElement, inScroll = false;
        while (p && p !== document.body) {
          const s = getComputedStyle(p);
          if (/(auto|scroll|hidden|clip)/.test(s.overflowX)) { inScroll = true; break; }
          p = p.parentElement;
        }
        if (inScroll) return;
        const pr = e.parentElement && e.parentElement.getBoundingClientRect();
        if (!pr || pr.right <= W + 1) bad.push((e.tagName.toLowerCase() + (e.className && typeof e.className === 'string' ? '.' + e.className.trim().split(/\s+/).slice(0, 2).join('.') : '')) + ' (' + Math.round(r.right - W) + ' px de trop)');
      });
      out.push('La page déborde de ' + (sw - W) + ' px en largeur' + (bad.length ? ' : ' + bad.slice(0, 3).join(', ') : ''));
    }
    // Chevauchements entre blocs voisins d'un même conteneur.
    (o.containers || []).forEach((sel) => {
      document.querySelectorAll(sel).forEach((c) => {
        const kids = Array.from(c.children).filter((k) => { const r = k.getBoundingClientRect(); const s = getComputedStyle(k); return r.width > 2 && r.height > 2 && s.position !== 'absolute' && s.position !== 'fixed' && s.display !== 'contents'; });
        for (let i = 0; i < kids.length; i++) for (let j = i + 1; j < kids.length; j++) {
          const a = kids[i].getBoundingClientRect(), b = kids[j].getBoundingClientRect();
          const x = Math.min(a.right, b.right) - Math.max(a.left, b.left), y = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
          if (x > 6 && y > 6) {
            const n = (k) => k.tagName.toLowerCase() + (typeof k.className === 'string' && k.className ? '.' + k.className.trim().split(/\s+/)[0] : '');
            out.push('Deux blocs se chevauchent dans ' + sel + ' : ' + n(kids[i]) + ' et ' + n(kids[j]) + ' (' + Math.round(x) + '×' + Math.round(y) + ' px)');
          }
        }
      });
    });
    // Ordre des colonnes sur ordinateur : la colonne principale reste à gauche de la colonne latérale.
    if (o.leftOf && W >= (o.leftOfFrom || 900)) {
      const a = document.querySelector(o.leftOf[0]), b = document.querySelector(o.leftOf[1]);
      if (a && b) {
        const A = a.getBoundingClientRect(), B = b.getBoundingClientRect();
        if (A.width > 2 && B.width > 2 && A.left >= B.left - 2) out.push('Colonnes inversées ou décalées : ' + o.leftOf[0] + ' devrait être à gauche de ' + o.leftOf[1]);
      }
    }
    // Classes propres à la Console : un nom courant (« bar », « card »…) hériterait des règles de l'administration WordPress.
    if (o.ownClasses) {
      const alien = new Set();
      document.querySelectorAll(o.ownClasses + ' [class]').forEach((e) => e.classList.forEach((c) => { if (!/^(fcpc-|vi-)/.test(c) && !['pri', 'sm', 'gold', 'on'].includes(c)) alien.add(c); }));
      if (alien.size) out.push('Noms de classe trop courants dans ' + o.ownClasses + ' : ' + [...alien].join(', '));
    }
    if (o.root) {
      const r = document.querySelector(o.root);
      if (!r) out.push('Bloc principal introuvable (' + o.root + ')');
      else if ((r.innerText || '').trim().length < (o.minText || 40)) out.push('Écran vide ou presque (' + o.root + ')');
      if (r && o.notText && (r.innerText || '').indexOf(o.notText) >= 0) out.push('Toujours bloqué sur « ' + o.notText + ' »');
    }
    return out;
  }, opts);
}

export const WIDTHS = { mobile: 390, tablette: 820, portable: 1280, large: 1600 };
