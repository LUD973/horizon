#!/usr/bin/env python3
"""Service Greeter en option pour le retour (décision du 25/12/2026), au même tarif que l'aller."""
import json, os
R = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', '..')
j = lambda t: json.dumps(t)[1:-1]
def rep(s, o, n, c=1):
    assert s.count(o) == c, (s.count(o), o[:110]); return s.replace(o, n)
def edit(p, fn):
    p = os.path.join(R, p); s = open(p, encoding='utf-8').read(); s = fn(s); open(p, 'w', encoding='utf-8').write(s)

BTN = ('\n<sc-if value="{{grAvail}}" hint-placeholder-val="{{false}}"><button type="button" onClick="{{toggleGreetRet}}" aria-pressed="{{grOn}}" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; min-height: 56px; padding: 10px 0 0; border: 0; border-top: 1px solid rgba(11,31,58,.1); background: transparent; font-family: Jost, sans-serif; color: #0B1F3A; text-align: left">'
       '<span style="display: flex; flex-direction: column; gap: 3px"><span style="font-size: 14px">Service Greeter pour le retour</span><span style="font-size: 12px; font-weight: 300; line-height: 1.4; color: rgba(11,31,58,.75)">La même assistance à l’aéroport pour votre trajet retour. 250 € + 50 € par personne supplémentaire.</span>'
       '<sc-if value="{{grDetail}}" hint-placeholder-val="{{false}}"><span style="font-size: 12px; line-height: 1.4; color: #7A5C2B">{{grDetail}}</span></sc-if></span>'
       '<span style="width: 44px; height: 26px; border-radius: 13px; background: {{grTrack}}; position: relative; flex: 0 0 auto"><span style="position: absolute; top: 3px; left: {{grKnob}}; width: 20px; height: 20px; border-radius: 10px; background: #F6F1E7; transition: left .2s ease"></span></span></button></sc-if>')

def home(en):
    def f(s):
        s = rep(s, "    const gUse = S.greeter && S.bMode === 'transfer' && ['airport', 'cdgorly'].indexOf(S.bRoute) > -1;\n    const gFee = gUse ? 250 + 50 * (Math.max(S.bN || 1, 1) - 1) : 0;",
          "    const gOk = S.bMode === 'transfer' && ['airport', 'cdgorly'].indexOf(S.bRoute) > -1;\n    const gUse = !!S.greeter && gOk, gRet = !!S.greetRet && gOk && retM;\n    const gUnit = 250 + 50 * (Math.max(S.bN || 1, 1) - 1), gFee = gUnit * ((gUse ? 1 : 0) + (gRet ? 1 : 0));\n    const gWay = !retM ? '' : gUse && gRet ? ' · aller et retour' : gUse ? ' · aller uniquement' : ' · retour uniquement';", 2)
        s = rep(s, "'Pour vous : ' + fmt(gFee) + (retM ? ' · trajet aller uniquement, le retour n’est pas compris.' : '')", "'Pour vous : ' + fmt(gUnit) + (retM && !gRet ? ' · trajet aller uniquement, le retour n’est pas compris.' : retM ? ' · trajet aller' : '')", 2)
        s = rep(s, "S.greeter && isTransfer && ['airport', 'cdgorly'].indexOf(S.bRoute) > -1 ? (bigGroup ? 'Oui · tarif sur mesure' : 'Oui · ' + fmt(gFee)) + (retM ? ' · aller uniquement' : '') : 'Non'",
          "gUse || gRet ? (bigGroup ? 'Oui · tarif sur mesure' : 'Oui · ' + fmt(gFee)) + gWay : 'Non'", 2)
        s = rep(s, "      isAirport: isTransfer &&", "      grAvail: gOk && retM, toggleGreetRet: () => this.setState({ greetRet: !S.greetRet }), grOn: S.greetRet ? 'true' : 'false', grTrack: S.greetRet ? '#0B1F3A' : 'rgba(11,31,58,.25)', grKnob: S.greetRet ? '21px' : '3px', grDetail: !gRet || bigGroup ? '' : !S.bN ? 'Indiquez le nombre de passagers pour connaître le montant exact.' : 'Pour vous : ' + fmt(gUnit) + ' · trajet retour',\n      isAirport: isTransfer &&", 2)
        s = rep(s, "__bk: { gPax,", "__bk: { gRet, gPax,", 2)
        s = rep(s, "greeter: !!S.greeter,", "greeter: !!S.greeter, greeter_ret: !!k.gRet,")
        s = rep(s, "gDetail: MB.gDetail,", "gDetail: MB.gDetail, grAvail: MB.grAvail, toggleGreetRet: MB.toggleGreetRet, grOn: MB.grOn, grTrack: MB.grTrack, grKnob: MB.grKnob, grDetail: MB.grDetail,")
        n = j('<span style="font-size: 12px; color: #7A5C2B">{{retNote}}</span>')
        s = rep(s, n, n + j(BTN), 2)
        if en:
            M = {'Service Greeter pour le retour': 'Greeter Service for the return', 'La même assistance à l’aéroport pour votre trajet retour. 250 € + 50 € par personne supplémentaire.': 'The same airport assistance for your return journey. €250 + €50 per additional person.'}
            s = rep(s, '"Oui · même gamme":', json.dumps(M, ensure_ascii=False, separators=(',', ':'))[1:-1] + ',"Oui · même gamme":')
            X = [["^Pour vous : (\\d[\\d\\s]*) € · trajet aller$", "For you: €$1 · outbound journey"], ["^Pour vous : (\\d[\\d\\s]*) € · trajet retour$", "For you: €$1 · return journey"],
                 ["^Oui · (\\d[\\d\\s]*) € · aller et retour$", "Yes · €$1 · outbound and return"], ["^Oui · (\\d[\\d\\s]*) € · retour uniquement$", "Yes · €$1 · return only"],
                 ["^Oui · tarif sur mesure · aller et retour$", "Yes · bespoke rate · outbound and return"], ["^Oui · tarif sur mesure · retour uniquement$", "Yes · bespoke rate · return only"]]
            s = rep(s, '"rx":[', '"rx":[' + json.dumps(X, ensure_ascii=False)[1:-1] + ',')
        return s
    return f
edit('site/home-v3/fcp-home.js', home(False)); edit('site/home-v3/fcp-home-en.js', home(True))

def esp(s):
    s = rep(s, "greeter: false, kidsOn", "greeter: false, greeterRet: false, kidsOn")
    s = rep(s, "greeter: !!B.greeter && d.greeterOk,", "greeter: !!B.greeter && d.greeterOk, greeter_ret: !!B.greeterRet && !!B.ret && d.greeterOk,")
    s = rep(s, "B.greeter ? 'Oui · ' + (d.big ? 'tarif sur mesure' : greeterFee(B) + ' €') + (B.ret ? ' · aller uniquement' : '') : 'Non'",
      "B.greeter || (B.ret && B.greeterRet) ? 'Oui · ' + (d.big ? 'tarif sur mesure' : greeterFee(B) * ((B.greeter ? 1 : 0) + (B.ret && B.greeterRet ? 1 : 0)) + ' €') + (!B.ret ? '' : B.greeter && B.greeterRet ? ' · aller et retour' : B.greeter ? ' · aller uniquement' : ' · retour uniquement') : 'Non'")
    s = rep(s, "(B.ret ? ' · trajet aller uniquement, le retour n’est pas compris.' : '')", "(B.ret ? (B.greeterRet ? ' · trajet aller' : ' · trajet aller uniquement, le retour n’est pas compris.') : '')")
    s = rep(s, "'Retour au tarif sur mesure.') + '</span></div>' : '') + '</div>';",
      "'Retour au tarif sur mesure.') + '</span></div>' + (d.greeterOk ? '<button type=\"button\" class=\"es-tg gold\" style=\"margin-top:12px\" data-bk=\"greeterRet\" aria-pressed=\"' + !!B.greeterRet + '\"><span class=\"tx\"><span>Service Greeter pour le retour</span><span class=\"sub\">La même assistance à l’aéroport pour votre trajet retour. 250 € + 50 € par personne supplémentaire.</span>' + (B.greeterRet && !d.big && B.nPax ? '<span class=\"sub\">Pour vous : ' + greeterFee(B) + ' € · trajet retour</span>' : '') + '</span><span class=\"sw\"><i></i></span></button>' : '') : '') + '</div>';")
    s = rep(s, "    'Nombre exact de voyageurs, enfants compris.':", "    'Service Greeter pour le retour': 'Greeter Service for the return', 'La même assistance à l’aéroport pour votre trajet retour. 250 € + 50 € par personne supplémentaire.': 'The same airport assistance for your return journey. €250 + €50 per additional person.',\n    'Nombre exact de voyageurs, enfants compris.':")
    s = rep(s, "    [/^Pour vous : (\\d+) €$/,", "    [/^Pour vous : (\\d+) € · trajet aller$/, 'For you: €$1 · outbound journey'], [/^Pour vous : (\\d+) € · trajet retour$/, 'For you: €$1 · return journey'], [/^Oui · (\\d+) € · aller et retour$/, 'Yes · €$1 · outbound and return'], [/^Oui · (\\d+) € · retour uniquement$/, 'Yes · €$1 · return only'],\n    [/^Pour vous : (\\d+) €$/,")
    return s
edit('site/home-v3/fcp-espace.js', esp)

B = 'wp-content/plugins/fcp-horizon-bridge/'
def calc(s):
    a = s.index("                if (!empty($p['greeter']) && in_array("); b = s.index("                break;", a)
    return s[:a] + """                // Service Greeter : à l'aller, au retour ou aux deux, au même tarif par passage à l'aéroport.
                if (in_array($t[3], ['airport', 'cdgorly'], true)) {
                    $go = !empty($p['greeter']);
                    $back = $ret && !empty($p['greeter_ret']);
                    if ($go || $back) {
                        $amount += self::greeterFee($paxN) * ((int) $go + (int) $back);
                        $what = array_filter([
                            $paxN > 0 ? $paxN . ' voyageur' . ($paxN > 1 ? 's' : '') : '',
                            $go && $back ? 'aller et retour' : ($back ? 'retour uniquement' : ($ret ? 'aller uniquement' : '')),
                        ]);
                        $lines[] = 'Service Greeter' . ($what !== [] ? ' (' . implode(', ', $what) . ')' : '');
                    }
                }
""" + s[b:]
edit(B + 'includes/Domain/Pricing/PriceCalculator.php', calc)
edit(B + 'includes/Api/PortalController.php', lambda s: rep(s, "            'greeter'   => !empty($p['greeter']),\n", "            'greeter'   => !empty($p['greeter']),\n            'greeter_ret' => !empty($p['greeter_ret']),\n"))
edit(B + 'fcp-horizon-bridge.php', lambda s: rep(s, '0.66.65', '0.66.66', 2))
edit(B + 'tests/Unit/PriceCalculatorTest.php', lambda s: rep(s, "    public function testReturnMustBeDated", """    public function testGreeterOnReturn(): void
    {
        $p = ['mode' => 'transfer', 'tier' => 's', 'ret' => 1, 'pax_n' => 3];
        self::assertSame(1140, $this->q($p + ['greeter' => 1, 'greeter_ret' => 1], 'CDG', '75003 Paris')['amount']);
        self::assertSame(790, $this->q($p + ['greeter_ret' => 1], 'CDG', '75003 Paris')['amount']);
        self::assertContains('Service Greeter (3 voyageurs, retour uniquement)', $this->q($p + ['greeter_ret' => 1], 'CDG', '75003 Paris')['lines']);
        self::assertSame(220, $this->q(['ret' => 0, 'greeter_ret' => 1] + $p, 'CDG', '75003 Paris')['amount']); // sans retour, l'option est ignorée
    }

    public function testReturnMustBeDated"""))
edit('CHANGELOG.md', lambda s: rep(s, "## 0.66.65 — 25 décembre 2026\n", "## 0.66.66 — 25 décembre 2026\n\n- Service Greeter en option pour le retour (accueil FR/EN, Mon espace) : même tarif que l'aller, 250 € + 50 € par voyageur supplémentaire. Aller, retour ou les deux ; calculé côté serveur (`greeter_ret`).\n- Inclut 0.66.65.\n\n## 0.66.65 — 25 décembre 2026\n"))
