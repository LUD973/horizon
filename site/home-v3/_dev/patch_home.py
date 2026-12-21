#!/usr/bin/env python3
"""Applique la barre sans prix, la bascule « destination lointaine » et le parcours
« Organiser mon projet » (DEC-2026-061) à fcp-home.js et fcp-home-en.js."""
import json, re, sys, os

HERE = os.path.dirname(os.path.abspath(__file__))
JS = open(os.path.join(HERE, 'projet.js'), encoding='utf-8').read()
TPL = open(os.path.join(HERE, 'projet.tpl.html'), encoding='utf-8').read()
TPL_ESC = json.dumps(TPL)[1:-1]

CSS = ("#fcp-home .fcp-pj{position:fixed;top:0;left:0;right:0;bottom:0;z-index:99995;display:flex;align-items:center;justify-content:center;padding:24px;box-sizing:border-box}"
       "#fcp-home .fcp-pj *{box-sizing:border-box}"
       "#fcp-home .fcp-pj-bg{position:absolute;top:0;left:0;right:0;bottom:0;width:100%;height:100%;background:rgba(5,14,31,.74);border:0;padding:0;cursor:default}"
       "#fcp-home .fcp-pj-card{position:relative;width:100%;max-width:640px;max-height:calc(100vh - 48px);overflow-y:auto;background:#0B1F3A;color:#F6F1E7;font-family:Jost,sans-serif;border:1px solid rgba(198,161,91,.3);border-radius:6px;padding:32px 40px;display:flex;flex-direction:column;gap:20px;text-align:left;-webkit-overflow-scrolling:touch}"
       "#fcp-home .fcp-pj-h{margin:0;font-family:'Cormorant Garamond',serif;font-weight:400;font-size:36px;line-height:1.1;color:#F6F1E7}"
       "#fcp-home .fcp-pj-p{margin:0;font-size:15px;font-weight:300;line-height:1.55;color:rgba(246,241,231,.84)}"
       "#fcp-home .fcp-pj-g{display:flex;flex-direction:column;gap:10px}"
       "#fcp-home .fcp-pj-l{font-size:11px;letter-spacing:1.6px;text-transform:uppercase;color:#C9A867}"
       "#fcp-home .fcp-pj-f{display:flex;flex-direction:column;gap:6px}"
       "#fcp-home .fcp-pj-in{width:100%;height:46px;padding:0 14px;background:rgba(246,241,231,.06);border:1px solid rgba(246,241,231,.24);border-radius:4px;color:#F6F1E7;font-family:Jost,sans-serif;font-size:16px;text-transform:none;letter-spacing:0}"
       "#fcp-home .fcp-pj-in::placeholder{color:rgba(246,241,231,.5)}"
       "#fcp-home .fcp-pj-in:focus{border-color:#C6A15B;box-shadow:none}"
       "#fcp-home .fcp-pj-chips{display:flex;flex-wrap:wrap;gap:8px}"
       "#fcp-home .fcp-pj-chip{min-height:44px;padding:0 16px;border:1px solid;border-radius:22px;font-family:Jost,sans-serif;font-size:14px}"
       "#fcp-home .fcp-pj-step{width:44px;height:44px;border-radius:50%;background:transparent;border:1px solid rgba(246,241,231,.3);color:#F6F1E7;font-size:18px;padding:0;font-family:Jost,sans-serif}"
       "#fcp-home .fcp-pj button:focus-visible,#fcp-home .fcp-pj a:focus-visible{outline:2px solid #C6A15B;outline-offset:2px}"
       "@media (max-width:700px){#fcp-home .fcp-pj{padding:0}#fcp-home .fcp-pj-card{max-height:none;height:100%;border-radius:0;border:0;padding:22px 20px 28px;gap:18px}#fcp-home .fcp-pj-h{font-size:30px}}")


def rep(s, old, new, n=1, label=''):
    c = s.count(old)
    if c != n:
        sys.exit('%s : %d occurrence(s) au lieu de %d pour %r' % (label, c, n, old[:90]))
    return s.replace(old, new)


def sc_if_end(s, start):
    d, i = 0, start
    rx = re.compile(r'<sc-if\b|</sc-if>')
    for m in rx.finditer(s, start):
        d += -1 if m.group(0) == '</sc-if>' else 1
        if d == 0:
            return m.end()
    sys.exit('sc-if non fermé')


def patch(path, en):
    s = open(path, encoding='utf-8').read()
    if 'fcp-pj-card' in s:
        sys.exit(path + ' : déjà modifié')
    L = 'fichier ' + os.path.basename(path)

    # 1. Logique partagée (avant le montage)
    s = rep(s, '/* ---------- Mount ---------- */', JS.strip() + '\n\n/* ---------- Mount ---------- */', 1, L)

    # 2. Barre de réservation : bascule destination lointaine et nouveau titre
    s = rep(s, "else { var r = routeOf('qfrom', 'destination'); t = r.t; p = r.k ? (P[r.k] && P[r.k].c) : (r.z && Z[r.z] ? Z[r.z].c : null); }",
            "else { var r = routeOf('qfrom', 'destination'); t = r.t; p = r.k ? (P[r.k] && P[r.k].c) : (r.z && Z[r.z] ? Z[r.z].c : null); }\n"
            "  var far = dsp ? '' : API.farDest(), PL = pjL(); if (far) t = PL.farSeen;", 1, L)
    s = rep(s, "heroTitle: dsp ? 'Chauffeur à disposition' : 'Réserver à Paris', heroTr: !dsp, heroDispo: dsp, heroSeen: t,",
            "heroTitle: dsp ? 'Chauffeur à disposition' : 'Un transfert, une arrivée, un rendez-vous ?', heroTr: !dsp, heroDispo: dsp, heroSeen: t,\n"
            "    heroFar: !!far, heroNotFar: !far, heroFarNote: PL.farNote, heroFarCta: PL.farCta, heroFarGo: function () { API.openProject(comp, { kind: 'private', dest: far }); },", 1, L)

    # Gabarit ordinateur de la barre
    s = rep(s, '<span style=\\"font-size: 11px; letter-spacing: 3px; text-transform: uppercase; color: #C9A867\\">{{heroTitle}}</span>',
            '<span style=\\"font-family: \'Cormorant Garamond\', serif; font-style: italic; font-size: 22px; line-height: 1.2; color: #F6F1E7\\">{{heroTitle}}</span>', 1, L)
    price = re.search(r'<div style=\\"display: flex; flex-direction: column; gap: 4px; flex: 0 0 auto\\">\\n<span [^<]*>[^<]*</span>\\n<span [^<]*>\{\{fromPrice\}\}</span>\\n</div>\\n', s)
    if not price:
        sys.exit(L + ' : encadré de prix introuvable')
    s = s[:price.start()] + s[price.end():]
    btn = re.search(r'<button type=\\"button\\" onClick=\\"\{\{openBk\}\}\\" style=\\"(height: 50px;[^"\\]*)\\">R\\u00e9server</button>', s)
    if not btn:
        sys.exit(L + ' : bouton Réserver introuvable')
    st = btn.group(1)
    s = s[:btn.start()] + ('<sc-if value=\\"{{heroNotFar}}\\" hint-placeholder-val=\\"{{true}}\\">' + btn.group(0) + '</sc-if>'
                           '<sc-if value=\\"{{heroFar}}\\" hint-placeholder-val=\\"{{false}}\\"><button type=\\"button\\" onClick=\\"{{heroFarGo}}\\" style=\\"' + st + '\\">{{heroFarCta}}</button></sc-if>') + s[btn.end():]
    s = rep(s, '{{heroToggleLabel}}</button></div>',
            '{{heroToggleLabel}}</button></div>\\n<sc-if value=\\"{{heroFar}}\\" hint-placeholder-val=\\"{{false}}\\"><span role=\\"status\\" style=\\"flex: 1 1 100%; display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 300; color: #F6F1E7\\"><svg width=\\"16\\" height=\\"16\\" viewBox=\\"0 0 24 24\\" fill=\\"none\\" stroke=\\"#C6A15B\\" stroke-width=\\"1.4\\" aria-hidden=\\"true\\"><circle cx=\\"12\\" cy=\\"12\\" r=\\"9\\"></circle><path d=\\"M12 11v5M12 8h.01\\"></path></svg>{{heroFarNote}}</span></sc-if>', 1, L)
    s = rep(s, '<span style=\\"flex: 1 1 100%; font-size: 12px; font-weight: 300; color: rgba(246,241,231,.75)\\">Toujours inclus \\u00b7 suivi de vol',
            '<sc-if value=\\"{{heroNotFar}}\\" hint-placeholder-val=\\"{{true}}\\"><span style=\\"flex: 1 1 100%; font-size: 12px; font-weight: 300; color: rgba(246,241,231,.75)\\">Tarif fixe confirm\\u00e9 avant validation \\u00b7 suivi de vol', 1, L)
    s = rep(s, 'Service Greeter en option \\u00e0 CDG et Orly</span>\\n<span style=\\"flex: 1 1 100%; display: flex; align-items: baseline',
            'Service Greeter en option \\u00e0 CDG et Orly</span></sc-if>\\n<span style=\\"flex: 1 1 100%; display: flex; align-items: baseline', 1, L)
    # Ordinateur : la barre ouvre le projet pour une destination lointaine
    s = rep(s, "openBk: () => { const dsp = S.mode === 'dispo'; this.setState(",
            "openBk: () => { const dsp = S.mode === 'dispo', far = dsp ? '' : FCP_API.farDest(); if (far) { FCP_API.openProject(this, { kind: 'private', dest: far }); return; } this.setState(", 1, L)

    # Mobile : bouton replié de l'accueil
    s = rep(s, '<span style=\\"font-family: \'Cormorant Garamond\', serif; font-size: 21px; line-height: 1\\">R\\u00e9server \\u00e0 Paris</span>',
            '<span style=\\"font-family: \'Cormorant Garamond\', serif; font-size: 21px; line-height: 1\\">R\\u00e9server un trajet</span>', 1, L)
    # Mobile et panneau : « Vérifier » d'un trajet lointain ouvre le projet
    s = rep(s, "toRecap: () => this.setState({ bStep: 'recap' }),",
            "toRecap: () => { const far = S.bMode === 'transfer' ? FCP_API.farDest() : ''; if (far) { FCP_API.openProject(this, { kind: 'private', dest: far }); return; } this.setState({ bStep: 'recap' }); },", 2, L)

    # 3. Ouverture du parcours
    s = rep(s, "openProposal: () => this.setState({ sheet: 'proposal', pTab: S.tab, pNeed: null, pTopic: null }),",
            "openProposal: () => S.tab === 'partners' ? this.setState({ sheet: 'proposal', pTab: 'partners', pNeed: null, pTopic: null }) : FCP_API.openProject(this, {}),", 2, L)
    s = rep(s, "openPrivateProject: () => this.setState({ sheet: 'proposal', pTab: 'private', pNeed: 'Séjour & hébergement', pTopic: null }),",
            "openPrivateProject: () => FCP_API.openProject(this, { kind: 'private', need: 'Séjour & hébergement' }),", 2, L)
    s = rep(s, "    inst.comp.setState({ sheet: 'proposal', pTab: ({ corporate: 1, private: 1, partners: 1 })[q.u] ? q.u : 'private', pNeed: q.need ? q.need.slice(0, 60) : null, pTopic: q.sujet ? q.sujet.slice(0, 60) : null });",
            "    if (q.u === 'partners') inst.comp.setState({ sheet: 'proposal', pTab: 'partners', pNeed: q.need ? q.need.slice(0, 60) : null, pTopic: q.sujet ? q.sujet.slice(0, 60) : null });\n"
            "    else API.openProject(inst.comp, { kind: ({ corporate: 'corporate', private: 'private', event: 'event' })[q.u] || null, need: q.need, topic: q.sujet, dest: q.dest });", 1, L)
    s = rep(s, 'href=\\"#projet?u=private\\"', 'href=\\"#projet\\"', 2, L)

    # 4. Valeurs du parcours dans les deux mises en page
    s = rep(s, 'tabs, pTabs, pj, pNeeds, pFields, foot,', 'tabs, pTabs, pj, pNeeds, pFields, foot, ...FCP_API.projVals(this, S),', 2, L)
    s = rep(s, '...FCP_API.heroVals(this, S, unit, TPR, ch),', '...FCP_API.heroVals(this, S, unit, TPR, ch), ...FCP_API.projVals(this, S),', 1, L)

    # 5. Gabarit du parcours, après l'ancienne fiche (gardée pour le Partner Hub)
    out, pos = [], 0
    for m in re.finditer(r'<sc-if value=\\"\{\{proposalOpen\}\}\\"', s):
        e = sc_if_end(s, m.start())
        out.append(s[pos:e]); out.append('\\n' + TPL_ESC); pos = e
    if len(out) != 4:
        sys.exit(L + ' : fiche projet attendue dans les deux mises en page')
    out.append(s[pos:]); s = ''.join(out)

    # 5 bis. L'icône « Mon espace » ne se loge pas dans l'en-tête du parcours
    s = rep(s, "root.querySelectorAll('a,button').forEach(function (e) {\n      var r = e.getBoundingClientRect();",
            "root.querySelectorAll('a,button').forEach(function (e) {\n      if (e.closest('.fcp-pj')) return;\n      var r = e.getBoundingClientRect();", 1, L)

    # 6. Styles
    s = rep(s, 'var WRAP_CSS =\n', 'var WRAP_CSS =\n  ' + json.dumps(CSS) + ' +\n', 1, L)

    # 7. Traductions anglaises des textes fixes
    if en:
        add = {
            'Un transfert, une arrivée, un rendez-vous ?': 'A transfer, an arrival, an appointment?',
            'Réserver un trajet': 'Book a ride',
            'Tarif fixe confirmé avant validation · suivi de vol · accueil nominatif · attente offerte · Service Greeter en option à CDG et Orly': 'Fixed fare confirmed before you book · flight tracking · name board · waiting time included · Greeter service optional at CDG and Orly'
        }
        s = rep(s, 'window.FCP_I18N={"map":{', 'window.FCP_I18N={"map":{' + json.dumps(add, ensure_ascii=False)[1:-1] + ',', 1, L)
    open(path, 'w', encoding='utf-8').write(s)
    print('ok', path)


if __name__ == '__main__':
    root = os.path.dirname(HERE)
    patch(os.path.join(root, 'fcp-home.js'), False)
    patch(os.path.join(root, 'fcp-home-en.js'), True)
