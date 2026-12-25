#!/usr/bin/env python3
"""Nombre exact de voyageurs, supplément Greeter encaissé, retour daté (réservation FCP-2026-000031)."""
import json, os, re, sys
D = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')

def rep(s, old, new, n, label):
    c = s.count(old)
    if c != n: sys.exit('%s : %d au lieu de %d pour %r' % (label, c, n, old[:90]))
    return s.replace(old, new)

j = lambda t: json.dumps(t)[1:-1]

HELP = r"""
/* ---------- Informations indispensables avant paiement ---------- */
function frDay(d) { return (d || '').split('-').reverse().join('/'); }
API.gaps = function (S) {
  var err = [], date = FCPV('date') || FCPV('qdate') || '', time = FCPV('time') || FCPV('qtime') || '';
  if (!date) err.push('Choisissez la date de prise en charge.');
  else if (date < today()) err.push('La date doit être aujourd’hui ou ultérieure.');
  if (!time) err.push('Indiquez l’heure de prise en charge.');
  if (!S.bPax) err.push('Indiquez le nombre exact de passagers.');
  if (S.bMode === 'transfer' && S.ret) {
    var rd = FCPV('ret_date') || '', rt = FCPV('ret_time') || '';
    if (!rd || !rt) err.push('Indiquez la date et l’heure de votre retour.');
    else if (date && rd + rt <= date + time) err.push('Le retour doit être postérieur à l’aller.');
  }
  return err;
};
API.retLabel = function () { var d = FCPV('ret_date'), t = FCPV('ret_time'); return 'Oui · même gamme' + (d ? ' · ' + frDay(d) : '') + (t ? ' · ' + t : ''); };
"""

def home(path, en):
    s = open(path, encoding='utf-8').read(); L = os.path.basename(path)
    if 'API.gaps' in s: sys.exit(L + ' : déjà modifié')
    s = rep(s, "['1 – 3', '4 – 7', '8 et +'].map(l => ({ label: l, ...chip(S.bPax === l, false), pick: () => this.setState({ bPax: l }) }))",
      "['1', '2', '3', '4', '5', '6', '7', '8 et +'].map(l => { const n = parseInt(l, 10), on = n > 7 ? S.bPax === '8 et +' : S.bN === n && !!S.bPax; return { label: l, on: on ? 'true' : 'false', ...chip(on, false), pick: () => this.setState({ bN: n > 7 ? 0 : n, bPax: n > 7 ? '8 et +' : n > 3 ? '4 – 7' : '1 – 3', bkErr: '' }) }; })", 2, L)
    s = rep(s, "    const total = grid && tierEff !== 'g'",
      "    const gUse = S.greeter && S.bMode === 'transfer' && ['airport', 'cdgorly'].indexOf(S.bRoute) > -1;\n    const gFee = gUse ? 250 + 50 * (Math.max(S.bN || 1, 1) - 1) : 0;\n    const total = grid && tierEff !== 'g'", 2, L)
    s = rep(s, "(S.greeter && S.bMode === 'transfer' && ['airport', 'cdgorly'].indexOf(S.bRoute) > -1 ? 250 : 0)", "gFee", 2, L)
    s = rep(s, "gNote: 'Option tarifée selon le nombre de voyageurs.'",
      "gDetail: !gUse || bigGroup ? '' : !S.bN ? 'Indiquez le nombre de passagers pour connaître le montant exact.' : 'Pour vous : ' + fmt(gFee) + (retM ? ' · trajet aller uniquement, le retour n’est pas compris.' : '')", 2, L)
    s = rep(s, "v: bigGroup ? gPax + ' passagers' : (S.bPax || 'À préciser')", "v: bigGroup ? gPax + ' passagers' : S.bN ? S.bN + (S.bN > 1 ? ' passagers' : ' passager') : 'À préciser'", 2, L)
    s = rep(s, "v: retM ? 'Oui · même gamme' : 'Non'", "v: retM ? FCP_API.retLabel() : 'Non'", 2, L)
    s = rep(s, "['airport', 'cdgorly'].indexOf(S.bRoute) > -1 ? 'Oui · 250 € + 50 € par pers. suppl.' : 'Non'",
      "['airport', 'cdgorly'].indexOf(S.bRoute) > -1 ? (bigGroup ? 'Oui · tarif sur mesure' : 'Oui · ' + fmt(gFee)) + (retM ? ' · aller uniquement' : '') : 'Non'", 2, L)
    s = rep(s, "this.setState({ bStep: 'recap' }); }", "const gaps = FCP_API.gaps(S); if (gaps.length) { this.setState({ bkErr: gaps[0] }); return; } this.setState({ bStep: 'recap', bkErr: '' }); }", 2, L)
    s = rep(s, "gTrack: MB.gTrack,", "gTrack: MB.gTrack, gDetail: MB.gDetail,", 1, L)
    # Envoi
    s = rep(s, """    if (!date) err.push('Choisissez la date de prise en charge.');
    else if (date < today()) err.push('La date doit être aujourd’hui ou ultérieure.');
    if (!FCPV('consent'))""", "    err = err.concat(API.gaps(S));\n    if (!FCPV('consent'))", 1, L)
    s = rep(s, "var pax = k.bigGroup ? k.gPax : ({ '1 – 3': 3, '4 – 7': 7 })[S.bPax] || 1;", "var pax = k.bigGroup ? k.gPax : S.bN || 1;", 1, L)
    s = rep(s, "[S.bPax] || '1-3',\n", "[S.bPax] || '1-3', pax_n: pax, ret_date: k.retM ? FCPV('ret_date') || '' : '', ret_time: k.retM ? FCPV('ret_time') || '' : '',\n", 1, L)
    s = rep(s, '/* ---------- Address suggestions', HELP.strip() + '\n\n/* ---------- Address suggestions', 1, L)
    # Gabarits
    s = rep(s, j('Passagers</span>\n<div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px">').replace('</', '</'),
      j('Passagers</span>\n<span style="font-size: 12px; font-weight: 300; color: rgba(11,31,58,.75)">Nombre exact de voyageurs, enfants compris.</span>\n<div style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px">'), 2, L)
    s = rep(s, j('<button type="button" onClick="{{x.pick}}" style="height: 44px; border: 1px solid #0B1F3A; border-radius: 22px; font-family: Jost, sans-serif; font-size: 12px; background: {{x.bg}}; color: {{x.fg}}">{{x.label}}</button>'),
      j('<button type="button" onClick="{{x.pick}}" aria-pressed="{{x.on}}" style="height: 44px; border: 1px solid #0B1F3A; border-radius: 22px; font-family: Jost, sans-serif; font-size: 14px; background: {{x.bg}}; color: {{x.fg}}">{{x.label}}</button>'), 2, L)
    g = ' 250 \\u20ac + 50 \\u20ac par personne suppl\\u00e9mentaire.</span>'
    s = rep(s, g, g + j('\n<sc-if value="{{gDetail}}" hint-placeholder-val="{{false}}"><span style="font-size: 12px; line-height: 1.4; color: #7A5C2B">{{gDetail}}</span></sc-if>'), 2, L)
    b = j('<button type="button" onClick="{{toRecap}}"')
    s = rep(s, b, j('<sc-if value="{{bkErr}}" hint-placeholder-val="{{false}}"><span role="alert" style="font-size: 13px; line-height: 1.45; color: #9B2C2C">{{bkErr}}</span></sc-if>\n') + b, 2, L)
    if en:
        M = {
          'Nombre exact de voyageurs, enfants compris.': 'Exact number of travellers, children included.',
          'Indiquez le nombre de passagers pour connaître le montant exact.': 'Select the number of passengers to see the exact amount.',
        }
        s = rep(s, '"Oui · même gamme":"Yes · same range"', '"Oui · même gamme":"Yes · same range",' + json.dumps(M, ensure_ascii=False)[1:-1], 1, L)
        E = {'Indiquez l’heure de prise en charge.': 'Enter the pick-up time.', 'Indiquez le nombre exact de passagers.': 'Select the exact number of passengers.',
             'Indiquez la date et l’heure de votre retour.': 'Enter the date and time of your return.', 'Le retour doit être postérieur à l’aller.': 'The return must be later than the outbound journey.'}
        s = s.replace('"Oui · même gamme":"Yes · same range",', '"Oui · même gamme":"Yes · same range",' + ','.join(json.dumps(k, ensure_ascii=False) + ':' + json.dumps(v, ensure_ascii=False) for k, v in E.items() if json.dumps(k, ensure_ascii=False) + ':' not in s) + ',', 1)
    open(path, 'w', encoding='utf-8').write(s)

for f, en in (('fcp-home.js', False), ('fcp-home-en.js', True)): home(os.path.join(D, f), en)
print('ok')
