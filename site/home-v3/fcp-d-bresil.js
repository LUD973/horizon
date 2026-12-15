/*! French Class Prestige — page Brésil v2 (maquette Destinations et demandes, 15/12/2026) */
(function(){"use strict";
if(!window.FCP_HOME_URL)window.FCP_HOME_URL="/";
var BASE="https://cdn.jsdelivr.net/gh/LUD973/horizon@2164e96eb3c48a5aa2e23a33d10b68cfbe18cfa3/site/home-v3/",FONTS="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400;1,500&family=Jost:wght@300;400;500&display=swap",WA="https://wa.me/33656898611";
var LAYOUTS={d:{css:"body{margin:0}\n.sv{--navy:#0B1F3A;--deep:#050E1F;--gold:#C6A15B;--gold-d:#7A5C2B;--gold-l:#C9A867;--ivory:#F6F1E7;font-family:Jost,system-ui,sans-serif;color:#0B1F3A;background:#F6F1E7;-webkit-font-smoothing:antialiased}\n.sv{overflow-x:clip}\n.sv *{box-sizing:border-box}\n.sv .wrap>*,.sv .wrap>*>*{min-width:0;max-width:100%}\n.sv .serif{font-family:'Cormorant Garamond',Georgia,serif;font-weight:400}\n.sv .eb{font-size:11px;letter-spacing:.3em;text-transform:uppercase}\n.sv .wrap{width:100%;min-width:0;max-width:1200px;margin:0 auto;padding:0 clamp(20px,4.4vw,64px)}\n.sv .btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;height:52px;padding:0 26px;border:0;border-radius:2px;background:#C6A15B;color:#0B1F3A;font-family:Jost,sans-serif;font-size:12px;font-weight:500;letter-spacing:.16em;text-transform:uppercase;cursor:pointer;text-decoration:none}\n.sv .btn.ghost{background:transparent;color:inherit;border:1px solid currentColor}\n.sv .grid{display:grid;gap:clamp(14px,2vw,24px)}\n.sv .g2{grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))}\n.sv .g4{grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr))}\n.sv .rail{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:6px;scrollbar-width:none}\n.sv .rail::-webkit-scrollbar{display:none}\n.sv .rail>*{scroll-snap-align:start;flex:0 0 min(78%,280px)}\n.sv .desk{display:none}\n.sv .mob{display:flex}\n@media (min-width:900px){.sv .desk{display:flex}.sv .mob{display:none}.sv .rail{overflow:visible}.sv .rail>*{flex:1 1 0}}\n.sv details summary{list-style:none;cursor:pointer}\n.sv details summary::-webkit-details-marker{display:none}\n\n.sv .cards{display:grid;gap:clamp(14px,2vw,22px);grid-template-columns:repeat(auto-fill,minmax(min(100%,330px),1fr))}\n.sv .card{display:flex;flex-direction:column;background:#FFFFFF;border:1px solid rgba(11,31,58,.1);border-radius:4px;overflow:hidden}\n.sv .card img{display:block;width:100%;aspect-ratio:16/10;object-fit:cover}\n.sv .tiers{position:sticky;top:0;z-index:4;background:rgba(246,241,231,.96);backdrop-filter:blur(6px);border-bottom:1px solid rgba(11,31,58,.08)}\n\n.sv .svc{display:grid;gap:0 clamp(24px,4vw,56px);grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr))}\n.sv .svc>div{padding:22px 0 24px;border-top:1px solid rgba(11,31,58,.14);display:flex;flex-direction:column;gap:8px}\n.sv .svc-m{display:none;border-bottom:1px solid rgba(11,31,58,.14)}\n.sv .svc-m details{border-top:1px solid rgba(11,31,58,.14)}\n.sv .svc-m summary{display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:54px;padding:6px 0;font-family:'Cormorant Garamond',serif;font-size:21px;line-height:1.2}\n.sv .svc-m summary:after{content:'+';font-family:Jost,sans-serif;font-weight:300;font-size:22px;color:#7A5C2B;flex:0 0 auto;transition:transform .2s}\n.sv .svc-m details[open] summary:after{transform:rotate(45deg)}\n.sv .svc-m .svc-b{display:flex;flex-direction:column;gap:6px;padding:0 0 16px}\n@media (max-width:760px){.sv .svc{display:none}.sv .svc-m{display:block}.sv .svc-i{display:none}}\n.sv .split{display:grid;gap:clamp(24px,4vw,64px);align-items:center;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))}\n.sv .split img{display:block;width:100%;aspect-ratio:4/5;object-fit:cover;border-radius:2px}\n\n.sv .dcards{display:grid;gap:clamp(16px,2vw,24px);grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr))}\n.sv .dcard{display:flex;flex-direction:column;background:#FFFFFF;border-radius:2px;overflow:hidden;text-decoration:none;color:#0B1F3A}\n.sv .dcard img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover}\n.sv .dcard .ph{aspect-ratio:4/3;background:#0B1F3A;display:flex;align-items:flex-end;padding:22px}\n.sv .dcard .bd{display:flex;flex-direction:column;gap:8px;padding:20px 22px 24px;flex:1}\n.sv .gchip{height:36px;padding:0 16px;border:1px solid rgba(201,168,103,.6);border-radius:18px;font-family:Jost,sans-serif;font-size:13px;cursor:pointer;white-space:nowrap}.sv .gchip:focus-visible,.sv .gcard:focus-visible,.sv .garrow:focus-visible{outline:2px solid #C9A867;outline-offset:2px}.sv .gtrack{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;scrollbar-width:none;padding:2px}.sv .gtrack::-webkit-scrollbar{display:none}.sv .gcard{flex:0 0 clamp(190px,22vw,230px);scroll-snap-align:start;display:flex;flex-direction:column;text-align:left;padding:0;border:1px solid rgba(201,168,103,.25);border-radius:4px;background:rgba(246,241,231,.03);overflow:hidden;cursor:pointer;font-family:inherit;color:inherit;transition:border-color .2s}.sv .gcard:hover{border-color:#C9A867}.sv .gimg{position:relative;display:block;aspect-ratio:4/3;overflow:hidden;background:#050E1F}.sv .gimg img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .6s}.sv .gcard:hover .gimg img{transform:scale(1.04)}.sv .gtag{position:absolute;left:8px;top:8px;padding:4px 8px;background:rgba(5,14,31,.78);color:#C9A867;font-size:9px;letter-spacing:.16em;text-transform:uppercase;border-radius:2px}.sv .gtxt{display:flex;flex-direction:column;gap:5px;padding:12px 14px 14px}.sv .garrow{position:absolute;top:35%;width:40px;height:40px;border-radius:20px;border:1px solid rgba(201,168,103,.6);background:rgba(5,14,31,.9);color:#F6F1E7;font-size:20px;line-height:1;cursor:pointer}.sv .gsheet{position:relative;width:100%;max-width:600px;max-height:92vh;overflow-y:auto;background:#F6F1E7;border-radius:6px;box-shadow:0 30px 80px rgba(0,0,0,.45)}@media (max-width:640px){.sv .garrow{display:none}}@media (prefers-reduced-motion: reduce){.sv .gimg img{transition:none}.sv .gtrack{scroll-behavior:auto}}\n#fcp-home .sv *,#fcp-home .sv *:before,#fcp-home .sv *:after{box-sizing:border-box}\n#fcp-home .sv{position:relative}\n#fcp-home .sv h1,#fcp-home .sv h2,#fcp-home .sv h3,#fcp-home .sv h4{color:inherit}\n#fcp-home .sv header nav a{white-space:nowrap}\n.sv section[id]{scroll-margin-top:56px}\n.sv .rep{display:grid;gap:22px 32px;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));padding-top:30px;padding-bottom:30px}\n.sv .mbar{display:grid;grid-template-columns:repeat(12,1fr);gap:3px;margin-top:12px}.sv .mbar span{height:6px}\n.sv .mlab{display:grid;grid-template-columns:repeat(12,1fr);gap:3px;margin:6px 0 4px;font-size:10px;text-align:center;color:rgba(246,241,231,.6)}\n.sv .anch{position:sticky;top:0;z-index:6;background:rgba(246,241,231,.97);backdrop-filter:blur(6px);border-bottom:1px solid rgba(11,31,58,.1)}\n.sv .anch .wrap{display:flex;gap:28px;overflow-x:auto;scrollbar-width:none;white-space:nowrap}.sv .anch .wrap::-webkit-scrollbar{display:none}\n.sv .anch a{display:block;padding:16px 0;font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:#0B1F3A;text-decoration:none}.sv .anch a:hover{color:#7A5C2B}\n.sv .tps{display:grid;gap:clamp(24px,4vw,64px);align-items:center;grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr))}\n.sv .tps img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:2px}\n@media (min-width:900px){.sv .tps.rev img{order:2}}\n.sv .lnk{background:none;border:0;padding:0 0 2px;font:inherit;font-size:13px;letter-spacing:.5px;color:#7A5C2B;border-bottom:1px solid rgba(122,92,43,.4);cursor:pointer}\n.sv .odest{display:grid;gap:clamp(14px,2vw,24px);grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr))}\n.sv .od{display:flex;flex-direction:column;gap:6px;text-decoration:none;color:#0B1F3A}.sv .od img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:2px;margin-bottom:10px;transition:opacity .2s}.sv .od:hover img{opacity:.9}\n.sv .ayana{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:20px;aspect-ratio:4/5;background:#050E1F;border:1px solid rgba(201,168,103,.35);border-radius:2px}\n.sv .ayana .serif{width:150px;height:150px;border:1px solid #C6A15B;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:52px;letter-spacing:.06em;color:#C6A15B}\n.sv .ay-s{width:52px;height:52px;flex:0 0 auto;border:1px solid #C6A15B;border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:18px;color:#C6A15B}\n.sv .dm-ov{position:fixed;inset:0;z-index:100;background:rgba(5,14,31,.75);display:flex;align-items:center;justify-content:center;padding:16px}\n.sv .dm{width:100%;max-width:520px;height:min(760px,calc(100vh - 32px));background:#0B1F3A;color:#F6F1E7;display:flex;flex-direction:column;border-radius:6px;overflow:hidden;box-shadow:0 30px 80px rgba(0,0,0,.45)}\n@media (max-width:600px){.sv .dm-ov{padding:0}.sv .dm{max-width:none;height:100%;border-radius:0}}\n.sv .dm-top{display:flex;align-items:center;justify-content:space-between;padding:10px 12px}\n.sv .dm-ic{width:44px;height:44px;border:0;background:transparent;color:#F6F1E7;font-size:26px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center}\n.sv .dm-pg{height:2px;margin:0 24px;background:rgba(246,241,231,.12)}.sv .dm-pg span{display:block;height:2px;background:#C6A15B;transition:width .3s}\n.sv .dm-body{flex:1;overflow-y:auto;padding:26px 24px 20px;display:flex;flex-direction:column;gap:12px}\n.sv .dm-h{margin:0;font-family:'Cormorant Garamond',Georgia,serif;font-weight:400;font-size:32px;line-height:1.12;color:#F6F1E7}\n.sv .dm-p{margin:0;font-size:14px;font-weight:300;line-height:1.6;color:rgba(246,241,231,.75)}\n.sv .dm-opt{display:flex;flex-direction:column;align-items:flex-start;gap:2px;width:100%;min-height:56px;padding:13px 18px;text-align:left;border:1px solid rgba(246,241,231,.22);background:transparent;color:#F6F1E7;font-family:Jost,sans-serif;font-size:16px;cursor:pointer;border-radius:2px}\n.sv .dm-opt small{font-size:13px;color:rgba(246,241,231,.7)}.sv .dm-opt small:empty{display:none}\n.sv .dm-opt.on{border-color:#C6A15B;background:rgba(198,161,91,.16)}\n.sv .dm-chip{min-height:44px;padding:0 14px;border:1px solid rgba(246,241,231,.22);background:transparent;color:#F6F1E7;font-family:Jost,sans-serif;font-size:13px;cursor:pointer;border-radius:2px}\n.sv .dm-chip .dot{color:#C9A867}.sv .dm-chip.on{background:#C6A15B;border-color:#C6A15B;color:#0B1F3A;font-weight:500}\n.sv .dm-opt:focus-visible,.sv .dm-chip:focus-visible,.sv .dm-ic:focus-visible{outline:2px solid #C9A867;outline-offset:2px}\n.sv .dm-g4{display:grid;grid-template-columns:repeat(4,1fr);gap:6px}.sv .dm-g2{display:grid;grid-template-columns:repeat(2,1fr);gap:8px}.sv .dm-row{display:flex;flex-wrap:wrap;gap:6px}\n.sv .dm-in{display:flex;flex-direction:column;gap:6px;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:#C9A867}\n.sv .dm-in input{min-height:48px;padding:0 14px;background:transparent;border:1px solid rgba(246,241,231,.3);color:#F6F1E7;font-family:Jost,sans-serif;font-size:15px;letter-spacing:0;text-transform:none;border-radius:2px;color-scheme:dark}\n.sv .dm-cnt{display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid rgba(246,241,231,.15)}\n.sv .dm-cnt button{width:44px;height:44px;border:1px solid rgba(246,241,231,.3);background:transparent;color:#F6F1E7;font-size:20px;cursor:pointer;border-radius:2px}\n.sv .dm-foot{padding:14px 24px 22px;border-top:1px solid rgba(246,241,231,.1);display:flex;flex-direction:column;gap:8px}\n.sv .dm-skip{min-height:40px;background:transparent;border:0;color:rgba(246,241,231,.75);font-family:Jost,sans-serif;font-size:13px;cursor:pointer}\n.sv .dm-err{margin:0;padding:10px 12px;background:rgba(181,72,42,.22);color:#F6D5CB;font-size:13px;line-height:1.5}\n.sv .dm-box{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;border:1px solid rgba(198,161,91,.5)}\n.sv .dm-recbtn{display:flex;align-items:center;justify-content:space-between;width:100%;min-height:48px;padding:0;background:transparent;border:0;border-top:1px solid rgba(246,241,231,.15);border-bottom:1px solid rgba(246,241,231,.15);color:#C9A867;font-family:Jost,sans-serif;font-size:14px;cursor:pointer}\n.sv .dm-rec{display:flex;justify-content:space-between;gap:16px;padding:8px 0;border-bottom:1px solid rgba(246,241,231,.08);font-size:13px}\n\n.sv .anch .wrap>*{min-width:auto;max-width:none}.sv .anch a{flex:0 0 auto}\n@media (max-width:760px){.sv .ayana{aspect-ratio:auto;padding:32px 0}.sv .ayana .serif{width:96px;height:96px;font-size:34px}}\n",tpl:"\n<div class=\"sv\" style=\"min-height: 100%; position: relative\">\n\n\n<header style=\"position: absolute; top: 0; left: 0; right: 0; z-index: 5; color: #F6F1E7\">\n<div class=\"wrap\" style=\"display: flex; align-items: center; justify-content: space-between; gap: 20px; height: clamp(84px,9vw,112px)\">\n<a href=\"{{homeUrl}}\" aria-label=\"Accueil\"><img decoding=\"async\" src=\"https://www.frenchclassprestige.com/wp-content/uploads/2026/11/fcp-logo-header.png\" alt=\"French Class Prestige \u00b7 Transport &amp; Conciergerie\" style=\"display: block; height: clamp(54px,5.4vw,74px); width: auto\"></a>\n<nav class=\"desk\" aria-label=\"Navigation principale\" style=\"gap: 30px; align-items: center; font-size: 12px; letter-spacing: .16em; text-transform: uppercase\"><sc-for list=\"{{nav}}\" as=\"n\" hint-placeholder-count=\"6\"><a href=\"{{n.h}}\" style=\"color: inherit; text-decoration: none\">{{n.l}}</a></sc-for></nav>\n<div class=\"desk\" style=\"gap: 12px; align-items: center\"><button type=\"button\" onClick=\"{{openDem}}\" class=\"btn\">{{topCta}}</button></div>\n<button type=\"button\" class=\"mob\" aria-label=\"Menu\" data-fcp-menu=\"1\" style=\"width: 46px; height: 46px; border-radius: 50%; border: 1px solid rgba(246,241,231,.4); background: transparent; color: #F6F1E7; align-items: center; justify-content: center\"><svg width=\"18\" height=\"18\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.5\"><path d=\"M4 7h16M4 12h16M4 17h10\"/></svg></button>\n</div>\n</header>\n\n<section aria-labelledby=\"h1\" style=\"position: relative; min-height: clamp(560px,80vh,760px); color: #F6F1E7; display: flex; align-items: flex-end; overflow: hidden\"><img decoding=\"async\" src=\"https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-rio.jpg\" alt=\"Le Pain de Sucre \u00e0 Rio de Janeiro au coucher du soleil\" style=\"position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover\"><div style=\"position: absolute; inset: 0; background: linear-gradient(180deg, rgba(5,14,31,.55) 0%, rgba(5,14,31,.15) 35%, rgba(5,14,31,.85) 80%, #050E1F 100%)\"></div><div class=\"wrap\" style=\"position: relative; padding-top: 140px; padding-bottom: clamp(28px,5vw,64px); display: flex; flex-direction: column; gap: 18px; max-width: 1200px\"><nav aria-label=\"Fil d\u2019Ariane\" style=\"font-size: 12px; color: rgba(246,241,231,.7)\"><a href=\"{{homeUrl}}\" style=\"color: inherit; text-decoration: none\">Accueil</a> \u00b7 <span style=\"color: #C9A867\">le Br\u00e9sil</span></nav><span class=\"eb\" style=\"color: #C9A867\">Destinations \u00b7 Br\u00e9sil</span><h1 id=\"h1\" class=\"serif\" style=\"margin: 0; max-width: 760px; font-size: clamp(40px,5.6vw,72px); line-height: 1.02\">Le Br\u00e9sil,<br><em style=\"color: #C9A867\">en toute s\u00e9r\u00e9nit\u00e9.</em></h1><p style=\"margin: 0; max-width: 620px; font-size: clamp(16px,1.4vw,18px); font-weight: 300; line-height: 1.6; color: rgba(246,241,231,.88)\">Rio de Janeiro, S\u00e3o Paulo, Fortaleza, Jericoacoara, Cumbuco, Bel\u00e9m : transferts, s\u00e9jours et exp\u00e9riences, organis\u00e9s depuis Paris avec un seul interlocuteur.</p><div style=\"display: flex; flex-wrap: wrap; gap: 8px 18px; font-size: 13px; color: rgba(246,241,231,.85)\"><sc-for list=\"{{proofs}}\" as=\"p\" hint-placeholder-count=\"4\"><span style=\"display: inline-flex; gap: 8px; align-items: center\"><span style=\"color: #C9A867\">\u2726</span>{{p}}</span></sc-for></div><div style=\"display: flex; flex-wrap: wrap; gap: 12px; margin-top: 8px\"><button type=\"button\" onClick=\"{{openDem}}\" class=\"btn\">Pr\u00e9parer mon s\u00e9jour au Br\u00e9sil</button><a href=\"{{waUrl}}\" target=\"_blank\" rel=\"noopener\" class=\"btn ghost\" style=\"color: #F6F1E7\">\u00c9crire sur WhatsApp</a></div></div></section><section aria-label=\"Rep\u00e8res pratiques\" style=\"background: #050E1F; color: #F6F1E7; border-top: 1px solid rgba(201,168,103,.25)\"><div class=\"wrap rep\"><sc-for list=\"{{rep}}\" as=\"r\" hint-placeholder-count=\"4\"><div><span class=\"eb\" style=\"display: block; color: #C9A867; font-size: 10px\">{{r.k}}</span><span class=\"serif\" style=\"display: block; font-size: 24px; line-height: 1.2; margin-top: 6px\">{{r.v}}</span><span style=\"font-size: 13px; font-weight: 300; color: rgba(246,241,231,.72)\">{{r.s}}</span></div></sc-for><div><span class=\"eb\" style=\"display: block; color: #C9A867; font-size: 10px\">Meilleures p\u00e9riodes</span><div class=\"mbar\" aria-hidden=\"true\"><sc-for list=\"{{months}}\" as=\"m\" hint-placeholder-count=\"12\"><span style=\"background: {{m.c}}\"></span></sc-for></div><div class=\"mlab\" aria-hidden=\"true\"><sc-for list=\"{{months}}\" as=\"m\" hint-placeholder-count=\"12\"><span>{{m.l}}</span></sc-for></div><span style=\"font-size: 13px; font-weight: 300; color: rgba(246,241,231,.72)\">Rio : mai \u00e0 octobre \u00b7 Nordeste : juillet \u00e0 d\u00e9cembre</span></div></div></section><nav class=\"anch\" aria-label=\"Sur cette page\"><div class=\"wrap\"><sc-for list=\"{{anch}}\" as=\"a\" hint-placeholder-count=\"5\"><a href=\"{{a.h}}\">{{a.l}}</a></sc-for></div></nav><section id=\"presentation\" aria-labelledby=\"h-pres\" style=\"padding: clamp(56px,8vw,110px) 0\"><div class=\"wrap\" style=\"display: flex; flex-direction: column; gap: clamp(40px,6vw,88px)\"><div style=\"display: flex; flex-direction: column; gap: 12px; max-width: 760px\"><span class=\"eb\" style=\"color: #7A5C2B\">Pr\u00e9sentation</span><h2 id=\"h-pres\" class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4vw,52px); line-height: 1.05\">Le Br\u00e9sil<br><em style=\"color: #7A5C2B\">en quatre temps.</em></h2></div><sc-for list=\"{{temps}}\" as=\"t\" hint-placeholder-count=\"4\"><div class=\"tps {{t.cls}}\"><img decoding=\"async\" src=\"{{t.img}}\" alt=\"{{t.alt}}\" loading=\"lazy\"><div style=\"display: flex; flex-direction: column; gap: 12px\"><span class=\"serif\" style=\"font-size: 22px; color: #7A5C2B\">{{t.n}}</span><h3 class=\"serif\" style=\"margin: 0; font-size: clamp(28px,3vw,38px); font-weight: 400; line-height: 1.12\">{{t.t}}</h3><p style=\"margin: 0; font-size: 16px; font-weight: 300; line-height: 1.7; color: rgba(11,31,58,.8)\">{{t.d}}</p></div></div></sc-for><div style=\"border-top: 1px solid rgba(11,31,58,.14); padding-top: 28px; display: flex; flex-direction: column; gap: 10px\"><span class=\"eb\" style=\"color: #7A5C2B\">O\u00f9 nous intervenons</span><p class=\"serif\" style=\"margin: 0; font-size: clamp(22px,2.4vw,30px); line-height: 1.5\">Rio de Janeiro <span style=\"color: #C6A15B\">/</span> S\u00e3o Paulo <span style=\"color: #C6A15B\">/</span> Fortaleza <span style=\"color: #C6A15B\">/</span> Cumbuco <span style=\"color: #C6A15B\">/</span> Jericoacoara <span style=\"color: #C6A15B\">/</span> Bel\u00e9m</p><p style=\"margin: 0; font-size: 14px; font-weight: 300; color: rgba(11,31,58,.72)\">Une autre ville ? <button type=\"button\" onClick=\"{{openDem}}\" class=\"lnk\">Demandez-nous.</button></p></div></div></section><section id=\"sejour\" aria-labelledby=\"h-svc\" style=\"padding: clamp(48px,7vw,96px) 0\"><div class=\"wrap\" style=\"display: flex; flex-direction: column; gap: clamp(26px,3.5vw,44px)\"><div style=\"display: flex; flex-direction: column; gap: 12px; max-width: 760px\"><span class=\"eb\" style=\"color: #7A5C2B\">Ce que la Maison organise</span><h2 id=\"h-svc\" class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4vw,52px); line-height: 1.05\">Votre s\u00e9jour,<br><em style=\"color: #7A5C2B\">pris en charge.</em></h2><p class=\"svc-i\" style=\"margin: 0; font-size: 16px; font-weight: 300; line-height: 1.7; color: rgba(11,31,58,.78)\">Chaque destination est pr\u00e9par\u00e9e avec des partenaires que la Maison s\u00e9lectionne. Vous ne traitez qu\u2019avec nous.</p></div><div class=\"svc\"><sc-for list=\"{{svc}}\" as=\"x\" hint-placeholder-count=\"6\"><div><h3 class=\"serif\" style=\"margin: 0; font-size: 26px; font-weight: 400; line-height: 1.15\">{{x.t}}</h3><p style=\"margin: 0; font-size: 15px; font-weight: 300; line-height: 1.65; color: rgba(11,31,58,.78)\">{{x.d}}</p><sc-if value=\"{{x.href}}\" hint-placeholder-val=\"{{false}}\"><a href=\"{{x.href}}\" style=\"align-self: flex-start; margin-top: 4px; color: #7A5C2B; font-size: 13px; letter-spacing: .5px; text-decoration: none; border-bottom: 1px solid rgba(122,92,43,.4); padding-bottom: 2px\">{{x.link}}</a></sc-if></div></sc-for></div><div class=\"svc-m\"><sc-for list=\"{{svc}}\" as=\"x\" hint-placeholder-count=\"6\"><details><summary>{{x.t}}</summary><div class=\"svc-b\"><p style=\"margin: 0; font-size: 15px; font-weight: 300; line-height: 1.6; color: rgba(11,31,58,.78)\">{{x.d}}</p><sc-if value=\"{{x.href}}\" hint-placeholder-val=\"{{false}}\"><a href=\"{{x.href}}\" style=\"align-self: flex-start; color: #7A5C2B; font-size: 13px; letter-spacing: .5px; text-decoration: none; border-bottom: 1px solid rgba(122,92,43,.4); padding-bottom: 2px\">{{x.link}}</a></sc-if></div></details></sc-for></div></div></section><section id=\"selection\" aria-labelledby=\"h-guide\" style=\"background: #0B1F3A; color: #F6F1E7; padding: clamp(44px,6vw,72px) 0\"><div class=\"wrap\" style=\"display: flex; flex-direction: column; gap: 22px\"><div style=\"display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px\"><div style=\"display: flex; flex-direction: column; gap: 8px\"><span class=\"eb\" style=\"color: #C9A867\">S\u00e9lection de la Maison</span><h2 id=\"h-guide\" class=\"serif\" style=\"margin: 0; font-size: clamp(28px,3.2vw,40px); line-height: 1.05\">Ce que nous aimons <em style=\"color: #C9A867\">au Br\u00e9sil</em></h2></div><div role=\"tablist\" aria-label=\"Filtrer le guide\" style=\"display: flex; flex-wrap: wrap; gap: 6px\"><sc-for list=\"{{gChips}}\" as=\"c\" hint-placeholder-count=\"5\"><button type=\"button\" role=\"tab\" aria-selected=\"{{c.sel}}\" onClick=\"{{c.pick}}\" class=\"gchip\" style=\"background: {{c.bg}}; color: {{c.fg}}\">{{c.label}}</button></sc-for></div></div><div style=\"position: relative\"><div class=\"gtrack\" id=\"gtrack\"><sc-for list=\"{{gItems}}\" as=\"g\" hint-placeholder-count=\"6\"><button type=\"button\" class=\"gcard\" onClick=\"{{g.open}}\" aria-label=\"{{g.n}} : ouvrir la fiche\"><span class=\"gimg\"><img decoding=\"async\" src=\"{{g.img}}\" alt=\"\" loading=\"lazy\"><span class=\"gtag\">{{g.cat}}</span></span><span class=\"gtxt\"><span class=\"serif\" style=\"font-size: 19px; line-height: 1.15; color: #F6F1E7\">{{g.n}}</span><span style=\"font-size: 10px; letter-spacing: .14em; text-transform: uppercase; color: #C9A867\">{{g.p}}</span></span></button></sc-for></div><button type=\"button\" class=\"garrow\" onClick=\"{{gLeft}}\" aria-label=\"D\u00e9filer vers la gauche\" style=\"left: -8px\">\u2039</button><button type=\"button\" class=\"garrow\" onClick=\"{{gRight}}\" aria-label=\"D\u00e9filer vers la droite\" style=\"right: -8px\">\u203a</button></div><p style=\"margin: 0; font-size: 12px; font-weight: 300; color: rgba(246,241,231,.6)\">Touchez une adresse pour sa fiche. Suggestions de la Maison, r\u00e9servations selon disponibilit\u00e9. Photos d\u2019illustration, sauf mention.</p></div></section><sc-if value=\"{{gOpen}}\" hint-placeholder-val=\"{{false}}\"><div role=\"dialog\" aria-modal=\"true\" aria-label=\"{{gSel.n}}\" style=\"position: fixed; inset: 0; z-index: 90; background: rgba(5,14,31,.72); display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box\"><button type=\"button\" onClick=\"{{gClose}}\" aria-label=\"Fermer\" style=\"position: absolute; inset: 0; background: transparent; border: 0; cursor: pointer\"></button><div class=\"gsheet\"><div style=\"position: relative; aspect-ratio: 16/9; background: #050E1F\"><img decoding=\"async\" src=\"{{gSel.img}}\" alt=\"\" style=\"position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover\"><button type=\"button\" onClick=\"{{gClose}}\" aria-label=\"Fermer\" style=\"position: absolute; top: 12px; right: 12px; width: 44px; height: 44px; border-radius: 22px; border: 0; background: rgba(5,14,31,.7); color: #F6F1E7; font-size: 20px; cursor: pointer\">\u00d7</button></div><sc-if value=\"{{gSel.credit}}\" hint-placeholder-val=\"{{false}}\"><span style=\"display: block; padding: 6px 12px 0; font-size: 10px; color: rgba(11,31,58,.55)\">{{gSel.credit}}</span></sc-if><div style=\"padding: clamp(22px,3vw,34px); display: flex; flex-direction: column; gap: 12px\"><span style=\"font-size: 11px; letter-spacing: .18em; text-transform: uppercase; color: #7A5C2B\">{{gSel.cat}} \u00b7 {{gSel.p}}</span><h3 class=\"serif\" style=\"margin: 0; font-size: clamp(28px,3.4vw,40px); line-height: 1.05; color: #0B1F3A\">{{gSel.n}}</h3><p style=\"margin: 0; font-size: 16px; font-weight: 300; line-height: 1.6; color: rgba(11,31,58,.85)\">{{gSel.d}}</p><div style=\"display: flex; gap: 12px; padding: 14px 16px; background: #F4EEE2; border-left: 2px solid #C6A15B\"><span style=\"font-size: 13px; line-height: 1.55; color: #0B1F3A\"><strong style=\"font-weight: 500\">Le conseil de la Maison \u00b7 </strong>{{gSel.tip}}</span></div><div style=\"display: flex; flex-wrap: wrap; gap: 10px; margin-top: 6px\"><a href=\"{{gSel.wa}}\" target=\"_blank\" rel=\"noopener\" class=\"btn\" style=\"text-decoration: none\">Je veux y aller</a><a href=\"{{gSel.map}}\" target=\"_blank\" rel=\"noopener\" class=\"btn ghost\" style=\"text-decoration: none; color: #0B1F3A; border-color: rgba(11,31,58,.35)\">Voir sur la carte</a></div></div></div></div></sc-if><section id=\"ayana\" aria-labelledby=\"h-eng\" style=\"padding: clamp(56px,8vw,110px) 0; background: #0B1F3A; color: #F6F1E7\"><div class=\"wrap split\"><div class=\"ayana\" aria-hidden=\"true\"><span class=\"serif\">FCP</span><span class=\"eb\" style=\"font-size: 10px; color: rgba(246,241,231,.75)\">Ayana \u00b7 assistante IA</span></div><div style=\"display: flex; flex-direction: column; gap: 16px; max-width: 560px\"><span class=\"eb\" style=\"color: #C9A867\">Votre interlocuteur</span><h2 id=\"h-eng\" class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4vw,50px); line-height: 1.05\">Ayana pr\u00e9pare<br><em style=\"color: #C9A867\">votre s\u00e9jour au Br\u00e9sil.</em></h2><p style=\"margin: 0; font-size: 16px; font-weight: 300; line-height: 1.7; color: rgba(246,241,231,.82)\">L\u2019assistante IA de la Maison vous r\u00e9pond \u00e0 toute heure, en fran\u00e7ais, en anglais et en portugais, et pr\u00e9pare votre demande avec vous. Votre proposition est ensuite con\u00e7ue et valid\u00e9e par la Maison, qui reste \u00e0 vos c\u00f4t\u00e9s jusqu\u2019au retour.</p><sc-for list=\"{{eng}}\" as=\"e\" hint-placeholder-count=\"4\"><div style=\"display: flex; gap: 14px; padding-top: 14px; border-top: 1px solid rgba(246,241,231,.12)\"><span style=\"color: #C9A867; flex: 0 0 auto\">\u2726</span><span style=\"display: flex; flex-direction: column; gap: 4px\"><strong style=\"font-weight: 500; font-size: 15px\">{{e.t}}</strong><span style=\"font-size: 14px; font-weight: 300; line-height: 1.6; color: rgba(246,241,231,.75)\">{{e.d}}</span></span></div></sc-for><div style=\"display: flex; flex-wrap: wrap; gap: 12px; margin-top: 8px\"><button type=\"button\" onClick=\"{{openDem}}\" class=\"btn\">Pr\u00e9parer mon s\u00e9jour</button><a href=\"{{waUrl}}\" target=\"_blank\" rel=\"noopener\" class=\"btn ghost\" style=\"color: #F6F1E7\">\u00c9crire sur WhatsApp</a></div><p style=\"margin: 0; font-size: 12px; font-weight: 300; color: rgba(246,241,231,.62)\">Ayana est une intelligence artificielle. Un membre de la Maison peut prendre le relais \u00e0 tout moment. Sans engagement.</p></div></div></section><section aria-labelledby=\"h-arr\" style=\"background: #050E1F; color: #F6F1E7; padding: clamp(56px,8vw,110px) 0\">\n<div class=\"wrap\" style=\"display: flex; flex-direction: column; gap: clamp(28px,4vw,48px)\">\n<div style=\"display: flex; flex-direction: column; gap: 12px; max-width: 720px\"><span class=\"eb\" style=\"color: #C9A867\">Comment \u00e7a se passe</span><h2 id=\"h-arr\" class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4vw,52px); line-height: 1.05\">De votre demande<br><em style=\"color: #C9A867\">\u00e0 votre arriv\u00e9e.</em></h2></div>\n<ol class=\"rail\" style=\"list-style: none; margin: 0; padding: 0\"><sc-for list=\"{{steps}}\" as=\"s\" hint-placeholder-count=\"4\"><li style=\"display: flex; flex-direction: column; gap: 12px; padding: 24px 22px; border: 1px solid rgba(201,168,103,.28); border-radius: 4px; background: rgba(246,241,231,.03)\"><span class=\"serif\" style=\"font-size: 40px; line-height: 1; color: #C9A867\">{{s.n}}</span><span style=\"font-size: 17px\">{{s.t}}</span><span style=\"font-size: 14px; font-weight: 300; line-height: 1.6; color: rgba(246,241,231,.78)\">{{s.d}}</span></li></sc-for></ol>\n</div>\n</section><section id=\"questions\" aria-labelledby=\"h-faq\" style=\"background: #FFFFFF; padding: clamp(56px,8vw,110px) 0\">\n<div class=\"wrap\" style=\"display: flex; flex-wrap: wrap; gap: clamp(24px,5vw,80px)\">\n<div style=\"flex: 1 1 300px; display: flex; flex-direction: column; gap: 12px\"><span class=\"eb\" style=\"color: #7A5C2B\">Questions fr\u00e9quentes</span><h2 id=\"h-faq\" class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4vw,52px); line-height: 1.05\">Tout savoir sur le Br\u00e9sil.</h2></div>\n<div style=\"flex: 2 1 480px; display: flex; flex-direction: column\"><sc-for list=\"{{faq}}\" as=\"f\" hint-placeholder-count=\"5\"><details style=\"border-top: 1px solid rgba(11,31,58,.12); padding: 18px 0\"><summary style=\"display: flex; justify-content: space-between; gap: 16px; font-size: 17px\"><span>{{f.q}}</span><span style=\"color: #7A5C2B\">+</span></summary><p style=\"margin: 12px 0 0; font-size: 15px; font-weight: 300; line-height: 1.65; color: rgba(11,31,58,.78)\">{{f.a}}</p></details></sc-for></div>\n</div>\n</section><section aria-labelledby=\"h-dest\" style=\"padding: clamp(56px,8vw,100px) 0\"><div class=\"wrap\" style=\"display: flex; flex-direction: column; gap: 28px\"><div style=\"display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 16px\"><div style=\"display: flex; flex-direction: column; gap: 10px\"><span class=\"eb\" style=\"color: #7A5C2B\">Nos autres destinations</span><h2 id=\"h-dest\" class=\"serif\" style=\"margin: 0; font-size: clamp(30px,3.6vw,46px); line-height: 1.05\">La m\u00eame exigence, <em style=\"color: #7A5C2B\">ailleurs.</em></h2></div><a href=\"/destinations/\" class=\"lnk\" style=\"text-decoration: none\">Toutes les destinations \u2192</a></div><div class=\"odest\"><sc-for list=\"{{others}}\" as=\"o\" hint-placeholder-count=\"3\"><a href=\"{{o.h}}\" class=\"od\"><img decoding=\"async\" src=\"{{o.img}}\" alt=\"{{o.alt}}\" loading=\"lazy\"><span class=\"serif\" style=\"font-size: 26px; line-height: 1.15\">{{o.n}}</span><span style=\"font-size: 13px; font-weight: 300; color: rgba(11,31,58,.72)\">{{o.s}}</span></a></sc-for></div></div></section><section style=\"position: relative; color: #F6F1E7; overflow: hidden\">\n<img decoding=\"async\" src=\"https://cdn.jsdelivr.net/gh/LUD973/horizon@2f423eab6aa645b9bfe0c5cd3bfda661927ae074/site/home-v3/img/cta.webp\" alt=\"\" style=\"position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover\">\n<div style=\"position: absolute; inset: 0; background: rgba(5,14,31,.72)\"></div>\n<div class=\"wrap\" style=\"position: relative; padding-top: clamp(64px,9vw,120px); padding-bottom: clamp(64px,9vw,120px); display: flex; flex-direction: column; align-items: center; text-align: center; gap: 18px\"><span class=\"eb\" style=\"color: #C9A867\">French Class Prestige</span><p class=\"serif\" style=\"margin: 0; font-size: clamp(32px,4.4vw,56px); line-height: 1.05\">O\u00f9 vous emm\u00e8ne<br><em style=\"color: #C9A867\">votre prochain voyage ?</em></p><div style=\"display: flex; flex-wrap: wrap; gap: 12px; justify-content: center\"><button type=\"button\" onClick=\"{{openDem}}\" class=\"btn\">Pr\u00e9parer mon s\u00e9jour</button><a href=\"{{waUrl}}\" target=\"_blank\" rel=\"noopener\" class=\"btn ghost\" style=\"color: #F6F1E7\">\u00c9crire sur WhatsApp</a></div></div>\n</section><footer style=\"background: #050E1F; color: rgba(246,241,231,.75); padding: 40px 0 120px; font-size: 13px\"><div class=\"wrap\" style=\"display: flex; flex-wrap: wrap; gap: 16px 40px; justify-content: space-between\"><span>French Class Prestige \u00b7 60 rue Fran\u00e7ois 1er, 75008 Paris</span><span><a href=\"/mentions-legales/\" style=\"color: inherit\">Mentions l\u00e9gales</a> \u00b7 <a href=\"/conditions-de-reservation/\" style=\"color: inherit\">Conditions</a> \u00b7 <a href=\"/politique-de-confidentialite/\" style=\"color: inherit\">Confidentialit\u00e9</a></span></div></footer>\n\n<sc-if value=\"{{dem.open}}\" hint-placeholder-val=\"{{false}}\"><div role=\"dialog\" aria-modal=\"true\" aria-label=\"Pr\u00e9parer mon s\u00e9jour au Br\u00e9sil\" class=\"dm-ov\"><div class=\"dm\">\n<div class=\"dm-top\"><sc-if value=\"{{dem.canBack}}\" hint-placeholder-val=\"{{false}}\"><button type=\"button\" onClick=\"{{dem.back}}\" aria-label=\"Retour\" class=\"dm-ic\">\u2039</button></sc-if><sc-if value=\"{{dem.noBack}}\" hint-placeholder-val=\"{{true}}\"><span class=\"dm-ic\"></span></sc-if><span class=\"eb\" style=\"font-size: 10px; color: rgba(246,241,231,.75)\">Br\u00e9sil \u00b7 Votre s\u00e9jour</span><button type=\"button\" onClick=\"{{dem.close}}\" aria-label=\"Fermer\" class=\"dm-ic\">\u00d7</button></div>\n<div class=\"dm-pg\"><span style=\"width: {{dem.progress}}\"></span></div>\n<div class=\"dm-body\">\n\n<sc-if value=\"{{dem.s0}}\" hint-placeholder-val=\"{{true}}\">\n<span class=\"eb\" style=\"color: #C9A867; margin-top: 12px\">French Class Prestige</span>\n<h2 class=\"dm-h\" style=\"font-size: 40px\">Pr\u00e9parons votre s\u00e9jour au Br\u00e9sil.</h2>\n<p class=\"dm-p\">Une dizaine de questions, chacune d\u2019un geste. Comptez deux minutes. La Maison revient vers vous avec une proposition sur mesure.</p>\n<div class=\"dm-box\"><span><span class=\"eb\" style=\"display: block; font-size: 10px; color: #C9A867\">Destination</span>Br\u00e9sil</span><a href=\"/destinations/\" style=\"color: #C9A867; font-size: 13px\">Autre destination</a></div>\n<p class=\"dm-p\" style=\"font-size: 13px\">Sans engagement, aucun paiement \u00e0 ce stade.</p>\n</sc-if>\n\n<sc-if value=\"{{dem.isSingle}}\" hint-placeholder-val=\"{{false}}\">\n<h2 class=\"dm-h\">{{dem.title}}</h2>\n<p class=\"dm-p\">{{dem.hint}}</p>\n<sc-for list=\"{{dem.opts}}\" as=\"o\" hint-placeholder-count=\"4\"><button type=\"button\" onClick=\"{{o.pick}}\" aria-pressed=\"{{o.pressed}}\" class=\"dm-opt {{o.cls}}\"><span>{{o.label}}</span><small>{{o.sub}}</small></button></sc-for>\n</sc-if>\n\n<sc-if value=\"{{dem.s3}}\" hint-placeholder-val=\"{{false}}\">\n<h2 class=\"dm-h\">Quand souhaitez-vous partir ?</h2>\n<div class=\"dm-g2\"><sc-for list=\"{{dem.modes}}\" as=\"o\" hint-placeholder-count=\"2\"><button type=\"button\" onClick=\"{{o.pick}}\" aria-pressed=\"{{o.pressed}}\" class=\"dm-chip {{o.cls}}\" style=\"min-height: 48px\">{{o.label}}</button></sc-for></div>\n<sc-if value=\"{{dem.precise}}\" hint-placeholder-val=\"{{false}}\">\n<label class=\"dm-in\">D\u00e9part<input type=\"date\" name=\"dm_d1\" min=\"{{dem.today}}\"></label>\n<label class=\"dm-in\">Retour<input type=\"date\" name=\"dm_d2\" min=\"{{dem.today}}\"></label>\n</sc-if>\n<sc-if value=\"{{dem.flex}}\" hint-placeholder-val=\"{{true}}\">\n<p class=\"dm-p\" style=\"color: #F6F1E7; font-size: 15px; margin-top: 6px\">Quels mois vous conviennent ?</p>\n<p class=\"dm-p\" style=\"font-size: 13px\">Plusieurs choix possibles. <span style=\"color: #C9A867\">\u25cf</span> meilleure p\u00e9riode</p>\n<div class=\"dm-g4\"><sc-for list=\"{{dem.months}}\" as=\"m\" hint-placeholder-count=\"12\"><button type=\"button\" onClick=\"{{m.pick}}\" aria-pressed=\"{{m.pressed}}\" class=\"dm-chip {{m.cls}}\">{{m.label}}<span class=\"dot\">{{m.dot}}</span></button></sc-for></div>\n<p class=\"dm-p\" style=\"color: #F6F1E7; font-size: 15px; margin-top: 6px\">Combien de temps ?</p>\n<div class=\"dm-row\"><sc-for list=\"{{dem.durees}}\" as=\"o\" hint-placeholder-count=\"5\"><button type=\"button\" onClick=\"{{o.pick}}\" aria-pressed=\"{{o.pressed}}\" class=\"dm-chip {{o.cls}}\">{{o.label}}</button></sc-for></div>\n</sc-if>\n</sc-if>\n\n<sc-if value=\"{{dem.s4}}\" hint-placeholder-val=\"{{false}}\">\n<h2 class=\"dm-h\">Qui voyage ?</h2>\n<div style=\"border-top: 1px solid rgba(246,241,231,.15)\"><sc-for list=\"{{dem.pax}}\" as=\"t\" hint-placeholder-count=\"3\"><div class=\"dm-cnt\"><span><span style=\"display: block; font-size: 16px\">{{t.label}}</span><span style=\"font-size: 13px; color: rgba(246,241,231,.7)\">{{t.sub}}</span></span><span style=\"display: flex; align-items: center; gap: 14px\"><button type=\"button\" onClick=\"{{t.dec}}\" aria-label=\"Retirer\">\u2212</button><span class=\"serif\" style=\"min-width: 22px; text-align: center; font-size: 26px\">{{t.n}}</span><button type=\"button\" onClick=\"{{t.inc}}\" aria-label=\"Ajouter\" style=\"border-color: #C6A15B; color: #C6A15B\">+</button></span></div></sc-for></div>\n<p class=\"dm-p\" style=\"font-size: 13px\">Nous pr\u00e9voyons le v\u00e9hicule et les si\u00e8ges enfants adapt\u00e9s.</p>\n</sc-if>\n\n<sc-if value=\"{{dem.s7}}\" hint-placeholder-val=\"{{false}}\">\n<h2 class=\"dm-h\">Quelles sont vos envies ?</h2>\n<p class=\"dm-p\">Plusieurs choix possibles.</p>\n<div class=\"dm-g2\"><sc-for list=\"{{dem.envies}}\" as=\"o\" hint-placeholder-count=\"8\"><button type=\"button\" onClick=\"{{o.pick}}\" aria-pressed=\"{{o.pressed}}\" class=\"dm-opt {{o.cls}}\" style=\"min-height: 60px; font-size: 14px\">{{o.label}}</button></sc-for></div>\n</sc-if>\n\n<sc-if value=\"{{dem.s9}}\" hint-placeholder-val=\"{{false}}\">\n<h2 class=\"dm-h\">Vos coordonn\u00e9es</h2>\n<p class=\"dm-p\">Pour vous envoyer votre proposition.</p>\n<div class=\"dm-g2\"><label class=\"dm-in\">Pr\u00e9nom<input type=\"text\" name=\"dm_first\" autocomplete=\"given-name\"></label><label class=\"dm-in\">Nom<input type=\"text\" name=\"dm_last\" autocomplete=\"family-name\"></label></div>\n<label class=\"dm-in\">E-mail<input type=\"email\" name=\"dm_email\" autocomplete=\"email\"></label>\n<label class=\"dm-in\">T\u00e9l\u00e9phone<input type=\"tel\" name=\"dm_phone\" autocomplete=\"tel\" placeholder=\"+33 6 \u2026\"></label>\n<p class=\"dm-p\" style=\"color: #F6F1E7; font-size: 15px; margin-top: 4px\">Comment pr\u00e9f\u00e9rez-vous \u00eatre recontact\u00e9 ?</p>\n<div class=\"dm-row\"><sc-for list=\"{{dem.canaux}}\" as=\"o\" hint-placeholder-count=\"3\"><button type=\"button\" onClick=\"{{o.pick}}\" aria-pressed=\"{{o.pressed}}\" class=\"dm-chip {{o.cls}}\" style=\"flex: 1\">{{o.label}}</button></sc-for></div>\n<label style=\"display: flex; gap: 10px; align-items: flex-start; font-size: 13px; font-weight: 300; line-height: 1.5; color: rgba(246,241,231,.82); cursor: pointer\"><input type=\"checkbox\" name=\"dm_consent\" style=\"width: 18px; height: 18px; margin-top: 2px; accent-color: #C6A15B; flex: 0 0 auto\"><span>J\u2019accepte que French Class Prestige traite ma demande pour me r\u00e9pondre (<a href=\"/politique-de-confidentialite/\" target=\"_blank\" rel=\"noopener\" style=\"color: #C9A867\">confidentialit\u00e9</a>).</span></label>\n<button type=\"button\" onClick=\"{{dem.toggleRecap}}\" aria-expanded=\"{{dem.recapOpen}}\" class=\"dm-recbtn\">Voir mes d\u00e9tails<span>{{dem.recapSign}}</span></button>\n<sc-if value=\"{{dem.recapOpen}}\" hint-placeholder-val=\"{{false}}\"><div><sc-for list=\"{{dem.summary}}\" as=\"r\" hint-placeholder-count=\"8\"><div class=\"dm-rec\"><span style=\"color: rgba(246,241,231,.7)\">{{r.k}}</span><span style=\"text-align: right\">{{r.v}}</span></div></sc-for></div></sc-if>\n</sc-if>\n\n<sc-if value=\"{{dem.s10}}\" hint-placeholder-val=\"{{false}}\">\n<div style=\"margin-top: 24px; width: 56px; height: 56px; border: 1px solid #C6A15B; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #C6A15B\"><svg width=\"24\" height=\"24\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.5\" aria-hidden=\"true\"><path d=\"M5 12.5l4.5 4.5L19 7.5\"/></svg></div>\n<h2 class=\"dm-h\" style=\"font-size: 36px\">Votre demande est entre nos mains.</h2>\n<p class=\"dm-p\" style=\"font-size: 15px; color: rgba(246,241,231,.85)\">Ayana a bien re\u00e7u votre demande et vous recontacte par le moyen choisi. Votre proposition est pr\u00e9par\u00e9e et valid\u00e9e par la Maison.</p>\n<sc-if value=\"{{dem.ref}}\" hint-placeholder-val=\"{{false}}\"><p class=\"dm-p\" style=\"font-size: 13px\">R\u00e9f\u00e9rence : {{dem.ref}}</p></sc-if>\n<div class=\"dm-box\" style=\"justify-content: flex-start; gap: 16px\"><span class=\"ay-s\" aria-hidden=\"true\">FCP</span><span><span style=\"display: block; font-size: 16px\">Ayana</span><span style=\"font-size: 13px; color: rgba(246,241,231,.72)\">Assistante IA de la Maison \u00b7 relais humain \u00e0 tout moment</span></span></div>\n<a href=\"{{dem.wa}}\" target=\"_blank\" rel=\"noopener\" class=\"btn\" style=\"width: 100%\">\u00c9crire sur WhatsApp</a>\n<button type=\"button\" onClick=\"{{dem.close}}\" class=\"dm-skip\">Fermer</button>\n</sc-if>\n\n<sc-if value=\"{{dem.sPro}}\" hint-placeholder-val=\"{{false}}\">\n<h2 class=\"dm-h\">Un d\u00e9placement professionnel ou un \u00e9v\u00e9nement ?</h2>\n<p class=\"dm-p\" style=\"font-size: 15px\">Notre parcours Corporate est fait pour cela : d\u00e9l\u00e9gations, salons, mobilit\u00e9 des dirigeants.</p>\n<a href=\"/corporate/\" class=\"btn\" style=\"width: 100%\">Continuer vers Corporate</a>\n<button type=\"button\" onClick=\"{{dem.back}}\" class=\"dm-skip\">Revenir \u00e0 mon s\u00e9jour</button>\n</sc-if>\n\n</div>\n<sc-if value=\"{{dem.showNext}}\" hint-placeholder-val=\"{{true}}\"><div class=\"dm-foot\"><sc-if value=\"{{dem.err}}\" hint-placeholder-val=\"{{false}}\"><p class=\"dm-err\" role=\"alert\">{{dem.err}}</p></sc-if><button type=\"button\" onClick=\"{{dem.next}}\" class=\"btn\" style=\"width: 100%\">{{dem.nextLabel}}</button><sc-if value=\"{{dem.canSkip}}\" hint-placeholder-val=\"{{false}}\"><button type=\"button\" onClick=\"{{dem.skip}}\" class=\"dm-skip\">Passer cette question</button></sc-if></div></sc-if>\n</div></div></sc-if>\n<div class=\"mob\" style=\"position: fixed; left: 12px; right: 12px; bottom: 12px; z-index: 8; gap: 10px; padding: 8px; border-radius: 999px; background: rgba(5,14,31,.92); box-shadow: 0 12px 30px rgba(5,14,31,.35)\"><button type=\"button\" onClick=\"{{openDem}}\" class=\"btn\" style=\"flex: 1; border-radius: 999px; height: 48px\">{{mobCta}}</button><a href=\"https://wa.me/33656898611\" target=\"_blank\" rel=\"noopener\" aria-label=\"WhatsApp\" style=\"width: 48px; height: 48px; border-radius: 50%; border: 1px solid rgba(201,168,103,.5); display: flex; align-items: center; justify-content: center; color: #C9A867\"><svg width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.5\"><path d=\"M20 11.6a8.4 8.4 0 0 1-12.4 7.4L4 20l1.1-3.5A8.4 8.4 0 1 1 20 11.6z\"/></svg></a></div>\n</div>\n",C:function(DCLogic,FCPV,FCP_API){
class Component extends DCLogic {
  constructor(p) { super(p); this.state = {}; }
  demVals() {
    const S = this.state, self = this;
    const st = (o) => this.setState(o);
    const pad = (n) => String(n).padStart(2, '0');
    const now = new Date(), cm = now.getMonth() + 1, cy = now.getFullYear();
    const iso = (d) => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    const today = iso(now);
    const KINDS = [['sejour', 'Un séjour sur mesure', 'Une ou plusieurs adresses, à votre rythme'], ['itin', 'Un voyage itinérant', 'Plusieurs villes, plusieurs étapes'], ['services', 'Des services sur place', 'Chauffeur, conciergerie, réservations'], ['pro', 'Un déplacement professionnel ou un événement', 'Vous serez orienté vers le parcours Corporate']];
    const STAGES = [['info', 'Je m’informe', 'J’explore les possibilités'], ['plan', 'Je planifie', 'J’ai une idée de période'], ['pret', 'Je suis prêt à partir', 'Je souhaite réserver rapidement']];
    const VOLS = [['oui', 'Oui, avec les vols', 'Préparés avec une agence de voyages partenaire, orchestrés par la Maison'], ['non', 'Non, je m’en occupe', 'La Maison prend le relais à votre arrivée']];
    const OCC = [['noces', 'Lune de miel', ''], ['demande', 'Demande en mariage', ''], ['anniv', 'Anniversaire', ''], ['famille', 'Réunion de famille', ''], ['aucune', 'Aucune occasion particulière', '']];
    const BUDGET = [['b1', 'Moins de 3 000 €', ''], ['b2', '3 000 à 6 000 €', ''], ['b3', '6 000 à 12 000 €', ''], ['b4', '12 000 à 25 000 €', ''], ['b5', '25 000 à 50 000 €', ''], ['b6', '50 000 € et plus', ''], ['parler', 'Je préfère en parler avec la Maison', '']];
    const DUREES = [['we', 'Un week-end'], ['1s', 'Une semaine'], ['2s', 'Deux semaines'], ['plus', 'Plus'], ['nsp', 'Je ne sais pas']];
    const ENVIES = [['gastro', 'Gastronomie'], ['culture', 'Culture et musées'], ['bien', 'Bien-être'], ['plage', 'Plages et détente'], ['nature', 'Nature'], ['nuit', 'Fêtes et vie nocturne'], ['famille', 'En famille'], ['sport', 'Sport']];
    const CANAUX = [['whatsapp', 'WhatsApp'], ['phone', 'Téléphone'], ['email', 'E-mail']];
    const MN = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
    const BEST = [5, 6, 7, 8, 9, 10, 11, 12];
    const step = S.dStep || 0, months = S.dMonths || [], envies = S.dEnvies || [];
    const kind = S.dKind || null, mode = S.dMode || 'flex', canal = S.dCanal || 'whatsapp';
    const ad = S.dAd == null ? 2 : S.dAd, ch = S.dCh || 0, bb = S.dBb || 0;
    const lab = (L, id) => { const f = L.find((x) => x[0] === id); return f ? f[1] : '—'; };
    const one = (L, key, cur) => L.map(([id, label, sub]) => ({ label, sub: sub || '', cls: cur === id ? 'on' : '', pressed: cur === id ? 'true' : 'false', pick: () => st({ [key]: id, dErr: '' }) }));
    const many = (L, key, cur) => L.map(([id, label]) => ({ label, cls: cur.includes(id) ? 'on' : '', pressed: cur.includes(id) ? 'true' : 'false', pick: () => st({ [key]: cur.includes(id) ? cur.filter((x) => x !== id) : cur.concat([id]) }) }));
    const SINGLE = {
      1: ['Que souhaitez-vous ?', 'Votre réponse nous oriente vers la bonne personne.', KINDS, 'dKind'],
      2: ['Où en êtes-vous de votre projet ?', 'Pour vous répondre au bon rythme.', STAGES, 'dStage'],
      5: ['Souhaitez-vous que nous nous occupions aussi des vols ?', 'Vols internationaux depuis Paris ou votre ville.', VOLS, 'dVols'],
      6: ['Voyagez-vous pour une occasion particulière ?', 'Nous préparons alors une attention.', OCC, 'dOcc'],
      8: ['Quel budget envisagez-vous ?', 'Pour tout le groupe, hors vols.', BUDGET, 'dBudget']
    };
    const REQUIRED = { 1: 'dKind', 2: 'dStage', 5: 'dVols', 8: 'dBudget' };
    const sg = SINGLE[step];
    const go = (n) => st({ dStep: n, dErr: '' });
    const quand = () => {
      if (mode === 'precise') { const a = FCPV('dm_d1') || '', b = FCPV('dm_d2') || ''; return a ? ('Du ' + a + (b ? ' au ' + b : '')) : 'Dates précises (à confirmer)'; }
      const m = months.slice().sort((x, y) => x - y).map((x) => MN[x - 1]).join(', ');
      return (m || 'Période libre') + ' · ' + lab(DUREES, S.dDuree);
    };
    const serviceDate = () => {
      if (mode === 'precise' && FCPV('dm_d1')) return FCPV('dm_d1');
      if (months.length) {
        const c = months.map((m) => m === cm ? today : ((m > cm ? cy : cy + 1) + '-' + pad(m) + '-01')).sort();
        return c[0];
      }
      const d = new Date(now.getTime() + 30 * 864e5); return iso(d);
    };
    const summary = () => [
      { k: 'Destination', v: 'Brésil' }, { k: 'Projet', v: lab(KINDS, kind) }, { k: 'Avancement', v: lab(STAGES, S.dStage) },
      { k: 'Quand', v: quand() }, { k: 'Voyageurs', v: ad + ' adulte(s), ' + ch + ' enfant(s), ' + bb + ' bébé(s)' },
      { k: 'Vols', v: lab(VOLS, S.dVols) }, { k: 'Occasion', v: lab(OCC, S.dOcc) },
      { k: 'Envies', v: envies.length ? ENVIES.filter((e) => envies.includes(e[0])).map((e) => e[1]).join(', ') : '—' },
      { k: 'Budget', v: lab(BUDGET, S.dBudget) }
    ];
    const send = () => {
      const first = (FCPV('dm_first') || '').trim(), last = (FCPV('dm_last') || '').trim(), email = (FCPV('dm_email') || '').trim(), phone = (FCPV('dm_phone') || '').trim();
      const err = [];
      if (first.length < 2) err.push('Indiquez votre prénom.');
      if (last.length < 2) err.push('Indiquez votre nom.');
      if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) err.push('Indiquez une adresse e-mail valide.');
      if (phone.replace(/\D/g, '').length < 8) err.push('Indiquez un numéro de téléphone joignable.');
      if (!FCPV('dm_consent')) err.push('Merci d’accepter le traitement de votre demande.');
      if (mode === 'precise' && FCPV('dm_d1') && FCPV('dm_d1') < today) err.push('La date de départ doit être aujourd’hui ou ultérieure.');
      if (err.length) { st({ dErr: err.join(' ') }); return; }
      const lines = ['Demande de séjour · page Brésil'].concat(summary().map((r) => r.k + ' : ' + r.v));
      if (mode !== 'precise') lines.push('Date indicative, à préciser avec le client.');
      const payload = {
        _fcp_nonce: '', category: 'private', subcategory: kind === 'services' ? 'conciergerie' : 'voyage', locale: 'fr', profile: 'individual',
        first_name: first, last_name: last, email: email, phone: phone, service_date: serviceDate(), service_time: '',
        origin: kind === 'services' ? 'Conciergerie' : 'Voyage sur mesure', destination: 'Brésil', passengers: Math.max(1, ad + ch + bb),
        luggage: '', flight_number: '', train_number: '', range: '', preferred_channel: canal,
        message: lines.join('  •  ').slice(0, 1500), consent_processing: '1', consent_marketing: '', company_website: ''
      };
      st({ dBusy: true, dErr: '' });
      FCP_API.sendTravel(this, payload).then((o) => {
        if (o.ok && o.j && o.j.success) { this.state.dKey = null; st({ dBusy: false, dStep: 10, dRef: o.j.reference || '', dWa: o.j.whatsapp_url || '' }); }
        else if (o.status === 422 && o.j && o.j.errors) { const m = []; for (const f in o.j.errors) m.push(o.j.errors[f]); st({ dBusy: false, dErr: m.join(' ') }); }
        else st({ dBusy: false, dErr: (o.j && o.j.message) || 'L’envoi n’a pas abouti. Réessayez, ou écrivez-nous sur WhatsApp.' });
      }).catch(() => st({ dBusy: false, dErr: 'Connexion interrompue. Réessayez, ou écrivez-nous sur WhatsApp.' }));
    };
    const next = () => {
      if (S.dBusy) return;
      if (REQUIRED[step] && !S[REQUIRED[step]]) { st({ dErr: 'Choisissez une réponse pour continuer.' }); return; }
      if (step === 1 && kind === 'pro') { go(11); return; }
      if (step === 3 && mode === 'precise' && !FCPV('dm_d1')) { st({ dErr: 'Indiquez votre date de départ, ou choisissez « Pas de date précise ».' }); return; }
      if (step === 9) { send(); return; }
      go(step + 1);
    };
    const close = () => { try { document.documentElement.style.overflow = ''; } catch (e) {} st({ dOpen: false }); };
    const wa = S.dWa || ('https://wa.me/33656898611?text=' + encodeURIComponent('Bonjour French Class Prestige, je viens d’envoyer une demande de séjour au Brésil' + (S.dRef ? ' (référence ' + S.dRef + ')' : '') + '.'));
    const counter = (key, label, sub, min, val) => ({ label, sub, n: val, dec: () => st({ [key]: Math.max(min, val - 1) }), inc: () => st({ [key]: Math.min(20, val + 1) }) });
    return {
      open: !!S.dOpen, close, today,
      s0: step === 0, s3: step === 3, s4: step === 4, s7: step === 7, s9: step === 9, s10: step === 10, sPro: step === 11,
      canBack: step > 0 && step < 10, noBack: !(step > 0 && step < 10),
      back: () => go(step === 11 ? 1 : step - 1),
      progress: Math.round(Math.min(step, 9) / 9 * 100) + '%',
      showNext: step < 10, next, skip: () => go(step + 1), canSkip: step === 6 || step === 7,
      nextLabel: S.dBusy ? 'Envoi en cours…' : (step === 0 ? 'Commencer' : (step === 9 ? 'Envoyer ma demande' : 'Continuer')),
      err: S.dErr || '',
      isSingle: !!sg, title: sg ? sg[0] : '', hint: sg ? sg[1] : '', opts: sg ? one(sg[2], sg[3], S[sg[3]]) : [],
      modes: one([['precise', 'J’ai des dates', ''], ['flex', 'Pas de date précise', '']], 'dMode', mode),
      precise: mode === 'precise', flex: mode !== 'precise',
      months: MN.map((n, i) => { const m = i + 1, on = months.includes(m); return { label: n, dot: BEST.includes(m) && !on ? ' ●' : '', cls: on ? 'on' : '', pressed: on ? 'true' : 'false', pick: () => st({ dMonths: on ? months.filter((x) => x !== m) : months.concat([m]) }) }; }),
      durees: one(DUREES, 'dDuree', S.dDuree),
      pax: [counter('dAd', 'Adultes', '12 ans et plus', 1, ad), counter('dCh', 'Enfants', '2 à 11 ans', 0, ch), counter('dBb', 'Bébés', 'Moins de 2 ans', 0, bb)],
      envies: many(ENVIES, 'dEnvies', envies), canaux: one(CANAUX, 'dCanal', canal),
      recapOpen: !!S.dRecap, recapSign: S.dRecap ? '−' : '+', toggleRecap: () => st({ dRecap: !S.dRecap }),
      summary: summary(), ref: S.dRef || '', wa
    };
  }
  renderVals() {
    const home = (typeof window !== 'undefined' && window.FCP_HOME_URL) || '/';
    const proj = () => { try { document.documentElement.style.overflow = 'hidden'; } catch (e) {} this.setState({ dOpen: true, dErr: '', dStep: this.state.dStep === 10 ? 0 : (this.state.dStep || 0) }); };
    return {
      nav: [{ l: "Corporate", h: "/corporate/" }, { l: "Private", h: "/private/" }, { l: "Partner Hub", h: "/partenaires/" }, { l: "Destinations", h: "/destinations/" }, { l: "Expériences", h: "/experiences/" }, { l: "La Maison", h: "/la-maison/" }],
      proofs: ["Un seul interlocuteur", "Partenaires choisis", "Programme sur mesure", "Discrétion"],
      svc: [{"t": "Accueil à l’aéroport", "d": "À votre arrivée à Rio, São Paulo, Fortaleza ou Belém, votre chauffeur vous attend.", "href": false, "link": ""}, {"t": "Chauffeur à disposition", "d": "Pour vos rendez-vous, vos sorties et vos déplacements entre les villes.", "href": false, "link": ""}, {"t": "Conciergerie", "d": "Tables, billets et demandes particulières : la Maison s’en occupe, avant et pendant votre séjour.", "href": "/conciergerie/", "link": "Découvrir la conciergerie"}, {"t": "Le Nordeste", "d": "Fortaleza, Cumbuco, Jericoacoara : transferts et séjours sur la côte.", "href": false, "link": ""}, {"t": "Expériences", "d": "Excursions, tables, sorties en mer : réservées par la Maison.", "href": false, "link": ""}, {"t": "Voyages d’affaires", "d": "Rendez-vous, déplacements entre les villes, accueil de délégations.", "href": false, "link": ""}],
      ...(() => { const S = this.state; const D = [{"c": "voir", "cat": "À voir", "n": "Le Christ Rédempteur", "p": "Rio de Janeiro", "d": "Au sommet du Corcovado, toute la baie à vos pieds.", "tip": "Montez tôt le matin, avant la foule et la brume : votre chauffeur vous dépose au départ du train ou des navettes.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-27914780.jpg", "credit": "", "z": "Rio", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20Christ%20R%C3%A9dempteur%2C%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20Christ%20R%C3%A9dempteur%20%28Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "voir", "cat": "À voir", "n": "Le Pain de Sucre", "p": "Rio de Janeiro", "d": "En téléphérique, idéalement au coucher du soleil.", "tip": "Le dernier téléphérique au coucher du soleil est le plus beau moment. La Maison réserve vos billets.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-1042437.jpg", "credit": "", "z": "Rio", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20Pain%20de%20Sucre%2C%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20Pain%20de%20Sucre%20%28Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "voir", "cat": "À voir", "n": "L’escalier Selarón", "p": "Rio de Janeiro", "d": "Les marches de céramique entre Lapa et Santa Teresa.", "tip": "À combiner avec une balade dans Santa Teresa et un déjeuner sur les hauteurs.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-38362414.jpg", "credit": "", "z": "Rio", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=L%E2%80%99escalier%20Selar%C3%B3n%2C%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20L%E2%80%99escalier%20Selar%C3%B3n%20%28Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "voir", "cat": "À voir", "n": "Le marché Ver-o-Peso", "p": "Belém", "d": "Le grand marché amazonien, au bord de la baie.", "tip": "Le matin, pour l’arrivée des bateaux et des fruits amazoniens. Un guide local peut vous accompagner.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-796581.jpg", "credit": "", "z": "Belém", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20march%C3%A9%20Ver-o-Peso%2C%20Bel%C3%A9m", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20march%C3%A9%20Ver-o-Peso%20%28Bel%C3%A9m%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "voir", "cat": "À voir", "n": "La lagune du Paradis", "p": "Jericoacoara", "d": "Eaux turquoise et hamacs posés sur l’eau.", "tip": "La lagune est à une trentaine de minutes du village, en buggy ou en 4×4 avec chauffeur.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-18726334.jpg", "credit": "", "z": "Nordeste", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20lagune%20du%20Paradis%2C%20Jericoacoara", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20lagune%20du%20Paradis%20%28Jericoacoara%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "Lasai", "p": "Rio de Janeiro", "d": "Deux étoiles Michelin, les légumes au cœur de l’assiette.", "tip": "Menu dégustation, réservation plusieurs semaines à l’avance : confiez-la nous dès votre projet.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-29101361.jpg", "credit": "", "z": "Rio", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Lasai%2C%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Lasai%20%28Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "Oro", "p": "Rio de Janeiro", "d": "Deux étoiles Michelin, la cuisine brésilienne contemporaine.", "tip": "Une expérience de soirée. Votre chauffeur vous attend à la sortie.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-5779787.jpg", "credit": "", "z": "Rio", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Oro%2C%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Oro%20%28Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "Madame Olympe", "p": "Rio de Janeiro", "d": "La table de Claude Troisgros, étoilée en 2026.", "tip": "La cuisine d’un grand nom franco-brésilien, dans une maison élégante.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-17294773.jpg", "credit": "", "z": "Rio", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Madame%20Olympe%2C%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Madame%20Olympe%20%28Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "Tuju et Evvai", "p": "São Paulo", "d": "Les premiers trois étoiles Michelin du Brésil.", "tip": "Les deux tables les plus recherchées du pays : la Maison s’occupe des réservations.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-28052916.jpg", "credit": "", "z": "São Paulo", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Tuju%20et%20Evvai%2C%20S%C3%A3o%20Paulo", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Tuju%20et%20Evvai%20%28S%C3%A3o%20Paulo%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "D.O.M.", "p": "São Paulo", "d": "La table d’Alex Atala, deux étoiles Michelin.", "tip": "Une institution de la cuisine brésilienne contemporaine, à découvrir au moins une fois.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-36430088.jpg", "credit": "", "z": "São Paulo", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=D.O.M.%2C%20S%C3%A3o%20Paulo", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20D.O.M.%20%28S%C3%A3o%20Paulo%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "table", "cat": "À table", "n": "Remanso do Peixe", "p": "Belém", "d": "Cuisine amazonienne de la famille Castanho.", "tip": "Le meilleur des poissons d’Amazonie, dans une ambiance détendue.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-36957557.jpg", "credit": "", "z": "Belém", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Remanso%20do%20Peixe%2C%20Bel%C3%A9m", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Remanso%20do%20Peixe%20%28Bel%C3%A9m%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "vivre", "cat": "À vivre", "n": "Une soirée de samba", "p": "Lapa, Rio de Janeiro", "d": "Musique live dans les bars du quartier.", "tip": "Les soirées commencent tard : votre chauffeur reste disponible pour le retour.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-34021178.jpg", "credit": "", "z": "Rio", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Une%20soir%C3%A9e%20de%20samba%2C%20Lapa%2C%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Une%20soir%C3%A9e%20de%20samba%20%28Lapa%2C%20Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "vivre", "cat": "À vivre", "n": "La baie en voilier", "p": "Rio de Janeiro", "d": "Une demi-journée sur la baie de Guanabara.", "tip": "Bateau privé à la demi-journée, avec baignade selon la météo.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-18337868.jpg", "credit": "", "z": "Rio", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=La%20baie%20en%20voilier%2C%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20La%20baie%20en%20voilier%20%28Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "vivre", "cat": "À vivre", "n": "Le MASP et l’avenue Paulista", "p": "São Paulo", "d": "Le grand musée d’art de l’Amérique latine.", "tip": "Le dimanche, l’avenue devient piétonne. Le MASP est fermé le lundi.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-2529048.jpg", "credit": "", "z": "São Paulo", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20MASP%20et%20l%E2%80%99avenue%20Paulista%2C%20S%C3%A3o%20Paulo", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20MASP%20et%20l%E2%80%99avenue%20Paulista%20%28S%C3%A3o%20Paulo%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "vivre", "cat": "À vivre", "n": "Le kitesurf", "p": "Cumbuco", "d": "L’un des meilleurs spots de la côte du Ceará.", "tip": "Cours ou location de matériel avec des écoles sélectionnées, selon votre niveau.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-10089234.jpg", "credit": "", "z": "Nordeste", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20kitesurf%2C%20Cumbuco", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20kitesurf%20%28Cumbuco%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "vivre", "cat": "À vivre", "n": "Le coucher de soleil sur la dune", "p": "Jericoacoara", "d": "Le rendez-vous de tout le village, chaque soir.", "tip": "Arrivez une demi-heure avant le coucher du soleil pour trouver votre place.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-6889711.jpg", "credit": "", "z": "Nordeste", "m": null, "map": "https://www.google.com/maps/search/?api=1&query=Le%20coucher%20de%20soleil%20sur%20la%20dune%2C%20Jericoacoara", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20coucher%20de%20soleil%20sur%20la%20dune%20%28Jericoacoara%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "agenda", "cat": "Agenda", "n": "Le Carnaval de Rio", "p": "Février · Rio de Janeiro", "d": "Les défilés des écoles de samba au Sambodrome.", "tip": "Loges et places au Sambodrome se réservent des mois à l’avance : parlez-nous-en tôt.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-31089885.jpg", "credit": "", "z": "Rio", "m": [2], "map": "https://www.google.com/maps/search/?api=1&query=Le%20Carnaval%20de%20Rio%2C%20F%C3%A9vrier%20%C2%B7%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20Carnaval%20de%20Rio%20%28F%C3%A9vrier%20%C2%B7%20Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "agenda", "cat": "Agenda", "n": "Les fêtes de la Saint-Jean", "p": "Juin · Nordeste", "d": "Les Festas Juninas, musique forró et danses populaires.", "tip": "Les plus belles fêtes ont lieu dans le Nordeste, autour de Fortaleza.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-9211779.jpg", "credit": "", "z": "Nordeste", "m": [6], "map": "https://www.google.com/maps/search/?api=1&query=Les%20f%C3%AAtes%20de%20la%20Saint-Jean%2C%20Juin%20%C2%B7%20Nordeste", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Les%20f%C3%AAtes%20de%20la%20Saint-Jean%20%28Juin%20%C2%B7%20Nordeste%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "agenda", "cat": "Agenda", "n": "Le Círio de Nazaré", "p": "Octobre · Belém", "d": "L’une des plus grandes processions religieuses du monde.", "tip": "Le deuxième dimanche d’octobre : nous organisons votre point de vue et vos déplacements.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-28664275.jpg", "credit": "", "z": "Belém", "m": [10], "map": "https://www.google.com/maps/search/?api=1&query=Le%20C%C3%ADrio%20de%20Nazar%C3%A9%2C%20Octobre%20%C2%B7%20Bel%C3%A9m", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20C%C3%ADrio%20de%20Nazar%C3%A9%20%28Octobre%20%C2%B7%20Bel%C3%A9m%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "agenda", "cat": "Agenda", "n": "Le Grand Prix de São Paulo", "p": "Novembre · Interlagos", "d": "La Formule 1 sur le circuit d’Interlagos.", "tip": "Billets et transferts organisés : le trafic est dense les jours de course.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-28680795.jpg", "credit": "", "z": "São Paulo", "m": [11], "map": "https://www.google.com/maps/search/?api=1&query=Le%20Grand%20Prix%20de%20S%C3%A3o%20Paulo%2C%20Novembre%20%C2%B7%20Interlagos", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20Grand%20Prix%20de%20S%C3%A3o%20Paulo%20%28Novembre%20%C2%B7%20Interlagos%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}, {"c": "agenda", "cat": "Agenda", "n": "Le Réveillon de Copacabana", "p": "31 décembre · Rio de Janeiro", "d": "Le feu d’artifice du Nouvel An sur la plage.", "tip": "Tradition : s’habiller en blanc. Nous réservons une terrasse ou un hôtel avec vue.", "img": "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-33180625.jpg", "credit": "", "z": "Rio", "m": [12], "map": "https://www.google.com/maps/search/?api=1&query=Le%20R%C3%A9veillon%20de%20Copacabana%2C%2031%20d%C3%A9cembre%20%C2%B7%20Rio%20de%20Janeiro", "wa": "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20aller%20%C3%A0%20%3A%20Le%20R%C3%A9veillon%20de%20Copacabana%20%2831%20d%C3%A9cembre%20%C2%B7%20Rio%20de%20Janeiro%29.%20Pouvez-vous%20l%E2%80%99organiser%20%3F"}];
        const gc = S.gc || 'all'; const C = [["all", "Tout"], ["voir", "À voir"], ["table", "À table"], ["vivre", "À vivre"], ["agenda", "Agenda"]];
        const sc = (d) => () => { const t = typeof document !== 'undefined' && document.getElementById('gtrack'); if (t) t.scrollBy({ left: d * t.clientWidth * 0.8, behavior: 'smooth' }); };
        const list = D.map((x, i) => ({ x, i })).filter(o => gc === 'all' || o.x.c === gc).map(o => ({ ...o.x, open: () => this.setState({ gi: o.i }) }));
        return { gChips: C.map(c => ({ label: c[1], sel: gc === c[0] ? 'true' : 'false', bg: gc === c[0] ? '#C6A15B' : 'transparent', fg: gc === c[0] ? '#0B1F3A' : '#F6F1E7', pick: () => { this.setState({ gc: c[0] }); const t = typeof document !== 'undefined' && document.getElementById('gtrack'); if (t) t.scrollLeft = 0; } })),
          gItems: list, gLeft: sc(-1), gRight: sc(1), gOpen: S.gi != null, gSel: S.gi != null ? D[S.gi] : D[0], gClose: () => this.setState({ gi: null }) }; })(),
      eng: [{"t": "Une seule demande", "d": "Mobilité, réservations, expériences : tout passe par la Maison."}, {"t": "Des partenaires choisis", "d": "Chauffeurs, guides et hôtes sélectionnés au standard de la Maison."}, {"t": "Un carnet de séjour", "d": "Horaires, adresses et contacts réunis en un seul endroit."}, {"t": "La continuité", "d": "Vos préférences vous suivent, de Paris à votre destination."}],
      steps: [{"n": "01", "t": "Votre projet", "d": "Vos dates, vos lieux, vos envies : quelques lignes suffisent."}, {"n": "02", "t": "La proposition", "d": "La Maison vous adresse un programme et un tarif clair."}, {"n": "03", "t": "La confirmation", "d": "Chauffeurs, réservations et horaires sont confirmés avant votre départ."}, {"n": "04", "t": "Le séjour", "d": "Ayana et la Maison restent joignables du début à la fin."}],
      faq: [{"q": "Où intervenez-vous au Brésil ?", "a": "À Rio de Janeiro, São Paulo, Fortaleza, Jericoacoara, Cumbuco et Belém. Pour une autre ville, demandez-nous."}, {"q": "Les prix sont-ils affichés ?", "a": "Non. Chaque séjour fait l’objet d’un tarif sur mesure, établi selon vos dates, vos trajets et vos réservations."}, {"q": "Qui s’occupe de vous sur place ?", "a": "Des partenaires locaux sélectionnés par la Maison. Vous ne traitez qu’avec la Maison, qui coordonne chaque prestation."}, {"q": "Faut-il un visa pour aller au Brésil ?", "a": "Non, pour un séjour touristique de 90 jours au plus sur une période de 180 jours. Il faut un passeport valide, de préférence six mois après votre retour, et un billet retour. Vérifiez les conditions à jour sur France Diplomatie avant de partir."}, {"q": "Quelle est la meilleure période ?", "a": "À Rio, de mai à octobre : la chaleur est plus douce et les pluies plus rares. Sur la côte du Ceará (Fortaleza, Cumbuco, Jericoacoara), la saison sèche va de juillet à décembre, avec le vent idéal pour le kitesurf."}, {"q": "Combien de temps à l’avance réserver ?", "a": "Idéalement quelques semaines avant votre départ, surtout en haute saison. Pour un simple transfert, quelques jours suffisent souvent."}],
      waUrl: "https://wa.me/33656898611?text=Bonjour%20French%20Class%20Prestige%2C%20je%20souhaite%20organiser%20un%20s%C3%A9jour%20au%20Br%C3%A9sil.",
      homeUrl: home, bookTop: proj, openBk: proj, openDem: proj, dem: this.demVals(), topCta: "Préparer mon séjour", mobCta: "Préparer mon séjour",
      rep: [{ k: "Vol depuis Paris", v: "≈ 11 h 30 direct", s: "Paris – Rio de Janeiro" }, { k: "Décalage", v: "– 4 h à – 5 h", s: "Selon la saison à Paris" }, { k: "Monnaie", v: "Le réal brésilien", s: "La carte est acceptée presque partout" }, { k: "Formalités", v: "Sans visa, 90 jours", s: "Passeport valide et billet retour" }],
      months: ["J", "F", "M", "A", "M", "J", "J", "A", "S", "O", "N", "D"].map((l, i) => ({ l, c: i >= 4 ? "#C6A15B" : "rgba(246,241,231,.18)" })),
      anch: [{ l: "Présentation", h: "#presentation" }, { l: "Votre séjour", h: "#sejour" }, { l: "Sélection de la Maison", h: "#selection" }, { l: "Ayana", h: "#ayana" }, { l: "Questions", h: "#questions" }],
      temps: [
        { n: "01", cls: "", t: "Rio de Janeiro, la baie et ses quartiers", d: "Du Corcovado aux ruelles de Santa Teresa, un chauffeur vous attend à chaque étape, et la Maison réserve vos tables et vos sorties en mer.", img: "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-27914780.jpg", alt: "Le Christ Rédempteur au-dessus de Rio de Janeiro" },
        { n: "02", cls: "rev", t: "São Paulo, les affaires et les grandes tables", d: "Rendez-vous, délégations, dîners étoilés : vos déplacements dans la plus grande ville du pays, réglés à la minute.", img: "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-2529048.jpg", alt: "Le MASP sur l’avenue Paulista à São Paulo" },
        { n: "03", cls: "", t: "Le Nordeste, la côte du Ceará", d: "Fortaleza, Cumbuco, Jericoacoara : transferts sur la côte, séjours au bord de l’eau et lagunes turquoise. La saison sèche, de juillet à décembre, est la plus belle.", img: "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-18726334.jpg", alt: "La lagune du Paradis près de Jericoacoara" },
        { n: "04", cls: "rev", t: "Belém, la porte de l’Amazonie", d: "Le marché Ver-o-Peso, la cuisine amazonienne, la baie de Guajará : l’Amazonie commence aux portes de la ville.", img: "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-guide-796581.jpg", alt: "Le marché Ver-o-Peso à Belém" }
      ],
      others: [
        { n: "Europe", s: "Londres, Genève et sur demande", h: "/destinations/europe/", img: "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-geneve.jpg", alt: "Genève, la rade" },
        { n: "Guyane", s: "Cayenne, Kourou, Saint-Laurent-du-Maroni", h: "/destinations/guyane/", img: "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-cayenne-place-des-palmistes.jpg", alt: "La place des Palmistes à Cayenne" },
        { n: "Martinique et Guadeloupe", s: "Fort-de-France, Pointe-à-Pitre", h: "/destinations/antilles/", img: "https://www.frenchclassprestige.com/wp-content/uploads/2026/12/fcp-martinique.jpg", alt: "La Martinique" }
      ],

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
  sendTravel: function (comp, payload) {
    var key = comp.state.dKey || uuid(); comp.state.dKey = key;
    return getToken().then(function (t) {
      payload._fcp_nonce = t;
      return fetch(API_ROOT + 'enquiries', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': key }, body: JSON.stringify(payload) });
    }).then(function (res) { return res.json().then(function (j) { return { ok: res.ok, status: res.status, j: j }; }); });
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
    var k = t.replace(/\s+/g, ' ').trim(); if (!k || !/[A-Za-zÀ-ÿ€]/.test(k)) return null;
    if (MAP.hasOwnProperty(k)) return MAP[k];
    for (var i = 0; i < PAT.length; i++) if (PAT[i][0].test(k)) return k.replace(PAT[i][0], PAT[i][1]);
    return null;
  }
  var ATTR = ['placeholder', 'aria-label', 'alt', 'title'];
  function node(n) {
    if (n.nodeType === 3) {
      var v = tr(n.nodeValue); if (v != null) { var m = n.nodeValue.match(/^(\s*)[\s\S]*?(\s*)$/); var nv = m[1] + v + m[2]; if (nv !== n.nodeValue) n.nodeValue = nv; }
      return;
    }
    if (n.nodeType !== 1 || n.tagName === 'SCRIPT' || n.tagName === 'STYLE') return;
    for (var a = 0; a < ATTR.length; a++) { var x = n.getAttribute(ATTR[a]); if (x) { var y = tr(x); if (y != null && y !== x) n.setAttribute(ATTR[a], y); } }
    if (n.tagName === 'A') { var h = n.getAttribute('href'); if (h) { var p = h.replace(/^https?:\/\/www\.frenchclassprestige\.com/, ''); var hp = p.split('#'); if (L[hp[0]]) n.setAttribute('href', L[hp[0]] + (hp[1] != null ? '#' + hp[1] : '')); } }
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
      if (e.closest && e.closest('.dm-ov')) return;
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
  root.innerHTML = '';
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
