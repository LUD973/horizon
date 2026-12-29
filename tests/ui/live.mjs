// Veilleur du site en ligne : ouvre les pages clés sur ordinateur et téléphone, contrôle l'affichage,
// les scripts, l'API et la cohérence des versions FR/EN. Écrit veille/etat.json (+ captures).
// Une anomalie n'est signalée (« alerte ») qu'après deux passages consécutifs, pour écarter les accrocs passagers.
// Usage : node tests/ui/live.mjs <dossier-de-sortie> [etat-précédent.json]
import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';
import { watchErrors, layout, WIDTHS } from './checks.mjs';

const SITE = process.env.SITE || 'https://www.frenchclassprestige.com';
const OUT = process.argv[2] || 'veille';
const PREV = process.argv[3];
fs.mkdirSync(path.join(OUT, 'captures'), { recursive: true });

const ESPACE = { root: '#fcp-espace', notText: 'Chargement de votre espace', minText: 20, wait: 6000 };
const PAGES = [
  { name: 'Accueil', url: '/' },
  { name: 'Accueil (EN)', url: '/en/' },
  { name: 'Mon espace', url: '/mon-espace/', ...ESPACE },
  { name: 'My space', url: '/en/my-space/', ...ESPACE },
  { name: 'Application chauffeur', url: '/chauffeur/', root: 'body', wait: 5000 },
  { name: 'Corporate', url: '/corporate/' },
  { name: 'Chauffeur CDG', url: '/chauffeur-aeroport-cdg/' },
  { name: 'Conditions de réservation', url: '/conditions-de-reservation/' },
  { name: 'Carnet de voyage (démonstration)', url: '/carnet-exemple/', root: 'body', minText: 200 },
];
// Messages de tiers sans effet pour le client (extensions, mesures d'audience).
const IGNORE = [/googletagmanager|gtag|analytics|facebook|hotjar|cookie/i, /ResizeObserver loop/i];

const found = [];  // { key, where, what, shot? }
const add = (where, what, shot) => found.push({ key: where + ' | ' + what.replace(/\d+ px/g, 'N px'), where, what, shot });

const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : { channel: process.env.CHANNEL || undefined });
for (const p of PAGES) {
  for (const [label, w] of [['ordinateur', WIDTHS.portable], ['téléphone', WIDTHS.mobile]]) {
    const where = p.name + ' · ' + label;
    const page = await browser.newPage({ viewport: { width: w, height: 900 }, userAgent: 'FCP-Veilleur/1.0 (+surveillance du site French Class Prestige)' });
    // Les passages du veilleur ne doivent pas compter comme des visites (Jetpack, Google).
    await page.route(/\/\/(stats|pixel)\.wp\.com\/|\/\/([a-z0-9-]+\.)*(google-analytics|googletagmanager)\.com\//, (r) => r.abort());
    const errs = watchErrors(page, IGNORE);
    let res = null;
    try {
      res = await page.goto(SITE + p.url + (p.url.includes('?') ? '&' : '?') + 'veille=' + Date.now(), { waitUntil: 'domcontentloaded', timeout: 45000 });
    } catch (e) { add(where, 'Page injoignable (' + e.message.split('\n')[0].slice(0, 120) + ')'); await page.close(); continue; }
    if (!res || res.status() >= 400) { add(where, 'Réponse HTTP ' + (res ? res.status() : '—')); await page.close(); continue; }
    await page.waitForTimeout(p.wait || 3500);
    const issues = errs.concat(await layout(page, p));
    if (issues.length) {
      const shot = 'captures/' + where.replace(/[^a-z0-9]+/gi, '-').toLowerCase() + '.png';
      await page.screenshot({ path: path.join(OUT, shot) }).catch(() => {});
      issues.forEach((i) => add(where, i, shot));
    }
    await page.close();
  }
}
await browser.close();

// Versions : Mon espace et My space doivent charger la même version des écrans.
const sha = {};
for (const [k, u] of [['fr', '/mon-espace/'], ['en', '/en/my-space/']]) {
  try {
    const html = await (await fetch(SITE + u + '?veille=' + Date.now())).text();
    sha[k] = (/horizon@([0-9a-f]{40})/.exec(html) || [])[1] || '';
    if (!sha[k]) add('Versions', 'Version des écrans introuvable sur ' + u);
  } catch (e) { add('Versions', 'Lecture impossible de ' + u); }
}
if (sha.fr && sha.en && sha.fr !== sha.en) add('Versions', 'Mon espace (' + sha.fr.slice(0, 7) + ') et My space (' + sha.en.slice(0, 7) + ') ne sont pas sur la même version');
if (sha.fr) {
  try {
    const r = await fetch('https://cdn.jsdelivr.net/gh/LUD973/horizon@' + sha.fr + '/site/home-v3/fcp-espace.js', { method: 'HEAD' });
    if (!r.ok) add('Versions', 'Le script de Mon espace ne se télécharge pas (HTTP ' + r.status + ')');
  } catch (e) { add('Versions', 'Le serveur de scripts ne répond pas'); }
}

// API de la Maison : une invitation inconnue doit répondre proprement (et non par une erreur serveur).
try {
  const r = await fetch(SITE + '/wp-json/fcp/v1/portal/invitation?inv=aaaaaaaaaaaa&veille=' + Date.now());
  const j = await r.json().catch(() => null);
  if (!j || typeof j.ok !== 'boolean') add('API', 'L’API de la Maison ne répond pas normalement (HTTP ' + r.status + ')');
} catch (e) { add('API', 'L’API de la Maison est injoignable'); }

// Comparaison avec le passage précédent.
let prev = { anomalies: [] };
try { if (PREV && fs.existsSync(PREV)) prev = JSON.parse(fs.readFileSync(PREV, 'utf8')); } catch (e) {}
const before = new Set((prev.anomalies || []).map((a) => a.key));
const now = new Set(found.map((a) => a.key));
const state = {
  at: new Date().toISOString(),
  ok: found.length === 0,
  versions: sha,
  anomalies: found,
  alerte: found.filter((a) => before.has(a.key)),            // présentes deux fois de suite
  nouvelles: found.filter((a) => !before.has(a.key)),        // à confirmer au prochain passage
  resolues: (prev.anomalies || []).filter((a) => !now.has(a.key)),
};
fs.writeFileSync(path.join(OUT, 'etat.json'), JSON.stringify(state, null, 2));
const hist = path.join(OUT, 'historique.json');
let H = [];
try { H = JSON.parse(fs.readFileSync(hist, 'utf8')); } catch (e) {}
H.unshift({ at: state.at, ok: state.ok, n: found.length, alerte: state.alerte.length });
fs.writeFileSync(hist, JSON.stringify(H.slice(0, 24 * 14), null, 1));
console.log(state.ok ? 'Site : aucune anomalie.' : 'Site : ' + found.length + ' anomalie(s), dont ' + state.alerte.length + ' confirmée(s).');
found.forEach((a) => console.log('- ' + a.where + ' : ' + a.what));
