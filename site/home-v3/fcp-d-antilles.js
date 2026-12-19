/*! French Class Prestige — page de service (générée depuis la maquette Horizon) */
(function(){"use strict";
if(!window.FCP_HOME_URL)window.FCP_HOME_URL="/";
var BASE="https://cdn.jsdelivr.net/gh/LUD973/horizon@2164e96eb3c48a5aa2e23a33d10b68cfbe18cfa3/site/home-v3/",FONTS="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400;1,500&family=Jost:wght@300;400;500&display=swap",WA="https://wa.me/33656898611";
var LAYOUTS={d:{css:"body{margin:0}\n.sv{--navy:#0B1F3A;--deep:#050E1F;--gold:#C6A15B;--gold-d:#7A5C2B;--gold-l:#C9A867;--ivory:#F6F1E7;font-family:Jost,system-ui,sans-serif;color:#0B1F3A;background:#F6F1E7;-webkit-font-smoothing:antialiased}\n.sv{overflow-x:clip}\n.sv *{box-sizing:border-box}\n.sv .wrap>*,.sv .wrap>*>*{min-width:0;max-width:100%}\n.sv .serif{font-family:'Cormorant Garamond',Georgia,serif;font-weight:400}\n.sv .eb{font-size:11px;letter-spacing:.3em;text-transform:uppercase}\n.sv .wrap{width:100%;min-width:0;max-width:1200px;margin:0 auto;padding:0 clamp(20px,4.4vw,64px)}\n.sv .btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;height:52px;padding:0 26px;border:0;border-radius:2px;background:#C6A15B;color:#0B1F3A;font-family:Jost,sans-serif;font-size:12px;font-weight:500;letter-spacing:.16em;text-transform:uppercase;cursor:pointer;text-decoration:none}\n.sv .btn.ghost{background:transparent;color:inherit;border:1px solid currentColor}\n.sv .grid{display:grid;gap:clamp(14px,2vw,24px)}\n.sv .g2{grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))}\n.sv .g4{grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr))}\n.sv .rail{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:6px;scrollbar-width:none}\n.sv .rail::-webkit-scrollbar{display:none}\n.sv .rail>*{scroll-snap-align:start;flex:0 0 min(78%,280px)}\n.sv .desk{display:none}\n.sv .mob{display:flex}\n@media (min-width:900px){.sv .desk{display:flex}.sv .mob{display:none}.sv .rail{overflow:visible}.sv .rail>*{flex:1 1 0}}\n.sv details summary{list-style:none;cursor:pointer}\n.sv details summary::-webkit-details-marker{display:none}\n\n.sv .cards{display:grid;gap:clamp(14px,2vw,22px);grid-template-columns:repeat(auto-fill,minmax(min(100%,330px),1fr))}\n.sv .card{display:flex;flex-direction:column;background:#FFFFFF;border:1px solid rgba(11,31,58,.1);border-radius:4px;overflow:hidden}\n.sv .card img{display:block;width:100%;aspect-ratio:16/10;object-fit:cover}\n.sv .tiers{position:sticky;top:0;z-index:4;background:rgba(246,241,231,.96);backdrop-filter:blur(6px);border-bottom:1px solid rgba(11,31,58,.08)}\n\n.sv .svc{display:grid;gap:0 clamp(24px,4vw,56px);grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr))}\n.sv .svc>div{padding:22px 0 24px;border-top:1px solid rgba(11,31,58,.14);display:flex;flex-direction:column;gap:8px}\n.sv .svc-m{display:none;border-bottom:1px solid rgba(11,31,58,.14)}\n.sv .svc-m details{border-top:1px solid rgba(11,31,58,.14)}\n.sv .svc-m summary{display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:54px;padding:6px 0;font-family:'Cormorant Garamond',serif;font-size:21px;line-height:1.2}\n.sv .svc-m summary:after{content:'+';font-family:Jost,sans-serif;font-weight:300;font-size:22px;color:#7A5C2B;flex:0 0 auto;transition:transform .2s}\n.sv .svc-m details[open] summary:after{transform:rotate(45deg)}\n.sv .svc-m .svc-b{display:flex;flex-direction:column;gap:6px;padding:0 0 16px}\n@media (max-width:760px){.sv .svc{display:none}.sv .svc-m{display:block}.sv .svc-i{display:none}}\n.sv .split{display:grid;gap:clamp(24px,4vw,64px);align-items:center;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))}\n.sv .split img{display:block;width:100%;aspect-ratio:4/5;object-fit:cover;border-radius:2px}\n\n.sv .dcards{display:grid;gap:clamp(16px,2vw,24px);grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr))}\n.sv .dcard{display:flex;flex-direction:column;background:#FFFFFF;border-radius:2px;overflow:hidden;text-decoration:none;color:#0B1F3A}\n.sv .dcard img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover}\n.sv .dcard .ph{aspect-ratio:4/3;background:#0B1F3A;display:flex;align-items:flex-end;padding:22px}\n.sv .dcard .bd{display:flex;flex-direction:column;gap:8px;padding:20px 22px 24px;flex:1}\n.sv .gchip{height:36px;padding:0 16px;border:1px solid rgba(201,168,103,.6);border-radius:18px;font-family:Jost,sans-serif;font-size:13px;cursor:pointer;white-space:nowrap}.sv .gchip:focus-visible,.sv .gcard:focus-visible,.sv .garrow:focus-visible{outline:2px solid #C9A867;outline-offset:2px}.sv .gtrack{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;scrollbar-width:none;padding:2px}.sv .gtrack::-webkit-scrollbar{display:none}.sv .gcard{flex:0 0 clamp(190px,22vw,230px);scroll-snap-align:start;display:flex;flex-direction:column;text-align:left;padding:0;border:1px solid rgba(201,168,103,.25);border-radius:4px;background:rgba(246,241,231,.03);overflow:hidden;cursor:pointer;font-family:inherit;color:inherit;transition:border-color .2s}.sv .gcard:hover{border-color:#C9A867}.sv .gimg{position:relative;display:block;aspect-ratio:4/3;overflow:hidden;background:#050E1F}.sv .gimg img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .6s}.sv .gcard:hover .gimg img{transform:scale(1.04)}.sv .gtag{position:absolute;left:8px;top:8px;padding:4px 8px;background:rgba(5,14,31,.78);color:#C9A867;font-size:9px;letter-spacing:.16em;text-transform:uppercase;border-radius:2px}.sv .gtxt{display:flex;flex-direction:column;gap:5px;padding:12px 14px 14px}.sv .garrow{position:absolute;top:35%;width:40px;height:40px;border-radius:20px;border:1px solid rgba(201,168,103,.6);background:rgba(5,14,31,.9);color:#F6F1E7;font-size:20px;line-height:1;cursor:pointer}.sv .gsheet{position:relative;width:100%;max-width:600px;max-height:92vh;overflow-y:auto;background:#F6F1E7;border-radius:6px;box-shadow:0 30px 80px rgba(0,0,0,.45)}@media (max-width:640px){.sv .garrow{display:none}}@media (prefers-reduced-motion: reduce){.sv .gimg img{transition:none}.sv .gtrack{scroll-behavior:auto}}\n#fcp-home .sv *,#fcp-home .sv *:before,#fcp-home .sv *:after{box-sizing:border-box}\n#fcp-home .sv{position:relative}\n#fcp-home .sv h1,#fcp-home .sv h2,#fcp-home .sv h3,#fcp-home .sv h4{color:inherit}\n#fcp-home .sv header nav a{white-space:nowrap}",tpl:"\n<div class=\"sv\" style=\"min-height: 100%; position: relative\">\n\n\n<header style=\"position: absolute; top: 0; left: 0; right: 0; z-index: 5; color: #F6F1E7\">\n<div class=\"wrap\" style=\"display: flex; align-items: center; justify-content: space-between; gap: 20px; height: clamp(84px,9vw,112px)\">\n<a href=\"{{homeUrl}}\" aria-label=\"Accueil\"><img decoding=\"async\" src=\"https://www.frenchclassprestige.com/wp-content/uploads/2026/11/fcp-logo-header.png\" alt=\"French Class Prestige \u00b7 Transport &amp; Conciergerie\" style=\"display: block; height: clamp(54px,5.4vw,74px); width: auto\"></a>\n<nav class=\"desk\" aria-label=\"Navigation principale\" style=\"gap: 30px; align-items: center; font-size: 12px; letter-spacing: .16em; text-transform: uppercase\"><sc-for list=\"{{nav}}\" as=\"n\" hint-placeholder-count=\"6\"><a href=\"{{n.h}}\" style=\"color: inherit; text-decoration: none\">{{n.l}}</a></sc-for></nav>\n<div class=\"desk\" style=\"gap: 12px; align-items: center\"><button type=\"button\" onClick=\"{{bookTop}}\" class=\"btn\">{{topCta}}</button></div>\n<button type=\"button\" class=\"mob\" aria-label=\"Menu\" data-fcp-menu=\"1\" style=\"width: 46px; height: 46px; border-radius: 50%; border: 1px solid rgba(246,241,231,.4); background: transparent; color: #F6F1E7; align-items: center; justify-content: center\"><svg width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.5\"><path d=\"M4 7h16M4 12h16M4 17h10\"/></svg></button>\n</div>\n</header>\n\n<section aria-labelledby=\"h1\" style=\"position: relative; min-height: clamp(560px,80vh,760px); color: #F6F1E7; display: flex; align-items: flex-end; overflow: hidden\"><img fetchpriority=\"high\" src=\"https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-martinique.jpg\" alt=\"Une plage de Sainte-Marie en Martinique au coucher du soleil\" style=\"position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover\"><div style=\"position: absolute; inset: 0; background: linear-gradient(180deg, rgba(5,14,31,.55) 0%, rgba(5,14,31,.15) 35%, rgba(5,14,31,.85) 80%, #050E1F 100%)\"></div><div class=\"wrap\" style=\"position: relative; padding-top: 140px; padding-bottom: clamp(28px,5vw,64px); display: flex; flex-direction: column; gap: 18px; max-width: 1200px\"><nav aria-label=\"Fil d\u2019Ariane\" style=\"font-size: 12px; color: rgba(246,241,231,.7)\"><a href=\"{{homeUrl}}\" style=\"color: inherit; text-decoration: none\">Accueil</a> \u00b7 <span style=\"color: #C9A867\">la Martinique et la Guadeloupe</span></nav><span class=\"eb\" style=\"color: #C9A867\">Destinations \u00b7 Antilles fran\u00e7aises</span><h1 id=\"h1\" class=\"serif\" style=\"margin: 0; max-width: 760px; font-size: clamp(40px,5.6vw,72px); line-height: 1.02\">Martinique et Guadeloupe,<br><em style=\"color: #C9A867\">arriv\u00e9es en douceur.</em></h1><p style=\"margin: 0; max-width: 620px; font-size: clamp(16px,1.4vw,18px); font-weight: 300; line-height: 1.6; color: rgba(246,241,231,.88)\">Arriv\u00e9es, tables et excursions en Martinique et en Guadeloupe, organis\u00e9es avant votre d\u00e9part, avec un seul interlocuteur.</p><div style=\"display: flex; flex-wrap: wrap; gap: 8px 18px; font-size: 13px; color: rgba(246,241,231,.85)\"><sc-for list=\"{{proofs}}\" as=\"p\" hint-placeholder-count=\"4\"><span style=\"display: inline-flex; gap: 8px; align-items: center\"><span style=\"color: #C9A867\">\u2726</span>{{p}}</span></sc-for></div></div></section><section aria-labelledby=\"h-svc\" style=\"padding: clamp(48px,7vw,96px) 0\"><div class=\"wrap\" style=\"display: flex; flex-direction: column; gap: clamp(26px,3.5vw,44px)\"><div style=\"display: flex; flex-direction: column; gap: 12px; max-width: 760px\"><span class=\"eb\" style=\"color: #7A5C2B\">Ce que la Maison organise</span><h2 id=\"h-svc\" class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4vw,52px); line-height: 1.05\">Votre s\u00e9jour,<br><em style=\"color: #7A5C2B\">pris en charge.</em></h2><p class=\"svc-i\" style=\"margin: 0; font-size: 16px; font-weight: 300; line-height: 1.7; color: rgba(11,31,58,.78)\">Chaque destination est pr\u00e9par\u00e9e avec des partenaires que la Maison s\u00e9lectionne. Vous ne traitez qu\u2019avec nous.</p></div><div class=\"svc\"><sc-for list=\"{{svc}}\" as=\"x\" hint-placeholder-count=\"6\"><div><h3 class=\"serif\" style=\"margin: 0; font-size: 26px; font-weight: 400; line-height: 1.15\">{{x.t}}</h3><p style=\"margin: 0; font-size: 15px; font-weight: 300; line-height: 1.65; color: rgba(11,31,58,.78)\">{{x.d}}</p><sc-if value=\"{{x.href}}\" hint-placeholder-val=\"{{false}}\"><a href=\"{{x.href}}\" style=\"align-self: flex-start; margin-top: 4px; color: #7A5C2B; font-size: 13px; letter-spacing: .5px; text-decoration: none; border-bottom: 1px solid rgba(122,92,43,.4); padding-bottom: 2px\">{{x.link}}</a></sc-if></div></sc-for></div><div class=\"svc-m\"><sc-for list=\"{{svc}}\" as=\"x\" hint-placeholder-count=\"6\"><details><summary>{{x.t}}</summary><div class=\"svc-b\"><p style=\"margin: 0; font-size: 15px; font-weight: 300; line-height: 1.6; color: rgba(11,31,58,.78)\">{{x.d}}</p><sc-if value=\"{{x.href}}\" hint-placeholder-val=\"{{false}}\"><a href=\"{{x.href}}\" style=\"align-self: flex-start; color: #7A5C2B; font-size: 13px; letter-spacing: .5px; text-decoration: none; border-bottom: 1px solid rgba(122,92,43,.4); padding-bottom: 2px\">{{x.link}}</a></sc-if></div></details></sc-for></div></div></section><section aria-labelledby=\"h-guide\" style=\"background: #0B1F3A; color: #F6F1E7; padding: clamp(44px,6vw,72px) 0\"><div class=\"wrap\" style=\"display: flex; flex-direction: column; gap: 22px\"><div style=\"display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px\"><div style=\"display: flex; flex-direction: column; gap: 8px\"><span class=\"eb\" style=\"color: #C9A867\">O\u00f9 allons-nous ?</span><h2 id=\"h-guide\" class=\"serif\" style=\"margin: 0; font-size: clamp(28px,3.2vw,40px); line-height: 1.05\">Nos adresses <em style=\"color: #C9A867\">aux Antilles</em></h2></div><div role=\"tablist\" aria-label=\"Filtrer le guide\" style=\"display: flex; flex-wrap: wrap; gap: 6px\"><sc-for list=\"{{gChips}}\" as=\"c\" hint-placeholder-count=\"5\"><button type=\"button\" role=\"tab\" aria-selected=\"{{c.sel}}\" onClick=\"{{c.pick}}\" class=\"gchip\" style=\"background: {{c.bg}}; color: {{c.fg}}\">{{c.label}}</button></sc-for></div></div><div style=\"position: relative\"><div class=\"gtrack\" id=\"gtrack\"><sc-for list=\"{{gItems}}\" as=\"g\" hint-placeholder-count=\"6\"><button type=\"button\" class=\"gcard\" onClick=\"{{g.open}}\" aria-label=\"{{g.n}} : ouvrir la fiche\"><span class=\"gimg\"><img decoding=\"async\" src=\"{{g.img}}\" alt=\"\" loading=\"lazy\"><span class=\"gtag\">{{g.cat}}</span></span><span class=\"gtxt\"><span class=\"serif\" style=\"font-size: 19px; line-height: 1.15; color: #F6F1E7\">{{g.n}}</span><span style=\"font-size: 10px; letter-spacing: .14em; text-transform: uppercase; color: #C9A867\">{{g.p}}</span></span></button></sc-for></div><button type=\"button\" class=\"garrow\" onClick=\"{{gLeft}}\" aria-label=\"D\u00e9filer vers la gauche\" style=\"left: -8px\">\u2039</button><button type=\"button\" class=\"garrow\" onClick=\"{{gRight}}\" aria-label=\"D\u00e9filer vers la droite\" style=\"right: -8px\">\u203a</button></div><p style=\"margin: 0; font-size: 12px; font-weight: 300; color: rgba(246,241,231,.6)\">Touchez une adresse pour sa fiche. Suggestions de la Maison, r\u00e9servations selon disponibilit\u00e9. Photos d\u2019illustration, sauf mention.</p></div></section><sc-if value=\"{{gOpen}}\" hint-placeholder-val=\"{{false}}\"><div role=\"dialog\" aria-modal=\"true\" aria-label=\"{{gSel.n}}\" style=\"position: fixed; inset: 0; z-index: 90; background: rgba(5,14,31,.72); display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box\"><button type=\"button\" onClick=\"{{gClose}}\" aria-label=\"Fermer\" style=\"position: absolute; inset: 0; background: transparent; border: 0; cursor: pointer\"></button><div class=\"gsheet\"><div style=\"position: relative; aspect-ratio: 16/9; background: #050E1F\"><img decoding=\"async\" src=\"{{gSel.img}}\" alt=\"\" style=\"position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover\"><button type=\"button\" onClick=\"{{gClose}}\" aria-label=\"Fermer\" style=\"position: absolute; top: 12px; right: 12px; width: 44px; height: 44px; border-radius: 22px; border: 0; background: rgba(5,14,31,.7); color: #F6F1E7; font-size: 20px; cursor: pointer\">\u00d7</button></div><sc-if value=\"{{gSel.credit}}\" hint-placeholder-val=\"{{false}}\"><span style=\"display: block; padding: 6px 12px 0; font-size: 10px; color: rgba(11,31,58,.55)\">{{gSel.credit}}</span></sc-if><div style=\"padding: clamp(22px,3vw,34px); display: flex; flex-direction: column; gap: 12px\"><span style=\"font-size: 11px; letter-spacing: .18em; text-transform: uppercase; color: #7A5C2B\">{{gSel.cat}} \u00b7 {{gSel.p}}</span><h3 class=\"serif\" style=\"margin: 0; font-size: clamp(28px,3.4vw,40px); line-height: 1.05; color: #0B1F3A\">{{gSel.n}}</h3><p style=\"margin: 0; font-size: 16px; font-weight: 300; line-height: 1.6; color: rgba(11,31,58,.85)\">{{gSel.d}}</p><div style=\"display: flex; gap: 12px; padding: 14px 16px; background: #F4EEE2; border-left: 2px solid #C6A15B\"><span style=\"font-size: 13px; line-height: 1.55; color: #0B1F3A\"><strong style=\"font-weight: 500\">Le conseil de la Maison \u00b7 </strong>{{gSel.tip}}</span></div><div style=\"display: flex; flex-wrap: wrap; gap: 10px; margin-top: 6px\"><a href=\"{{gSel.wa}}\" target=\"_blank\" rel=\"noopener\" class=\"btn\" style=\"text-decoration: none\">Je veux y aller</a><a href=\"{{gSel.map}}\" target=\"_blank\" rel=\"noopener\" class=\"btn ghost\" style=\"text-decoration: none; color: #0B1F3A; border-color: rgba(11,31,58,.35)\">Voir sur la carte</a></div></div></div></div></sc-if><section aria-labelledby=\"h-eng\" style=\"padding: clamp(48px,7vw,96px) 0; background: #FFFFFF\"><div class=\"wrap split\"><img decoding=\"async\" src=\"https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-chauffeur-portiere.jpg\" alt=\"Un chauffeur ouvre la porti\u00e8re \u00e0 sa cliente\" loading=\"lazy\"><div style=\"display: flex; flex-direction: column; gap: 16px; max-width: 560px\"><span class=\"eb\" style=\"color: #7A5C2B\">Pourquoi passer par la Maison</span><h2 id=\"h-eng\" class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4vw,50px); line-height: 1.05\">Un seul interlocuteur,<br><em style=\"color: #7A5C2B\">o\u00f9 que vous soyez.</em></h2><sc-for list=\"{{eng}}\" as=\"e\" hint-placeholder-count=\"4\"><div style=\"display: flex; gap: 14px; padding-top: 14px; border-top: 1px solid rgba(11,31,58,.1)\"><span style=\"color: #C9A867; flex: 0 0 auto\">\u2726</span><span style=\"display: flex; flex-direction: column; gap: 4px\"><strong style=\"font-weight: 500; font-size: 15px\">{{e.t}}</strong><span style=\"font-size: 14px; font-weight: 300; line-height: 1.6; color: rgba(11,31,58,.75)\">{{e.d}}</span></span></div></sc-for></div></div></section><section aria-labelledby=\"h-arr\" style=\"background: #050E1F; color: #F6F1E7; padding: clamp(56px,8vw,110px) 0\">\n<div class=\"wrap\" style=\"display: flex; flex-direction: column; gap: clamp(28px,4vw,48px)\">\n<div style=\"display: flex; flex-direction: column; gap: 12px; max-width: 720px\"><span class=\"eb\" style=\"color: #C9A867\">Comment \u00e7a se passe</span><h2 id=\"h-arr\" class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4vw,52px); line-height: 1.05\">De votre demande<br><em style=\"color: #C9A867\">\u00e0 votre arriv\u00e9e.</em></h2></div>\n<ol class=\"rail\" style=\"list-style: none; margin: 0; padding: 0\"><sc-for list=\"{{steps}}\" as=\"s\" hint-placeholder-count=\"4\"><li style=\"display: flex; flex-direction: column; gap: 12px; padding: 24px 22px; border: 1px solid rgba(201,168,103,.28); border-radius: 4px; background: rgba(246,241,231,.03)\"><span class=\"serif\" style=\"font-size: 40px; line-height: 1; color: #C9A867\">{{s.n}}</span><span style=\"font-size: 17px\">{{s.t}}</span><span style=\"font-size: 14px; font-weight: 300; line-height: 1.6; color: rgba(246,241,231,.78)\">{{s.d}}</span></li></sc-for></ol>\n</div>\n</section><section aria-labelledby=\"h-faq\" style=\"background: #FFFFFF; padding: clamp(56px,8vw,110px) 0\">\n<div class=\"wrap\" style=\"display: flex; flex-wrap: wrap; gap: clamp(24px,5vw,80px)\">\n<div style=\"flex: 1 1 300px; display: flex; flex-direction: column; gap: 12px\"><span class=\"eb\" style=\"color: #7A5C2B\">Questions fr\u00e9quentes</span><h2 id=\"h-faq\" class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4vw,52px); line-height: 1.05\">Tout savoir sur les Antilles.</h2></div>\n<div style=\"flex: 2 1 480px; display: flex; flex-direction: column\"><sc-for list=\"{{faq}}\" as=\"f\" hint-placeholder-count=\"5\"><details style=\"border-top: 1px solid rgba(11,31,58,.12); padding: 18px 0\"><summary style=\"display: flex; justify-content: space-between; gap: 16px; font-size: 17px\"><span>{{f.q}}</span><span style=\"color: #7A5C2B\">+</span></summary><p style=\"margin: 12px 0 0; font-size: 15px; font-weight: 300; line-height: 1.65; color: rgba(11,31,58,.78)\">{{f.a}}</p></details></sc-for></div>\n</div>\n</section><section style=\"position: relative; color: #F6F1E7; overflow: hidden\">\n<img decoding=\"async\" src=\"https://cdn.jsdelivr.net/gh/LUD973/horizon@2f423eab6aa645b9bfe0c5cd3bfda661927ae074/site/home-v3/img/cta.webp\" alt=\"\" style=\"position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover\">\n<div style=\"position: absolute; inset: 0; background: rgba(5,14,31,.72)\"></div>\n<div class=\"wrap\" style=\"position: relative; padding-top: clamp(64px,9vw,120px); padding-bottom: clamp(64px,9vw,120px); display: flex; flex-direction: column; align-items: center; text-align: center; gap: 18px\"><span class=\"eb\" style=\"color: #C9A867\">French Class Prestige</span><p class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4.4vw,56px); line-height: 1.05\">O\u00f9 vous emm\u00e8ne<br><em style=\"color: #C9A867\">votre prochain voyage ?</em></p><div style=\"display: flex; flex-wrap: wrap; gap: 12px; justify-content: center\"><button type=\"button\" onClick=\"{{bookTop}}\" class=\"btn\">Organiser mon s\u00e9jour</button><a href=\"{{waUrl}}\" target=\"_blank\" rel=\"noopener\" class=\"btn ghost\" style=\"color: #F6F1E7\">\u00c9crire sur WhatsApp</a></div></div>\n</section><footer style=\"background: #050E1F; color: rgba(246,241,231,.75); padding: 40px 0 120px; font-size: 13px\"><div class=\"wrap\" style=\"display: flex; flex-wrap: wrap; gap: 16px 40px; justify-content: space-between\"><span>French Class Prestige \u00b7 60 rue Fran\u00e7ois 1er, 75008 Paris</span><span><a href=\"/mentions-legales/\" style=\"color: inherit\">Mentions l\u00e9gales</a> \u00b7 <a href=\"/conditions-de-reservation/\" style=\"color: inherit\">Conditions</a> \u00b7 <a href=\"/politique-de-confidentialite/\" style=\"color: inherit\">Confidentialit\u00e9</a></span></div></footer>\n\n<div class=\"mob\" style=\"position: fixed; left: 12px; right: 12px; bottom: 12px; z-index: 8; gap: 10px; padding: 8px; border-radius: 999px; background: rgba(5,14,31,.92); box-shadow: 0 12px 30px rgba(5,14,31,.35)\"><button type=\"button\" onClick=\"{{bookTop}}\" class=\"btn\" style=\"flex: 1; border-radius: 999px; height: 48px\">{{mobCta}}</button><a href=\"https://wa.me/33656898611\" target=\"_blank\" rel=\"noopener\" aria-label=\"WhatsApp\" style=\"width: 48px; height: 48px; border-radius: 50%; border: 1px solid rgba(201,168,103,.5); display: flex; align-items: center; justify-content: center; color: #C9A867\"><svg width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.5\"><path d=\"M20 11.6a8.4 8.4 0 0 1-12.4 7.4L4 20l1.1-3.5A8.4 8.4 0 1 1 20 11.6z\"/></svg></a></div>\n</div>\n",C:function(DCLogic,FCPV,FCP_API){
class Component extends DCLogic {
  constructor(p) { super(p); this.state = {}; }
  renderVals() {
    const home = (typeof window !== 'undefined' && window.FCP_HOME_URL) || '/';
    const proj = () => { if (typeof FCP_API !== 'undefined' && FCP_API && FCP_API.goProject) FCP_API.goProject('private'); };
    return {
      nav: [{ l: "Corporate", h: "/corporate/" }, { l: "Private", h: "/private/" }, { l: "Partner Hub", h: "/partenaires/" }, { l: "Destinations", h: "/destinations/" }, { l: "Expériences", h: "/experiences/" }, { l: "La Maison", h: "/la-maison/" }],
      proofs: ["Un seul interlocuteur", "Partenaires choisis", "Programme sur mesure", "Discrétion"],
      svc: [{"t": "Accueil à l’aéroport", "d": "À Fort-de-France ou à Pointe-à-Pitre, votre chauffeur vous attend à votre arrivée.", "href": false, "link": ""}, {"t": "Chauffeur à disposition", "d": "Pour vos sorties, vos tables et vos déplacements sur l’île.", "href": false, "link": ""}, {"t": "Conciergerie", "d": "Tables, billets et demandes particulières : la Maison s’en occupe, avant et pendant votre séjour.", "href": "/conciergerie/", "link": "Découvrir la conciergerie"}, {"t": "Tables", "d": "Les bonnes adresses, réservées pour vous, et votre chauffeur pour vous y conduire.", "href": false, "link": ""}, {"t": "Mer et excursions", "d": "Sorties en mer, plages, distilleries : organisées avec des partenaires locaux.", "href": false, "link": ""}, {"t": "Familles et célébrations", "d": "Anniversaires, mariages, séjours en famille : chaque détail préparé.", "href": false, "link": ""}],
      ...(() => { const S = this.state; const D = [{"c": "voir", "cat": "À voir", "n": "Le jardin de Balata", "p": "Martinique", "d": "Jardin botanique sur les hauteurs de Fort-de-France.", "tip": "À une vingtaine de minutes de Fort-de-France, en matinée pour la lumière.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-6639890.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20jardin%20de%20Balata%2C%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20jardin%20de%20Balata%20%28Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "voir", "cat": "À voir", "n": "Saint-Pierre et la montagne Pelée", "p": "Martinique", "d": "L’ancienne capitale, au pied du volcan.", "tip": "Le musée et les ruines de Saint-Pierre, puis une vue sur la Pelée.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-5769696.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Saint-Pierre%20et%20la%20montagne%20Pel%C3%A9e%2C%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Saint-Pierre%20et%20la%20montagne%20Pel%C3%A9e%20%28Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "voir", "cat": "À voir", "n": "La plage des Salines", "p": "Sainte-Anne, Martinique", "d": "La plus célèbre plage de l’île.", "tip": "Tôt le matin, avant l’arrivée des familles.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-2918605.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20plage%20des%20Salines%2C%20Sainte-Anne%2C%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20plage%20des%20Salines%20%28Sainte-Anne%2C%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "voir", "cat": "À voir", "n": "Le Mémorial ACTe", "p": "Pointe-à-Pitre, Guadeloupe", "d": "Mémoire de la traite et de l’esclavage.", "tip": "Prévoyez deux bonnes heures pour la visite.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-38129343.jpg", "credit": "", "z": "Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20M%C3%A9morial%20ACTe%2C%20Pointe-%C3%A0-Pitre%2C%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20M%C3%A9morial%20ACTe%20%28Pointe-%C3%A0-Pitre%2C%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "voir", "cat": "À voir", "n": "Les chutes du Carbet", "p": "Basse-Terre, Guadeloupe", "d": "Au cœur du parc national.", "tip": "Une marche courte jusqu’à la deuxième chute, accessible à tous.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-2043242.jpg", "credit": "", "z": "Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Les%20chutes%20du%20Carbet%2C%20Basse-Terre%2C%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Les%20chutes%20du%20Carbet%20%28Basse-Terre%2C%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "voir", "cat": "À voir", "n": "Les Saintes et Marie-Galante", "p": "Guadeloupe", "d": "Les îles de l’archipel, à la journée.", "tip": "En bateau à la journée, au départ de la Basse-Terre ou de Pointe-à-Pitre.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-2120356.jpg", "credit": "", "z": "Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Les%20Saintes%20et%20Marie-Galante%2C%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Les%20Saintes%20et%20Marie-Galante%20%28Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "Le Zandoli", "p": "Les Trois-Îlets, Martinique", "d": "Table gastronomique du chef Luidgi Couteperoumal.", "tip": "Pour un dîner face à la baie de Fort-de-France.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-15986469.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20Zandoli%2C%20Les%20Trois-%C3%8Elets%2C%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20Zandoli%20%28Les%20Trois-%C3%8Elets%2C%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "Le Babaorum", "p": "Fort-de-France, Martinique", "d": "Une table gastronomique au menu de saison.", "tip": "Une table gastronomique en ville : réservation conseillée.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-17237180.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20Babaorum%2C%20Fort-de-France%2C%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20Babaorum%20%28Fort-de-France%2C%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "La Chaudière", "p": "Morne-Rouge, Martinique", "d": "Institution créole dans un jardin tropical.", "tip": "Une étape de déjeuner idéale sur la route du Nord.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-27556975.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20Chaudi%C3%A8re%2C%20Morne-Rouge%2C%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20Chaudi%C3%A8re%20%28Morne-Rouge%2C%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "Ô Z’Épices", "p": "Bouillante, Guadeloupe", "d": "La cuisine du chef Jimmy Bibrac.", "tip": "Cuisine créative autour des produits de la mer.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-13770174.jpg", "credit": "", "z": "Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=%C3%94%20Z%E2%80%99%C3%89pices%2C%20Bouillante%2C%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20%C3%94%20Z%E2%80%99%C3%89pices%20%28Bouillante%2C%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "La Table du Père Labat", "p": "Marie-Galante", "d": "L’une des tables réputées de l’archipel.", "tip": "À combiner avec une journée à Marie-Galante.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-33630389.jpg", "credit": "", "z": "Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20Table%20du%20P%C3%A8re%20Labat%2C%20Marie-Galante", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20Table%20du%20P%C3%A8re%20Labat%20%28Marie-Galante%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "vivre", "cat": "À vivre", "n": "La route des rhums", "p": "Martinique et Guadeloupe", "d": "Habitations et distilleries, dégustation comprise.", "tip": "Plusieurs habitations ouvertes à la visite : nous composons votre parcours et vous conduisons.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-20876379.jpg", "credit": "", "z": "Martinique et Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20route%20des%20rhums%2C%20Martinique%20et%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20route%20des%20rhums%20%28Martinique%20et%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "vivre", "cat": "À vivre", "n": "Les fonds blancs", "p": "Côte atlantique, Martinique", "d": "Bains d’eau claire au milieu de la baie.", "tip": "En bateau, à marée et météo favorables.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-33221925.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Les%20fonds%20blancs%2C%20C%C3%B4te%20atlantique%2C%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Les%20fonds%20blancs%20%28C%C3%B4te%20atlantique%2C%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "vivre", "cat": "À vivre", "n": "La réserve Cousteau", "p": "Bouillante, Guadeloupe", "d": "Plongée ou masque autour des îlets Pigeon.", "tip": "Masque, tuba ou plongée encadrée, au départ de la plage de Malendure.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-7973885.jpg", "credit": "", "z": "Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20r%C3%A9serve%20Cousteau%2C%20Bouillante%2C%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20r%C3%A9serve%20Cousteau%20%28Bouillante%2C%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "vivre", "cat": "À vivre", "n": "La Soufrière", "p": "Basse-Terre, Guadeloupe", "d": "Randonnée jusqu’au sommet du volcan.", "tip": "Départ tôt le matin, avec un guide, selon la météo du sommet.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-35335654.jpg", "credit": "", "z": "Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20Soufri%C3%A8re%2C%20Basse-Terre%2C%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20Soufri%C3%A8re%20%28Basse-Terre%2C%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "agenda", "cat": "Agenda", "n": "Le carnaval", "p": "Février · Martinique et Guadeloupe", "d": "Défilés, vidés et musique jusqu’au mercredi des Cendres.", "tip": "Les Jours gras sont le point d’orgue : nous vous indiquons les grands défilés.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-28184030.jpg", "credit": "", "z": "Martinique et Guadeloupe", "m": [1, 2], "map": "https://www.google.com/maps/search/?api=1&query=Le%20carnaval%2C%20F%C3%A9vrier%20%C2%B7%20Martinique%20et%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20carnaval%20%28F%C3%A9vrier%20%C2%B7%20Martinique%20et%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "agenda", "cat": "Agenda", "n": "Les fêtes de l’abolition", "p": "Mai · Martinique et Guadeloupe", "d": "Le 22 mai en Martinique, le 27 mai en Guadeloupe.", "tip": "Jours fériés locaux, avec de nombreuses manifestations culturelles.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-27871437.jpg", "credit": "", "z": "Martinique et Guadeloupe", "m": [5], "map": "https://www.google.com/maps/search/?api=1&query=Les%20f%C3%AAtes%20de%20l%E2%80%99abolition%2C%20Mai%20%C2%B7%20Martinique%20et%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Les%20f%C3%AAtes%20de%20l%E2%80%99abolition%20%28Mai%20%C2%B7%20Martinique%20et%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "agenda", "cat": "Agenda", "n": "Terre de Blues", "p": "Pentecôte · Marie-Galante", "d": "Le grand festival de musique de Marie-Galante.", "tip": "Traversées et hébergements partent vite : réservez tôt.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-13230484.jpg", "credit": "", "z": "Guadeloupe", "m": [5, 6], "map": "https://www.google.com/maps/search/?api=1&query=Terre%20de%20Blues%2C%20Pentec%C3%B4te%20%C2%B7%20Marie-Galante", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Terre%20de%20Blues%20%28Pentec%C3%B4te%20%C2%B7%20Marie-Galante%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "agenda", "cat": "Agenda", "n": "Le Tour des yoles rondes", "p": "Fin juillet · Martinique", "d": "Les voiles colorées des yoles, étape après étape autour de l’île.", "tip": "Suivez une étape depuis un bateau accompagnateur : une expérience rare.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-38507162.jpg", "credit": "", "z": "Martinique", "m": [7, 8], "map": "https://www.google.com/maps/search/?api=1&query=Le%20Tour%20des%20yoles%20rondes%2C%20Fin%20juillet%20%C2%B7%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20Tour%20des%20yoles%20rondes%20%28Fin%20juillet%20%C2%B7%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "fetes", "cat": "Fêtes de commune", "n": "Le Festival culturel de Fort-de-France", "p": "Juillet · Martinique", "d": "La capitale transformée en scène à ciel ouvert.", "tip": "Concerts et spectacles en soirée : votre chauffeur vous attend à la sortie.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-28945214.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20Festival%20culturel%20de%20Fort-de-France%2C%20Juillet%20%C2%B7%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20Festival%20culturel%20de%20Fort-de-France%20%28Juillet%20%C2%B7%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "fetes", "cat": "Fêtes de commune", "n": "La fête des Anses-d’Arlet", "p": "Juillet · Martinique", "d": "La fête patronale du village de pêcheurs, face à la mer.", "tip": "À combiner avec une journée de baignade sur la côte caraïbe.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-26241556.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20f%C3%AAte%20des%20Anses-d%E2%80%99Arlet%2C%20Juillet%20%C2%B7%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20f%C3%AAte%20des%20Anses-d%E2%80%99Arlet%20%28Juillet%20%C2%B7%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "fetes", "cat": "Fêtes de commune", "n": "La fête patronale de Sainte-Anne", "p": "Juillet · Martinique", "d": "La patronne de la ville fêtée le 26 juillet, animations le lendemain.", "tip": "L’une des fêtes les plus appréciées des Martiniquais : venez tôt.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-11887252.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20f%C3%AAte%20patronale%20de%20Sainte-Anne%2C%20Juillet%20%C2%B7%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20f%C3%AAte%20patronale%20de%20Sainte-Anne%20%28Juillet%20%C2%B7%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "fetes", "cat": "Fêtes de commune", "n": "La fête de Sainte-Marie", "p": "15 août · Martinique", "d": "La fête patronale et ses courses de chevaux sur la plage.", "tip": "Les courses sur la plage sont le moment fort : nous vous indiquons le meilleur emplacement.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-15848022.jpg", "credit": "", "z": "Martinique", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20f%C3%AAte%20de%20Sainte-Marie%2C%2015%20ao%C3%BBt%20%C2%B7%20Martinique", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20f%C3%AAte%20de%20Sainte-Marie%20%2815%20ao%C3%BBt%20%C2%B7%20Martinique%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "fetes", "cat": "Fêtes de commune", "n": "Le festival de gwo-ka", "p": "Juillet · Sainte-Anne, Guadeloupe", "d": "Le grand rendez-vous du tambour gwo-ka.", "tip": "Concerts en soirée sur la plage de Sainte-Anne.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-32524665.jpg", "credit": "", "z": "Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20festival%20de%20gwo-ka%2C%20Juillet%20%C2%B7%20Sainte-Anne%2C%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20festival%20de%20gwo-ka%20%28Juillet%20%C2%B7%20Sainte-Anne%2C%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "fetes", "cat": "Fêtes de commune", "n": "La Fête des Cuisinières", "p": "Août · Pointe-à-Pitre, Guadeloupe", "d": "Défilé en madras, messe et banquet, le samedi le plus proche du 10 août.", "tip": "Une tradition depuis 1916 : arrivez pour le défilé du matin.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-36343749.jpg", "credit": "", "z": "Guadeloupe", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20F%C3%AAte%20des%20Cuisini%C3%A8res%2C%20Ao%C3%BBt%20%C2%B7%20Pointe-%C3%A0-Pitre%2C%20Guadeloupe", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20F%C3%AAte%20des%20Cuisini%C3%A8res%20%28Ao%C3%BBt%20%C2%B7%20Pointe-%C3%A0-Pitre%2C%20Guadeloupe%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}];
        const gc = S.gc || 'all'; const C = [["all", "Tout"], ["voir", "À voir"], ["table", "À table"], ["vivre", "À vivre"], ["agenda", "Agenda"], ["fetes", "Fêtes de commune"]];
        const sc = (d) => () => { const t = typeof document !== 'undefined' && document.getElementById('gtrack'); if (t) t.scrollBy({ left: d * t.clientWidth * 0.8, behavior: 'smooth' }); };
        const list = D.map((x, i) => ({ x, i })).filter(o => gc === 'all' || o.x.c === gc).map(o => ({ ...o.x, open: () => this.setState({ gi: o.i }) }));
        return { gChips: C.map(c => ({ label: c[1], sel: gc === c[0] ? 'true' : 'false', bg: gc === c[0] ? '#C6A15B' : 'transparent', fg: gc === c[0] ? '#0B1F3A' : '#F6F1E7', pick: () => { this.setState({ gc: c[0] }); const t = typeof document !== 'undefined' && document.getElementById('gtrack'); if (t) t.scrollLeft = 0; } })),
          gItems: list, gLeft: sc(-1), gRight: sc(1), gOpen: S.gi != null, gSel: S.gi != null ? D[S.gi] : D[0], gClose: () => this.setState({ gi: null }) }; })(),
      eng: [{"t": "Une seule demande", "d": "Mobilité, réservations, expériences : tout passe par la Maison."}, {"t": "Des partenaires choisis", "d": "Chauffeurs, guides et hôtes sélectionnés au standard de la Maison."}, {"t": "Un carnet de séjour", "d": "Horaires, adresses et contacts réunis en un seul endroit."}, {"t": "La continuité", "d": "Vos préférences vous suivent, de Paris à votre destination."}],
      steps: [{"n": "01", "t": "Votre projet", "d": "Vos dates, vos lieux, vos envies : quelques lignes suffisent."}, {"n": "02", "t": "La proposition", "d": "La Maison vous adresse un programme et un tarif clair."}, {"n": "03", "t": "La confirmation", "d": "Chauffeurs, réservations et horaires sont confirmés avant votre départ."}, {"n": "04", "t": "Le séjour", "d": "Votre interlocuteur reste joignable du début à la fin."}],
      faq: [{"q": "Où intervenez-vous aux Antilles ?", "a": "En Martinique et en Guadeloupe. Pour les autres îles, demandez-nous."}, {"q": "Les prix sont-ils affichés ?", "a": "Non. Chaque séjour fait l’objet d’un tarif sur mesure, établi selon vos dates, vos trajets et vos réservations."}, {"q": "Qui s’occupe de vous sur place ?", "a": "Des partenaires locaux sélectionnés par la Maison. Vous ne traitez qu’avec la Maison, qui coordonne chaque prestation."}, {"q": "Combien de temps à l’avance réserver ?", "a": "Idéalement quelques semaines avant votre départ, surtout en haute saison. Pour un simple transfert, quelques jours suffisent souvent."}],
      waUrl: "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20organiser%20un%20s%C3%A9jour%20aux%20Antilles.",
      homeUrl: home, bookTop: proj, openBk: proj, topCta: "Organiser mon séjour", mobCta: "Organiser mon séjour"
    };
  }
}

return Component;}}};
var VALS = {}, TOKEN = null, MAP = { origin: 'qfrom', date: 'qdate', time: 'qtime' };
function FCPV(n) { var v = VALS[n]; return typeof v === 'string' ? v.trim() : v; }

function look(e, sc) { return e.trim().split('.').reduce(function (o, k) { return o == null ? undefined : o[k]; }, sc); }
function str(v) { return v == null || typeof v === 'function' ? '' : String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;'); }

function Instance(def, root) {
  var H = [], self = this, comp;
  function sub(s, sc) {
    s = s.replace(/ (on[A-Z]\w*)="\{\{([^}]+)\}\}"/g, function (_, ev, e) { var f = look(e, sc); if (typeof f !== 'function') return ''; H.push(f); return ' data-' + ev.slice(2).toLowerCase() + '="' + (H.length - 1) + '"'; });
    s = s.replace(/ ([\w-]+)="\{\{([^}]+)\}\}"/g, function (_, a, e) { var v = look(e, sc); if (v === false || v == null) return (a.indexOf('aria-') === 0 ? ' ' + a + '="false"' : ''); return ' ' + a + '="' + str(v) + '"'; });
    return s.replace(/\{\{([^}]+)\}\}/g, function (_, e) { return str(look(e, sc)); });
  }
  function render(s, sc) {
    var out = '';
    for (;;) {
      var i = s.search(/<sc-(for|if)\b/);
      if (i < 0) { out += sub(s, sc); break; }
      out += sub(s.slice(0, i), sc);
      var tag = s.slice(i + 1).match(/^sc-(for|if)/)[0], oe = s.indexOf('>', i), open = s.slice(i, oe + 1), d = 1;
      var re = new RegExp('<' + tag + '\\b|</' + tag + '>', 'g'), mm; re.lastIndex = oe + 1;
      while ((mm = re.exec(s))) { d += mm[0][1] === '/' ? -1 : 1; if (!d) break; }
      var inner = s.slice(oe + 1, mm.index); s = s.slice(mm.index + tag.length + 3);
      var val = look(open.match(/(?:list|value)="\{\{([^}]+)\}\}"/)[1], sc);
      if (tag === 'sc-if') { if (val) out += render(inner, sc); }
      else { var as = open.match(/as="(\w+)"/)[1]; (val || []).forEach(function (it) { var o = {}; for (var k in sc) o[k] = sc[k]; o[as] = it; out += render(inner, o); }); }
    }
    return out;
  }
  function capture() {
    root.querySelectorAll('[name]').forEach(function (el) { VALS[el.name] = el.type === 'checkbox' ? el.checked : el.value; });
  }
  function restore() {
    root.querySelectorAll('[name]').forEach(function (el) {
      var v = VALS[el.name];
      if ((v == null || v === '') && MAP[el.name] && VALS[MAP[el.name]]) v = VALS[el.name] = VALS[MAP[el.name]];
      if (v == null) return;
      if (el.type === 'checkbox') el.checked = !!v; else if (el.value !== v && el !== document.activeElement) el.value = v;
    });
    root.querySelectorAll('select[value]').forEach(function (el) { el.value = el.getAttribute('value'); });
  }
  function syncAttrs(x, y) {
    var i, a;
    for (i = x.attributes.length - 1; i >= 0; i--) { a = x.attributes[i].name; if (!y.hasAttribute(a)) x.removeAttribute(a); }
    for (i = 0; i < y.attributes.length; i++) { a = y.attributes[i]; if (x.getAttribute(a.name) !== a.value) x.setAttribute(a.name, a.value); }
  }
  function morphKids(a, b) {
    var bk = [].slice.call(b.childNodes), ak = [].slice.call(a.childNodes), i;
    for (i = 0; i < bk.length; i++) {
      var x = ak[i], y = bk[i];
      if (!x) { a.appendChild(y); continue; }
      if (x.nodeType !== y.nodeType || x.nodeName !== y.nodeName) { a.replaceChild(y, x); continue; }
      if (x.nodeType !== 1) { if (x.nodeValue !== y.nodeValue) x.nodeValue = y.nodeValue; continue; }
      syncAttrs(x, y);
      if (x.nodeName === 'TEXTAREA') continue;
      morphKids(x, y);
    }
    for (i = ak.length - 1; i >= bk.length; i--) a.removeChild(ak[i]);
  }
  function paint() {
    capture();
    H = [];
    var html = render(def.tpl, comp.renderVals());
    if (!root.firstChild) root.innerHTML = html;
    else { var tmp = document.createElement('div'); tmp.innerHTML = html; morphKids(root, tmp); }
    restore();
    [].forEach.call(root.querySelectorAll('button'), function (b) {
      var t = b.dataset.lang || b.textContent.trim();
      if (/^(FR|EN|PT|ES)$/.test(t)) {
        b.dataset.lang = t; b.setAttribute('translate', 'no'); b.classList.add('notranslate');
        if (t === 'PT' || t === 'ES') { b.hidden = true; b.style.display = 'none'; } // FR et EN seulement, jusqu'aux versions rédigées
      }
    });
  }
  var Base = function (p) { this.props = p || {}; this.state = {}; };
  Base.prototype.setState = function (p) { var n = typeof p === 'function' ? p(this.state) : p; for (var k in n) this.state[k] = n[k]; paint(); };
  var Cls = def.C(Base, FCPV, API);
  this.onClick = function (ev) {
    var lb = ev.target.closest('button');
    var lt = lb ? (lb.dataset.lang || lb.textContent.trim()) : '';
    if (lb && !lb.hasAttribute('data-click') && /^(FR|EN|PT|ES)$/.test(lt)) {
      [].forEach.call(lb.parentNode.querySelectorAll('button'), function (x) { x.setAttribute('aria-pressed', x === lb ? 'true' : 'false'); });
      fcpGoLang(lt.toLowerCase());
      return;
    }
    var t = ev.target.closest('[data-click]'); if (t && root.contains(t)) { if (t.tagName !== 'A' || t.getAttribute('href') === '#' || !t.getAttribute('href')) ev.preventDefault(); H[+t.dataset.click](ev); } };
  this.onChange = function (ev) { var nm = ev.target.name; if (nm) VALS[nm] = ev.target.type === 'checkbox' ? ev.target.checked : ev.target.value; var t = ev.target.closest('[data-change]'); if (t) H[+t.dataset.change](ev); if (nm === 'origin' || nm === 'destination' || nm === 'qfrom') setTimeout(function () { API.ensureCoords(comp, nm); API.detectRoute(comp); comp.setState({ addrT: Date.now() }); }, 0); if (nm === 'origin' || nm === 'destination' || nm === 'date' || nm === 'flight') API.scheduleFlightCheck(comp); };
  this.onInput = function (ev) { var ti = ev.target.closest && ev.target.closest('[data-input]'); if (ti && root.contains(ti)) H[+ti.dataset.input](ev); if (ev.target.name) { VALS[ev.target.name] = ev.target.value; if (ev.isTrusted) { VALS[ev.target.name + '_ll'] = null; VALS[ev.target.name + '_pc'] = null; } } if (ev.target.name === 'flight' || ev.target.name === 'ret_flight') { comp.setState({ flT: Date.now() }); if (ev.target.name === 'flight') API.scheduleFlightCheck(comp); } };
  this.onScroll = function (ev) { var t = ev.target; if (t && t.dataset && t.dataset.scroll) H[+t.dataset.scroll]({ currentTarget: t, target: t }); };
  root.addEventListener('click', this.onClick);
  root.addEventListener('change', this.onChange);
  root.addEventListener('input', this.onInput);
  root.addEventListener('scroll', this.onScroll, true);
  comp = new Cls({});
  this.comp = comp; kmComp = comp;
  paint();
  if (comp.componentDidMount) comp.componentDidMount();
  this.destroy = function () {
    capture();
    if (comp.componentWillUnmount) comp.componentWillUnmount();
    if (comp.tour) clearInterval(comp.tour);
    root.removeEventListener('click', self.onClick); root.removeEventListener('change', self.onChange);
    root.removeEventListener('input', self.onInput); root.removeEventListener('scroll', self.onScroll, true);
    comp.setState = function () {};
    root.innerHTML = '';
  };
}

/* ---------- Enquiry API (FCP Horizon Bridge) ---------- */
/* ---------- Langues : FR/EN = vraies pages ; PT/ES = traduction automatique (cookie googtrans) ---------- */
var FCP_PAIRS = {'/':'/en/','/chauffeur-aeroport-cdg/':'/en/paris-cdg-airport-chauffeur/','/chauffeur-aeroport-orly/':'/en/paris-orly-airport-chauffeur/','/chauffeur-aeroport-le-bourget/':'/en/paris-le-bourget-airport-chauffeur/','/chauffeur-aeroport-beauvais/':'/en/paris-beauvais-airport-chauffeur/','/experiences/':'/en/private-experiences/','/corporate/':'/en/corporate/','/private/':'/en/private/','/partenaires/':'/en/partners/','/la-maison/':'/en/la-maison/','/conciergerie/':'/en/concierge/','/destinations/':'/en/destinations/','/destinations/bresil/':'/en/destinations/brazil/','/destinations/guyane/':'/en/destinations/french-guiana/','/destinations/antilles/':'/en/destinations/french-west-indies/','/destinations/europe/':'/en/destinations/europe/','/city-tour-paris/':'/en/paris-city-tours/','/city-tour-paris/paris-highlights/':'/en/paris-highlights-tour/','/city-tour-paris/paris-by-night/':'/en/paris-by-night-tour/','/city-tour-paris/paris-en-profondeur/':'/en/paris-in-depth-tour/','/city-tour-paris/journee-a-paris/':'/en/paris-full-day-tour/','/city-tour-paris/paris-shopping/':'/en/paris-shopping-tour/','/excursions-depuis-paris/':'/en/day-trips-from-paris/','/excursions-depuis-paris/versailles/':'/en/versailles-tour-from-paris/','/excursions-depuis-paris/giverny/':'/en/giverny-tour-from-paris/','/excursions-depuis-paris/champagne/':'/en/champagne-tour-from-paris/','/excursions-depuis-paris/chateaux-de-la-loire/':'/en/loire-valley-tour-from-paris/','/excursions-depuis-paris/normandie-plages-du-debarquement/':'/en/normandy-d-day-tour-from-paris/','/excursions-depuis-paris/mont-saint-michel/':'/en/mont-saint-michel-tour-from-paris/','/corporate/salons/':'/en/paris-trade-shows/','/corporate/salons/vivatech/':'/en/paris-trade-shows/vivatech/','/corporate/salons/paris-fashion-week/':'/en/paris-trade-shows/paris-fashion-week/','/corporate/salons/maison-objet/':'/en/paris-trade-shows/maison-objet/','/corporate/salons/milipol/':'/en/paris-trade-shows/milipol/','/corporate/salons/paris-air-show/':'/en/paris-trade-shows/paris-air-show/','/corporate/salons/art-basel-paris/':'/en/paris-trade-shows/art-basel-paris/','/questions-frequentes/':'/en/faq/'};
function fcpGtLang() { var m = /(?:^|;\s*)googtrans=\/[a-z-]+\/([a-z-]+)/i.exec(document.cookie); return m ? m[1].toLowerCase() : ''; }
function fcpGtSet(v) {
  var h = location.hostname, b = h.replace(/^www\./, ''), exp = v ? '' : '; expires=Thu, 01 Jan 1970 00:00:00 GMT';
  ['', '; domain=' + h, '; domain=.' + h, '; domain=' + b, '; domain=.' + b].forEach(function (d) { document.cookie = 'googtrans=' + (v || '') + exp + '; path=/' + d; });
}
function fcpGoLang(lang) {
  var path = location.pathname, en = window.FCP_LANG === 'en', inv = {}, k;
  for (k in FCP_PAIRS) inv[FCP_PAIRS[k]] = k;
  var alt = function (l) { var x = document.querySelector('link[rel="alternate"][hreflang="' + l + '"]'); try { return x ? new URL(x.href, location.href).pathname : null; } catch (e) { return null; } };
  var frPath = en ? (inv[path] || alt('fr') || '/') : path, cur = fcpGtLang();
  var target;
  if (lang === 'en') { fcpGtSet(''); target = en ? path : (FCP_PAIRS[path] || alt('en') || '/en/'); }
  else if (lang === 'fr') { fcpGtSet(''); target = frPath; }
  else { fcpGtSet('/fr/' + lang); target = frPath; }
  if (target !== path) location.href = target;
  else if (cur !== (lang === 'fr' || lang === 'en' ? '' : lang)) location.reload();
}
window.FCP_LANGGO = fcpGoLang;
window.FCP_GTLANG = fcpGtLang;

var API_ROOT = '/wp-json/fcp/v1/';
/* Lancement en mode demande : paiement en ligne désactivé. Pour l’activer avec des clés Stripe live : FCP_PAY_ENABLED = true. */
var FCP_PAY_ENABLED = (function () { try { var q = location.search; if (/[?&]paytest=1\b/.test(q)) localStorage.setItem('fcpPayTest', '1'); if (/[?&]paytest=0\b/.test(q)) localStorage.removeItem('fcpPayTest'); return localStorage.getItem('fcpPayTest') === '1'; } catch (e) { return false; } })(); /* Test réservé : ?paytest=1 active le paiement sur cet appareil, ?paytest=0 le désactive. */
if (!FCP_PAY_ENABLED) window.FCP_PAY = 0;
function uuid() { return (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 'fcp-' + Date.now() + '-' + Math.random().toString(16).slice(2); }
function getToken() {
  return fetch(API_ROOT + 'form-token?_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) { TOKEN = j.token; return TOKEN; });
}
function today() { var d = new Date(); d.setMinutes(d.getMinutes() - d.getTimezoneOffset()); return d.toISOString().slice(0, 10); }
var API = {
  sendBooking: function (comp) {
    var S = comp.state;
    if (S.bkBusy) return;
    var r = comp.renderVals(), k = r.__bk || {}, err = [];
    var name = (FCPV('full_name') || '').split(/\s+/).filter(Boolean);
    if (name.length < 2) err.push('Indiquez votre prénom et votre nom.');
    var email = FCPV('email') || '';
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) err.push('Indiquez une adresse e-mail valide.');
    var phone = FCPV('phone') || '';
    if (phone.replace(/[^0-9]/g, '').length < 8) err.push('Indiquez un numéro de téléphone joignable.');
    var date = FCPV('date') || FCPV('qdate') || '';
    if (!date) err.push('Choisissez la date de prise en charge.');
    else if (date < today()) err.push('La date doit être aujourd’hui ou ultérieure.');
    if (!FCPV('consent')) err.push('Merci d’accepter le traitement de votre demande.');
    if (err.length) { comp.setState({ bkErr: err.join(' ') }); return; }
    var routeLabel = ((r.recap || [])[1] || {}).v || '';
    var origin = FCPV('origin') || FCPV('qfrom') || (k.isTransfer ? routeLabel : '');
    var dest = FCPV('destination') || (k.isTransfer ? routeLabel : S.bMode === 'tour' ? 'City tour · ' + API.offerLabel(S) : S.bMode === 'excursion' ? 'Excursion · ' + API.offerLabel(S) : 'Mise à disposition' + (S.bDur ? ' · ' + S.bDur : ''));
    if (!origin || origin.length < 2) { comp.setState({ bkErr: 'Indiquez le lieu de prise en charge.' }); return; }
    var pax = k.bigGroup ? k.gPax : ({ '1 – 3': 3, '4 – 7': 7 })[S.bPax] || 1;
    var lines = (r.recap || []).map(function (x) { return x.k + ' : ' + x.v; });
    lines.push('Total indicatif : ' + (r.totalLabel || 'Tarif sur mesure'));
    if (API.kmInfo()) lines.push('Distance estimée : ' + API.kmInfo() + ' (tarif au kilomètre)');
    if (!k.isTransfer) lines.push('Règle : ' + KM_PER_H + ' km inclus par heure, kilomètre supplémentaire au tarif de la gamme');
    var fl = API.flight(FCPV('flight'));
    if (fl.code) lines.push('Vol : ' + fl.code + (fl.al ? ' (' + fl.al + ')' : ' (compagnie non reconnue)') + ' · Suivi : ' + fl.url);
    var rf = API.flight(FCPV('ret_flight'));
    if (rf.code) lines.push('Vol retour : ' + rf.code + (rf.al ? ' (' + rf.al + ')' : '') + ' · Suivi : ' + rf.url);
    if (FCPV('pax_name')) lines.push('Passager : ' + FCPV('pax_name'));
    if (k.retM) lines.push('Retour : ' + [FCPV('ret_date'), FCPV('ret_time'), FCPV('ret_flight')].filter(Boolean).join(' · '));
    var payload = {
      _fcp_nonce: '', category: 'mobility', subcategory: k.isTransfer ? 'transfer' : ({ tour: 'city_tour', excursion: 'excursion' })[S.bMode] || 'hourly', locale: window.FCP_LANG === 'en' ? 'en' : 'fr', profile: 'individual',
      first_name: name[0], last_name: name.slice(1).join(' '), email: email, phone: phone,
      service_date: date, service_time: FCPV('time') || FCPV('qtime') || '', origin: origin.slice(0, 160), destination: dest.slice(0, 160),
      passengers: pax, luggage: (k.bagS || 0) + (k.bagC || 0), flight_number: (fl.code || FCPV('flight') || '').replace(' ', ''), train_number: '',
      range: k.tierEff || '', preferred_channel: 'whatsapp', message: lines.join('  •  ').slice(0, 1500),
      consent_processing: '1', consent_marketing: '', company_website: ''
    };
    var on = FCPV('origin') ? 'origin' : 'qfrom';
    if (FCP_PAY_ENABLED) payload.pricing = {
      mode: S.bMode || 'transfer', tier: S.bTier || 'e', pax: ({ '1 – 3': '1-3', '4 – 7': '4-7', '8 et +': '8+' })[S.bPax] || '1-3',
      bag_s: k.bagS || 0, bag_c: k.bagC || 0, ret: !!k.retM, greeter: !!S.greeter,
      dur: ({ 'À l’heure': 'hour', 'Demi-journée': 'half', 'Journée': 'day', 'Plusieurs jours': 'days' })[S.bDur] || '', mad_h: S.madH || 3, mad_d: S.madD || 2,
      tour: S.bTour || TOURS[0].k, exc: S.bExc || EXCS[0].k, guide: !!S.bGuide,
      origin_ll: VALS[on + '_ll'] || null, dest_ll: VALS.destination_ll || null, origin_pc: VALS[on + '_pc'] || null, dest_pc: VALS.destination_pc || null,
      expected_total: k.total || 0
    };
    payload.return_url = location.href.split('#')[0];
    var ft = flightTarget();
    if (ft && fl.code) { payload.flight_airport = ft.ap; payload.flight_dir = ft.dir; }
    comp.setState({ bkBusy: true, bkErr: '' });
    var key = S.bkKey || uuid(); comp.state.bkKey = key;
    checkFlight(null).then(function (c) {
      if (c && (c.status === 'mismatch' || c.status === 'not_found')) { var e = new Error(c.message); e.flight = true; throw e; }
      return getToken();
    }).then(function (t) {
      payload._fcp_nonce = t;
      return fetch(API_ROOT + 'enquiries', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': key }, body: JSON.stringify(payload) });
    }).then(function (res) { return res.json().then(function (j) { return { ok: res.ok, status: res.status, j: j }; }); })
      .then(function (o) {
        if (o.ok && o.j && o.j.success && o.j.checkout_url) {
          comp.state.bkKey = null;
          location.href = o.j.checkout_url;
        } else if (o.ok && o.j && o.j.success) {
          comp.setState({ bkBusy: false, bkKey: null, bStep: 'done', requested: true, payState: o.j.payment_error ? 'err' : null, bkRef: o.j.reference || null, bkWa: o.j.whatsapp_url || WA });
        } else if (o.status === 409 && o.j && o.j.code === 'price_changed') {
          comp.setState({ bkBusy: false, bkKey: null, bkErr: o.j.message });
        } else if (o.status === 422 && o.j && o.j.errors) {
          var m = []; for (var f in o.j.errors) m.push(o.j.errors[f]);
          comp.setState({ bkBusy: false, bkErr: m.join(' ') });
        } else {
          comp.setState({ bkBusy: false, bkErr: (o.j && o.j.message) || 'L’envoi n’a pas abouti. Réessayez, ou écrivez-nous sur WhatsApp.' });
        }
      }).catch(function (e) { comp.setState({ bkBusy: false, bkErr: e && e.flight ? e.message : 'Connexion interrompue. Réessayez, ou écrivez-nous sur WhatsApp.' }); });
  },
  waOpened: function (ref) {
    if (!ref) return;
    var send = function (t) { return fetch(API_ROOT + 'enquiries/' + encodeURIComponent(ref) + '/whatsapp-opened', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ _fcp_nonce: t }), keepalive: true }); };
    (TOKEN ? Promise.resolve(TOKEN) : getToken()).then(send).catch(function () {});
  },
  goProject: function (k) {
    location.href = (window.FCP_HOME_URL || '/') + '#projet?u=' + encodeURIComponent(k || 'private');
  },
  sendProject: function (comp) {
    var r = comp.renderVals(), pj = r.pj || {}, S = comp.state, out = ['Bonjour French Class Prestige,', ''];
    out.push((pj.title || 'Ma demande') + (pj.label ? ' · ' + pj.label : ''));
    if (S.pNeed) out.push((pj.needLabel || 'Besoin') + ' : ' + S.pNeed);
    (r.pFields || []).forEach(function (f) { var v = FCPV(f.name); if (v) out.push(f.label + ' : ' + v); });
    if (FCPV('pj_msg')) { out.push(''); out.push(FCPV('pj_msg')); }
    window.open(WA + '?text=' + encodeURIComponent(out.join('\n')), '_blank', 'noopener');
  }
};

/* ---------- Address suggestions (Géoplateforme IGN + lieux de la Maison) ---------- */
var GEO = 'https://data.geopf.fr/geocodage/';
var PLACES = [
  ['Aéroport Paris-Charles de Gaulle (CDG)', 'Roissy · terminaux 1, 2 et 3', 'cdg roissy charles de gaulle aeroport airport t1 t2 t3 2a 2b 2c 2d 2e 2f 2g'],
  ['Aéroport Paris-Orly (ORY)', 'Orly · terminaux 1 à 4', 'orly aeroport airport ory'],
  ['Aéroport Paris-Le Bourget (LBG)', 'Aviation d’affaires · Le Bourget', 'bourget aeroport aviation affaires jet prive lbg'],
  ['Aéroport Paris-Beauvais (BVA)', 'Beauvais-Tillé', 'beauvais aeroport bva tille'],
  ['Gare du Nord', 'Paris 10e · Eurostar, Thalys', 'gare du nord eurostar thalys'],
  ['Gare de Lyon', 'Paris 12e · TGV Sud-Est', 'gare de lyon tgv'],
  ['Gare Montparnasse', 'Paris 15e · TGV Atlantique', 'gare montparnasse tgv'],
  ['Gare de l’Est', 'Paris 10e · TGV Est', 'gare de l est tgv'],
  ['Gare Saint-Lazare', 'Paris 8e', 'gare saint lazare st'],
  ['Gare d’Austerlitz', 'Paris 13e', 'gare d austerlitz'],
  ['Gare de Marne-la-Vallée – Chessy', 'Disneyland Paris', 'marne la vallee chessy gare disney disneyland'],
  ['Disneyland Paris', 'Chessy · Parcs et hôtels', 'disneyland disney parc chessy'],
  ['Château de Versailles', 'Versailles', 'chateau de versailles palais'],
  ['Hôtel Plaza Athénée', '25 avenue Montaigne, Paris 8e', 'hotel plaza athenee palace montaigne'],
  ['Four Seasons Hotel George V', '31 avenue George V, Paris 8e', 'hotel four seasons george v palace'],
  ['Le Bristol Paris', '112 rue du Faubourg Saint-Honoré, Paris 8e', 'hotel le bristol palace faubourg saint honore'],
  ['Hôtel de Crillon', '10 place de la Concorde, Paris 8e', 'hotel crillon rosewood palace concorde'],
  ['Ritz Paris', '15 place Vendôme, Paris 1er', 'hotel ritz palace vendome'],
  ['Le Meurice', '228 rue de Rivoli, Paris 1er', 'hotel le meurice palace rivoli'],
  ['The Peninsula Paris', '19 avenue Kléber, Paris 16e', 'hotel peninsula palace kleber'],
  ['Shangri-La Paris', '10 avenue d’Iéna, Paris 16e', 'hotel shangri la palace iena'],
  ['Mandarin Oriental Paris', '251 rue Saint-Honoré, Paris 1er', 'hotel mandarin oriental palace saint honore'],
  ['Cheval Blanc Paris', '8 quai du Louvre, Paris 1er', 'hotel cheval blanc palace samaritaine louvre'],
  ['Le Royal Monceau', '37 avenue Hoche, Paris 8e', 'hotel royal monceau raffles hoche'],
  ['Park Hyatt Paris-Vendôme', '5 rue de la Paix, Paris 2e', 'hotel park hyatt vendome paix'],
  ['Hôtel Lutetia', '45 boulevard Raspail, Paris 6e', 'hotel lutetia raspail'],
  ['Hôtel Costes', '239 rue Saint-Honoré, Paris 1er', 'hotel costes saint honore'],
  ['Bulgari Hotel Paris', '30 avenue George V, Paris 8e', 'hotel bulgari bvlgari george v'],
  ['Prince de Galles', '33 avenue George V, Paris 8e', 'hotel prince de galles george v'],
  ['Hôtel Barrière Le Fouquet’s', '46 avenue George V, Paris 8e', 'hotel barriere fouquet fouquets george v'],
  ['La Réserve Paris', '42 avenue Gabriel, Paris 8e', 'hotel la reserve gabriel'],
  ['Hôtel Lancaster', '7 rue de Berri, Paris 8e', 'hotel lancaster berri'],
  ['Sofitel Paris Le Faubourg', '15 rue Boissy d’Anglas, Paris 8e', 'hotel sofitel faubourg boissy anglas'],
  ['Hôtel Napoléon', '40 avenue de Friedland, Paris 8e', 'hotel napoleon friedland'],
  ['Paris Marriott Champs-Élysées', '70 avenue des Champs-Élysées, Paris 8e', 'hotel marriott champs elysees'],
  ['Hôtel Raphael', '17 avenue Kléber, Paris 16e', 'hotel raphael kleber'],
  ['Saint James Paris', '5 place du Chancelier Adenauer, Paris 16e', 'hotel saint james st adenauer'],
  ['Hôtel Molitor', '13 rue Nungesser et Coli, Paris 16e', 'hotel molitor mgallery'],
  ['Hyatt Regency Paris Étoile', '3 place du Général Kœnig, Paris 17e', 'hotel hyatt regency etoile porte maillot koenig'],
  ['InterContinental Paris Le Grand', '2 rue Scribe, Paris 9e', 'hotel intercontinental le grand scribe opera'],
  ['Kimpton St Honoré Paris', '27 boulevard des Capucines, Paris 2e', 'hotel kimpton st saint honore capucines'],
  ['Hôtel Westminster', '13 rue de la Paix, Paris 2e', 'hotel westminster paix'],
  ['Le Burgundy Paris', '6 rue Duphot, Paris 1er', 'hotel le burgundy duphot'],
  ['Hôtel Regina Louvre', '2 place des Pyramides, Paris 1er', 'hotel regina louvre pyramides'],
  ['Hôtel du Louvre', 'Place André Malraux, Paris 1er', 'hotel du louvre malraux'],
  ['Madame Rêve', '48 rue du Louvre, Paris 1er', 'hotel madame reve louvre'],
  ['Le Pavillon de la Reine', '28 place des Vosges, Paris 3e', 'hotel pavillon de la reine vosges marais'],
  ['Pullman Paris Tour Eiffel', '18 avenue de Suffren, Paris 15e', 'hotel pullman tour eiffel suffren'],
  ['Waldorf Astoria Versailles – Trianon Palace', '1 boulevard de la Reine, Versailles', 'hotel waldorf astoria trianon palace versailles'],
  ['Airelles Château de Versailles', 'Le Grand Contrôle, Versailles', 'hotel airelles grand controle chateau versailles'],
  ['Palais des Congrès de Paris', 'Porte Maillot, Paris 17e', 'palais des congres porte maillot'],
  ['Paris Expo Porte de Versailles', 'Paris 15e', 'paris expo porte de versailles salon'],
  ['Paris Nord Villepinte', 'Villepinte · Parc des expositions', 'villepinte parc des expositions salon']
];
var PLACE_LL = {
  'Aéroport Paris-Charles de Gaulle (CDG)': [49.0097, 2.5479], 'Aéroport Paris-Orly (ORY)': [48.7262, 2.3652],
  'Aéroport Paris-Le Bourget (LBG)': [48.9694, 2.4414], 'Aéroport Paris-Beauvais (BVA)': [49.4544, 2.1128],
  'Gare du Nord': [48.8809, 2.3553], 'Gare de Lyon': [48.8443, 2.3744], 'Gare Montparnasse': [48.8412, 2.3203],
  'Gare de l’Est': [48.8768, 2.3592], 'Gare Saint-Lazare': [48.8763, 2.3254], 'Gare d’Austerlitz': [48.8423, 2.3655],
  'Gare de Marne-la-Vallée – Chessy': [48.8700, 2.7830], 'Disneyland Paris': [48.8722, 2.7758], 'Château de Versailles': [48.8049, 2.1204],
  'Waldorf Astoria Versailles – Trianon Palace': [48.8090, 2.1188], 'Airelles Château de Versailles': [48.8035, 2.1235],
  'Palais des Congrès de Paris': [48.8786, 2.2834], 'Paris Expo Porte de Versailles': [48.8320, 2.2875], 'Paris Nord Villepinte': [48.9705, 2.5150]
};
var AC_FIELDS = { origin: 1, destination: 1, qfrom: 1, addr: 1 };
var acBox = null, acInput = null, acItems = [], acSel = -1, acTimer = null, acSeq = 0;
function norm(t) { return String(t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); }
function acEnsure() {
  if (acBox) return acBox;
  acBox = document.createElement('div');
  acBox.id = 'fcp-ac';
  acBox.setAttribute('role', 'listbox');
  document.body.appendChild(acBox);
  acBox.addEventListener('pointerdown', function (e) { e.preventDefault(); });
  acBox.addEventListener('mousedown', function (e) { e.preventDefault(); });
  acBox.addEventListener('click', function (e) { var r = e.target.closest('[data-i]'); if (r) acPick(+r.getAttribute('data-i')); });
  return acBox;
}
function acHide() { if (acBox) { acBox.style.display = 'none'; acBox.innerHTML = ''; } acItems = []; acSel = -1; }
function acPlace() {
  if (!acBox || !acInput || acBox.style.display === 'none') return;
  if (!document.contains(acInput)) { acHide(); return; }
  var r = acInput.getBoundingClientRect(), vv = window.visualViewport, vh = vv ? vv.height + vv.offsetTop : window.innerHeight;
  if (r.bottom < 0 || r.top > vh) { acBox.style.visibility = 'hidden'; return; }
  acBox.style.visibility = 'visible';
  var w = Math.max(r.width, 280), left = Math.min(r.left, window.innerWidth - w - 8);
  var below = vh - r.bottom - 12, above = r.top - 12;
  acBox.style.left = Math.max(8, left) + 'px';
  acBox.style.width = Math.min(w, window.innerWidth - 16) + 'px';
  if (below >= 180 || below >= above) { acBox.style.top = (r.bottom + 6) + 'px'; acBox.style.bottom = 'auto'; acBox.style.maxHeight = Math.max(140, Math.min(360, below)) + 'px'; }
  else { acBox.style.top = 'auto'; acBox.style.bottom = (vh - r.top + 6) + 'px'; acBox.style.maxHeight = Math.min(360, above) + 'px'; }
}
function acRender(head) {
  var box = acEnsure();
  if (!acItems.length) { acHide(); return; }
  var h = '', lastG = null;
  acItems.forEach(function (it, i) {
    if (it.g !== lastG) { h += '<div class="g">' + it.g + '</div>'; lastG = it.g; }
    h += '<div class="o" role="option" data-i="' + i + '" aria-selected="' + (i === acSel) + '"><span class="ic">' + (it.ic || '') + '</span><span class="t"><b>' + str(it.t) + '</b><small>' + str(it.s || '') + '</small></span></div>';
  });
  box.innerHTML = h;
  box.style.display = 'block';
  acPlace();
}
var IC_PIN = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#B08D4F" stroke-width="1.5"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
var IC_STAR = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#B08D4F" stroke-width="1.5"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"/></svg>';
function acQuery(q) {
  var nq = norm(q), seq = ++acSeq, local = [];
  var words = nq.split(' ').filter(Boolean);
  PLACES.forEach(function (p) {
    var hay = norm(p[0] + ' ' + p[1] + ' ' + p[2]);
    if (!words.length || words.every(function (w) { return hay.indexOf(w) >= 0; })) local.push({ g: 'Lieux de la Maison', t: p[0], s: p[1], v: p[0] + (p[1] && p[1].indexOf('Paris') >= 0 && /\d/.test(p[1]) ? ' — ' + p[1] : ''), ic: IC_STAR, ll: PLACE_LL[p[0]] || (/Paris \d/.test(p[1]) ? [48.8566, 2.3522] : null) });
  });
  local = local.slice(0, words.length ? 4 : 6);
  acItems = local; acSel = -1; acRender();
  if (nq.length < 3) return;
  var places = [], addrs = [], done = 0;
  function merge() {
    if (seq !== acSeq || !acInput) return;
    var seen = {}, out = [];
    local.slice(0, 3).concat(places, addrs).forEach(function (it) { var k = norm(it.t); if (!seen[k]) { seen[k] = 1; out.push(it); } });
    acItems = out.slice(0, 9); acSel = -1; acRender();
  }
  // Hotels, restaurants, venues, landmarks — OpenStreetMap (Photon), worldwide, biased to Paris
  fetch('https://photon.komoot.io/api/?q=' + encodeURIComponent(q) + '&limit=6&lang=fr&lat=48.8566&lon=2.3522', { mode: 'cors' })
    .then(function (r) { return r.json(); })
    .then(function (j) {
      places = (j.features || []).filter(function (f) { var p = f.properties || {}; return p.name && p.osm_key !== 'highway' && p.osm_key !== 'place' && p.osm_key !== 'boundary'; }).slice(0, 4).map(function (f) {
        var p = f.properties || {};
        var street = [p.housenumber, p.street].filter(Boolean).join(' ');
        var city = [p.postcode, p.city || p.town || p.village || p.county].filter(Boolean).join(' ');
        var sub = [street, city, p.country && p.country !== 'France' ? p.country : ''].filter(Boolean).join(', ');
        var gc = (f.geometry || {}).coordinates; return { g: 'Hôtels et lieux', t: p.name, s: sub, v: p.name + (sub ? ' — ' + sub : ''), ic: IC_STAR, ll: gc ? [gc[1], gc[0]] : null, pc: p.postcode || null };
      });
      merge();
    }).catch(function () {});
  // Street addresses — Géoplateforme IGN (France)
  fetch(GEO + 'search?q=' + encodeURIComponent(q) + '&limit=5&autocomplete=1&lat=48.8566&lon=2.3522', { mode: 'cors' })
    .then(function (r) { return r.json(); })
    .then(function (j) {
      addrs = (j.features || []).map(function (f) {
        var p = f.properties || {};
        var t = p.name || p.label, s2 = [p.postcode, p.city].filter(Boolean).join(' ');
        if (p.type === 'municipality') s2 = p.context || s2;
        var gc = (f.geometry || {}).coordinates; return { g: 'Adresses', t: t, s: s2, v: p.label || t, ic: IC_PIN, ll: gc ? [gc[1], gc[0]] : null, pc: p.postcode || (p.citycode ? null : null) };
      });
      merge();
    }).catch(function () {});
}
function acPick(i) {
  var it = acItems[i]; if (!it || !acInput) return;
  acInput.value = it.v;
  VALS[acInput.name] = it.v;
  VALS[acInput.name + '_ll'] = it.ll || null;
  VALS[acInput.name + '_pc'] = it.pc || null;
  acInput.dispatchEvent(new Event('input', { bubbles: true }));
  acInput.dispatchEvent(new Event('change', { bubbles: true }));
  acHide();
  if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) acInput.blur();
}
function acInit() {
  var st = document.createElement('style');
  st.textContent = '#fcp-ac{position:fixed;z-index:100002;display:none;overflow-y:auto;-webkit-overflow-scrolling:touch;background:#FBF8F2;border:1px solid rgba(176,141,79,.35);border-radius:12px;box-shadow:0 18px 40px rgba(5,14,31,.28);font-family:Jost,system-ui,sans-serif;padding:6px 0;box-sizing:border-box}'
    + '#fcp-ac .g{font-size:10px;letter-spacing:2.2px;text-transform:uppercase;color:#B08D4F;padding:10px 16px 4px}'
    + '#fcp-ac .o{display:flex;align-items:flex-start;gap:12px;padding:10px 16px;cursor:pointer;color:#0B1F3A}'
    + '#fcp-ac .o[aria-selected=true],#fcp-ac .o:hover{background:rgba(198,161,91,.14)}'
    + '#fcp-ac .ic{flex:0 0 16px;padding-top:2px}#fcp-ac .t{display:flex;flex-direction:column;gap:2px;min-width:0}'
    + '#fcp-ac b{font-weight:400;font-size:15px;line-height:1.3}#fcp-ac small{font-size:12px;font-weight:300;color:rgba(11,31,58,.62);line-height:1.3}';
  document.head.appendChild(st);
  function field(t) { return t && t.name && AC_FIELDS[t.name] && t.closest && t.closest('#fcp-home') ? t : null; }
  document.addEventListener('focusin', function (e) {
    var t = field(e.target); if (!t) return;
    acInput = t; t.setAttribute('autocomplete', 'off');
    acQuery(t.value || '');
  });
  document.addEventListener('input', function (e) {
    var t = field(e.target); if (!t || !e.isTrusted) return;
    acInput = t; clearTimeout(acTimer);
    var v = t.value; acTimer = setTimeout(function () { acQuery(v); }, 180);
  });
  document.addEventListener('focusout', function (e) { if (field(e.target)) setTimeout(function () { if (document.activeElement !== acInput) acHide(); }, 120); });
  document.addEventListener('keydown', function (e) {
    if (!acInput || e.target !== acInput || !acItems.length) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); acSel = (acSel + (e.key === 'ArrowDown' ? 1 : -1) + acItems.length) % acItems.length; acRender(); }
    else if (e.key === 'Enter' && acSel >= 0) { e.preventDefault(); acPick(acSel); }
    else if (e.key === 'Escape') acHide();
  });
  window.addEventListener('scroll', acPlace, true);
  window.addEventListener('resize', acPlace);
  if (window.visualViewport) { window.visualViewport.addEventListener('resize', acPlace); window.visualViewport.addEventListener('scroll', acPlace); }
}

function setField(n, v) { VALS[n] = v; var el = document.querySelector('#fcp-home [name="' + n + '"]'); if (el) el.value = v; }
API.locate = function (comp) {
  if (!navigator.geolocation) { comp.setState({ loc: 'err' }); return; }
  comp.setState({ loc: 'busy' });
  navigator.geolocation.getCurrentPosition(function (pos) {
    var c = pos.coords;
    fetch(GEO + 'reverse?lon=' + c.longitude + '&lat=' + c.latitude + '&limit=1', { mode: 'cors' }).then(function (r) { return r.json(); }).then(function (j) {
      var p = ((j.features || [])[0] || {}).properties;
      if (!p) throw 0;
      setField('origin', p.label); VALS.origin_ll = [c.latitude, c.longitude];
      comp.setState({ loc: true, locShort: [p.postcode, p.city].filter(Boolean).join(' ') });
      API.detectRoute(comp);
    }).catch(function () {
      setField('origin', 'Position GPS : ' + c.latitude.toFixed(5) + ', ' + c.longitude.toFixed(5));
      comp.setState({ loc: true, locShort: '' });
    });
  }, function (e) {
    comp.setState({ loc: e && e.code === 1 ? 'denied' : 'err' });
    var el = document.querySelector('#fcp-home [name="origin"]'); if (el) { try { el.focus(); } catch (x) {} }
  }, { enableHighAccuracy: false, timeout: 15000, maximumAge: 300000 });
};

/* ---------- Flight check ---------- */
var AIRLINES = {AF:'Air France',KL:'KLM',LH:'Lufthansa',BA:'British Airways',U2:'easyJet',EC:'easyJet Europe',DS:'easyJet Suisse',FR:'Ryanair',VY:'Vueling',IB:'Iberia',UX:'Air Europa',AZ:'ITA Airways',LX:'Swiss',OS:'Austrian Airlines',SN:'Brussels Airlines',TP:'TAP Air Portugal',SK:'SAS',AY:'Finnair',EK:'Emirates',QR:'Qatar Airways',EY:'Etihad Airways',TK:'Turkish Airlines',PC:'Pegasus',XQ:'SunExpress',DL:'Delta Air Lines',AA:'American Airlines',UA:'United Airlines',AC:'Air Canada',TS:'Air Transat',WS:'WestJet',B6:'JetBlue',LA:'LATAM',AV:'Avianca',AM:'Aeroméxico',CM:'Copa Airlines',G3:'Gol',AD:'Azul',JL:'Japan Airlines',NH:'ANA',CX:'Cathay Pacific',SQ:'Singapore Airlines',KE:'Korean Air',OZ:'Asiana Airlines',CA:'Air China',MU:'China Eastern',CZ:'China Southern',HU:'Hainan Airlines',AI:'Air India','6E':'IndiGo',SV:'Saudia',MS:'EgyptAir',AT:'Royal Air Maroc','3O':'Air Arabia Maroc',TU:'Tunisair',BJ:'Nouvelair',AH:'Air Algérie',ET:'Ethiopian Airlines',KQ:'Kenya Airways',SA:'South African Airways',TO:'Transavia France',HV:'Transavia',DY:'Norwegian',D8:'Norwegian',W6:'Wizz Air',W4:'Wizz Air Malta',LO:'LOT Polish Airlines',A3:'Aegean Airlines',EI:'Aer Lingus',BT:'airBaltic',SS:'Corsair',TX:'Air Caraïbes',TN:'Air Tahiti Nui',UU:'Air Austral',BF:'French bee',XK:'Air Corsica',V7:'Volotea',QF:'Qantas',NZ:'Air New Zealand',VS:'Virgin Atlantic',LG:'Luxair',WY:'Oman Air',GF:'Gulf Air',KU:'Kuwait Airways',RJ:'Royal Jordanian',ME:'Middle East Airlines',LY:'El Al',VN:'Vietnam Airlines',TG:'Thai Airways',MH:'Malaysia Airlines',GA:'Garuda Indonesia',PR:'Philippine Airlines',OU:'Croatia Airlines',JU:'Air Serbia',RO:'Tarom',FB:'Bulgaria Air',DE:'Condor',EW:'Eurowings','4U':'Eurowings',KC:'Air Astana',HY:'Uzbekistan Airways',PS:'Ukraine International',J2:'Azerbaijan Airlines',ZI:'Aigle Azur',A5:'HOP!',YO:'Heli Air Monaco',BE:'Flybe',LS:'Jet2',MT:'Thomas Cook',BY:'TUI Airways',TB:'TUI fly',X3:'TUI fly',OR:'TUI fly Nederland',HF:'Air Côte d’Ivoire',KP:'ASKY',DT:'TAAG Angola',QC:'Camair-Co',SM:'Air Cairo',VT:'Air Tahiti',NF:'Air Vanuatu',SB:'Aircalin',OG:'Air Guilin',FI:'Icelandair',OK:'Czech Airlines',QS:'Smartwings',H4:'HiSky',FZ:'flydubai',G9:'Air Arabia',XY:'flynas',F3:'flyadeal',PK:'PIA',UL:'SriLankan Airlines',BG:'Biman',KM:'KM Malta Airlines',KX:'Cayman Airways',BW:'Caribbean Airlines',HA:'Hawaiian Airlines',AS:'Alaska Airlines',WN:'Southwest',NK:'Spirit',F9:'Frontier'};
var FLC = { key: '', status: '', message: '', leg: null }, flTimer = null;
var AP_IATA = { cdg: 'CDG', orly: 'ORY', lbg: 'LBG', bva: 'BVA' };
function flightTarget() {
  var ka = kindOf(FCPV('origin') || FCPV('qfrom') || ''), kb = kindOf(FCPV('destination') || '');
  if (AP_IATA[ka]) return { ap: AP_IATA[ka], dir: 'arr' };
  if (AP_IATA[kb]) return { ap: AP_IATA[kb], dir: 'dep' };
  return null;
}
function flightKey() {
  var f = String(FCPV('flight') || '').toUpperCase().replace(/[^A-Z0-9]/g, ''), d = FCPV('date') || FCPV('qdate') || '', t = flightTarget();
  if (!f || !d || !t || !/^([A-Z0-9]{2})(\d{1,4})[A-Z]?$/.test(f)) return null;
  return { k: f + '|' + d + '|' + t.ap + '|' + t.dir, f: f, d: d, ap: t.ap, dir: t.dir };
}
function checkFlight(comp) {
  var q = flightKey();
  if (!q) { FLC = { key: '', status: '' }; return Promise.resolve(FLC); }
  if (FLC.key === q.k && FLC.status && FLC.status !== 'pending') return Promise.resolve(FLC);
  FLC = { key: q.k, status: 'pending', message: '', leg: null };
  if (comp) comp.setState({ flT: Date.now() });
  return fetch(API_ROOT + 'flight-check?flight=' + encodeURIComponent(q.f) + '&date=' + q.d + '&airport=' + q.ap + '&dir=' + q.dir, { credentials: 'same-origin', cache: 'no-store' })
    .then(function (r) { return r.json(); })
    .then(function (j) {
      if (FLC.key !== q.k) return FLC;
      FLC = { key: q.k, status: j.status || 'unavailable', message: j.message || '', leg: j.leg || null, dir: q.dir };
      if (FLC.status === 'ok' && q.dir === 'arr' && FLC.leg && FLC.leg.arr_time && !FCPV('time')) setField('time', FLC.leg.arr_time);
      if (comp) comp.setState({ flT: Date.now() });
      return FLC;
    }).catch(function () { FLC = { key: q.k, status: 'unavailable', message: '' }; if (comp) comp.setState({ flT: Date.now() }); return FLC; });
}
API.scheduleFlightCheck = function (comp) { clearTimeout(flTimer); flTimer = setTimeout(function () { checkFlight(comp); }, 700); };
API.flight = function (v) {
  var t = String(v || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
  if (!t) return { show: false, hide: true };
  var m = t.match(/^([A-Z0-9]{2})(\d{1,4})[A-Z]?$/);
  if (!m || !/[A-Z]/.test(m[1])) {
    var tg = flightTarget();
    if (tg && tg.ap === 'LBG' && /^[A-Z0-9-]{4,8}$/.test(String(v).toUpperCase().replace(/\s+/g, ''))) return { show: true, hide: false, color: 'rgba(11,31,58,.65)', text: 'Vol privé · immatriculation ' + String(v).toUpperCase().trim(), url: '' };
    return { show: true, hide: false, color: '#9B2C2C', text: 'Format attendu : 2 caractères puis le numéro, par exemple AF 1234', url: '' };
  }
  var al = AIRLINES[m[1]], code = m[1] + ' ' + m[2];
  var url = 'https://www.google.com/search?q=' + encodeURIComponent('vol ' + m[1] + m[2]);
  var base = al ? { show: true, hide: false, color: '#2F5D3A', text: '✓ ' + al + ' · vol ' + code, url: url, al: al, code: code }
                : { show: true, hide: false, color: '#9B5B1E', text: 'Compagnie « ' + m[1] + ' » non reconnue · vérifiez le numéro', url: url, code: code };
  var q = flightKey();
  if (q && FLC.key === q.k) {
    if (FLC.status === 'pending') { base.text = (al ? al + ' · vol ' + code : 'Vol ' + code) + ' · vérification en cours…'; base.color = 'rgba(11,31,58,.6)'; }
    else if (FLC.status === 'ok' && FLC.leg) {
      var L = FLC.leg;
      base.text = '✓ ' + (L.airline || al || 'Vol') + ' · ' + code + ' · ' + L.from + ' → ' + L.to + (q.dir === 'arr' ? (L.arr_time ? ' · atterrissage ' + L.arr_time : '') : (L.dep_time ? ' · décollage ' + L.dep_time : ''));
      base.color = '#2F5D3A'; base.verified = true;
    } else if (FLC.status === 'mismatch' || FLC.status === 'not_found') { base.text = '✕ ' + FLC.message; base.color = '#9B2C2C'; base.blocked = true; }
  }
  return base;
};

/* ---------- Route detection from the two addresses ---------- */
function zoneOf(t) {
  var pc = String(t || '').match(/\b(\d{5})\b/), n = norm(t);
  if (pc) {
    var d = pc[1].slice(0, 2);
    if (d === '75') return 'paris';
    if (d === '92' || d === '93' || d === '94') return 'petite';
    if (d === '77' || d === '78' || d === '91' || d === '95') return 'grande';
    return 'hors';
  }
  if (/\bparis\b/.test(n)) return 'paris';
  if (/versailles/.test(n)) return 'grande';
  return null;
}
var AP_LL = { cdg: [49.0097, 2.5479], orly: [48.7262, 2.3652], lbg: [48.9694, 2.4414], bva: [49.4544, 2.1128], disney: [48.8722, 2.7758] };
function zoneOfLL(ll) {
  if (!ll) return null;
  if (ll[0] > 48.8156 && ll[0] < 48.9022 && ll[1] > 2.2241 && ll[1] < 2.4699) return 'paris';
  var d = hav([48.8566, 2.3522], ll);
  return d <= 15 ? 'petite' : d <= 45 ? 'grande' : 'hors';
}
function llOf(n) { var v = VALS[n + '_ll']; if (v) return v; var k = kindOf(FCPV(n) || ''); return k && AP_LL[k] ? AP_LL[k] : null; }
function zoneField(n) { var t = FCPV(n) || ''; return zoneOf(t) || zoneOf(VALS[n + '_pc'] || '') || zoneOfLL(VALS[n + '_ll']); }
/* Adresse saisie sans choisir dans la liste : on la géolocalise pour calculer le bon prix */
var GC_DONE = {};
API.ensureCoords = function (comp, n) {
  var t = FCPV(n) || '';
  if (!t || t.length < 3 || VALS[n + '_ll'] || kindOf(t) || GC_DONE[n + '|' + t]) return;
  GC_DONE[n + '|' + t] = 1;
  fetch(GEO + 'search?q=' + encodeURIComponent(t) + '&limit=1', { mode: 'cors' })
    .then(function (r) { return r.json(); })
    .then(function (j) {
      var f = (j.features || [])[0]; if (!f || FCPV(n) !== t) return;
      var gc = (f.geometry || {}).coordinates, p = f.properties || {};
      if (gc) VALS[n + '_ll'] = [gc[1], gc[0]];
      VALS[n + '_pc'] = p.postcode || null;
      API.detectRoute(comp); comp.setState({ addrT: Date.now() });
    }).catch(function () {});
};
function kindOf(t) {
  var n = norm(t);
  if (!n) return null;
  if (/\bcdg\b|charles de gaulle|\broissy\b/.test(n)) return 'cdg';
  if (/aeroport.*orly|orly.*(aeroport|terminal)|\bory\b|^orly$/.test(n)) return 'orly';
  if (/aeroport.*bourget|bourget.*(aeroport|aviation)|\blbg\b/.test(n)) return 'lbg';
  if (/beauvais/.test(n)) return 'bva';
  if (/disney|chessy|marne la vallee/.test(n)) return 'disney';
  if (/^gare\b/.test(n)) return 'gare';
  return null;
}
var RATES = (window.FCP_GRID && FCP_GRID.rates) || { c: 2.50, e: 3.13, s: 5.63, v: 3.50 }, DIST = {}, KM = { km: 0 };
function hav(a, b) { var R = 6371, r = Math.PI / 180, dl = (b[0] - a[0]) * r, dn = (b[1] - a[1]) * r; var x = Math.sin(dl / 2) * Math.sin(dl / 2) + Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.sin(dn / 2) * Math.sin(dn / 2); return 2 * R * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x)); }
var kmComp = null;
API.kmGrid = function (base) {
  var a = llOf('origin') || llOf('qfrom'), b = llOf('destination');
  KM.km = 0;
  if (!a || !b || !base) return null;
  var key = a.join(',') + ';' + b.join(',');
  if (DIST[key] == null) {
    DIST[key] = Math.round(hav(a, b) * 1.3);
    fetch('https://router.project-osrm.org/route/v1/driving/' + a[1] + ',' + a[0] + ';' + b[1] + ',' + b[0] + '?overview=false', { mode: 'cors' })
      .then(function (r) { return r.json(); })
      .then(function (j) { var d = j && j.routes && j.routes[0] && j.routes[0].distance; if (d) { DIST[key] = Math.round(d / 1000); if (kmComp) kmComp.setState({ kmT: Date.now() }); } })
      .catch(function () {});
  }
  var km = DIST[key]; KM.km = km;
  var g = {};
  ['c', 'e', 's', 'v'].forEach(function (k) { g[k] = Math.max(base[k] || 0, Math.ceil(km * RATES[k] / 5) * 5); });
  return g;
};
API.kmInfo = function () { return KM.km ? KM.km + ' km' : ''; };
/* ---------- City tours & excursions (règle : 20 km inclus par heure) ---------- */
var KM_PER_H = 20;
var TOURS = [
  { k: 'classique', n: 'Paris classique', h: 3, d: 'Tour Eiffel, Trocadéro, Champs-Élysées, Concorde, Louvre, Notre-Dame, Saint-Germain-des-Prés.' },
  { k: 'nuit', n: 'Paris by night', h: 3, d: 'Paris illuminé : Tour Eiffel scintillante, Champs-Élysées, Opéra, quais de Seine.' },
  { k: 'shopping', n: 'Paris shopping', h: 4, d: 'Avenue Montaigne, Faubourg Saint-Honoré, place Vendôme, grands magasins : votre chauffeur vous attend à chaque adresse.' }
];
var EXCS = [
  { k: 'versailles', n: 'Château de Versailles', h: 6, km: 40, P: { c: 690, e: 850, v: 950, s: 1290 }, d: 'Le château, la galerie des Glaces et les jardins à la française.' },
  { k: 'giverny', n: 'Giverny · jardins de Monet', h: 6, km: 160, P: { c: 750, e: 920, v: 1020, s: 1390 }, d: 'La maison et les jardins de Claude Monet, le bassin aux nymphéas. D’avril à octobre.' },
  { k: 'versgiv', n: 'Versailles & Giverny', h: 9, km: 190, P: { c: 1050, e: 1290, v: 1380, s: 1850 }, d: 'Le château de Versailles le matin, les jardins de Monet l’après-midi. D’avril à octobre.' },
  { k: 'fontainebleau', n: 'Fontainebleau & Barbizon', h: 8, km: 140, P: null, d: 'Le château des rois de France et le village des peintres.' },
  { k: 'champagne', n: 'Champagne · Reims & Épernay', h: 10, km: 300, P: null, d: 'La cathédrale de Reims, une grande maison de champagne, un vigneron et l’avenue de Champagne.' },
  { k: 'mesure', n: 'Votre journée sur mesure', h: 0, km: 0, P: null, d: 'Châteaux de la Loire, Normandie, Mont-Saint-Michel, Chantilly ou votre propre itinéraire : la Maison vous adresse un tarif sur mesure.' }
];
function guideFee(x) { return x.h <= 6 ? 300 : 450; }
var TIER_NAMES = { c: 'Confort', e: 'Business', s: 'First', v: 'Van' };
function eur(n) { return String(n.toFixed(2)).replace('.', ',') + ' €'; }
function cardStyle(on) { return { sel: on ? 'true' : 'false', bg: on ? '#0B1F3A' : '#FFFFFF', fg: on ? '#F6F1E7' : '#0B1F3A', border: on ? '#0B1F3A' : 'rgba(11,31,58,.2)' }; }
function tourOf(S) { return TOURS.filter(function (t) { return t.k === S.bTour; })[0] || TOURS[0]; }
function excOf(S) { return EXCS.filter(function (x) { return x.k === S.bExc; })[0] || EXCS[0]; }
API.tourGrid = function (S, HOURLY) { var t = tourOf(S), g = {}; ['c', 'e', 's', 'v'].forEach(function (k) { g[k] = HOURLY[k] * t.h; }); return g; };
API.excGrid = function (S) {
  var x = excOf(S), g = {}; if (!x.P) return null;
  ['c', 'e', 's', 'v'].forEach(function (k) { g[k] = x.P[k] + (S.bGuide ? guideFee(x) : 0); });
  return g;
};
API.tourCards = function (S, set, tier, fmt) {
  var cur = tourOf(S).k, t = TIER_NAMES[tier] ? tier : 'e', H = { c: 75, e: 90, s: 140, v: 100 };
  return TOURS.map(function (x) { var o = cardStyle(x.k === cur); o.n = x.n; o.d = x.d; o.meta = x.h + ' h · ' + fmt(H[t] * x.h); o.pick = function () { set({ bTour: x.k }); }; return o; });
};
API.excCards = function (S, set, tier, fmt) {
  var cur = excOf(S).k, t = TIER_NAMES[tier] ? tier : 'e';
  return EXCS.map(function (x) { var o = cardStyle(x.k === cur), g = API.excGrid({ bExc: x.k, bGuide: S.bGuide }); o.n = x.n; o.d = x.d; o.meta = g ? x.h + ' h · ' + fmt(g[t]) : (x.h ? x.h + ' h · tarif sur mesure' : 'Tarif sur mesure'); o.pick = function () { set({ bExc: x.k }); }; return o; });
};
API.excOpts = function (S, set, fmt) {
  var x = excOf(S), on = function (a) { return { sel: a ? 'true' : 'false', bg: a ? '#0B1F3A' : '#FFFFFF', fg: a ? '#F6F1E7' : '#0B1F3A', border: a ? '#0B1F3A' : 'rgba(11,31,58,.2)' }; };
  return { show: !!x.P,
    formulas: [{ n: 'Visite libre', a: !S.bGuide, v: false }, { n: 'Avec guide-conférencier · + ' + fmt(guideFee(x)), a: !!S.bGuide, v: true }].map(function (f) { var o = on(f.a); o.n = f.n; o.pick = function () { set({ bGuide: f.v }); }; return o; }),
    tickets: (function () { var o = on(!!S.bTickets); var ch = x.k === 'champagne'; o.n = S.bTickets ? (ch ? '✓ La Maison réserve vos visites et dégustations' : '✓ La Maison réserve vos billets') : (ch ? 'Réserver les visites et dégustations' : 'Réserver les billets d’entrée'); o.pick = function () { set({ bTickets: !S.bTickets }); }; return o; })(),
    ticketNote: x.k === 'champagne' ? 'Visites et dégustations au tarif des maisons, par personne, ajoutées à la confirmation.' : 'Billets au tarif officiel, par personne, ajoutés à la confirmation.' };
};
API.kmRule = function (S, tier) {
  var t = RATES[tier] ? tier : 'e';
  if (S.bMode === 'excursion') { var x = excOf(S); if (!x.P) return (x.h ? x.n + ' : journée d’environ ' + x.h + ' h. ' : '') + 'Itinéraire, formule (avec ou sans guide) et tarif établis sur mesure par la Maison. Précisez vos envies dans votre message.'; return 'Prix par véhicule, selon la gamme : ' + x.h + ' h avec votre chauffeur, environ ' + x.km + ' km aller-retour compris. Heure supplémentaire au tarif horaire de la gamme.'; }
  return KM_PER_H + ' km inclus par heure de mise à disposition. Au-delà, le kilomètre est facturé ' + eur(RATES[t]) + ' en gamme ' + TIER_NAMES[t] + '.';
};
API.offerLabel = function (S) {
  if (S.bMode === 'tour') { var t = tourOf(S); return t.n + ' · ' + t.h + ' h'; }
  var x = excOf(S); if (!x.P) return x.n + ' · tarif sur mesure';
  return x.n + ' · ' + x.h + ' h · ' + (S.bGuide ? 'avec guide-conférencier' : 'visite libre') + (S.bTickets ? (x.k === 'champagne' ? ' · visites et dégustations à réserver par la Maison' : ' · billets à réserver par la Maison') : '');
};
var MODES_OK = null;
API.modeAllowed = function (k) { return !MODES_OK || MODES_OK.indexOf(k) > -1; };
API.allowModes = function (list) { MODES_OK = list; };
API.outsideParis = function () {
  var a = FCPV('origin') || FCPV('qfrom') || '', b = FCPV('destination') || '';
  var on = kindOf(a) ? 'destination' : kindOf(b) ? (FCPV('origin') ? 'origin' : 'qfrom') : '';
  if (!on) return false;
  var other = FCPV(on) || '';
  if (!other || kindOf(other)) return false;
  return zoneField(on) !== 'paris';
};
API.detectRoute = function (comp) {
  var S = comp.state;
  if (S.bMode !== 'transfer') return;
  var a = FCPV('origin') || FCPV('qfrom') || '', b = FCPV('destination') || '';
  if (!a || !b) return;
  var ka = kindOf(a), kb = kindOf(b), AP = { cdg: 1, orly: 1, lbg: 1 }, route = null, zone = null;
  if ((ka === 'cdg' && kb === 'orly') || (ka === 'orly' && kb === 'cdg')) route = 'cdgorly';
  else if (AP[ka] || AP[kb]) route = 'airport';
  else if (ka === 'bva' || kb === 'bva') route = 'beauvais';
  else if (ka === 'disney' || kb === 'disney') route = 'disney';
  else if ((ka === 'gare' || kb === 'gare') && (zoneField(ka === 'gare' ? 'destination' : (FCPV('origin') ? 'origin' : 'qfrom')) || 'paris') === 'paris') route = 'gare';
  else {
    var za = zoneField(FCPV('origin') ? 'origin' : 'qfrom') || (ka === 'gare' ? 'paris' : null), zb = zoneField('destination') || (kb === 'gare' ? 'paris' : null);
    if (!za || !zb) return;
    var R = { paris: 0, petite: 1, grande: 2, hors: 3 }, K = ['paris', 'petite', 'grande', 'hors'];
    route = 'ville'; zone = K[Math.max(R[za], R[zb])];
  }
  var next = { bRoute: route, routeAuto: true };
  if (zone) next.bZone = zone;
  if (S.bRoute !== route || (zone && S.bZone !== zone) || !S.routeAuto) comp.setState(next);
};

/* ---------- Mount ---------- */
var WRAP_CSS =
  '#fcp-home{width:100%;position:relative;font-size:16px;line-height:normal;font-weight:400;-webkit-font-smoothing:antialiased;text-align:left}' +
  '#fcp-home *,#fcp-home *:before,#fcp-home *:after{box-sizing:content-box}' +
  '#fcp-home ul,#fcp-home ol{padding:0;margin:0;list-style:none}' +
  '#fcp-home input,#fcp-home select,#fcp-home textarea{box-shadow:none}' +
  '#fcp-home input:focus,#fcp-home select:focus,#fcp-home textarea:focus{outline:none;box-shadow:0 1px 0 #C6A15B}' +
  '#fcp-home img{max-width:none}' +
  '#fcp-home p,#fcp-home h1,#fcp-home h2,#fcp-home h3{padding-bottom:0}' +
  '#fcp-home button{cursor:pointer}' +
  '#fcp-home .fcp-hd>*{flex-shrink:0}#fcp-home .fcp-hd-nav a{white-space:nowrap}' +
  '@media (max-width:1439px){#fcp-home .fcp-hd{padding:24px 40px!important;gap:18px!important}#fcp-home .fcp-hd-nav{gap:20px!important}#fcp-home .fcp-hd-nav a{font-size:12px!important;letter-spacing:1.1px!important}}' +
  '@media (max-width:1240px){#fcp-home .fcp-hd{padding:22px 28px!important;gap:14px!important}#fcp-home .fcp-hd img{width:104px!important}#fcp-home .fcp-hd-nav{gap:14px!important}#fcp-home .fcp-hd-nav a{letter-spacing:.5px!important}#fcp-home .fcp-hd>div:last-child>a:last-child{padding:0 14px!important;letter-spacing:1px!important}}' +
  '@media (max-width:1100px){#fcp-home .fcp-hd>div:last-child>span[role=group]{display:none!important}}' +
  'html.fcp-home-mobile,html.fcp-home-mobile body{overflow:hidden;height:100%}' +
  'html.fcp-home-mobile #fcp-home{position:fixed;top:0;left:0;right:0;bottom:0;width:100%;height:100%;z-index:99990;background:#0B1F3A;-webkit-transform:none;transform:none}' +
  'html.fcp-home-mobile body>*:not(#fcp-home):not(#fcp-ac){display:none!important}' +
  'html.fcp-home-mobile body{margin:0!important;padding:0!important;background:#0B1F3A!important}' +
  'html.fcp-home-mobile .joinchat,html.fcp-home-mobile .gt_switcher_wrapper,html.fcp-home-mobile #wpadminbar{display:none!important}' +
  'body.fcp-home-page .main_title,body.fcp-home-page #sidebar{display:none!important}' +
  'body.fcp-home-page #main-content .container{width:100%!important;max-width:none!important;padding:0!important}' +
  'body.fcp-home-page #main-content .container:before{display:none!important}' +
  'body.fcp-home-page #left-area{width:100%!important;padding:0!important;float:none!important}' +
  'body.fcp-home-page #main-content,body.fcp-home-page .entry-content{background:transparent;padding:0;margin:0}' +
  'body.fcp-home-page article.page{padding:0!important;margin:0!important}' +
  '@media (max-width:899px){body.fcp-svc-page .joinchat,body.fcp-svc-page .gt_switcher_wrapper{display:none!important}}';

function addStyle(id, css) { var s = document.getElementById(id); if (!s) { s = document.createElement('style'); s.id = id; document.head.appendChild(s); } s.textContent = css; }

function showError(root, e) {
  try {
    root.removeAttribute('style');
    root.innerHTML = '<div style="min-height:100vh;background:#0B1F3A;color:#F6F1E7;padding:48px 24px;font:16px/1.5 Georgia,serif">'
      + '<p style="font-size:26px;margin:0 0 12px">French Class Prestige</p>'
      + '<p style="margin:0 0 24px">La page n’a pas pu s’afficher sur cet appareil.</p>'
      + '<a href="' + WA + '" style="display:inline-block;padding:14px 22px;background:#C6A15B;color:#0B1F3A;text-decoration:none;font:500 13px/1 sans-serif;letter-spacing:2px;text-transform:uppercase">Écrire sur WhatsApp</a>'
      + '<p style="margin:32px 0 0;font:12px/1.4 monospace;color:rgba(246,241,231,.6)">' + str(String((e && (e.stack || e.message)) || e)).slice(0, 400) + '</p></div>';
  } catch (x) {}
}

var AIRPORTS = { cdg: 'Aéroport Paris-Charles de Gaulle (CDG)', orly: 'Aéroport Paris-Orly (ORY)', lbg: 'Aéroport Paris-Le Bourget (LBG)', bva: 'Aéroport Paris-Beauvais (BVA)' };
/* Avis Google en direct : lus dans le widget Trustindex caché de la page (#fcp-reviews-src). */
function syncReviews(inst) {
  if (window.FCP_LANG === 'en') return; // version anglaise : avis traduits du gabarit, pas d'avis en français
  var tries = 0;
  function nameOf(n) {
    n = (n || '').trim().replace(/\s+/g, ' ');
    if (!n) return 'Client';
    var p = n.split(' ');
    var cap = function (w) { return w.split('-').map(function (x) { return x ? x.charAt(0).toUpperCase() + x.slice(1).toLowerCase() : x; }).join('-'); };
    return cap(p[0]) + (p.length > 1 ? ' ' + p[p.length - 1].charAt(0).toUpperCase() + '.' : '');
  }
  function cut(t) {
    t = (t || '').replace(/\s+/g, ' ').replace(/^[«"\s]+|[»"\s]+$/g, '').trim();
    if (t.length <= 230) return t;
    var c = t.slice(0, 230), i = Math.max(c.lastIndexOf('. '), c.lastIndexOf('! '));
    return (i > 80 ? c.slice(0, i + 1) : c.slice(0, c.lastIndexOf(' ')) + '…');
  }
  function run() {
    var src = document.getElementById('fcp-reviews-src');
    var items = src ? src.querySelectorAll('.ti-review-item') : [];
    if (!items.length) { if (++tries < 20) setTimeout(run, 500); return; }
    var out = [];
    for (var i = 0; i < items.length && out.length < 3; i++) {
      var it = items[i];
      var stars = it.querySelectorAll('.ti-star.f').length || it.querySelectorAll('.ti-star').length;
      var txtEl = it.querySelector('.ti-review-content, .ti-review-text-container');
      var txt = txtEl ? txtEl.textContent : '';
      if (stars && stars < 5) continue;
      if (!txt || txt.replace(/\s/g, '').length < 35) continue;
      var nm = it.querySelector('.ti-name');
      out.push({ q: '« ' + cut(txt) + ' »', a: nameOf(nm ? nm.textContent : '') + ' · Avis Google', col: '#F6F1E7' });
    }
    if (out.length) {
      window.FCP_REVIEWS = out;
      if (inst && inst.comp) {
        inst.comp.setState({ revAt: Date.now(), revI: 0 });
        if (out.length > 1) setInterval(function () { if (!document.hidden) inst.comp.setState({ revI: ((inst.comp.state.revI || 0) + 1) % out.length }); }, 8000);
      }
    }
  }
  run();
}
function deepLink(inst) {
  var h = location.hash || '';
  if (!inst || !inst.comp || (h.indexOf('#reserver') !== 0 && h.indexOf('#paiement') !== 0 && h.indexOf('#projet') !== 0)) return;
  var q = {}; (h.split('?')[1] || '').split('&').forEach(function (kv) { var p = kv.split('='); if (p[0]) q[p[0]] = decodeURIComponent((p[1] || '').replace(/\+/g, ' ')); });
  if (h.indexOf('#projet') === 0) {
    inst.comp.setState({ sheet: 'proposal', pTab: ({ corporate: 1, private: 1, partners: 1 })[q.u] ? q.u : 'private', pNeed: q.need ? q.need.slice(0, 60) : null, pTopic: q.sujet ? q.sujet.slice(0, 60) : null });
    try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {}
    return;
  }
  if (h.indexOf('#paiement') === 0) {
    inst.comp.setState({ sheet: 'booking', bStep: 'done', requested: true, payState: q.etat === 'ok' ? 'ok' : 'annule', bkRef: /^FCP-\d{4}-\d{6}$/.test(q.ref || '') ? q.ref : null });
    try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {}
    return;
  }
  var ap = AIRPORTS[q.ap] || q.place || '';
  if (ap) { if (q.dir === 'dep') { VALS.destination = ap; if (q.addr) VALS.origin = q.addr; } else { VALS.origin = ap; if (q.addr) VALS.destination = q.addr; } }
  else if (q.addr) VALS.origin = q.addr;
  var apll = PLACE_LL[ap] || null, all = q.ll ? q.ll.split(',').map(Number) : null;
  if (ap) { if (q.dir === 'dep') { VALS.destination_ll = apll; VALS.origin_ll = all; } else { VALS.origin_ll = apll; VALS.destination_ll = all; } }
  if (q.date) VALS.date = q.date;
  if (q.flight) VALS.flight = q.flight;
  if (q.modes) MODES_OK = q.modes.split(',');
  var st = { sheet: 'booking', bStep: 'form', bMode: q.mode || 'transfer', requested: false, payState: null };
  if (q.route) { st.bRoute = q.route; st.routeManual = true; }
  if (q.tier) st.bTier = q.tier;
  if (q.greeter === '1') st.greeter = true;
  if (q.exc) st.bExc = q.exc;
  if (q.guide === '1') st.bGuide = true;
  if (q.tickets === '1') st.bTickets = true;
  if (q.tour) st.bTour = q.tour;
  inst.comp.setState(st);
  try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {}
}

API.goBook = function (o) {
  var p = ['route=' + (o.route || ''), 'tier=' + (o.tier || 'e'), 'dir=' + (o.dir || 'arr'), 'ap=' + (o.ap || ''), 'modes=' + (o.modes || 'transfer,dispo')];
  if (o.mode) p.push('mode=' + o.mode);
  if (o.exc) p.push('exc=' + o.exc);
  if (o.guide) p.push('guide=1');
  if (o.tickets) p.push('tickets=1');
  if (o.tour) p.push('tour=' + o.tour);
  ['addr', 'date', 'flight'].forEach(function (k) { if (FCPV(k)) p.push(k + '=' + encodeURIComponent(FCPV(k))); });
  if (VALS.addr_ll) p.push('ll=' + VALS.addr_ll.join(','));
  if (o.greeter) p.push('greeter=1');
  location.href = (window.FCP_HOME_URL || '/') + '#reserver?' + p.join('&');
};


/* ---------- i18n (display layer only; logic and data stay in French) ---------- */
function i18nStart() {
  var D = window.FCP_I18N, L = window.FCP_LINKS || {};
  if (!D || window.FCP_LANG !== 'en') return;
  var MAP = D.map || {}, PAT = [];
  Object.keys(MAP).forEach(function (k) {
    if (k.indexOf('{{') < 0) return;
    var names = [], rx = k.replace(/[.*+?^$()|[\]\\]/g, '\\$&').replace(/\{\{[\w.]+\}\}/g, function () { names.push(1); return '(.+?)'; });
    var n = 0, v = MAP[k].replace(/\{\{[\w.]+\}\}/g, function () { n++; return '$' + n; });
    PAT.push([new RegExp('^' + rx + '$'), v]);
  });
  PAT = (D.rx || []).map(function (r) { return [new RegExp(r[0]), r[1]]; }).concat(PAT);
  function tr(t) {
    var k = t.replace(/\s+/g, ' ').trim(); if (/^\d+,\d+$/.test(k)) return k.replace(',', '.'); if (!k || !/[A-Za-zÀ-ÿ€]/.test(k)) return null;
    if (MAP.hasOwnProperty(k)) return MAP[k];
    for (var i = 0; i < PAT.length; i++) if (PAT[i][0].test(k)) return k.replace(PAT[i][0], PAT[i][1]);
    return null;
  }

  function T(x) { var y = tr(x); return y != null ? y : x; }
  function TP(x) { var y = tr(x); if (y != null) return y; return x.split(' · ').map(function (p) { return p.split(', ').map(T).join(', '); }).join(' · '); }
  function trWa(t) {
    var y = tr(t); if (y != null) return y;
    var m = t.match(/^Bonjour French Class Prestige, je souhaite aller à : (.+?) \((.+)\)\. Pouvez-vous l’organiser \?$/);
    if (m) return 'Hello French Class Prestige, I would like to go to: ' + T(m[1]) + ' (' + TP(m[2]) + '). Could you arrange it?';
    m = t.match(/^Bonjour French Class Prestige, je souhaite (.+) à (.+), (.+), (.+)\.$/);
    if (m) return 'Hello French Class Prestige, I would like ' + T(m[1]) + ' in ' + T(m[2]) + ', ' + T(m[3]) + ', ' + T(m[4]) + '.';
    return null;
  }
  var ATTR = ['placeholder', 'aria-label', 'alt', 'title'];
  function node(n) {
    if (n.nodeType === 3) {
      if (/^\s+[?!;]\s*$/.test(n.nodeValue)) { n.nodeValue = n.nodeValue.replace(/^\s+/, ''); return; }
      var v = tr(n.nodeValue); if (v != null) { var m = n.nodeValue.match(/^(\s*)[\s\S]*?(\s*)$/); var nv = m[1] + v + m[2]; if (nv !== n.nodeValue) n.nodeValue = nv; }
      return;
    }
    if (n.nodeType !== 1 || n.tagName === 'SCRIPT' || n.tagName === 'STYLE') return;
    for (var a = 0; a < ATTR.length; a++) { var x = n.getAttribute(ATTR[a]); if (x) { var y = tr(x); if (y != null && y !== x) n.setAttribute(ATTR[a], y); } }
    if (n.tagName === 'A') { var h = n.getAttribute('href'); if (h) { if (/^https:\/\/wa\.me\/\d+\?text=/.test(h)) { var q = h.indexOf('?text=') + 6; try { var tx = decodeURIComponent(h.slice(q)), ty = trWa(tx); if (ty != null && ty !== tx) n.setAttribute('href', h.slice(0, q) + encodeURIComponent(ty)); } catch (e) {} } else if ((n.textContent || '').trim() !== 'FR') { var p = h.replace(/^https?:\/\/www\.frenchclassprestige\.com/, ''); var hp = p.split('#'); if (L[hp[0]]) n.setAttribute('href', L[hp[0]] + (hp[1] != null ? '#' + hp[1] : '')); } } }
    if (n.tagName === 'TEXTAREA') return;
    for (var c = n.firstChild; c; c = c.nextSibling) node(c);
  }
  var busy = false;
  function run(muts) {
    if (busy) return;
    // La traduction automatique (PT/ES) a pris la main : on se retire pour ne jamais se battre avec elle.
    if (/translated-(ltr|rtl)/.test(document.documentElement.className) || fcpGtLang()) { obs.disconnect(); return; }
    busy = true;
    try { muts.forEach(function (m) { if (m.type === 'characterData') node(m.target); else if (m.type === 'attributes') node(m.target); else for (var i = 0; i < m.addedNodes.length; i++) node(m.addedNodes[i]); }); } catch (e) {}
    busy = false;
  }
  node(document.body);
  var obs = new MutationObserver(run);
  obs.observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTR.concat(['href']) });
  document.documentElement.setAttribute('lang', 'en');
}


/* ---------- Accès « Mon espace » : icône de profil dans l'en-tête ---------- */
var FCP_ESPACE_ON = true;
function acctStart() {
  if (!FCP_ESPACE_ON) return;
  var en = window.FCP_LANG === 'en', label = en ? 'My account' : 'Mon espace';
  var css = '.fcp-acct{display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;flex:0 0 38px;margin-right:10px;border:1px solid rgba(198,161,91,.55);border-radius:50%;color:#C6A15B;text-decoration:none;transition:border-color .3s,background .3s;vertical-align:middle;box-sizing:border-box}'
    + '.fcp-acct:hover,.fcp-acct:focus-visible{border-color:#C6A15B;background:rgba(198,161,91,.12)}.fcp-acct svg{width:17px;height:17px;display:block}.fcp-acct-w{position:relative;display:inline-block;width:0;height:38px;align-self:center;flex:0 0 0}';
  addStyle('fcp-acct-css', css);
  var ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8.2" r="3.8"/><path d="M4.5 20.2c1.3-3.9 4.2-5.9 7.5-5.9s6.2 2 7.5 5.9"/></svg>';
  var pending = false;
  function place() {
    pending = false;
    var root = document.getElementById('fcp-home'); if (!root || root.querySelector('.fcp-acct')) return;
    var best = null, bx = -1, rt = root.getBoundingClientRect().top;
    root.querySelectorAll('a,button').forEach(function (e) {
      var r = e.getBoundingClientRect();
      var top = r.top - rt;
      if (r.width > 0 && r.height > 0 && top > -20 && top < 110 && r.left > bx && r.left > window.innerWidth * 0.55) { best = e; bx = r.left; }
    });
    if (!best || !best.parentNode) return;
    var a = document.createElement('a');
    a.className = 'fcp-acct'; a.href = '/mon-espace/'; a.setAttribute('aria-label', label); a.title = label; a.innerHTML = ICON;
    var t0 = best.getBoundingClientRect().top;
    best.parentNode.insertBefore(a, best);
    if (Math.abs(best.getBoundingClientRect().top - t0) > 12) {
      // pas la place dans l'en-tête : l'icône se loge dans la marge, juste après le dernier bouton, sans pousser la mise en page
      var w = document.createElement('span'); w.className = 'fcp-acct-w';
      a.style.position = 'absolute'; a.style.left = '12px'; a.style.top = '50%'; a.style.transform = 'translateY(-50%)'; a.style.margin = '0';
      w.appendChild(a); best.parentNode.insertBefore(w, best.nextSibling);
    }
  }
  function soon() { if (!pending) { pending = true; (window.requestAnimationFrame || setTimeout)(place); } }
  new MutationObserver(soon).observe(document.body, { childList: true, subtree: true });
  window.addEventListener('resize', soon);
  window.addEventListener('load', soon);
  [300, 1000, 2500, 5000].forEach(function (t) { setTimeout(soon, t); });
  soon();
}

/* Version anglaise rédigée + traduction automatique ne doivent jamais se cumuler (la page se figeait). */
function langGuard() {
  // Traduction automatique retirée : on efface toute langue restée en mémoire (une seule fois par page).
  var gl = fcpGtLang(), key = 'fcp_lang_fix', path = location.pathname, seen = '';
  try { seen = sessionStorage.getItem(key) || ''; } catch (e) {}
  if (!gl) { if (seen) try { sessionStorage.removeItem(key); } catch (e) {} return false; }
  fcpGtSet('');
  if (seen === path) return false;
  try { sessionStorage.setItem(key, path); } catch (e) {}
  if (gl === 'en' && window.FCP_LANG !== 'en') location.replace(FCP_PAIRS[path] || '/en/'); else location.reload();
  return true;
}

function boot() {
  try { if (langGuard()) return; } catch (e) {}
  var root = document.getElementById('fcp-home');
  if (!root) { root = document.createElement('div'); root.id = 'fcp-home'; document.body.insertBefore(root, document.body.firstChild); }
  root.removeAttribute('style');
  // Premier écran pré-dessiné dans la page : on le reprend tel quel (mêmes nœuds), le rendu le complète sans le redessiner.
  var pre = root.querySelector('.fcp-pre'), keep = [];
  if (pre) while (pre.firstChild) keep.push(pre.removeChild(pre.firstChild));
  root.innerHTML = '';
  keep.forEach(function (n) { root.appendChild(n); });
  var home = document.createComment('fcp-home');
  root.parentNode.insertBefore(home, root);
  document.body.classList.add('fcp-home-page');
  if (!LAYOUTS.m) document.body.classList.add('fcp-svc-page');
  if (!document.querySelector('link[data-fcp-fonts]')) { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = FONTS; l.setAttribute('data-fcp-fonts', ''); document.head.appendChild(l); }
  addStyle('fcp-home-wrap', WRAP_CSS);
  try { acInit(); } catch (e) {}
  try { i18nStart(); } catch (e) {}
  try { acctStart(); } catch (e) {}
  var cur = null, inst = null;
  function pick() { return !LAYOUTS.m ? 'd' : window.innerWidth >= 1024 ? 'd' : 'm'; }
  function mount() {
    var k = pick(); if (k === cur) return;
    if (inst) inst.destroy();
    cur = k;
    if (k === 'm') { if (root.parentNode !== document.body) document.body.appendChild(root); }
    else if (home.parentNode && root.previousSibling !== home) home.parentNode.insertBefore(root, home.nextSibling);
    document.documentElement.classList.toggle('fcp-home-mobile', k === 'm');
    addStyle('fcp-home-layout', LAYOUTS[k].css.replace(/(^|\})\s*body\s*\{margin:0\}/g, '$1'));
    try { inst = new Instance(LAYOUTS[k], root); } catch (e) { inst = null; showError(root, e); if (window.console) console.error(e); }
  }
  mount();
  try { deepLink(inst); } catch (e) {}
  window.addEventListener('hashchange', function () { try { deepLink(inst); } catch (e) {} });
  try { syncReviews(inst); } catch (e) {}
  var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(mount, 150); });
}
function safeBoot() { try { boot(); } catch (e) { var r = document.getElementById('fcp-home'); if (r) showError(r, e); } }
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', safeBoot); else safeBoot();

(function(){var ITEMS=[["Corporate", "/corporate/"], ["Private", "/private/"], ["Partner Hub", "/partenaires/"], ["Destinations", "/destinations/"], ["Expériences", "/experiences/"], ["La Maison", "/la-maison/"]];function close(){var o=document.getElementById('fcp-menu');if(o)o.remove();document.documentElement.style.overflow='';}function open(){close();var o=document.createElement('div');o.id='fcp-menu';o.setAttribute('role','dialog');o.setAttribute('aria-label','Menu');o.style.cssText='position:fixed;inset:0;z-index:99999;background:#050E1F;color:#F6F1E7;display:flex;flex-direction:column;padding:22px 24px 32px;font-family:Jost,sans-serif;overflow-y:auto';var h='<button type="button" aria-label="Fermer le menu" style="align-self:flex-end;width:44px;height:44px;border-radius:50%;border:1px solid rgba(246,241,231,.3);background:transparent;color:#F6F1E7;font-size:20px">×</button><nav aria-label="Navigation principale" style="display:flex;flex-direction:column;margin-top:24px">';ITEMS.forEach(function(x){h+='<a href="'+(x[1]||window.FCP_HOME_URL||'/')+'" style="padding:16px 0;border-bottom:1px solid rgba(246,241,231,.12);color:#F6F1E7;text-decoration:none;font-family:Cormorant Garamond,serif;font-size:30px">'+x[0]+'</a>';});h+='</nav><a href="'+(window.FCP_HOME_URL||'/')+'#reserver" style="margin-top:28px;height:52px;display:flex;align-items:center;justify-content:center;background:#C9A867;color:#0B1F3A;text-decoration:none;font-size:13px;letter-spacing:1.5px;text-transform:uppercase">Réserver</a><a href="https://wa.me/33656898611" target="_blank" rel="noopener" style="margin-top:12px;height:52px;display:flex;align-items:center;justify-content:center;border:1px solid rgba(246,241,231,.35);color:#F6F1E7;text-decoration:none;font-size:13px;letter-spacing:1.5px;text-transform:uppercase">WhatsApp</a>';o.innerHTML=h;o.querySelector('button').addEventListener('click',close);document.body.appendChild(o);document.documentElement.style.overflow='hidden';}document.addEventListener('click',function(e){var t=e.target&&e.target.closest&&e.target.closest('[data-fcp-menu]');if(t){e.preventDefault();open();}});document.addEventListener('keydown',function(e){if(e.key==='Escape')close();});})();
})();
