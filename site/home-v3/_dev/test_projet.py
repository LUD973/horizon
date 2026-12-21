"""Essai local : barre sans prix, bascule destination lointaine, parcours projet (ordinateur et mobile)."""
import json, os, sys
from playwright.sync_api import sync_playwright

HERE = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.join(os.path.dirname(HERE), sys.argv[1] if len(sys.argv) > 1 else 'fcp-home.js')
OUT = sys.argv[2] if len(sys.argv) > 2 else '/tmp/pj'
os.makedirs(OUT, exist_ok=True)
JS = open(SRC, encoding='utf-8').read()
HTML = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body><div id="fcp-home"></div><script src="/fcp-home.js"></script></body></html>'
sent = []


def route(r):
    u = r.request.url
    if u.endswith('/home') or u.endswith('/home#projet'):
        return r.fulfill(status=200, content_type='text/html', body=HTML)
    if u.endswith('/fcp-home.js'):
        return r.fulfill(status=200, content_type='application/javascript', body=JS)
    if 'form-token' in u:
        return r.fulfill(status=200, content_type='application/json', body='{"token":"t"}')
    if u.endswith('/enquiries') and r.request.method == 'POST':
        sent.append(json.loads(r.request.post_data))
        return r.fulfill(status=201, content_type='application/json', body='{"success":true,"reference":"FCP-2026-000123","whatsapp_url":"https://wa.me/33656898611"}')
    if u.startswith('http://fcp.test/'):
        return r.fulfill(status=200, content_type='application/json', body='{}')
    return r.abort()


def shot(p, n):
    p.wait_for_timeout(250); p.screenshot(path=os.path.join(OUT, n + '.png'))


errs = []
with sync_playwright() as pw:
    b = pw.chromium.launch(executable_path='/usr/bin/google-chrome', args=['--no-sandbox'])
    # Ordinateur
    p = b.new_page(viewport={'width': 1440, 'height': 900})
    p.on('pageerror', lambda e: errs.append(str(e)))
    p.route('**/*', route)
    p.goto('http://fcp.test/home'); p.wait_for_timeout(800)
    bar = p.locator('#reserver')
    print('prix encore affiché :', 'partir de' in bar.inner_text())
    print('titre :', bar.inner_text().split('\n')[0])
    shot(p, 'd1-barre')
    p.fill('#reserver input[name=qfrom]', 'Aéroport de Cayenne-Félix Éboué, Guyane')
    p.fill('#reserver input[name=destination]', 'Kourou')
    p.dispatch_event('#reserver input[name=destination]', 'change'); p.wait_for_timeout(400)
    p.locator('#reserver').click(position={'x': 5, 'y': 5})
    shot(p, 'd2-lointaine')
    p.get_by_role('button', name='Organiser mon projet').last.click()
    shot(p, 'd3-etape1')
    card = p.locator('.fcp-pj-card')
    card.get_by_role('button', name='Continuer').click(); shot(p, 'd4-etape2')
    card.locator('.fcp-pj-chip').nth(9).click()
    card.locator('input[name=pj_dur]').fill('10 jours')
    card.get_by_role('button', name='Continuer').click(); shot(p, 'd5-etape3')
    card.get_by_role('button', name='Ajouter · Enfants').click(); card.get_by_role('button', name='Ajouter · Enfants').click()
    card.get_by_role('button', name='Vacances').click()
    card.get_by_role('button', name='Continuer').click(); shot(p, 'd6-etape4')
    card.get_by_role('button', name='Je planifie').click(); card.get_by_role('button', name='8 000 – 15 000 €').click()
    card.get_by_role('button', name='Continuer').click(); shot(p, 'd7-etape5')
    card.locator('input[name=pj_first]').fill('Claire'); card.locator('input[name=pj_last]').fill('Martin')
    card.locator('input[name=pj_email]').fill('claire@example.com'); card.locator('input[name=pj_phone]').fill('+33 6 12 34 56 78')
    card.locator('input[name=pj_consent]').check()
    card.get_by_role('button', name='Envoyer ma demande').click(); p.wait_for_timeout(600)
    shot(p, 'd8-confirmation')
    print('envoyé :', json.dumps(sent[-1], ensure_ascii=False) if sent else 'rien')
    # Mobile, ouverture par l'adresse #projet?u=corporate
    m = b.new_page(viewport={'width': 390, 'height': 844}, device_scale_factor=2)
    m.on('pageerror', lambda e: errs.append(str(e)))
    m.route('**/*', route)
    m.goto('http://fcp.test/home'); m.wait_for_timeout(800)
    shot(m, 'm1-accueil')
    m.evaluate("location.hash = '#projet?u=corporate'"); m.wait_for_timeout(400)
    shot(m, 'm2-etape1')
    c = m.locator('.fcp-pj-card')
    c.get_by_role('button', name='Continuer').click(); shot(m, 'm2b-etape2')
    c.get_by_role('button', name='Continuer').click(); shot(m, 'm2c-erreur')
    c.get_by_role('button', name='Paris et Île-de-France').click(); c.locator('.fcp-pj-chip').nth(8).click()
    c.get_by_role('button', name='Continuer').click(); shot(m, 'm3-etape3-corporate')
    b.close()
print('erreurs JS :', errs or 'aucune')
