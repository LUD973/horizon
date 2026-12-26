// Les deux langues restent synchrones : tout texte français de Mon espace doit avoir sa version anglaise.
// Usage : node tests/ui/langue.mjs   (code de sortie 1 s'il manque une traduction)
import { chromium } from 'playwright';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import fs from 'node:fs';

const root = path.join(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const js = fs.readFileSync(path.join(root, 'site/home-v3/fcp-espace.js'), 'utf8');
const lines = js.split('\n');
const a = lines.findIndex((l) => /^  var EN = \{/.test(l)), b = lines.findIndex((l) => /^  function trDom/.test(l));
const FR = /\b(votre|vos|vous|nous|notre|avec|pour|trajets?|réserv\w+|choisissez|indiquez|réessayez|demande|voyageurs?|séjour|aucune?|heure|jours?)\b/i;
const un = (s) => s.replace(/\\'/g, "'").replace(/\\n/g, ' ');
const cand = new Map();
lines.forEach((l, i) => {
  if ((i >= a && i <= b) || /^\s*(\/\/|\/\*|\*)/.test(l)) return;
  for (const m of l.matchAll(/'((?:[^'\\]|\\.)*)'/g)) {
    // Branche française d'un choix « en ? … : … » : déjà traduite sur la même ligne.
    if (/(CL\.en|\ben)\s*\?[^;]*:\s*(\(?\s*)?$/.test(l.slice(0, m.index))) continue;
    if (/Nous utilisons|cookie/i.test(l)) continue; // bandeau cookies : traduction dédiée
    if (/chatT\($/.test(l.slice(0, m.index))) continue;
    const s = un(m[1]);
    (/[<>]/.test(s) ? s.split(/<[^>]*>|^[^<]*>|<[^>]*$/) : [s]).map((x) => x.trim()).filter((x) => x.length > 8 && FR.test(x) && !/[={}]|^#/.test(x)).forEach((x) => cand.set(x, i + 1));
  }
});
const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const page = await browser.newPage();
await page.route('**/*', (r) => (r.request().url() === 'http://espace.test/en/my-space/'
  ? r.fulfill({ contentType: 'text/html; charset=utf-8', body: '<!doctype html><body><div id="fcp-espace"></div><script>' + js.replace('  function trDom(el) {', '  window.__tr = tr;\n  function trDom(el) {').replace(/<\/script/g, '<\\/script') + '</script></body>' })
  : r.abort()));
await page.goto('http://espace.test/en/my-space/');
const list = [...cand.keys()];
const out = await page.evaluate((L) => L.map((x) => window.__tr(x)), list);
await browser.close();
const miss = list.filter((x, i) => out[i] === x);
console.log('Langues : ' + list.length + ' textes contrôlés, ' + miss.length + ' sans version anglaise.');
miss.forEach((x) => console.log('  ligne ' + cand.get(x) + ' : ' + x.slice(0, 160)));
process.exit(miss.length ? 1 : 0);
