// Photographie du site en ligne pour les analyses : captures ordinateur et téléphone (page entière),
// mesures de vitesse et de poids, textes du menu et des boutons tels qu'un visiteur les voit.
// Usage : node tests/ui/capture.mjs <dossier-de-sortie>
import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const SITE = process.env.SITE || 'https://www.frenchclassprestige.com';
const OUT = process.argv[2] || 'audit';
fs.mkdirSync(OUT, { recursive: true });
const PAGES = ['/', '/en/', '/corporate/', '/private/', '/partenaires/', '/chauffeur-aeroport-cdg/', '/reservation/', '/contact/', '/la-maison/', '/mon-espace/', '/carnet-exemple/'];
const VIEWS = [['ordinateur', 1440, 900], ['telephone', 390, 844]];

const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : { channel: process.env.CHANNEL || undefined });
const report = [];
for (const u of PAGES) {
  for (const [label, w, h] of VIEWS) {
    const ctx = await browser.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: label === 'telephone' ? 2 : 1, locale: u.startsWith('/en') ? 'en-GB' : 'fr-FR' });
    const page = await ctx.newPage();
    const errs = [];
    page.on('pageerror', (e) => errs.push(e.message.split('\n')[0]));
    let bytes = 0, reqs = 0, biggest = [];
    page.on('response', async (r) => {
      reqs++;
      try { const len = Number(r.headers()['content-length'] || 0) || (await r.body()).length; bytes += len; biggest.push([len, r.url().slice(0, 140)]); } catch (e) {}
    });
    await page.addInitScript(() => {
      window.__lcp = 0; window.__cls = 0;
      try { new PerformanceObserver((l) => { const e = l.getEntries(); window.__lcp = e[e.length - 1].startTime; }).observe({ type: 'largest-contentful-paint', buffered: true }); } catch (e) {}
      try { new PerformanceObserver((l) => { l.getEntries().forEach((e) => { if (!e.hadRecentInput) window.__cls += e.value; }); }).observe({ type: 'layout-shift', buffered: true }); } catch (e) {}
    });
    const t0 = Date.now();
    let status = 0;
    try { const res = await page.goto(SITE + u, { waitUntil: 'load', timeout: 60000 }); status = res ? res.status() : 0; } catch (e) { errs.push('Chargement : ' + e.message.split('\n')[0]); }
    const loadMs = Date.now() - t0;
    await page.waitForTimeout(3500);
    // Bandeau cookies : on le photographie tel quel la première fois, puis on l'écarte pour voir la page.
    const name = (u === '/' ? 'accueil' : u.replace(/\//g, ' ').trim().replace(/\s+/g, '-')) + '-' + label;
    await page.screenshot({ path: path.join(OUT, name + '-ecran.png') }).catch(() => {});
    await page.evaluate(() => { document.querySelectorAll('button, a').forEach((b) => { if (/^(Refuser|Decline)$/i.test((b.innerText || '').trim())) b.click(); }); }).catch(() => {});
    await page.waitForTimeout(600);
    await page.screenshot({ path: path.join(OUT, name + '-page.png'), fullPage: true }).catch(() => {});
    const dom = await page.evaluate(() => {
      const txt = (el) => (el.innerText || el.getAttribute('aria-label') || '').replace(/\s+/g, ' ').trim();
      const nav = Array.from(document.querySelectorAll('header a, nav a, #top-menu a, .et-menu a')).map(txt).filter(Boolean);
      const ctas = Array.from(document.querySelectorAll('a.et_pb_button, button, a[class*="btn"], a[class*="button"], a[href*="wa.me"], a[href^="tel:"]')).map(txt).filter((t) => t && t.length < 60);
      const h = Array.from(document.querySelectorAll('h1, h2')).map((e) => e.tagName + ' ' + txt(e)).slice(0, 25);
      const W = document.documentElement.clientWidth;
      const imgs = Array.from(document.images).filter((i) => i.naturalWidth > 0).map((i) => ({ src: i.currentSrc.slice(0, 120), nat: i.naturalWidth + 'x' + i.naturalHeight, shown: Math.round(i.getBoundingClientRect().width) + 'px', alt: i.alt || '' }));
      return { title: document.title, nav: [...new Set(nav)].slice(0, 30), ctas: [...new Set(ctas)].slice(0, 30), headings: h, overflow: document.documentElement.scrollWidth - W, imgs: imgs.slice(0, 30), lcp: Math.round(window.__lcp), cls: Math.round(window.__cls * 1000) / 1000, height: document.documentElement.scrollHeight };
    }).catch(() => ({}));
    biggest.sort((a, b) => b[0] - a[0]);
    report.push({ url: u, view: label, status, loadMs, kb: Math.round(bytes / 1024), requests: reqs, heaviest: biggest.slice(0, 5).map(([b, url]) => Math.round(b / 1024) + ' Ko · ' + url), errors: errs, ...dom });
    await ctx.close();
  }
}
await browser.close();
fs.writeFileSync(path.join(OUT, 'mesures.json'), JSON.stringify(report, null, 1));
console.log('Captures : ' + report.length);
