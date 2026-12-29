// Tests d'écran avant mise en ligne : chaque écran du dépôt est ouvert avec des données fictives,
// dans plusieurs largeurs, et contrôlé (débordement, chevauchements, erreurs de script, écran vide).
// Usage : node tests/ui/fixtures.mjs   (code de sortie 1 en cas d'anomalie)
import { chromium } from 'playwright';
import { fileURLToPath, pathToFileURL } from 'node:url';
import path from 'node:path';
import fs from 'node:fs';
import { watchErrors, layout, WIDTHS } from './checks.mjs';

const here = path.dirname(fileURLToPath(import.meta.url));
const shots = path.join(here, 'out');
fs.mkdirSync(shots, { recursive: true });

const ESPACE = { root: '#fcp-espace', containers: ['#fcp-espace .es-body', '#fcp-espace .es-main', '#fcp-espace .es-side'], leftOf: ['#fcp-espace .es-main', '#fcp-espace .es-side'] };
const ALL = Object.values(WIDTHS);
const SCENARIOS = [
  { name: 'Mon espace · client connecté', file: 'espace-client.html', widths: ALL, ...ESPACE },
  { name: 'Mon espace · compte de démonstration (adresses)', file: 'espace-demo.html', widths: ALL, ...ESPACE },
  { name: 'Mon espace · invité qui arrive', file: 'espace-invite.html', widths: ALL, ...ESPACE },
  { name: 'Mon espace · Ambassadeur', file: 'espace-ambassadeur.html', widths: ALL, ...ESPACE },
  { name: 'Mon espace · lien ouvert en étant connecté', file: 'espace-lien-connecte.html', widths: ALL, ...ESPACE },
  { name: 'Mon espace · VIP, lien ouvert en étant connecté', file: 'espace-vip-lien.html', widths: ALL, ...ESPACE },
  { name: 'Mon espace · lettre du fondateur', file: 'espace-lettre.html', widths: ALL, root: '.es-letter', minText: 200 },
  { name: 'Aperçu partenaires sans compte', file: 'apercu-partenaires.html', widths: ALL, root: '#fcp-espace', minText: 200 },
  { name: 'Console · Aujourd’hui', file: 'console.html', widths: [WIDTHS.portable, WIDTHS.large], root: '#fcp-console' },
  { name: 'Console · Invitations', file: 'console.html', widths: [WIDTHS.portable, WIDTHS.large], root: '#fcp-console',
    steps: ['.fcpc-tabs button[data-tab="clients"]', '[data-act="inv-open"]'] },
  { name: 'Console · Relevés mensuels', file: 'console.html', widths: [WIDTHS.portable, WIDTHS.large], root: '#fcp-console',
    steps: ['.fcpc-tabs button[data-tab="releves"]', '[data-stopen]'] },
  { name: 'Console · Destinations', file: 'console.html', widths: [WIDTHS.portable, WIDTHS.large], root: '#fcp-console',
    steps: ['.fcpc-tabs button[data-tab="dest"]', '[data-ds="rio"]'] },
  { name: 'Console · Visibilité', file: 'console.html', widths: ALL, root: '#fcp-console', containers: ['.vi-it', '.vi-cols'], ownClasses: '.fcpc-vis',
    steps: ['.fcpc-tabs button[data-tab="visi"]', '.fcpc-vis summary', '[data-vi="approved"]', '[data-vi="pending"]'] },
  { name: 'Mon espace · mes cartes', file: 'espace-cartes.html', widths: ALL, ...ESPACE, steps: ['[data-sec="profile"]', '[data-sec="cards"]'] },
  { name: 'Mon espace · destinations', file: 'espace-destinations.html', widths: ALL, ...ESPACE },
  { name: 'Mon espace · agence, accueil (carte Mes offres)', file: 'espace-agence-offres.html', widths: ALL, ...ESPACE },
  { name: 'Mon espace · agence, Mes offres', file: 'espace-agence-offres.html', widths: ALL, root: '#fcp-espace', minText: 200, steps: ['[data-sec="offers"]'] },
  { name: 'Mon espace · agence, nouvelle offre', file: 'espace-agence-offres.html', widths: ALL, root: '#fcp-espace', minText: 200, steps: ['[data-sec="offers"]', '[data-act="of-new"]'] },
  { name: 'Mon espace · agence, carnets de voyage', file: 'espace-agence-offres.html', widths: ALL, root: '#fcp-espace', minText: 200, steps: ['[data-sec="books"]'] },
  { name: 'Mon espace · agence, nouveau carnet', file: 'espace-agence-offres.html', widths: ALL, root: '#fcp-espace', minText: 200, steps: ['[data-sec="books"]', '[data-act="bk-new"]', '[data-act="bk-pick"]', '[data-act="bk-addh"]', '[data-act="bk-adds"]'] },
  { name: 'Espace flotte', file: 'flotte.html', widths: ALL, root: 'body' },
];

const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const problems = [];
let n = 0;
for (const s of SCENARIOS) {
  for (const w of s.widths) {
    const page = await browser.newPage({ viewport: { width: w, height: 900 } });
    await page.route(/^https?:\/\//, (r) => r.abort());  // aucune sortie réseau : maquettes seulement
    const errs = watchErrors(page);
    await page.goto(pathToFileURL(path.join(here, 'fixtures', s.file)).href);
    await page.waitForTimeout(900);
    for (const st of s.steps || []) { await page.click(st, { timeout: 5000 }).catch((e) => errs.push('Étape impossible : ' + st)); await page.waitForTimeout(500); }
    const found = errs.concat(await layout(page, s));
    n++;
    if (found.length) {
      const shot = path.join(shots, (s.name + ' ' + w).replace(/[^a-z0-9]+/gi, '-') + '.png');
      await page.screenshot({ path: shot, fullPage: true });
      problems.push({ scenario: s.name, width: w, found, shot: path.relative(process.cwd(), shot) });
    }
    await page.close();
  }
}
await browser.close();

if (!problems.length) { console.log('Écrans : ' + n + ' contrôles, aucune anomalie.'); process.exit(0); }
console.log('Écrans : ' + problems.length + ' anomalie(s) sur ' + n + ' contrôles.');
for (const p of problems) console.log('\n✗ ' + p.scenario + ' · ' + p.width + ' px\n  - ' + p.found.join('\n  - ') + '\n  capture : ' + p.shot);
process.exit(1);
