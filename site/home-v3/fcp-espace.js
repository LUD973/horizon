/*! French Class Prestige — Mon espace v3 : application client (Mon voyage, Trajets, Messages, Profil) */
(function () {
  'use strict';
  var API = '/wp-json/fcp/v1/portal/';
  var CREST = 'https://www.frenchclassprestige.com/wp-content/plugins/fcp-horizon-bridge/assets/img/crest.jpg';
  var LOGO = 'https://www.frenchclassprestige.com/wp-content/uploads/2026/11/fcp-logo-header.png';
  var WA_NUM = '33656898611';
  function wa(t) { return 'https://wa.me/' + WA_NUM + '?text=' + encodeURIComponent((t && tr(t)) || (CL.en ? 'Hello French Class Prestige, I am writing to you from my space.' : 'Bonjour French Class Prestige, je vous écris depuis mon espace.')); }
  /* Sans WhatsApp : la même demande par e-mail, avec la référence du trajet quand on la connaît. */
  var MAIL = 'contact@frenchclassprestige.com';
  function ml(ref) {
    var sub = (CL.en ? 'My space' : 'Mon espace') + (ref ? ' · ' + ref : ''), body = CL.en ? 'Hello,\n\n' : 'Bonjour,\n\n';
    return 'mailto:' + MAIL + '?subject=' + encodeURIComponent(sub) + '&body=' + encodeURIComponent(body);
  }
  var FONTS = 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Jost:wght@300;400;500&display=swap';

  var CSS = [
    'body.fcp-espace-page .main_title,body.fcp-espace-page #sidebar,body.fcp-espace-page .et_pb_post_title{display:none!important}',
    'body.fcp-espace-page #main-content .container{width:100%!important;max-width:none!important;padding:0!important}',
    'body.fcp-espace-page #main-content .container:before{display:none!important}',
    'body.fcp-espace-page #left-area{width:100%!important;padding:0!important;float:none!important}',
    'body.fcp-espace-page article.page,body.fcp-espace-page .entry-content{padding:0!important;margin:0!important}',
    '#fcp-espace{--navy:#0B1F3A;--gold:#C6A15B;--gold-l:#C9A867;--gold-t:#7A5C2B;--ivory:#F6F1E7;--line:rgba(11,31,58,.1);min-height:100vh;background:var(--ivory);color:var(--navy);font-family:Jost,Helvetica,Arial,sans-serif;font-weight:300;font-size:16px;line-height:1.5;text-align:left}',
    '#fcp-espace *{box-sizing:border-box}',
    '#fcp-espace .es-top{background:var(--navy);color:var(--ivory)}',
    '#fcp-espace .es-bar{max-width:1080px;margin:0 auto;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px}',
    '#fcp-espace .es-bar img{display:block;width:150px;height:auto}',
    '#fcp-espace .es-bar a,#fcp-espace .es-link{color:var(--gold-l);font-size:13px;letter-spacing:.06em;text-decoration:none;background:none;border:0;cursor:pointer;font-family:inherit;padding:8px 0}',
    '#fcp-espace .es-lng{display:inline-flex;align-items:center;gap:6px;margin-right:22px;color:var(--gold-l);font-size:13px}#fcp-espace .es-lng .es-link{min-height:44px;padding:0 4px}#fcp-espace .es-lng .es-link[aria-pressed=false]{opacity:.55}',
    '#fcp-espace .es-hero{max-width:1080px;margin:0 auto;padding:22px 24px 30px}',
    '#fcp-espace .es-eb{font-size:11px;letter-spacing:.24em;text-transform:uppercase;color:var(--gold-l)}',
    '#fcp-espace .es-k{font-size:10px;letter-spacing:.22em;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace h1{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:clamp(34px,5vw,52px);line-height:1.05;margin:8px 0 0;color:inherit}',
    '#fcp-espace h1 em{color:var(--gold-l)}',
    '#fcp-espace h2{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:30px;line-height:1.1;margin:0;color:inherit}',
    '#fcp-espace .es-main{max-width:1080px;margin:0 auto;padding:24px 24px 64px;display:flex;flex-direction:column;gap:18px}',
    '#fcp-espace .es-card{background:#fff;border:1px solid var(--line);border-radius:8px;padding:20px;display:flex;flex-direction:column;gap:10px}',
    '#fcp-espace .es-card.dark{background:var(--navy);color:var(--ivory);border-color:var(--navy)}',
    '#fcp-espace .es-card.dark .es-k{color:var(--gold-l)}',
    '#fcp-espace .es-card.dark .es-meta{color:rgba(246,241,231,.72)}',
    '#fcp-espace .es-card.gold{border-color:#B08D4F}',
    '#fcp-espace .es-login{max-width:480px;margin:40px auto;gap:14px}',
    '#fcp-espace label{display:flex;flex-direction:column;gap:6px;font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace input,#fcp-espace select,#fcp-espace textarea{border:0;border-bottom:1px solid rgba(11,31,58,.35);background:transparent;font-family:inherit;font-size:17px;font-weight:300;color:var(--navy);padding:0;outline:none;border-radius:0;letter-spacing:0;text-transform:none}',
    '#fcp-espace input,#fcp-espace select{height:46px}',
    '#fcp-espace textarea{min-height:84px;padding-top:10px;resize:vertical}',
    '#fcp-espace input:focus,#fcp-espace select:focus,#fcp-espace textarea:focus{border-bottom-color:var(--gold)}',
    '#fcp-espace .es-check{flex-direction:row;align-items:flex-start;gap:10px;font-size:13px;letter-spacing:0;text-transform:none;color:var(--navy)}',
    '#fcp-espace .es-check input{height:18px;width:18px;flex:none;margin-top:2px;accent-color:var(--navy)}',
    '#fcp-espace .es-btn{height:50px;padding:0 24px;background:var(--gold);color:var(--navy);border:0;border-radius:2px;font-family:inherit;font-size:12px;font-weight:500;letter-spacing:.16em;text-transform:uppercase;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;text-align:center}',
    '#fcp-espace .es-btn.ghost{background:transparent;border:1px solid rgba(11,31,58,.3);font-weight:400;color:var(--navy)}',
    '#fcp-espace .dark .es-btn.ghost{border-color:rgba(246,241,231,.4);color:var(--ivory)}',
    '#fcp-espace .es-btn[disabled]{opacity:.6;cursor:wait}',
    '#fcp-espace .es-note{font-size:13px;color:rgba(11,31,58,.7);margin:0}',
    '#fcp-espace .es-err{font-size:14px;color:#9A3A2C;margin:0}',
    '#fcp-espace .es-ok{font-size:14px;color:#2F5D3A;margin:0}',
    '#fcp-espace .es-accts{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}',
    '#fcp-espace .es-acct{height:38px;padding:0 16px;border-radius:19px;border:1px solid rgba(198,161,91,.7);background:transparent;color:var(--ivory);font-family:inherit;font-size:13px;cursor:pointer}',
    '#fcp-espace .es-acct[aria-pressed="true"]{background:var(--gold);color:var(--navy)}',
    '#fcp-espace .es-acct small{opacity:.75;margin-left:6px;font-size:11px}',
    '#fcp-espace .es-nav{display:flex;gap:4px;margin-top:22px;border-bottom:1px solid rgba(246,241,231,.15)}',
    '#fcp-espace .es-nav button{background:none;border:0;border-bottom:2px solid transparent;color:rgba(246,241,231,.7);font-family:inherit;font-size:14px;padding:10px 14px;cursor:pointer;margin-bottom:-1px}',
    '#fcp-espace .es-nav button[aria-current="page"]{color:var(--ivory);border-bottom-color:var(--gold)}',
    '#fcp-espace .es-nav svg{display:none}',
    '#fcp-espace .es-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between}',
    '#fcp-espace .es-chips{display:flex;flex-wrap:wrap;gap:6px}',
    '#fcp-espace .es-chip{height:36px;padding:0 14px;border-radius:18px;border:1px solid rgba(11,31,58,.25);background:transparent;color:var(--navy);font-family:inherit;font-size:13px;cursor:pointer}',
    '#fcp-espace .es-chip[aria-pressed="true"]{background:var(--navy);border-color:var(--navy);color:var(--ivory)}',
    '#fcp-espace .es-grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr))}',
    '#fcp-espace .es-quick{display:grid;gap:10px;grid-template-columns:repeat(3,minmax(0,1fr))}',
    '#fcp-espace .es-q{background:#fff;border:1px solid var(--line);border-radius:8px;padding:16px;display:flex;flex-direction:column;gap:4px;text-align:left;color:var(--navy);text-decoration:none;font-family:inherit;cursor:pointer;min-height:96px}',
    '#fcp-espace .es-q b{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:21px;line-height:1.1}',
    '#fcp-espace .es-q span{font-size:12px;color:rgba(11,31,58,.68)}',
    '#fcp-espace .es-when{font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace .dark .es-when{color:var(--gold-l)}',
    '#fcp-espace .es-route{font-family:"Cormorant Garamond",Georgia,serif;font-size:24px;line-height:1.15}',
    '#fcp-espace .es-meta{font-size:13px;color:rgba(11,31,58,.7)}',
    '#fcp-espace .es-pill{align-self:flex-start;font-size:11px;padding:4px 10px;border-radius:12px;background:rgba(176,141,79,.18);color:var(--gold-t)}',
    '#fcp-espace .dark .es-pill{background:rgba(198,161,91,.22);color:var(--gold-l)}',
    '#fcp-espace .es-pill.done{background:rgba(11,31,58,.07);color:rgba(11,31,58,.75)}',
    '#fcp-espace .es-ride{display:flex;align-items:center;gap:10px;margin-top:4px;padding:10px 12px;border-radius:4px;background:rgba(198,161,91,.14);font-size:14px;color:inherit}',
    '#fcp-espace .es-ride strong{font-weight:500}',
    '#fcp-espace .es-dot{width:9px;height:9px;border-radius:50%;background:#C6A15B;box-shadow:0 0 0 0 rgba(198,161,91,.6);animation:esPulse 1.8s infinite;flex:0 0 auto}',
    '#fcp-espace .es-ride.done .es-dot{animation:none;background:rgba(11,31,58,.35)}',
    '@keyframes esPulse{0%{box-shadow:0 0 0 0 rgba(198,161,91,.6)}70%{box-shadow:0 0 0 10px rgba(198,161,91,0)}100%{box-shadow:0 0 0 0 rgba(198,161,91,0)}}',
    '#fcp-espace .es-rsteps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;margin-top:6px}',
    '#fcp-espace .es-rsteps span{display:flex;flex-direction:column;gap:5px;font-size:10px;letter-spacing:.08em;text-transform:uppercase;opacity:.55}',
    '#fcp-espace .es-rsteps i{height:3px;border-radius:2px;background:currentColor;opacity:.35}',
    '#fcp-espace .es-rsteps .on{opacity:1}',
    '#fcp-espace .es-rsteps .on i{background:#C6A15B;opacity:1}',
    '#fcp-espace .es-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}',
    '#fcp-espace .es-steps span{display:flex;flex-direction:column;gap:6px;font-size:11px;color:rgba(11,31,58,.55)}',
    '#fcp-espace .es-steps i{height:3px;border-radius:2px;background:rgba(11,31,58,.15)}',
    '#fcp-espace .es-steps .on{color:var(--navy)}',
    '#fcp-espace .es-steps .on i{background:#B08D4F}',
    '#fcp-espace .es-empty{text-align:center;padding:30px 20px;align-items:center}',
    '#fcp-espace .es-empty p{margin:0}',
    '#fcp-espace .es-serif{font-family:"Cormorant Garamond",Georgia,serif;font-size:24px;line-height:1.15}',
    '#fcp-espace .es-form{display:grid;gap:16px;grid-template-columns:1fr 1fr}',
    '#fcp-espace .es-form .full{grid-column:1/-1}',
    '#fcp-espace .es-date{display:flex;justify-content:space-between;align-items:center;gap:10px;min-height:42px;border-bottom:1px solid rgba(11,31,58,.08);font-size:15px}',
    '#fcp-espace .es-x{background:none;border:0;color:rgba(11,31,58,.55);font-size:20px;line-height:1;cursor:pointer;padding:4px 8px}',
    '#fcp-espace .es-adddate{display:grid;grid-template-columns:1.4fr .6fr .9fr auto;gap:10px;align-items:end}',
    '#fcp-espace .es-sticky{position:sticky;bottom:0;background:linear-gradient(rgba(246,241,231,0),var(--ivory) 30%);padding:18px 0 6px;display:flex;gap:12px;align-items:center;flex-wrap:wrap}',
    '#fcp-espace a:focus-visible,#fcp-espace button:focus-visible,#fcp-espace input:focus-visible,#fcp-espace select:focus-visible,#fcp-espace textarea:focus-visible{outline:2px solid var(--gold);outline-offset:2px}',
    '@media (max-width:760px){',
    '#fcp-espace .es-bar{padding:14px 18px}#fcp-espace .es-bar img{width:118px}',
    '#fcp-espace .es-hero{padding:14px 18px 24px}#fcp-espace .es-main{padding:18px 16px 110px;gap:14px}',
    '#fcp-espace h1{font-size:34px}',
    '#fcp-espace .es-nav{position:fixed;left:0;right:0;bottom:0;z-index:99990;margin:0;background:var(--navy);border:0;border-top:1px solid rgba(198,161,91,.35);padding:6px 6px calc(6px + env(safe-area-inset-bottom));display:grid;grid-template-columns:repeat(var(--n,4),1fr);gap:0}',
    '#fcp-espace .es-nav button{display:flex;flex-direction:column;align-items:center;gap:3px;font-size:11px;padding:6px 2px;border:0;margin:0}',
    '#fcp-espace .es-nav button[aria-current="page"]{color:var(--gold-l)}',
    '#fcp-espace .es-nav svg{display:block;width:22px;height:22px}',
    '#fcp-espace .es-quick{grid-template-columns:1fr 1fr}#fcp-espace .es-quick .es-q:first-child{grid-column:1/-1}',
    '#fcp-espace .es-q{min-height:0;padding:14px}#fcp-espace .es-q b{font-size:19px}',
    '#fcp-espace .es-form{grid-template-columns:1fr}',
    '#fcp-espace .es-sticky{bottom:calc(62px + env(safe-area-inset-bottom))}',
    '#fcp-espace .es-adddate{grid-template-columns:1fr 1fr}#fcp-espace .es-adddate label:first-child{grid-column:1/-1}',
    '}',
    /* Application (maquette validée) : colonne mobile, en-tête bleu nuit, barre d’onglets blanche */
    'body.es-dash #fcp-espace .es-top{display:none}',
    'body.es-dash #fcp-espace{background:#F6F1E7}',
    '#fcp-espace .es-app{max-width:520px;margin:0 auto;min-height:100vh;padding-bottom:calc(96px + env(safe-area-inset-bottom));position:relative}',
    '#fcp-espace .es-head{background:var(--navy);color:var(--ivory);padding:calc(44px + env(safe-area-inset-top)) 24px 70px;display:flex;flex-direction:column;gap:8px}',
    '#fcp-espace .es-head .k{font-size:10px;letter-spacing:2.5px;text-transform:uppercase;color:#C9A867}',
    '#fcp-espace .es-head h1{font-size:34px;line-height:1.1;margin:0}',
    '#fcp-espace .es-badge{font-size:10px;letter-spacing:1.5px;text-transform:uppercase;padding:5px 10px;border:1px solid #B08D4F;border-radius:12px;color:#C9A867;white-space:nowrap;background:transparent;font-family:inherit;cursor:pointer}',
    '#fcp-espace .es-badge[aria-pressed="true"]{background:#C6A15B;color:var(--navy);border-color:#C6A15B}',
    '#fcp-espace .es-body{padding:0 16px;display:flex;flex-direction:column;gap:20px}',
    '#fcp-espace .es-main,#fcp-espace .es-side{display:contents}',
    '#fcp-espace .es-pg{padding:calc(44px + env(safe-area-inset-top)) 16px 24px;display:flex;flex-direction:column;gap:16px}',
    '#fcp-espace .es-pg h1{font-size:34px;margin:0 8px;line-height:1.1}',
    '#fcp-espace .es-back{align-self:flex-start;background:none;border:0;font-family:inherit;font-size:13px;color:var(--gold-t);cursor:pointer;padding:4px 8px;margin-bottom:-6px}',
    '#fcp-espace .es-perks{gap:8px;border-left:3px solid var(--gold)}',
    '#fcp-espace .es-perkl{margin:4px 0 0;padding:0;list-style:none;display:flex;flex-direction:column;gap:6px}',
    '#fcp-espace .es-perkl li{position:relative;padding-left:18px;font-size:14px;line-height:1.45}',
    '#fcp-espace .es-perkl li:before{content:"✦";position:absolute;left:0;top:0;color:var(--gold-t);font-size:11px}',
    '#fcp-espace .es-next{margin:-48px 0 0;background:#fff;border:1px solid var(--line);border-radius:8px;box-shadow:0 12px 30px rgba(5,14,31,.16);padding:18px;display:flex;flex-direction:column;gap:14px}',
    '#fcp-espace .es-next .t{font-family:"Cormorant Garamond",Georgia,serif;font-size:26px;line-height:1.05}',
    '#fcp-espace .es-chipst{font-size:11px;padding:4px 10px;border-radius:12px;background:rgba(176,141,79,.15);color:var(--gold-t);white-space:nowrap}',
    '#fcp-espace .es-chipst.n{background:rgba(11,31,58,.08);color:var(--navy)}',
    '#fcp-espace .es-drv{display:flex;align-items:center;gap:12px;padding-top:12px;border-top:1px solid var(--line)}',
    '#fcp-espace .es-av{overflow:hidden;width:44px;height:44px;flex:0 0 auto;border-radius:22px;background:var(--navy);color:#C9A867;display:flex;align-items:center;justify-content:center;font-family:"Cormorant Garamond",Georgia,serif;font-size:19px}',
    '#fcp-espace .es-main-btn{height:50px;width:100%;background:var(--navy);color:var(--ivory);border:0;border-radius:2px;font-family:inherit;font-size:12px;letter-spacing:2px;text-transform:uppercase;cursor:pointer;display:flex;align-items:center;justify-content:center;text-decoration:none;position:relative}',
    '#fcp-espace .es-vc{background:var(--navy,#0B1F3A);color:#F6F1E7;border-radius:14px;padding:18px 16px 16px;display:flex;flex-direction:column;gap:12px;box-shadow:0 10px 26px rgba(5,14,31,.18)}',
    '#fcp-espace .es-vc .q{font-family:"Cormorant Garamond",Georgia,serif;font-size:23px;line-height:1.15;color:#F6F1E7}',
    '#fcp-espace .es-vc .h{font-size:12px;font-weight:300;color:rgba(246,241,231,.72);line-height:1.5}',
    '#fcp-espace .es-vc .w{display:flex;gap:10px;align-items:flex-end}',
    '#fcp-espace .es-vc textarea{flex:1;min-height:86px;max-height:180px;resize:vertical;border:1px solid rgba(198,161,91,.45);border-radius:10px;background:rgba(246,241,231,.06);color:#F6F1E7;font:inherit;font-size:15px;line-height:1.45;padding:10px 12px}',
    '#fcp-espace .es-vc textarea::placeholder{color:rgba(246,241,231,.45)}',
    '#fcp-espace .es-vc .mic{flex:0 0 56px;width:56px;height:56px;border-radius:50%;border:0;background:#C6A15B;color:#0B1F3A;display:flex;align-items:center;justify-content:center;cursor:pointer}',
    '#fcp-espace .es-vc .mic.on{animation:esPulse 1.4s infinite;background:#F6F1E7}',
    '#fcp-espace .es-vc .mic svg{width:24px;height:24px}',
    '#fcp-espace .es-vc .go{height:46px;border:0;border-radius:23px;background:#C6A15B;color:#0B1F3A;font:inherit;font-size:12px;font-weight:500;letter-spacing:1.6px;text-transform:uppercase;cursor:pointer}',
    '#fcp-espace .es-vc .go[disabled]{opacity:.55}',
    '#fcp-espace .es-vc .alt{display:flex;flex-wrap:wrap;gap:8px}',
    '#fcp-espace .es-vc .alt button{height:38px;padding:0 14px;border-radius:19px;border:1px solid rgba(246,241,231,.35);background:transparent;color:#F6F1E7;font:inherit;font-size:12px;cursor:pointer}',
    '#fcp-espace .es-vc .err{font-size:13px;color:#F2C9A0}',
    '#fcp-espace .es-vcn{border:1px solid #C6A15B;border-radius:10px;background:#FBF8F1;padding:12px 14px;display:flex;flex-direction:column;gap:4px;font-size:13px;line-height:1.5;color:var(--navy,#0B1F3A)}',
    '#fcp-espace .es-asks{display:flex;flex-direction:column;gap:10px}',
    '#fcp-espace button.es-ask{width:100%;cursor:pointer}',
    '#fcp-espace .es-ask{min-height:56px;padding:0 8px 0 18px;border:1px solid #B08D4F;border-radius:28px;background:#fff;color:var(--navy);font-family:inherit;text-align:left;display:flex;align-items:center;gap:12px;box-shadow:0 6px 18px rgba(5,14,31,.08);text-decoration:none}',
    '#fcp-espace .es-ask b{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:20px;color:#B08D4F}',
    '#fcp-espace .es-ask span{flex:1;font-size:14px;color:rgba(11,31,58,.7)}',
    '#fcp-espace .es-ask i{width:40px;height:40px;border-radius:20px;background:var(--navy);color:#C9A867;display:flex;align-items:center;justify-content:center;font-style:normal}',
    '#fcp-espace .es-wc{background:#fff;border:1px solid var(--line);border-radius:8px;padding:16px 18px;display:flex;flex-direction:column;gap:10px}',
    '#fcp-espace .es-wc.g{border-color:rgba(176,141,79,.6)}',
    '#fcp-espace .es-wc .t{font-family:"Cormorant Garamond",Georgia,serif;font-size:22px;line-height:1.1}',
    '#fcp-espace .es-hab{display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:60px;padding:0 16px;border:1px solid var(--line);border-radius:8px;background:#fff;font-family:inherit;color:var(--navy);text-align:left;cursor:pointer;width:100%}',
    '#fcp-espace .es-hab span{display:flex;flex-direction:column;gap:2px;font-size:14px}',
    '#fcp-espace .es-hab small{font-size:12px;font-weight:300;color:rgba(11,31,58,.65)}',
    '#fcp-espace .es-hab em{font-style:normal;font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold-t);white-space:nowrap}',
    '#fcp-espace .es-seg{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px;padding:3px;border:1px solid rgba(11,31,58,.2);border-radius:22px;margin:0 8px}',
    '#fcp-espace .es-seg button{height:40px;border:0;border-radius:20px;font-family:inherit;font-size:12px;letter-spacing:1px;text-transform:uppercase;background:transparent;color:var(--navy);cursor:pointer}',
    '#fcp-espace .es-seg button[aria-pressed="true"]{background:var(--navy);color:var(--ivory)}',
    '#fcp-espace .es-list{background:#fff;border:1px solid var(--line);border-radius:8px;padding:0 16px}',
    '#fcp-espace .es-li{display:flex;justify-content:space-between;align-items:center;min-height:54px;border-bottom:1px solid rgba(11,31,58,.08);gap:12px;font-size:14px}',
    '#fcp-espace .es-li:last-child{border-bottom:0}',
    '#fcp-espace .es-li .v{font-size:13px;color:var(--gold-t);text-align:right}',
    '#fcp-espace .es-li .v.m{color:rgba(11,31,58,.7)}',
    '#fcp-espace .es-th{display:flex;align-items:center;gap:12px;width:100%;padding:14px 16px;background:#fff;border:1px solid var(--line);border-radius:8px;font-family:inherit;color:var(--navy);text-align:left;cursor:pointer;text-decoration:none;position:relative}',
    '#fcp-espace .es-th span.l{display:flex;flex-direction:column;gap:2px;flex:1;min-width:0}',
    '#fcp-espace .es-th b{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:21px;line-height:1}',
    '#fcp-espace .es-th small{font-size:12px;font-weight:300;color:rgba(11,31,58,.7)}',
    '#fcp-espace .es-th .es-cdot{top:50%;right:16px;margin-top:-5px}',
    '#fcp-espace .es-k8{font-size:10px;letter-spacing:2.5px;text-transform:uppercase;color:var(--gold-t);margin:0 8px}',
    '#fcp-espace .es-tabs{position:fixed;left:0;right:0;bottom:0;z-index:99990;height:calc(82px + env(safe-area-inset-bottom));padding-bottom:calc(18px + env(safe-area-inset-bottom));background:#fff;border-top:1px solid var(--line);display:flex;justify-content:center}',
    '#fcp-espace a.es-chip{text-decoration:none;display:inline-flex;align-items:center}',
    '#fcp-espace .es-svc{display:grid;grid-template-columns:1fr 1fr;gap:10px}',
    '#fcp-espace .es-svct{all:unset;box-sizing:border-box;cursor:pointer;background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px;display:flex;flex-direction:column;gap:4px;color:var(--navy);min-height:112px}',
    '#fcp-espace .es-svct svg{color:var(--gold-t);margin-bottom:4px}#fcp-espace .es-svct b{font:400 20px/1.1 "Cormorant Garamond",Georgia,serif}#fcp-espace .es-svct small{font-size:12px;color:rgba(11,31,58,.6);line-height:1.35}',
    '#fcp-espace .es-svct:active{background:#F6F1E7}#fcp-espace .es-again{display:flex;flex-direction:column;gap:6px;margin-top:4px}',
    '#fcp-espace .es-todo{background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px;display:flex;flex-direction:column;gap:6px}#fcp-espace .es-todo .t{font-size:15px}',
    '#fcp-espace .es-lost{display:flex;flex-direction:column;gap:8px;margin-top:8px;padding:12px;border:1px solid var(--line);background:#fbf8f1;border-radius:8px}',
    '#fcp-espace .es-lost label{display:flex;flex-direction:column;gap:4px;font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace .es-lost textarea,#fcp-espace .es-lost input{font:16px Jost,sans-serif;padding:10px;border:1px solid var(--line);border-radius:6px;text-transform:none;letter-spacing:0;color:var(--navy);background:#fff}',
    '#fcp-espace .es-tabs div{width:100%;max-width:520px;display:grid;grid-template-columns:repeat(var(--n,4),minmax(0,1fr))}',
    '#fcp-espace .es-tabs button{background:transparent;border:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;font-family:inherit;font-size:10px;letter-spacing:.4px;text-transform:uppercase;white-space:nowrap;color:rgba(11,31,58,.45);cursor:pointer;position:relative}',
    '#fcp-espace .es-tabs button[aria-current="page"]{color:var(--navy)}',
    '#fcp-espace .es-tabs .es-cdot{top:10px;right:calc(50% - 18px)}',
    '#fcp-espace .es-app .es-main{padding:0;max-width:none}',
    '#fcp-espace .es-app .es-form{grid-template-columns:1fr}',
    '#fcp-espace .es-app .es-sticky{bottom:calc(82px + env(safe-area-inset-bottom))}',
    '#fcp-espace .es-app .es-quick{grid-template-columns:1fr 1fr}',
    '#fcp-espace .es-when2{font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace .es-itin{display:flex;flex-direction:column;gap:0;position:relative}',
    '#fcp-espace .es-it{display:flex;gap:14px;align-items:flex-start;position:relative;padding-bottom:14px}',
    '#fcp-espace .es-it:last-child{padding-bottom:0}',
    '#fcp-espace .es-it i{width:9px;height:9px;border-radius:50%;border:1.5px solid #B08D4F;margin-top:20px;flex:0 0 auto;background:#fff;position:relative;z-index:1}',
    '#fcp-espace .es-it:last-child i{background:#B08D4F}',
    '#fcp-espace .es-it:first-child:not(:last-child)::before{content:"";position:absolute;left:4.5px;top:29px;bottom:-14px;width:1px;background:rgba(176,141,79,.5)}',
    '#fcp-espace .es-it span{display:flex;flex-direction:column;gap:2px;min-width:0}',
    '#fcp-espace .es-it small{font-size:10px;letter-spacing:2px;text-transform:uppercase;color:rgba(11,31,58,.55)}',
    '#fcp-espace .es-it b{font-family:"Cormorant Garamond",Georgia,serif;font-weight:500;font-size:23px;line-height:1.1}',
    '#fcp-espace .es-it em{font-style:normal;font-size:13px;color:rgba(11,31,58,.68)}',
    '#fcp-espace .es-rsteps .cur{color:var(--gold-t)}',
    /* Ordinateur : pleine largeur, navigation en haut, deux colonnes */
    'body.fcp-espace-page.es-dash .gt_float_switcher,body.fcp-espace-page.es-dash #gt_float_wrapper,body.fcp-espace-page.es-dash [class*="wa__btn_popup"],body.fcp-espace-page.es-dash [class*="joinchat"],body.fcp-espace-page.es-dash [class*="whatsapp-float"],body.fcp-espace-page.es-dash [class*="wa-float"],body.fcp-espace-page.es-dash .qlwapp,body.fcp-espace-page.es-dash #ht-ctc-chat{display:none!important}',
    /* Ordinateur : Mon espace se lit comme le site (barre de la Maison, grande image, deux colonnes larges). */
    '#fcp-espace .es-dlogo,#fcp-espace .es-dact{display:none}',
    // Tablette et téléphone pliant ouvert (600–899 px) : l'image et le bandeau marine occupent toute la largeur, le contenu reste centré, la barre d'onglets reste en bas.
    '@media (min-width:600px) and (max-width:899px){',
    '#fcp-espace .es-app{max-width:none}',
    '#fcp-espace .es-head{padding:calc(56px + env(safe-area-inset-top)) max(24px,calc((100% - 680px)/2 + 24px)) 120px;gap:12px;background:linear-gradient(90deg,rgba(5,14,31,.94) 0%,rgba(5,14,31,.8) 55%,rgba(5,14,31,.45) 100%),url(https://cdn.jsdelivr.net/gh/LUD973/horizon@2f423eab6aa645b9bfe0c5cd3bfda661927ae074/site/home-v3/img/hero.webp) center 40%/cover no-repeat}',
    '#fcp-espace .es-head h1{font-size:52px;line-height:1.02;font-weight:400}',
    '#fcp-espace .es-body,#fcp-espace .es-pg{width:100%;max-width:680px;margin-left:auto;margin-right:auto;box-sizing:border-box}',
    '#fcp-espace .es-body{padding:0 24px;gap:24px;margin-top:-64px;position:relative;z-index:2}#fcp-espace .es-pg{padding-left:24px;padding-right:24px}',
    '#fcp-espace .es-vc{padding:26px 28px 24px;border-radius:8px}',
    '#fcp-espace .es-tabs div{max-width:680px}',
    '}',
    '@media (min-width:900px){',
    'body.es-dash #fcp-espace{background:#F6F1E7}',
    '#fcp-espace .es-app{max-width:none;padding-bottom:96px;display:flex;flex-direction:column}',
    '#fcp-espace .es-tabs{order:-1;position:sticky;top:0;bottom:auto;z-index:50;height:88px;padding:0 max(48px,calc((100% - 1280px)/2));background:var(--navy);border-top:0;border-bottom:1px solid rgba(198,161,91,.22);display:flex;align-items:center;justify-content:space-between;gap:32px;box-shadow:none}',
    '#fcp-espace .es-dlogo{display:block;flex:0 0 auto;line-height:0}',
    '#fcp-espace .es-dlogo img{width:124px;height:auto;display:block}',
    '#fcp-espace .es-tabs div{width:auto;max-width:none;display:flex;gap:34px;align-items:center;justify-content:center;flex:1 1 auto}',
    '#fcp-espace .es-tabs div button{position:relative;flex-direction:row;gap:9px;height:88px;padding:0;border-radius:0;background:transparent;color:rgba(246,241,231,.78);font-size:12px;letter-spacing:1.8px;font-weight:400}',
    '#fcp-espace .es-tabs div button svg{width:16px;height:16px;opacity:.75}',
    '#fcp-espace .es-tabs div button:after{content:"";position:absolute;left:0;right:0;bottom:28px;height:1px;background:#C6A15B;transform:scaleX(0);transition:transform .35s ease}',
    '#fcp-espace .es-tabs div button:hover{color:#F6F1E7}',
    '#fcp-espace .es-tabs div button[aria-current="page"]{color:#F6F1E7;background:transparent}',
    '#fcp-espace .es-tabs div button[aria-current="page"]:after,#fcp-espace .es-tabs div button:hover:after{transform:scaleX(1)}',
    '#fcp-espace .es-tabs div button[aria-current="page"] svg{color:#C6A15B;opacity:1}',
    '#fcp-espace .es-tabs .es-cdot{top:30px;right:-10px}',
    '#fcp-espace .es-dact{display:flex;align-items:center;gap:18px;flex:0 0 auto}',
    '#fcp-espace .es-tabs .es-dbook{height:46px;padding:0 24px;background:#C6A15B;color:#0B1F3A;border:0;border-radius:2px;font-family:inherit;font-size:12px;font-weight:500;letter-spacing:1.8px;text-transform:uppercase;cursor:pointer}',
    '#fcp-espace .es-tabs .es-dbook:hover{background:#D3B06C}',
    '#fcp-espace .es-tabs .es-dout{width:40px;height:40px;border:1px solid rgba(198,161,91,.5);border-radius:50%;background:transparent;color:#C6A15B;display:flex;align-items:center;justify-content:center;cursor:pointer}',
    '#fcp-espace .es-tabs .es-dout:hover{border-color:#C6A15B}',
    '#fcp-espace .es-head{position:relative;padding:72px max(48px,calc((100% - 1280px)/2)) 132px;gap:14px;background:linear-gradient(90deg,rgba(5,14,31,.94) 0%,rgba(5,14,31,.78) 45%,rgba(5,14,31,.35) 100%),url(https://cdn.jsdelivr.net/gh/LUD973/horizon@2f423eab6aa645b9bfe0c5cd3bfda661927ae074/site/home-v3/img/hero.webp) center 40%/cover no-repeat,var(--navy)}',
    '#fcp-espace .es-head .k{font-size:11px;letter-spacing:3px}',
    '#fcp-espace .es-head h1{font-size:68px;line-height:1;font-weight:400}',
    '#fcp-espace .es-head .es-badge{font-size:11px;padding:7px 14px;border-radius:16px}',
    '#fcp-espace .es-body{position:relative;z-index:2;width:100%;max-width:1280px;margin:0 auto;padding:0 48px;box-sizing:border-box;display:grid;grid-template-columns:minmax(0,1.65fr) minmax(320px,1fr);gap:40px;align-items:start}',
    '#fcp-espace .es-main,#fcp-espace .es-side{display:flex;flex-direction:column;gap:32px;min-width:0}',
    '#fcp-espace .es-main{margin-top:-84px;margin-left:0;margin-right:0;width:auto}',
    '#fcp-espace .es-side{padding-top:40px}',
    '#fcp-espace .es-main>.es-next,#fcp-espace .es-main>.es-vc{margin-top:0}',
    '#fcp-espace .es-next{padding:32px 36px;gap:18px;border-radius:6px}',
    '#fcp-espace .es-vc{padding:32px 36px 28px;border-radius:6px;gap:16px}',
    '#fcp-espace .es-vc .q{font-size:30px}',
    '#fcp-espace .es-main .es-svc{grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}',
    '#fcp-espace .es-main .es-svct{min-height:150px;padding:22px 20px;border-radius:6px;gap:8px;transition:box-shadow .3s ease,transform .3s ease}',
    '#fcp-espace .es-main .es-svct:hover{box-shadow:0 14px 30px rgba(5,14,31,.12);transform:translateY(-2px)}',
    '#fcp-espace .es-main .es-svct b{font-size:22px}',
    '#fcp-espace .es-tier{min-height:96px;padding:10px 18px 10px 10px;gap:18px}',
    '#fcp-espace .es-tier img,#fcp-espace .es-tier .ph{width:132px;height:88px}',
    '#fcp-espace .es-tier .n{font-size:24px}#fcp-espace .es-tier .sub{font-size:12.5px}',
    '#fcp-espace .es-side .es-todo{border-radius:6px}',
    '#fcp-espace .es-it b{font-size:28px}',
    '#fcp-espace .es-pg{width:100%;max-width:1080px;margin:0 auto;padding:56px 48px 32px;box-sizing:border-box}',
    '#fcp-espace .es-app .es-sticky{bottom:0}',
    '}',
    '@media (min-width:900px) and (max-width:1180px){',
    '#fcp-espace .es-tabs div{gap:22px}#fcp-espace .es-tabs div button svg{display:none}',
    '#fcp-espace .es-body{grid-template-columns:minmax(0,1fr);max-width:880px}',
    '#fcp-espace .es-side{padding-top:0}',
    '#fcp-espace .es-main .es-svc{grid-template-columns:repeat(2,minmax(0,1fr))}',
    '}',
    '#fcp-espace .es-bk{gap:16px}',
    '#fcp-espace .es-sug{position:relative}',
    '#fcp-espace .es-sug>div{display:flex;flex-direction:column;margin-top:4px;background:#fff;border:1px solid rgba(11,31,58,.15);border-radius:6px;box-shadow:0 10px 24px rgba(5,14,31,.12);overflow:hidden}',
    '#fcp-espace .es-sug button{min-height:44px;padding:10px 14px;border:0;border-bottom:1px solid rgba(11,31,58,.07);background:#fff;font-family:inherit;font-size:14px;letter-spacing:0;text-transform:none;color:var(--navy);text-align:left;cursor:pointer}',
    '#fcp-espace .es-sug button:last-child{border-bottom:0}',
    '#fcp-espace .es-sug button:hover,#fcp-espace .es-sug button:focus{background:#F6F1E7}',
    '#fcp-espace .es-grp{display:flex;flex-direction:column;gap:8px}',
    '#fcp-espace .es-lb{font-size:11px;letter-spacing:2px;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace .es-seg{display:grid;grid-template-columns:1fr 1fr;gap:4px;padding:3px;border:1px solid rgba(11,31,58,.25);border-radius:22px}',
    '#fcp-espace .es-seg.three{grid-template-columns:1fr 1fr 1fr}',
    '#fcp-espace .es-seg button{height:40px;border:0;border-radius:20px;background:transparent;color:var(--navy);font-family:inherit;font-size:11px;letter-spacing:1.2px;text-transform:uppercase;cursor:pointer}',
    '#fcp-espace .es-seg button[aria-pressed="true"]{background:var(--navy);color:var(--ivory)}',
    '#fcp-espace .es-tg{display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:54px;width:100%;background:transparent;border:0;border-bottom:1px solid rgba(11,31,58,.15);padding:6px 0;font-family:inherit;font-size:14px;color:var(--navy);text-align:left;cursor:pointer}',
    '#fcp-espace .es-tg.gold{border:1px solid #B08D4F;border-radius:6px;background:#fff;padding:10px 14px}',
    '#fcp-espace .es-tg .tx,#fcp-espace .es-step .tx,#fcp-espace .es-kid .tx{display:flex;flex-direction:column;gap:3px}',
    '#fcp-espace .sub{font-size:12px;font-weight:300;line-height:1.4;color:rgba(11,31,58,.72)}',
    '#fcp-espace .es-tg .sw{width:44px;height:26px;border-radius:13px;background:rgba(11,31,58,.25);position:relative;flex:0 0 auto;transition:background .2s}',
    '#fcp-espace .es-tg .sw i{position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:10px;background:var(--ivory);transition:left .2s}',
    '#fcp-espace .es-tg[aria-pressed="true"] .sw{background:var(--navy)}',
    '#fcp-espace .es-tg[aria-pressed="true"] .sw i{left:21px}',
    '#fcp-espace .es-step{display:flex;justify-content:space-between;align-items:center;min-height:52px;border-bottom:1px solid rgba(11,31,58,.12);font-size:14px}',
    '#fcp-espace .es-step .ct{display:flex;align-items:center;gap:6px}',
    '#fcp-espace .es-step .ct button{width:44px;height:44px;border-radius:22px;border:1px solid rgba(11,31,58,.3);background:transparent;font-size:18px;color:var(--navy);cursor:pointer}',
    '#fcp-espace .es-step .ct b{min-width:34px;text-align:center;font-weight:400;font-size:16px}',
    '#fcp-espace .es-dur{display:grid;grid-template-columns:1fr 1fr;gap:6px}',
    '#fcp-espace .es-dur button{min-height:52px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;border:1px solid var(--navy);border-radius:22px;background:transparent;color:var(--navy);font-family:inherit;font-size:12px;cursor:pointer}',
    '#fcp-espace .es-dur button .sub{font-size:10px;color:inherit;opacity:.75}',
    '#fcp-espace .es-dur button[aria-pressed="true"]{background:var(--navy);color:var(--ivory)}',
    '#fcp-espace .es-promise{display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border:1px solid #B08D4F;border-radius:6px;background:#fff;font-size:14px}',
    '#fcp-espace .es-promise .st{font-family:"Cormorant Garamond",Georgia,serif;font-size:22px;color:#B08D4F;line-height:1}',
    '#fcp-espace .es-promise b{font-weight:400;display:block}',
    '#fcp-espace .es-promise span span{font-size:12px;color:rgba(11,31,58,.75);line-height:1.5}',
    '#fcp-espace .es-tiers{display:flex;flex-direction:column;gap:6px}',
    '#fcp-espace .es-tier{display:flex;align-items:center;gap:12px;min-height:64px;padding:8px 14px;border:1px solid rgba(11,31,58,.2);border-radius:4px;background:#fff;color:var(--navy);font-family:inherit;text-align:left;cursor:pointer}',
    '#fcp-espace .es-tier img,#fcp-espace .es-tier .ph{width:96px;height:64px;object-fit:cover;object-position:center 62%;border-radius:3px;flex:0 0 auto;background:rgba(11,31,58,.08)}',
    '#fcp-espace .es-tier .tx{flex:1;display:flex;flex-direction:column;gap:3px;min-width:0}',
    '#fcp-espace .es-tier .n{font-family:"Cormorant Garamond",Georgia,serif;font-size:21px;line-height:1}',
    '#fcp-espace .es-tier .sub{font-size:11px}',
    '#fcp-espace .es-pgh{display:flex;flex-direction:column;align-items:center;gap:8px;padding:22px 16px;border-radius:12px;color:#fff;text-align:center}#fcp-espace .es-pgh img{max-height:46px;max-width:200px;object-fit:contain}#fcp-espace .es-pgh .ev{font-size:11px;letter-spacing:.24em;text-transform:uppercase}',
    '#fcp-espace .es-pgmap{height:300px;border-radius:12px;overflow:hidden;background:#e9e4d8;z-index:0}#fcp-espace .es-pgcard{display:flex;flex-direction:column;gap:4px;width:100%;font-family:inherit;cursor:pointer;background:#fff}',
    '#fcp-espace .es-team{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px}#fcp-espace .es-tm .t{font-size:16px}',
    '#fcp-espace .es-fleet{align-items:flex-start;padding:12px 14px}#fcp-espace .es-fleet .fl{flex:0 0 auto;color:var(--navy);margin-top:4px}#fcp-espace .es-fleet[aria-pressed="true"] .fl{color:#C9A867}',
    '#fcp-espace .es-fleet .tg{font-size:10px;letter-spacing:.14em;text-transform:uppercase;color:var(--gold-t)}#fcp-espace .es-fleet[aria-pressed="true"] .tg{color:#C9A867}',
    '#fcp-espace .es-tier .p{font-size:15px;white-space:nowrap}',
    '#fcp-espace .es-tier[aria-pressed="true"]{background:var(--navy);border-color:var(--navy);color:var(--ivory)}',
    '#fcp-espace .es-tier[aria-pressed="true"] .sub{color:rgba(246,241,231,.75)}',
    '#fcp-espace .es-tier[disabled]{cursor:not-allowed;background:#FAF8F3}',
    '#fcp-espace .es-tier[disabled] .tx,#fcp-espace .es-tier[disabled] .p{opacity:.5}',
    '#fcp-espace .es-tier[disabled] img{filter:saturate(.6);opacity:.85}',
    '#fcp-espace .es-ret{display:flex;flex-direction:column;gap:12px;padding:6px 16px 14px;border:1px solid #B08D4F;border-radius:6px;background:#fff}',
    '#fcp-espace .es-ret .es-tg{border-bottom:0}',
    '#fcp-espace .es-ret .es-tg[aria-pressed="true"] .sw{background:#B08D4F}',
    '#fcp-espace .es-kid{display:flex;align-items:center;gap:10px;padding:10px 12px;background:#fff;border:1px solid rgba(11,31,58,.12);border-radius:4px}',
    '#fcp-espace .es-kid label{flex:0 0 130px;display:flex;flex-direction:column;gap:4px;font-size:10px;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace .es-kid select{height:40px;border:1px solid rgba(11,31,58,.3);border-radius:2px;background:var(--ivory);font-family:inherit;font-size:14px;color:var(--navy)}',
    '#fcp-espace .es-kid .tx{flex:1;font-size:14px}',
    '#fcp-espace .es-kid button{width:44px;height:44px;background:transparent;border:0;color:rgba(11,31,58,.6);cursor:pointer}',
    '#fcp-espace .es-reas{display:flex;flex-direction:column;gap:6px;padding:14px 16px;background:rgba(11,31,58,.05);border-radius:4px;font-size:13px}',
    '#fcp-espace .es-reas span+span{font-size:12px;color:rgba(11,31,58,.78)}',
    '#fcp-espace .es-cg{border:1px solid rgba(11,31,58,.12);border-radius:6px;padding:12px 14px;background:#fff}',
    '#fcp-espace .es-cg summary{font-size:13px;cursor:pointer}',
    '#fcp-espace .es-cg div{display:flex;flex-direction:column;gap:6px;padding-top:10px;font-size:12px;color:rgba(11,31,58,.8)}',
    '#fcp-espace .es-inst{display:flex;gap:14px;align-items:center;padding:14px 16px;border:1px solid #C6A15B;border-radius:8px;background:#fff}',
    '#fcp-espace .es-note .es-link{color:var(--gold-t);text-decoration:underline;text-underline-offset:3px;padding:0;font-size:inherit;letter-spacing:0;cursor:pointer}',
    '#fcp-espace .es-sel{position:relative;display:flex;flex-direction:column;gap:6px;text-align:left;width:100%;padding:18px 40px 18px 18px;border:1px solid rgba(198,161,91,.55);border-radius:8px;background:linear-gradient(135deg,#0B1F3A,#13294a);color:#F6F1E7;font:inherit;cursor:pointer}',
    '#fcp-espace .es-sel .t{font-family:"Cormorant Garamond",serif;font-size:22px;line-height:1.15}',
    '#fcp-espace .es-sel .es-meta{color:rgba(246,241,231,.72)}#fcp-espace .es-sel .es-k{color:#C6A15B}#fcp-espace .es-sel .es-link{color:#F6F1E7}',
    '#fcp-espace div.es-sel{cursor:default}#fcp-espace .es-sel i{position:absolute;right:16px;top:50%;transform:translateY(-50%);font-style:normal;color:#C6A15B;font-size:22px}',
    '#fcp-espace .es-sw{flex:0 0 auto;width:46px;height:28px;border-radius:14px;border:1px solid #C6A15B;background:#efe9dc;position:relative;cursor:pointer;padding:0;transition:background .2s}',
    '#fcp-espace .es-sw i{position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:10px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:left .2s}',
    '#fcp-espace .es-sw[aria-checked="true"]{background:#0B1F3A;border-color:#0B1F3A}',
    '#fcp-espace .es-sw[aria-checked="true"] i{left:21px;background:#C6A15B}',
    '#fcp-espace .es-sw:disabled{opacity:.55}',
    '#fcp-espace .es-inst img{width:48px;height:48px;border-radius:11px;flex:0 0 auto}',
    '#fcp-espace .es-inst .tx{flex:1;display:flex;flex-direction:column;gap:4px;font-size:13px;line-height:1.45}',
    '#fcp-espace .es-inst b{font-weight:500;font-size:14px}',
    '#fcp-espace .es-inst .x{align-self:flex-start;width:32px;height:32px;border:0;background:transparent;color:rgba(11,31,58,.5);cursor:pointer;font-size:16px}',
    '#fcp-espace .es-adrs{display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;padding:2px 8px 8px;-webkit-overflow-scrolling:touch}',
    '#fcp-espace .es-adrs .es-adr{flex:0 0 78%;max-width:300px;scroll-snap-align:start}',
    '#fcp-espace .es-adr{background:#fff;border:1px solid var(--line);border-radius:8px;overflow:hidden;display:flex;flex-direction:column}',
    '#fcp-espace .es-adr-img{position:relative;aspect-ratio:4/3;background:linear-gradient(135deg,#0B1F3A,#1d3459);display:flex;align-items:center;justify-content:center}',
    '#fcp-espace .es-adr-img img{width:100%;height:100%;object-fit:cover;display:block}',
    '#fcp-espace .es-adr-mono{font-family:"Cormorant Garamond",serif;font-size:64px;color:#C6A15B;line-height:1}',
    '#fcp-espace .es-adr-ex{position:absolute;top:10px;left:10px;background:rgba(11,31,58,.82);color:#F6F1E7;font-size:10px;letter-spacing:2px;text-transform:uppercase;padding:4px 8px;border-radius:3px}',
    '#fcp-espace .es-adr-b{padding:14px 16px 16px;display:flex;flex-direction:column;gap:5px}',
    '#fcp-espace .es-adr-cat{font-size:10px;letter-spacing:2.5px;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace .es-adr-n{font-family:"Cormorant Garamond",serif;font-size:22px;line-height:1.1}',
    '#fcp-espace .es-adr-gift{display:flex;flex-direction:column;gap:2px;font-size:14px;line-height:1.45;border-top:1px solid var(--line);padding-top:8px;margin-top:4px}',
    '#fcp-espace .es-adr-gift b{font-weight:500;font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace .es-demo{background:#F6F1E7;border:1px dashed #C6A15B;color:#7A5C2B;font-size:12px;padding:8px 12px;border-radius:6px;margin:6px 0 14px}',
    '#fcp-espace .es-drail{max-width:100%;min-width:0;display:flex;gap:10px;overflow-x:auto;padding:2px 2px 6px;-webkit-overflow-scrolling:touch;scrollbar-width:none}',
    '#fcp-espace .es-drail::-webkit-scrollbar{display:none}',
    '#fcp-espace .es-dcard{flex:0 0 156px;display:flex;flex-direction:column;text-align:left;padding:0;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#fff;font:inherit;color:inherit;cursor:pointer}',
    '#fcp-espace .es-dgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(156px,1fr));gap:10px;margin-bottom:14px}',
    '#fcp-espace .es-dgrid .es-dcard{flex:none}',
    '#fcp-espace .es-dimg{background:#1d3459 center/cover no-repeat;width:100%}',
    '#fcp-espace .es-dimg0{display:flex;align-items:flex-end;padding:10px;box-sizing:border-box;background:linear-gradient(135deg,#13294B,#0B1F3A)}',
    '#fcp-espace .es-dimg0 span{font-family:"Cormorant Garamond",serif;color:#C6A15B;font-size:18px}',
    '#fcp-espace .es-dcb{display:flex;flex-direction:column;gap:3px;padding:9px 11px 11px}',
    '#fcp-espace .es-dtag{align-self:flex-start;font-size:10px;letter-spacing:1px;text-transform:uppercase;background:#F3E6C9;color:#0B1F3A;padding:2px 7px;border-radius:9px}',
    '#fcp-espace .es-dhero{position:relative;color:#F6F1E7}',
    '#fcp-espace .es-dhero:after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(11,31,58,.4),rgba(11,31,58,0) 40%,rgba(11,31,58,.9));pointer-events:none}',
    '#fcp-espace .es-dback{position:absolute;top:14px;left:14px;z-index:2;border:0;background:rgba(5,14,31,.55);color:#F6F1E7;font:inherit;font-size:13px;padding:9px 13px;border-radius:18px;cursor:pointer}',
    '#fcp-espace .es-dht{position:absolute;left:20px;right:20px;bottom:16px;z-index:2;display:flex;flex-direction:column;gap:4px}',
    '#fcp-espace .es-dht h1{margin:0;font-family:"Cormorant Garamond",serif;font-weight:400;font-size:36px;line-height:1;color:#F6F1E7}',
    '#fcp-espace .es-dht>span:last-child{font-size:13px;color:rgba(246,241,231,.85)}',
    '#fcp-espace .es-dtabs{display:flex;gap:6px}',
    '#fcp-espace .es-cc+.es-cc{border-top:1px solid var(--line)}',
    '#fcp-espace .es-cch{display:flex;align-items:center;gap:14px;width:100%;min-height:60px;padding:12px 16px;border:0;background:none;font:inherit;color:inherit;text-align:left;cursor:pointer}',
    '#fcp-espace .es-ccm{flex:0 0 40px;height:26px;border-radius:4px;background:linear-gradient(135deg,#13294B,#0B1F3A);color:#C6A15B;font-size:8px;letter-spacing:1px;display:flex;align-items:flex-end;justify-content:flex-end;padding:0 4px 3px;box-sizing:border-box}',
    '#fcp-espace .es-cc.off .es-ccm{opacity:.4}',
    '#fcp-espace .es-cct{display:flex;flex-direction:column;gap:2px;flex:1;min-width:0;font-size:15px}',
    '#fcp-espace .es-ccn{letter-spacing:1px;color:rgba(11,31,58,.75)}',
    '#fcp-espace .es-cct small{font-size:12px;color:rgba(11,31,58,.55)}',
    '#fcp-espace .es-ccx{color:var(--gold-t);font-size:18px;width:14px;text-align:center}',
    '#fcp-espace .es-cco{display:flex;flex-direction:column;gap:8px;padding:0 16px 14px 70px}',
    '#fcp-espace .es-ccl{display:flex;flex-wrap:wrap;align-items:baseline;gap:6px;font-size:13px;color:rgba(11,31,58,.6)}',
    '#fcp-espace .es-ccl i{font-style:normal;color:rgba(11,31,58,.35)}',
    '#fcp-espace .es-clk{border:0;background:none;padding:4px 0;font:inherit;font-size:13px;color:var(--navy);cursor:pointer;border-bottom:1px solid transparent}',
    '#fcp-espace .es-clk.on{color:var(--gold-t);border-bottom-color:var(--gold-t)}',
    '#fcp-espace .es-clk:hover{color:var(--gold-t)}',
    '#fcp-espace .es-clk[data-cardaddopen]{color:var(--gold-t)}',
    '#fcp-espace .es-cadd{display:flex;flex-direction:column;gap:10px;margin:0 8px}',
    '#fcp-espace .es-cadd-q{font-family:"Cormorant Garamond",serif;font-size:20px}',
    '#fcp-espace .es-cadd-c{display:grid;grid-template-columns:1fr 1fr;gap:10px}',
    '#fcp-espace .es-cadd-b{position:relative;display:flex;flex-direction:column;gap:4px;text-align:left;padding:14px 30px 14px 14px;min-height:76px;border:1px solid rgba(11,31,58,.25);border-radius:8px;background:#fff;font:inherit;color:inherit;cursor:pointer}',
    '#fcp-espace .es-cadd-b:hover,#fcp-espace .es-cadd-b:focus-visible{border-color:#C6A15B;box-shadow:0 0 0 1px #C6A15B}',
    '#fcp-espace .es-cadd-b b{font-weight:500;font-size:15px}',
    '#fcp-espace .es-cadd-b small{font-size:12px;color:rgba(11,31,58,.6);line-height:1.35}',
    '#fcp-espace .es-cadd-b span{position:absolute;right:12px;top:50%;transform:translateY(-50%);color:var(--gold-t);font-size:18px}',
    '#fcp-espace .es-cadd-b[disabled]{opacity:.5}',
    '#fcp-espace .es-dtabs button{flex:1;min-height:44px;border:1px solid var(--line);border-radius:22px;background:#fff;font:inherit;font-size:13px;color:inherit;cursor:pointer}',
    '#fcp-espace .es-dtabs button[aria-selected="true"]{background:#0B1F3A;border-color:#0B1F3A;color:#F6F1E7}',
    '#fcp-espace .es-dlist{display:flex;flex-direction:column;gap:10px;padding-bottom:140px}',
    '#fcp-espace .es-ditem{display:flex;gap:12px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px}',
    '#fcp-espace .es-ditem.on{border-color:#C6A15B}',
    '#fcp-espace .es-dwhen{flex:0 0 74px;font-size:12px;line-height:1.3;color:var(--gold-t);border-right:1px solid var(--line);padding-right:10px}',
    '#fcp-espace .es-dtx{display:flex;flex-direction:column;gap:3px;flex:1;min-width:0}',
    '#fcp-espace .es-dplus{flex:0 0 44px;width:44px;height:44px;border-radius:22px;border:1px solid #C6A15B;background:#fff;color:#7A5C2B;display:flex;align-items:center;justify-content:center;cursor:pointer}',
    '#fcp-espace .es-dplus[aria-pressed="true"]{background:#C6A15B;color:#0B1F3A;border-color:#C6A15B}',
    '#fcp-espace .es-dbar{position:fixed;left:0;right:0;bottom:calc(64px + env(safe-area-inset-bottom));z-index:40;display:flex;align-items:center;gap:12px;justify-content:space-between;background:#0B1F3A;color:#F6F1E7;padding:12px 18px}',
    '#fcp-espace .es-dbar>span{display:flex;flex-direction:column;gap:2px;font-size:14px}',
    '#fcp-espace .es-dbar button{border:0;background:#C6A15B;color:#0B1F3A;font:inherit;font-size:12px;letter-spacing:1.5px;text-transform:uppercase;padding:13px 16px;border-radius:2px;cursor:pointer}',
    '@media (min-width:900px){#fcp-espace .es-dbar{left:auto;right:24px;bottom:24px;border-radius:8px;max-width:520px}}',
    '#fcp-espace .es-pd-secs{display:flex;gap:8px;overflow-x:auto;padding:2px 0 6px;-webkit-overflow-scrolling:touch;scrollbar-width:none}',
    '#fcp-espace .es-pd-secs::-webkit-scrollbar{display:none}',
    '#fcp-espace .es-pd-secs button{flex:0 0 auto;display:flex;flex-direction:column;align-items:center;gap:6px;min-width:92px;padding:12px 10px;border:1px solid var(--line);border-radius:8px;background:#fff;font:inherit;font-size:12px;line-height:1.2;color:inherit;cursor:pointer;text-align:center}',
    '#fcp-espace .es-pd-secs button svg{color:var(--gold-t)}',
    '#fcp-espace .es-pd-secs button[aria-selected="true"]{background:#0B1F3A;border-color:#0B1F3A;color:#F6F1E7}',
    '#fcp-espace .es-pd-secs button[aria-selected="true"] svg{color:#C6A15B}',
    '#fcp-espace .es-pd-kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:0 0 14px}',
    '#fcp-espace .es-pd-kpis div{background:#fff;border:1px solid var(--line);border-radius:8px;padding:12px;display:flex;flex-direction:column;gap:2px}',
    '#fcp-espace .es-pd-kpis b{font-family:"Cormorant Garamond",serif;font-size:28px;font-weight:400;line-height:1}',
    '#fcp-espace .es-pd-kpis span{font-size:11px;color:var(--muted,#6b6b6b)}',
    '#fcp-espace .es-adr-dest{display:flex;gap:6px;overflow-x:auto;padding:0 8px}',
    '#fcp-espace .es-adr-dest button{flex:0 0 auto;height:32px;padding:0 14px;border-radius:16px;border:1px solid var(--line);background:#fff;font:inherit;font-size:12px;color:inherit;cursor:pointer}',
    '#fcp-espace .es-adr-dest button[aria-pressed="true"]{background:#0B1F3A;border-color:#0B1F3A;color:#F6F1E7}',
    '#fcp-espace .es-fiche-hero{position:relative;aspect-ratio:4/3;max-height:62vh;width:100%;background:linear-gradient(135deg,#0B1F3A,#1d3459);display:flex;align-items:center;justify-content:center;overflow:hidden}',
    '#fcp-espace .es-fiche-hero img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}',
    '#fcp-espace .es-fiche-hero:after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(5,14,31,.35) 0%,rgba(5,14,31,0) 35%,rgba(5,14,31,.82) 100%)}',
    '#fcp-espace .es-fiche-hero .es-adr-ex{z-index:2;top:16px;left:auto;right:16px}',
    '#fcp-espace .es-fiche-back{position:absolute;z-index:2;top:12px;left:12px;width:40px;height:40px;border-radius:50%;border:0;background:rgba(5,14,31,.55);color:#F6F1E7;font-size:22px;cursor:pointer}',
    '#fcp-espace .es-fiche-t{position:absolute;z-index:2;left:20px;right:20px;bottom:18px;color:#F6F1E7;display:flex;flex-direction:column;gap:4px}',
    '#fcp-espace .es-fiche-t h1{font-family:"Cormorant Garamond",serif;font-weight:400;font-size:40px;line-height:1.02;margin:0;color:#F6F1E7}',
    '#fcp-espace .es-fiche-t > span:last-child{font-size:14px;color:rgba(246,241,231,.85)}',
    '#fcp-espace .es-fiche-intro p{margin:0 0 10px;font-size:16px;line-height:1.65}',
    '#fcp-espace .es-fiche-gift{background:#0B1F3A;color:#F6F1E7;border:1px solid #C6A15B;border-radius:8px;padding:18px;display:flex;flex-direction:column;gap:6px}',
    '#fcp-espace .es-fiche-gift .t{font-family:"Cormorant Garamond",serif;font-size:24px;line-height:1.2}',
    '#fcp-espace .es-fiche{max-width:760px;margin:0 auto}',
    '#fcp-espace .es-tb{display:flex;flex-direction:column;gap:22px;max-width:640px;margin:0 auto}',
    '#fcp-espace .es-tbs{display:flex;flex-direction:column;gap:10px}',
    '#fcp-espace .es-tbs .es-k8{margin:0}',
    '#fcp-espace .es-tbs .es-chips{display:flex;flex-wrap:wrap;gap:8px}',
    '#fcp-espace .es-times .es-chip{min-width:72px}',
    '#fcp-espace .es-tbl{display:flex;flex-direction:column;gap:6px;font-size:13px;color:var(--muted,#5b6472)}',
    '#fcp-espace .es-tbl input,#fcp-espace .es-tbl textarea,#fcp-espace .es-tb select{font:inherit;font-size:16px;color:var(--navy);padding:12px;border:1px solid rgba(11,31,58,.22);border-radius:6px;background:#fff}',
    '#fcp-espace .es-step{display:inline-flex;align-items:center;gap:12px}',
    '#fcp-espace .es-step button{width:36px;height:36px;border-radius:50%;border:1px solid rgba(11,31,58,.3);background:#fff;font-size:18px;color:var(--navy);cursor:pointer}',
    '#fcp-espace .es-step button[disabled]{opacity:.35;cursor:default}',
    '#fcp-espace .es-step b{min-width:18px;text-align:center;font-weight:500}',
    '#fcp-espace .es-tb input[type=checkbox]{width:22px;height:22px;accent-color:#0B1F3A}',
    '#fcp-espace .es-tbsum{position:sticky;bottom:76px;background:#0B1F3A;color:#F6F1E7;border:1px solid #C6A15B;border-radius:10px;padding:16px;display:flex;flex-direction:column;gap:8px;box-shadow:0 10px 30px rgba(5,14,31,.25)}',
    '#fcp-espace .es-tbsum .t{font-family:"Cormorant Garamond",serif;font-size:20px;line-height:1.2}',
    '#fcp-espace .es-tb label.es-li{display:flex;flex-direction:row;align-items:center;justify-content:space-between;gap:12px;text-transform:none;letter-spacing:0;font-size:15px;color:var(--navy);text-align:left}',
    '#fcp-espace .es-tb label.es-li .es-meta{text-transform:none;letter-spacing:0}',
    '#fcp-espace .es-tbsum{position:sticky;bottom:76px;padding:12px 14px!important;gap:6px!important}',
    '#fcp-espace .es-tbsum .t{font-size:17px!important}',
    /* Accueil partenaire */
    '#fcp-espace .es-ph-cta .t{font-family:\'Cormorant Garamond\',Georgia,serif;font-size:24px}',
    '#fcp-espace .es-phk{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}',
    '#fcp-espace .es-phk>div{background:#fff;border:1px solid var(--line);border-radius:8px;padding:14px 16px;display:flex;flex-direction:column;gap:2px}',
    '#fcp-espace .es-phk .l{font-size:10.5px;letter-spacing:.14em;text-transform:uppercase;color:rgba(11,31,58,.62)}',
    '#fcp-espace .es-phk .n{font-family:\'Cormorant Garamond\',Georgia,serif;font-size:30px;line-height:1.1;color:var(--navy)}',
    '#fcp-espace .es-phk .s{font-size:12px;color:rgba(11,31,58,.6)}',
    '#fcp-espace .es-phr{display:flex;gap:14px;align-items:center;padding:12px 0;border-top:1px solid var(--line)}',
    '#fcp-espace .es-phl .es-phr:first-of-type{border-top:0}',
    '#fcp-espace .es-phr .d{width:104px;flex:none;font-family:\'Cormorant Garamond\',Georgia,serif;font-size:19px;line-height:1.15;display:flex;flex-direction:column}',
    '#fcp-espace .es-phr .d b{font-weight:400;font-size:15px;color:rgba(11,31,58,.6)}',
    '#fcp-espace .es-phr .w{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px;font-size:15px}',
    '#fcp-espace .es-phr .w small{font-size:12.5px;color:rgba(11,31,58,.65);overflow:hidden;text-overflow:ellipsis}',
    '#fcp-espace .es-phs{font-size:11px;padding:4px 10px;border-radius:12px;white-space:nowrap;background:#f2ede2;color:var(--navy)}',
    '#fcp-espace .es-phs.ok{background:#e2efe7;color:#2f6b4f}#fcp-espace .es-phs.p{background:#efe3c8;color:#7A5C2B}',
    '#fcp-espace .es-ofph{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:8px}',
    '#fcp-espace .es-ofph>span{position:relative;aspect-ratio:4/3;border-radius:6px;overflow:hidden;background:#eee}',
    '#fcp-espace .es-ofph img{width:100%;height:100%;object-fit:cover;display:block}',
    '#fcp-espace .es-ofph button{position:absolute;top:4px;right:4px;width:26px;height:26px;border-radius:13px;border:0;background:rgba(11,31,58,.75);color:#fff;font-size:12px;cursor:pointer}',
    '#fcp-espace .es-ofph b{position:absolute;left:0;right:0;bottom:0;padding:3px 6px;background:rgba(11,31,58,.7);color:#E2C88A;font-weight:400;font-size:10px;letter-spacing:.14em;text-transform:uppercase}',
    '#fcp-espace .es-ofadd{aspect-ratio:4/3;border:1px dashed var(--gold);border-radius:6px;display:flex;align-items:center;justify-content:center;text-align:center;padding:8px;font-size:13px;color:var(--gold-t);cursor:pointer;background:#fff}',
    '@media (max-width:520px){#fcp-espace .es-phr .es-phs{display:none}#fcp-espace .es-phr .d{width:92px;font-size:17px}}',
  ].join('\n');

  var ICONS = {
    home: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>',
    trips: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M4 16l1.6-5.2A2 2 0 0 1 7.5 9.4h9a2 2 0 0 1 1.9 1.4L20 16v3h-2.5M4 16v3h2.5M4 16h16M8 19h8"/><circle cx="7.5" cy="16.5" r="0.6"/><circle cx="16.5" cy="16.5" r="0.6"/></svg>',
    projects: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M9 3v18M12 8h4M12 12h4M12 16h2"/></svg>',
    prefs: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg>'
  };
  var TABD = { home: 'M4 11l8-7 8 7v9h-5v-6H9v6H4z', trips: 'M4 7h16v3a2 2 0 0 0 0 4v3H4v-3a2 2 0 0 0 0-4z', msg: 'M20 11.6a8 8 0 0 1-11.8 7L4 20l1.4-4.1A8 8 0 1 1 20 11.6z', profile: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20c1.5-4 4.5-6 8-6s6.5 2 8 6', bill: 'M7 3h7l4 4v14H7zM14 3v4h4M10 12h5M10 16h5', team: 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c1-3.6 3.4-5.5 6.5-5.5s5.5 1.9 6.5 5.5M16 4.3a3.5 3.5 0 0 1 0 6.4M18 14.8c1.8.7 3 2.4 3.5 5.2' };
  function tsvg(k) { return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="' + TABD[k] + '"></path></svg>'; }
  var KINDS = [['voyage', 'Voyage sur mesure'], ['experience', 'Expérience privée'], ['conciergerie', 'Conciergerie'], ['evenement', 'Événement'], ['hebergement', 'Hébergement']];
  var KIND_L = {}; KINDS.forEach(function (k) { KIND_L[k[0]] = k[1]; });
  var MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  var MONTHS_L = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  var DAYS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
  // Langue de l'application : choix du client (Profil) > adresse /en/ > langue du téléphone. La messagerie garde la langue du téléphone.
  var CL = (function () {
    var nav = ((navigator.languages && navigator.languages[0]) || navigator.language || 'fr').slice(0, 2).toLowerCase(), st = '';
    try { st = localStorage.getItem('fcp_lang') || ''; } catch (e) {}
    // Audit P1 : sur le site, la langue de la page décide (/en/ = anglais, sinon français) ; la langue du téléphone ne compte que dans l'application installée.
    var app = false; try { app = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true; } catch (e) {}
    var l = st === 'fr' || st === 'en' ? st : (/^\/en(\/|$)/.test(location.pathname) ? 'en' : (app ? (nav === 'fr' ? 'fr' : 'en') : 'fr'));
    return { lang: l, en: l === 'en', chat: st === 'fr' || st === 'en' ? st : nav };
  })();
  var HOME = CL.en ? '/en/' : '/';
  // Bandeau cookies (extension WordPress, en français) : traduit sur les pages en anglais.
  if (CL.en) (function () {
    var CK = { "La Maison utilise des cookies pour mesurer l'audience et améliorer votre visite. Vous pouvez les accepter ou les refuser, et modifier votre choix à tout moment.": 'The Maison uses cookies to measure audience and improve your visit. You can accept or decline them, and change your choice at any time.', 'Accepter': 'Accept', 'Refuser': 'Decline', 'Politique de confidentialité': 'Privacy policy' };
    function run() { var b = document.getElementById('cookie-notice'); if (!b) return false; var w = document.createTreeWalker(b, NodeFilter.SHOW_TEXT), n; while ((n = w.nextNode())) { var k = n.nodeValue.trim(); if (CK[k]) n.nodeValue = n.nodeValue.replace(k, CK[k]); } return true; }
    var tries = 0, iv = setInterval(function () { if (run() || ++tries > 40) clearInterval(iv); }, 250);
  })();
  /* ---------- Langue du client ----------
     Choix enregistré (Profil) > adresse /en/ > langue du téléphone. Tout l'affichage suit : textes, dates, formulaires, messages.
     La traduction s'applique à l'écran rendu (dictionnaire ci-dessous), y compris aux fenêtres ouvertes par-dessus. */
  var EN = {
    'Mon voyage': 'My journey', 'Trajets': 'Trips', 'Messages': 'Messages', 'Factures': 'Invoices', 'Profil': 'Profile', 'Mon espace': 'My space', 'Navigation': 'Navigation',
    'Voir les autres gammes ›': 'See the other ranges ›', 'Votre gamme habituelle, d’après vos préférences.': 'Your usual range, from your preferences.', 'Gamme de véhicule': 'Vehicle range',
    'Supprimer mon compte': 'Delete my account', 'Supprimer définitivement': 'Delete permanently', 'Suppression…': 'Deleting…', 'Annuler': 'Cancel', 'Pour confirmer, tapez SUPPRIMER': 'To confirm, type DELETE',
    'Toutes vos données personnelles seront supprimées : votre identité et vos coordonnées, vos préférences, vos adresses et dates enregistrées, vos messages, vos recommandations et l’accès à cet espace. Cette action est définitive.': 'All your personal data will be deleted: your identity and contact details, preferences, saved addresses and dates, messages, recommendations and access to this space. This cannot be undone.',
    'Seules vos factures et vos paiements passés sont conservés dix ans, comme la loi l’impose, sans votre nom, votre e-mail ni votre téléphone. Une course à venir doit d’abord être annulée.': 'Only your past invoices and payments are kept for ten years, as required by law, without your name, e-mail or phone number. Any upcoming trip must be cancelled first.',
    'Votre compte a été supprimé.': 'Your account has been deleted.', 'Vos données personnelles ont été effacées. Merci de la confiance que vous avez accordée à la Maison : nos portes vous restent ouvertes.': 'Your personal data has been erased. Thank you for the trust you placed in the Maison: our doors remain open to you.',
    'Bonsoir,': 'Good evening,', 'Bonjour,': 'Hello,', 'Bonsoir': 'Good evening', 'Bonjour': 'Hello', 'Se déconnecter': 'Sign out', 'Retour au site': 'Back to the website',
    'Votre prochain trajet': 'Your next journey', 'Votre prochaine prise en charge': 'Your next pick-up', 'Prochaine prise en charge': 'Next pick-up', 'Prise en charge': 'Pick-up', 'Destination': 'Destination', 'Prestation': 'Service',
    'Réserver': 'Book', 'Réserver votre prochain trajet': 'Book your next journey', 'Refaire un trajet': 'Book again', 'À suivre': 'To follow up', 'Écrire à la Maison…': 'Write to the Maison…', 'Écrire à la Maison': 'Write to the Maison', 'Écrivez à la Maison': 'Write to the Maison',
    'Transfert': 'Transfer', 'Mise à disposition': 'Chauffeur at disposal', 'Excursion': 'Excursion', 'Sur mesure': 'Bespoke', 'City tour': 'City tour',
    'Aéroport, gare, hôtel': 'Airport, station, hotel', 'Votre chauffeur, à l’heure ou à la journée': 'Your chauffeur, by the hour or the day', 'Versailles, Giverny, Paris…': 'Versailles, Giverny, Paris…', 'Voyage, conciergerie, événement': 'Travel, concierge, events',
    'Écrire à mon chauffeur': 'Message my chauffeur', 'Voir mon reçu': 'View my receipt', 'Mon reçu': 'My receipt', '★ Noter ce trajet': '★ Rate this journey', 'Noter mon trajet': 'Rate my journey', 'J’ai oublié un objet': 'I left something behind', 'J’ai oublié un objet ›': 'I left something behind ›',
    'Projet en cours': 'Project in progress', 'Suivre ›': 'Follow ›', 'Propositions reçues': 'Proposals received', 'Voir et choisir ›': 'View and choose ›', 'À régler': 'To be paid', 'Régler ›': 'Pay ›',
    'Votre chauffeur vous est présenté dès qu’il est attribué, la veille au plus tard.': 'Your chauffeur is introduced as soon as assigned, the day before at the latest.',
    'Chauffeur attribué': 'Chauffeur assigned', 'Demande reçue': 'Request received', 'En préparation': 'In preparation', 'Proposition envoyée': 'Proposal sent', 'Confirmée': 'Confirmed', 'Confirmée · chauffeur attribué': 'Confirmed · chauffeur assigned', 'Terminée': 'Completed', 'Annulée': 'Cancelled', 'Expirée': 'Expired',
    'En route': 'On the way', 'Sur place': 'On site', 'À bord': 'On board', 'Envies reçues': 'Wishes received', 'Proposition': 'Proposal', 'Accompagnement': 'Assistance',
    'Réservations': 'Bookings', 'Tarif': 'Rate', 'Palier': 'Volume tier', 'Tarif négocié de votre compte': 'Your account’s negotiated rate', 'Règlement': 'Payment', 'Facture mensuelle de votre société': 'Your company’s monthly invoice', 'En fin de mois, sur relevé': 'At the end of the month, on statement', 'Tarif négocié de votre compte · réglé sur facture mensuelle': 'Your account’s negotiated rate · on monthly invoice', 'Réglé sur la facture mensuelle de votre société : rien à payer maintenant. La Maison confirme votre trajet.': 'Charged to your company’s monthly invoice: nothing to pay now. The Maison confirms your trip.', 'Service opéré par French Class Prestige': 'Service operated by French Class Prestige', 'Événements et programmes': 'Events and programmes', 'Coordination de la Maison': 'Maison coordination', 'Écrire au coordinateur ›': 'Message the coordinator ›', 'Suivi en direct ›': 'Live tracking ›', 'Service permanent': 'Ongoing service', 'Invités': 'Guests', 'Aucun trajet': 'No trip', 'Copier son lien personnel ›': 'Copy their personal link ›', 'Chargement du programme…': 'Loading the programme…',
    'Les véhicules apparaissent sur la carte dès qu’un chauffeur est en route vers un invité.': 'Vehicles appear on the map as soon as a chauffeur is on the way to a guest.', 'Pour ajouter un invité ou modifier le plan de mission, écrivez à la Maison : elle ajuste et affecte les chauffeurs.': 'To add a guest or change the mission plan, message the Maison: it adjusts and assigns the chauffeurs.', 'Équipe': 'Team', 'Planning de l’équipe': 'Team schedule', 'Toute l’équipe': 'Whole team', 'Moi': 'Me', 'Un invité': 'A guest', 'Pour qui ?': 'Who is travelling?', 'Réserver pour': 'Book for', 'Réserver pour moi': 'Book for myself', 'Voyageur': 'Traveller', 'Vous-même': 'Yourself', 'Réservé par vous': 'Booked by you', 'Chauffeur bientôt confirmé': 'Chauffeur to be confirmed', '7 jours': '7 days', '14 jours': '14 days', '30 jours': '30 days', 'Aucun trajet prévu sur cette période.': 'No trips planned for this period.', 'Réservez son prochain trajet ci-dessous.': 'Book their next trip below.', 'Réservez le prochain trajet d’un collaborateur ci-dessous.': 'Book a colleague’s next trip below.',
    'Les trajets de vos collaborateurs, jour par jour. Réservez pour l’un d’eux en un geste : la Maison le prend en charge et vous tient informée.': 'Your colleagues’ trips, day by day. Book for any of them in one tap: the Maison takes care of it and keeps you informed.', 'Nouvelle réservation': 'New booking', 'Réserver pour un client': 'Book for a client', 'Réserver pour un collaborateur': 'Book for a colleague', 'Réserver à nouveau ›': 'Book again ›', 'Aucun trajet à venir': 'No upcoming journey', 'Aucun trajet passé': 'No past journey',
    'Votre prochaine demande apparaîtra ici, avec son statut.': 'Your next request will appear here, with its status.', 'Vos trajets réalisés s’afficheront ici.': 'Your completed journeys will appear here.', 'Chargement de vos trajets…': 'Loading your journeys…', 'Chargement…': 'Loading…', 'Chargement de vos préférences…': 'Loading your preferences…',
    'Mes projets sur mesure': 'My bespoke projects', 'Mes projets': 'My projects', 'Nouveau projet': 'New project', 'Composer un projet': 'Compose a project', 'Composez un projet sur mesure': 'compose a bespoke project', 'Aucun projet pour le moment': 'No project yet',
    'Voyages, expériences, conciergerie : tout ce que la Maison compose pour vous.': 'Travel, experiences, concierge: everything the Maison composes for you.', 'Un séjour, une soirée, une surprise : dites-nous votre envie, nous composons le reste.': 'A stay, an evening, a surprise: tell us your wish, we compose the rest.',
    'Type de projet': 'Type of project', 'Voyage sur mesure': 'Bespoke travel', 'Expérience privée': 'Private experience', 'Conciergerie': 'Concierge', 'Événement': 'Event', 'Hébergement': 'Accommodation',
    'Destination ou lieu': 'Destination or place', 'Du': 'From', 'Au (facultatif)': 'To (optional)', 'Nombre de personnes': 'Number of guests', 'Vos envies': 'Your wishes', 'Rythme, adresses, occasion, budget indicatif…': 'Pace, places, occasion, indicative budget…',
    'Quelques mots suffisent. La Maison compose votre programme et vous adresse une proposition personnalisée.': 'A few words are enough. The Maison composes your programme and sends you a personalised proposal.',
    'Confier mon projet à la Maison': 'Entrust my project to the Maison', 'Votre projet est entre nos mains.': 'Your project is in our hands.', 'Un membre de la Maison vous recontacte, sous 2 heures, de 7 h à 21 h, puis vous adresse une proposition personnalisée.': 'A member of the Maison will contact you, within 2 hours, 7 am to 9 pm, then send you a personalised proposal.',
    'Ex. Cannes et la Riviera': 'E.g. Cannes and the Riviera', 'Choisir cette proposition': 'Choose this proposal', 'Votre choix': 'Your choice', 'Choix impossible': 'Choice unavailable', 'Paiement indisponible': 'Payment unavailable', 'Ouverture du paiement…': 'Opening payment…',
    'Réserver votre chauffeur': 'Book your chauffeur', 'Paris': 'Paris', 'Votre excursion': 'Your excursion', 'Avec un guide-conférencier': 'With a licensed guide', 'Un guide-conférencier vous accompagne pendant le circuit': 'A licensed guide accompanies you throughout the tour',
    'Une autre envie (Champagne, Loire, Normandie, Fontainebleau…) ?': 'Another wish (Champagne, Loire Valley, Normandy, Fontainebleau…)?',
    'Adresse ou hôtel à Paris': 'Address or hotel in Paris', 'Adresse, hôtel, aéroport ou gare': 'Address, hotel, airport or station', 'Date': 'Date', 'Heure': 'Time', 'Durée': 'Duration', 'Passagers': 'Passengers', 'Bagages': 'Luggage', 'Gamme': 'Class',
    'En soute': 'Suitcases', 'Grandes valises': 'Large suitcases', 'En cabine': 'Cabin', 'Bagages à main': 'Hand luggage', 'Plus : En soute': 'More: suitcases', 'Moins : En soute': 'Less: suitcases', 'Plus : En cabine': 'More: cabin', 'Moins : En cabine': 'Less: cabin',
    'Au-delà de 2 bagages en soute et 2 en cabine, nous vous réservons un Van.': 'Beyond 2 suitcases and 2 carry-ons, we book you a Van.',
    'Confort': 'Comfort', 'Business': 'Business', 'First': 'First', 'Van': 'Van', 'Van VIP': 'VIP Van', 'Sprinter VIP': 'VIP Sprinter', 'Groupe': 'Group',
    'Tesla ou Mercedes Classe C · 3 passagers · 2 valises + 2 bagages cabine': 'Tesla or Mercedes C-Class · 3 passengers · 2 suitcases + 2 carry-ons', 'Mercedes Classe E · 3 passagers · 2 valises + 2 bagages cabine': 'Mercedes E-Class · 3 passengers · 2 suitcases + 2 carry-ons',
    'Mercedes Classe S récente · 3 passagers · 2 valises + 2 bagages cabine': 'Latest Mercedes S-Class · 3 passengers · 2 suitcases + 2 carry-ons', 'Mercedes Classe V · jusqu’à 7 passagers · bagages volumineux': 'Mercedes V-Class · up to 7 passengers · bulky luggage',
    'Mercedes Classe V aménagée VIP · jusqu’à 7 passagers · tarif sur mesure': 'VIP-fitted Mercedes V-Class · up to 7 passengers · bespoke rate', 'Mercedes Sprinter aménagé VIP · groupes et délégations · tarif sur mesure': 'VIP-fitted Mercedes Sprinter · groups and delegations · bespoke rate',
    'Tarif sur mesure': 'Bespoke rate', 'Tarif sur mesure, confirmé par la Maison.': 'Bespoke rate, confirmed by the Maison.', 'Retour au tarif sur mesure.': 'Back to bespoke rate.', 'Tarif fixe dès que l’adresse est reconnue. Sinon, la Maison vous adresse un tarif sur mesure.': 'Fixed rate as soon as the address is recognised. Otherwise, the Maison sends you a bespoke rate.',
    'Service Greeter pour le retour': 'Greeter Service for the return', 'La même assistance à l’aéroport pour votre trajet retour. 250 € + 50 € par personne supplémentaire.': 'The same airport assistance for your return journey. €250 + €50 per additional person.',
    'Nombre exact de voyageurs, enfants compris.': 'Exact number of travellers, children included.', 'Indiquez le nombre exact de passagers.': 'Select the exact number of passengers.', 'Indiquez la date et l’heure de votre retour.': 'Enter the date and time of your return.', 'Le retour doit être postérieur à l’aller.': 'The return must be later than the outbound journey.',
    'Et votre retour ?': 'And your return?', 'Réservez-le maintenant : même gamme, votre chauffeur si disponible, prix garanti. Une seule réservation, l’esprit libre.': 'Book it now: same class, your chauffeur if available, guaranteed price. One booking, peace of mind.',
    'Date du retour': 'Return date', 'Vol retour': 'Return flight', 'Numéro de vol': 'Flight number', 'Votre chauffeur suit votre vol et s’adapte à l’heure réelle d’arrivée.': 'Your chauffeur follows your flight and adapts to the actual arrival time.',
    'Je voyage avec des enfants': 'I am travelling with children', 'Indiquez l’âge de chaque enfant : nous installons le siège adapté avant votre arrivée.': 'Indicate each child’s age: we install the right seat before you arrive.', '+ Ajouter un enfant': '+ Add a child', 'Retirer cet enfant': 'Remove this child',
    'Âges indicatifs : le siège est ajusté à la taille et au poids de l’enfant, conformément à la réglementation.': 'Indicative ages: the seat is adjusted to the child’s height and weight, in line with regulations.', 'Moins de 1 an': 'Under 1', '1 an': '1 year', '11 ans et +': '11 and over',
    'Je réserve pour quelqu’un d’autre': 'I am booking for someone else', 'Accueil avec panneau nominatif': 'Name-board welcome', 'Nom du passager': 'Passenger’s name', 'Nom de la personne accueillie': 'Name of the person welcomed', 'Téléphone du passager': 'Passenger’s phone', 'E-mail du passager · facultatif': 'Passenger’s e-mail · optional',
    'Pour que le chauffeur puisse le joindre': 'So the chauffeur can reach them', 'Pour lui envoyer son accès à Mon espace': 'To send them access to My space', 'Un mot pour votre chauffeur (facultatif)': 'A word for your chauffeur (optional)', 'Code d’accès, étage, arrêt en route…': 'Door code, floor, stop on the way…',
    'Vérifier ma réservation': 'Review my booking', 'Récapitulatif': 'Summary', 'Votre réservation': 'Your booking', 'Total TTC': 'Total incl. VAT', 'Modifier': 'Edit', 'Date et heure': 'Date and time', 'Retour': 'Return', 'Oui': 'Yes', 'Non': 'No', 'Panneau nominatif': 'Name board', 'Pour un tiers': 'For someone else', 'Sièges enfants': 'Child seats', 'Aucun': 'None',
    'Paiement sécurisé par Stripe : Apple Pay, Google Pay ou carte bancaire. Votre carte peut être enregistrée pour vos prochaines réservations.': 'Secure payment by Stripe: Apple Pay, Google Pay or card. Your card can be saved for future bookings.', '🔒 Paiement chiffré · 3D Secure': '🔒 Encrypted payment · 3D Secure',
    '· Sans frais jusqu’à 24 h avant un transfert, 48 h avant une mise à disposition ou un groupe.': '· Free of charge up to 24 h before a transfer, 48 h before a chauffeur-at-disposal booking or a group.', '· Remboursement en avoir valable un an, ou sur le moyen de paiement si vous le demandez.': '· Refund as a credit valid one year, or to your payment method on request.', '· Vol retardé : suivi sans frais. Vol annulé : report sans frais ou avoir.': '· Delayed flight: tracked free of charge. Cancelled flight: free rescheduling or credit.',
    'Voir mes trajets': 'View my journeys', 'Réserver un autre trajet': 'Book another journey', 'Vérifiez les champs indiqués.': 'Please check the highlighted fields.', 'Connexion interrompue. Réessayez, ou écrivez-nous sur WhatsApp.': 'Connection lost. Try again, or write to us on WhatsApp.', 'L’envoi n’a pas abouti. Réessayez, ou écrivez-nous sur WhatsApp.': 'Sending failed. Try again, or write to us on WhatsApp.',
    '⇅ Inverser le départ et l’arrivée': '⇅ Swap pick-up and destination', '★ Ajouter à mes adresses': '★ Add to my addresses', 'Suivi de vol, accueil nominatif et temps d’attente offert inclus.': 'Flight tracking, name-board welcome and complimentary waiting time included.',
    'Votre chauffeur reste à vos côtés': 'Your chauffeur stays by your side', 'Il vous attend entre chaque étape. Vous pouvez modifier le programme ou prolonger depuis votre espace, à tout moment.': 'He waits for you between each stop. You can change the programme or extend it from your space, at any time.',
    '20 km inclus par heure : 100 km la demi-journée, 200 km par jour. Au-delà, le kilomètre est facturé au tarif de la gamme : Confort 2,50 €, Business 3,13 €, First 5,63 €, Van 3,50 €.': '20 km included per hour: 100 km for a half day, 200 km per day. Beyond that, each kilometre is charged at the range rate: Comfort €2.50, Business €3.13, First €5.63, Van €3.50.',
    'Supplément': 'Supplement', 'Supplément · mise à disposition': 'Supplement · chauffeur service',
    'Les heures sont décomptées de la prise en charge prévue à la dépose finale. Au-delà du forfait, une tolérance de 15 minutes vous est offerte ; ensuite, toute heure commencée est due au tarif horaire de la gamme : Confort 75 €, Business 90 €, First 140 €, Van 100 €.': 'Hours run from the scheduled pick-up to the final drop-off. Beyond the package, 15 minutes’ grace is offered; after that, each hour started is charged at the class hourly rate: Comfort €75, Business €90, First €140, Van €100.',
    'À l’heure': 'By the hour', 'Demi-journée': 'Half day', 'Journée': 'Full day', 'Plusieurs jours': 'Several days', 'dès 3 h': 'from 3 h', '10 h · 200 km / jour': '10 h · 200 km / day', 'Le même chauffeur, du premier au dernier jour': 'The same chauffeur, from first to last day',
    'Sprinter, minibus ou autocar, avec une berline pour vos invités d’honneur si vous le souhaitez. Votre proposition chiffrée arrive sous 2 heures, de 7 h à 21 h, par WhatsApp et e-mail.': 'Sprinter, minibus or coach, with a sedan for your guests of honour if you wish. Your quote arrives within 2 hours, 7 am to 9 pm, by WhatsApp and e-mail.',
    'Messages': 'Messages', 'Écrivez à votre chauffeur dans votre langue : il lit votre message traduit, et ses réponses vous arrivent traduites. Aucun numéro n’est échangé.': 'Write to your chauffeur in your language: they read your message translated, and their replies reach you translated. No phone numbers are exchanged.',
    'Une question, un changement ? Réponse sous 2 heures, de 7 h à 21 h.': 'A question, a change? Reply within 2 hours, 7 am to 9 pm.', 'Conciergerie French Class Prestige · WhatsApp': 'French Class Prestige Concierge · WhatsApp', 'Modifier ou poser une question': 'Change or ask a question', 'Fermer': 'Close', 'Envoi…': 'Sending…', 'Envoyer': 'Send',
    'Facturation': 'Invoicing', 'À la fin de chaque course, votre reçu vous est envoyé par e-mail. Il détaille le montant hors taxes, la TVA et le total : il convient à vos notes de frais.': 'After each journey, your receipt is e-mailed to you. It details the amount before tax, VAT and the total: suitable for expense claims.',
    'Aucun reçu pour le moment': 'No receipt yet', 'Le reçu d’un trajet apparaît ici dès que votre chauffeur l’a terminé.': 'A journey’s receipt appears here as soon as your chauffeur has completed it.', 'Voir': 'View', 'Recevoir par e-mail': 'Receive by e-mail', 'Envoyé ✓': 'Sent ✓', 'Envoi impossible': 'Sending failed',
    'Besoin d’une facture au nom de votre société ?': 'Need an invoice in your company’s name?', 'Vos factures et relevés': 'Your invoices and statements', 'Ils arrivent prochainement dans cet espace. En attendant, la Maison vous les adresse par e-mail chaque mois.': 'They are coming soon to this space. Meanwhile, the Maison e-mails them to you every month.',
    'Objet oublié': 'Item left behind', 'Quel objet ?': 'What item?', 'Où vous le rapporter ?': 'Where should we return it?', 'Quand (facultatif)': 'When (optional)', 'Adresse à Paris ou en Île-de-France': 'Address in Paris or Île-de-France', 'Ex. demain après 18 h': 'E.g. tomorrow after 6 pm', 'Ex. écharpe en cachemire beige, sur la banquette arrière': 'E.g. beige cashmere scarf, on the back seat',
    'Prévenir mon chauffeur': 'Alert my chauffeur', 'Annuler': 'Cancel', 'Signalé, le chauffeur vérifie': 'Reported, the chauffeur is checking', 'Retrouvé, restitution à régler': 'Found, return to be paid', 'Pas retrouvé dans le véhicule': 'Not found in the vehicle', 'Restitution réglée, en cours': 'Return paid, on its way', 'Objet rendu': 'Item returned',
    'Mes préférences': 'My preferences', 'Les indiquer ›': 'Set them ›', 'Aucune préférence enregistrée.': 'No preference saved yet.', 'Vos préférences sont transmises à chaque chauffeur, sans que vous ayez à les répéter.': 'Your preferences are passed to every chauffeur, so you never have to repeat them.',
    'Dites-le une fois. La Maison les transmet à chaque chauffeur, à chaque trajet. Visibles uniquement par votre chauffeur et la Maison.': 'Say it once. The Maison passes them on to every chauffeur, on every journey. Visible only to your chauffeur and the Maison.',
    'À bord, comme vous l’aimez': 'On board, just as you like it', 'Température': 'Temperature', 'Ambiance': 'Ambience', 'Silence': 'Silence', 'Conversation': 'Conversation', 'Musique douce': 'Soft music', 'Jazz': 'Jazz', 'Eau à bord': 'Water on board', 'Plate': 'Still', 'Pétillante': 'Sparkling', 'Aucune': 'None',
    'Langue du chauffeur': 'Chauffeur’s language', 'Ouverture de porte': 'Door opening', 'Oui, toujours': 'Yes, always', 'Seulement à l’hôtel': 'Only at the hotel', 'Non merci': 'No thank you', 'Presse à bord': 'Press on board', 'Équipement': 'Equipment', 'Siège auto': 'Child seat',
    'Mon chauffeur préféré': 'My preferred chauffeur', 'Choisissez un chauffeur qui vous a déjà conduit. À chaque réservation, la Maison le sollicite en premier ; s’il n’est pas disponible, un autre chauffeur de la Maison vous est confié.': 'Choose a chauffeur who has already driven you. For every booking, the Maison asks them first; if unavailable, another Maison chauffeur is assigned.',
    'Après votre premier trajet, vous pourrez choisir ici le chauffeur qui vous a conduit.': 'After your first journey, you can choose here the chauffeur who drove you.', 'Mes adresses': 'My addresses', 'Aucune adresse enregistrée pour le moment.': 'No address saved yet.', 'Proposées en un geste quand vous réservez. Ajoutez-en depuis l’écran Réserver.': 'Offered in one tap when you book. Add some from the Book screen.',
    'Les dates qui comptent': 'Dates that matter', 'Occasion': 'Occasion', 'Ex. Anniversaire de mariage': 'E.g. Wedding anniversary', 'Jour': 'Day', 'Mois': 'Month', 'Ajouter': 'Add', 'Si vous voyagez avec nous ce jour-là, la Maison prévoit une attention discrète.': 'If you travel with us that day, the Maison plans a discreet touch.',
    'Enregistrer': 'Save', 'Enregistré': 'Saved', 'Enregistrement…': 'Saving…', 'Modifications non enregistrées': 'Unsaved changes', 'Un mot pour votre chauffeur (facultatif)': 'A word for your chauffeur (optional)', 'Ex. siège avant reculé, arrêt fleuriste possible': 'E.g. front seat pushed back, florist stop possible', 'Note': 'Note',
    'Adresses et dates qui comptent': 'Addresses and dates that matter', 'Mon compte': 'My account', 'E-mail': 'E-mail', 'Téléphone': 'Phone', 'Enregistré': 'Saved', 'À indiquer lors d’une réservation': 'To be given when booking', 'Compte personnel': 'Personal account', 'Actif': 'Active', 'Basculer ›': 'Switch ›', 'Client de la Maison': 'Client of the Maison', 'Personnel': 'Personal',
    'Notifications': 'Notifications', 'Ce navigateur ne permet pas les notifications. Le suivi reste visible ici et par e-mail.': 'This browser does not support notifications. Tracking remains visible here and by e-mail.', 'Installez l’application French Class Prestige': 'Install the French Class Prestige app', 'Installer': 'Install', 'Masquer': 'Hide', 'Copier le lien': 'Copy link', 'Lien copié': 'Link copied',
    'Vos trajets, votre chauffeur et la Maison, en un geste depuis votre écran d’accueil.': 'Your journeys, your chauffeur and the Maison, one tap from your home screen.',
    'Accédez à votre espace': 'Access your space', 'Indiquez l’adresse e-mail utilisée pour vos demandes. Nous vous envoyons un code de connexion, sans mot de passe.': 'Enter the e-mail address used for your requests. We send you a sign-in code, no password needed.', 'Adresse e-mail': 'E-mail address', 'vous@exemple.com': 'you@example.com',
    'Recevoir mon code': 'Receive my code', 'Me connecter': 'Sign in', 'Première fois ?': 'First time?', 'Créer mon compte': 'Create my account', 'Déjà client ?': 'Already a client?', 'Code reçu par e-mail': 'Code received by e-mail', 'Votre code est parti.': 'Your code is on its way.', 'Utiliser une autre adresse': 'Use another address', 'Recevoir un nouveau lien': 'Get a new link',
    'Rien reçu ? Regardez dans les indésirables, ou écrivez-nous sur WhatsApp.': 'Nothing received? Check your spam folder, or write to us on WhatsApp.', 'Saisissez les 6 chiffres reçus par e-mail.': 'Enter the 6 digits received by e-mail.', 'Indiquez une adresse e-mail valide.': 'Please enter a valid e-mail address.',
    'Vous pouvez aussi toucher le bouton de l’e-mail. Sur iPhone, pour installer l’application, préférez le code : il vous garde dans Safari.': 'You can also tap the button in the e-mail. On iPhone, to install the app, use the code: it keeps you in Safari.',
    'Quelques informations, et votre espace est prêt : réservations, suivi de votre chauffeur, reçus et préférences à bord. Sans mot de passe : vous vous connectez avec un code reçu par e-mail.': 'A few details and your space is ready: bookings, chauffeur tracking, receipts and on-board preferences. No password: you sign in with a code received by e-mail.',
    'Civilité · facultatif': 'Title · optional', 'Madame': 'Mrs', 'Monsieur': 'Mr',     'Prénom': 'First name', 'Nom': 'Last name', 'Téléphone (WhatsApp de préférence)': 'Phone (WhatsApp preferred)', 'J’accepte les': 'I accept the', 'conditions de réservation': 'booking terms', 'et la politique de confidentialité de la Maison.': 'and the Maison’s privacy policy.', 'politique de confidentialité': 'privacy policy',
    'Recevoir, de temps en temps, les nouvelles de la Maison (facultatif).': 'Receive news from the Maison from time to time (optional).', 'en une minute. Votre espace s’ouvre aussi dès votre première demande.': 'in one minute. Your space also opens with your first request.', '. Entreprises : votre accès peut aussi être créé par la Maison.': '. Companies: your access can also be created by the Maison.',
    'J’accepte que French Class Prestige utilise ces informations pour préparer ma proposition, conformément à la': 'I agree that French Class Prestige uses this information to prepare my proposal, in accordance with the',
    'Vos trajets,': 'Your journeys,', 'en un seul endroit.': 'in one place.', 'Où vous emmène-t-on ?': 'Where shall we take you?', 'Connexion impossible pour le moment. Réessayez.': 'Sign-in unavailable for now. Please try again.', 'Connexion impossible pour le moment.': 'Sign-in unavailable for now.', 'Connexion…': 'Signing in…', 'Un instant.': 'One moment.',
    'Date à confirmer': 'Date to be confirmed', 'Votre chauffeur vous attend': 'Your chauffeur is waiting for you', 'Votre véhicule sur place': 'Your vehicle on site', 'Aucun trajet prévu pour le moment.': 'No journey planned yet.', 'Réservez en quelques instants : à tarif fixe, votre réservation est confirmée dès le paiement sécurisé.': 'Book in moments: at a fixed price, your booking is confirmed as soon as your secure payment is approved.', 'Réserver un trajet': 'Book a journey',
    '8 et +': '8 and more', 'Château de Versailles': 'Palace of Versailles', 'Giverny · jardins de Monet': 'Giverny · Monet’s gardens', 'Paris en profondeur': 'Paris in depth', 'Versailles & Giverny': 'Versailles & Giverny', 'Avec un guide-conférencier': 'With a licensed guide',
    'Langue': 'Language', 'Français': 'Français', 'English': 'English', 'Votre espace et nos messages s’affichent dans cette langue.': 'Your space and our messages appear in this language.'
  };
  Object.assign(EN, {
    'Le plus convivial': 'The most convivial', 'Le plus souple': 'The most flexible', 'Pour vos invités d’honneur': 'For your guests of honour', 'Gamme souhaitée': 'Preferred range', 'Berline des invités d’honneur': 'Sedan for guests of honour',
    'Le groupe voyage en peu de véhicules, avec un chef de convoi.': 'The group travels in few vehicles, with a convoy leader.', 'Tout le groupe voyage ensemble : un seul chauffeur, un seul point de rendez-vous.': 'The whole group travels together: one chauffeur, one meeting point.',
    'Plusieurs véhicules : horaires ou destinations différents, et un confort de berline pour chacun.': 'Several vehicles: different times or destinations, and sedan comfort for everyone.',
    'Un Sprinter VIP, un autocar, un convoi sur mesure ?': 'A VIP Sprinter, a coach, a bespoke convoy?', 'Précisez-le en note : la Maison compose la flotte exacte avec vous. Votre proposition chiffrée arrive sous 2 heures, de 7 h à 21 h, par WhatsApp et e-mail.': 'Mention it in the note: the Maison composes the exact fleet with you. Your quote arrives within 2 hours, 7 am to 9 pm, by WhatsApp and email.'
  });
  var G_EN = { 'Berline Confort': 'Comfort sedan', 'Berlines Confort': 'Comfort sedans', 'Berline Business': 'Business sedan', 'Berlines Business': 'Business sedans', 'Berline First': 'First sedan', 'Berlines First': 'First sedans', 'Vans': 'Vans', 'Sprinters': 'Sprinters', 'Autocar': 'Coach', 'Autocars': 'Coaches' };
  function fleetEn(t) { return t.replace(/Berlines? (Confort|Business|First)|Autocars?/g, function (m) { return G_EN[m] || m; }); }
  /* Inscription entreprise et profil de l'entreprise. */
  var EN_CO = {
    'Particulier': 'Individual', 'Entreprise': 'Company', 'Société': 'Company', 'Votre fonction · facultatif': 'Your position · optional',
    'Département concerné par les déplacements': 'Department the travel is for', 'Choisir…': 'Choose…',
    'Direction générale': 'General management', 'Administration': 'Administration', 'Commercial': 'Sales', 'Marketing': 'Marketing', 'Communication': 'Communications', 'Ressources humaines': 'Human resources', 'Achats': 'Purchasing', 'Autre': 'Other',
    'Ouvrez l’espace de votre entreprise : réservations pour vos collaborateurs, suivi des chauffeurs, reçus et relevés. Les comptes entreprise bénéficient d’une réponse prioritaire de la Maison. Sans mot de passe : vous vous connectez avec un code reçu par e-mail.': 'Open your company space: bookings for your team, chauffeur tracking, receipts and statements. Company accounts receive a priority response from the Maison. No password: you sign in with a code sent by e-mail.',
    'Quelques informations, et votre espace est prêt : réservations, suivi de votre chauffeur, reçus et préférences à bord. Sans mot de passe : vous vous connectez avec un code reçu par e-mail.': 'A few details and your space is ready: bookings, chauffeur tracking, receipts and on-board preferences. No password: you sign in with a code sent by e-mail.',
    'Votre compte entreprise est validé par la Maison ; en attendant, vous réservez et réglez par carte.': 'Your company account is validated by the Maison; in the meantime, you book and pay by card.',
    'Entreprises : votre accès peut aussi être créé par la Maison.': 'Companies: the Maison can also create your access.',
    'Compte entreprise': 'Company account', 'En cours de validation par la Maison': 'Being validated by the Maison',
    'Vous pouvez déjà réserver : le règlement se fait par carte en attendant. La Maison vous contacte pour la facturation mensuelle.': 'You can already book: payment is by card in the meantime. The Maison will contact you about monthly invoicing.',
    'Profil de votre entreprise': 'Your company profile', 'Une minute pour mieux vous servir': 'One minute to serve you better',
    'Vos besoins de déplacement nous permettent de préparer votre compte et de vous répondre en priorité.': 'Your travel needs help us prepare your account and answer you as a priority.',
    'Compléter le profil ›': 'Complete the profile ›',
    'Combien de collaborateurs compte votre entreprise ?': 'How many employees does your company have?',
    'Combien prennent régulièrement un taxi ou un VTC ?': 'How many regularly take a taxi or a ride-hailing car?',
    'Combien de trajets par mois, environ ?': 'About how many trips per month?',
    'Quels besoins ? (plusieurs choix possibles)': 'Which needs? (several choices possible)',
    'Qui assure ces trajets aujourd’hui ?': 'Who handles these trips today?',
    'Budget mensuel consacré aux déplacements · facultatif': 'Monthly travel budget · optional',
    'une minute pour que la Maison prépare votre compte et vous réponde en priorité. Vos réponses restent confidentielles.': 'one minute for the Maison to prepare your account and answer you as a priority. Your answers remain confidential.',
    '‹ Accueil': '‹ Home', 'Enregistrer le profil': 'Save the profile', 'Enregistrement…': 'Saving…', 'Plus tard': 'Later', 'Accueil': 'Home',
    'Répondez aux quatre premières questions ; le budget reste facultatif.': 'Please answer the first four questions; the budget is optional.',
    'Indiquez le nom de votre société.': 'Enter your company name.', 'Choisissez le département concerné.': 'Choose the department concerned.',
    'Ce profil est complété par l’administrateur du compte.': 'This profile is completed by the account administrator.',
    '1 à 10': '1 to 10', '11 à 50': '11 to 50', '51 à 250': '51 to 250', 'Plus de 250': 'More than 250', '1 à 5': '1 to 5', '6 à 20': '6 to 20', 'Plus de 20': 'More than 20',
    'Moins de 5': 'Fewer than 5', '5 à 20': '5 to 20', '20 à 50': '20 to 50', 'Plus de 50': 'More than 50',
    'Aéroports et gares': 'Airports and stations', 'Rendez-vous dans Paris': 'Meetings in Paris', 'Mise à disposition': 'Chauffeur by the hour', 'Roadshows': 'Roadshows', 'Séminaires': 'Seminars', 'Événements': 'Events',
    'Taxi': 'Taxi', 'Application de VTC': 'Ride-hailing app', 'Chauffeur privé ou société de chauffeurs privés': 'Private chauffeur or chauffeur company', 'Chauffeur salarié': 'In-house driver', 'Agence qui sous-traite': 'Agency that subcontracts', 'Rien de régulier': 'Nothing regular',
    'Moins de 500 €': 'Under €500', '500 à 1 500 €': '€500 to €1,500', '1 500 à 5 000 €': '€1,500 to €5,000', 'Plus de 5 000 €': 'Over €5,000'
  };
  var EN_EV = {
    'Mes envies': 'My wishes', 'Suggestions de la Maison': 'Suggestions from the Maison', 'Ce qui vous fait envie': 'What you enjoy', 'Choisissez librement, rien n’est obligatoire.': 'Choose freely, nothing is required.',
    'Voyages et séjours': 'Travel and stays', 'Avec nos agences et hôtels partenaires, en France et à l’étranger.': 'With our partner agencies and hotels, in France and abroad.', 'Vos moments': 'Your moments', 'Budget indicatif': 'Indicative budget',
    'Mes voyages': 'My trips', 'Destination': 'Destination', 'Du': 'From', 'Au': 'To', 'Ajouter': 'Add', 'Autour de moi': 'Around me', 'La Sélection de la Maison': 'The Maison’s Selection', 'Dites-nous vos envies': 'Tell us what you enjoy',
    'Tables, expériences, séjours : la Maison choisit pour vous.': 'Tables, experiences, stays: the Maison chooses for you.', 'Pour vous, cette semaine': 'For you, this week', 'Recevoir ma sélection ›': 'Receive my selection ›',
    'Envies et séjours': 'Wishes and stays', 'Activées': 'On', 'Désactivées': 'Off', 'Gastronomie': 'Fine dining', 'Culture et musées': 'Culture and museums', 'Bien-être': 'Wellness', 'Vie nocturne': 'Nightlife', 'Nature et châteaux': 'Nature and châteaux',
    'En famille': 'With family', 'Sport': 'Sport', 'Week-ends en France': 'Weekends in France', 'Séjours à l’étranger': 'Stays abroad', 'Voyages sur mesure': 'Tailor-made journeys', 'Croisières': 'Cruises', 'Soirée': 'Evening', 'Journée': 'Day', 'Week-end': 'Weekend',
    'Des propositions choisies pour vous : tables, expériences, séjours. Vous pouvez les couper à tout moment.': 'Hand-picked ideas for you: tables, experiences, stays. You can turn them off at any time.',
    'Où serez-vous prochainement ? La Maison prépare votre arrivée et vos déplacements sur place.': 'Where will you be next? The Maison prepares your arrival and your journeys there.',
    'Où serez-vous prochainement ? Même sans réservation chez nous, la Maison vous propose ses adresses sur place.': 'Where will you be next? Even without a booking with us, the Maison shares its addresses there.',
    'À l’ouverture de votre espace, la ville où vous vous trouvez oriente la sélection. Approximative, jamais enregistrée.': 'When you open your space, the city you are in guides the selection. Approximate, never stored.',
    'Enregistré. La Maison prépare votre sélection.': 'Saved. The Maison is preparing your selection.', 'Indiquez la destination et la date d’arrivée.': 'Enter the destination and arrival date.', 'Chargement de vos envies…': 'Loading your wishes…'
  };
  for (var ek in EN_CO) if (EN[ek] == null) EN[ek] = EN_CO[ek];
  for (var ek3 in EN_EV) if (EN[ek3] == null) EN[ek3] = EN_EV[ek3];
  var EN_RX = [
    [/^Vos (\d+) préférences? à bord seront transmises à votre chauffeur\.?/, function (m, n) { return (+n > 1 ? 'Your ' + n + ' on-board preferences' : 'Your on-board preference') + ' will be passed on to your chauffeur.'; }],
    [/^(\d+) à venir$/, '$1 upcoming'], [/^([\d.,]+) % · (\d+) courses? ce mois(?: · (\d+) de plus pour ([\d.,]+) %)?$/, function (m, p, n, k, q) { return p + ' % · ' + n + ' trip' + (+n > 1 ? 's' : '') + ' this month' + (k ? ' · ' + k + ' more for ' + q + ' %' : ''); }], [/^(\d+) en cours$/, '$1 in progress'], [/^(\d+) aujourd’hui$/, '$1 today'], [/^(\d+) invités$/, '$1 guests'], [/^(\d+) trajets? au programme$/, function (m, n) { return n + ' trip' + (+n > 1 ? 's' : '') + ' planned'; }], [/^Réserver pour (.+)$/, 'Book for $1'],
    [/^Pour (\d+) passagers, trois compositions possibles\. Choisissez celle qui vous ressemble : la Maison l’ajuste avec vous\.$/, 'For $1 passengers, three possible line-ups. Choose the one that suits you: the Maison fine-tunes it with you.'],
    [/^Le groupe ensemble, et une berline (\w+) pour les personnes que vous souhaitez distinguer\.$/, function (m, b) { return 'The group together, and a ' + b + ' sedan for the people you wish to distinguish.'; }],
    [/^(\d+) places · tarif sur mesure$/, '$1 seats · bespoke rate'],
    [/^(\d+ (?:Berlines?|Vans?|Sprinters?|Minibus|Autocars?)[^]*)$/, function (m) { return fleetEn(m); }],
    [/^Groupe · (.+)$/, function (m, x) { return 'Group · ' + fleetEn(x).replace(' · gamme ', ' · range ').replace(' · tarif sur mesure', ' · bespoke rate'); }],
    [/^(\d+) autres? trajets? à venir ›$/, function (m, n) { return n + ' more upcoming journey' + (+n > 1 ? 's' : '') + ' ›'; }],
    [/^À venir · (\d+)$/, 'Upcoming · $1'], [/^Passées · (\d+)$/, 'Past · $1'], [/^À venir$/, 'Upcoming'], [/^Passées$/, 'Past'],
    [/^(.+), votre chauffeur$/, 'Your chauffeur, $1'], [/^Chauffeur : (.+)$/, 'Chauffeur: $1'], [/^Votre dernier trajet · (.+)$/, 'Your last journey · $1'], [/^Votre chauffeur · (.+)$/, 'Your chauffeur · $1'],
    [/^Pour vous : (\d+) € · trajet aller$/, 'For you: €$1 · outbound journey'], [/^Pour vous : (\d+) € · trajet retour$/, 'For you: €$1 · return journey'], [/^Oui · (\d+) € · aller et retour$/, 'Yes · €$1 · outbound and return'], [/^Oui · (\d+) € · retour uniquement$/, 'Yes · €$1 · return only'],
    [/^Pour vous : (\d+) €$/, 'For you: €$1'], [/^Pour vous : (\d+) € · trajet aller uniquement, le retour n’est pas compris\.$/, 'For you: €$1 · outbound journey only, the return is not included.'], [/^Oui · (\d+) €$/, 'Yes · €$1'], [/^Oui · (\d+) € · aller uniquement$/, 'Yes · €$1 · outbound only'],
    [/^(\d+) passagers?$/, function (m, n) { return n + ' passenger' + (+n > 1 ? 's' : ''); }], [/^(\d+) personnes?$/, function (m, n) { return n + ' guest' + (+n > 1 ? 's' : ''); }], [/^(\d+) pers\.$/, '$1 guests'],
    [/^Vol (.+)$/, 'Flight $1'], [/^Train (.+)$/, 'Train $1'], [/^Pour (.+)$/, 'For $1'], [/^avec (.+)$/, 'with $1'], [/^dès (.+)$/, 'from $1'], [/^Enfant (\d+)$/, 'Child $1'], [/^(\d+) ans$/, '$1 years'], [/^(\d+) ans et \+$/, '$1 and over'],
    [/^↺ Retour : (.+)$/, '↺ Return: $1'], [/^♡ (.+) en chauffeur préféré$/, '♡ $1 as preferred chauffeur'], [/^★ (.+), mon chauffeur préféré$/, '★ $1, my preferred chauffeur'],
    [/^Régler la restitution · (.+)$/, 'Pay for the return · $1'], [/^Régler le supplément · (.+)$/, 'Settle the supplement · $1'], [/^(Supplément à régler|Supplément réglé) · (.+) € TTC$/, function (m, a, n) { return (a === 'Supplément réglé' ? 'Supplement settled' : 'Supplement to settle') + ' · €' + n + ' incl. VAT'; }], [/^(\d[\d  ]*) km parcourus pour (\d[\d  ]*) km inclus : (.+)$/, '$1 km driven for $2 km included: $3'], [/^(\d+) heures? au-delà du forfait de (\d+) h (.+)$/, '$1 h beyond the $2 h package $3'], [/^Régler (.+)$/, 'Pay $1'], [/^Payer (.+) et confirmer$/, 'Pay $1 and confirm'], [/^(.+) TTC$/, '$1 incl. VAT'],
    [/^(\d+) propositions? de la Maison, à découvrir$/, function (m, n) { return n + ' proposal' + (+n > 1 ? 's' : '') + ' from the Maison to discover'; }], [/^(\d+) propositions pour vous$/, '$1 proposals for you'], [/^Votre proposition$/, 'Your proposal'],
    [/^Annulation sans frais jusqu’à (.+) avant · détails$/, 'Free cancellation up to $1 before · details'], [/^Tarif ajusté pour cette date : (.+)$/, 'Rate adjusted for this date: $1'], [/^✓ (.+) · tarif calculé automatiquement$/, '✓ $1 · rate calculated automatically'],
    [/^(City tour|Excursion) · (\d+) h · dès (.+)$/, function (m, k, h, p) { return k + ' · ' + h + ' h · from ' + p; }], [/^Votre chauffeur est prévenu tout de suite et vérifie son véhicule\. S’il retrouve l’objet, la restitution vous est proposée en ligne \((.+) TTC\)\. Rien à payer s’il n’est pas retrouvé\.$/, 'Your chauffeur is alerted right away and checks the vehicle. If the item is found, its return is offered online ($1 incl. VAT). Nothing to pay if it is not found.'],
    [/^Visite commentée \(\+(.+)\) · billets au tarif officiel, en sus$/, 'Guided visit (+$1) · tickets at the official price, extra'], [/^Mise à disposition · (\d+) h$/, 'Chauffeur at disposal · $1 h'], [/^(\d+) h · (\d+) km inclus$/, '$1 h · $2 km included'], [/^(\d+) jours · 10 h et 200 km par jour$/, '$1 days · 10 h and 200 km per day'], [/^Demi-journée · 5 h · 100 km inclus$/, 'Half day · 5 h · 100 km included'], [/^Journée · 10 h · 200 km inclus$/, 'Full day · 10 h · 200 km included'], [/^(\d+) ans$/, '$1 years']
  ];
  var DAYS_EN = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], MONTHS_EN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var FR_D = { 'dim.': 0, 'lun.': 1, 'mar.': 2, 'mer.': 3, 'jeu.': 4, 'ven.': 5, 'sam.': 6 }, FR_M = { 'janv.': 0, 'févr.': 1, 'mars': 2, 'avr.': 3, 'mai': 4, 'juin': 5, 'juil.': 6, 'août': 7, 'sept.': 8, 'oct.': 9, 'nov.': 10, 'déc.': 11 };
  var FR_ML = { janvier: 'January', 'février': 'February', mars: 'March', avril: 'April', mai: 'May', juin: 'June', juillet: 'July', 'août': 'August', septembre: 'September', octobre: 'October', novembre: 'November', 'décembre': 'December' };
  function trDate(s) {
    // « lun. 7 déc. 2026 · 09 h 30 » → « Mon 7 Dec 2026 · 09:30 » ; « 16 déc. 2026 » → « 16 Dec 2026 »
    return s.replace(/(dim\.|lun\.|mar\.|mer\.|jeu\.|ven\.|sam\.) (\d{1,2}) (janv\.|févr\.|mars|avr\.|mai|juin|juil\.|août|sept\.|oct\.|nov\.|déc\.)/g, function (m, d, n, mo) { return DAYS_EN[FR_D[d]] + ' ' + n + ' ' + MONTHS_EN[FR_M[mo]]; })
      .replace(/\b(\d{1,2}) (janv\.|févr\.|mars|avr\.|mai|juin|juil\.|août|sept\.|oct\.|nov\.|déc\.) (\d{4})/g, function (m, n, mo, y) { return n + ' ' + MONTHS_EN[FR_M[mo]] + ' ' + y; })
      .replace(/(\d{2}) h (\d{2})/g, '$1:$2');
  }
  function trSeg(t) {
    if (EN[t] != null) return EN[t];
    for (var i = 0; i < EN_RX.length; i++) if (EN_RX[i][0].test(t)) return t.replace(EN_RX[i][0], EN_RX[i][1]);
    if (FR_ML[t]) return FR_ML[t];
    if (Object.prototype.hasOwnProperty.call(EN_PLUS, t)) return EN_PLUS[t];
    return null;
  }
  /* Complément anglais : tout texte de l'application a sa version anglaise (contrôlé par tests/ui/langue.mjs). */
  var EN_PLUS = {
    "a demandé à la Maison de vous accueillir. Votre invitation est prête à votre nom : ajoutez votre e-mail et votre téléphone, et votre espace s’ouvre.": "has asked the Maison to welcome you. Your invitation is ready in your name: add your e-mail and phone number, and your space opens.",
    "a souhaité vous faire découvrir French Class Prestige. Vous serez accueilli de sa part, avec la même attention.": "wanted you to discover French Class Prestige. You will be welcomed on their behalf, with the same care.",
    ", pour votre confiance.": ", for your trust.",
    "Conservées par Stripe, la Maison ne voit jamais leurs numéros. Votre carte préférée vous est proposée au paiement.": "Kept by Stripe: the Maison never sees their numbers. Your preferred card is offered to you at payment.",
    "Votre demande": "Your request",
    "trajets ce mois-ci": "journeys this month",
    "Groupe Lindqvist · 6 voyageurs · Van": "Lindqvist group · 6 travellers · Van",
    "Famille Al-Mansour · 5 voyageurs · Van": "Al-Mansour family · 5 travellers · Van",
    "voyageurs": "travellers",
    "Groupe Okada · 7 voyageurs · Van": "Okada group · 7 travellers · Van",
    "12 voyageurs · 2 Vans": "12 travellers · 2 Vans",
    "Vous en serez l’administrateur. La Maison valide le compte ; d’ici là, les trajets professionnels se règlent par carte.": "You will be its administrator. The Maison validates the account; until then, business journeys are paid by card.",
    ", French Class Prestige a préparé une invitation à votre nom, de la part de": ", French Class Prestige has prepared an invitation in your name, on behalf of",
    ". Elle ouvre directement votre espace.": ". It opens your space directly.",
    "Choisissez une date à venir.": "Choose a future date.",
    "Déjeuner ou dîner ?": "Lunch or dinner?",
    "Chaise haute souhaitée": "High chair requested",
    "Placement : près des fenêtres si possible": "Seating: by the windows if possible",
    "Allergies et régimes :": "Allergies and diets:",
    "Précisions :": "Notes:",
    "Arrivée et départ avec un chauffeur French Class Prestige": "Arrival and departure with a French Class Prestige chauffeur",
    "moins d’un an": "under one year",
    "Votre réservation est déjà dans votre espace. Pour l’ouvrir, saisissez le code à 6 chiffres que nous venons d’envoyer à": "Your booking is already in your space. To open it, enter the 6-digit code we have just sent to",
    "Bienvenue à la Maison. Pour confirmer votre adresse": "Welcome to the Maison. To confirm your address",
    ", nous venons de vous envoyer un code à 6 chiffres. Saisissez-le ici, sans quitter cette page.": ", we have just sent you a 6-digit code. Enter it here, without leaving this page.",
    "Si un compte existe pour": "If an account exists for",
    ", vous venez de recevoir un e-mail avec un code à 6 chiffres. Saisissez-le ici, sans quitter cette page.": ", you have just received an e-mail with a 6-digit code. Enter it here, without leaving this page.",
    "Vérification…": "Checking…",
    "Type de compte": "Account type",
    "Ouvrez l’espace de votre entreprise : réservations pour vos collaborateurs, suivi des chauffeurs, reçus et relevés. Les comptes entreprise bénéficient d’une réponse prioritaire de la Maison.": "Open your company’s space: bookings for your team, chauffeur tracking, receipts and statements. Company accounts receive a priority reply from the Maison.",
    "Quelques informations, et votre espace est prêt : réservations, suivi de votre chauffeur, reçus et préférences à bord.": "A few details and your space is ready: bookings, chauffeur tracking, receipts and on-board preferences.",
    "Sans mot de passe : vous vous connectez avec un code reçu par e-mail.": "No password: you sign in with a code sent by e-mail.",
    "Création…": "Creating…",
    "Départ à préciser": "Pick-up to be confirmed",
    "À préciser": "To be confirmed",
    "Pour": "For",
    "Votre chauffeur :": "Your chauffeur:",
    "Bonjour French Class Prestige, au sujet de ma demande": "Hello French Class Prestige, regarding my request",
    "Référence": "Reference",
    "Départ": "From",
    "Arrivée": "To",
    "Émissions (kg CO2e)": "Emissions (kg CO2e)",
    "Votre note :": "Your rating:",
    "vous contacte pour finaliser et régler votre voyage. La Maison reste à vos côtés.": "will contact you to finalise and pay for your trip. The Maison remains by your side.",
    "TTC · réglé. La Maison s’occupe de tout et revient vers vous.": "incl. VAT · paid. The Maison takes care of everything and will be in touch.",
    "TTC · paiement intégral en ligne, sécurisé.": "incl. VAT · full payment online, secure.",
    "Régler": "Pay",
    "propositions pour vous": "proposals for you",
    "Voyage organisé et vendu par": "Trip organised and sold by",
    ", agence immatriculée": ", registered travel agency",
    ", sélectionnée par la Maison.": ", selected by the Maison.",
    "Votre projet": "Your project",
    "Projet sur mesure": "Bespoke project",
    "à préciser": "to be confirmed",
    "Mobilité ·": "Mobility ·",
    "Vous êtes dans le navigateur d’une autre application. Ouvrez ce lien dans": "You are in another app’s browser. Open this link in",
    "(menu ⋯ › « Ouvrir dans le navigateur »), puis installez l’application.": "(⋯ menu › “Open in browser”), then install the app.",
    "Dans Edge : touchez le menu ⋯ en bas, puis « Partager », puis « Sur l’écran d’accueil ».": "In Edge: tap the ⋯ menu at the bottom, then “Share”, then “Add to Home Screen”.",
    "Sur cette version d’iPhone, l’installation se fait depuis Safari : ouvrez-y ce lien, puis Partager › « Sur l’écran d’accueil ».": "On this version of iPhone, installation is done from Safari: open this link there, then Share › “Add to Home Screen”.",
    "Dans Chrome : touchez l’icône Partager (en haut, dans la barre d’adresse), puis « Sur l’écran d’accueil ».": "In Chrome: tap the Share icon (at the top, in the address bar), then “Add to Home Screen”.",
    "Dans Firefox : touchez le menu ☰, puis « Partager », puis « Sur l’écran d’accueil ».": "In Firefox: tap the ☰ menu, then “Share”, then “Add to Home Screen”.",
    "Touchez « Partager » dans le menu du navigateur, puis « Sur l’écran d’accueil ». Si l’option manque, ouvrez ce lien dans Safari.": "Tap “Share” in the browser menu, then “Add to Home Screen”. If the option is missing, open this link in Safari.",
    "Dans Safari : touchez Partager (le carré avec une flèche), puis « Sur l’écran d’accueil ».": "In Safari: tap Share (the square with an arrow), then “Add to Home Screen”.",
    "Dans Edge : touchez le menu ⋯ en bas, puis « Ajouter au téléphone » (ou « Installer l’application »).": "In Edge: tap the ⋯ menu at the bottom, then “Add to phone” (or “Install app”).",
    "Dans Samsung Internet : touchez le menu ☰, puis « Ajouter la page à » › « Écran d’accueil ».": "In Samsung Internet: tap the ☰ menu, then “Add page to” › “Home screen”.",
    "Dans Firefox : touchez le menu ⋮, puis « Installer » (ou « Ajouter à l’écran d’accueil »).": "In Firefox: tap the ⋮ menu, then “Install” (or “Add to Home screen”).",
    "Dans Opera : touchez le menu ⋮, puis « Écran d’accueil ».": "In Opera: tap the ⋮ menu, then “Home screen”.",
    "Dans Chrome : touchez le menu ⋮, puis « Installer l’application » (ou « Ajouter à l’écran d’accueil »).": "In Chrome: tap the ⋮ menu, then “Install app” (or “Add to Home screen”).",
    "Dans Edge : cliquez l’icône « Installer » dans la barre d’adresse, ou menu ⋯ › Applications › « Installer cette application ».": "In Edge: click the “Install” icon in the address bar, or ⋯ menu › Apps › “Install this app”.",
    "Firefox sur ordinateur n’installe pas les applications web : ouvrez ce lien dans Chrome, Edge ou Safari.": "Firefox on desktop does not install web apps: open this link in Chrome, Edge or Safari.",
    "Dans Chrome : cliquez l’icône d’installation à droite de la barre d’adresse, ou menu ⋮ › « Enregistrer et partager » › « Installer ».": "In Chrome: click the install icon on the right of the address bar, or ⋮ menu › “Save and share” › “Install”.",
    "Dans Safari : menu Fichier › « Ajouter au Dock ».": "In Safari: File menu › “Add to Dock”.",
    "Ouvrez le menu de votre navigateur et choisissez « Installer » ou « Ajouter à l’écran d’accueil ».": "Open your browser menu and choose “Install” or “Add to Home screen”.",
    "Gardez le code reçu par e-mail : il vous connecte dans n’importe quel navigateur.": "Keep the code sent by e-mail: it signs you in on any browser.",
    "Activation impossible pour le moment.": "Activation is not possible right now.",
    "vous invite à découvrir French Class Prestige, la Maison qui": "invites you to discover French Class Prestige, the Maison that",
    "accompagne ses équipes": "accompanies their teams",
    "dans ses déplacements. Vous y serez accueilli de sa part.": "on their travels. You will be welcomed on their behalf.",
    "↺ Retour :": "↺ Return:",
    "en chauffeur préféré": "as preferred chauffeur",
    "Votre dernier trajet ·": "Your last journey ·",
    "· avec": "· with",
    "Objet oublié :": "Lost item:",
    "de la Maison, à découvrir": "from the Maison, to discover",
    "· une minute pour que la Maison prépare votre compte et vous réponde en priorité. Vos réponses restent confidentielles.": "· one minute for the Maison to prepare your account and answer you as a priority. Your answers remain confidential.",
    "À confirmer": "To be confirmed",
    "Confier un client à la Maison": "Entrust a client to the Maison",
    "Transfert, mise à disposition, Greeter : votre client est accueilli avec la même exigence que nos hôtes.": "Transfer, chauffeur by the hour, Greeter: your client is welcomed with the same care as our own guests.",
    "Demander un devis · groupe, séjour ou événement ›": "Request a quote · group, stay or event ›",
    "Clients confiés ·": "Clients entrusted ·",
    "Trajets à venir": "Upcoming journeys",
    "Commission du mois": "Commission this month",
    "estimée ·": "estimated ·",
    "à traiter": "to handle",
    "Vos clients · à venir": "Your clients · upcoming",
    "Tous les dossiers ›": "All files ›",
    "Votre client": "Your client",
    "Chauffeur confirmé": "Chauffeur confirmed",
    "Aucun client attendu pour le moment. Dès que vous confiez un client à la Maison, il apparaît ici, avec son chauffeur.": "No client expected at the moment. As soon as you entrust a client to the Maison, they appear here with their chauffeur.",
    "Demande de voyage": "Trip request",
    "Proposition acceptée": "Proposal accepted",
    "Contactez le voyageur pour le contrat et le règlement.": "Contact the traveller for the contract and payment.",
    "Répondre sous 24 h ›": "Reply within 24 h ›",
    "Voir ses coordonnées ›": "See their contact details ›",
    "La Maison vous demande une modification": "The Maison is asking you for a change",
    "Ouvrir Mes offres ›": "Open My offers ›",
    "À traiter": "To handle",
    "Relevé de": "Statement for",
    "· commission estimée": "· estimated commission",
    "Taux de votre accord :": "Your agreed rate:",
    "%. Le relevé définitif vous est adressé en fin de mois.": "%. The final statement is sent to you at the end of the month.",
    "Votre interlocuteur": "Your contact",
    "La conciergerie partenaires": "The partner concierge desk",
    "Bonjour French Class Prestige, je vous écris au nom de": "Hello French Class Prestige, I am writing on behalf of",
    ", partenaire de la Maison.": ", partner of the Maison.",
    "Écrire sur WhatsApp ›": "Write on WhatsApp ›",
    ", votre chauffeur": ", your chauffeur",
    "à venir ›": "upcoming ›",
    "Toutes": "All",
    "Paris et France": "Paris and France",
    "Brésil": "Brazil",
    "au Belvédère": "at Le Belvédère",
    "Paris 7e · vue sur la Seine": "Paris 7th · view over the Seine",
    "Une table près des fenêtres et une coupe de champagne à l’arrivée.": "A table by the windows and a glass of champagne on arrival.",
    "Réservation par la Maison, trajet aller-retour compris.": "Booked by the Maison, return journey included.",
    "Au dernier étage d’un immeuble haussmannien du quai Branly, Le Belvédère sert une cuisine de saison face à la tour Eiffel.": "On the top floor of a Haussmann building on the quai Branly, Le Belvédère serves seasonal cuisine facing the Eiffel Tower.",
    "Une salle intimiste d’une vingtaine de tables, de grandes baies ouvertes sur la Seine, un service qui sait se faire discret. L’adresse des dîners qui comptent.": "An intimate room of some twenty tables, large windows open onto the Seine, and discreet service. The address for the dinners that matter.",
    "Dîner avec vue": "Dinner with a view",
    "Table près des fenêtres, coupe de champagne à l’arrivée, chauffeur aller-retour en Classe Business ou First.": "Table by the windows, glass of champagne on arrival, return chauffeur in Business or First.",
    "Soirée de demande en mariage": "Marriage proposal evening",
    "La table la plus discrète, fleurs et dessert personnalisé en accord avec le chef, chauffeur First. Photographe sur demande.": "The most discreet table, flowers and a personalised dessert arranged with the chef, First chauffeur. Photographer on request.",
    "Déjeuner d’affaires": "Business lunch",
    "Jusqu’à 8 convives": "Up to 8 guests",
    "Salon privé, menu servi en 1 h 15, chauffeurs pour vos invités, une seule facture pour la société.": "Private room, menu served in 1 h 15, chauffeurs for your guests, a single invoice for the company.",
    "Paris 7e, quai Branly, face à la tour Eiffel": "Paris 7th, quai Branly, facing the Eiffel Tower",
    "Accès": "Access",
    "Dépose au pied de l’immeuble, ascenseur jusqu’au dernier étage": "Drop-off at the building entrance, lift to the top floor",
    "Élégante": "Smart",
    "Français, anglais": "French, English",
    "Déjeuner": "Lunch",
    "Dîner": "Dinner",
    "Demande en mariage": "Marriage proposal",
    "Hôtel": "Hotel",
    "Paris 8e · hôtel particulier": "Paris 8th · private mansion",
    "Accueil personnalisé et surclassement selon disponibilité.": "Personal welcome and upgrade subject to availability.",
    "Votre chauffeur vous dépose, la réception vous attend par votre nom.": "Your chauffeur drops you off, and reception greets you by name.",
    "Expérience": "Experience",
    "Visite privée des caves et dégustation de trois cuvées.": "Private cellar visit and tasting of three cuvées.",
    "Journée avec chauffeur au départ de Paris.": "Day trip with chauffeur from Paris.",
    "Val de Loire": "Loire Valley",
    "Ouverture privée des jardins en fin de journée.": "Private opening of the gardens at the end of the day.",
    "Journée ou week-end, transport et réservation par la Maison.": "Day or weekend, transport and booking by the Maison.",
    "Un soin de 30 minutes offert pour tout soin réservé.": "A complimentary 30-minute treatment with any treatment booked.",
    "Votre chauffeur vous attend à la sortie.": "Your chauffeur waits for you at the exit.",
    "Séjour": "Stay",
    "Surclassement selon disponibilité et cocktail au coucher du soleil.": "Upgrade subject to availability and a sunset cocktail.",
    "Voyage sur mesure : vols, transferts et séjour organisés par la Maison.": "Bespoke travel: flights, transfers and stay arranged by the Maison.",
    "Expédition": "Expedition",
    "Lagunes des Lençóis": "Lençóis lagoons",
    "Guide privé francophone et baignade dans les lagunes à l’écart des groupes.": "Private French-speaking guide and a swim in the lagoons, away from the groups.",
    "Excursion de deux jours, au départ de votre hôtel.": "Two-day excursion, from your hotel.",
    "Dunes de Cumbuco": "Cumbuco dunes",
    "Sortie privée en buggy avec chauffeur, au coucher du soleil.": "Private buggy outing with driver, at sunset.",
    "Une demi-journée, prise en charge à votre hôtel.": "Half a day, pick-up at your hotel.",
    "Table en front de mer réservée et noix de coco fraîche offerte.": "Reserved seafront table and a complimentary fresh coconut.",
    "Réservation par la Maison, transfert compris.": "Booked by the Maison, transfer included.",
    "Accueil privé à la villa et bouteille de rhum vieux à l’arrivée.": "Private welcome at the villa and a bottle of aged rum on arrival.",
    "Voyage sur mesure : vols, transferts et villa organisés par la Maison.": "Bespoke travel: flights, transfers and villa arranged by the Maison.",
    "Dégustation de punchs maison offerte avant le dîner.": "Complimentary tasting of house punches before dinner.",
    "Réservation par la Maison, chauffeur aller-retour.": "Booked by the Maison, return chauffeur.",
    "Marais de Kaw · Guyane": "Kaw marshes · French Guiana",
    "Nuit en carbet et sortie en pirogue au crépuscule avec un guide.": "Night in a carbet and a guided canoe outing at dusk.",
    "Escapade de deux jours au départ de Cayenne.": "Two-day escape from Cayenne.",
    "Centre spatial et îles du Salut": "Space Centre and Salvation Islands",
    "Visite guidée en petit groupe et traversée privée vers les îles.": "Small-group guided tour and private crossing to the islands.",
    "Journée avec chauffeur au départ de Cayenne.": "Day trip with chauffeur from Cayenne.",
    "Près de vous": "Near you",
    "Recherche de votre position…": "Finding your position…",
    "Pas encore d’adresse de la Maison près de vous : voici toute la sélection.": "No Maison address near you yet: here is the full selection.",
    "Position non disponible. Choisissez une destination.": "Position unavailable. Choose a destination.",
    "✦ Votre attention": "✦ Reserved for you",
    "Découvrir l’adresse ›": "Discover the address ›",
    "Bonjour, je souhaite profiter de l’adresse «": "Hello, I would like to enjoy the address “",
    "(exemple vu dans mon espace)": "(example seen in my space)",
    ". Pouvez-vous m’en dire plus ?": ". Could you tell me more?",
    "Demander à la Maison ›": "Ask the Maison ›",
    "À voir": "To see",
    "À vivre": "To experience",
    "Toutes les destinations ›": "All destinations ›",
    "‹ Mon voyage": "‹ My journey",
    "Destinations et expériences": "Destinations and experiences",
    "Où allons-nous ?": "Where shall we go?",
    "Choisissez ce qui vous fait envie : la Maison compose le reste, chauffeur compris.": "Choose what appeals to you: the Maison arranges the rest, chauffeur included.",
    "Les destinations arrivent bientôt.": "Destinations are coming soon.",
    "Les incontournables. Ajoutez ce qui vous plaît : la Maison prévoit le trajet, les billets et le meilleur moment.": "The essentials. Add what you like: the Maison plans the journey, the tickets and the best moment.",
    "Ce que la Maison organise pour vous, sur demande.": "What the Maison arranges for you, on request.",
    "Les rendez-vous de la destination, tenus à jour par la Maison.": "What’s on at the destination, kept up to date by the Maison.",
    "Retirer de ma sélection": "Remove from my selection",
    "Ajouter à ma sélection": "Add to my selection",
    "Ma sélection": "My selection",
    "Confier à la Maison": "Entrust to the Maison",
    "Mes envies pour": "My wishes for",
    "Votre sélection pour": "Your selection for",
    "est prête : indiquez vos dates, puis envoyez-la à la Maison.": "is ready: add your dates, then send it to the Maison.",
    "Les adresses de la Maison": "The Maison’s addresses",
    "Vous êtes un établissement ? ›": "Own an establishment? ›",
    "Des lieux choisis par la Maison, avec une attention réservée à ses clients. Aperçu de présentation : nos premières adresses partenaires arrivent.": "Places chosen by the Maison, with something reserved for its clients. Preview: our first partner addresses are on their way.",
    "⌖ Autour de moi": "⌖ Around me",
    "Votre demande est envoyée": "Your request has been sent",
    "À la Maison et": "To the Maison and",
    "· référence": "· reference",
    "La Maison vérifie la table avec l’établissement et vous confirme l’heure par WhatsApp": "The Maison checks the table with the establishment and confirms the time by WhatsApp",
    ", avec votre chauffeur": ", with your chauffeur",
    "Retour à la fiche": "Back to the page",
    "Réserver une table": "Book a table",
    "· pendant votre séjour à": "· during your stay in",
    "La formule": "The formula",
    "Le jour": "The day",
    "Ou une autre date": "Or another date",
    "est fermé ce jour-là. Choisissez un autre jour.": "is closed that day. Choose another day.",
    "Le service et l’heure": "The service and time",
    "Les convives": "The guests",
    "Moins de 18 ans": "Under 18",
    "Âge de l’enfant": "Child’s age",
    "Âge…": "Age…",
    "Moins d’un an": "Under one year",
    "Au-delà de": "For more than",
    "personnes, la Maison organise un salon privé : écrivez-nous.": "people, the Maison arranges a private room: write to us.",
    "Autre célébration": "Another celebration",
    "Près des fenêtres, si possible": "By the windows, if possible",
    "Allergies ou régimes (facultatif)": "Allergies or diets (optional)",
    "Ex. sans gluten, allergie aux fruits à coque": "e.g. gluten-free, nut allergy",
    "Une précision pour la Maison (facultatif)": "A note for the Maison (optional)",
    "Ex. surprise, fleurs, gâteau d’anniversaire": "e.g. surprise, flowers, birthday cake",
    "Votre chauffeur": "Your chauffeur",
    "Avec un chauffeur de la Maison": "With a chauffeur from the Maison",
    "Il vous dépose et vous attend, la soirée sans contrainte": "He drops you off and waits for you, for a carefree evening",
    "Où vous prend-il ?": "Where should he pick you up?",
    "Adresse, hôtel…": "Address, hotel…",
    "Retour compris": "Return included",
    "Votre téléphone (WhatsApp), pour la confirmation": "Your phone (WhatsApp), for the confirmation",
    "Jour à choisir": "Day to be chosen",
    "heure à choisir": "time to be chosen",
    "Avec chauffeur": "With chauffeur",
    ", aller et retour": ", return journey",
    "Envoyer ma demande": "Send my request",
    "Votre demande est transmise à la Maison et": "Your request is sent to the Maison and",
    ". L’établissement reçoit votre prénom et l’initiale de votre nom, jamais vos coordonnées : la Maison reste votre interlocutrice.": ". The establishment receives your first name and the initial of your last name, never your contact details: the Maison remains your contact.",
    "Choisissez un jour.": "Choose a day.",
    "est fermé ce jour-là.": "is closed that day.",
    "Choisissez une heure.": "Choose a time.",
    "Indiquez l’âge de chaque enfant.": "Enter each child’s age.",
    "Indiquez l’adresse où votre chauffeur vous prend.": "Enter the address where your chauffeur should pick you up.",
    "La demande n’a pas pu partir. Réessayez, ou écrivez-nous sur WhatsApp.": "Your request could not be sent. Try again, or write to us on WhatsApp.",
    "Connexion interrompue. Réessayez.": "Connection lost. Please try again.",
    "Bonjour, je souhaite réserver": "Hello, I would like to book",
    "(adresse d’exemple vue dans mon espace)": "(sample address seen in my space)",
    "Mon séjour :": "My stay:",
    ", à partir du": ", from",
    "Adresse d’exemple : la fiche type d’un partenaire de la Maison.": "Sample address: the model page of a partner of the Maison.",
    "✦ L’attention de la Maison": "✦ Reserved by the Maison",
    "Réservée aux clients de French Class Prestige.": "For clients of French Class Prestige.",
    "Les formules de la Maison": "The Maison’s formulas",
    "Sur demande": "On request",
    "Choisir cette formule ›": "Choose this formula ›",
    "la formule «": "the formula “",
    "une table": "a table",
    "Réserver avec la Maison": "Book with the Maison",
    "Ajouter à mon séjour ·": "Add to my stay ·",
    "Bonjour, je souhaite ajouter": "Hello, I would like to add",
    "à mon séjour :": "to my stay:",
    "La Maison confirme la table, l’attention et le chauffeur, puis vous envoie le détail.": "The Maison confirms the table, the attention and the chauffeur, then sends you the details.",
    "Exemple de l’espace d’un hôtel partenaire de la Maison.": "Example of the space of a partner hotel of the Maison.",
    "relevé mensuel unique": "single monthly statement",
    "Votre conciergerie réserve en quelques secondes au nom de votre client : transfert, mise à disposition, excursion.": "Your concierge desk books in seconds in your client’s name: transfer, chauffeur by the hour, excursion.",
    "Les trajets de vos clients": "Your clients’ journeys",
    "M. et Mme Laurent · vol AF 023": "Mr and Mrs Laurent · flight AF 023",
    "Chauffeur en route": "Chauffeur on the way",
    "M. Okafor · aller-retour": "Mr Okafor · return journey",
    "Votre réception suit chaque arrivée en direct : chauffeur en route, sur place, client à bord.": "Your reception follows every arrival live: chauffeur on the way, on site, client on board.",
    "Vos clients accueillis à votre image": "Your clients welcomed in your image",
    "Chauffeurs en tenue, accueil nominatif, véhicules haut de gamme.": "Chauffeurs in formal dress, personal welcome, high-end vehicles.",
    "Un suivi en temps réel": "Real-time tracking",
    "Chaque arrivée suivie par votre réception, du vol à la porte.": "Every arrival followed by your reception, from the flight to the door.",
    "Une seule facture": "A single invoice",
    "Un relevé mensuel détaillé par client, sans gestion au quotidien.": "One monthly statement itemised by client, with no daily admin.",
    "Votre établissement présenté": "Your establishment presented",
    "Votre attention mise en avant auprès des clients de la Maison.": "Your special attention highlighted to the Maison’s clients.",
    "Bonjour, je représente un hôtel et je souhaite devenir partenaire de French Class Prestige.": "Hello, I represent a hotel and would like to become a partner of French Class Prestige.",
    "Exemple de l’espace d’une conciergerie de locations (Airbnb, résidences, appartements).": "Example of the space of a rental concierge company (Airbnb, residences, apartments).",
    "arrivées ce mois-ci": "arrivals this month",
    "note moyenne des voyageurs": "average traveller rating",
    "Prévoir l’arrivée d’un voyageur": "Plan a traveller’s arrival",
    "Un vol, un logement : la Maison accueille votre voyageur et le dépose à la porte, à l’heure de la remise des clés.": "A flight, a home: the Maison welcomes your traveller and drops them at the door, in time for the key handover.",
    "Les arrivées de vos voyageurs": "Your travellers’ arrivals",
    "M. Weber · 2 voyageurs · clés à 15:00": "Mr Weber · 2 travellers · keys at 15:00",
    "Accueil confirmé": "Welcome confirmed",
    "Famille Rossi · 4 voyageurs · boîte à clés": "Rossi family · 4 travellers · key box",
    "Mme Tanaka · départ": "Ms Tanaka · departure",
    "Vous voyez chaque voyageur arriver : plus d’attente devant la porte, plus d’appels de dernière minute.": "You see every traveller arrive: no more waiting at the door, no more last-minute calls.",
    "Des arrivées sans accroc": "Smooth arrivals",
    "Le chauffeur suit le vol et s’adapte au moindre retard.": "The chauffeur tracks the flight and adapts to any delay.",
    "Une meilleure note": "A better rating",
    "Un accueil soigné dès l’aéroport, que vos voyageurs racontent dans leurs avis.": "A thoughtful welcome from the airport onwards, which your travellers mention in their reviews.",
    "Un service de plus à proposer": "One more service to offer",
    "Transferts, excursions et tables, rémunérés sur commission.": "Transfers, excursions and tables, paid on commission.",
    "Un relevé mensuel par logement ou par voyageur.": "One monthly statement per home or per traveller.",
    "Bonjour, je gère une conciergerie de locations et je souhaite devenir partenaire de French Class Prestige.": "Hello, I run a rental concierge company and would like to become a partner of French Class Prestige.",
    "Agence de voyages": "Travel agency",
    "Exemple de l’espace d’une agence de voyages partenaire.": "Example of the space of a partner travel agency.",
    "carnets digitaux livrés": "digital travel books delivered",
    "Composer un voyage": "Compose a trip",
    "Vous vendez le voyage à vos conditions ; la Maison prend en charge chaque trajet et chaque attention sur place.": "You sell the trip on your terms; the Maison takes care of every journey and every attention on site.",
    "Les voyages de vos clients": "Your clients’ trips",
    "Paris · voyage de noces": "Paris · honeymoon",
    "M. et Mme Martin · 9 prestations": "Mr and Mrs Martin · 9 services",
    "Carnet envoyé": "Travel book sent",
    "Mme Svensson · circuit privé": "Ms Svensson · private tour",
    "Confirmé": "Confirmed",
    "Versailles en privé": "Private Versailles",
    "M. Kim · journée avec chauffeur": "Mr Kim · day with chauffeur",
    "Terminé": "Completed",
    "Chaque client reçoit son carnet de voyage digital, jour par jour : horaires, chauffeur, adresses et attentions.": "Each client receives a digital travel book, day by day: times, chauffeur, addresses and attentions.",
    "Votre client reste le vôtre": "Your client remains yours",
    "Vous vendez et facturez ; la Maison opère sous votre signature.": "You sell and invoice; the Maison operates under your name.",
    "Le carnet de voyage digital": "The digital travel book",
    "Programme jour par jour, toujours à jour, sur le téléphone de vos clients.": "Day-by-day programme, always up to date, on your clients’ phones.",
    "Des prestations sur mesure": "Bespoke services",
    "Transferts, excursions, tables, expériences privées à Paris et au-delà.": "Transfers, excursions, tables, private experiences in Paris and beyond.",
    "Un interlocuteur dédié": "A dedicated contact",
    "La Maison répond à votre équipe, jour et nuit.": "The Maison answers your team, day and night.",
    "Bonjour, je représente une agence de voyages et je souhaite devenir partenaire de French Class Prestige.": "Hello, I represent a travel agency and would like to become a partner of French Class Prestige.",
    "Événementiel": "Events",
    "Exemple de l’espace d’une agence événementielle.": "Example of the space of an event agency.",
    "invités ce soir": "guests tonight",
    "véhicules engagés": "vehicles assigned",
    "Préparer un plan de transport": "Prepare a transport plan",
    "Délégations, soirées, salons, roadshows : un plan de transport complet, suivi en direct par votre équipe.": "Delegations, evenings, trade shows, roadshows: a complete transport plan, followed live by your team.",
    "Le plan de transport de ce soir": "Tonight’s transport plan",
    "Hôtels → Pavillon Ledoyen": "Hotels → Pavillon Ledoyen",
    "Arrivée des invités d’honneur": "Arrival of guests of honour",
    "Invités d’honneur · accueil protocolaire": "Guests of honour · protocol welcome",
    "Pavillon Ledoyen → hôtels": "Pavillon Ledoyen → hotels",
    "Retours à la demande · 8 véhicules": "Returns on request · 8 vehicles",
    "Planifié": "Planned",
    "Hôtels → Paris Expo, Porte de Versailles": "Hotels → Paris Expo, Porte de Versailles",
    "Navettes délégation · toutes les 20 min": "Delegation shuttles · every 20 min",
    "Votre régie voit chaque véhicule et chaque invité en temps réel, sans un seul appel.": "Your control room sees every vehicle and every guest in real time, without a single call.",
    "Un plan de transport complet": "A complete transport plan",
    "Des arrivées aux retours, invité par invité.": "From arrivals to returns, guest by guest.",
    "Un suivi en direct": "Live tracking",
    "Chaque véhicule visible par votre régie, minute par minute.": "Every vehicle visible to your control room, minute by minute.",
    "Un accueil protocolaire": "A protocol welcome",
    "Panneaux nominatifs, chauffeurs briefés, discrétion absolue.": "Name signs, briefed chauffeurs, absolute discretion.",
    "Un relevé par événement, détaillé par prestation.": "One statement per event, itemised by service.",
    "Bonjour, je représente une agence événementielle et je souhaite devenir partenaire de French Class Prestige.": "Hello, I represent an event agency and would like to become a partner of French Class Prestige.",
    "Tour-opérateur": "Tour operator",
    "Exemple de l’espace d’un tour-opérateur.": "Example of the space of a tour operator.",
    "excursions privées": "private excursions",
    "Programmer un circuit": "Schedule a tour",
    "Circuits, excursions, groupes : la Maison assure chaque étape avec chauffeur, à Paris et dans toute la France.": "Tours, excursions, groups: the Maison handles every stage with a chauffeur, in Paris and throughout France.",
    "Les circuits de vos voyageurs": "Your travellers’ tours",
    "Châteaux de la Loire": "Loire châteaux",
    "Plages du Débarquement": "D-Day beaches",
    "M. et Mme Harris · guide francophone": "Mr and Mrs Harris · French-speaking guide",
    "Giverny et Monet": "Giverny and Monet",
    "Mme Lopez · demi-journée": "Ms Lopez · half day",
    "Vos voyageurs suivent leur programme et leur chauffeur sur leur téléphone, à chaque étape.": "Your travellers follow their programme and their chauffeur on their phone, at every stage.",
    "Des circuits clés en main": "Turnkey tours",
    "Itinéraires, horaires, chauffeurs et attentions, étape par étape.": "Itineraries, times, chauffeurs and attentions, step by step.",
    "Une flotte adaptée": "The right fleet",
    "Berlines, Vans et autocars, selon la taille du groupe.": "Sedans, Vans and coaches, depending on group size.",
    "Un suivi à chaque étape": "Tracking at every stage",
    "Vos voyageurs et votre équipe voient le trajet en cours.": "Your travellers and your team see the journey in progress.",
    "Un relevé par circuit ou par mois.": "One statement per tour or per month.",
    "Bonjour, je représente un tour-opérateur et je souhaite devenir partenaire de French Class Prestige.": "Hello, I represent a tour operator and would like to become a partner of French Class Prestige.",
    "Tables et expériences": "Tables and experiences",
    "Exemple de l’espace d’une table, d’un spa ou d’un domaine présenté aux clients de la Maison.": "Example of the space of a restaurant, spa or estate presented to the Maison’s clients.",
    "tables réservées ce mois-ci": "tables booked this month",
    "Voir les demandes de table": "See table requests",
    "Les clients de la Maison réservent votre table depuis leur espace, chauffeur compris : vous recevez une demande complète.": "The Maison’s clients book your table from their space, chauffeur included: you receive a complete request.",
    "Les demandes de vos convives": "Your guests’ requests",
    "Dîner avec vue · table près des fenêtres": "Dinner with a view · table by the windows",
    "M. et Mme Laurent · anniversaire": "Mr and Mrs Laurent · birthday",
    "Dîner · demande en mariage": "Dinner · marriage proposal",
    "M. Rossi · 2 convives · discrétion": "Mr Rossi · 2 guests · discretion",
    "Chaque demande arrive complète : date, convives, occasion, allergies, et le chauffeur qui les dépose et les ramène.": "Every request arrives complete: date, guests, occasion, allergies, and the chauffeur who drops them off and takes them home.",
    "Votre adresse présentée": "Your address presented",
    "Vos photos, votre esprit et votre attention, sous les yeux des clients de la Maison.": "Your photos, your spirit and your special attention, in front of the Maison’s clients.",
    "Des convives choisis": "Well-chosen guests",
    "Une clientèle internationale exigeante, accueillie avec soin.": "A discerning international clientele, welcomed with care.",
    "Le trajet compris": "The journey included",
    "La Maison dépose et ramène vos convives : aucune contrainte de stationnement.": "The Maison drops off and collects your guests: no parking worries.",
    "Des demandes complètes": "Complete requests",
    "Occasion, allergies, préférences : tout est transmis avant leur venue.": "Occasion, allergies, preferences: everything is passed on before they arrive.",
    "Bonjour, je représente un établissement (table, spa, domaine) et je souhaite devenir partenaire de French Class Prestige.": "Hello, I represent an establishment (restaurant, spa, estate) and would like to become a partner of French Class Prestige.",
    "· Clara et Thomas Whitfield": "· Clara and Thomas Whitfield",
    "Voyage de noces en France · 12 jours": "Honeymoon in France · 12 days",
    "Paris · Bordeaux · Courchevel · Genève": "Paris · Bordeaux · Courchevel · Geneva",
    "Jour 1": "Day 1",
    "Bienvenue à Paris · accueil à la porte de l’avion": "Welcome to Paris · greeted at the aircraft door",
    "Jour 4": "Day 4",
    "Cap sur Bordeaux · vol privé depuis Le Bourget": "On to Bordeaux · private flight from Le Bourget",
    "Jour 6": "Day 6",
    "Envol vers les Alpes · hélicoptère jusqu’à Courchevel": "Up to the Alps · helicopter to Courchevel",
    "Ouvrir le carnet complet": "Open the full travel book",
    "Votre attention, telle que nos clients la voient": "Your special attention, as our clients see it",
    "Votre fiche": "Your page",
    "En touchant votre adresse, nos clients découvrent votre fiche. Vous nous confiez :": "By tapping your address, our clients discover your page. You provide:",
    "Vos photos": "Your photos",
    "3 à 6 images, le lieu et l’ambiance plutôt que la façade": "3 to 6 images, the place and the atmosphere rather than the façade",
    "Votre présentation": "Your introduction",
    "Trois ou quatre lignes sur l’esprit du lieu": "Three or four lines on the spirit of the place",
    "Ce que vous réservez aux clients de la Maison": "What you reserve for the Maison’s clients",
    "Les formules": "The formulas",
    "Composées avec la Maison : votre lieu, notre chauffeur": "Composed with the Maison: your venue, our chauffeur",
    "Voir la fiche modèle : Le Belvédère ›": "See the model page: Le Belvédère ›",
    "Le message reçu par votre voyageur": "The message your traveller receives",
    "WhatsApp · de la part de Conciergerie Saint-Germain": "WhatsApp · on behalf of Conciergerie Saint-Germain",
    "Bonjour M. Weber, bienvenue à Paris. Karim, votre chauffeur, vous attendra à la sortie du vol avec un panneau à votre nom, puis vous conduira au 12 rue de Turenne. Vos clés vous attendent à 15 h. Bon séjour.": "Hello Mr Weber, welcome to Paris. Karim, your chauffeur, will be waiting for you at arrivals with a sign bearing your name, then will drive you to 12 rue de Turenne. Your keys will be ready at 3 pm. Enjoy your stay.",
    "Le carnet de séjour de vos voyageurs": "Your travellers’ stay book",
    "Chaque voyageur reçoit son séjour à votre nom : arrivée, chauffeur, adresses, réservations et remise des clés, sur son téléphone.": "Each traveller receives their stay in your name: arrival, chauffeur, addresses, bookings and key handover, on their phone.",
    "Le carnet de voyage de vos clients": "Your clients’ travel book",
    "Vos clients le reçoivent à vos couleurs : programme jour par jour, chauffeurs, réservations et conditions, hôtels. Il se met à jour à chaque changement.": "Your clients receive it in your colours: day-by-day programme, chauffeurs, bookings and conditions, hotels. It updates with every change.",
    "Ce que voit votre régie": "What your control room sees",
    "véhicules sur place": "vehicles on site",
    "invités arrivés": "guests arrived",
    "Démonstration · toutes les données de cet écran sont fictives": "Demonstration · all data on this screen is fictitious",
    "Choisissez votre activité : voici comment votre établissement travaillerait avec la Maison.": "Choose your activity: here is how your establishment would work with the Maison.",
    "Secteur d’activité": "Line of business",
    "Ce que la Maison vous apporte": "What the Maison brings you",
    "Travaillons ensemble, à votre image.": "Let’s work together, in your image.",
    "Nous échangeons sur votre activité et vos clients, puis nous composons ensemble la meilleure façon de travailler : accueil, attentions, facturation.": "We talk about your business and your clients, then compose together the best way of working: welcome, attentions, invoicing.",
    "Échanger avec la Maison": "Talk to the Maison",
    "Votre chauffeur vous le rapporte :": "Your chauffeur is bringing it back to you:",
    "Votre chauffeur est prévenu tout de suite et vérifie son véhicule. S’il retrouve l’objet, la restitution vous est proposée en ligne (": "Your chauffeur is notified straight away and checks his vehicle. If he finds the item, its return is offered to you online (",
    "€ TTC). Rien à payer s’il n’est pas retrouvé.": "€ incl. VAT). Nothing to pay if it is not found.",
    "Carnets de voyage de vos clients ›": "Your clients’ travel books ›",
    "Votre chauffeur ·": "Your chauffeur ·",
    "Émissions de CO₂ en": "CO₂ emissions in",
    "km · utile pour votre bilan carbone": "km · useful for your carbon report",
    "Télécharger le relevé": "Download the statement",
    "Bonjour French Class Prestige, je souhaite une facture au nom de ma société.": "Hello French Class Prestige, I would like an invoice in my company’s name.",
    "Chauffeur préféré": "Preferred chauffeur",
    "Mon profil": "My profile",
    "à venir": "upcoming",
    "Demande": "Request",
    "Trajet en ville · A → B": "City journey · A → B",
    "Autre trajet": "Another journey",
    "Aéroport Paris-Charles de Gaulle (CDG)": "Paris-Charles de Gaulle Airport (CDG)",
    "Aéroport Paris-Orly (ORY)": "Paris-Orly Airport (ORY)",
    "Aéroport Paris-Le Bourget (LBG)": "Paris-Le Bourget Airport (LBG)",
    "Aéroport Paris-Beauvais (BVA)": "Paris-Beauvais Airport (BVA)",
    "Sprinter, minibus ou autocar · 8 passagers et plus": "Sprinter, minibus or coach · 8 passengers and more",
    "Siège bébé (coque)": "Baby seat (infant carrier)",
    "Réhausseur": "Booster seat",
    "Le groupe ensemble, et une berline": "The group together, and a sedan",
    "pour les personnes que vous souhaitez distinguer.": "for the people you wish to distinguish.",
    "invités": "guests",
    "Période": "Period",
    "· avec guide-conférencier": "· with a licensed guide",
    "jours · 10 h et 200 km par jour": "days · 10 h and 200 km per day",
    "(préféré), sollicité en premier": "(preferred), asked first",
    "· tarif sur mesure": "· bespoke rate",
    "passager indiqué": "passenger named",
    "tarif sur mesure": "bespoke rate",
    "· aller et retour": "· return journey",
    "· retour uniquement": "· return only",
    "Réservation": "Booking",
    "Paiement reçu. Votre trajet est réservé.": "Payment received. Your journey is booked.",
    "Votre trajet est entre nos mains.": "Your journey is in our hands.",
    "Vous recevez votre confirmation par e-mail et WhatsApp, puis le nom, la photo et le véhicule de votre chauffeur avant la prise en charge.": "You will receive your confirmation by e-mail and WhatsApp, then your chauffeur’s name, photo and vehicle before pick-up.",
    "Le paiement n’a pas été finalisé. Votre demande est bien enregistrée : la Maison vous recontacte pour la confirmer.": "The payment was not completed. Your request is saved: the Maison will contact you to confirm it.",
    "La Maison vous confirme le tarif et votre chauffeur, sous 2 heures, de 7 h à 21 h. Vous suivrez tout ici, dans vos trajets.": "The Maison confirms the rate and your chauffeur within 2 hours, 7 am to 9 pm.",
    "de plus pour": "more for",
    "La Maison confirme votre réservation et vous adresse votre lien de paiement, sous 2 heures, de 7 h à 21 h.": "The Maison confirms your booking and sends you your payment link within 2 hours, 7 am to 9 pm.",
    "La Maison vous adresse votre tarif sur mesure, sous 2 heures, de 7 h à 21 h. Rien n’est débité à ce stade.": "The Maison sends you your bespoke rate within 2 hours, 7 am to 9 pm.",
    "Annulation sans frais jusqu’à": "Free cancellation up to",
    "avant · détails": "before · details",
    "· 50 % ensuite, jusqu’à 2 h avant ; 100 % à moins de 2 h ou en cas d’absence.": "· 50% afterwards, up to 2 h before; 100% less than 2 h before or in case of no-show.",
    "· Attente offerte : 60 min à l’aéroport (atterrissage réel), 30 min en gare, 15 min à une adresse.": "· Complimentary waiting: 60 min at the airport (actual landing), 30 min at the station, 15 min at an address.",
    "Payer": "Pay",
    "et confirmer": "and confirm",
    "Confier mon trajet à la Maison": "Entrust my journey to the Maison",
    "h · dès": "h · from",
    "Visite commentée (+": "Guided visit (+",
    "· tarif calculé automatiquement": "· rate calculated automatically",
    "Tarif ajusté pour cette date :": "Rate adjusted for this date:",
    "Numéro de train (facultatif)": "Train number (optional)",
    "Un agent d’accueil spécialisé vous attend à la porte de l’avion : passage accéléré des contrôles, bagages, remise à votre chauffeur. 250 € + 50 € par personne supplémentaire.": "A specialised greeter meets you at the aircraft door: fast-tracked formalities, luggage, handover to your chauffeur. €250 + €50 per additional person.",
    "· trajet aller": "· outbound journey",
    "· trajet aller uniquement, le retour n’est pas compris.": "· outbound journey only, the return is not included.",
    "Nombre de jours": "Number of days",
    "Il connaît votre programme et vos préférences. En cas d’imprévu, la Maison désigne aussitôt un remplaçant, déjà informé de tout : vous êtes prévenu, rien ne s’interrompt.": "He knows your programme and your preferences. If anything unexpected happens, the Maison immediately appoints a replacement, already fully briefed: you are informed, and nothing is interrupted.",
    "Nombre exact de passagers": "Exact number of passengers",
    "Nous composons votre flotte en fonction": "We compose your fleet accordingly",
    "passagers, trois compositions possibles. Choisissez celle qui vous ressemble : la Maison l’ajuste avec vous.": "passengers, three possible line-ups. Choose the one that suits you: the Maison fine-tunes it with you.",
    "places · tarif sur mesure": "seats · bespoke rate",
    "AF 006 · nous suivons votre vol": "AF 006 · we track your flight",
    "Retour au même tarif, garanti :": "Return at the same rate, guaranteed:",
    "€ · trajet retour": "€ · return journey",
    "Votre téléphone (WhatsApp)": "Your phone (WhatsApp)",
    "Vos": "Your",
    "préférence": "preference",
    "à bord seront transmises à votre chauffeur.": "on board will be passed on to your chauffeur.",
    "Tarif fixe, connu à l’avance.": "Fixed rate, known in advance.",
    "Paiement sécurisé à la réservation ·": "Secure payment when booking ·",
    "Nom de cette adresse (ex. Maison, Bureau, Hôtel) :": "Name of this address (e.g. Home, Office, Hotel):",
    "Choisissez une date.": "Choose a date.",
    "Indiquez l’heure de prise en charge.": "Enter the pick-up time.",
    "Indiquez le lieu de prise en charge.": "Enter the pick-up place.",
    "Indiquez la destination.": "Enter the destination.",
    "Indiquez le nom et le téléphone du passager.": "Enter the passenger’s name and phone number.",
    "Indiquez un numéro joignable.": "Enter a number where we can reach you.",
    "Total indiqué :": "Total shown:",
    "Tarif négocié du compte": "Account negotiated rate",
    "Règlement : facture mensuelle de la société": "Payment: monthly company invoice",
    "Règlement : en fin de mois, sur relevé": "Payment: at month end, on statement",
    "L’enregistrement n’a pas abouti. Réessayez.": "Saving failed. Please try again.",
    "Vos préférences arrivent très bientôt": "Your preferences are coming very soon",
    "En attendant, dites-nous comment vous aimez voyager : la Maison le note pour chaque trajet.": "In the meantime, tell us how you like to travel: the Maison notes it for every journey.",
    "Bonjour French Class Prestige, voici mes préférences à bord :": "Hello French Class Prestige, here are my on-board preferences:",
    "Vos envies arrivent très bientôt": "Your wishes are coming very soon",
    "Dites-nous ce qui vous ferait plaisir : la Maison prépare une sélection pour vous.": "Tell us what you would enjoy: the Maison prepares a selection for you.",
    "Bonjour French Class Prestige, voici mes envies :": "Hello French Class Prestige, here are my wishes:",
    "Ex. Lisbonne, Courchevel, Dubaï": "e.g. Lisbon, Courchevel, Dubai",
    "Bonjour French Class Prestige, je souhaite recevoir votre sélection": "Hello French Class Prestige, I would like to receive your selection",
    "pour mon séjour à": "for my stay in",
    "Votre agence": "Your agency",
    "À convenir avec la Maison": "To be agreed with the Maison",
    "Vos offres sont indisponibles pour le moment.": "Your offers are unavailable right now.",
    "Proposez vos séjours, week-ends et expériences.": "Offer your stays, weekends and experiences.",
    "Proposez vos séjours : la Maison les présente à ses voyageurs, avec un tarif réservé à ses membres.": "Offer your stays: the Maison presents them to its travellers, with a rate reserved for its members.",
    "publiée": "published",
    "Aucune publiée": "None published",
    "à modifier": "to edit",
    "Mes offres": "My offers",
    "Vos voyages dans la Sélection de la Maison": "Your trips in the Maison’s Selection",
    "Publiée": "Published",
    "Modification demandée": "Change requested",
    "Refusée": "Declined",
    "Modifier l’offre": "Edit the offer",
    "Nouvelle offre": "New offer",
    "Votre voyage": "Your trip",
    "Proposer un voyage": "Offer a trip",
    "Message de la Maison": "Message from the Maison",
    "Cette offre est publiée. Si vous la modifiez, elle repasse en relecture et n’est plus présentée tant que la Maison ne l’a pas relue.": "This offer is published. If you edit it, it goes back for review and is no longer presented until the Maison has reviewed it.",
    "Titre du voyage": "Trip title",
    "Ex. Entre fleuve et forêt": "e.g. Between river and forest",
    "Ex. Bali, Indonésie · Toscane · Guyane": "e.g. Bali, Indonesia · Tuscany · French Guiana",
    "Ex. août à décembre": "e.g. August to December",
    "Nombre de nuits": "Number of nights",
    "Tarif public par personne (€)": "Public rate per person (€)",
    "Votre prix habituel": "Your usual price",
    "Tarif membre par personne (€)": "Member rate per person (€)",
    "Silver, Gold et Signature": "Silver, Gold and Signature",
    "Ce qui est inclus": "What is included",
    "Vols, hébergement, repas, excursions…": "Flights, accommodation, meals, excursions…",
    "Un avantage par niveau de membre": "One benefit per member level",
    "Une attention qui fait la différence : surclassement, dîner, transfert… Le financement de chaque avantage se décide avec la Maison, offre par offre.": "A thoughtful touch that makes the difference: upgrade, dinner, transfer… How each benefit is funded is agreed with the Maison, offer by offer.",
    "Offert par": "Offered by",
    "Thèmes · deux au plus": "Themes · two at most",
    "+ Ajouter des photos": "+ Add photos",
    "La première photo sert de couverture.": "The first photo is used as the cover.",
    "Lien vidéo (facultatif)": "Video link (optional)",
    "Le tarif membre est inférieur au tarif que vous pratiquez partout ailleurs pour ce voyage. Chaque offre est présentée avec la mention « Voyage proposé avec": "The member rate is lower than the rate you charge everywhere else for this trip. Each offer is presented with the wording “Trip offered with",
    ", agence immatriculée Atout France ».": ", travel agency registered with Atout France”.",
    "Soumettre à la Maison": "Submit to the Maison",
    "Enregistrer le brouillon": "Save the draft",
    "Votre offre est entre les mains de la Maison. Elle la relit et vous répond par e-mail.": "Your offer is in the Maison’s hands. It will review it and reply by e-mail.",
    "Brouillon enregistré.": "Draft saved.",
    "Reçue le": "Received on",
    "Réponse attendue avant le": "Reply expected before",
    ". Les coordonnées du voyageur vous sont transmises dès qu’il accepte votre proposition.": ". The traveller’s contact details are sent to you as soon as they accept your proposal.",
    "Votre proposition ·": "Your proposal ·",
    "· la Maison la présente au voyageur": "· the Maison is presenting it to the traveller",
    "Le voyageur": "The traveller",
    "Contactez-le pour le contrat et le règlement du voyage : votre agence vend et facture le voyage.": "Contact them for the contract and payment: your agency sells and invoices the trip.",
    "Voyage réservé :": "Trip booked:",
    "· commission de la Maison": "· the Maison’s commission",
    "(réglée)": "(paid)",
    "(à régler)": "(to be paid)",
    "Programme, dates possibles, hébergement, ce qui est inclus et ce qui ne l’est pas…": "Programme, possible dates, accommodation, what is and is not included…",
    "Prix total pour ces voyageurs (€)": "Total price for these travellers (€)",
    "Envoyer la proposition": "Send the proposal",
    "Complet aux dates demandées, voyage plus proposé…": "Full on the requested dates, trip no longer offered…",
    "Montant total du voyage réservé (€)": "Total amount of the trip booked (€)",
    "Confirmer la réservation": "Confirm the booking",
    "Faire une proposition": "Make a proposal",
    "Modifier la proposition": "Edit the proposal",
    "Le voyage est réservé": "The trip is booked",
    "Proposition envoyée : la Maison la présente au voyageur.": "Proposal sent: the Maison is presenting it to the traveller.",
    "Demande close. Merci pour votre réponse.": "Request closed. Thank you for your reply.",
    "Réservation confirmée. Merci !": "Booking confirmed. Thank you!",
    "Demandes de voyage ·": "Trip requests ·",
    "Vos offres": "Your offers",
    "Vos séjours, week-ends et expériences, présentés par la Maison à ses voyageurs, avec un tarif réservé à ses membres. La Maison relit chaque offre avant de la publier.": "Your stays, weekends and experiences, presented by the Maison to its travellers, with a rate reserved for its members. The Maison reviews each offer before publishing it.",
    "Aucune offre pour le moment": "No offers at the moment",
    "Proposez un premier voyage : un titre, ce qui est inclus, vos deux tarifs et un avantage par niveau de membre.": "Offer a first trip: a title, what is included, your two rates and one benefit per member level.",
    "La Maison relit votre offre.": "The Maison is reviewing your offer.",
    "Modifier et soumettre ›": "Edit and submit ›",
    "Compléter ›": "Complete ›",
    "Modifier ›": "Edit ›",
    "Vos carnets sont indisponibles pour le moment.": "Your travel books are unavailable right now.",
    "Carnets de voyage": "Travel books",
    "remis à vos clients": "delivered to your clients",
    "Le voyage de vos clients, à votre nom": "Your clients’ trip, in your name",
    "Programme jour par jour, chauffeurs, hôtels et réservations, sur leur téléphone.": "Day-by-day programme, chauffeurs, hotels and bookings, on their phone.",
    "Bonjour, voici votre carnet de voyage «": "Hello, here is your travel book “",
    "» : programme jour par jour, chauffeurs, hôtels et réservations. Il se met à jour à chaque changement.": "”: day-by-day programme, chauffeurs, hotels and bookings. It updates with every change.",
    "Ex. Hôtel Plaza Athénée": "e.g. Hôtel Plaza Athénée",
    "Précision": "Detail",
    "Inclus dans le voyage": "Included in the trip",
    "Ex. Dîner au Grand Café": "e.g. Dinner at the Grand Café",
    "Adresse ou lieu": "Address or place",
    "Note pour le voyageur": "Note for the traveller",
    "Ex. Annulation au plus tard 24 h avant. Au-delà : 50 € par personne.": "e.g. Cancellation at least 24 h before. After that: €50 per person.",
    "Contact sur place": "On-site contact",
    "Son téléphone": "Their phone",
    "Ex. Camille, votre guide": "e.g. Camille, your guide",
    "Modifier le carnet": "Edit the travel book",
    "Nouveau carnet": "New travel book",
    "Le carnet de voyage de votre client": "Your client’s travel book",
    "Vos trajets avec chauffeur s’y placent d’eux-mêmes et restent à jour : heure, chauffeur, véhicule. Ajoutez les hôtels et les étapes que vous avez réservés. Le carnet porte le nom de": "Your chauffeured journeys appear in it automatically and stay up to date: time, chauffeur, vehicle. Add the hotels and stages you have booked. The travel book carries the name of",
    "Ex. Votre voyage de noces en France": "e.g. Your honeymoon in France",
    "Ex. Clara et Thomas Whitfield": "e.g. Clara and Thomas Whitfield",
    "Étapes du voyage": "Trip stages",
    "Quelques mots pour vos voyageurs": "A few words for your travellers",
    "Votre conseiller": "Your adviser",
    "Son téléphone (WhatsApp)": "Their phone (WhatsApp)",
    "Trajets avec chauffeur ·": "Chauffeured journeys ·",
    "Hôtels ·": "Hotels ·",
    "+ Ajouter un hôtel": "+ Add a hotel",
    "Étapes · réservations, expériences, vols ·": "Stages · bookings, experiences, flights ·",
    "+ Ajouter une étape": "+ Add a stage",
    "Créer le carnet": "Create the travel book",
    "Supprimer le carnet": "Delete the travel book",
    "Carnet enregistré. Votre client voit les changements à sa prochaine ouverture.": "Travel book saved. Your client will see the changes next time they open it.",
    "Carnet créé. Envoyez le lien à votre client.": "Travel book created. Send the link to your client.",
    "Sans trajet pour l’instant": "No journey yet",
    "Commencer un carnet vide": "Start an empty travel book",
    "Vous ajouterez les trajets dès qu’ils sont réservés.": "You can add the journeys as soon as they are booked.",
    "Chaque voyageur reçoit son voyage à votre nom, jour par jour : chauffeurs, hôtels, réservations et conditions. Il l’ouvre par un lien, sans rien installer, et le carnet se met à jour à chaque changement.": "Each traveller receives their trip in your name, day by day: chauffeurs, hotels, bookings and conditions. They open it from a link, with nothing to install, and the travel book updates with every change.",
    "Créer un carnet": "Create a travel book",
    "Aucun carnet pour le moment": "No travel books at the moment",
    "Créez le premier à partir des trajets d’un de vos clients, puis ajoutez ses hôtels et ses réservations.": "Create the first one from a client’s journeys, then add their hotels and bookings.",
    "Voir un exemple de carnet ›": "See a sample travel book ›",
    "Dates à venir": "Upcoming dates",
    "hôtel": "hotel",
    "étape": "stage",
    "Ouvert par le voyageur": "Opened by the traveller",
    "Pas encore ouvert par le voyageur": "Not yet opened by the traveller",
    "Envoyer par WhatsApp": "Send by WhatsApp",
    "Relevés": "Statements",
    "French Class Prestige, accueil du site": "French Class Prestige, site home page",
    "Écrivez à votre chauffeur dans votre langue : il lit votre message traduit, et ses réponses vous arrivent traduites.": "Write to your chauffeur in your own language: he reads your message translated, and his replies reach you translated.",
    "Vous": "You",
    "Traduction momentanément indisponible : les messages s’affichent dans leur langue d’origine.": "Translation unavailable right now: messages are shown in their original language.",
    "Aucun numéro n’est échangé. La Maison peut lire et intervenir pour vous aider.": "No phone number is shared. The Maison can read and step in to help you.",
    "Votre message…": "Your message…",
    "Message non envoyé.": "Message not sent.",
    "Ajout impossible pour le moment.": "Cannot be added right now.",
    "C’est noté : ce chauffeur sera sollicité en premier pour vos prochains trajets.": "Noted: this chauffeur will be asked first for your next journeys.",
    "Confirmer ce choix ? Vos coordonnées sont transmises à l’agence, qui vous contacte pour finaliser et régler votre voyage.": "Confirm this choice? Your contact details are sent to the agency, which will contact you to finalise and pay for your trip.",
    "Confirmer ce choix ? Vous serez dirigé vers le paiement sécurisé.": "Confirm this choice? You will be taken to secure payment.",
    "Paiement indisponible : écrivez à la Maison": "Payment unavailable: write to the Maison",
    "Envoi impossible. Réessayez.": "Sending failed. Please try again.",
    "La suppression n’a pas abouti. Réessayez.": "Deletion failed. Please try again.",
    "Supprimer ce carnet ? Le lien envoyé au voyageur ne fonctionnera plus.": "Delete this travel book? The link sent to the traveller will stop working.",
    "Carnet supprimé.": "Travel book deleted.",
    "Lien du carnet": "Travel book link",
    "Indiquez l’occasion, par exemple « Anniversaire ».": "Enter the occasion, for example “Birthday”.",
    "Enregistré. La Maison en tiendra compte à chaque trajet.": "Saved. The Maison will take it into account for every journey.",
    "Indiquez une destination ou un lieu.": "Enter a destination or a place.",
    "Choisissez une date de début.": "Choose a start date.",
    "Indiquez le nombre de personnes (1 à 60).": "Enter the number of people (1 to 60).",
    "Merci d’accepter le traitement de votre demande.": "Please accept the processing of your request.",
    "Indiquez votre prénom.": "Enter your first name.",
    "Indiquez votre nom.": "Enter your last name.",
    "Acceptez les conditions de réservation pour continuer.": "Accept the booking terms to continue.",
    "La création n’a pas abouti. Réessayez.": "Creation failed. Please try again.",
    "L’envoi n’a pas abouti. Réessayez.": "Sending failed. Please try again.",
    "Ce lien n’est plus valable.": "This link is no longer valid.",
    "Acceptez les conditions de réservation pour créer votre compte.": "Accept the booking terms to create your account.",
    "Accès refusé.": "Access denied.",
    "Action inconnue.": "Unknown action.",
    "Adresse introuvable.": "Address not found.",
    "Ajout de carte indisponible pour le moment. Réessayez dans un instant.": "Cards cannot be added right now. Try again in a moment.",
    "Ajoutez d’abord une adresse e-mail à votre compte.": "First add an e-mail address to your account.",
    "Carte introuvable.": "Card not found.",
    "Ce code a déjà servi. Demandez-en un nouveau.": "This code has already been used. Request a new one.",
    "Ce code a expiré. Demandez-en un nouveau.": "This code has expired. Request a new one.",
    "Ce collaborateur ne fait pas partie de votre équipe.": "This person is not part of your team.",
    "Ce compte ne vous permet pas de réserver.": "This account does not allow you to book.",
    "Ce justificatif n’est pas disponible.": "This receipt is not available.",
    "Ce lien a expiré ou a déjà servi. Demandez-en un nouveau.": "This link has expired or has already been used. Request a new one.",
    "Ce lien n’est pas valide.": "This link is not valid.",
    "Ce téléphone n’a pas pu être enregistré.": "This phone could not be saved.",
    "Cette fonction est réservée aux Ambassadeurs de la Maison.": "This feature is reserved for the Maison’s Ambassadors.",
    "Code incorrect. Vérifiez les 6 chiffres.": "Incorrect code. Check the 6 digits.",
    "Compte introuvable.": "Account not found.",
    "Connexion momentanément indisponible.": "Sign-in is unavailable right now.",
    "Course introuvable.": "Journey not found.",
    "Décrivez l’objet et indiquez l’adresse où vous le rapporter.": "Describe the item and give the address where it should be returned.",
    "Indiquez une adresse e-mail valide.": "Enter a valid e-mail address.",
    "Indiquez un numéro de téléphone joignable (WhatsApp de préférence).": "Enter a phone number where we can reach you (WhatsApp preferred).",
    "Indiquez votre numéro : la Maison vous confirme la table par WhatsApp.": "Enter your number: the Maison confirms your table by WhatsApp.",
    "La demande n’a pas abouti. Réessayez, ou écrivez à la Maison sur WhatsApp.": "Your request did not go through. Try again, or write to the Maison on WhatsApp.",
    "La messagerie ouvre dès qu’un chauffeur est affecté à votre course.": "Messaging opens as soon as a chauffeur is assigned to your journey.",
    "La suppression n’a pas pu aboutir. Réessayez ou écrivez à la Maison.": "Deletion failed. Try again or write to the Maison.",
    "Le compte de votre société n’a pas pu être créé. Réessayez ou écrivez-nous sur WhatsApp.": "Your company account could not be created. Try again or write to us on WhatsApp.",
    "Le compte n’a pas pu être créé. Réessayez ou écrivez-nous sur WhatsApp.": "The account could not be created. Try again or write to us on WhatsApp.",
    "Le justificatif sera prêt à la fin du trajet.": "The receipt will be ready at the end of the journey.",
    "Le lien n’a pas pu être envoyé. Réessayez ou écrivez-nous sur WhatsApp.": "The link could not be sent. Try again or write to us on WhatsApp.",
    "Le message n’a pas pu être envoyé.": "The message could not be sent.",
    "Le paiement en ligne n’est pas encore ouvert : la Maison vous contacte pour la restitution.": "Online payment is not open yet: the Maison will contact you about the return.",
    "Le paiement en ligne n’est pas encore ouvert : la Maison vous envoie un lien de paiement.": "Online payment is not open yet: the Maison will send you a payment link.",
    "Le tarif exact de cette prestation est de": "The exact rate for this service is",
    "L’envoi n’a pas abouti. Réessayez dans un instant.": "Sending failed. Try again in a moment.",
    "Message vide.": "Empty message.",
    "Paiement par carte indisponible pour le moment.": "Card payment is unavailable right now.",
    "Programme introuvable.": "Programme not found.",
    "Projet introuvable.": "Project not found.",
    "Reconnectez-vous pour modifier vos coordonnées.": "Sign in again to change your contact details.",
    "Reconnectez-vous pour réserver.": "Sign in again to book.",
    "Retrait impossible pour le moment. Réessayez dans un instant.": "Cannot be removed right now. Try again in a moment.",
    "Réessayez dans un instant.": "Try again in a moment.",
    "Service momentanément indisponible.": "Service unavailable right now.",
    "Session expirée.": "Session expired.",
    "Tapez SUPPRIMER pour confirmer.": "Type SUPPRIMER to confirm.",
    "Trop de demandes. Réessayez dans une minute.": "Too many requests. Try again in a minute.",
    "Trop de messages. Patientez une minute.": "Too many messages. Please wait a minute.",
    "Trop de requêtes. Réessayez dans une minute.": "Too many requests. Try again in a minute.",
    "Trop de tentatives. Réessayez dans une minute.": "Too many attempts. Try again in a minute.",
    "Trop d’essais. Demandez un nouveau code.": "Too many attempts. Request a new code.",
    "Trop d’essais. Réessayez dans une minute.": "Too many attempts. Try again in a minute.",
    "Un objet est déjà signalé pour cette course, ou elle date de plus de 30 jours : écrivez à la Maison.": "An item has already been reported for this journey, or it was over 30 days ago: write to the Maison.",
    "Une mise à disposition dure au moins 3 heures.": "Chauffeur by the hour starts at 3 hours.",
    "Votre choix n’a pas pu être enregistré. Réessayez, ou écrivez à la Maison.": "Your choice could not be saved. Try again, or write to the Maison.",
    "Votre compte entreprise est momentanément indisponible. Réessayez.": "Your company account is unavailable right now. Please try again.",
    "Votre compte n’a pas d’adresse e-mail : écrivez-nous sur WhatsApp pour réserver, ou demandez à la Maison de l’ajouter.": "Your account has no e-mail address: write to us on WhatsApp to book, or ask the Maison to add it.",
    "Votre demande est déjà enregistrée. Réessayez dans une minute.": "Your request is already saved. Try again in a minute.",
    "Votre demande n’a pas pu être envoyée. Réessayez, ou écrivez-nous sur WhatsApp.": "Your request could not be sent. Try again, or write to us on WhatsApp.",
    "Votre nom est incomplet dans votre compte : écrivez-nous sur WhatsApp, la Maison le complète et enregistre votre trajet.": "Your name is incomplete in your account: write to us on WhatsApp, the Maison will complete it and book your journey.",
    "Votre projet n’a pas pu être enregistré. Réessayez, ou écrivez-nous sur WhatsApp.": "Your project could not be saved. Try again, or write to us on WhatsApp.",
    "Votre réservation n’a pas pu être enregistrée. Réessayez, ou écrivez-nous sur WhatsApp.": "Your booking could not be saved. Try again, or write to us on WhatsApp.",
    "Vous avez préparé toutes vos invitations de ce mois. Écrivez à la Maison pour en ajouter.": "You have prepared all your invitations for this month. Write to the Maison to add more.",
    "Équipe indisponible pour le moment.": "Team unavailable right now.",
    "Aucun trajet pour ce voyageur : réservez-les depuis « Réserver pour un client », ils apparaîtront ici.": "No journeys for this traveller: book them from “Book for a client” and they will appear here.",
    "Mlle": "Ms"
  };
  // Textes composés (« Votre séjour à » + ville) : remplacés par morceaux, du plus long au plus court.
  var FRAG = null, FRAG_MEM = {};
  function trFrag(t) {
    if (FRAG_MEM[t] !== undefined) return FRAG_MEM[t];
    if (!FRAG) {
      var ks = Object.keys(EN_PLUS).filter(function (k) { return k.length > 6; }).sort(function (a, b) { return b.length - a.length; });
      FRAG = new RegExp('(^|[^A-Za-zÀ-ÿ])(' + ks.map(function (k) { return k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|') + ')(?![A-Za-zÀ-ÿ])', 'g');
    }
    var o = t.replace(FRAG, function (m, a, k) { return a + EN_PLUS[k]; });
    if (o !== t) o = o.replace(/“\s+/g, '“').replace(/\s*»/g, '”');
    if (Object.keys(FRAG_MEM).length > 800) FRAG_MEM = {};
    return (FRAG_MEM[t] = o);
  }
  function tr(s) {
    if (!CL.en || !s) return s;
    var t = s.trim(); if (!t) return s;
    var out = trSeg(t);
    if (out == null && t.indexOf(' · ') > 0) { var parts = t.split(' · '), any = false; parts = parts.map(function (p) { var x = trSeg(p); if (x != null) { any = true; return x; } return p; }); if (any) out = parts.join(' · '); }
    if (out == null) out = trFrag(t);
    out = trDate(out);
    return out === t ? s : s.replace(t, out);
  }
  function trDom(el) {
    if (!CL.en || !el) return;
    var w = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), n, list = [];
    while ((n = w.nextNode())) list.push(n);
    list.forEach(function (x) { if (x.parentNode && /^(SCRIPT|STYLE|TEXTAREA)$/.test(x.parentNode.nodeName)) return; if (x.parentNode && x.parentNode.closest && x.parentNode.closest('.es-chat .m')) return; var v = tr(x.nodeValue); if (v !== x.nodeValue) x.nodeValue = v; });
    (el.querySelectorAll ? el.querySelectorAll('[placeholder],[aria-label],[title]') : []).forEach(function (e) { ['placeholder', 'aria-label', 'title'].forEach(function (a) { var v = e.getAttribute(a); if (v) { var t2 = tr(v); if (t2 !== v) e.setAttribute(a, t2); } }); });
  }
  if (CL.en) {
    document.documentElement.lang = 'en';
    var _cf = window.confirm; window.confirm = function (m) { return _cf.call(window, tr(m)); };
    try { new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (x) { if (x.nodeType === 1) trDom(x); else if (x.nodeType === 3 && x.parentNode) { var v = tr(x.nodeValue); if (v !== x.nodeValue) x.nodeValue = v; } }); }); }).observe(document.body, { childList: true, subtree: true }); } catch (e) {}
  }

  /* Aperçu public de l'espace partenaire (/mon-espace/?apercu=partenaires) : consultable sans compte, depuis la page Partenaires. */
  var PREVIEW = /[?&]apercu=partenaires\b/.test(location.search);
  var S = { view: 'loading', me: null, account: 'perso', sec: PREVIEW ? 'pdemo' : 'home', tab: 'up', trips: null, role: '', email: '', err: '', busy: false,
    prefs: null, dates: [], choices: null, prefsDirty: false, prefsMsg: '', pj: null, pjErr: {}, pjMsg: '', pjDone: '' };
  var root;

  function esc(v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function api(path, opts) {
    opts = opts || {};
    return fetch(API + path, {
      method: opts.method || 'GET', credentials: 'same-origin', cache: 'no-store',
      headers: opts.body ? { 'Content-Type': 'application/json' } : {},
      body: opts.body ? JSON.stringify(opts.body) : undefined
    }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j.__status = r.status; return j; }); });
  }
  function set(p) { for (var k in p) S[k] = p[k]; render(); }
  function fmtDate(d, t) {
    if (!d) return 'Date à confirmer';
    var p = d.split('-'), dt = new Date(+p[0], +p[1] - 1, +p[2]);
    return DAYS[dt.getDay()] + ' ' + (+p[2]) + ' ' + MONTHS[+p[1] - 1] + ' ' + p[0] + (t ? ' · ' + t.replace(':', ' h ') : '');
  }
  function greet() { var h = new Date().getHours(); return h >= 18 || h < 5 ? 'Bonsoir' : 'Bonjour'; }
  function acc() { var me = S.me; return (me.accounts || []).filter(function (a) { return a.id === S.account; })[0] || me.accounts[0]; }
  function isDone(st) { return /closed|rejected|expired/.test(st); }
  function trips() { return (S.trips || []).filter(function (t) { return t.kind !== 'project'; }); }
  function projects() { return (S.trips || []).filter(function (t) { return t.kind === 'project'; }); }
  function prefsCount() { var n = 0; if (S.prefs) for (var k in S.prefs) if (S.prefs[k] && k !== 'places') n++; return n; }
  function step(st) { return /accepted|mission|closed/.test(st) ? 3 : st === 'quote_sent' ? 2 : 1; }

  /* ---------- Connexion ---------- */
  /* « Recommander la Maison » : ?de=<code> dans le lien partagé par un client. */
  var REF = (function () {
    var m = /[?&]de=([a-z2-9]{8})\b/i.exec(location.search), iv = /[?&]inv=([a-z2-9]{12})\b/i.exec(location.search), now = Date.now(), v = null;
    try {
      if (m) { localStorage.setItem('fcp_de', JSON.stringify({ c: m[1].toLowerCase(), t: now, i: iv ? iv[1].toLowerCase() : '' })); history.replaceState(null, '', location.pathname + location.hash); }
      v = JSON.parse(localStorage.getItem('fcp_de') || 'null');
      if (v && now - v.t > 30 * 864e5) { localStorage.removeItem('fcp_de'); v = null; }
    } catch (e) { v = m ? { c: m[1].toLowerCase(), t: now, i: iv ? iv[1].toLowerCase() : '' } : null; }
    return v ? { code: v.c, inv: v.i || '', fresh: !!m, name: '', perk: '', guest: null } : null;
  })();
  /* Carton d'invitation nominatif (arrivée par un lien, et aperçu pour celui qui recommande). */
  function inviteCard(name, company) {
    var en = CL.en;
    return '<div style="background:radial-gradient(120% 90% at 85% 0%,#1d3459 0%,#0B1F3A 60%);border:1px solid rgba(198,161,91,.55);border-radius:10px;padding:26px 22px;text-align:center;color:#F6F1E7;display:flex;flex-direction:column;gap:6px;box-shadow:0 12px 28px rgba(11,31,58,.25)">' +
      '<span style="font-size:10px;letter-spacing:.3em;color:#C6A15B">' + (en ? 'PERSONAL INVITATION' : 'INVITATION PERSONNELLE') + '</span>' +
      '<span style="font-family:Georgia,serif;font-style:italic;font-size:15px;color:rgba(246,241,231,.8);margin-top:8px">' + (en ? 'on behalf of' : 'de la part de') + '</span>' +
      '<span style="font-family:Georgia,serif;font-size:28px;line-height:1.15;color:#F6F1E7">' + esc(name) + '</span>' +
      (company ? '<span style="font-size:12px;letter-spacing:.18em;text-transform:uppercase;color:#C6A15B">' + esc(company) + '</span>' : '') +
      '<span style="width:40px;height:1px;background:#C6A15B;margin:12px auto 4px"></span>' +
      '<img src="' + LOGO + '" alt="French Class Prestige" width="170" style="width:170px;max-width:70%;height:auto;display:block;margin:6px auto 0"></div>';
  }
  function refBanner() {
    if (!REF || !REF.name) return '';
    var who = REF.company ? REF.name + (CL.en ? ' of ' : ', de ') + REF.company : REF.name;
    var perk = REF.perk ? '<p style="margin:0;text-align:center;font-family:Georgia,serif;font-size:17px;color:var(--gold-t)">' + esc(REF.perk) + '</p>' : '';
    if (REF.guest) {
      var g = REF.guest.first, G = REF.guest, res = (G.status ? [CL.en ? 'Your status: ' + G.status : 'Votre statut : ' + G.status] : []).concat(G.perks || []);
      var resH = res.length ? '<div style="display:flex;flex-direction:column;gap:8px;border-top:1px solid var(--line);padding-top:12px"><span class="es-k8" style="text-align:center">' + (CL.en ? 'What the Maison has reserved for you' : 'Ce que la Maison vous réserve') + '</span>' +
        res.map(function (x) { return '<span style="display:flex;gap:10px;align-items:baseline;font-size:15px"><span style="width:6px;height:6px;border-radius:50%;background:#C6A15B;flex:none;transform:translateY(-2px)"></span>' + esc(x) + '</span>'; }).join('') +
        (G.until ? '<span class="es-note" style="margin:0;font-size:12px">' + (CL.en ? 'Until ' : 'Jusqu’au ') + esc(G.until) + '</span>' : '') + '</div>' : '';
      var wel = G.welcome ? '<p style="margin:0;text-align:center;font-family:Georgia,serif;font-style:italic;font-size:17px;line-height:1.45">« ' + esc(G.welcome) + ' »</p>' : '';
      return '<div class="es-card" style="gap:14px">' + inviteCard(REF.name, REF.company) +
        '<span class="es-serif" style="text-align:center">' + (CL.en ? 'Welcome, ' + esc(g) + '.' : 'Bienvenue, ' + esc(g) + '.') + '</span>' +
        '<p class="es-note" style="margin:0;text-align:center">' + (CL.en ? esc(who) + ' has asked the Maison to welcome you. Your invitation is ready in your name: add your e-mail and phone, and your space opens.' : esc(who) + ' a demandé à la Maison de vous accueillir. Votre invitation est prête à votre nom : ajoutez votre e-mail et votre téléphone, et votre espace s’ouvre.') + '</p>' + wel + perk + resH + '</div>';
    }
    if (perk) return '<div class="es-card" style="gap:14px">' + inviteCard(REF.name, REF.company) + perk + '</div>';
    return '<div class="es-card" style="gap:14px">' + inviteCard(REF.name, REF.company) +
      '<span class="es-serif" style="text-align:center">' + (CL.en ? 'Welcome to the Maison.' : 'Bienvenue à la Maison.') + '</span>' +
      '<p class="es-note" style="margin:0;text-align:center">' + (CL.en ? esc(who) + ' wished to introduce you to French Class Prestige. You will be welcomed on their behalf, with the same care.' : esc(who) + ' a souhaité vous faire découvrir French Class Prestige. Vous serez accueilli de sa part, avec la même attention.') + '</p></div>';
  }
  function viewLogin() { return refBanner() + viewLogin0(); }
  function viewLogin0() {
    if (S.view === 'deleted') {
      return '<div class="es-card es-login"><span class="es-serif">Votre compte a été supprimé.</span><p style="margin:0">Vos données personnelles ont été effacées. Merci de la confiance que vous avez accordée à la Maison : nos portes vous restent ouvertes.</p>' +
        '<a class="es-btn ghost" href="' + HOME + '">Retour au site</a></div>';
    }
    if (S.view === 'sent') {
      return '<form class="es-card es-login" data-form="code" novalidate><span class="es-serif">Votre code est parti.</span>' +
        '<p style="margin:0">' + (S.paid ? (CL.lang === 'en' ? 'Your booking is already in your space. To open it, enter the 6-digit code we have just sent to <strong>' + esc(S.email) + '</strong>, without leaving this page.' : 'Votre réservation est déjà dans votre espace. Pour l’ouvrir, saisissez le code à 6 chiffres que nous venons d’envoyer à <strong>' + esc(S.email) + '</strong>, sans quitter cette page.') : S.welcome ? 'Bienvenue à la Maison. Pour confirmer votre adresse <strong>' + esc(S.email) + '</strong>, nous venons de vous envoyer un code à 6 chiffres. Saisissez-le ici, sans quitter cette page.' : 'Si un compte existe pour <strong>' + esc(S.email) + '</strong>, vous venez de recevoir un e-mail avec un code à 6 chiffres. Saisissez-le ici, sans quitter cette page.') + '</p>' +
        '<label>Code reçu par e-mail<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="[0-9 ]*" placeholder="123456" style="font-size:24px;letter-spacing:8px"></label>' +
        (S.err ? '<p class="es-err" role="alert">' + esc(S.err) + '</p>' : '') +
        '<button type="submit" class="es-btn"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Vérification…' : 'Me connecter') + '</button>' +
        '<p class="es-note">Vous pouvez aussi toucher le bouton de l’e-mail. Sur iPhone, pour installer l’application, préférez le code : il vous garde dans Safari.</p>' +
        '<p class="es-note">Rien reçu ? Regardez dans les indésirables, ou écrivez-nous sur WhatsApp.</p>' +
        '<div class="es-row" style="justify-content:flex-start"><button type="button" class="es-btn ghost" data-act="again">Utiliser une autre adresse</button><a class="es-btn ghost" href="' + wa() + '" target="_blank" rel="noopener">WhatsApp</a><a class="es-btn ghost" href="' + esc(ml('')) + '">E-mail</a></div></form>';
    }
    if (S.view === 'signup') {
      var SU = S.su || {}, fe = S.suErr || {};
      var fld = function (n, l, type, ac, ph) { return '<label>' + l + '<input name="' + n + '" type="' + (type || 'text') + '" autocomplete="' + ac + '" value="' + esc(SU[n] || '') + '"' + (ph ? ' placeholder="' + ph + '"' : '') + (fe[n] ? ' aria-invalid="true"' : '') + '>' + (fe[n] ? '<span class="es-err">' + esc(fe[n]) + '</span>' : '') + '</label>'; };
      var co = SU.type === 'company', DEP = [['direction', 'Direction générale'], ['administration', 'Administration'], ['sales', 'Commercial'], ['marketing', 'Marketing'], ['communication', 'Communication'], ['hr', 'Ressources humaines'], ['purchasing', 'Achats'], ['other', 'Autre']];
      return '<form class="es-card es-login" data-form="signup" novalidate>' +
        '<span class="es-serif">Créer mon compte</span>' +
        '<div class="es-seg" role="group" aria-label="Type de compte"><button type="button" data-act="sutype" data-v="perso" aria-pressed="' + !co + '">Particulier</button><button type="button" data-act="sutype" data-v="company" aria-pressed="' + co + '">Entreprise</button></div>' +
        '<p style="margin:0">' + (co ? 'Ouvrez l’espace de votre entreprise : réservations pour vos collaborateurs, suivi des chauffeurs, reçus et relevés. Les comptes entreprise bénéficient d’une réponse prioritaire de la Maison.' : 'Quelques informations, et votre espace est prêt : réservations, suivi de votre chauffeur, reçus et préférences à bord.') + ' Sans mot de passe : vous vous connectez avec un code reçu par e-mail.</p>' +
        (co ? fld('company', 'Société', 'text', 'organization') + fld('job_title', 'Votre fonction · facultatif', 'text', 'organization-title') +
          '<label>Département concerné par les déplacements<select name="department"' + (fe.department ? ' aria-invalid="true"' : '') + '><option value="">Choisir…</option>' + DEP.map(function (d) { return '<option value="' + d[0] + '"' + (SU.department === d[0] ? ' selected' : '') + '>' + d[1] + '</option>'; }).join('') + '</select>' + (fe.department ? '<span class="es-err">' + esc(fe.department) + '</span>' : '') + '</label>' : '') +
        '<label>Civilité · facultatif<select name="civ" autocomplete="honorific-prefix"><option value="">—</option><option value="mme"' + (SU.civ === 'mme' ? ' selected' : '') + '>Madame</option><option value="m"' + (SU.civ === 'm' ? ' selected' : '') + '>Monsieur</option></select></label>' +
        '<div class="es-row" style="gap:12px;align-items:flex-start">' + '<div style="flex:1">' + fld('first_name', 'Prénom', 'text', 'given-name') + '</div><div style="flex:1">' + fld('last_name', 'Nom', 'text', 'family-name') + '</div></div>' +
        fld('email', 'Adresse e-mail', 'email', 'email', 'vous@exemple.com') +
        fld('phone', 'Téléphone (WhatsApp de préférence)', 'tel', 'tel', '+33 6 12 34 56 78') +
        '<input name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px">' +
        '<label class="es-check" style="display:flex;gap:10px;align-items:flex-start;font-size:14px"><input type="checkbox" name="terms"' + (SU.terms ? ' checked' : '') + ' style="width:auto;margin-top:3px"> <span>J’accepte les <a href="/conditions-de-reservation/" target="_blank" rel="noopener">conditions de réservation</a> et la politique de confidentialité de la Maison.</span></label>' +
        (fe.terms ? '<span class="es-err">' + esc(fe.terms) + '</span>' : '') +
        '<label class="es-check" style="display:flex;gap:10px;align-items:flex-start;font-size:14px"><input type="checkbox" name="news"' + (SU.news ? ' checked' : '') + ' style="width:auto;margin-top:3px"> <span>Recevoir, de temps en temps, les nouvelles de la Maison (facultatif).</span></label>' +
        (S.err ? '<p class="es-err" role="alert">' + esc(S.err) + '</p>' : '') +
        '<button type="submit" class="es-btn"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Création…' : 'Créer mon compte') + '</button>' +
        '<p class="es-note">Déjà client ? <button type="button" class="es-link" data-act="again">Me connecter</button>.' + (co ? ' Votre compte entreprise est validé par la Maison ; en attendant, vous réservez et réglez par carte.' : ' Entreprises : votre accès peut aussi être créé par la Maison.') + '</p></form>';
    }
    return '<form class="es-card es-login" data-form="login" novalidate>' +
      '<span class="es-serif">Accédez à votre espace</span>' +
      '<p style="margin:0">Indiquez l’adresse e-mail utilisée pour vos demandes. Nous vous envoyons un code de connexion, sans mot de passe.</p>' +
      '<label>Adresse e-mail<input type="email" name="email" autocomplete="email" required value="' + esc(S.email) + '" placeholder="vous@exemple.com"></label>' +
      (S.err ? '<p class="es-err" role="alert">' + esc(S.err) + '</p>' : '') +
      '<button type="submit" class="es-btn"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Envoi…' : 'Recevoir mon code') + '</button>' +
      '<p class="es-note">Première fois ? <button type="button" class="es-link" data-act="signup">Créer mon compte</button> en une minute. Votre espace s’ouvre aussi dès votre première demande.</p>' +
      '</form>';
  }

  /* ---------- Éléments ---------- */
  function rideHtml(r) {
    if (!r || !r.status) return '';
    var steps = [['en_route', 'En route'], ['on_site', 'Sur place'], ['on_board', 'À bord'], ['done', 'Terminée']];
    return '<div class="es-ride' + (r.status === 'done' ? ' done' : '') + '"><span class="es-dot"></span><span><strong>' + esc(r.label) + '</strong>' + (r.time ? ' · ' + esc(r.time) : '') + '</span></div>' +
      '<div class="es-rsteps">' + steps.map(function (x, i) { var cur = -1; steps.forEach(function (y, j) { if (y[0] === r.status || (r.steps || []).indexOf(y[0]) >= 0) cur = Math.max(cur, j); }); return '<span class="' + (i <= cur ? 'on' : '') + (i === cur ? ' cur' : '') + '"><i></i>' + x[1] + '</span>'; }).join('') + '</div>';
  }
  function tripCard(t, dark) {
    var meta = [t.reference, t.passengers ? t.passengers + (t.passengers > 1 ? ' passagers' : ' passager') : '', t.flight ? 'Vol ' + t.flight : '', t.train ? 'Train ' + t.train : ''].filter(Boolean).join(' · ');
    return '<article class="es-card' + (dark ? ' dark' : '') + '">' +
      (dark ? '<span class="es-k">Votre prochaine prise en charge</span>' : '') +
      '<span class="es-when">' + esc(fmtDate(t.date, t.time)) + '</span>' +
      '<span class="es-route">' + esc(t.origin || 'Départ à préciser') + ' → ' + esc(t.destination || 'À préciser') + '</span>' +
      (t.traveller ? '<span class="es-meta">Pour ' + esc(t.traveller) + '</span>' : '') +
      '<span class="es-meta">' + esc(meta) + (t.total ? ' · ' + esc(t.total) : '') + '</span>' +
      co2Html(t) +
      '<span class="es-pill' + (isDone(t.status) ? ' done' : '') + '">' + esc(t.statusLabel) + '</span>' +
      (t.chauffeur && t.upcoming ? '<span class="es-meta">' + (/^en/i.test(document.documentElement.lang || '') ? 'Your chauffeur: ' : 'Votre chauffeur : ') + esc([t.chauffeur.name, t.chauffeur.vehicle, t.chauffeur.plate].filter(Boolean).join(' · ')) + '</span>' : '') + rideHtml(t.ride) +
      (t.chauffeur && t.upcoming ? '<div class="es-row" style="justify-content:flex-start;margin-top:8px"><button type="button" class="es-btn ghost es-chatbtn" data-act="chat" data-ref="' + esc(t.reference) + '">' + (CL.en ? 'Message my chauffeur' : 'Écrire à mon chauffeur') + (t.chatUnread ? '<span class="es-cdot"></span>' : '') + '</button></div>' : '') +
      (dark ? '<div class="es-row" style="justify-content:flex-start;margin-top:6px"><a class="es-btn ghost" href="' + wa('Bonjour French Class Prestige, au sujet de ma demande ' + t.reference + '.') + '" target="_blank" rel="noopener">Modifier ou poser une question</a><a class="es-btn ghost" href="' + esc(ml(t.reference)) + '">' + (CL.en ? 'By e-mail' : 'Par e-mail') + '</a></div>' : '') +
      receiptBtn(t, 'es-btn ghost') +
      '</article>';
  }
  /* CO₂ du trajet (information GES, art. L1431-3 du Code des transports) : estimé, puis définitif en fin de course. */
  function co2Html(t) {
    if (!t.co2 || !t.co2.label) return '';
    var lb = CL.en ? (t.co2.final ? 'CO₂ emissions: ' : 'Estimated CO₂ emissions: ') : (t.co2.final ? 'Émissions de CO₂ : ' : 'Émissions de CO₂ estimées : ');
    return '<span class="es-meta">' + lb + esc(t.co2.label) + (t.co2.km ? ' · ' + t.co2.km + ' km' : '') + '</span>';
  }
  function co2Fmt(kg) { var v = Math.round(kg * 10) / 10; return (CL.en ? v.toFixed(1) : v.toFixed(1).replace('.', ',')) + ' kg CO₂e'; }
  /* Relevé CO₂ de l'année (bilan carbone, rapport RSE) : une ligne par trajet terminé. */
  function co2Csv(list, year) {
    var rows = [['Référence', 'Date', 'Départ', 'Arrivée', 'Voyageur', 'Distance (km)', 'Émissions (kg CO2e)']];
    list.forEach(function (t) { rows.push([t.reference, t.date, t.origin, t.destination, t.traveller || '', t.co2.km || '', String(t.co2.kg).replace('.', ',')]); });
    var csv = '\ufeff' + rows.map(function (r) { return r.map(function (c) { c = String(c == null ? '' : c); return /[";\n]/.test(c) ? '"' + c.replace(/"/g, '""') + '"' : c; }).join(';'); }).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    a.download = 'Releve-CO2-French-Class-Prestige-' + year + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
  }
  /* Reçu de course : prêt dès que le chauffeur termine le trajet. */
  function receiptBtn(t, cls) {
    if (!t.receipt) return '';
    var rv = t.reviewUrl && !t.review ? '<a class="es-link" style="color:var(--gold-t);text-decoration:underline;margin-left:14px" href="' + esc(t.reviewUrl) + '" target="_blank" rel="noopener">Noter mon trajet</a>' : (t.review ? '<span class="es-meta" style="margin-left:14px">Votre note : ' + '★★★★★'.slice(0, t.review.n) + '</span>' : '');
    return '<div class="es-row" style="justify-content:flex-start;margin-top:8px"><a class="' + cls + '" href="' + esc(t.receipt) + '" target="_blank" rel="noopener">' + (CL.en ? 'View my receipt' : 'Voir mon reçu') + '</a>' + rv + '</div>';
  }
  /* Propositions de la Maison pour un projet sur mesure : le client choisit d'un geste. */
  function proposalsHtml(p) {
    var P = p.proposals; if (!P || !P.offers || !P.offers.length) return '';
    var eur = function (v) { return (Math.round(v * 100) / 100).toLocaleString('fr-FR', { minimumFractionDigits: v % 1 ? 2 : 0 }) + ' €'; };
    if (P.pick != null && P.offers[P.pick] && P.offers[P.pick].agency) return '<div class="es-lost"><span class="es-k">Votre choix</span><b>' + esc(P.offers[P.pick].title) + '</b><span class="es-meta">' + eur(P.offers[P.pick].price) + ' TTC · ' + esc(P.offers[P.pick].agency) + ' vous contacte pour finaliser et régler votre voyage. La Maison reste à vos côtés.</span></div>';
    if (P.pick != null && P.offers[P.pick]) return '<div class="es-lost"><span class="es-k">Votre choix</span><b>' + esc(P.offers[P.pick].title) + '</b>' +
      (P.paid ? '<span class="es-meta">' + eur(P.offers[P.pick].price) + ' TTC · réglé. La Maison s’occupe de tout et revient vers vous.</span>' : '<span class="es-meta">' + eur(P.offers[P.pick].price) + ' TTC · paiement intégral en ligne, sécurisé.</span><button type="button" class="es-main-btn" data-act="payoffer" data-ref="' + esc(p.reference) + '">Régler ' + eur(P.offers[P.pick].price) + '</button>') + '</div>';
    return '<span class="es-k" style="margin-top:6px">' + (P.offers.length > 1 ? P.offers.length + ' propositions pour vous' : 'Votre proposition') + '</span>' + P.offers.map(function (o, i) {
      return '<div class="es-lost"><div class="es-row"><b>' + esc(o.title) + '</b><span>' + eur(o.price) + ' TTC</span></div><span class="es-meta" style="white-space:pre-line">' + esc(o.text) + '</span>' +
        (o.agency ? '<span class="es-meta" style="font-size:12px">Voyage organisé et vendu par ' + esc(o.agency) + ', agence immatriculée ' + esc(o.atout) + ', sélectionnée par la Maison.</span>' : '') +
        '<button type="button" class="es-main-btn" data-act="pickoffer" data-ag="' + (o.agency ? '1' : '') + '" data-ref="' + esc(p.reference) + '" data-i="' + i + '">Choisir cette proposition</button></div>';
    }).join('');
  }
  function projectCard(p) {
    var n = step(p.status), labels = ['Envies reçues', 'Proposition', 'Accompagnement'];
    var title = (p.destination || KIND_L[p.subcategory] || 'Votre projet') + (p.date ? ' · ' + fmtDate(p.date).replace(/^\S+ /, '') : '');
    return '<article class="es-card gold">' +
      '<div class="es-row"><span class="es-k">' + esc(KIND_L[p.subcategory] || 'Projet sur mesure') + '</span><span class="es-pill' + (isDone(p.status) ? ' done' : '') + '">' + esc(p.statusLabel) + '</span></div>' +
      '<span class="es-route">' + esc(title) + '</span>' +
      (p.passengers ? '<span class="es-meta">' + p.passengers + (p.passengers > 1 ? ' personnes' : ' personne') + ' · ' + esc(p.reference) + '</span>' : '') +
      (p.wishes ? '<span class="es-meta">' + esc(p.wishes) + '</span>' : '') +
      (/rejected|expired/.test(p.status) ? '' : '<div class="es-steps">' + labels.map(function (l, i) { return '<span class="' + (i < n ? 'on' : '') + '"><i></i>' + l + '</span>'; }).join('') + '</div>') +
      proposalsHtml(p) +
      '</article>';
  }

  /* ---------- Sections (maquette validée) ---------- */
  function cap(w) { return String(w || '').toLowerCase().replace(/(^|[\s'’-])(\p{L})/gu, function (m, a, b) { return a + b.toUpperCase(); }); }
  function firstName(n) { return cap(String(n || '').trim().split(/\s+/)[0]); }
  function chatOk(t) { return !!(t.chauffeur && t.upcoming && !isDone(t.status) && !(t.ride && t.ride.status === 'done')); }
  function rideDone(t) { return !!(t.ride && t.ride.status === 'done'); }
  function upcoming() { var up = trips().filter(function (t) { return t.upcoming && !isDone(t.status) && !rideDone(t); }); up.sort(function (x, y) { return ((x.date || '9') + (x.time || '')) < ((y.date || '9') + (y.time || '')) ? -1 : 1; }); return up; }
  function habits() {
    var seen = {}, out = [];
    trips().slice().sort(function (a, b) { return (b.date || '') < (a.date || '') ? -1 : 1; }).forEach(function (t) {
      if (t.upcoming || !t.origin || !t.destination || t.origin === 'Mise à disposition' || out.length >= 2) return;
      var k = (t.origin + '→' + t.destination).toLowerCase(); if (seen[k]) return; seen[k] = 1; out.push(t);
    });
    return out;
  }
  function place(a) {
    a = String(a || '').trim(); if (!a) return ['À préciser', ''];
    var parts = a.split(/\s+[—–-]\s+|,\s*/); var head = parts.shift();
    return [head, parts.join(' · ')];
  }
  function itin(t) {
    var o = place(t.origin), d = t.destination && t.destination !== 'Mise à disposition' ? place(t.destination) : null;
    var row = function (k, x) { return '<div class="es-it"><i></i><span><small>' + k + '</small><b>' + esc(x[0]) + '</b>' + (x[1] ? '<em>' + esc(x[1]) + '</em>' : '') + '</span></div>'; };
    return '<div class="es-itin">' + row(CL.en ? 'Pick-up' : 'Prise en charge', o) + (d ? row(CL.en ? 'Drop-off' : 'Destination', d) : row(CL.en ? 'Service' : 'Prestation', [CL.en ? 'Chauffeur at your disposal' : 'Mise à disposition', ''])) + '</div>';
  }
  function shortRoute(t) { var c = function (a) { return a ? place(a)[0] : ''; }; return c(t.origin || 'Départ à préciser') + ' → ' + c(t.destination || 'à préciser'); }
  function drvAv(t) {
    return t.chauffeur && t.chauffeur.photo ? '<img alt="" src="' + API + 'driver-photo?ref=' + encodeURIComponent(t.reference) + '" style="width:100%;height:100%;border-radius:50%;object-fit:cover">' : esc(firstName(t.chauffeur && t.chauffeur.name).charAt(0) || 'C');
  }
  /* Marque blanche : un compte partenaire ou entreprise voit Mon espace à ses couleurs, avec son logo. */
  function brandOf() { var a = S.me && acc(); return a && a.brand && a.brand.on ? a.brand : null; }
  function homeAddr() { var a = S.me && acc(); return a && a.brand && a.brand.address ? a.brand.address : ''; }
  var BRAND_KEY = '';
  function applyBrand() {
    var b = brandOf(), key = b ? b.primary + b.accent + (b.logo || '') + S.account : '';
    if (key === BRAND_KEY) return;
    BRAND_KEY = key;
    brandApp(b);
    var el = document.getElementById('es-brand');
    if (!b) { if (el) el.remove(); return; }
    if (!el) { el = document.createElement('style'); el.id = 'es-brand'; document.head.appendChild(el); }
    // Les couleurs de la Maison sont remplacées par celles du partenaire, partout dans l'espace.
    el.textContent = CSS.split('#0B1F3A').join(b.primary).split('#0b1f3a').join(b.primary).split('#C6A15B').join(b.accent).split('#C9A867').join(b.accent).split('rgba(198,161,91').join('rgba(' + rgbOf(b.accent)).split('rgba(11,31,58').join('rgba(' + rgbOf(b.primary)) +
      '#fcp-espace{--navy:' + b.primary + ';--gold:' + b.accent + ';--gold-l:' + b.accent + ';--gold-t:' + b.primary + '}#fcp-espace .es-blogo{max-height:' + Math.round(44 * (b.scale || 100) / 100) + 'px;max-width:' + Math.round(200 * Math.min(1.4, (b.scale || 100) / 100)) + 'px;object-fit:contain;display:block}#fcp-espace .es-by{font-size:11px;letter-spacing:.06em;text-align:center;opacity:.6;margin:18px 0 0}';
  }
  /* L'application installée (écran d'accueil) porte le nom, la couleur et l'icône du partenaire. */
  function brandApp(b) {
    var meta = function (n, v) { var el = document.querySelector('meta[name="' + n + '"]') || document.head.appendChild(Object.assign(document.createElement('meta'), { name: n })); el.content = v; };
    meta('theme-color', b ? b.primary : '#0B1F3A');
    meta('apple-mobile-web-app-title', b ? (b.name || '').slice(0, 14) : 'FCP');
    meta('application-name', b ? b.name : 'French Class Prestige');
    var man = document.querySelector('link[rel="manifest"]'); if (man) man.href = API + 'manifest' + (b ? '?b=' + encodeURIComponent(S.account) : '');
    var ai = document.querySelector('link[rel="apple-touch-icon"]'); if (ai) ai.href = b && b.icon && b.icon['180'] ? b.icon['180'] : '/wp-content/plugins/fcp-horizon-bridge/assets/img/icon-180.png';
    if (b && b.name) document.title = b.name; 
  }
  function rgbOf(h) { var n = parseInt(h.slice(1), 16); return [(n >> 16) & 255, (n >> 8) & 255, n & 255].join(','); }
  function headHome() {
    var me = S.me, first = cap(me.contact.first_name || ''), a = acc();
    var bd = brandOf();
    var h = '<div class="es-head"><div class="es-row">' + (bd ? (bd.logo ? '<img class="es-blogo" src="' + esc(bd.logo) + '" alt="' + esc(bd.name || a.name) + '">' : '<span class="k">' + esc(bd.name || a.name) + '</span>') : '<span class="k">' + (a.kind === 'company' ? 'Mobilité · ' + esc(a.name) : a.kind === 'partner' ? 'Partenaire · ' + esc(a.name) : 'French Class Prestige') + '</span>');
    if (me.accounts.length > 1) h += '<span class="es-chips">' + me.accounts.map(function (x) { return '<button type="button" class="es-badge" data-acct="' + esc(x.id) + '" aria-pressed="' + (x.id === S.account) + '">' + esc(x.kind === 'personal' ? 'Personnel' : x.name) + '</button>'; }).join('') + '</span>';
    return h + '</div><h1>' + greet() + (first ? ',<br><em>' + esc(first) + '.</em>' : '.') + '</h1></div>';
  }
  /* ---------- Application installable (écran d'accueil du téléphone) ---------- */
  var ICON = 'https://cdn.jsdelivr.net/gh/LUD973/horizon@2164e96eb3c48a5aa2e23a33d10b68cfbe18cfa3/site/home-v3/img/icon.png';
  var INST = { prompt: null, help: false, hide: false };
  function standalone() { return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true; }
  function pwaSetup() {
    try { INST.hide = localStorage.getItem('fcp_espace_inst') === '1'; } catch (e) {}
    [['theme-color', '#0B1F3A'], ['apple-mobile-web-app-capable', 'yes'], ['mobile-web-app-capable', 'yes'], ['apple-mobile-web-app-title', 'FCP'], ['apple-mobile-web-app-status-bar-style', 'black-translucent'], ['application-name', 'French Class Prestige']].forEach(function (m) {
      var el = document.querySelector('meta[name="' + m[0] + '"]') || document.createElement('meta'); el.name = m[0]; el.content = m[1]; document.head.appendChild(el);
    });
    var vp = document.querySelector('meta[name="viewport"]'); if (vp && vp.content.indexOf('viewport-fit') < 0) vp.content += ', viewport-fit=cover';
    [].forEach.call(document.querySelectorAll('link[rel="manifest"]'), function (l) { l.remove(); });
    var man = document.createElement('link'); man.rel = 'manifest'; man.href = API + 'manifest'; document.head.appendChild(man);
    var ai = document.createElement('link'); ai.rel = 'apple-touch-icon'; ai.href = '/wp-content/plugins/fcp-horizon-bridge/assets/img/icon-180.png'; document.head.appendChild(ai);
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); INST.prompt = e; if (S.view === 'dash') render(); });
    window.addEventListener('appinstalled', function () { INST.prompt = null; INST.hide = true; render(); });
  }
  // Installation guidée selon le téléphone et le navigateur (Safari, Chrome, Edge, Firefox, Samsung, Opera…).
  function installHow() {
    var ua = navigator.userAgent, ios = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var v = /OS (\d+)_(\d+)/.exec(ua), iosOk = !v || +v[1] > 16 || (+v[1] === 16 && +v[2] >= 4);
    var inApp = /FBAN|FBAV|Instagram|LinkedInApp|GmailApp|GSA\/|Line\/|Snapchat|WhatsApp|; wv\)/i.test(ua);
    if (inApp) return { open: true, t: 'Vous êtes dans le navigateur d’une autre application. Ouvrez ce lien dans ' + (ios ? 'Safari' : 'Chrome') + ' (menu ⋯ › « Ouvrir dans le navigateur »), puis installez l’application.' };
    if (ios) {
      if (/EdgiOS/.test(ua)) return iosOk ? { t: 'Dans Edge : touchez le menu ⋯ en bas, puis « Partager », puis « Sur l’écran d’accueil ».' } : { open: true, t: 'Sur cette version d’iPhone, l’installation se fait depuis Safari : ouvrez-y ce lien, puis Partager › « Sur l’écran d’accueil ».' };
      if (/CriOS/.test(ua)) return iosOk ? { t: 'Dans Chrome : touchez l’icône Partager (en haut, dans la barre d’adresse), puis « Sur l’écran d’accueil ».' } : { open: true, t: 'Sur cette version d’iPhone, l’installation se fait depuis Safari : ouvrez-y ce lien, puis Partager › « Sur l’écran d’accueil ».' };
      if (/FxiOS/.test(ua)) return iosOk ? { t: 'Dans Firefox : touchez le menu ☰, puis « Partager », puis « Sur l’écran d’accueil ».' } : { open: true, t: 'Sur cette version d’iPhone, l’installation se fait depuis Safari : ouvrez-y ce lien, puis Partager › « Sur l’écran d’accueil ».' };
      if (/OPiOS|DuckDuckGo|Brave/.test(ua)) return { t: 'Touchez « Partager » dans le menu du navigateur, puis « Sur l’écran d’accueil ». Si l’option manque, ouvrez ce lien dans Safari.', open: true };
      return { t: 'Dans Safari : touchez Partager (le carré avec une flèche), puis « Sur l’écran d’accueil ».' };
    }
    if (/android/i.test(ua)) {
      if (/EdgA/.test(ua)) return { t: 'Dans Edge : touchez le menu ⋯ en bas, puis « Ajouter au téléphone » (ou « Installer l’application »).' };
      if (/SamsungBrowser/.test(ua)) return { t: 'Dans Samsung Internet : touchez le menu ☰, puis « Ajouter la page à » › « Écran d’accueil ».' };
      if (/Firefox/.test(ua)) return { t: 'Dans Firefox : touchez le menu ⋮, puis « Installer » (ou « Ajouter à l’écran d’accueil »).' };
      if (/OPR|Opera/.test(ua)) return { t: 'Dans Opera : touchez le menu ⋮, puis « Écran d’accueil ».' };
      return { t: 'Dans Chrome : touchez le menu ⋮, puis « Installer l’application » (ou « Ajouter à l’écran d’accueil »).' };
    }
    if (/Edg\//.test(ua)) return { t: 'Dans Edge : cliquez l’icône « Installer » dans la barre d’adresse, ou menu ⋯ › Applications › « Installer cette application ».' };
    if (/Firefox/.test(ua)) return { open: true, t: 'Firefox sur ordinateur n’installe pas les applications web : ouvrez ce lien dans Chrome, Edge ou Safari.' };
    if (/Chrome/.test(ua)) return { t: 'Dans Chrome : cliquez l’icône d’installation à droite de la barre d’adresse, ou menu ⋮ › « Enregistrer et partager » › « Installer ».' };
    if (/Safari/.test(ua)) return { t: 'Dans Safari : menu Fichier › « Ajouter au Dock ».' };
    return { t: 'Ouvrez le menu de votre navigateur et choisissez « Installer » ou « Ajouter à l’écran d’accueil ».' };
  }
  function copyLink(btn) {
    var u = location.href, done = function () { btn.textContent = 'Lien copié'; setTimeout(function () { btn.textContent = 'Copier le lien'; }, 2000); };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(u).then(done, function () { window.prompt('Copiez ce lien :', u); });
    else window.prompt('Copiez ce lien :', u);
  }
  function installCard() {
    if (standalone() || INST.hide) return '';
    var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var mobile = ios || /android/i.test(navigator.userAgent);
    if (!mobile && !INST.prompt) return '';
    var h = installHow();
    return '<div class="es-inst"><img src="' + ICON + '" alt=""><span class="tx"><b>Installez l’application French Class Prestige</b><span>Vos trajets, votre chauffeur et la Maison, en un geste depuis votre écran d’accueil.</span>' +
      (INST.prompt ? '<button type="button" class="es-btn" data-install="1" style="height:40px;align-self:flex-start;margin-top:4px">Installer</button>' : '<span style="color:var(--gold-t)">' + esc(h.t) + (h.open ? ' Gardez le code reçu par e-mail : il vous connecte dans n’importe quel navigateur.' : '') + '</span>' +
        (h.open ? '<button type="button" class="es-btn ghost" data-copylink="1" style="height:38px;align-self:flex-start;margin-top:4px">Copier le lien</button>' : '')) +
      '</span><button type="button" class="x" data-instclose="1" aria-label="Masquer">✕</button></div>';
  }

  /* ---------- Notifications (au choix du client, discrètes) ---------- */
  var PUSH = { ok: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window, on: false, busy: false, msg: '', reg: null, hide: false };
  function ub64(s) { s = s.replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) s += '='; var b = atob(s), u = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) u[i] = b.charCodeAt(i); return u; }
  function pushInit() {
    try { PUSH.hide = localStorage.getItem('fcp_espace_push') === '1'; } catch (e) {}
    if (!('serviceWorker' in navigator)) return;
    if (!PUSH.ok) { navigator.serviceWorker.register('/?fcp_sw=1', { scope: '/' }).catch(function () {}); return; } // installation possible même sans notifications
    navigator.serviceWorker.register('/?fcp_sw=1', { scope: '/' }).then(function (reg) { PUSH.reg = reg; return reg.pushManager.getSubscription(); }).then(function (sub) {
      PUSH.on = !!sub && Notification.permission === 'granted';
      if (PUSH.on) api('push', { method: 'POST', body: { action: 'on', sub: sub.toJSON() } });
      if (S.view === 'dash') render();
    }).catch(function () { PUSH.ok = false; });
  }
  function pushOn() {
    if (!PUSH.reg) return;
    PUSH.busy = true; PUSH.msg = ''; render();
    Notification.requestPermission().then(function (perm) {
      if (perm !== 'granted') throw new Error('denied');
      return api('push').then(function (k) {
        return PUSH.reg.pushManager.getSubscription().then(function (sub) { return sub || PUSH.reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: ub64(k.key) }); });
      });
    }).then(function (sub) { return api('push', { method: 'POST', body: { action: 'test', sub: sub.toJSON() } }); }).then(function (j) {
      PUSH.busy = false; PUSH.on = !!j.on;
      PUSH.msg = j.on ? (CL.en ? 'Notifications on. You will receive a first one in a moment.' : 'Notifications activées. Vous allez en recevoir une première dans un instant.') : (j.message || 'Activation impossible pour le moment.');
      render();
    }).catch(function (e) {
      PUSH.busy = false;
      PUSH.msg = e && e.message === 'denied' ? (CL.en ? 'Notifications are blocked for this site. Allow them in your phone settings, then try again.' : 'Les notifications sont bloquées pour ce site. Autorisez-les dans les réglages du téléphone, puis réessayez.') : 'Activation impossible pour le moment.';
      render();
    });
  }
  function pushOff() {
    if (!PUSH.reg) return;
    PUSH.busy = true; render();
    PUSH.reg.pushManager.getSubscription().then(function (sub) {
      if (!sub) return;
      api('push', { method: 'POST', body: { action: 'off', sub: sub.toJSON() } });
      return sub.unsubscribe();
    }).then(function () { PUSH.busy = false; PUSH.on = false; PUSH.msg = CL.en ? 'Notifications off. You can turn them back on at any time.' : 'Notifications désactivées. Vous pouvez les réactiver à tout moment.'; render(); }, function () { PUSH.busy = false; render(); });
  }
  /* Recommander la Maison : lien personnel, feuille de partage du téléphone, proches qui nous ont rejoints. */
  function recoRow() {
    var en = CL.en, R = S.reco && S.reco.acct === S.account ? S.reco : null;
    if (!R) { S.reco = { acct: S.account, loading: true }; var acc0 = S.account; api('recommend' + (acc0 !== 'perso' ? '?account=' + encodeURIComponent(acc0) : '')).then(function (j) { if (S.account !== acc0) return; S.reco = j.ok ? Object.assign(j, { acct: acc0 }) : { acct: acc0, err: true }; render(); }); R = S.reco; }
    var co = R.company || '';
    var h = '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">' + (en ? 'Recommend the Maison' : 'Recommander la Maison') + (co ? ' · ' + esc(co) : '') + '</span>' +
      '<div class="es-card" style="gap:14px">' + (R.name ? inviteCard(R.name, co) : '') +
      '<span class="es-serif" style="font-size:21px">' + (co ? (en ? 'Introduce the Maison on behalf of ' + esc(co) + '.' : 'Faites découvrir la Maison au nom de ' + esc(co) + '.') : (en ? 'Your invitation, in your name.' : 'Votre invitation, à votre nom.')) + '</span>' +
      '<p class="es-note" style="margin:0">' + (en ? 'Your name accompanies every invitation. Those you introduce are welcomed on your behalf, as guests of the Maison, and we thank you personally.' : 'Votre nom accompagne chaque invitation. Les personnes que vous nous présentez sont accueillies de votre part, comme des invités de la Maison, et nous vous en remercions personnellement.') + '</p>' +
      '<button type="button" class="es-main-btn" data-act="reco-share"' + (R.url ? '' : ' disabled') + '>' + (en ? 'Share my invitation' : 'Partager mon invitation') + '</button>' +
      (S.recoMsg ? '<span class="es-note" role="status" style="margin:0;font-size:12px;color:var(--gold-t)">' + esc(S.recoMsg) + '</span>' : '') + '</div>';
    if (R.ambassador) {
      var AF = S.ambF || {}, A = R.ambassador;
      h += '<span class="es-k8">' + (en ? 'Ambassador of the Maison' : 'Ambassadeur de la Maison') + '</span><div class="es-card" style="gap:12px">' +
        '<span class="es-serif" style="font-size:21px">' + (en ? 'Invite someone close to you, in their name.' : 'Invitez un proche, à son nom.') + '</span>' +
        '<p class="es-note" style="margin:0">' + (en ? 'Their first and last name are enough: they receive an invitation in their name, on your behalf.' : 'Son prénom et son nom suffisent : il reçoit une invitation à son nom, de votre part.') + (A.offer ? ' ' + esc(A.offer) : '') + '</p>' +
        '<form data-form="amb" class="es-form" novalidate><label>' + (en ? 'Title · optional' : 'Civilité · facultatif') + '<select name="civ"><option value="">—</option><option value="mme"' + (AF.civ === 'mme' ? ' selected' : '') + '>' + (en ? 'Mrs' : 'Madame') + '</option><option value="m"' + (AF.civ === 'm' ? ' selected' : '') + '>' + (en ? 'Mr' : 'Monsieur') + '</option></select></label><label>' + (en ? 'First name' : 'Prénom') + '<input name="first" value="' + esc(AF.first || '') + '" autocomplete="off"></label><label>' + (en ? 'Last name' : 'Nom') + '<input name="last" value="' + esc(AF.last || '') + '" autocomplete="off"></label>' +
        '<label class="full">' + (en ? 'Language of the invitation' : 'Langue de l’invitation') + '<select name="lang"><option value="fr">Français</option><option value="en"' + ((AF.lang || (en ? 'en' : 'fr')) === 'en' ? ' selected' : '') + '>English</option></select></label>' +
        (AF.err ? '<p class="es-err full" role="alert" style="margin:0">' + esc(AF.err) + '</p>' : '') +
        '<button type="submit" class="es-main-btn full"' + (AF.busy ? ' disabled' : '') + '>' + (AF.busy ? '…' : (en ? 'Prepare and send the invitation' : 'Préparer et envoyer l’invitation')) + '</button></form>' +
        (A.left !== null && A.left !== undefined ? '<span class="es-note" style="margin:0;font-size:12px">' + (en ? A.left + ' invitation(s) left this month' : A.left + ' invitation' + (A.left > 1 ? 's' : '') + ' encore ce mois-ci') + '</span>' : '') + '</div>';
    }
    var IV = (R.invites || []).filter(function (i) { return i.url || i.status === 'joined'; });
    if (IV.length) h += '<span class="es-k8">' + (en ? 'Invitations to pass on' : 'Invitations à transmettre') + '</span><div class="es-list">' + IV.map(function (i, k) {
      var nm = esc(i.first + (i.last ? ' ' + i.last.charAt(0) + '.' : ''));
      var st = i.status === 'joined' ? (en ? 'Joined the Maison' : 'A rejoint la Maison') : i.status === 'opened' ? (en ? 'Opened' : 'Ouverte') : (en ? 'To pass on' : 'À transmettre');
      return '<div class="es-li"><span style="display:flex;flex-direction:column;gap:2px"><span>' + nm + '</span><span class="es-note" style="margin:0;font-size:12px">' + st + '</span></span>' +
        (i.url ? '<button type="button" class="es-btn ghost" data-act="inv-share" data-v="' + k + '" style="height:38px">' + (en ? 'Pass on to ' : 'Transmettre à ') + esc(i.first) + '</button>' : '<span class="v">✓</span>') + '</div>';
    }).join('') + '</div>';
    if (R.guests && R.guests.length) h += '<span class="es-k8">' + (en ? 'They joined on your behalf' : 'Ils nous ont rejoints de votre part') + '</span><div class="es-list">' + R.guests.map(function (g) { return '<div class="es-li"><span>' + esc(g.name) + '</span><span class="v">' + (en ? 'Joined the Maison' : 'A rejoint la Maison') + '</span></div>'; }).join('') + '</div>' +
      '<span class="es-note" style="margin:0 8px;font-size:12px">' + (en ? 'Thank you, ' + esc(R.first || '') + ', for your trust.' : 'Merci, ' + esc(R.first || '') + ', pour votre confiance.') + '</span>';
    return h + '</div>';
  }
  function recoShare() {
    var R = S.reco; if (!R || !R.url) return;
    var who = R.company ? R.name + (CL.en ? ' of ' : ', de ') + R.company : R.name;
    var text = CL.en
      ? who + ' invites you to discover French Class Prestige, the Maison that accompanies ' + (R.company ? 'their team' : 'them') + ' on their journeys. You will be welcomed on their behalf.'
      : who + (R.company ? ',' : '') + ' vous invite à découvrir French Class Prestige, la Maison qui ' + (R.company ? 'accompagne ses équipes' : 'l’accompagne') + ' dans ses déplacements. Vous y serez accueilli de sa part.';
    if (navigator.share) { navigator.share({ title: (CL.en ? 'Invitation from ' : 'Invitation de ') + who, text: text, url: R.url }).catch(function () {}); return; }
    var done = function () { set({ recoMsg: CL.en ? 'Invitation copied. Paste it in a message.' : 'Invitation copiée. Collez-la dans un message.' }); };
    if (navigator.clipboard) navigator.clipboard.writeText(text + ' ' + R.url).then(done, function () { window.prompt('', R.url); });
    else window.prompt('', R.url);
  }
  /* Mes cartes : cartes enregistrées chez Stripe, par usage (personnel, professionnel). Les numéros ne passent jamais par le site. */
  var BRANDS = { visa: 'Visa', mastercard: 'Mastercard', amex: 'American Express', cartes_bancaires: 'CB', discover: 'Discover', diners: 'Diners', jcb: 'JCB', unionpay: 'UnionPay' };
  function cardsLoad(fresh) { if (S.cardsBusy) return; S.cardsBusy = true; api('cards' + (fresh ? '?fresh=1' : '')).then(function (j) { S.cardsBusy = false; S.cards = j && j.ok ? j : { enabled: false, cards: [] }; render(); }).catch(function () { S.cardsBusy = false; }); }
  /* Entrée « Mes cartes » du profil : une ligne, qui mène à la page du portefeuille. */
  function cardsEntry() {
    var en = CL.en, C = S.cards;
    if (!C) { cardsLoad(); return ''; }
    if (!C.enabled) return '';
    var n = (C.cards || []).length, pref = (C.cards || []).filter(function (c) { return c.default && !c.expired; })[0];
    var sub = n ? n + (en ? (n > 1 ? ' cards' : ' card') : (n > 1 ? ' cartes' : ' carte')) + (pref ? ' · ' + (BRANDS[pref.brand] || pref.brand) + ' •••• ' + pref.last4 : '') : (en ? 'Save a card for faster payment' : 'Enregistrez une carte pour payer plus vite');
    return '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">' + (en ? 'Payment' : 'Paiement') + '</span><div class="es-list"><button type="button" class="es-cch" data-sec="cards">' +
      '<span class="es-ccm" aria-hidden="true">' + (pref ? esc(({ visa: 'VISA', mastercard: 'MC', amex: 'AMEX', cartes_bancaires: 'CB' })[pref.brand] || '••') : '') + '</span>' +
      '<span class="es-cct"><span>' + (en ? 'My cards' : 'Mes cartes') + '</span><small>' + esc(sub) + '</small></span><span class="es-ccx" aria-hidden="true">›</span></button></div></div>';
  }
  function cardsRow() {
    var en = CL.en, C = S.cards;
    if (!C) { cardsLoad(); return ''; }
    if (!C.enabled) return '';
    var list = C.cards || [], U = { perso: en ? 'Personal' : 'Personnelle', pro: en ? 'Business' : 'Professionnelle' };
    var ABBR = { visa: 'VISA', mastercard: 'MC', amex: 'AMEX', cartes_bancaires: 'CB', discover: 'DISC', diners: 'DC', jcb: 'JCB', unionpay: 'UP' };
    var lk = function (attr, label, on) { return '<button type="button" class="es-clk' + (on ? ' on' : '') + '" ' + attr + '>' + label + '</button>'; };
    var h = '<div style="display:flex;flex-direction:column;gap:12px"><div class="es-list">';
    if (!list.length) h += '<div class="es-li"><span class="es-note" style="margin:0">' + (en ? 'No card saved yet.' : 'Aucune carte enregistrée.') + '</span></div>';
    list.forEach(function (c) {
      var open = S.cardOpen === c.id;
      var sub = [U[c.usage]].concat(c.default ? [en ? 'preferred' : 'préférée'] : []).join(' · ') + ' · ' + (c.expired ? (en ? 'expired ' : 'expirée ') : '') + c.exp;
      h += '<div class="es-cc' + (open ? ' open' : '') + (c.expired ? ' off' : '') + '">' +
        '<button type="button" class="es-cch" data-cardopen="' + esc(c.id) + '" aria-expanded="' + open + '">' +
        '<span class="es-ccm" aria-hidden="true">' + esc(ABBR[c.brand] || '••') + '</span>' +
        '<span class="es-cct"><span>' + esc(BRANDS[c.brand] || c.brand) + ' <span class="es-ccn">•••• ' + esc(c.last4) + '</span></span><small>' + esc(sub) + '</small></span>' +
        '<span class="es-ccx" aria-hidden="true">' + (open ? '–' : '›') + '</span></button>';
      if (open) h += '<div class="es-cco">' +
        '<span class="es-ccl">' + lk('data-cardusage="perso" data-card="' + esc(c.id) + '"', U.perso, c.usage === 'perso') + '<i>·</i>' + lk('data-cardusage="pro" data-card="' + esc(c.id) + '"', U.pro, c.usage === 'pro') + '</span>' +
        '<span class="es-ccl">' + (c.default || c.expired ? '' : lk('data-carddef="' + esc(c.id) + '"', en ? 'Make preferred' : 'Choisir comme préférée', false) + '<i>·</i>') + lk('data-carddel="' + esc(c.id) + '"', en ? 'Remove' : 'Retirer', false) + '</span></div>';
      h += '</div>';
    });
    h += '</div>';
    h += S.cardAdd
      ? '<div class="es-cadd"><span class="es-cadd-q">' + (en ? 'Which use is this card for?' : 'Cette carte servira pour :') + '</span><div class="es-cadd-c">' +
        '<button type="button" class="es-cadd-b" data-cardadd="perso"' + (S.cardsBusy ? ' disabled' : '') + '><b>' + (en ? 'Personal' : 'Personnelle') + '</b><small>' + (en ? 'Your private journeys' : 'Vos trajets et voyages privés') + '</small><span aria-hidden="true">›</span></button>' +
        '<button type="button" class="es-cadd-b" data-cardadd="pro"' + (S.cardsBusy ? ' disabled' : '') + '><b>' + (en ? 'Business' : 'Professionnelle') + '</b><small>' + (en ? 'Your business trips' : 'Vos déplacements professionnels') + '</small><span aria-hidden="true">›</span></button></div>' +
        '<span class="es-note" style="margin:0;font-size:12px">' + (S.cardsBusy ? (en ? 'Opening the secure Stripe page…' : 'Ouverture de la page sécurisée Stripe…') : (en ? 'Choose one to continue to the secure Stripe page, where you enter your card.' : 'Choisissez-en une pour continuer vers la page sécurisée Stripe, où vous saisirez votre carte.')) + '</span>' +
        '<button type="button" class="es-clk" data-cardaddclose style="align-self:flex-start;color:rgba(11,31,58,.6)">' + (en ? 'Cancel' : 'Annuler') + '</button></div>'
      : '<button type="button" class="es-clk" data-cardaddopen style="margin:0 8px;align-self:flex-start">' + (en ? '+ Add a card' : '+ Ajouter une carte') + '</button>';
    if (S.cardsMsg) h += '<p class="es-note" role="status" style="margin:0 8px;font-size:12px;color:var(--gold-t)">' + esc(S.cardsMsg) + '</p>';
    return h + '<span class="es-note" style="margin:0 8px;font-size:12px">' + (en ? 'Kept by Stripe; the Maison never sees the numbers. Your preferred card is suggested at payment.' : 'Conservées par Stripe, la Maison ne voit jamais leurs numéros. Votre carte préférée vous est proposée au paiement.') + '</span></div>';
  }
  function pushRow() {
    var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var h = '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">' + (CL.en ? 'Notifications' : 'Notifications') + '</span><div class="es-list">';
    if (!PUSH.ok) {
      h += '<div class="es-li"><span class="es-note" style="margin:0">' + (ios && !standalone()
        ? (CL.en ? 'To be notified at each step of your journey, first install the app on your home screen (Safari › Share › Add to Home Screen).' : 'Pour être prévenu à chaque étape de votre trajet, installez d’abord l’application sur votre écran d’accueil (Safari › Partager › Sur l’écran d’accueil).')
        : (CL.en ? 'This browser does not support notifications. Updates remain visible here and by e-mail.' : 'Ce navigateur ne permet pas les notifications. Le suivi reste visible ici et par e-mail.')) + '</span></div>';
    } else {
      h += '<div class="es-li"><span style="display:flex;flex-direction:column;gap:2px"><span>' + (CL.en ? 'Notify me at each step' : 'Me prévenir à chaque étape') + '</span><span class="es-note" style="margin:0;font-size:12px">' +
        (CL.en ? 'Confirmation, chauffeur, on the way, arrived, on board. One discreet alert per step, never repeated.' : 'Confirmation, chauffeur, en route, sur place, à bord, arrivée. Une alerte discrète par étape, jamais répétée.') + '</span></span>' +
        '<button type="button" class="es-sw" role="switch" aria-checked="' + PUSH.on + '" data-push="' + (PUSH.on ? 'off' : 'on') + '"' + (PUSH.busy ? ' disabled' : '') + ' aria-label="' + (CL.en ? 'Notifications' : 'Notifications') + '"><i></i></button></div>';
    }
    h += '</div>' + (PUSH.msg ? '<span class="es-note" role="status" style="margin:0 8px;font-size:12px">' + esc(PUSH.msg) + '</span>' : '') + '</div>';
    return h;
  }
  function pushCard() {
    if (!PUSH.ok || PUSH.on || PUSH.hide || PUSH.busy || !upcoming().length) return '';
    return '<div class="es-inst es-push"><span class="tx"><b>' + (CL.en ? 'Be notified when your chauffeur arrives?' : 'Être prévenu quand votre chauffeur arrive ?') + '</b><span>' +
      (CL.en ? 'One discreet notification per step. You can turn it off at any time in your profile.' : 'Une notification discrète à chaque étape. Vous pourrez la couper à tout moment dans votre profil.') + '</span>' +
      '<button type="button" class="es-btn ghost" data-push="on" style="height:38px;align-self:flex-start;margin-top:4px">' + (CL.en ? 'Turn on' : 'Activer') + '</button></span>' +
      '<button type="button" class="x" data-pushclose="1" aria-label="' + (CL.en ? 'No thanks' : 'Non merci') + '">✕</button></div>';
  }

  /* Mon voyage : réserver d'un geste, le prochain trajet, ce qui demande une action. Rien n'y apparaît deux fois. */
  var SERVICES = [['transfer', 'Transfert', 'Aéroport, gare, hôtel', 'M4 17h16M7 17l3-6h4l3 6M9 11l1-3h4l1 3'], ['dispo', 'Mise à disposition', 'Votre chauffeur, à l’heure ou à la journée', 'M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z'],
    ['tour', 'Excursion', 'Versailles, Giverny, Paris…', 'M3 20l6-12 4 7 3-4 5 9z'], ['custom', 'Sur mesure', 'Voyage, conciergerie, événement', 'M12 3l2.5 5 5.5.8-4 3.9.9 5.5L12 15.6 7.1 18.2l.9-5.5-4-3.9 5.5-.8z']];
  function bookTiles() {
    var perso = S.account === 'perso';
    return '<div class="es-svc">' + SERVICES.filter(function (x) { return x[0] !== 'custom' || perso; }).filter(function (x) { return x[0] !== 'tour' || catalog().length; }).map(function (x) {
      var attrs = x[0] === 'custom' ? 'data-sec="projects" data-new="1"' : 'data-sec="book" data-newbk="1" data-mode="' + x[0] + '"';
      return '<button type="button" class="es-svct" ' + attrs + '><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true"><path d="' + x[3] + '"/></svg><b>' + x[1] + '</b><small>' + x[2] + '</small></button>';
    }).join('') + '</div>';
  }
  function againChips() {
    if (!canBook()) return '';
    var hb = habits(), last = hb[0], chips = [];
    hb.forEach(function (t) { chips.push('<button type="button" class="es-chip" data-again="' + esc(t.reference) + '">' + esc(shortRoute(t)) + '</button>'); });
    if (last) chips.push('<button type="button" class="es-chip" data-again="' + esc(last.reference) + '" data-rev="1">↺ Retour : ' + esc(shortRoute({ origin: last.destination, destination: last.origin })) + '</button>');
    return chips.length ? '<div class="es-again"><span class="es-k8">Refaire un trajet</span><div class="es-chips">' + chips.join('') + '</div></div>' : '';
  }
  function todo() {
    var rows = [], done = trips().filter(function (t) { return !/rejected|expired/.test(t.status) && (rideDone(t) || (!t.upcoming && /closed|mission|accepted/.test(t.status))); }).sort(function (a, b) { return (b.date || '') < (a.date || '') ? -1 : 1; });
    var last = done[0], recent = last && last.date && (Date.now() - new Date(last.date + 'T12:00:00').getTime()) < 8 * 86400000;
    var row = function (k, title, sub, act) { return '<div class="es-todo"><span class="es-k">' + k + '</span><span class="t">' + title + '</span>' + (sub ? '<span class="es-meta">' + sub + '</span>' : '') + (act ? '<div class="es-chips">' + act + '</div>' : '') + '</div>'; };
    if (last && recent) {
      var acts = [];
      if (last.reviewUrl && !last.review) acts.push('<a class="es-chip" href="' + esc(last.reviewUrl) + '" target="_blank" rel="noopener">★ Noter ce trajet</a>');
      if (last.receipt) acts.push('<a class="es-chip" href="' + esc(last.receipt) + '" target="_blank" rel="noopener">Mon reçu</a>');
      if (last.chauffeur && last.chauffeur.id && !(S.prefs && S.prefs.driver === last.chauffeur.id) && S.choices && S.choices !== 'off') acts.push('<button type="button" class="es-chip" data-favdrv="' + esc(last.chauffeur.id) + '">♡ ' + esc(firstName(last.chauffeur.name)) + ' en chauffeur préféré</button>');
      if (last.canLost) acts.push('<button type="button" class="es-chip" data-sec="trips" data-tab="past">J’ai oublié un objet</button>');
      if (acts.length || last.lost) rows.push(row('Votre dernier trajet · ' + esc(fmtDate(last.date, last.time)), esc(shortRoute(last)) + (last.chauffeur ? ' · avec ' + esc(firstName(last.chauffeur.name)) : ''), last.lost ? 'Objet oublié : ' + esc(last.lost.label) : '', acts.join('')));
    }
    trips().forEach(function (t) { if (t.extra && t.extra.state === 'sent') rows.push(row('Supplément · mise à disposition', esc(fmtDate(t.date, t.time)), esc((t.extra.lines || []).join(' · ')), '<button type="button" class="es-chip" data-act="extrapay" data-ref="' + esc(t.reference) + '">Régler le supplément · ' + t.extra.amount + ' €</button>')); });
    trips().forEach(function (t) { if (t !== last && t.lost && ['found'].indexOf(t.lost.state) >= 0) rows.push(row('Objet oublié', esc(t.lost.object), esc(t.lost.label), '<button type="button" class="es-chip" data-act="lostpay" data-ref="' + esc(t.reference) + '">Régler la restitution · ' + t.lost.price + ' €</button>')); });
    projects().concat(trips().filter(function (t) { return t.proposals; })).forEach(function (p) {
      var P = p.proposals;
      if (P && P.offers && P.offers.length && P.pick == null) rows.push(row('Propositions reçues', esc(p.destination || shortRoute(p)), P.offers.length + ' proposition' + (P.offers.length > 1 ? 's' : '') + ' de la Maison, à découvrir', '<button type="button" class="es-chip" data-sec="' + (p.kind === 'project' ? 'projects' : 'trips') + '">Voir et choisir ›</button>'));
      else if (P && P.pick != null && !P.paid && !(P.offers[P.pick] || {}).agency) rows.push(row('À régler', esc(P.offers[P.pick].title), '', '<button type="button" class="es-chip" data-act="payoffer" data-ref="' + esc(p.reference) + '">Régler ›</button>'));
      else if (p.kind === 'project' && !isDone(p.status) && !P) rows.push(row('Projet en cours', esc((KIND_L[p.subcategory] || 'Projet') + ' · ' + (p.destination || '')), esc(p.statusLabel), '<button type="button" class="es-chip" data-sec="projects">Suivre ›</button>'));
    });
    return rows.length ? '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">À suivre</span>' + rows.join('') + '</div>' : '';
  }
  /* ---------- Demande dictée : le client parle (ou écrit), la demande est rangée par l'IA ----------
     L'IA ne fixe aucun prix et ne réserve rien : un trajet ouvre le formulaire habituel prérempli (prix de la grille),
     le client vérifie et confirme ; une autre demande ouvre le formulaire de projet, prérempli, à envoyer à la Maison. */
  var VC = { phase: 'idle', text: '', err: '', rec: null, base: '' };
  var SR = window.SpeechRecognition || window.webkitSpeechRecognition || null;
  var MIC = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21M8.5 21h7"/></svg>';
  function voiceCard() {
    var on = VC.phase === 'listen', busy = VC.phase === 'think';
    return '<div class="es-vc"><span class="q">' + (CL.en ? 'What can we arrange for you?' : 'Que pouvons-nous organiser pour vous ?') + '</span>' +
      '<span class="h">' + (on ? (CL.en ? 'We are listening… Tap the microphone when you have finished.' : 'Nous vous écoutons… Touchez le micro quand vous avez terminé.') : (CL.en ? 'Speak or write as you would to your concierge: a ride, a flight to meet, a table, a stay.' : 'Parlez ou écrivez comme à votre concierge : un trajet, un vol à accueillir, une table, un séjour.')) + '</span>' +
      '<div class="w"><textarea name="vctext" rows="2" aria-label="' + (CL.en ? 'Your request' : 'Votre demande') + '" placeholder="' + (CL.en ? 'e.g. Tomorrow I land at Orly on flight AF1234 at 9:40, I am going to rue de Rivoli.' : 'Ex. : Demain j’arrive à Orly par le vol AF1234 à 9 h 40, je vais rue de Rivoli.') + '"' + (busy ? ' disabled' : '') + '>' + esc(VC.text) + '</textarea>' +
      '<button type="button" class="mic' + (on ? ' on' : '') + '" data-act="vcmic" aria-label="' + (on ? (CL.en ? 'Stop dictation' : 'Arrêter la dictée') : (CL.en ? 'Dictate my request' : 'Dicter ma demande')) + '"' + (busy ? ' disabled' : '') + '>' + MIC + '</button></div>' +
      (VC.err ? '<span class="err" role="alert">' + esc(VC.err) + '</span>' : '') +
      (VC.fallback ? '<div class="alt"><button type="button" data-act="vcraw">' + (CL.en ? 'Send it to the Maison as is' : 'L’envoyer tel quel à la Maison') + '</button><button type="button" data-act="vcform">' + (CL.en ? 'Book with the form' : 'Réserver avec le formulaire') + '</button></div>' : '') +
      '<button type="button" class="go" data-act="vcgo"' + (busy || on ? ' disabled' : '') + '>' + (busy ? (CL.en ? 'Preparing your request…' : 'Nous préparons votre demande…') : (CL.en ? 'Continue' : 'Continuer')) + '</button></div>';
  }
  function readVc() { var t = root.querySelector('textarea[name="vctext"]'); if (t) VC.text = t.value; }
  function vcMic() {
    readVc();
    if (VC.phase === 'listen') { try { VC.rec && VC.rec.stop(); } catch (e) {} return; }
    if (!SR) {
      VC.err = CL.en ? 'Dictation is not available in this browser: tap the microphone on your keyboard to speak.' : 'La dictée n’est pas disponible dans ce navigateur : touchez le micro de votre clavier pour parler.';
      render(); var ta = root.querySelector('textarea[name="vctext"]'); if (ta) try { ta.focus(); } catch (e) {} return;
    }
    var rec = new SR(); VC.rec = rec; VC.base = VC.text ? VC.text.replace(/\s*$/, ' ') : ''; VC.err = ''; VC.fallback = false;
    rec.lang = CL.en ? 'en-GB' : 'fr-FR'; rec.interimResults = true; rec.continuous = true; rec.maxAlternatives = 1;
    rec.onresult = function (ev) {
      var fin = '', tmp = '';
      for (var i = 0; i < ev.results.length; i++) { if (ev.results[i].isFinal) fin += ev.results[i][0].transcript; else tmp += ev.results[i][0].transcript; }
      VC.text = (VC.base + fin + tmp).replace(/\s+/g, ' ').replace(/^\s+/, '');
      var ta = root.querySelector('textarea[name="vctext"]'); if (ta) ta.value = VC.text;
    };
    rec.onerror = function (ev) {
      VC.err = ev.error === 'not-allowed' || ev.error === 'service-not-allowed' ? (CL.en ? 'Please allow the microphone for this site, or write your request.' : 'Autorisez le micro pour ce site, ou écrivez votre demande.')
        : ev.error === 'no-speech' ? (CL.en ? 'We did not hear anything. Tap the microphone and speak.' : 'Nous n’avons rien entendu. Touchez le micro et parlez.') : '';
    };
    rec.onend = function () { VC.rec = null; VC.phase = 'idle'; render(); };
    try { rec.start(); VC.phase = 'listen'; } catch (e) { VC.phase = 'idle'; }
    render();
  }
  function vcGo() {
    readVc();
    var text = (VC.text || '').trim();
    if (text.length < 4) { VC.err = CL.en ? 'Tell us what you need, by voice or in writing.' : 'Dites-nous ce qu’il vous faut, à la voix ou par écrit.'; render(); return; }
    VC.phase = 'think'; VC.err = ''; VC.fallback = false; render();
    api('understand', { method: 'POST', body: { text: text, lang: CL.lang } }).then(function (j) {
      VC.phase = 'idle';
      if (!j || !j.ok || !j.request) { VC.err = (j && j.message) || (CL.en ? 'Your request could not be prepared automatically.' : 'Votre demande n’a pas pu être préparée automatiquement.'); VC.fallback = true; render(); return; }
      vcApply(j.request);
    }).catch(function () { VC.phase = 'idle'; VC.err = CL.en ? 'No connection. Try again.' : 'Pas de connexion. Réessayez.'; render(); });
  }
  function vcPlace(key, txt) { return key && PL[key] ? PL[key][0] : (txt || ''); }
  function vcApply(r) {
    if (r.intent === 'transfer' || r.intent === 'dispo') {
      var B = newBk(); S.bkDone = ''; S.bkErr = {}; S.bkMsg = ''; S.bkQ = null;
      B.mode = r.intent === 'dispo' ? 'dispo' : 'transfer';
      B.origin = vcPlace(r.origin_place, r.origin); B.destination = B.mode === 'dispo' ? '' : vcPlace(r.destination_place, r.destination);
      if (B.mode === 'dispo') { if (r.dur) B.dur = r.dur; if (r.hours) B.madH = Math.max(3, r.hours); if (r.days) B.madD = r.days; }
      B.date = r.date || ''; B.time = r.time || ''; B.flight = r.flight || ''; B.train = r.train || '';
      setPax(B, r.passengers);
      if (r.bags != null) { B.bagS = Math.min(8, Math.max(0, +r.bags)); B.bagC = Math.min(B.bagC, 2); }
      if (r.tier) B.tier = r.tier;
      if (r.return_date) { B.ret = true; B.ret_date = r.return_date; B.ret_time = r.return_time || ''; B.ret_flight = r.return_flight || ''; }
      if (r.children_ages && r.children_ages.length) { B.kidsOn = true; B.kids = r.children_ages.slice(0, 6); }
      if (r.note) B.note = r.note;
      S.bk = B; S.bkVoice = { summary: r.summary || '', missing: r.missing || [] };
      VC.text = ''; S.sec = 'book'; render(); geocode('origin'); if (B.destination) geocode('destination');
      try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (x) {}
      return;
    }
    var C = r.concierge || {};
    vcProject({ kind: C.kind || 'conciergerie', destination: C.destination || '', date_start: C.date_start || '', date_end: C.date_end || '', travellers: String(C.travellers || 2), wishes: C.wishes || r.said || '' }, r.summary || '');
  }
  function vcProject(pj, summary) {
    S.pj = pj; S.pjErr = {}; S.pjMsg = ''; S.pjDone = ''; S.pjVoice = summary || (CL.en ? 'Your request is ready: check it, then send it to the Maison.' : 'Votre demande est prête : vérifiez-la, puis envoyez-la à la Maison.');
    VC.text = ''; S.sec = 'projects'; render(); try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (x) {}
  }
  function vcNote(v) {
    if (!v) return '';
    var miss = (v.missing || []).map(function (k) { return { date: CL.en ? 'the date' : 'la date', time: CL.en ? 'the time' : 'l’heure', origin: CL.en ? 'the pick-up address' : 'l’adresse de départ', destination: CL.en ? 'the destination' : 'la destination' }[k]; }).filter(Boolean);
    return '<div class="es-vcn"><span class="es-k" style="font-size:10px">' + (CL.en ? 'From your request' : 'D’après votre demande') + '</span>' + (v.summary ? '<span>« ' + esc(v.summary) + ' »</span>' : '') +
      '<span style="font-size:12px;color:rgba(11,31,58,.7)">' + (miss.length ? (CL.en ? 'Please add ' : 'Il manque ') + esc(miss.join(CL.en ? ', ' : ', ')) + (CL.en ? '. ' : '. ') : '') + (CL.en ? 'Check every detail, then confirm: the price shown is the Maison’s rate.' : 'Vérifiez chaque détail, puis confirmez : le prix affiché est le tarif de la Maison.') + '</span></div>';
  }
  /* Champs du formulaire d'inscription (le type de compte est gardé quand on bascule Particulier / Entreprise). */
  function readSu(f) {
    var su = { type: (S.su && S.su.type) || 'perso' }, g = function (n) { var el = f.querySelector('[name="' + n + '"]'); return el ? (el.value || '').trim() : ''; };
    ['civ', 'first_name', 'last_name', 'email', 'phone', 'website', 'company', 'job_title', 'department'].forEach(function (n) { su[n] = g(n); });
    su.terms = f.querySelector('[name="terms"]').checked; su.news = f.querySelector('[name="news"]').checked;
    return su;
  }

  /* Compte entreprise : validation par la Maison et profil (besoins de déplacement, budget). */
  function coAcct() { var a = S.me && acc(); return a && a.kind === 'company' ? a : null; }
  function coCard() {
    var a = coAcct(); if (!a) return '';
    var h = '';
    if (a.pending) h += '<div class="es-todo"><span class="es-k">Compte entreprise</span><span class="t">En cours de validation par la Maison</span><span class="es-meta">Vous pouvez déjà réserver : le règlement se fait par carte en attendant. La Maison vous contacte pour la facturation mensuelle.</span></div>';
    if (a.profile && !a.profile_done) h += '<div class="es-todo"><span class="es-k">Profil de votre entreprise</span><span class="t">Une minute pour mieux vous servir</span><span class="es-meta">Vos besoins de déplacement nous permettent de préparer votre compte et de vous répondre en priorité.</span><div class="es-chips"><button type="button" class="es-chip" data-sec="cprofile">Compléter le profil ›</button></div></div>';
    return h ? '<div style="display:flex;flex-direction:column;gap:8px">' + h + '</div>' : '';
  }
  function cpLaterKey() { return 'fcp_cp_later_' + S.account; }
  function secCprofile() {
    var a = coAcct(), O = (S.me && S.me.company_options) || {};
    if (!a || !a.profile) return '<div class="es-pg"><p class="es-note">Ce profil est complété par l’administrateur du compte.</p></div>';
    if (!S.cp || S.cp.acct !== S.account) { var p = a.profile || {}; S.cp = { acct: S.account, employees: p.employees || '', regular: p.regular || '', trips: p.trips || '', needs: (p.needs || []).slice(), provider: p.provider || '', budget: p.budget || '' }; }
    var C = S.cp;
    var chips = function (k, multi) {
      var L = O[k] || {};
      return '<div class="es-chips">' + Object.keys(L).map(function (v) { var on = multi ? C[k].indexOf(v) > -1 : C[k] === v; return '<button type="button" class="es-chip" data-act="cpset" data-k="' + k + '" data-v="' + esc(v) + '"' + (multi ? ' data-multi="1"' : '') + ' aria-pressed="' + on + '">' + esc(L[v]) + '</button>'; }).join('') + '</div>';
    };
    var q = function (label, body) { return '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k">' + label + '</span>' + body + '</div>'; };
    var pv = O.provider || {};
    return '<div class="es-pg"><h1>Profil de votre entreprise</h1>' +
      '<p class="es-note" style="margin:0 8px">' + esc(a.name) + ' · une minute pour que la Maison prépare votre compte et vous réponde en priorité. Vos réponses restent confidentielles.</p>' +
      '<form class="es-card" data-form="cprofile" novalidate style="display:flex;flex-direction:column;gap:20px">' +
      q('Combien de collaborateurs compte votre entreprise ?', chips('employees')) +
      q('Combien prennent régulièrement un taxi ou un VTC ?', chips('regular')) +
      q('Combien de trajets par mois, environ ?', chips('trips')) +
      q('Quels besoins ? (plusieurs choix possibles)', chips('needs', true)) +
      q('Qui assure ces trajets aujourd’hui ?', '<select name="provider"><option value="">Choisir…</option>' + Object.keys(pv).map(function (v) { return '<option value="' + esc(v) + '"' + (C.provider === v ? ' selected' : '') + '>' + esc(pv[v]) + '</option>'; }).join('') + '</select>') +
      q('Budget mensuel consacré aux déplacements · facultatif', chips('budget')) +
      (S.cpErr ? '<p class="es-err" role="alert">' + esc(S.cpErr) + '</p>' : '') +
      '<button type="submit" class="es-btn"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Enregistrement…' : 'Enregistrer le profil') + '</button>' +
      '<button type="button" class="es-link" data-act="cplater" style="align-self:center">Plus tard</button></form></div>';
  }

  // Ce que la Maison a préparé pour ce client : statut, attentions offertes, tarif préférentiel, et qui l'a recommandé.
  function perksCard() {
    var W = S.me && S.me.welcome, a = S.me && acc();
    if (!W || (a && a.kind && a.kind !== 'personal')) return '';
    return '<div class="es-card es-perks"><span class="es-k">' + (CL.en ? 'Prepared for you by the Maison' : 'Préparé pour vous par la Maison') + '</span>' +
      (W.status ? '<span class="es-serif" style="font-size:24px;color:var(--navy)">' + esc(W.status) + '</span>' + (W.until ? '<span class="es-meta">' + (CL.en ? 'Guaranteed until ' : 'Garanti jusqu’au ') + esc(W.until) + '</span>' : '') : '') +
      (W.perks && W.perks.length ? '<ul class="es-perkl">' + W.perks.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : '') +
      (W.referrer ? '<span class="es-meta" style="font-style:italic">' + (CL.en ? 'You joined us on the recommendation of ' : 'Vous nous avez rejoints sur la recommandation de ') + esc(W.referrer) + '.</span>' : '') + '</div>';
  }

  /* ---------- Accueil de l'espace partenaire : un partenaire ne voyage pas, il confie ses clients à la Maison ---------- */
  function phDay(t) {
    if (!t.date) return ['À confirmer', ''];
    var p = t.date.split('-'), dt = new Date(+p[0], +p[1] - 1, +p[2]), now = new Date(), td = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    var diff = Math.round((dt - td) / 864e5);
    var day = diff === 0 ? 'Aujourd’hui' : diff === 1 ? 'Demain' : DAYS[dt.getDay()] + ' ' + (+p[2]);
    return [day, t.time ? t.time.replace(':', ' h ') : ''];
  }
  function phTone(st) { return /mission|accepted/.test(st) ? 'ok' : /quote_sent/.test(st) ? 'q' : 'p'; }
  function partnerHome() {
    if (S.trips === null) return '<div class="es-next"><span class="es-note">Chargement…</span></div>';
    var P = S.pHome || { month: 0, upcoming: 0, commission: 0, pct: 0 }, a = acc(), up = upcoming().slice(0, 5);
    var o = offersOn() ? ofReady() : null, L = (o && o.list) || [];
    var RQ = (o && o.reqs) || [], reqs = RQ.filter(function (x) { return /sent|proposed|accepted/.test(x.status); }).length, todoRq = RQ.filter(function (x) { return x.status === 'sent' || x.status === 'accepted'; }), changes = L.filter(function (x) { return x.status === 'changes'; });
    var money = function (n) { return fmtE(Math.round(n || 0)); };
    var h = '';
    if (canBook()) h += '<button type="button" class="es-sel es-ph-cta" data-sec="book" data-newbk="1"><span class="es-k">Confier un client à la Maison</span><span class="t">Réserver pour un client</span><span class="es-meta">Transfert, mise à disposition, Greeter : votre client est accueilli avec la même exigence que nos hôtes.</span><i>›</i></button>';
    h += '<button type="button" class="es-link" data-sec="projects" style="align-self:flex-start;color:var(--gold-t);margin:-6px 8px 0">Demander un devis · groupe, séjour ou événement ›</button>';
    h += '<div class="es-phk">' +
      '<div><span class="l">Clients confiés · ' + MONTHS_L[new Date().getMonth()] + '</span><span class="n">' + P.month + '</span></div>' +
      '<div><span class="l">Trajets à venir</span><span class="n">' + P.upcoming + '</span></div>' +
      (P.pct > 0 ? '<div><span class="l">Commission du mois</span><span class="n">' + money(P.commission) + '</span><span class="s">estimée · ' + String(P.pct).replace('.', ',') + ' %</span></div>' : '') +
      (o ? '<div><span class="l">Demandes en cours</span><span class="n">' + reqs + '</span>' + (todoRq.length ? '<span class="s" style="color:#9a5b13">' + todoRq.length + ' à traiter</span>' : '') + '</div>' : '') + '</div>';
    h += '<div class="es-todo es-phl"><div class="es-row" style="justify-content:space-between"><span class="es-k">Vos clients · à venir</span><button type="button" class="es-link" data-sec="trips" style="color:var(--gold-t);font-size:13px">Tous les dossiers ›</button></div>' +
      (up.length ? up.map(function (t) {
        var d = phDay(t), who = t.traveller || 'Votre client';
        return '<div class="es-phr"><span class="d">' + esc(d[0]) + (d[1] ? '<b>' + esc(d[1]) + '</b>' : '') + '</span><span class="w"><span>' + esc(who) + '</span><small>' + esc((t.origin || 'Départ à préciser') + ' → ' + (t.destination || 'À préciser')) + '</small></span><span class="es-phs ' + phTone(t.status) + '">' + esc(t.chauffeur ? 'Chauffeur confirmé' : t.statusLabel) + '</span></div>';
      }).join('') : '<p class="es-note" style="margin:4px 0 0">Aucun client attendu pour le moment. Dès que vous confiez un client à la Maison, il apparaît ici, avec son chauffeur.</p>') + '</div>';
    var side = '';
    var todo = [];
    todoRq.forEach(function (x) { todo.push('<span><b>' + (x.status === 'sent' ? 'Demande de voyage' : 'Proposition acceptée') + '</b> · ' + esc(x.title) + '</span><span class="es-meta">' + esc(x.status === 'sent' ? x.lines.join(' · ') : 'Contactez le voyageur pour le contrat et le règlement.') + '</span><button type="button" class="es-link" data-sec="offers" style="align-self:flex-start;color:var(--gold-t)">' + (x.status === 'sent' ? 'Répondre sous 24 h ›' : 'Voir ses coordonnées ›') + '</button>'); });
    changes.forEach(function (x) { todo.push('<span><b>La Maison vous demande une modification</b></span><span class="es-meta">' + esc(x.title) + '</span><button type="button" class="es-link" data-sec="offers" style="align-self:flex-start;color:var(--gold-t)">Ouvrir Mes offres ›</button>'); });
    if (todo.length) side += '<div class="es-todo" style="border-color:var(--gold)"><span class="es-k">À traiter</span>' + todo.join('<hr style="border:0;border-top:1px solid var(--line);margin:6px 0;width:100%">') + '</div>';
    side += offersCard();
    side += booksCard();
    if (P.pct > 0) side += '<div class="es-todo"><span class="es-k">Relevé de ' + MONTHS_L[new Date().getMonth()] + '</span><span class="t">' + P.month + ' trajet' + (P.month > 1 ? 's' : '') + ' · commission estimée ' + money(P.commission) + '</span><span class="es-meta">Taux de votre accord : ' + String(P.pct).replace('.', ',') + ' %. Le relevé définitif vous est adressé en fin de mois.</span></div>';
    side += '<div class="es-todo"><span class="es-k">Votre interlocuteur</span><span class="t">La conciergerie partenaires</span><span class="es-meta">Pour un client, une demande particulière ou une question sur votre accord.</span><a class="es-link" href="' + wa('Bonjour French Class Prestige, je vous écris au nom de ' + a.name + ', partenaire de la Maison.') + '" target="_blank" rel="noopener" style="align-self:flex-start;color:var(--gold-t)">Écrire sur WhatsApp ›</a></div>';
    return '<div class="es-main">' + h + '</div><div class="es-side">' + side + '</div>';
  }

  function secHome() {
    if (acc().kind === 'partner') return partnerHome();
    if (S.trips === null) return '<div class="es-next"><span class="es-note">Chargement…</span></div>';
    var up = upcoming(), n = up[0], h = invOwnNotice();
    if (n) {
      h += '<div class="es-next"><div class="es-row"><span class="es-k">Votre prochain trajet</span>' + (n.chauffeur ? '' : '<span class="es-chipst n">' + esc(n.statusLabel) + '</span>') + '</div>' +
        '<span class="es-when2">' + esc(fmtDate(n.date, n.time)) + '</span>' + itin(n) +
        ([n.flight ? 'Vol ' + n.flight : '', n.train ? 'Train ' + n.train : '', n.traveller ? 'Pour ' + n.traveller : ''].filter(Boolean).length ? '<span class="es-meta">' + esc([n.flight ? 'Vol ' + n.flight : '', n.train ? 'Train ' + n.train : '', n.traveller ? 'Pour ' + n.traveller : ''].filter(Boolean).join(' · ')) + '</span>' : '') +
        (n.ride && n.ride.status ? rideHtml(n.ride) : '') +
        (n.arrival ? '<span class="es-k">' + (CL.en ? 'Your chauffeur is waiting for you' : 'Votre chauffeur vous attend') + '</span><img alt="' + (CL.en ? 'Your vehicle on site' : 'Votre véhicule sur place') + '" src="' + API + 'arrival?ref=' + encodeURIComponent(n.reference) + '" style="width:100%;border-radius:6px;display:block">' : '') +
        (n.chauffeur ? '<div class="es-drv"><span class="es-av">' + drvAv(n) + '</span><span style="display:flex;flex-direction:column;gap:2px;flex:1"><span style="font-size:14px">' + esc(firstName(n.chauffeur.name)) + ', votre chauffeur</span><span class="es-meta" style="font-size:12px">' + esc([n.chauffeur.vehicle, n.chauffeur.plate].filter(Boolean).join(' · ')) + '</span></span></div>' : '<span class="es-meta">Votre chauffeur vous est présenté dès qu’il est attribué, la veille au plus tard.</span>') +
        (n.receipt ? '<a class="es-main-btn" href="' + esc(n.receipt) + '" target="_blank" rel="noopener">' + (CL.en ? 'View my receipt' : 'Voir mon reçu') + '</a>' : chatOk(n) ? '<button type="button" class="es-main-btn" data-act="chat" data-ref="' + esc(n.reference) + '">' + (CL.en ? 'Message my chauffeur' : 'Écrire à mon chauffeur') + (n.chatUnread ? '<span class="es-cdot"></span>' : '') + '</button>' : '') +
        (up.length > 1 ? '<button type="button" class="es-link" data-sec="trips" style="align-self:center;color:var(--gold-t)">' + (up.length - 1) + ' autre' + (up.length > 2 ? 's' : '') + ' trajet' + (up.length > 2 ? 's' : '') + ' à venir ›</button>' : '') + '</div>';
    }
    if (canBook()) h += voiceCard();
    if (canBook()) h += '<div style="display:flex;flex-direction:column;gap:10px"><span class="es-k8">' + (n ? 'Réserver' : 'Réserver votre prochain trajet') + '</span>' + bookTiles() + againChips() + '</div>';
    h += inspiRail();
    if (adrOn()) h += adressesBlock();
    // Ordinateur : colonne principale (trajet, demande, réservation) et colonne latérale (compte, à suivre, la Maison).
    // Sur téléphone, les deux enveloppes s'effacent (display:contents) et l'ordre reste celui d'avant.
    var side = perksCard() + coCard() + offersCard() + selCard() + todo() + (adrOn() || acc().kind === 'partner' ? '' : '<button type="button" class="es-link" data-sec="pdemo" style="align-self:flex-start;font-size:13px;color:var(--gold-t);margin:0 8px">' + (CL.en ? 'Own an establishment? Discover the Maison’s partner space ›' : 'Vous êtes un établissement ? Découvrez l’espace partenaire de la Maison ›') + '</button>') + '<div class="es-asks"><button type="button" class="es-ask" data-act="ask" aria-expanded="' + (S.askOpen ? 'true' : 'false') + '"><b>✦</b><span>Écrire à la Maison…</span><i style="' + (S.askOpen ? 'transform:rotate(90deg)' : '') + '">›</i></button>' + (S.askOpen ? maisonRows() : '') + '</div>';
    return '<div class="es-main">' + h + '</div><div class="es-side">' + side + '</div>';
  }

  /* ---------- Les adresses de la Maison : partenaires et attentions réservées aux clients ----------
     Exemples de présentation (adresses fictives, marquées « Exemple ») en attendant les premiers partenaires.
     Pour remplacer un visuel : déposer l'image dans site/home-v3/img/adresses/ et changer « img ». */
  var BASE = (function () { var s = document.currentScript && document.currentScript.src; return s ? s.replace(/[^\/]*$/, '') : ''; })();
  var ADDR_DEST = [['', 'Toutes'], ['fr', 'Paris et France'], ['br', 'Brésil'], ['an', 'Antilles'], ['gy', 'Guyane']];
  var ADDR = [
    { id: 'table', lat: 48.858, lng: 2.294, dest: 'fr', ex: true, cat: 'Table', name: 'Le Belvédère', to: 'au Belvédère', place: 'Paris 7e · vue sur la Seine', img: 'table-seine.jpg',
      gift: 'Une table près des fenêtres et une coupe de champagne à l’arrivée.', how: 'Réservation par la Maison, trajet aller-retour compris.',
      // Fiche complète (modèle pour les partenaires : ce qu'ils fournissent, ce que le client découvre).
      fiche: {
        intro: ['Au dernier étage d’un immeuble haussmannien du quai Branly, Le Belvédère sert une cuisine de saison face à la tour Eiffel.',
          'Une salle intimiste d’une vingtaine de tables, de grandes baies ouvertes sur la Seine, un service qui sait se faire discret. L’adresse des dîners qui comptent.'],
        offers: [
          { k: 'vue', t: 'Dîner avec vue', who: 'Pour deux', d: 'Table près des fenêtres, coupe de champagne à l’arrivée, chauffeur aller-retour en Classe Business ou First.' },
          { k: 'mariage', t: 'Soirée de demande en mariage', who: 'Pour deux', d: 'La table la plus discrète, fleurs et dessert personnalisé en accord avec le chef, chauffeur First. Photographe sur demande.' },
          { k: 'affaires', t: 'Déjeuner d’affaires', who: 'Jusqu’à 8 convives', d: 'Salon privé, menu servi en 1 h 15, chauffeurs pour vos invités, une seule facture pour la société.' }
        ],
        info: [['Situation', 'Paris 7e, quai Branly, face à la tour Eiffel'], ['Accès', 'Dépose au pied de l’immeuble, ascenseur jusqu’au dernier étage'],
          ['Horaires', 'Déjeuner 12 h – 14 h, dîner 19 h 30 – 22 h 30, fermé le dimanche'], ['Tenue', 'Élégante'], ['Langues', 'Français, anglais']],
        // Réservation en ligne (mêmes règles que le serveur : PartnerVenues).
        book: { venue: 'table', closed: [0], max: 10, services: { dejeuner: ['Déjeuner', '12:00', '13:30'], diner: ['Dîner', '19:30', '22:00'] },
          formulas: { table: 'Table seule', vue: 'Dîner avec vue', mariage: 'Demande en mariage', affaires: 'Déjeuner d’affaires' } }
      } },
    { id: 'hotel', lat: 48.872, lng: 2.31, dest: 'fr', ex: true, cat: 'Hôtel', name: 'Hôtel des Lumières', place: 'Paris 8e · hôtel particulier', img: '',
      gift: 'Accueil personnalisé et surclassement selon disponibilité.', how: 'Votre chauffeur vous dépose, la réception vous attend par votre nom.' },
    { id: 'champagne', lat: 49.04, lng: 3.96, dest: 'fr', ex: true, cat: 'Expérience', name: 'Maison Saint-Aubin', place: 'Épernay · Champagne', img: 'champagne.jpg',
      gift: 'Visite privée des caves et dégustation de trois cuvées.', how: 'Journée avec chauffeur au départ de Paris.' },
    { id: 'chateau', lat: 47.6, lng: 1.5, dest: 'fr', ex: true, cat: 'Escapade', name: 'Château de Valmont', place: 'Val de Loire', img: 'chateau.jpg',
      gift: 'Ouverture privée des jardins en fin de journée.', how: 'Journée ou week-end, transport et réservation par la Maison.' },
    { id: 'spa', lat: 48.85, lng: 2.33, dest: 'fr', ex: true, cat: 'Bien-être', name: 'Spa Rive Gauche', place: 'Paris 6e', img: '',
      gift: 'Un soin de 30 minutes offert pour tout soin réservé.', how: 'Votre chauffeur vous attend à la sortie.' },
    { id: 'br-pousada', lat: -2.8, lng: -40.51, dest: 'br', ex: true, cat: 'Séjour', name: 'Pousada Sol Poente', place: 'Jericoacoara · Ceará', img: 'bresil-pousada.jpg',
      gift: 'Surclassement selon disponibilité et cocktail au coucher du soleil.', how: 'Voyage sur mesure : vols, transferts et séjour organisés par la Maison.' },
    { id: 'br-lagunes', lat: -2.5, lng: -43.1, dest: 'br', ex: true, cat: 'Expédition', name: 'Lagunes des Lençóis', place: 'Maranhão · parc national', img: 'bresil-lagunes.jpg',
      gift: 'Guide privé francophone et baignade dans les lagunes à l’écart des groupes.', how: 'Excursion de deux jours, au départ de votre hôtel.' },
    { id: 'br-dunes', lat: -3.62, lng: -38.73, dest: 'br', ex: true, cat: 'Expérience', name: 'Dunes de Cumbuco', place: 'Fortaleza · Ceará', img: 'bresil-dunes.jpg',
      gift: 'Sortie privée en buggy avec chauffeur, au coucher du soleil.', how: 'Une demi-journée, prise en charge à votre hôtel.' },
    { id: 'br-plage', lat: -3.75, lng: -38.45, dest: 'br', ex: true, cat: 'Table', name: 'Barraca do Mar', place: 'Praia do Futuro · Fortaleza', img: 'bresil-plage.jpg',
      gift: 'Table en front de mer réservée et noix de coco fraîche offerte.', how: 'Réservation par la Maison, transfert compris.' },
    { id: 'an-diamant', lat: 14.47, lng: -61.03, dest: 'an', ex: true, cat: 'Villa', name: 'Villa du Diamant', place: 'Le Diamant · Martinique', img: 'antilles-diamant.jpg',
      gift: 'Accueil privé à la villa et bouteille de rhum vieux à l’arrivée.', how: 'Voyage sur mesure : vols, transferts et villa organisés par la Maison.' },
    { id: 'an-table', lat: 16.22, lng: -61.39, dest: 'an', ex: true, cat: 'Table', name: 'Table Créole', place: 'Sainte-Anne · Guadeloupe', img: '',
      gift: 'Dégustation de punchs maison offerte avant le dîner.', how: 'Réservation par la Maison, chauffeur aller-retour.' },
    { id: 'gy-fleuve', lat: 4.55, lng: -52.2, dest: 'gy', ex: true, cat: 'Expédition', name: 'Lodge du Fleuve', place: 'Marais de Kaw · Guyane', img: 'guyane-fleuve.jpg',
      gift: 'Nuit en carbet et sortie en pirogue au crépuscule avec un guide.', how: 'Escapade de deux jours au départ de Cayenne.' },
    { id: 'gy-spatial', lat: 5.16, lng: -52.65, dest: 'gy', ex: true, cat: 'Visite', name: 'Centre spatial et îles du Salut', place: 'Kourou · Guyane', img: '',
      gift: 'Visite guidée en petit groupe et traversée privée vers les îles.', how: 'Journée avec chauffeur au départ de Cayenne.' }
  ];

  /* Adresses selon le séjour du client (voyage déclaré ou demande sur mesure) ou, s'il le demande, selon l'endroit où il se trouve.
     La position n'est jamais envoyée ni enregistrée : elle sert seulement, dans le téléphone, à choisir la destination. */
  var DEST_WORDS = {
    br: ['brésil', 'bresil', 'brazil', 'fortaleza', 'jericoacoara', 'jeri', 'cumbuco', 'ceará', 'ceara', 'lençóis', 'lencois', 'maranhão', 'maranhao', 'rio', 'salvador', 'bahia', 'são paulo', 'sao paulo', 'belém', 'belem', 'natal', 'recife'],
    an: ['antilles', 'martinique', 'guadeloupe', 'diamant', 'sainte-anne', 'fort-de-france', 'pointe-à-pitre', 'pointe-a-pitre', 'saint-barth', 'saint-martin', 'marie-galante', 'caraïbes', 'caraibes'],
    gy: ['guyane', 'cayenne', 'kourou', 'saint-laurent', 'maroni', 'kaw', 'îles du salut', 'iles du salut'],
    fr: ['paris', 'france', 'champagne', 'épernay', 'epernay', 'reims', 'loire', 'versailles', 'giverny', 'normandie', 'deauville', 'bordeaux', 'lyon', 'provence', 'nice', 'cannes', 'côte d', 'cote d']
  };
  var DEST_CENTER = { fr: [48.86, 2.35], br: [-3.73, -38.52], an: [15.3, -61.2], gy: [4.92, -52.33] };
  function destOf(text) {
    var t = String(text || '').toLowerCase();
    if (!t) return '';
    for (var k in DEST_WORDS) { if (DEST_WORDS[k].some(function (w) { return t.indexOf(w) >= 0; })) return k; }
    return '';
  }
  function km(a, b, c, d) { var r = Math.PI / 180, x = Math.sin((c - a) * r / 2), y = Math.sin((d - b) * r / 2); return 12742 * Math.asin(Math.sqrt(x * x + Math.cos(a * r) * Math.cos(c * r) * y * y)); }
  /* Destination suggérée et la raison affichée : séjour à venir d'abord, puis demande sur mesure, puis position. */
  function adrContext() {
    var tl = typeof myTrips === 'function' ? myTrips() : [];
    for (var i = 0; i < tl.length; i++) { var d = destOf(tl[i].place); if (d) return { dest: d, why: 'Pour votre séjour à ' + tl[i].place + (tl[i].from ? ' · ' + fmtDay(tl[i].from) : '') }; }
    var pr = projects().filter(function (p) { return p.upcoming !== false; });
    for (var j = 0; j < pr.length; j++) { var d2 = destOf([pr[j].destination, pr[j].origin, pr[j].title].join(' ')); if (d2) return { dest: d2, why: 'Pour votre projet de voyage' + (pr[j].destination ? ' · ' + pr[j].destination : '') }; }
    return geoCtx();
  }
  function geoCtx() {
    if (!S.geo) return null;
    var best = '', bd = 1e9;
    Object.keys(DEST_CENTER).forEach(function (k) { var x = km(S.geo.lat, S.geo.lng, DEST_CENTER[k][0], DEST_CENTER[k][1]); if (x < bd) { bd = x; best = k; } });
    return bd < 1500 ? { dest: best, why: 'Près de vous', near: true } : null;
  }
  function askGeo(auto) {
    if (!navigator.geolocation || S.geoAsking) return;
    S.geoAsking = true; if (!auto) { S.geoMsg = 'Recherche de votre position…'; render(); }
    navigator.geolocation.getCurrentPosition(function (pos) {
      S.geoAsking = false; S.geoMsg = '';
      // Position arrondie (environ 10 km), gardée en mémoire le temps de la visite.
      S.geo = { lat: Math.round(pos.coords.latitude * 10) / 10, lng: Math.round(pos.coords.longitude * 10) / 10 };
      var c = auto ? adrContext() : geoCtx(); S.adrDest = c ? c.dest : '';
      if (!auto) { S.adrManual = true; S.adrNear = !!c; } // la position demandée l'emporte sur le séjour
      if (!c && !auto) S.geoMsg = 'Pas encore d’adresse de la Maison près de vous : voici toute la sélection.';
      render();
    }, function () { S.geoAsking = false; S.geoMsg = auto ? '' : 'Position non disponible. Choisissez une destination.'; render(); }, { enableHighAccuracy: false, timeout: 8000, maximumAge: 3600000 });
  }
  function adrImg(a) {
    if (a.img && BASE) return '<img src="' + esc(BASE + 'img/adresses/' + a.img) + '" alt="" loading="lazy">';
    return '<span class="es-adr-mono">' + esc(a.name.replace(/^(Le |La |Les |Hôtel des |Spa |Maison |Château de |Table |Centre spatial et )/, '').charAt(0).toUpperCase()) + '</span>';
  }
  function adrCard(a, demo) {
    var open = a.fiche && !demo ? ' data-adr="' + esc(a.id) + '" role="button" tabindex="0" aria-label="Découvrir ' + esc(a.name) + '" style="cursor:pointer"' : '';
    return '<div class="es-adr">' + '<div class="es-adr-img"' + open + '>' + adrImg(a) + (a.ex ? '<span class="es-adr-ex">Exemple</span>' : '') + '</div>' +
      '<div class="es-adr-b"><span class="es-adr-cat">' + esc(a.cat) + '</span><span class="es-adr-n">' + esc(a.name) + '</span><span class="es-meta">' + esc(a.place) + '</span>' +
      '<span class="es-adr-gift"><b>✦ Votre attention</b>' + esc(a.gift) + '</span><span class="es-meta" style="font-size:12px">' + esc(a.how) + '</span>' +
      (demo ? '' : a.fiche ? '<button type="button" class="es-link" data-adr="' + esc(a.id) + '" style="color:var(--gold-t);font-size:13px;align-self:flex-start">Découvrir l’adresse ›</button>' : '<a class="es-link" style="color:var(--gold-t);font-size:13px" target="_blank" rel="noopener" href="' + wa('Bonjour, je souhaite profiter de l’adresse « ' + a.name + ' »' + (a.ex ? ' (exemple vu dans mon espace)' : '') + '. Pouvez-vous m’en dire plus ?') + '">Demander à la Maison ›</a>') +
      '</div></div>';
  }
  /* ---------- Destinations et expériences : À voir · À vivre · Agenda, contenu tenu par la Maison dans la console ---------- */
  var DFAM = { france: 'Paris et France', europe: 'Europe', bresil: 'Brésil', guyane: 'Guyane', antilles: 'Antilles' };
  var DKIND = { voir: 'À voir', vivre: 'À vivre', agenda: 'Agenda' };
  function dests() { return (S.me && S.me.destinations) || []; }
  function destOf(id) { return dests().filter(function (d) { return d.id === id; })[0] || null; }
  function dselKey() { var c = (S.me && S.me.contact) || {}; return 'fcp_envies_' + (c.id || c.email || 'moi'); }
  function dsel() { if (!S.dsel) { try { S.dsel = JSON.parse(localStorage.getItem(dselKey()) || '{}') || {}; } catch (e) { S.dsel = {}; } } return S.dsel; }
  function dselSave() { try { localStorage.setItem(dselKey(), JSON.stringify(S.dsel || {})); } catch (e) {} }
  function dimg(d, h) { return d.img ? '<div class="es-dimg" style="height:' + h + 'px;background-image:url(' + esc(d.img) + ')"></div>' : '<div class="es-dimg es-dimg0" style="height:' + h + 'px"><span>' + esc(d.name) + '</span></div>'; }
  function dcard(d, wide) {
    var n = (dsel()[d.id] || []).length;
    return '<button type="button" class="es-dcard' + (wide ? ' w' : '') + '" data-dest="' + esc(d.id) + '">' + dimg(d, wide ? 120 : 96) +
      '<span class="es-dcb">' + (n ? '<span class="es-dtag">' + n + ' envie' + (n > 1 ? 's' : '') + '</span>' : '') + '<span class="es-serif" style="font-size:19px;line-height:1.1">' + esc(d.name) + '</span><span class="es-meta" style="font-size:11.5px">' + esc(d.sub || '') + '</span></span></button>';
  }
  function inspiRail() {
    var L = dests(); if (!L.length) return '';
    var withSel = L.filter(function (d) { return (dsel()[d.id] || []).length; }), rest = L.filter(function (d) { return !(dsel()[d.id] || []).length; });
    return '<div style="display:flex;flex-direction:column;gap:10px"><div class="es-row" style="align-items:baseline"><span class="es-k8">Inspirations</span><button type="button" class="es-link" data-sec="dest" style="font-size:12px">Toutes les destinations ›</button></div>' +
      '<div class="es-drail">' + withSel.concat(rest).slice(0, 8).map(function (d) { return dcard(d, false); }).join('') + '</div></div>';
  }
  function secDest() {
    var L = dests(), h = '<div class="es-pg"><button type="button" class="es-back" data-sec="home">‹ Mon voyage</button><span class="es-k8" style="margin:0">Destinations et expériences</span><h1 style="margin:4px 0 4px">Où allons-nous ?</h1><p class="es-note" style="margin:0 0 16px">Choisissez ce qui vous fait envie : la Maison compose le reste, chauffeur compris.</p>';
    if (!L.length) return h + '<p class="es-note">Les destinations arrivent bientôt.</p></div>';
    Object.keys(DFAM).forEach(function (f) {
      var g = L.filter(function (d) { return d.fam === f; }); if (!g.length) return;
      h += '<span class="es-k8" style="margin:6px 0 8px">' + DFAM[f] + '</span><div class="es-dgrid">' + g.map(function (d) { return dcard(d, false); }).join('') + '</div>';
    });
    return h + '</div>';
  }
  function secDestD() {
    var d = destOf(S.destId); if (!d) { S.sec = 'dest'; return secDest(); }
    var tab = S.destTab || 'voir', mine = dsel()[d.id] || [];
    var kinds = ['voir', 'vivre', 'agenda'].filter(function (k) { return d.items.some(function (x) { return x.k === k; }); });
    if (kinds.indexOf(tab) < 0) tab = kinds[0] || 'voir';
    var items = d.items.filter(function (x) { return x.k === tab; });
    var h = '<div class="es-dhero">' + dimg(d, 260) + '<button type="button" class="es-dback" data-sec="dest">‹ Destinations</button><div class="es-dht"><span class="es-k" style="color:#C6A15B">' + esc(DFAM[d.fam] || '') + '</span><h1>' + esc(d.name) + '</h1><span>' + esc(d.sub || '') + '</span></div></div>' +
      '<div class="es-pg" style="padding-top:14px"><div class="es-dtabs" role="tablist">' + kinds.map(function (k) { return '<button type="button" role="tab" data-act="dtab" data-v="' + k + '" aria-selected="' + (k === tab) + '">' + DKIND[k] + '</button>'; }).join('') + '</div>' +
      '<p class="es-note" style="margin:12px 0 10px;font-size:13px">' + (tab === 'voir' ? 'Les incontournables. Ajoutez ce qui vous plaît : la Maison prévoit le trajet, les billets et le meilleur moment.' : tab === 'vivre' ? 'Ce que la Maison organise pour vous, sur demande.' : 'Les rendez-vous de la destination, tenus à jour par la Maison.') + '</p>' +
      '<div class="es-dlist">' + items.map(function (x) {
        var on = mine.indexOf(x.id) >= 0;
        return '<div class="es-ditem' + (on ? ' on' : '') + '">' + (x.k === 'agenda' && x.w ? '<span class="es-dwhen">' + esc(x.w) + '</span>' : '') +
          '<span class="es-dtx"><span class="es-serif" style="font-size:19px;line-height:1.15">' + esc(x.t) + '</span>' + (x.d ? '<span class="es-meta" style="font-size:12.5px">' + esc(x.d) + '</span>' : '') + (x.k !== 'agenda' && x.w ? '<span class="es-meta" style="font-size:12px;color:var(--gold-t)">' + esc(x.w) + '</span>' : '') + '</span>' +
          '<button type="button" class="es-dplus" data-act="dpick" data-v="' + esc(x.id) + '" aria-pressed="' + on + '" aria-label="' + (on ? 'Retirer de ma sélection' : 'Ajouter à ma sélection') + '">' + (on ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>' : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>') + '</button></div>';
      }).join('') + '</div></div>';
    if (mine.length) h += '<div class="es-dbar"><span><span class="es-k" style="color:#C6A15B">Ma sélection</span><span>' + mine.length + ' envie' + (mine.length > 1 ? 's' : '') + ' · ' + esc(d.name) + '</span></span><button type="button" data-act="dsend">Confier à la Maison</button></div>';
    return h;
  }
  function destSend() {
    var d = destOf(S.destId); if (!d) return;
    var mine = dsel()[d.id] || [], lines = d.items.filter(function (x) { return mine.indexOf(x.id) >= 0; }).map(function (x) { return '· ' + DKIND[x.k] + ' : ' + x.t + (x.w ? ' (' + x.w + ')' : ''); });
    vcProject({ kind: 'voyage', destination: d.name, date_start: '', date_end: '', travellers: '2', wishes: 'Mes envies pour ' + d.name + ' :\n' + lines.join('\n') }, 'Votre sélection pour ' + d.name + ' est prête : indiquez vos dates, puis envoyez-la à la Maison.');
  }
  /* Les adresses de la Maison restent masquées tant qu'il n'y a pas de partenaires, sauf sur un compte de démonstration
     (réglage serveur : features.addresses). */
  function adrOn() { return !!(S.me && S.me.features && S.me.features.addresses); }
  function adressesBlock() {
    // Première visite de l'accueil : destination choisie d'après le séjour ou, si le client l'a autorisé, sa position.
    // Tant que le client n'a pas choisi lui-même, la destination suit son séjour (les préférences arrivent après le premier affichage).
    if (!S.adrManual) {
      var c0 = adrContext(); S.adrDest = c0 ? c0.dest : '';
      if (!c0 && S.prefs && S.prefs.here === 'on' && !S.geo && !S.geoTried) { S.geoTried = true; askGeo(true); }
    }
    var ctx = S.adrManual ? (S.adrNear ? geoCtx() : null) : adrContext(), list = ADDR.filter(function (a) { return !S.adrDest || a.dest === S.adrDest; });
    if (S.geo && ctx && ctx.near && S.adrDest === ctx.dest) list = list.slice().sort(function (a, b) { return km(S.geo.lat, S.geo.lng, a.lat, a.lng) - km(S.geo.lat, S.geo.lng, b.lat, b.lng); });
    var why = ctx && ctx.dest === S.adrDest ? ctx.why : '';
    return '<div style="display:flex;flex-direction:column;gap:10px"><div class="es-row" style="margin:0 8px"><span class="es-k8" style="margin:0">Les adresses de la Maison</span>' +
      '<button type="button" class="es-link" data-sec="pdemo" style="font-size:12px;color:var(--gold-t)">Vous êtes un établissement ? ›</button></div>' +
      '<p class="es-note" style="margin:0 8px;font-size:12px">Des lieux choisis par la Maison, avec une attention réservée à ses clients. Aperçu de présentation : nos premières adresses partenaires arrivent.</p>' +
      '<div class="es-adr-dest" role="group" aria-label="Destinations">' + (navigator.geolocation ? '<button type="button" data-act="adrgeo" aria-pressed="' + !!(ctx && ctx.near && S.adrDest === ctx.dest) + '">⌖ Autour de moi</button>' : '') + ADDR_DEST.map(function (d) { return '<button type="button" data-act="adrdest" data-v="' + d[0] + '" aria-pressed="' + ((S.adrDest || '') === d[0]) + '">' + esc(d[1]) + '</button>'; }).join('') + '</div>' +
      (why || S.geoMsg ? '<p class="es-note" role="status" style="margin:0 8px;font-size:12px;color:var(--gold-t)">' + esc(S.geoMsg || why) + '</p>' : '') +
      '<div class="es-adrs">' + list.map(function (a) { return adrCard(a, false); }).join('') + '</div></div>';
  }
  /* Réservation d'une table chez une adresse partenaire : formulaire guidé, puis envoi à la Maison et au partenaire. */
  var TB_DAYS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
  function tbOpen(a, formula, fromTrip) {
    var B = a.fiche.book, t = fromTrip ? myTrips()[0] : null, svc = formula === 'affaires' ? 'dejeuner' : 'diner';
    var pl = places()[0];
    S.tb = { venue: B.venue, formula: formula || 'table', date: '', minDate: t && t.from > todayIso() ? t.from : todayIso(), service: svc, time: '', adults: 2, kids: [], highchair: false,
      occasion: formula === 'mariage' ? 'mariage' : formula === 'affaires' ? 'affaires' : '', window: true, allergies: '', notes: '',
      chauffeur: true, pickup: (pl && pl.address) || '', back: true, phone: '', err: {}, busy: false, done: null, trip: t ? t.place : '' };
    S.sec = 'adr'; render(); window.scrollTo(0, 0);
  }
  function adrTo(a) { return a.to || ('à ' + a.name); }
  function todayIso() { var d = new Date(); return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function tbSlots(B, svc) {
    var s = B.services[svc]; if (!s) return [];
    var out = [], h = +s[1].slice(0, 2) * 60 + +s[1].slice(3), e = +s[2].slice(0, 2) * 60 + +s[2].slice(3);
    for (; h <= e; h += 15) out.push(('0' + Math.floor(h / 60)).slice(-2) + ':' + ('0' + h % 60).slice(-2));
    return out;
  }
  function tbClosed(B, iso) { if (!iso) return false; var d = new Date(iso + 'T12:00:00'); return B.closed.indexOf(d.getDay()) >= 0; }
  function tbQuickDays(B, min) {
    var out = [], d = new Date(min + 'T12:00:00');
    for (var i = 0; out.length < 5 && i < 14; i++) {
      var iso = d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
      if (B.closed.indexOf(d.getDay()) < 0) out.push([iso, (iso === todayIso() ? 'Aujourd’hui' : TB_DAYS[d.getDay()] + ' ' + d.getDate())]);
      d.setDate(d.getDate() + 1);
    }
    return out;
  }
  function tbForm(a) {
    var T = S.tb, B = a.fiche.book, E = T.err || {}, err = function (k) { return E[k] ? '<p class="es-err" role="alert" style="margin:4px 0 0">' + esc(E[k]) + '</p>' : ''; };
    var chip = function (attr, val, cur, label) { return '<button type="button" class="es-chip" data-' + attr + '="' + esc(val) + '" aria-pressed="' + (cur === val) + '">' + esc(label) + '</button>'; };
    var step = function (k, n, min, max) { return '<span class="es-step"><button type="button" data-tbstep="' + k + '|-1" aria-label="Moins"' + (n <= min ? ' disabled' : '') + '>−</button><b>' + n + '</b><button type="button" data-tbstep="' + k + '|1" aria-label="Plus"' + (n >= max ? ' disabled' : '') + '>+</button></span>'; };
    if (T.done) {
      return '<div class="es-pg" style="display:flex;flex-direction:column;gap:16px;text-align:center;align-items:center;padding-top:40px">' +
        '<span style="width:56px;height:56px;border-radius:50%;border:1px solid #C6A15B;display:flex;align-items:center;justify-content:center;color:#C6A15B;font-size:26px">✓</span>' +
        '<h1 style="margin:0">Votre demande est envoyée</h1><p class="es-note" style="margin:0">À la Maison et ' + esc(adrTo(a)) + ' · référence ' + esc(T.done.reference) + '</p>' +
        '<div class="es-card" style="text-align:left;width:100%;gap:6px">' + (T.done.summary || []).map(function (l) { return '<span style="font-size:14px">' + esc(l) + '</span>'; }).join('') + '</div>' +
        '<p style="margin:0;font-size:15px;line-height:1.55">La Maison vérifie la table avec l’établissement et vous confirme l’heure par WhatsApp' + (T.chauffeur ? ', avec votre chauffeur' : '') + '.</p>' +
        '<button type="button" class="es-btn ghost" data-act="tbclose">Retour à la fiche</button></div>';
    }
    var guests = T.adults + T.kids.length, slots = tbSlots(B, T.service), closed = tbClosed(B, T.date);
    var h = '<div class="es-pg es-tb">' + '<button type="button" class="es-back" data-act="tbclose">‹ ' + esc(a.name) + '</button>' +
      '<h1 style="margin:6px 0 2px">Réserver une table</h1><p class="es-note" style="margin:0 0 6px">' + esc(a.name) + ' · ' + esc(a.place) + (T.trip ? ' · pendant votre séjour à ' + esc(T.trip) : '') + '</p>';
    h += '<div class="es-tbs"><span class="es-k8">La formule</span><div class="es-chips">' + Object.keys(B.formulas).map(function (k) { return chip('tbformula', k, T.formula, B.formulas[k]); }).join('') + '</div></div>';
    h += '<div class="es-tbs"><span class="es-k8">Le jour</span><div class="es-chips">' + tbQuickDays(B, T.minDate).map(function (d) { return chip('tbdate', d[0], T.date, d[1]); }).join('') + '</div>' +
      '<label class="es-tbl">Ou une autre date<input type="date" data-tbin="date" min="' + T.minDate + '" value="' + esc(T.date) + '"></label>' +
      (closed ? '<p class="es-err" role="alert" style="margin:4px 0 0">' + esc(a.name) + ' est fermé ce jour-là. Choisissez un autre jour.</p>' : '') + err('date') + '</div>';
    h += '<div class="es-tbs"><span class="es-k8">Le service et l’heure</span><div class="es-seg" role="group" style="margin:0">' + Object.keys(B.services).map(function (k) { return '<button type="button" data-tbsvc="' + k + '" aria-pressed="' + (T.service === k) + '">' + esc(B.services[k][0]) + '</button>'; }).join('') + '</div>' +
      '<div class="es-chips es-times">' + slots.map(function (s) { return chip('tbtime', s, T.time, s.replace(':', ' h ')); }).join('') + '</div>' + err('service') + err('time') + '</div>';
    h += '<div class="es-tbs"><span class="es-k8">Les convives</span><div class="es-list">' +
      '<div class="es-li"><span>Adultes</span>' + step('adults', T.adults, 1, B.max) + '</div>' +
      '<div class="es-li"><span style="display:flex;flex-direction:column"><span>Enfants</span><span class="es-meta" style="font-size:12px">Moins de 18 ans</span></span>' + step('kids', T.kids.length, 0, Math.min(8, B.max - T.adults)) + '</div>' +
      T.kids.map(function (age, i) { return '<div class="es-li"><span class="es-meta">Âge de l’enfant ' + (i + 1) + '</span><select data-tbage="' + i + '">' + ['<option value="">Âge…</option>'].concat(Array.apply(null, Array(18)).map(function (_, n) { return '<option value="' + n + '"' + (age === n ? ' selected' : '') + '>' + (n === 0 ? 'Moins d’un an' : n + ' an' + (n > 1 ? 's' : '')) + '</option>'; })).join('') + '</select></div>'; }).join('') +
      (T.kids.some(function (x) { return x !== null && x < 4; }) ? '<label class="es-li" style="cursor:pointer"><span>Chaise haute</span><input type="checkbox" data-tbck="highchair"' + (T.highchair ? ' checked' : '') + '></label>' : '') +
      '</div>' + (guests >= B.max ? '<p class="es-note" style="margin:4px 0 0;font-size:12px">Au-delà de ' + B.max + ' personnes, la Maison organise un salon privé : écrivez-nous.</p>' : '') + err('adults') + err('children') + '</div>';
    h += '<div class="es-tbs"><span class="es-k8">L’occasion</span><div class="es-chips">' + [['', 'Aucune'], ['anniversaire', 'Anniversaire'], ['mariage', 'Demande en mariage'], ['affaires', 'Affaires'], ['fete', 'Autre célébration']].map(function (o) { return chip('tbocc', o[0], T.occasion, o[1]); }).join('') + '</div>' +
      '<label class="es-li" style="cursor:pointer;margin-top:8px;border:0;padding:0 8px"><span>Près des fenêtres, si possible</span><input type="checkbox" data-tbck="window"' + (T.window ? ' checked' : '') + '></label>' +
      '<label class="es-tbl">Allergies ou régimes (facultatif)<input data-tbin="allergies" maxlength="300" value="' + esc(T.allergies) + '" placeholder="Ex. sans gluten, allergie aux fruits à coque"></label>' +
      '<label class="es-tbl">Une précision pour la Maison (facultatif)<textarea data-tbin="notes" maxlength="500" rows="2" placeholder="Ex. surprise, fleurs, gâteau d’anniversaire">' + esc(T.notes) + '</textarea></label></div>';
    h += '<div class="es-tbs"><span class="es-k8">Votre chauffeur</span><label class="es-li" style="cursor:pointer"><span style="display:flex;flex-direction:column"><span>Avec un chauffeur de la Maison</span><span class="es-meta" style="font-size:12px">Il vous dépose et vous attend, la soirée sans contrainte</span></span><input type="checkbox" data-tbck="chauffeur"' + (T.chauffeur ? ' checked' : '') + '></label>' +
      (T.chauffeur ? '<label class="es-tbl">Où vous prend-il ?<input data-tbin="pickup" maxlength="160" value="' + esc(T.pickup) + '" placeholder="Adresse, hôtel…" autocomplete="street-address"></label>' + err('pickup') +
        (places().length > 1 ? '<div class="es-chips">' + places().slice(0, 4).map(function (p) { return '<button type="button" class="es-chip" data-tbpick="' + esc(p.address) + '" aria-pressed="' + (T.pickup === p.address) + '">' + esc(p.label || p.address) + '</button>'; }).join('') + '</div>' : '') +
        '<label class="es-li" style="cursor:pointer;border:0;padding:0 8px"><span>Retour compris</span><input type="checkbox" data-tbck="back"' + (T.back ? ' checked' : '') + '></label>' : '') + '</div>';
    if (!(S.me && S.me.contact && S.me.contact.has_phone)) h += '<div class="es-tbs"><label class="es-tbl">Votre téléphone (WhatsApp), pour la confirmation<input data-tbin="phone" type="tel" value="' + esc(T.phone) + '" placeholder="+33 6 …"></label>' + err('phone') + '</div>';
    var d = T.date ? new Date(T.date + 'T12:00:00') : null;
    var sum = [d ? TB_DAYS[d.getDay()] + ' ' + d.getDate() + ' ' + ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][d.getMonth()] : 'Jour à choisir', T.time ? T.time.replace(':', ' h ') : 'heure à choisir',
      T.adults + ' adulte' + (T.adults > 1 ? 's' : '') + (T.kids.length ? ', ' + T.kids.length + ' enfant' + (T.kids.length > 1 ? 's' : '') : ''), B.formulas[T.formula]];
    h += '<div class="es-tbsum"><span class="es-k" style="color:#C6A15B">Votre demande</span><span class="t">' + esc(sum.join(' · ')) + '</span>' + (T.chauffeur ? '<span class="es-meta" style="color:rgba(246,241,231,.75)">Avec chauffeur' + (T.back ? ', aller et retour' : ', aller simple') + '</span>' : '') +
      (E._ ? '<p class="es-err" role="alert" style="margin:0;color:#F3B7AD">' + esc(E._) + '</p>' : '') +
      '<button type="button" class="es-btn" data-act="tbsend" style="background:#C6A15B;border-color:#C6A15B;color:#0B1F3A"' + (T.busy ? ' disabled' : '') + '>' + (T.busy ? 'Envoi…' : 'Envoyer ma demande') + '</button>' +
      '</div><p class="es-note" style="margin:-8px 0 0;font-size:12px">Votre demande est transmise à la Maison et ' + esc(adrTo(a)) + '. L’établissement reçoit votre prénom et l’initiale de votre nom, jamais vos coordonnées : la Maison reste votre interlocutrice.</p></div>';
    return h;
  }
  function tbSend(a) {
    var T = S.tb, B = a.fiche.book, E = {};
    if (!T.date) E.date = 'Choisissez un jour.'; else if (tbClosed(B, T.date)) E.date = a.name + ' est fermé ce jour-là.';
    if (!T.time) E.time = 'Choisissez une heure.';
    if (T.kids.some(function (x) { return x === null; })) E.children = 'Indiquez l’âge de chaque enfant.';
    if (T.chauffeur && T.pickup.trim().length < 4) E.pickup = 'Indiquez l’adresse où votre chauffeur vous prend.';
    T.err = E;
    if (Object.keys(E).length) { render(); var f = document.querySelector('#fcp-espace .es-err'); if (f) f.scrollIntoView({ block: 'center', behavior: 'smooth' }); return; }
    T.busy = true; render();
    api('venue-request', { method: 'POST', body: { venue: T.venue, formula: T.formula, date: T.date, service: T.service, time: T.time, adults: T.adults, children: T.kids, highchair: T.highchair,
      occasion: T.occasion, window: T.window, allergies: T.allergies, notes: T.notes, chauffeur: T.chauffeur, pickup: T.pickup, back: T.back, phone: T.phone, locale: CL.en ? 'en' : 'fr' } }).then(function (j) {
      T.busy = false;
      if (j && j.ok) { T.done = j; render(); window.scrollTo(0, 0); return; }
      T.err = (j && j.errors) || { _: (j && j.message) || 'La demande n’a pas pu partir. Réessayez, ou écrivez-nous sur WhatsApp.' }; render();
    }).catch(function () { T.busy = false; T.err = { _: 'Connexion interrompue. Réessayez.' }; render(); });
  }
  function tbClick(t, a) {
    var T = S.tb; if (!T) return false;
    var d = t.dataset;
    if (d.tbformula) { T.formula = d.tbformula; if (d.tbformula === 'affaires') { T.service = 'dejeuner'; T.occasion = 'affaires'; T.time = ''; } else if (d.tbformula !== 'table') { if (T.service !== 'diner') T.time = ''; T.service = 'diner'; if (d.tbformula === 'mariage') T.occasion = 'mariage'; } }
    else if (d.tbdate) { T.date = d.tbdate; T.err.date = ''; }
    else if (d.tbsvc) { if (T.service !== d.tbsvc) T.time = ''; T.service = d.tbsvc; }
    else if (d.tbtime) { T.time = d.tbtime; T.err.time = ''; }
    else if (d.tbocc !== undefined && t.hasAttribute('data-tbocc')) T.occasion = d.tbocc;
    else if (d.tbpick) T.pickup = d.tbpick;
    else if (d.tbstep) {
      var p = d.tbstep.split('|'), B = a.fiche.book, n = +p[1];
      if (p[0] === 'adults') T.adults = Math.max(1, Math.min(B.max - T.kids.length, T.adults + n));
      else if (n > 0 && T.adults + T.kids.length < B.max) T.kids.push(null); else if (n < 0) T.kids.pop();
    } else return false;
    render(); return true;
  }

  /* Fiche d'une adresse : présentation, attention de la Maison, formules, informations pratiques. */
  function secAdr() {
    var a = ADDR.filter(function (x) { return x.id === S.adrId; })[0];
    if (!a || !a.fiche) { S.sec = 'home'; return ''; }
    if (S.tb && S.tb.venue === (a.fiche.book || {}).venue) return tbForm(a);
    var F = a.fiche, tl = myTrips(), t = tl[0];
    var ask = function (what) { return wa('Bonjour, je souhaite réserver ' + what + ' au ' + a.name + (a.ex ? ' (adresse d’exemple vue dans mon espace)' : '') + '.' + (t ? ' Mon séjour : ' + t.place + ', à partir du ' + fmtDay(t.from) + '.' : '')); };
    var h = '<div class="es-fiche">' +
      '<div class="es-fiche-hero">' + adrImg(a) + '<button type="button" class="es-fiche-back" data-sec="home" aria-label="Retour">‹</button>' + (a.ex ? '<span class="es-adr-ex">Exemple</span>' : '') +
      '<div class="es-fiche-t"><span class="es-adr-cat" style="color:#C6A15B">' + esc(a.cat) + '</span><h1>' + esc(a.name) + '</h1><span>' + esc(a.place) + '</span></div></div>' +
      '<div class="es-pg" style="display:flex;flex-direction:column;gap:22px">' +
      (a.ex ? '<div class="es-demo" style="margin:0">Adresse d’exemple : la fiche type d’un partenaire de la Maison.</div>' : '') +
      '<div class="es-fiche-intro">' + F.intro.map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('') + '</div>' +
      '<div class="es-fiche-gift"><span class="es-k" style="color:#C6A15B">✦ L’attention de la Maison</span><span class="t">' + esc(a.gift) + '</span><span class="es-meta" style="color:rgba(246,241,231,.72)">Réservée aux clients de French Class Prestige.</span></div>' +
      '<div style="display:flex;flex-direction:column;gap:10px"><span class="es-k8" style="margin:0">Les formules de la Maison</span>' + F.offers.map(function (o) {
        return '<div class="es-card" style="gap:6px"><div class="es-row"><span style="font-family:\'Cormorant Garamond\',serif;font-size:22px;line-height:1.15">' + esc(o.t) + '</span><span class="es-meta" style="font-size:12px;white-space:nowrap">' + esc(o.who) + '</span></div>' +
          '<span style="font-size:14px;line-height:1.55">' + esc(o.d) + '</span><div class="es-row" style="margin-top:4px"><span class="es-meta" style="font-size:12px">Sur demande</span>' +
          (F.book ? '<button type="button" class="es-link" style="color:var(--gold-t);font-size:13px" data-act="tbopen" data-v="' + esc(o.k) + '">Choisir cette formule ›</button>' : '<a class="es-link" style="color:var(--gold-t);font-size:13px" target="_blank" rel="noopener" href="' + ask('la formule « ' + o.t + ' »') + '">Choisir cette formule ›</a>') + '</div></div>';
      }).join('') + '</div>' +
      '<div style="display:flex;flex-direction:column;gap:10px"><span class="es-k8" style="margin:0">Informations pratiques</span><div class="es-list">' + F.info.map(function (r) {
        return '<div class="es-li" style="align-items:flex-start;gap:16px"><span class="es-meta" style="flex:0 0 92px">' + esc(r[0]) + '</span><span style="text-align:right">' + esc(r[1]) + '</span></div>';
      }).join('') + '</div></div>' +
      '<div style="display:flex;flex-direction:column;gap:10px">' + (F.book ? '<button type="button" class="es-main-btn" data-act="tbopen" data-v="table">Réserver une table</button>' : '<a class="es-main-btn" target="_blank" rel="noopener" href="' + ask('une table') + '">Réserver avec la Maison</a>') +
      (t ? (F.book ? '<button type="button" class="es-btn ghost" data-act="tbopen" data-v="table" data-trip="1">Ajouter à mon séjour · ' + esc(t.place) + '</button>' : '<a class="es-btn ghost" style="text-align:center" target="_blank" rel="noopener" href="' + wa('Bonjour, je souhaite ajouter ' + a.name + ' à mon séjour : ' + t.place + ', à partir du ' + fmtDay(t.from) + '.') + '">Ajouter à mon séjour · ' + esc(t.place) + '</a>') : '') +
      '<p class="es-note" style="margin:0;font-size:12px;text-align:center">La Maison confirme la table, l’attention et le chauffeur, puis vous envoie le détail.</p></div>' +
      '</div></div>';
    return h;
  }
  /* Espace partenaire · démonstration (données fictives) : ce que verra un hôtel, une table ou une agence partenaire. */
  /* Espace partenaire en démonstration, par secteur d'activité : chaque établissement se projette dans son propre usage.
     Données fictives, aucun envoi réel. */
  var PD = [
    { id: 'hotel', label: 'Hôtel', ico: 'M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16M15 10h4a1 1 0 0 1 1 1v10M3 21h18M8 8h3M8 12h3M8 16h3',
      name: 'Hôtel des Lumières', sub: 'Exemple de l’espace d’un hôtel partenaire de la Maison.',
      kpis: [['12', 'trajets ce mois-ci'], ['9', 'clients accueillis'], ['1', 'relevé mensuel unique']],
      cta: 'Réserver pour un client', ctaNote: 'Votre conciergerie réserve en quelques secondes au nom de votre client : transfert, mise à disposition, excursion.',
      list: 'Les trajets de vos clients', rows: [
        ['Aujourd’hui · 18:30', 'Aéroport CDG T2E → Hôtel des Lumières', 'M. et Mme Laurent · vol AF 023', 'Chauffeur en route', 'n'],
        ['Demain · 09:00', 'Hôtel des Lumières → Gare de Lyon', 'Mme Chen · 3 bagages', 'Confirmée', ''],
        ['Demain · 20:15', 'Hôtel des Lumières → Le Belvédère', 'M. Okafor · aller-retour', 'Confirmée', ''],
        ['Hier · 22:10', 'Opéra Garnier → Hôtel des Lumières', 'Mme Duval', 'Terminée', 'n']],
      note: 'Votre réception suit chaque arrivée en direct : chauffeur en route, sur place, client à bord.', extra: 'hotel',
      gives: [['Vos clients accueillis à votre image', 'Chauffeurs en tenue, accueil nominatif, véhicules haut de gamme.'], ['Un suivi en temps réel', 'Chaque arrivée suivie par votre réception, du vol à la porte.'], ['Une seule facture', 'Un relevé mensuel détaillé par client, sans gestion au quotidien.'], ['Votre établissement présenté', 'Votre attention mise en avant auprès des clients de la Maison.']],
      wa: 'Bonjour, je représente un hôtel et je souhaite devenir partenaire de French Class Prestige.' },
    { id: 'concierge', label: 'Conciergerie', ico: 'M14.5 9.5a4 4 0 1 0-1.4 3L19 18.5V21h-2.5v-2h-2v-2h-2l-1.4-1.4M7.5 9.5h.01',
      name: 'Conciergerie Saint-Germain', sub: 'Exemple de l’espace d’une conciergerie de locations (Airbnb, résidences, appartements).',
      kpis: [['28', 'arrivées ce mois-ci'], ['14', 'logements suivis'], ['4,9', 'note moyenne des voyageurs']],
      cta: 'Prévoir l’arrivée d’un voyageur', ctaNote: 'Un vol, un logement : la Maison accueille votre voyageur et le dépose à la porte, à l’heure de la remise des clés.',
      list: 'Les arrivées de vos voyageurs', rows: [
        ['Aujourd’hui · 14:05', 'Orly → 12 rue de Turenne, Paris 3e', 'M. Weber · 2 voyageurs · clés à 15:00', 'Accueil confirmé', ''],
        ['Aujourd’hui · 21:40', 'Gare du Nord → 8 quai de Béthune, Paris 4e', 'Famille Rossi · 4 voyageurs · boîte à clés', 'Chauffeur en route', 'n'],
        ['Demain · 11:00', '27 avenue Rapp → Aéroport CDG', 'Mme Tanaka · départ', 'Confirmée', ''],
        ['Samedi · 09:30', 'Aéroport CDG → Chalet des Arcs', 'Groupe Lindqvist · 6 voyageurs · Van', 'Confirmée', '']],
      note: 'Vous voyez chaque voyageur arriver : plus d’attente devant la porte, plus d’appels de dernière minute.', extra: 'concierge',
      gives: [['Des arrivées sans accroc', 'Le chauffeur suit le vol et s’adapte au moindre retard.'], ['Une meilleure note', 'Un accueil soigné dès l’aéroport, que vos voyageurs racontent dans leurs avis.'], ['Un service de plus à proposer', 'Transferts, excursions et tables, rémunérés sur commission.'], ['Une seule facture', 'Un relevé mensuel par logement ou par voyageur.']],
      wa: 'Bonjour, je gère une conciergerie de locations et je souhaite devenir partenaire de French Class Prestige.' },
    { id: 'agency', label: 'Agence de voyages', ico: 'M12 3a9 9 0 1 0 0 18a9 9 0 0 0 0-18zM3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9M12 3c-2.5 2.6-3.8 5.6-3.8 9s1.3 6.4 3.8 9',
      name: 'Atelier Voyages Monceau', sub: 'Exemple de l’espace d’une agence de voyages partenaire.',
      kpis: [['6', 'voyages en cours'], ['31', 'prestations ce mois-ci'], ['100 %', 'carnets digitaux livrés']],
      cta: 'Composer un voyage', ctaNote: 'Vous vendez le voyage à vos conditions ; la Maison prend en charge chaque trajet et chaque attention sur place.',
      list: 'Les voyages de vos clients', rows: [
        ['12 – 16 mars', 'Paris · voyage de noces', 'M. et Mme Martin · 9 prestations', 'Carnet envoyé', ''],
        ['20 – 22 mars', 'Paris, Champagne', 'Famille Al-Mansour · 5 voyageurs · Van', 'En préparation', 'n'],
        ['2 – 9 avril', 'Paris, Loire, Normandie', 'Mme Svensson · circuit privé', 'Confirmé', ''],
        ['Hier', 'Versailles en privé', 'M. Kim · journée avec chauffeur', 'Terminé', 'n']],
      note: 'Chaque client reçoit son carnet de voyage digital, jour par jour : horaires, chauffeur, adresses et attentions.', extra: 'agency',
      gives: [['Votre client reste le vôtre', 'Vous vendez et facturez ; la Maison opère sous votre signature.'], ['Le carnet de voyage digital', 'Programme jour par jour, toujours à jour, sur le téléphone de vos clients.'], ['Des prestations sur mesure', 'Transferts, excursions, tables, expériences privées à Paris et au-delà.'], ['Un interlocuteur dédié', 'La Maison répond à votre équipe, jour et nuit.']],
      wa: 'Bonjour, je représente une agence de voyages et je souhaite devenir partenaire de French Class Prestige.' },
    { id: 'event', label: 'Événementiel', ico: 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4M12 12.5l1 2 2.2.3-1.6 1.5.4 2.2-2-1.1-2 1.1.4-2.2-1.6-1.5 2.2-.3z',
      name: 'Maison Arcane Événements', sub: 'Exemple de l’espace d’une agence événementielle.',
      kpis: [['46', 'invités ce soir'], ['8', 'véhicules engagés'], ['3', 'points d’accueil']],
      cta: 'Préparer un plan de transport', ctaNote: 'Délégations, soirées, salons, roadshows : un plan de transport complet, suivi en direct par votre équipe.',
      list: 'Le plan de transport de ce soir', rows: [
        ['18:00 – 19:00', 'Hôtels → Pavillon Ledoyen', '6 berlines · 2 Vans · 46 invités', 'En cours', 'n'],
        ['19:15', 'Arrivée des invités d’honneur', 'Invités d’honneur · accueil protocolaire', 'Sur place', ''],
        ['23:30 – 01:00', 'Pavillon Ledoyen → hôtels', 'Retours à la demande · 8 véhicules', 'Planifié', ''],
        ['Demain · 08:00', 'Hôtels → Paris Expo, Porte de Versailles', 'Navettes délégation · toutes les 20 min', 'Planifié', '']],
      note: 'Votre régie voit chaque véhicule et chaque invité en temps réel, sans un seul appel.', extra: 'event',
      gives: [['Un plan de transport complet', 'Des arrivées aux retours, invité par invité.'], ['Un suivi en direct', 'Chaque véhicule visible par votre régie, minute par minute.'], ['Un accueil protocolaire', 'Panneaux nominatifs, chauffeurs briefés, discrétion absolue.'], ['Une seule facture', 'Un relevé par événement, détaillé par prestation.']],
      wa: 'Bonjour, je représente une agence événementielle et je souhaite devenir partenaire de French Class Prestige.' },
    { id: 'tour', label: 'Tour-opérateur', ico: 'M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2zM9 4v14M15 6v14',
      name: 'Horizons Prestige Tours', sub: 'Exemple de l’espace d’un tour-opérateur.',
      kpis: [['4', 'circuits ce mois-ci'], ['38', 'voyageurs'], ['7', 'excursions privées']],
      cta: 'Programmer un circuit', ctaNote: 'Circuits, excursions, groupes : la Maison assure chaque étape avec chauffeur, à Paris et dans toute la France.',
      list: 'Les circuits de vos voyageurs', rows: [
        ['14 – 15 mars', 'Châteaux de la Loire', 'Groupe Okada · 7 voyageurs · Van', 'Confirmé', ''],
        ['18 mars', 'Plages du Débarquement', 'M. et Mme Harris · guide francophone', 'Confirmé', ''],
        ['22 – 28 mars', 'Paris, Champagne, Bourgogne', '12 voyageurs · 2 Vans', 'En préparation', 'n'],
        ['Hier', 'Giverny et Monet', 'Mme Lopez · demi-journée', 'Terminé', 'n']],
      note: 'Vos voyageurs suivent leur programme et leur chauffeur sur leur téléphone, à chaque étape.', extra: '',
      gives: [['Des circuits clés en main', 'Itinéraires, horaires, chauffeurs et attentions, étape par étape.'], ['Une flotte adaptée', 'Berlines, Vans et autocars, selon la taille du groupe.'], ['Un suivi à chaque étape', 'Vos voyageurs et votre équipe voient le trajet en cours.'], ['Une seule facture', 'Un relevé par circuit ou par mois.']],
      wa: 'Bonjour, je représente un tour-opérateur et je souhaite devenir partenaire de French Class Prestige.' },
    { id: 'table', label: 'Tables et expériences', ico: 'M8 3h8l-1 7a3 3 0 0 1-6 0L8 3zM12 13v8M8 21h8',
      name: 'Le Belvédère', sub: 'Exemple de l’espace d’une table, d’un spa ou d’un domaine présenté aux clients de la Maison.',
      kpis: [['17', 'tables réservées ce mois-ci'], ['31', 'convives'], ['100 %', 'avec chauffeur aller-retour']],
      cta: 'Voir les demandes de table', ctaNote: 'Les clients de la Maison réservent votre table depuis leur espace, chauffeur compris : vous recevez une demande complète.',
      list: 'Les demandes de vos convives', rows: [
        ['Ce soir · 20:00', 'Dîner avec vue · table près des fenêtres', 'M. et Mme Laurent · anniversaire', 'Confirmée', ''],
        ['Demain · 12:30', 'Déjeuner d’affaires', 'M. Okafor · 4 convives', 'À confirmer', 'n'],
        ['Samedi · 19:30', 'Dîner · demande en mariage', 'M. Rossi · 2 convives · discrétion', 'Confirmée', ''],
        ['Hier · 20:15', 'Dîner avec vue', 'Mme Chen · 3 convives', 'Venue', 'n']],
      note: 'Chaque demande arrive complète : date, convives, occasion, allergies, et le chauffeur qui les dépose et les ramène.', extra: 'table',
      gives: [['Votre adresse présentée', 'Vos photos, votre esprit et votre attention, sous les yeux des clients de la Maison.'], ['Des convives choisis', 'Une clientèle internationale exigeante, accueillie avec soin.'], ['Le trajet compris', 'La Maison dépose et ramène vos convives : aucune contrainte de stationnement.'], ['Des demandes complètes', 'Occasion, allergies, préférences : tout est transmis avant leur venue.']],
      wa: 'Bonjour, je représente un établissement (table, spa, domaine) et je souhaite devenir partenaire de French Class Prestige.' }
  ];
  /* Carnet de voyage digital en démonstration (page publique /carnet-exemple/, données fictives), à la marque du partenaire. */
  function carnetCard(vue, brand, title, text) {
    return '<span class="es-k8" style="margin:0 0 8px">' + esc(title) + '</span><div class="es-card" style="gap:8px;background:radial-gradient(120% 90% at 85% 0%,#1d3459 0%,#0B1F3A 60%);color:#F6F1E7;border-color:#C6A15B">' +
      '<span class="es-k" style="color:#C6A15B">' + esc(brand) + ' · Clara et Thomas Whitfield</span><span style="font-family:\'Cormorant Garamond\',serif;font-size:24px;line-height:1.15">Voyage de noces en France · 12 jours</span>' +
      '<span style="font-size:13px;color:rgba(246,241,231,.75)">Paris · Bordeaux · Courchevel · Genève</span>' +
      [['Jour 1', 'Bienvenue à Paris · accueil à la porte de l’avion'], ['Jour 4', 'Cap sur Bordeaux · vol privé depuis Le Bourget'], ['Jour 6', 'Envol vers les Alpes · hélicoptère jusqu’à Courchevel']].map(function (d) { return '<span style="font-size:14px;line-height:1.45"><b style="color:#C6A15B;font-weight:500">' + esc(d[0]) + '</b> · ' + esc(d[1]) + '</span>'; }).join('') +
      '<span style="font-size:13px;line-height:1.5;color:rgba(246,241,231,.82)">' + esc(text) + '</span>' +
      '<a class="es-btn" style="align-self:flex-start;background:#C6A15B;color:#0B1F3A;border-color:#C6A15B" target="_blank" rel="noopener" href="/carnet-exemple/?vue=' + vue + '">Ouvrir le carnet complet</a></div>';
  }
  function pdExtra(k) {
    var li = function (x) { return '<div class="es-li" style="align-items:flex-start"><span style="display:flex;flex-direction:column;gap:2px"><span>' + esc(x[0]) + '</span><span class="es-meta" style="font-size:12px">' + esc(x[1]) + '</span></span></div>'; };
    if (k === 'hotel') return '<span class="es-k8" style="margin:0 0 8px">Votre attention, telle que nos clients la voient</span>' + adrCard(ADDR[1], true);
    if (k === 'table') return '<div class="es-card" style="gap:8px"><span class="es-k">Votre fiche</span><span style="font-size:14px;line-height:1.55">En touchant votre adresse, nos clients découvrent votre fiche. Vous nous confiez :</span><div class="es-list">' +
      [['Vos photos', '3 à 6 images, le lieu et l’ambiance plutôt que la façade'], ['Votre présentation', 'Trois ou quatre lignes sur l’esprit du lieu'], ['L’attention offerte', 'Ce que vous réservez aux clients de la Maison'], ['Les formules', 'Composées avec la Maison : votre lieu, notre chauffeur']].map(li).join('') + '</div>' +
      '<button type="button" class="es-link" data-adr="table" style="align-self:flex-start;color:var(--gold-t)">Voir la fiche modèle : Le Belvédère ›</button></div>';
    if (k === 'concierge') return '<span class="es-k8" style="margin:0 0 8px">Le message reçu par votre voyageur</span><div class="es-card" style="gap:6px;border-left:3px solid var(--gold)"><span class="es-meta" style="font-size:12px">WhatsApp · de la part de Conciergerie Saint-Germain</span>' +
      '<span style="font-size:14px;line-height:1.55">Bonjour M. Weber, bienvenue à Paris. Karim, votre chauffeur, vous attendra à la sortie du vol avec un panneau à votre nom, puis vous conduira au 12 rue de Turenne. Vos clés vous attendent à 15 h. Bon séjour.</span></div>' +
      '<div style="height:18px"></div>' + carnetCard('conciergerie', 'Conciergerie Saint-Germain', 'Le carnet de séjour de vos voyageurs', 'Chaque voyageur reçoit son séjour à votre nom : arrivée, chauffeur, adresses, réservations et remise des clés, sur son téléphone.');
    if (k === 'agency' || k === 'concierge2') return carnetCard('agence', 'Atelier Voyages Monceau', 'Le carnet de voyage de vos clients', 'Vos clients le reçoivent à vos couleurs : programme jour par jour, chauffeurs, réservations et conditions, hôtels. Il se met à jour à chaque changement.');
    if (k === 'event') return '<span class="es-k8" style="margin:0 0 8px">Ce que voit votre régie</span><div class="es-pd-kpis"><div><b>6</b><span>véhicules sur place</span></div><div><b>2</b><span>en approche</span></div><div><b>38/46</b><span>invités arrivés</span></div></div>';
    return '';
  }
  function secPdemo() {
    var P0 = PD.filter(function (x) { return x.id === S.pdSec; })[0] || PD[0];
    var h = '<div class="es-pg">' + (PREVIEW && S.view !== 'dash' ? '<a class="es-back" href="/partenaires/">‹ Partenaires</a>' : '<button type="button" class="es-back" data-sec="home">‹ Mon voyage</button>') +
      '<div class="es-demo">Démonstration · toutes les données de cet écran sont fictives</div>' +
      '<span class="es-k8" style="margin:0">Espace partenaire</span><p class="es-note" style="margin:4px 0 10px">Choisissez votre activité : voici comment votre établissement travaillerait avec la Maison.</p>' +
      '<div class="es-pd-secs" role="tablist" aria-label="Secteur d’activité">' + PD.map(function (x) {
        return '<button type="button" role="tab" data-act="pdsec" data-v="' + x.id + '" aria-selected="' + (x.id === P0.id) + '"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + x.ico + '"></path></svg><span>' + esc(x.label) + '</span></button>';
      }).join('') + '</div>' +
      '<h1 style="margin:14px 0 2px">' + esc(P0.name) + '</h1><p class="es-note" style="margin:0 0 14px">' + esc(P0.sub) + '</p>' +
      '<div class="es-pd-kpis">' + P0.kpis.map(function (k) { return '<div><b>' + esc(k[0]) + '</b><span>' + esc(k[1]) + '</span></div>'; }).join('') + '</div>' +
      '<button type="button" class="es-main-btn" data-act="pdemo-book">' + esc(P0.cta) + '</button>' +
      '<p class="es-note" style="margin:6px 0 18px;font-size:12px">' + esc(P0.ctaNote) + '</p>' +
      '<span class="es-k8" style="margin:0 0 8px">' + esc(P0.list) + '</span><div class="es-list" style="margin-bottom:18px">' + P0.rows.map(function (r) {
        return '<div class="es-li" style="align-items:flex-start"><span style="display:flex;flex-direction:column;gap:2px"><span class="es-meta" style="font-size:12px">' + esc(r[0]) + '</span><span>' + esc(r[1]) + '</span><span class="es-meta" style="font-size:12px">' + esc(r[2]) + '</span></span><span class="es-chipst' + (r[4] ? ' ' + r[4] : '') + '">' + esc(r[3]) + '</span></div>';
      }).join('') + '</div>' +
      '<p class="es-note" style="margin:-8px 0 18px;font-size:12px">' + esc(P0.note) + '</p>' + pdExtra(P0.extra) +
      '<span class="es-k8" style="margin:18px 0 8px">Ce que la Maison vous apporte</span><div class="es-list">' + P0.gives.map(function (x) { return '<div class="es-li" style="align-items:flex-start"><span style="display:flex;flex-direction:column;gap:2px"><span>' + esc(x[0]) + '</span><span class="es-meta" style="font-size:12px">' + esc(x[1]) + '</span></span></div>'; }).join('') + '</div>' +
      '<div class="es-card" style="margin-top:18px;background:var(--navy,#0B1F3A);color:#F6F1E7;border-color:#C6A15B"><span class="es-k" style="color:#C6A15B">Devenir partenaire</span>' +
      '<span style="font-family:\'Cormorant Garamond\',serif;font-size:24px;line-height:1.15">Travaillons ensemble, à votre image.</span>' +
      '<span style="font-size:14px;line-height:1.55;color:rgba(246,241,231,.82)">Nous échangeons sur votre activité et vos clients, puis nous composons ensemble la meilleure façon de travailler : accueil, attentions, facturation.</span>' +
      '<a class="es-btn" style="align-self:flex-start;background:#C6A15B;color:#0B1F3A;border-color:#C6A15B" target="_blank" rel="noopener" href="' + wa(P0.wa) + '">Échanger avec la Maison</a></div></div>';
    return h;
  }

  function tripRow(t) {
    var past = !t.upcoming || isDone(t.status);
    return '<div class="es-wc"><div class="es-row"><span class="es-meta" style="font-size:12px">' + esc(fmtDate(t.date, t.time)) + '</span><span class="es-chipst' + (past ? ' n' : '') + '">' + esc(t.statusLabel) + '</span></div>' +
      '<span class="t">' + esc(shortRoute(t)) + '</span>' +
      '<span class="es-meta">' + esc([t.reference, t.passengers ? t.passengers + (t.passengers > 1 ? ' passagers' : ' passager') : '', t.flight ? 'Vol ' + t.flight : '', t.traveller ? 'Pour ' + t.traveller : '', t.total || ''].filter(Boolean).join(' · ')) + '</span>' +
      (t.chauffeur && t.upcoming ? '<span class="es-meta">Chauffeur : ' + esc([firstName(t.chauffeur.name), t.chauffeur.vehicle, t.chauffeur.plate].filter(Boolean).join(' · ')) + '</span>' : '') + rideHtml(t.ride) +
      (chatOk(t) ? '<button type="button" class="es-btn ghost es-chatbtn" data-act="chat" data-ref="' + esc(t.reference) + '" style="height:42px">' + (CL.en ? 'Message my chauffeur' : 'Écrire à mon chauffeur') + (t.chatUnread ? '<span class="es-cdot"></span>' : '') + '</button>' : '') +
      (past && canBook() && t.origin && t.destination && t.origin !== 'Mise à disposition' ? '<button type="button" class="es-link" data-again="' + esc(t.reference) + '" style="align-self:flex-start;color:var(--gold-t)">Réserver à nouveau ›</button>' : '') + proposalsHtml(t) + extraHtml(t) + lostHtml(t) + '</div>';
  }
  /* Supplément de mise à disposition (kilomètres ou heures au-delà du forfait), validé par la Maison. */
  function extraHtml(t) {
    var X = t.extra; if (!X) return '';
    return '<div class="es-lost"><span class="es-k">Supplément</span>' + (X.lines || []).map(function (l) { return '<span class="es-meta">' + esc(l) + '</span>'; }).join('') +
      '<span>' + esc(X.label) + ' · ' + X.amount + ' € TTC</span>' +
      (X.state === 'sent' ? '<button type="button" class="es-main-btn" data-act="extrapay" data-ref="' + esc(t.reference) + '">Régler le supplément · ' + X.amount + ' €</button>' : '') + '</div>';
  }
  /* Objet oublié dans le véhicule : signalement, suivi, règlement de la restitution. */
  function lostHtml(t) {
    var L = t.lost;
    if (L) {
      return '<div class="es-lost"><span class="es-k">Objet oublié</span><span>' + esc(L.object) + '</span><span class="es-meta">' + esc(L.label) + '</span>' +
        (L.state === 'found' ? '<button type="button" class="es-main-btn" data-act="lostpay" data-ref="' + esc(t.reference) + '">Régler la restitution · ' + L.price + ' €</button><span class="es-meta" style="font-size:12px">Votre chauffeur vous le rapporte : ' + esc(L.address) + '</span>' : '') + '</div>';
    }
    if (!t.canLost) return '';
    if (S.lostOpen !== t.reference) return '<button type="button" class="es-link" data-act="lostopen" data-ref="' + esc(t.reference) + '" style="align-self:flex-start;color:var(--gold-t)">J’ai oublié un objet ›</button>';
    var F = S.lostF || {};
    return '<div class="es-lost"><span class="es-k">Objet oublié</span>' +
      '<label>Quel objet ?<textarea data-lost="object" maxlength="300" placeholder="Ex. écharpe en cachemire beige, sur la banquette arrière">' + esc(F.object || '') + '</textarea></label>' +
      '<label>Où vous le rapporter ?<input data-lost="address" maxlength="200" value="' + esc(F.address || '') + '" placeholder="Adresse à Paris ou en Île-de-France"></label>' +
      '<label>Quand (facultatif)<input data-lost="when" maxlength="120" value="' + esc(F.when || '') + '" placeholder="Ex. demain après 18 h"></label>' +
      '<p class="es-note" style="margin:0">Votre chauffeur est prévenu tout de suite et vérifie son véhicule. S’il retrouve l’objet, la restitution vous est proposée en ligne (' + (S.lostPrice || 52) + ' € TTC). Rien à payer s’il n’est pas retrouvé.</p>' +
      (S.lostMsg ? '<p class="es-err" role="alert">' + esc(S.lostMsg) + '</p>' : '') +
      '<div class="es-row" style="justify-content:flex-start;gap:10px"><button type="button" class="es-btn" data-act="lostsend" data-ref="' + esc(t.reference) + '">Prévenir mon chauffeur</button><button type="button" class="es-link" data-act="lostclose">Annuler</button></div></div>';
  }
  function secTrips() {
    var a = acc(), list0 = trips();
    var up = list0.filter(function (t) { return t.upcoming; }), past = list0.filter(function (t) { return !t.upcoming; }).sort(function (x, y) { return (y.date || '') < (x.date || '') ? -1 : 1; });
    var list = S.tab === 'up' ? up : past;
    var bookLabel = a.kind === 'partner' ? 'Réserver pour un client' : a.kind === 'company' && a.role !== 'executive' && a.role !== 'traveller' ? 'Réserver pour un collaborateur' : 'Nouvelle réservation';
    var h = '<div class="es-pg"><h1>Réservations</h1><div class="es-seg">' +
      '<button type="button" data-tab="up" aria-pressed="' + (S.tab === 'up') + '">À venir' + (up.length ? ' · ' + up.length : '') + '</button>' +
      '<button type="button" data-tab="past" aria-pressed="' + (S.tab === 'past') + '">Passées' + (past.length ? ' · ' + past.length : '') + '</button></div>';
    if (S.trips === null) h += '<p class="es-note" style="margin:0 8px">Chargement de vos trajets…</p>';
    else if (!list.length) h += '<div class="es-wc es-empty"><span class="t">' + (S.tab === 'up' ? 'Aucun trajet à venir' : 'Aucun trajet passé') + '</span><p class="es-note">' + (S.tab === 'up' ? 'Votre prochaine demande apparaîtra ici, avec son statut.' : 'Vos trajets réalisés s’afficheront ici.') + '</p></div>';
    else h += list.map(tripRow).join('');
    if (S.account === 'perso' && projects().length) h += '<span class="es-k8" style="margin-top:6px">Mes projets sur mesure</span>' + projects().map(projectCard).join('');
    if (booksOn()) h += '<button type="button" class="es-link" data-sec="books" style="align-self:flex-start;color:var(--gold-t);margin:4px 8px">Carnets de voyage de vos clients ›</button>';
    return h + bookBtn('es-main-btn', bookLabel) + '</div>';
  }

  /* Écrire à la Maison : par e-mail ou par WhatsApp, au choix du client. */
  function maisonRows() {
    var u = upcoming()[0], ref = (u && u.reference) || '', en = CL.en;
    var row = function (href, blank, t, sub) { return '<a class="es-th" href="' + esc(href) + '"' + (blank ? ' target="_blank" rel="noopener"' : '') + '><span class="es-av" style="font-size:15px">FCP</span><span class="l"><b>' + t + '</b><small style="overflow-wrap:anywhere">' + sub + '</small></span></a>'; };
    return row(ml(ref), false, en ? 'Write by e-mail' : 'Écrire par e-mail', MAIL) +
      row(wa(), true, en ? 'Write on WhatsApp' : 'Écrire sur WhatsApp', '+33 6 56 89 86 11') +
      '<p class="es-note" style="margin:0 8px">' + (en ? 'A question, a change? Reply within 2 hours, 7 am to 9 pm.' : 'Une question, un changement ? Réponse sous 2 heures, de 7 h à 21 h.') + '</p>';
  }

  function secMsg() {
    var th = upcoming().filter(chatOk);
    var h = '<div class="es-pg"><h1>Messages</h1>';
    th.forEach(function (t) {
      h += '<button type="button" class="es-th" data-act="chat" data-ref="' + esc(t.reference) + '"><span class="es-av">' + drvAv(t) + '</span><span class="l"><b>' + esc(firstName(t.chauffeur.name)) + '</b><small>Votre chauffeur · ' + esc(fmtDate(t.date, t.time)) + '</small><small>' + esc(shortRoute(t)) + '</small></span>' + (t.chatUnread ? '<span class="es-cdot"></span>' : '') + '</button>';
    });
    h += maisonRows();
    h += '<p class="es-note" style="margin:0 8px">' + (th.length ? (CL.en ? 'Write to your chauffeur in your own language: he reads your message translated, and his replies reach you translated. No phone number is shared.' : 'Écrivez à votre chauffeur dans votre langue : il lit votre message traduit, et ses réponses vous arrivent traduites. Aucun numéro n’est échangé.') : (CL.en ? 'Your conversation with your chauffeur opens here as soon as he is assigned to your journey.' : 'La conversation avec votre chauffeur s’ouvre ici dès qu’il est attribué à votre trajet.')) + '</p>';
    return h + '</div>';
  }

  /* Facturation : chaque course terminée a son reçu (HT, TVA 10 %, TTC), envoyé par e-mail automatiquement et gardé ici. */
  function secBill() {
    var list = trips().filter(function (t) { return t.receipt; }).sort(function (a, b) { return (b.date || '') + (b.time || '') < (a.date || '') + (a.time || '') ? -1 : 1; });
    var h = '<div class="es-pg"><h1>Facturation</h1><p class="es-note" style="margin:0 8px">À la fin de chaque course, votre reçu vous est envoyé par e-mail. Il détaille le montant hors taxes, la TVA et le total : il convient à vos notes de frais.</p>';
    if (S.trips === null) h += '<p class="es-note" style="margin:0 8px">Chargement…</p>';
    else if (!list.length) h += '<div class="es-wc es-empty"><span class="t">Aucun reçu pour le moment</span><p class="es-note">Le reçu d’un trajet apparaît ici dès que votre chauffeur l’a terminé.</p></div>';
    else h += '<div class="es-list">' + list.map(function (t) {
      return '<div class="es-li" style="flex-wrap:wrap;gap:6px 12px"><span style="display:flex;flex-direction:column;gap:2px;flex:1;min-width:180px"><span>' + esc(shortRoute(t)) + '</span><small class="es-note" style="font-size:12px">' + esc(fmtDate(t.date, t.time)) + ' · ' + esc(t.reference) + (t.total ? ' · ' + esc(t.total) : '') + (t.co2 && t.co2.final ? ' · ' + esc(t.co2.label) : '') + '</small></span>' +
        '<span style="display:flex;gap:12px;align-items:center"><a class="es-link" style="color:var(--gold-t);text-decoration:underline" href="' + esc(t.receipt) + '" target="_blank" rel="noopener">Voir</a>' +
        '<button type="button" class="es-link" style="color:var(--gold-t);text-decoration:underline" data-act="rcptmail" data-ref="' + esc(t.reference) + '">' + (S.rcptSent === t.reference ? 'Envoyé ✓' : 'Recevoir par e-mail') + '</button></span></div>';
    }).join('') + '</div>';
    var yr = String(new Date().getFullYear()), cy = list.filter(function (t) { return t.co2 && t.co2.final && (t.date || '').slice(0, 4) === yr; });
    if (cy.length) {
      var kg = cy.reduce(function (s, t) { return s + (+t.co2.kg || 0); }, 0), km = cy.reduce(function (s, t) { return s + (+t.co2.km || 0); }, 0);
      h += '<div class="es-li" style="flex-wrap:wrap;gap:6px 12px"><span style="display:flex;flex-direction:column;gap:2px;flex:1;min-width:180px"><span>Émissions de CO₂ en ' + yr + ' : ' + esc(co2Fmt(kg)) + '</span><small class="es-note" style="font-size:12px">' + cy.length + ' trajet' + (cy.length > 1 ? 's' : '') + ' · ' + km + ' km · utile pour votre bilan carbone</small></span>' +
        '<button type="button" class="es-link" style="color:var(--gold-t);text-decoration:underline" data-act="co2csv" data-year="' + yr + '">Télécharger le relevé</button></div>';
    }
    h += '<p class="es-note" style="margin:0 8px;font-size:12px">Besoin d’une facture au nom de votre société ? <a href="' + wa('Bonjour French Class Prestige, je souhaite une facture au nom de ma société.') + '" target="_blank" rel="noopener" style="color:var(--gold-t)">Écrivez à la Maison</a>.</p>';
    return h + '</div>';
  }
  function secProfile() {
    var me = S.me, c = me.contact, a = acc(), P = S.prefs || {}, rows = [];
    if (S.choices) Object.keys(S.choices).forEach(function (k) { var g = S.choices[k]; if (P[k] && g[1][P[k]]) rows.push([g[0], g[1][P[k]]]); });
    if (P.note) rows.push(['Note', P.note.length > 40 ? P.note.slice(0, 39) + '…' : P.note]);
    var pd = prefDriver(); if (pd) rows.unshift(['Chauffeur préféré', '★ ' + pd.name]);
    var pl = places();
    var h = '<div class="es-pg"><div style="display:flex;flex-direction:column;gap:4px"><h1>' + esc([c.first_name, c.last_name].filter(Boolean).join(' ') || 'Mon profil') + '</h1><span class="es-note" style="margin:0 8px">' + esc(a.kind === 'personal' ? 'Client de la Maison' : a.name + (a.role_label ? ' · ' + a.role_label : '')) + '</span></div>' +
      '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-row" style="margin:0 8px"><span class="es-k">Mes préférences</span><button type="button" class="es-link" data-sec="prefs" style="color:var(--gold-t);text-decoration:underline;padding:0;font-size:12px">Modifier</button></span>' +
      '<div class="es-list">' + (rows.length ? rows.map(function (r) { return '<div class="es-li"><span>' + esc(r[0]) + '</span><span class="v">' + esc(r[1]) + '</span></div>'; }).join('') : '<div class="es-li"><span class="es-note">Aucune préférence enregistrée.</span><button type="button" class="es-link" data-sec="prefs" style="color:var(--gold-t)">Les indiquer ›</button></div>') + '</div>' +
      '<span class="es-note" style="margin:0 8px;font-size:12px">Vos préférences sont transmises à chaque chauffeur, sans que vous ayez à les répéter.</span></div>';
    h += '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">Langue · Language</span><div class="es-seg" role="group" aria-label="Langue"><button type="button" data-lang="fr" aria-pressed="' + !CL.en + '">Français</button><button type="button" data-lang="en" aria-pressed="' + CL.en + '">English</button></div><span class="es-note" style="margin:0 8px;font-size:12px">Votre espace et nos messages s’affichent dans cette langue.</span></div>';
    if (S.account === 'perso' && S.envOpts) {
      var ne = ((P.envies || []).length + (P.voyages || []).length), nt = myTrips().length;
      h += '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-row" style="margin:0 8px"><span class="es-k">Mes envies</span><button type="button" class="es-link" data-sec="envies" style="color:var(--gold-t);text-decoration:underline;padding:0;font-size:12px">Modifier</button></span>' +
        '<div class="es-list"><div class="es-li"><span>Suggestions de la Maison</span><span class="v">' + (suggestOn() ? 'Activées' : 'Désactivées') + '</span></div>' +
        (suggestOn() ? '<div class="es-li"><span>Envies et séjours</span><span class="v">' + (ne ? ne + ' choisie' + (ne > 1 ? 's' : '') : '—') + '</span></div><div class="es-li"><span>Mes voyages</span><span class="v">' + (nt ? nt + ' à venir' : '—') + '</span></div>' : '') + '</div></div>';
    }
    if (S.account === 'perso' || (a && a.kind === 'company')) h += recoRow();
    h += cardsEntry();
    h += pushRow();
    h += installCard();
    if (pl.length || (S.dates || []).length) {
      h += '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">Adresses et dates qui comptent</span><div class="es-list">' +
        pl.map(function (p) { return '<div class="es-li"><span>★ ' + esc(p.label) + '</span><span class="v m">' + esc(p.address.length > 32 ? p.address.slice(0, 31) + '…' : p.address) + '</span></div>'; }).join('') +
        (S.dates || []).map(function (d) { var x = d.date.split('-'); return '<div class="es-li"><span>' + esc(d.label) + '</span><span class="v">' + (+x[1]) + ' ' + MONTHS_L[+x[0] - 1] + '</span></div>'; }).join('') + '</div></div>';
    }
    h += ciRow(c) + accountsRow();
    h += '<button type="button" class="es-link" data-act="logout" style="color:var(--navy);text-decoration:underline;font-size:13px;align-self:center">Se déconnecter</button>';
    if (S.account === 'perso') h += delRow();
    return h + '</div>';
  }

  /* Mes coordonnées : téléphone (immédiat) et e-mail de connexion (code envoyé à la nouvelle adresse). */
  function ciRow(c) {
    var en = CL.en, C = S.ci || {}, ed = function (m) { return '<button type="button" class="es-link" data-act="ci-' + m + '" style="color:var(--gold-t);text-decoration:underline;padding:0;font-size:12px">' + (en ? 'Change' : 'Modifier') + '</button>'; };
    var h = '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">' + (en ? 'My contact details' : 'Mes coordonnées') + '</span><div class="es-list">' +
      '<div class="es-li"><span style="display:flex;flex-direction:column;gap:2px"><span>' + (en ? 'E-mail · used to sign in' : 'E-mail · sert à vous connecter') + '</span><span class="v m" style="text-align:left">' + esc(c.email || '') + '</span></span>' + (C.mode ? '' : ed('email')) + '</div>' +
      '<div class="es-li"><span style="display:flex;flex-direction:column;gap:2px"><span>' + (en ? 'Phone (WhatsApp)' : 'Téléphone (WhatsApp)') + '</span><span class="v m" style="text-align:left">' + (c.phone ? esc(c.phone) : (en ? 'Not given yet' : 'Pas encore indiqué')) + '</span></span>' + (C.mode ? '' : ed('phone')) + '</div></div>';
    if (C.done) h += '<p class="es-note" role="status" style="margin:0 8px;font-size:12px;color:var(--gold-t)">' + esc(C.done) + '</p>';
    if (C.mode) {
      var inp = function (name, type, val, ph, ac) { return '<input name="' + name + '" type="' + type + '" value="' + esc(val || '') + '" placeholder="' + esc(ph) + '" autocomplete="' + ac + '"' + (C.err ? ' aria-invalid="true"' : '') + '>'; };
      h += '<form class="es-card" data-form="ci" novalidate style="gap:10px">';
      if (C.mode === 'phone') h += '<span class="es-serif" style="font-size:20px">' + (en ? 'New phone number' : 'Nouveau numéro') + '</span><label>' + (en ? 'Phone, with country code if outside France' : 'Téléphone, avec l’indicatif s’il n’est pas français') + inp('ci', 'tel', C.val !== undefined ? C.val : c.phone, '+33 6 …', 'tel') + '</label>';
      else if (C.mode === 'email') h += '<span class="es-serif" style="font-size:20px">' + (en ? 'New e-mail address' : 'Nouvelle adresse e-mail') + '</span><label>' + (en ? 'New address' : 'Nouvelle adresse') + inp('ci', 'email', C.val, 'prenom@exemple.com', 'email') + '</label><p class="es-note" style="margin:0;font-size:12px">' + (en ? 'We will send a 6-digit code to this address to make sure it is yours. You will then sign in with it.' : 'Nous envoyons un code à 6 chiffres à cette adresse pour vérifier qu’elle est bien à vous. Vous vous connecterez ensuite avec elle.') + '</p>';
      else h += '<span class="es-serif" style="font-size:20px">' + (en ? 'Confirm your new address' : 'Confirmez votre nouvelle adresse') + '</span><p class="es-note" style="margin:0">' + (en ? 'Enter the code sent to ' : 'Saisissez le code envoyé à ') + '<b>' + esc(C.sent || '') + '</b>.</p><label>' + (en ? '6-digit code' : 'Code à 6 chiffres') + '<input name="ci" inputmode="numeric" autocomplete="one-time-code" maxlength="6" value="' + esc(C.val || '') + '"' + (C.err ? ' aria-invalid="true"' : '') + '></label>';
      if (C.err) h += '<p class="es-err" role="alert">' + esc(C.err) + '</p>';
      h += '<div class="es-row" style="justify-content:flex-start;flex-wrap:wrap;gap:8px"><button type="submit" class="es-btn"' + (C.busy ? ' disabled' : '') + '>' + (C.busy ? (en ? 'Please wait…' : 'Un instant…') : C.mode === 'email' ? (en ? 'Send the code' : 'Recevoir le code') : C.mode === 'code' ? (en ? 'Confirm' : 'Confirmer') : (en ? 'Save' : 'Enregistrer')) + '</button>' +
        (C.mode === 'code' ? '<button type="button" class="es-btn ghost" data-act="ci-email">' + (en ? 'Change address' : 'Changer d’adresse') + '</button>' : '') +
        '<button type="button" class="es-btn ghost" data-act="ci-cancel">' + (en ? 'Cancel' : 'Annuler') + '</button></div>';
      if (C.mode !== 'phone') h += '<p class="es-note" style="margin:0;font-size:12px">' + (en ? 'Your current address will be notified of the change, for your security.' : 'Pour votre sécurité, votre adresse actuelle sera prévenue du changement.') + '</p>';
      h += '</form>';
    }
    return h + '</div>';
  }
  function submitCi(f) {
    var C = S.ci || {}, v = ((f.querySelector('[name="ci"]') || {}).value || '').trim(), en = CL.en, body;
    C.val = v;
    if (C.mode === 'phone') body = { action: 'phone', phone: v };
    else if (C.mode === 'email') body = { action: 'email-start', email: v };
    else body = { action: 'email-confirm', code: v };
    C.busy = true; C.err = ''; S.ci = C; render();
    api('contact-info', { method: 'POST', body: body }).then(function (j) {
      C.busy = false;
      if (!j || !j.ok) { C.err = (j && j.message) || (en ? 'Please try again.' : 'Réessayez.'); S.ci = C; render(); return; }
      if (C.mode === 'phone') { S.me.contact.phone = j.phone; S.me.contact.has_phone = true; S.ci = { done: en ? 'Phone number updated.' : 'Numéro enregistré.' }; }
      else if (C.mode === 'email') { S.ci = { mode: 'code', sent: j.sent, val: '' }; }
      else { S.me.contact.email = j.email; S.email = j.email; S.ci = { done: en ? 'Address updated. Sign in with it from now on.' : 'Adresse modifiée. Vous vous connecterez désormais avec elle.' }; }
      render();
    }).catch(function () { C.busy = false; C.err = en ? 'Connection lost. Please try again.' : 'Connexion interrompue. Réessayez.'; S.ci = C; render(); });
  }
  /* Mes comptes : personnel et professionnel(s), séparés (trajets, reçus, factures) ; on passe de l'un à l'autre. */
  var DEPS = [['direction', 'Direction générale'], ['administration', 'Administration'], ['sales', 'Commercial'], ['marketing', 'Marketing'], ['communication', 'Communication'], ['hr', 'Ressources humaines'], ['purchasing', 'Achats'], ['other', 'Autre']];
  // Supprimer mon compte : ce qui est effacé, ce que la loi oblige à garder, puis confirmation écrite.
  function delRow() {
    if (!S.delOpen) return '<button type="button" class="es-link" data-act="delopen" style="color:#8C2F2F;font-size:12px;align-self:center;margin-top:-6px">Supprimer mon compte</button>';
    return '<div class="es-card es-del" role="region" aria-label="Supprimer mon compte"><span class="es-serif" style="font-size:22px">Supprimer mon compte</span>' +
      '<p class="es-note" style="margin:0">Toutes vos données personnelles seront supprimées : votre identité et vos coordonnées, vos préférences, vos adresses et dates enregistrées, vos messages, vos recommandations et l’accès à cet espace. Cette action est définitive.</p>' +
      '<p class="es-note" style="margin:0">Seules vos factures et vos paiements passés sont conservés dix ans, comme la loi l’impose, sans votre nom, votre e-mail ni votre téléphone. Une course à venir doit d’abord être annulée.</p>' +
      '<label class="es-k" for="es-delw" style="margin-top:4px">Pour confirmer, tapez SUPPRIMER</label><input id="es-delw" autocomplete="off" autocapitalize="characters" value="' + esc(S.delWord || '') + '">' +
      (S.delErr ? '<p class="es-err" role="alert">' + esc(S.delErr) + '</p>' : '') +
      '<div style="display:flex;gap:10px;flex-wrap:wrap"><button type="button" class="es-btn" data-act="delgo" style="background:#8C2F2F;border-color:#8C2F2F;color:#fff"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Suppression…' : 'Supprimer définitivement') + '</button>' +
      '<button type="button" class="es-btn ghost" data-act="delcancel">Annuler</button></div></div>';
  }

  function accountsRow() {
    var me = S.me, en = CL.en, F = S.addCo, fe = (F && F.err) || {};
    var lab = function (x) { return x.kind === 'personal' ? (en ? 'Personal account' : 'Compte personnel') : x.name; };
    var sub = function (x) { return x.kind === 'personal' ? (en ? 'Your private journeys' : 'Vos déplacements privés') : x.kind === 'company' ? (en ? 'Business account' : 'Compte professionnel') + (x.pending ? (en ? ' · awaiting validation' : ' · en cours de validation') : '') : (en ? 'Partner account' : 'Compte partenaire'); };
    var h = '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">' + (en ? 'My accounts' : 'Mes comptes') + '</span><div class="es-list">' +
      me.accounts.map(function (x) {
        return '<div class="es-li"><span style="display:flex;flex-direction:column;gap:2px"><span>' + esc(lab(x)) + '</span><span class="es-note" style="margin:0;font-size:12px">' + esc(sub(x)) + '</span></span>' +
          (x.id === S.account ? '<span class="v">' + (en ? 'Active' : 'Actif') + '</span>' : '<button type="button" class="es-link" data-acct="' + esc(x.id) + '" style="color:var(--gold-t)">' + (x.kind === 'personal' ? (en ? 'Switch to personal ›' : 'Passer en personnel ›') : (en ? 'Switch to business ›' : 'Passer en professionnel ›')) + '</button>') + '</div>';
      }).join('') + '</div>';
    if (!F) {
      h += '<button type="button" class="es-link" data-act="addco-open" style="align-self:flex-start;color:var(--gold-t);padding:0 8px">' + (en ? '+ Add my company’s account' : '+ Ajouter le compte de ma société') + '</button>' +
        '<span class="es-note" style="margin:0 8px;font-size:12px">' + (en ? 'Your business journeys and invoices stay separate from your private ones.' : 'Vos trajets et factures professionnels restent séparés de vos déplacements privés.') + '</span>';
    } else {
      var fld = function (n, l, ac) { return '<label>' + l + '<input name="' + n + '" autocomplete="' + ac + '" value="' + esc(F[n] || '') + '"' + (fe[n] ? ' aria-invalid="true"' : '') + '>' + (fe[n] ? '<span class="es-err">' + esc(fe[n]) + '</span>' : '') + '</label>'; };
      h += '<form class="es-card" data-form="addco" novalidate style="gap:10px"><span class="es-serif" style="font-size:20px">' + (en ? 'Your company' : 'Votre société') + '</span>' +
        fld('company', en ? 'Company' : 'Société', 'organization') + fld('job_title', en ? 'Your position · optional' : 'Votre fonction · facultatif', 'organization-title') +
        '<label>' + (en ? 'Department concerned by travel' : 'Département concerné par les déplacements') + '<select name="department"' + (fe.department ? ' aria-invalid="true"' : '') + '><option value="">' + (en ? 'Choose…' : 'Choisir…') + '</option>' + DEPS.map(function (d) { return '<option value="' + d[0] + '"' + (F.department === d[0] ? ' selected' : '') + '>' + d[1] + '</option>'; }).join('') + '</select>' + (fe.department ? '<span class="es-err">' + esc(fe.department) + '</span>' : '') + '</label>' +
        '<p class="es-note" style="margin:0;font-size:12px">' + (en ? 'You will be its administrator. The Maison validates the account; until then, business journeys are paid by card.' : 'Vous en serez l’administrateur. La Maison valide le compte ; d’ici là, les trajets professionnels se règlent par carte.') + '</p>' +
        (F.msg ? '<p class="es-err" role="alert">' + esc(F.msg) + '</p>' : '') +
        '<div class="es-row" style="justify-content:flex-start"><button type="submit" class="es-btn"' + (F.busy ? ' disabled' : '') + '>' + (F.busy ? (en ? 'Creating…' : 'Création…') : (en ? 'Create the account' : 'Créer le compte')) + '</button><button type="button" class="es-btn ghost" data-act="addco-cancel">' + (en ? 'Cancel' : 'Annuler') + '</button></div></form>';
    }
    return h + '</div>';
  }
  function submitAddCo(f) {
    var F = S.addCo || {}, g = function (n) { var el = f.querySelector('[name="' + n + '"]'); return el ? el.value.trim() : ''; };
    F.company = g('company'); F.job_title = g('job_title'); F.department = g('department'); F.err = {}; F.msg = '';
    if (F.company.length < 2) F.err.company = CL.en ? 'Enter your company name.' : 'Indiquez le nom de votre société.';
    if (!F.department) F.err.department = CL.en ? 'Choose the department.' : 'Choisissez le département concerné.';
    if (Object.keys(F.err).length) { S.addCo = F; render(); return; }
    F.busy = true; S.addCo = F; render();
    api('add-company', { method: 'POST', body: { company: F.company, job_title: F.job_title, department: F.department } }).then(function (j) {
      if (j.ok && j.account) { S.addCo = null; try { localStorage.setItem('fcp_espace_acct', j.account); } catch (x) {} S.sec = 'home'; loadMe(); return; }
      F.busy = false; F.err = j.errors || {}; F.msg = j.errors ? '' : (j.message || (CL.en ? 'The account could not be created.' : 'Le compte n’a pas pu être créé.')); S.addCo = F; render();
    }).catch(function () { F.busy = false; F.msg = CL.en ? 'Connection lost. Try again.' : 'Connexion interrompue. Réessayez.'; S.addCo = F; render(); });
  }
  function pjForm() {
    var f = S.pj, E = S.pjErr || {};
    function err(k) { return E[k] ? '<span class="es-err" style="font-size:12px;letter-spacing:0;text-transform:none">' + esc(E[k]) + '</span>' : ''; }
    var today = new Date(); today.setMinutes(today.getMinutes() - today.getTimezoneOffset()); var min = today.toISOString().slice(0, 10);
    return '<form class="es-card" data-form="project" novalidate>' +
      '<span class="es-k">Nouveau projet</span><h2>Où vous emmène-t-on ?</h2>' +
      '<p class="es-note">Quelques mots suffisent. La Maison compose votre programme et vous adresse une proposition personnalisée.</p>' +
      '<div class="es-chips" role="group" aria-label="Type de projet">' + KINDS.map(function (k) { return '<button type="button" class="es-chip" data-kind="' + k[0] + '" aria-pressed="' + (f.kind === k[0]) + '">' + k[1] + '</button>'; }).join('') + '</div>' +
      '<div class="es-form">' +
      '<label class="full">Destination ou lieu<input name="destination" value="' + esc(f.destination) + '" placeholder="Ex. Cannes et la Riviera">' + err('destination') + '</label>' +
      '<label>Du<input type="date" name="date_start" min="' + min + '" value="' + esc(f.date_start) + '">' + err('date_start') + '</label>' +
      '<label>Au (facultatif)<input type="date" name="date_end" min="' + min + '" value="' + esc(f.date_end) + '"></label>' +
      '<label>Nombre de personnes<input type="number" name="travellers" min="1" max="60" inputmode="numeric" value="' + esc(f.travellers) + '">' + err('travellers') + '</label>' +
      (S.me.contact.has_phone ? '' : '<label>Téléphone (WhatsApp)<input type="tel" name="phone" autocomplete="tel" value="' + esc(f.phone) + '" placeholder="+33 6 …">' + err('phone') + '</label>') +
      '<label class="full">Vos envies<textarea name="wishes" maxlength="1200" placeholder="Rythme, adresses, occasion, budget indicatif…">' + esc(f.wishes) + '</textarea></label>' +
      '<label class="es-check full"><input type="checkbox" name="consent"' + (f.consent ? ' checked' : '') + '><span>J’accepte que French Class Prestige utilise ces informations pour préparer ma proposition, conformément à la <a href="/politique-de-confidentialite/" style="color:inherit">politique de confidentialité</a>.</span></label>' + (E.consent ? '<span class="es-err full">' + esc(E.consent) + '</span>' : '') +
      '</div>' +
      (S.pjMsg ? '<p class="es-err" role="alert">' + esc(S.pjMsg) + '</p>' : '') +
      '<div class="es-row" style="justify-content:flex-start"><button type="submit" class="es-btn"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Envoi…' : 'Confier mon projet à la Maison') + '</button><button type="button" class="es-btn ghost" data-act="pjcancel">Annuler</button></div>' +
      '</form>';
  }

  function secProjects() {
    var list = projects(), h = '';
    if (S.pjDone) h += '<div class="es-card gold"><span class="es-k">Demande ' + esc(S.pjDone) + '</span><span class="es-serif">Votre projet est entre nos mains.</span><p class="es-note">Un membre de la Maison vous recontacte, sous 2 heures, de 7 h à 21 h, puis vous adresse une proposition personnalisée.</p></div>';
    if (S.pj) h += (S.pjVoice ? '<div class="es-vcn"><span class="es-k" style="font-size:10px">' + (CL.en ? 'From your request' : 'D’après votre demande') + '</span><span>' + esc(S.pjVoice) + '</span><span style="font-size:12px;color:rgba(11,31,58,.7)">' + (CL.en ? 'Complete what is missing, then send it: the Maison replies with a tailored proposal.' : 'Complétez ce qui manque, puis envoyez : la Maison vous répond avec une proposition sur mesure.') + '</span></div>' : '') + pjForm();
    else h += '<div class="es-row"><span class="es-note">Voyages, expériences, conciergerie : tout ce que la Maison compose pour vous.</span><button type="button" class="es-btn" data-act="pjnew">Nouveau projet</button></div>';
    if (S.trips === null) return h + '<p class="es-note">Chargement…</p>';
    if (!list.length && !S.pj) h += '<div class="es-card es-empty"><span class="es-serif">Aucun projet pour le moment</span><p>Un séjour, une soirée, une surprise : dites-nous votre envie, nous composons le reste.</p></div>';
    if (list.length) h += '<div class="es-grid">' + list.map(projectCard).join('') + '</div>';
    return h;
  }

  /* ---------- Réserver depuis Mon espace (fidèle au formulaire de la page d'accueil) ---------- */
  var IMG = 'https://cdn.jsdelivr.net/gh/LUD973/horizon@2164e96eb3c48a5aa2e23a33d10b68cfbe18cfa3/site/home-v3/img/';
  var GEO = 'https://data.geopf.fr/geocodage/';
  var PAYTEST = (function () { try { var q = location.search; if (/[?&]paytest=1\b/.test(q)) localStorage.setItem('fcpPayTest', '1'); if (/[?&]paytest=0\b/.test(q)) localStorage.removeItem('fcpPayTest'); return localStorage.getItem('fcpPayTest') === '1'; } catch (e) { return false; } })();
  function payOn() { return !!(S.me && S.me.features && S.me.features.pay) || PAYTEST; }
  var ROUTE_DEF = [['ville', 'Trajet en ville · A → B'], ['airport', 'Paris ↔ CDG · Orly · Le Bourget'], ['cdgorly', 'CDG ↔ Orly'], ['beauvais', 'Paris ↔ Beauvais'], ['disney', 'Paris ↔ Disneyland'], ['gare', 'Paris ↔ Gare'], ['other', 'Autre trajet']];
  var PL = {
    cdg: ['Aéroport Paris-Charles de Gaulle (CDG)', [49.0097, 2.5479], 'CDG'], orly: ['Aéroport Paris-Orly (ORY)', [48.7262, 2.3652], 'Orly'], lbg: ['Aéroport Paris-Le Bourget (LBG)', [48.9694, 2.4414], 'Le Bourget'],
    bva: ['Aéroport Paris-Beauvais (BVA)', [49.4544, 2.1128], 'Beauvais'], disney: ['Disneyland Paris', [48.8722, 2.7758], 'Disneyland Paris'],
    nord: ['Gare du Nord', [48.8809, 2.3553], 'Gare du Nord'], lyon: ['Gare de Lyon', [48.8443, 2.3744], 'Gare de Lyon'], mtp: ['Gare Montparnasse', [48.8412, 2.3203], 'Montparnasse'],
    est: ['Gare de l’Est', [48.8768, 2.3592], 'Gare de l’Est'], stl: ['Gare Saint-Lazare', [48.8763, 2.3254], 'Saint-Lazare'], aus: ['Gare d’Austerlitz', [48.8423, 2.3655], 'Austerlitz']
  };
  var ROUTE_PL = { airport: ['cdg', 'orly', 'lbg'], cdgorly: ['cdg', 'orly'], beauvais: ['bva'], disney: ['disney'], gare: ['nord', 'lyon', 'mtp', 'est', 'stl', 'aus'] };
  var TIERS = [['c', 'Confort', 'Tesla ou Mercedes Classe C · 3 passagers · 2 valises + 2 bagages cabine', 'g-confort.jpg'], ['e', 'Business', 'Mercedes Classe E · 3 passagers · 2 valises + 2 bagages cabine', 'g-business.jpg'], ['s', 'First', 'Mercedes Classe S récente · 3 passagers · 2 valises + 2 bagages cabine', 'g-signature.jpg'], ['v', 'Van', 'Mercedes Classe V · jusqu’à 7 passagers · bagages volumineux', 'g-van.jpg'], ['w', 'Van VIP', 'Mercedes Classe V aménagée VIP · jusqu’à 7 passagers · tarif sur mesure', 'g-van.jpg'], ['p', 'Sprinter VIP', 'Mercedes Sprinter aménagé VIP · groupes et délégations · tarif sur mesure', ''], ['g', 'Groupe', 'Sprinter, minibus ou autocar · 8 passagers et plus', '']];
  var TIER_L = {}; TIERS.forEach(function (t) { TIER_L[t[0]] = t[1]; });
  var DURS = [['hour', 'À l’heure', 'dès 3 h'], ['half', 'Demi-journée', '5 h · 100 km'], ['day', 'Journée', '10 h · 200 km'], ['days', 'Plusieurs jours', '10 h · 200 km / jour']];
  var PAXS = ['1', '2', '3', '4', '5', '6', '7', '8 et +'];
  function setPax(B, n) { n = +n || 0; if (n >= 8) { B.pax = '8+'; B.nPax = 0; B.gPax = Math.max(n, 8); } else if (n > 0) { B.pax = n > 3 ? '4-7' : '1-3'; B.nPax = n; } }
  function greeterFee(B) { return 250 + 50 * (Math.max(B.nPax || 1, 1) - 1); }
  var AGES = [['0', 'Moins de 1 an']].concat([1, 2, 3, 4, 5, 6, 7, 8, 9, 10].map(function (n) { return [String(n), n + (n > 1 ? ' ans' : ' an')]; })).concat([['11', '11 ans et +']]);
  function seatFor(a) { return a < 1 ? 'Siège bébé (coque)' : a <= 3 ? 'Siège auto' : a <= 10 ? 'Réhausseur' : 'Ceinture adulte'; }
  function fmtE(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' €'; }
  function norm(t) { return String(t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); }
  function kindOf(t) {
    var n = norm(t); if (!n) return null;
    if (/\bcdg\b|charles de gaulle|\broissy\b/.test(n)) return 'cdg';
    if (/aeroport.*orly|orly.*(aeroport|terminal)|\bory\b|^orly$/.test(n)) return 'orly';
    if (/aeroport.*bourget|bourget.*(aeroport|aviation)|\blbg\b/.test(n)) return 'lbg';
    if (n.indexOf('beauvais') >= 0) return 'bva';
    if (/disney|chessy|marne la vallee/.test(n)) return 'disney';
    if (/^gare\b/.test(n)) return 'gare';
    return null;
  }
  function routeOf(B) {
    var a = kindOf(B.origin), b = kindOf(B.destination), ap = { cdg: 1, orly: 1, lbg: 1 };
    if ((a === 'cdg' && b === 'orly') || (a === 'orly' && b === 'cdg')) return 'cdgorly';
    if (ap[a] || ap[b]) return 'airport';
    if (a === 'bva' || b === 'bva') return 'beauvais';
    if (a === 'disney' || b === 'disney') return 'disney';
    if (a === 'gare' || b === 'gare') return 'gare';
    return null;
  }
  function newBk() {
    return { step: 'form', mode: 'transfer', route: '', date: '', time: '', origin: '', destination: '', origin_ll: null, origin_pc: null, destination_ll: null, destination_pc: null,
      flight: '', train: '', dur: 'half', madH: 3, madD: 2, pax: '1-3', nPax: 0, gPax: 12, gOpt: 'one', gBer: 'e', bagS: 1, bagC: 1, ret: false, ret_date: '', ret_time: '', ret_flight: '',
      greeter: false, greeterRet: false, kidsOn: false, kids: [], other: false, sign: false, pax_name: '', pax_phone: '', pax_email: '', traveller: '', note: '', phone: '', exc: '', guide: false,
      tier: prefRange() || 'e', allTiers: false };
  }
  // Gamme habituelle choisie dans « Mes préférences » : proposée seule, les autres restent accessibles.
  function prefRange() { var r = S.prefs && S.prefs.range; return ['c', 'e', 's', 'v'].indexOf(r) >= 0 ? r : ''; }
  function readBk() {
    var f = root.querySelector('form[data-form="book"]'); if (!f || !S.bk) return;
    ['date', 'time', 'origin', 'destination', 'flight', 'train', 'pax_name', 'pax_phone', 'pax_email', 'note', 'phone', 'ret_date', 'ret_time', 'ret_flight'].forEach(function (n) { var el = f.querySelector('[name="' + n + '"]'); if (el) S.bk[n] = el.value; });
    [].forEach.call(f.querySelectorAll('select[data-kid]'), function (el) { S.bk.kids[+el.dataset.kid] = +el.value; });
  }
  /* Groupes (8 passagers et plus) : la Maison propose trois compositions de flotte, comme sur le site. */
  var G_CAP = { c: 3, e: 3, s: 3, v: 7, sp: 16, mb: 30, ac: 50 };
  var G_NAME = { c: ['Berline Confort', 'Berlines Confort'], e: ['Berline Business', 'Berlines Business'], s: ['Berline First', 'Berlines First'], v: ['Van', 'Vans'], sp: ['Sprinter', 'Sprinters'], mb: ['Minibus', 'Minibus'], ac: ['Autocar', 'Autocars'] };
  var G_PATH = {
    c: 'M10 60 L11 50 Q13 45 22 44 L50 41 Q66 28 88 25 L118 25 Q140 27 166 40 L180 43 Q189 45 190 52 L190 60', e: 'M10 60 L11 50 Q13 45 22 44 L54 41 Q68 29 86 26 L120 26 Q136 27 150 39 L178 42 Q189 44 190 52 L190 60',
    s: 'M6 60 L7 50 Q9 44 20 43 L52 40 Q68 26 88 23 L128 23 Q146 24 160 38 L184 41 Q194 43 195 51 L195 60', v: 'M8 60 L9 34 Q10 22 24 21 L160 20 Q172 20 178 30 L188 44 Q192 47 192 54 L192 60',
    sp: 'M6 60 L7 20 Q8 11 20 11 L146 11 Q158 11 164 22 L184 40 Q192 44 192 52 L192 60', mb: 'M3 60 L4 22 Q5 12 18 12 L176 12 Q190 12 194 26 L197 46 L197 60', ac: 'M2 60 L2 14 Q3 6 14 6 L186 6 Q196 6 197 18 L198 60'
  };
  function fleetOf(list) { var c = {}, o = []; list.forEach(function (k) { if (!c[k]) o.push(k); c[k] = (c[k] || 0) + 1; }); return o.map(function (k) { return c[k] + ' ' + G_NAME[k][c[k] > 1 ? 1 : 0]; }).join(' + '); }
  function groupOpts(B) {
    var need = Math.max(+B.gPax || 8, (+B.bagS || 0) + (+B.bagC || 0));
    var one = need <= 16 ? ['sp'] : need <= 30 ? ['mb'] : need <= 50 ? ['ac'] : Array(Math.ceil(need / 50)).fill('ac');
    var nv = Math.ceil(need / 7);
    var multi = nv <= 6 ? Array(nv).fill('v') : (need <= 32 ? ['sp', 'sp'] : ['mb'].concat(Array(Math.ceil((need - 30) / 16)).fill('sp')));
    var rest = Math.max((+B.gPax || 8) - 3, 0), mix = (rest <= 7 ? ['v'] : rest <= 16 ? ['sp'] : rest <= 30 ? ['mb'] : Array(Math.ceil(rest / 50)).fill('ac')).concat([B.gBer || 'e']);
    var BER = { c: 'Confort', e: 'Business', s: 'First' }[B.gBer || 'e'];
    return [
      { k: 'one', list: one, tag: 'Le plus convivial', why: one.length > 1 ? 'Le groupe voyage en peu de véhicules, avec un chef de convoi.' : 'Tout le groupe voyage ensemble : un seul chauffeur, un seul point de rendez-vous.' },
      { k: 'multi', list: multi, tag: 'Le plus souple', why: 'Plusieurs véhicules : horaires ou destinations différents, et un confort de berline pour chacun.' },
      { k: 'mix', list: mix, tag: 'Pour vos invités d’honneur', why: 'Le groupe ensemble, et une berline ' + BER + ' pour les personnes que vous souhaitez distinguer.' }
    ];
  }
  function groupPick(B) { var o = groupOpts(B); return o.filter(function (x) { return x.k === B.gOpt; })[0] || o[0]; }
  function fleetSvg(list) {
    var l = list.slice(0, 4), w = 66, hh = 44, n = l.length, sc = n > 1 ? 0.62 : 0.3;
    return '<svg class="fl" viewBox="0 0 ' + w + ' ' + hh + '" width="66" height="44" aria-hidden="true">' + l.map(function (k, i) {
      var x = n > 1 ? (i % 2) * 31 + 1 : 3, y = n > 1 ? Math.floor(i / 2) * 22 + (n > 2 ? 1 : 11) : 12;
      return '<g transform="translate(' + x + ' ' + y + ') scale(' + (n > 1 ? 0.155 : 0.3) + ')"><path d="' + G_PATH[k] + ' Z" fill="currentColor" opacity=".85"/><circle cx="50" cy="60" r="9" fill="currentColor"/><circle cx="160" cy="60" r="9" fill="currentColor"/></g>';
    }).join('') + '</svg>';
  }
  function bkDerived(B) {
    var vanOnly = B.pax === '4-7' || B.bagS > 2 || B.bagC > 2, big = B.pax === '8+';
    var tier = big ? 'g' : (vanOnly && ['c', 'e', 's'].indexOf(B.tier) >= 0 ? 'v' : B.tier);
    var air = B.mode === 'transfer' && /airport|cdgorly|beauvais/.test(routeOf(B) || '');
    var gare = B.mode === 'transfer' && routeOf(B) === 'gare';
    var greeterOk = B.mode === 'transfer' && /airport|cdgorly/.test(routeOf(B) || '') && !/^(lbg)$/.test(kindOf(B.origin) || kindOf(B.destination) || '');
    var T = S.bkQ && S.bkQ.totals ? S.bkQ.totals : {};
    var total = ['c', 'e', 's', 'v'].indexOf(tier) >= 0 && T[tier] ? T[tier] : 0;
    return { vanOnly: vanOnly, big: big, tier: tier, air: air, gare: gare, greeterOk: greeterOk, total: total };
  }
  /* City tours et excursions à prix fixe (catalogue de la Maison, mêmes tarifs que le site). */
  function catalog() { return (S.me && S.me.catalog) || []; }
  function excOf(B) { return catalog().filter(function (x) { return x.kind + ':' + x.k === B.exc; })[0] || null; }
  function pricingOf(B, d) {
    if (B.mode === 'tour') { var X = excOf(B) || {}; return { mode: X.kind === 'excursion' ? 'excursion' : 'tour', tour: X.k || '', exc: X.k || '', guide: !!B.guide && !!X.guide, tier: d.tier, pax: B.pax, pax_n: d.big ? B.gPax : B.nPax || 0, bag_s: B.bagS, bag_c: B.bagC }; }
    return { mode: B.mode === 'dispo' ? 'dispo' : 'transfer', tier: d.tier, pax: B.pax, pax_n: d.big ? B.gPax : B.nPax || 0, bag_s: B.bagS, bag_c: B.bagC, ret: B.mode === 'transfer' && !!B.ret, ret_date: B.ret ? B.ret_date : '', ret_time: B.ret ? B.ret_time : '', greeter: !!B.greeter && d.greeterOk, greeter_ret: !!B.greeterRet && !!B.ret && d.greeterOk,
      dur: B.dur, mad_h: B.madH, mad_d: B.madD, origin_ll: B.origin_ll, dest_ll: B.destination_ll, origin_pc: B.origin_pc, dest_pc: B.destination_pc };
  }
  var qTimer = null;
  function requote() {
    var B = S.bk; if (!B) return;
    clearTimeout(qTimer);
    qTimer = setTimeout(function () {
      var d = bkDerived(B), body = { pricing: pricingOf(B, d), origin: B.origin, destination: B.mode === 'dispo' ? '' : B.destination, date: B.date || '', time: B.time || '', account: S.account !== 'perso' ? S.account : '', locale: CL.en ? 'en' : 'fr' };
      if (d.big || (B.mode === 'tour' && !excOf(B)) || (B.mode === 'transfer' && (B.origin.trim().length < 3 || B.destination.trim().length < 3))) { S.bkQ = { tiers: {}, totals: {}, label: '' }; render(); return; }
      var key = JSON.stringify(body); if (S.bkQ && S.bkQ.key === key) return;
      S.bkQ = { key: key, tiers: (S.bkQ && S.bkQ.tiers) || {}, totals: (S.bkQ && S.bkQ.totals) || {}, loading: true }; render();
      api('quote', { method: 'POST', body: body }).then(function (j) {
        if (!S.bkQ || S.bkQ.key !== key) return;
        S.bkQ = j.ok ? { key: key, tiers: j.tiers || {}, totals: j.totals || j.tiers || {}, pub: j.public || {}, nego: !!j.negotiated, vol: j.volume || null, invoice: !!j.invoice, card: j.card || null, label: j.label || '', perk: j.perk || '', surcharge: j.surcharge || [], tooLate: j.tooLate || '' } : { key: key, tiers: {}, totals: {} }; render();
      }).catch(function () { if (S.bkQ && S.bkQ.key === key) { S.bkQ = { key: key, tiers: {} }; render(); } });
    }, 350);
  }
  function geocode(field) {
    var B = S.bk, t = (B[field] || '').trim(); if (t.length < 3) { B[field + '_ll'] = null; B[field + '_pc'] = null; requote(); return; }
    if (B[field + '_ll']) { requote(); return; }
    for (var k in PL) if (PL[k][0] === t) { B[field + '_ll'] = PL[k][1]; B[field + '_pc'] = null; requote(); return; }
    if (kindOf(t)) { B[field + '_ll'] = null; B[field + '_pc'] = null; requote(); return; }
    var pc = /\b(\d{5})\b/.exec(t); B[field + '_pc'] = pc ? pc[1] : null; B[field + '_ll'] = null;
    fetch(GEO + 'search?q=' + encodeURIComponent(t) + '&limit=1', { mode: 'cors' }).then(function (r) { return r.json(); }).then(function (j) {
      var f = (j.features || [])[0]; if (!f || !S.bk || S.bk[field] !== t) return;
      var gc = (f.geometry || {}).coordinates, p = f.properties || {};
      if (gc) S.bk[field + '_ll'] = [gc[1], gc[0]]; if (p.postcode) S.bk[field + '_pc'] = p.postcode;
      requote();
    }).catch(function () { requote(); });
  }
  var sugTimer = null, sugSeq = 0;
  function suggest(field, q) {
    clearTimeout(sugTimer);
    var box = root.querySelector('[data-sug="' + field + '"]'); if (!box) return;
    q = (q || '').trim();
    if (q.length < 3) { if (S.sugItems) S.sugItems[field] = []; box.innerHTML = ''; return; }
    var nq = norm(q), local = [];
    for (var k in PL) if (norm(PL[k][0] + ' ' + PL[k][2]).indexOf(nq) >= 0) local.push({ label: PL[k][0], ll: PL[k][1], pc: null });
    var seq = ++sugSeq;
    var paint = function (items) {
      if (seq !== sugSeq) return;
      var b2 = root.querySelector('[data-sug="' + field + '"]'); if (!b2) return;
      S.sugItems = S.sugItems || {}; S.sugItems[field] = items.slice(0, 6);
      b2.innerHTML = sugHtml(field);
    };
    paint(local);
    sugTimer = setTimeout(function () {
      fetch(GEO + 'search?q=' + encodeURIComponent(q) + '&limit=5&autocomplete=1', { mode: 'cors' }).then(function (r) { return r.json(); }).then(function (j) {
        var seen = {}, out = local.slice();
        out.forEach(function (x) { seen[norm(x.label)] = 1; });
        (j.features || []).forEach(function (f) {
          var p = f.properties || {}, gc = (f.geometry || {}).coordinates, lab = p.label || p.name || '';
          if (!lab || seen[norm(lab)]) return; seen[norm(lab)] = 1;
          out.push({ label: lab, ll: gc ? [gc[1], gc[0]] : null, pc: p.postcode || null });
        });
        paint(out);
      }).catch(function () {});
    }, 220);
  }
  function sugHtml(field) {
    var it = (S.sugItems && S.sugItems[field]) || [];
    return it.length ? '<div role="listbox">' + it.map(function (x, i) { return '<button type="button" role="option" data-pick="' + field + '" data-i="' + i + '">' + esc(x.label) + '</button>'; }).join('') + '</div>' : '';
  }
  function pick(field, i) {
    var x = (S.sugItems && S.sugItems[field] || [])[i]; if (!x || !S.bk) return;
    readBk();
    S.bk[field] = x.label; S.bk[field + '_ll'] = x.ll; S.bk[field + '_pc'] = x.pc;
    S.sugItems[field] = [];
    render(); requote();
    if (field === 'origin' && S.bk.mode === 'transfer' && !S.bk.destination) { var d = root.querySelector('[name="destination"]'); if (d) try { d.focus(); } catch (e) {} }
  }
  function canBook() { var a = S.me && acc(); return !!(S.me && S.me.features && S.me.features.book) && (S.account === 'perso' || (!!a && ['accounting', 'partner_accounting'].indexOf(a.role) < 0)); }
  /* Compte entreprise : l'assistante ou le travel manager organise pour son équipe. */
  function team() { return S.account !== 'perso' && S.team && S.team.acct === S.account ? S.team.members : []; }
  function organiser() { return team().length > 1 || progs().length > 0; }
  function progs() { return S.account !== 'perso' && S.progs && S.progs.acct === S.account ? S.progs.items : []; }
  function loadProgs() {
    var a = S.account; if (a === 'perso') { S.progs = null; return; }
    api('programs?account=' + encodeURIComponent(a)).then(function (j) { if (j && j.ok && S.account === a) { S.progs = { acct: a, items: j.items || [] }; render(); } }).catch(function () {});
  }
  /* Programme (événement ou service dédié) : la carte des véhicules et le statut de chaque invité, en direct. */
  var PG = { id: '', data: null, timer: null, map: null, layer: null };
  function openProg(id) { PG.id = id; PG.data = null; S.sec = 'prog'; render(); progLoad(); }
  function progLoad() {
    clearTimeout(PG.timer);
    if (S.sec !== 'prog' || !PG.id) return;
    api('programs?account=' + encodeURIComponent(S.account) + '&id=' + encodeURIComponent(PG.id) + '&lang=' + CL.lang).then(function (j) {
      if (S.sec !== 'prog') return;
      if (j && j.ok) { PG.data = j; render(); progMap(); }
      PG.timer = setTimeout(progLoad, 20000);
    }).catch(function () { PG.timer = setTimeout(progLoad, 30000); });
  }
  function progMap() {
    var el = document.getElementById('es-pgmap'); if (!el || !PG.data) return;
    var pts = [];
    PG.data.guests.forEach(function (g) { g.rides.forEach(function (r) { if (r.pos) pts.push({ g: g, r: r }); }); });
    var go = function () {
      if (!PG.map || PG.map.getContainer() !== el) { if (PG.map) try { PG.map.remove(); } catch (x) {} PG.map = L.map(el, { zoomSnap: 0.25, attributionControl: false }).setView([48.8566, 2.3522], 12); L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18 }).addTo(PG.map); PG.layer = L.layerGroup().addTo(PG.map); }
      PG.layer.clearLayers();
      var b = PG.data.brand || {};
      pts.forEach(function (x) { L.circleMarker([x.r.pos.lat, x.r.pos.lng], { radius: 9, color: '#fff', weight: 3, fillColor: b.accent || '#C6A15B', fillOpacity: 1 }).bindTooltip(esc(x.g.name) + ' · ' + esc(x.r.label) + (x.r.chauffeur ? ' · ' + esc(x.r.chauffeur.name) : ''), { permanent: pts.length <= 6, direction: 'top' }).addTo(PG.layer); });
      if (pts.length) PG.map.fitBounds(pts.map(function (x) { return [x.r.pos.lat, x.r.pos.lng]; }), { padding: [40, 40], maxZoom: 14 });
      setTimeout(function () { PG.map.invalidateSize(); }, 120);
    };
    if (window.L) { go(); return; }
    var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css'; document.head.appendChild(css);
    var js = document.createElement('script'); js.src = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js'; js.onload = go; document.head.appendChild(js);
  }
  function secProg() {
    var D = PG.data;
    if (!D) return '<div class="es-pg"><p class="es-note">Chargement du programme…</p></div>';
    var b = D.brand || {}, all = [], today = D.today;
    D.guests.forEach(function (g) { g.rides.forEach(function (r) { all.push({ g: g, r: r }); }); });
    var now = all.filter(function (x) { return ['en_route', 'on_site', 'on_board', 'standby'].indexOf(x.r.state) >= 0; }), todayL = all.filter(function (x) { return x.r.date === today; });
    var h = '<div class="es-pg"><div class="es-pgh" style="background:' + esc(b.primary || '#0B1F3A') + '">' + (b.logo ? '<img src="' + esc(b.logo) + '" alt="">' : '<span class="es-serif" style="font-size:22px">' + esc(b.name || '') + '</span>') + '<span class="ev" style="color:' + esc(b.accent || '#C6A15B') + '">' + esc(D.program.name) + '</span></div>';
    h += '<div class="es-chips"><span class="es-chip" aria-pressed="true">' + now.length + ' en cours</span><span class="es-chip">' + todayL.length + ' aujourd’hui</span><span class="es-chip">' + D.guests.length + ' invités</span></div>';
    (D.leads || []).forEach(function (l) { if (l.wa) h += '<div class="es-wc"><div class="es-row"><span class="t">' + esc(l.name || 'French Class Prestige') + '</span><span class="es-meta">' + (l.role ? esc(l.role) : 'Coordination de la Maison') + '</span></div><a class="es-link" href="https://wa.me/' + esc(l.wa) + '?text=' + encodeURIComponent(D.program.name) + '" target="_blank" rel="noopener" style="align-self:flex-start;color:var(--gold-t)">Écrire au coordinateur ›</a></div>'; });
    if (D.map) h += '<div id="es-pgmap" class="es-pgmap"></div>' + (now.some(function (x) { return x.r.pos; }) ? '' : '<p class="es-note" style="margin:0">Les véhicules apparaissent sur la carte dès qu’un chauffeur est en route vers un invité.</p>');
    h += '<span class="es-k8" style="margin-top:10px">Invités</span>' + D.guests.map(function (g) {
      var next = g.rides.filter(function (r) { return r.state !== 'done'; })[0], last = g.rides[g.rides.length - 1];
      var r = next || last;
      return '<div class="es-wc"><div class="es-row"><span class="t">' + esc(g.name) + '</span>' + (r ? '<span class="es-chipst' + (r.state === 'done' ? ' n' : '') + '">' + esc(r.label) + '</span>' : '<span class="es-meta">Aucun trajet</span>') + '</div>' +
        (r ? '<span class="es-meta">' + esc(fmtDate(r.date, r.time)) + ' · ' + esc(r.origin) + (r.dest ? ' → ' + esc(r.dest) : '') + '</span>' + (r.chauffeur ? '<span class="es-meta">Chauffeur : ' + esc([r.chauffeur.name, r.chauffeur.vehicle, r.chauffeur.plate].filter(Boolean).join(' · ')) + '</span>' : '') : '') +
        '<span class="es-meta">' + g.rides.length + ' trajet' + (g.rides.length > 1 ? 's' : '') + ' au programme</span><button type="button" class="es-link" data-pglink="' + esc(g.link) + '" style="align-self:flex-start;color:var(--gold-t)">Copier son lien personnel ›</button></div>';
    }).join('');
    return h + '<p class="es-note">Pour ajouter un invité ou modifier le plan de mission, écrivez à la Maison : elle ajuste et affecte les chauffeurs.</p></div>';
  }
  function memberName(m) { return m.me ? (CL.en ? 'Me' : 'Moi') : ((m.first + ' ' + m.last).trim() || '—'); }
  function loadTeam() {
    var a = S.account; if (a === 'perso') { S.team = null; return; }
    api('team?account=' + encodeURIComponent(a)).then(function (j) { if (j && j.ok && S.account === a) { S.team = { acct: a, members: j.members || [] }; render(); } }).catch(function () {});
  }
  function secTeam() {
    var M = team(), days = S.teamDays || 14, who = S.teamWho || '';
    var d0 = new Date(), iso = function (d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); };
    var from = iso(d0), end = new Date(d0.getTime() + days * 864e5), to = iso(end);
    var ids = {}; M.forEach(function (m) { ids[m.id] = m; });
    var list = trips().filter(function (t) { return t.date && t.date >= from && t.date <= to && !/cancel|rejected|lost/.test(t.status) && (!who || t.travellerId === who); })
      .sort(function (a, b) { return (a.date + a.time).localeCompare(b.date + b.time); });
    var PR = progs();
    var h = '<div class="es-pg">' + (PR.length ? '<span class="es-k8">Événements et programmes</span>' + PR.map(function (p) { var b = p.brand || {}; return '<button type="button" class="es-wc es-pgcard" data-prog="' + esc(p.id) + '" style="text-align:left;border-left:4px solid ' + esc(b.accent || '#C6A15B') + '"><span class="t">' + esc(p.name) + '</span><span class="es-meta">' + esc(b.white ? b.name + ' · ' : '') + (p.start ? esc(fmtDate(p.start, '').replace(/ à $/, '')) + (p.end ? ' → ' + esc(fmtDate(p.end, '').replace(/ à $/, '')) : '') : 'Service permanent') + ' · ' + p.guests + ' invités</span><span class="es-meta" style="color:var(--gold-t)">Suivi en direct ›</span></button>'; }).join('') : '') + (team().length > 1 ? '<h1>Planning de l’équipe</h1><p class="es-note" style="margin:0">Les trajets de vos collaborateurs, jour par jour. Réservez pour l’un d’eux en un geste : la Maison le prend en charge et vous tient informée.</p>' : '');
    if (team().length <= 1) return h + '</div>';
    h += '<div class="es-chips" role="group" aria-label="Période">' + [[7, '7 jours'], [14, '14 jours'], [30, '30 jours']].map(function (x) { return '<button type="button" class="es-chip" data-teamdays="' + x[0] + '" aria-pressed="' + (days === x[0]) + '">' + x[1] + '</button>'; }).join('') + '</div>';
    h += '<div class="es-chips" role="group" aria-label="Collaborateur"><button type="button" class="es-chip" data-teamwho="" aria-pressed="' + !who + '">Toute l’équipe</button>' + M.map(function (m) { return '<button type="button" class="es-chip" data-teamwho="' + esc(m.id) + '" aria-pressed="' + (who === m.id) + '">' + esc(memberName(m)) + '</button>'; }).join('') + '</div>';
    if (!list.length) h += '<div class="es-next"><span class="t">Aucun trajet prévu sur cette période.</span><p class="es-note" style="margin:0">' + (who ? 'Réservez son prochain trajet ci-dessous.' : 'Réservez le prochain trajet d’un collaborateur ci-dessous.') + '</p></div>';
    var cur = '';
    list.forEach(function (t) {
      if (t.date !== cur) { cur = t.date; h += '<span class="es-k8" style="margin-top:10px">' + esc(fmtDate(t.date, '').replace(/ à $/, '')) + '</span>'; }
      var m = ids[t.travellerId], name = m ? memberName(m) : (t.traveller || '—');
      h += '<div class="es-wc es-tm"><div class="es-row"><span class="es-serif" style="font-size:20px">' + esc(t.time || '—') + '</span><span class="es-chipst' + (isDone(t.status) ? ' n' : '') + '">' + esc(t.ride && t.date === from ? t.ride.label : t.statusLabel) + '</span></div>' +
        '<span class="t">' + esc(name) + (m && m.job ? ' <span class="es-meta">· ' + esc(m.job) + '</span>' : '') + '</span><span class="es-meta">' + esc(shortRoute(t)) + '</span>' +
        '<span class="es-meta">' + esc([t.reference, t.flight ? 'Vol ' + t.flight : '', t.chauffeur ? 'Chauffeur : ' + [firstName(t.chauffeur.name), t.chauffeur.vehicle].filter(Boolean).join(' · ') : 'Chauffeur bientôt confirmé', t.bookedByMe ? 'Réservé par vous' : ''].filter(Boolean).join(' · ')) + '</span></div>';
    });
    h += '<span class="es-k8" style="margin-top:14px">Réserver pour</span><div class="es-team">' + M.map(function (m) {
      var n = trips().filter(function (t) { return t.travellerId === m.id && t.date >= from && !/cancel|rejected|lost/.test(t.status) && !isDone(t.status); }).length;
      return '<div class="es-wc"><div class="es-row"><span class="t">' + esc(memberName(m)) + '</span><span class="es-meta">' + n + ' à venir</span></div>' + (m.job || m.roleLabel ? '<span class="es-meta">' + esc(m.job || m.roleLabel) + '</span>' : '') +
        '<button type="button" class="es-btn ghost" data-sec="book" data-newbk="1" data-for="' + esc(m.id) + '" style="height:42px">' + (m.me ? 'Réserver pour moi' : 'Réserver pour ' + esc(m.first || memberName(m))) + '</button></div>';
    }).join('') + '</div></div>';
    return h;
  }
  function bookBtn(cls, label) { return canBook() ? '<button type="button" class="' + cls + '" data-sec="book" data-newbk="1">' + label + '</button>' : '<a class="' + cls + '" href="/#reserver">' + label + '</a>'; }
  function places() { return (S.prefs && Array.isArray(S.prefs.places)) ? S.prefs.places : []; }
  function recentPlaces() {
    var seen = {}, out = [];
    places().forEach(function (p) { seen[p.address.toLowerCase()] = 1; });
    trips().slice().sort(function (a, b) { return (b.date || '') < (a.date || '') ? -1 : 1; }).forEach(function (t) {
      [t.origin, t.destination].forEach(function (a) { if (a && a !== 'Mise à disposition' && !seen[a.toLowerCase()] && out.length < 4) { seen[a.toLowerCase()] = 1; out.push(a); } });
    });
    return out;
  }
  function addrChips(field) {
    var fav = places(), rec = recentPlaces(), B = S.bk, sug = [], ha = homeAddr(), bd = brandOf();
    if (ha) rec = rec.filter(function (x) { return x !== ha; });
    if (!fav.length && !rec.length && !sug.length && !ha) return '';
    return '<div class="es-chips" style="margin-top:6px">' +
      (ha ? '<button type="button" class="es-chip" data-fill="' + field + '" data-addr="' + esc(ha) + '"' + (B[field] === ha ? ' aria-pressed="true"' : '') + '>⌂ ' + esc((bd && bd.name) || acc().name) + '</button>' : '') +
      sug.map(function (k) { return '<button type="button" class="es-chip" data-fill="' + field + '" data-addr="' + esc(PL[k][0]) + '"' + (B[field] === PL[k][0] ? ' aria-pressed="true"' : '') + '>' + esc(PL[k][2]) + '</button>'; }).join('') +
      fav.map(function (p) { return '<button type="button" class="es-chip" data-fill="' + field + '" data-addr="' + esc(p.address) + '">★ ' + esc(p.label) + '</button>'; }).join('') +
      rec.map(function (a) { return '<button type="button" class="es-chip" data-fill="' + field + '" data-addr="' + esc(a) + '">' + esc(a.length > 28 ? a.slice(0, 27) + '…' : a) + '</button>'; }).join('') + '</div>';
  }
  function tg(key, on, label, sub) {
    return '<button type="button" class="es-tg" data-bk="' + key + '" aria-pressed="' + !!on + '"><span class="tx"><span>' + label + '</span>' + (sub ? '<span class="sub">' + sub + '</span>' : '') + '</span><span class="sw"><i></i></span></button>';
  }
  function stepper(key, val, label, sub) {
    return '<div class="es-step"><span class="tx"><span>' + label + '</span>' + (sub ? '<span class="sub">' + sub + '</span>' : '') + '</span><span class="ct"><button type="button" data-bkstep="' + key + '" data-d="-1" aria-label="Moins : ' + esc(label) + '">−</button><b aria-live="polite">' + esc(val) + '</b><button type="button" data-bkstep="' + key + '" data-d="1" aria-label="Plus : ' + esc(label) + '">+</button></span></div>';
  }
  function bkRecap(B, d) {
    var rows = [], tr = B.mode === 'transfer';
    var X = B.mode === 'tour' ? excOf(B) : null;
    rows.push(['Prestation', tr ? 'Transfert' : X ? (X.kind === 'excursion' ? 'Excursion · ' : 'City tour · ') + X.n + ' · ' + X.h + ' h' + (B.guide && X.guide ? ' · avec guide-conférencier' : '') : 'Mise à disposition']);
    rows.push(['Prise en charge', B.origin || 'À préciser']);
    if (tr) rows.push(['Destination', B.destination || 'À préciser']);
    else if (X) {}
    else if (B.mode !== 'tour') rows.push(['Durée', B.dur === 'hour' ? B.madH + ' h · ' + 20 * B.madH + ' km inclus' : B.dur === 'days' ? B.madD + ' jours · 10 h et 200 km par jour' : B.dur === 'half' ? 'Demi-journée · 5 h · 100 km inclus' : 'Journée · 10 h · 200 km inclus']);
    rows.push(['Date et heure', (B.date ? fmtDate(B.date, B.time) : 'À préciser')]);
    var pdb = prefDriver(); if (pdb) rows.push(['Chauffeur', '★ ' + pdb.name + ' (préféré), sollicité en premier']);
    if (B.flight && d.air) rows.push(['Vol', B.flight.toUpperCase()]);
    if (B.train && d.gare) rows.push(['Train', B.train]);
    rows.push(['Gamme', d.big ? 'Groupe · ' + fleetOf(groupPick(B).list) + (B.gOpt === 'mix' ? '' : ' · gamme ' + { c: 'Confort', e: 'Business', s: 'First' }[B.gBer || 'e']) + ' · tarif sur mesure' : TIER_L[d.tier]]);
    rows.push(['Passagers', d.big ? B.gPax + ' passagers' : B.nPax ? B.nPax + (B.nPax > 1 ? ' passagers' : ' passager') : 'À préciser']);
    rows.push(['Bagages', B.bagS + ' en soute · ' + B.bagC + ' en cabine']);
    if (tr) rows.push(['Retour', B.ret ? 'Oui · ' + [B.ret_date, B.ret_time, B.ret_flight].filter(Boolean).join(' · ') : 'Non']);
    rows.push(['Panneau nominatif', B.sign ? 'Oui' : 'Non']);
    var tv = organiser() && !B.other ? team().filter(function (m) { return m.id === (B.traveller || team()[0].id); })[0] : null;
    if (tv) rows.push(['Voyageur', tv.me ? 'Vous-même' : memberName(tv) + (tv.job ? ' · ' + tv.job : '')]);
    else rows.push(['Pour un tiers', B.other ? 'Oui · ' + (B.pax_name || 'passager indiqué') : 'Non']);
    if (d.greeterOk) rows.push(['Service Greeter', B.greeter || (B.ret && B.greeterRet) ? 'Oui · ' + (d.big ? 'tarif sur mesure' : greeterFee(B) * ((B.greeter ? 1 : 0) + (B.ret && B.greeterRet ? 1 : 0)) + ' €') + (!B.ret ? '' : B.greeter && B.greeterRet ? ' · aller et retour' : B.greeter ? ' · aller uniquement' : ' · retour uniquement') : 'Non']);
    rows.push(['Sièges enfants', B.kidsOn && B.kids.length ? B.kids.map(seatFor).join(', ') : 'Aucun']);
    return rows;
  }
  function secBook() {
    if (S.bkDone) {
      var paid = S.bkDone.paid;
      return '<div class="es-card gold"><span class="es-k">' + (paid ? 'Réservation ' : 'Demande ') + esc(S.bkDone.ref || '') + '</span><span class="es-serif">' + (paid ? 'Paiement reçu. Votre trajet est réservé.' : 'Votre trajet est entre nos mains.') + '</span><p class="es-note">' +
        (paid ? 'Vous recevez votre confirmation par e-mail et WhatsApp, puis le nom, la photo et le véhicule de votre chauffeur avant la prise en charge.' : S.bkDone.cancel ? 'Le paiement n’a pas été finalisé. Votre demande est bien enregistrée : la Maison vous recontacte pour la confirmer.' : 'La Maison vous confirme le tarif et votre chauffeur, sous 2 heures, de 7 h à 21 h. Vous suivrez tout ici, dans vos trajets.') +
        '</p><div class="es-row" style="justify-content:flex-start"><button type="button" class="es-btn" data-sec="trips">Voir mes trajets</button><button type="button" class="es-btn ghost" data-sec="book" data-newbk="1">Réserver un autre trajet</button></div></div>';
    }
    var B = S.bk || (S.bk = newBk()), E = S.bkErr || {}, d = bkDerived(B), tr = B.mode === 'transfer';
    if (!S.bkQ) requote();
    function err(k) { return E[k] ? '<span class="es-err" style="font-size:12px;letter-spacing:0;text-transform:none">' + esc(E[k]) + '</span>' : ''; }
    function favBtn(k) { return B[k] && B[k].length > 3 && !places().some(function (p) { return p.address === B[k]; }) && !kindOf(B[k]) ? '<button type="button" class="es-link" data-fav="' + k + '" style="font-size:12px;margin-top:4px;align-self:flex-start">★ Ajouter à mes adresses</button>' : ''; }
    var today = new Date(); today.setMinutes(today.getMinutes() - today.getTimezoneOffset()); var min = today.toISOString().slice(0, 10);
    var pc = prefsCount(), Q = (S.bkQ && S.bkQ.tiers) || {}, loading = S.bkQ && S.bkQ.loading;
    var totalL = d.total ? fmtE(d.total) : (loading ? 'Calcul…' : 'Tarif sur mesure');
    if (B.step === 'recap') {
      var rows = bkRecap(B, d), inv = !!(S.bkQ && S.bkQ.invoice), pay = payOn() && d.total && !inv;
      if (S.bkQ && S.bkQ.nego && d.total) rows.push(['Tarif', 'Tarif négocié de votre compte']);
      if (inv) rows.push(['Règlement', S.account !== 'perso' ? 'Facture mensuelle de votre société' : 'En fin de mois, sur relevé']);
      if (pay && S.bkQ && S.bkQ.card) rows.push([CL.en ? 'Suggested card' : 'Carte proposée', (BRANDS[S.bkQ.card.brand] || S.bkQ.card.brand) + ' •••• ' + S.bkQ.card.last4 + (S.bkQ.card.usage === 'pro' ? (CL.en ? ' · business' : ' · professionnelle') : (CL.en ? ' · personal' : ' · personnelle'))]);
      var VO = S.bkQ && S.bkQ.vol;
      if (VO && VO.pct) rows.push(['Palier', VO.pct + ' % · ' + VO.count + ' course' + (VO.count > 1 ? 's' : '') + ' ce mois' + (VO.next ? ' · ' + (VO.next[0] - VO.count) + ' de plus pour ' + VO.next[1] + ' %' : '')]);
      return '<div class="es-card" data-bkrecap="1"><span class="es-k">Récapitulatif</span><h2>Votre réservation</h2>' +
        '<div class="es-list" style="padding:0 14px">' + rows.map(function (r) { return '<div class="es-li"><span class="es-k" style="font-size:10px">' + esc(r[0]) + '</span><span class="v m" style="color:var(--navy)">' + esc(r[1]) + '</span></div>'; }).join('') + '</div>' +
        '<div class="es-row"><span class="es-k">Total TTC</span><span class="es-serif" style="font-size:30px">' + totalL + '</span></div>' +
        (inv && d.total ? '<p class="es-note">Réglé sur la facture mensuelle de votre société : rien à payer maintenant. La Maison confirme votre trajet.</p>' : '') + (inv ? '' : pay ? '<p class="es-note">Paiement sécurisé par Stripe : Apple Pay, Google Pay ou carte bancaire. Votre carte peut être enregistrée pour vos prochaines réservations.</p>' : '<p class="es-note">' + (d.total ? 'La Maison confirme votre réservation et vous adresse votre lien de paiement, sous 2 heures, de 7 h à 21 h.' : 'La Maison vous adresse votre tarif sur mesure, sous 2 heures, de 7 h à 21 h. Rien n’est débité à ce stade.') + '</p>') +
        '<details class="es-cg"><summary>Annulation sans frais jusqu’à ' + (tr ? '24 h' : '48 h') + ' avant · détails</summary><div><span>· Sans frais jusqu’à 24 h avant un transfert, 48 h avant une mise à disposition ou un groupe.</span><span>· 50 % ensuite, jusqu’à 2 h avant ; 100 % à moins de 2 h ou en cas d’absence.</span><span>· Attente offerte : 60 min à l’aéroport (atterrissage réel), 30 min en gare, 15 min à une adresse.</span><span>· Vol retardé : suivi sans frais. Vol annulé : report sans frais ou avoir.</span><span>· Remboursement en avoir valable un an, ou sur le moyen de paiement si vous le demandez.</span></div></details>' +
        (S.bkMsg ? '<p class="es-err" role="alert">' + esc(S.bkMsg) + '</p>' : '') +
        '<button type="button" class="es-main-btn" data-bkact="send"' + (S.busy ? ' disabled aria-busy="true"' : '') + '>' + (S.busy ? 'Un instant…' : pay ? 'Payer ' + fmtE(d.total) + ' et confirmer' : 'Confier mon trajet à la Maison') + '</button>' +
        (pay ? '<span class="es-note" style="text-align:center">🔒 Paiement chiffré · 3D Secure</span>' : '') +
        '<button type="button" class="es-link" data-bkact="edit" style="color:var(--navy);text-decoration:underline;align-self:center">Modifier</button></div>';
    }
    var h = vcNote(S.bkVoice) + '<form class="es-card es-bk" data-form="book" novalidate>' +
      '<span class="es-k">Paris</span><h2>Réserver votre chauffeur</h2>' +
      '<div class="es-seg' + (catalog().length ? ' three' : '') + '" role="group" aria-label="Prestation"><button type="button" data-bk="mode" data-v="transfer" aria-pressed="' + tr + '">Transfert</button><button type="button" data-bk="mode" data-v="dispo" aria-pressed="' + (B.mode === 'dispo') + '">Mise à disposition</button>' + (catalog().length ? '<button type="button" data-bk="mode" data-v="tour" aria-pressed="' + (B.mode === 'tour') + '">Excursion</button>' : '') + '</div>';
    if (B.mode === 'tour') {
      var X0 = excOf(B);
      h += '<div class="es-grp"><span class="es-lb">Votre excursion</span><div class="es-dur">' + catalog().map(function (x) {
        var key = x.kind + ':' + x.k;
        return '<button type="button" data-bk="exc" data-v="' + key + '" aria-pressed="' + (B.exc === key) + '"><span>' + esc(x.n) + '</span><span class="sub">' + (x.kind === 'excursion' ? 'Excursion' : 'City tour') + ' · ' + x.h + ' h · dès ' + fmtE(x.from) + '</span></button>';
      }).join('') + '</div>' + (X0 && X0.guide ? tg('guide', B.guide, 'Avec un guide-conférencier', X0.kind === 'excursion' ? 'Visite commentée (+' + fmtE(X0.guideFee) + ') · billets au tarif officiel, en sus' : 'Un guide-conférencier vous accompagne pendant le circuit') : '') +
        '<span class="es-note" style="font-size:12px">Une autre envie (Champagne, Loire, Normandie, Fontainebleau…) ? <a href="#" data-sec="projects" data-new="1" style="color:var(--gold-t)">Composez un projet sur mesure</a>.</span></div>';
    }
    h += '<div class="es-form">' +
      '<label class="full">Prise en charge<input name="origin" value="' + esc(B.origin) + '" placeholder="' + (tr ? 'Adresse, hôtel, aéroport ou gare' : 'Adresse ou hôtel à Paris') + '" autocomplete="off" data-addr-in="origin"><div class="es-sug" data-sug="origin">' + sugHtml('origin') + '</div>' + addrChips('origin') + favBtn('origin') + err('origin') + '</label>' +
      (tr ? '<label class="full">Destination<input name="destination" value="' + esc(B.destination) + '" placeholder="Adresse, hôtel, aéroport ou gare" autocomplete="off" data-addr-in="destination"><div class="es-sug" data-sug="destination">' + sugHtml('destination') + '</div>' + addrChips('destination') + favBtn('destination') + err('destination') + '</label>' +
        (S.bkQ && S.bkQ.label && B.origin && B.destination ? '<span class="es-note full" style="font-size:12px;color:var(--gold-t)">✓ ' + esc(S.bkQ.label) + ' · tarif calculé automatiquement</span>' : '') +
        (S.bkQ && S.bkQ.surcharge && S.bkQ.surcharge.length ? '<span class="es-note full" style="font-size:12px">Tarif ajusté pour cette date : ' + esc(S.bkQ.surcharge.join(', ')) + '</span>' : '') +
        (S.bkQ && S.bkQ.tooLate ? '<span class="es-err full" role="alert">' + esc(S.bkQ.tooLate) + '</span>' : '') +
        (B.origin || B.destination ? '<button type="button" class="es-link full" data-bkact="swap" style="font-size:12px;color:var(--gold-t);align-self:flex-start;padding:0">⇅ Inverser le départ et l’arrivée</button>' : '') : '') +
      (d.air ? '<label class="full">Numéro de vol<input name="flight" value="' + esc(B.flight) + '" placeholder="Ex. AF 007"><span class="es-note" style="font-size:12px;letter-spacing:0;text-transform:none">Votre chauffeur suit votre vol et s’adapte à l’heure réelle d’arrivée.</span></label>' : '') +
      (d.gare ? '<label class="full">Numéro de train (facultatif)<input name="train" value="' + esc(B.train) + '" placeholder="Ex. TGV 6201"></label>' : '') +
      '</div>';
    if (d.greeterOk) h += '<button type="button" class="es-tg gold" data-bk="greeter" aria-pressed="' + !!B.greeter + '"><span class="tx"><span>Service Greeter · CDG &amp; Orly</span><span class="sub">Un agent d’accueil spécialisé vous attend à la porte de l’avion : passage accéléré des contrôles, bagages, remise à votre chauffeur. 250 € + 50 € par personne supplémentaire.</span>' + (B.greeter && !d.big && B.nPax ? '<span class="sub">Pour vous : ' + greeterFee(B) + ' €' + (B.ret ? (B.greeterRet ? ' · trajet aller' : ' · trajet aller uniquement, le retour n’est pas compris.') : '') + '</span>' : '') + '</span><span class="sw"><i></i></span></button>';
    if (B.mode === 'dispo') {
      h += '<div class="es-grp"><span class="es-lb">Durée</span><div class="es-dur">' + DURS.map(function (x) { return '<button type="button" data-bk="dur" data-v="' + x[0] + '" aria-pressed="' + (B.dur === x[0]) + '"><span>' + x[1] + '</span><span class="sub">' + x[2] + '</span></button>'; }).join('') + '</div>' +
        (B.dur === 'hour' ? stepper('madH', B.madH + ' h', 'Nombre d’heures') : '') + (B.dur === 'days' ? stepper('madD', B.madD + ' j', 'Nombre de jours') : '') +
        '<div class="es-promise"><span class="st">✦</span><span><b>' + (B.dur === 'days' ? 'Le même chauffeur, du premier au dernier jour' : 'Votre chauffeur reste à vos côtés') + '</b><span>' + (B.dur === 'days' ? 'Il connaît votre programme et vos préférences. En cas d’imprévu, la Maison désigne aussitôt un remplaçant, déjà informé de tout : vous êtes prévenu, rien ne s’interrompt.' : 'Il vous attend entre chaque étape. Vous pouvez modifier le programme ou prolonger depuis votre espace, à tout moment.') + '</span></span></div>' +
        '<span class="es-note" style="font-size:12px">Les heures sont décomptées de la prise en charge prévue à la dépose finale. Au-delà du forfait, une tolérance de 15 minutes vous est offerte ; ensuite, toute heure commencée est due au tarif horaire de la gamme : Confort 75 €, Business 90 €, First 140 €, Van 100 €.</span>' +
        '<span class="es-note" style="font-size:12px;display:block;margin-top:6px">20 km inclus par heure : 100 km la demi-journée, 200 km par jour. Au-delà, le kilomètre est facturé au tarif de la gamme : Confort 2,50 €, Business 3,13 €, First 5,63 €, Van 3,50 €.</span></div>';
    }
    h += '<div class="es-form"><label>Date<input type="date" name="date" min="' + min + '" value="' + esc(B.date) + '">' + err('date') + '</label>' +
      '<label>Heure<input type="time" name="time" value="' + esc(B.time) + '">' + err('time') + '</label></div>';
    h += '<div class="es-grp"><span class="es-lb">Passagers</span><span class="es-note" style="font-size:12px">Nombre exact de voyageurs, enfants compris.</span><div class="es-seg" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr))">' + PAXS.map(function (x, i) { var on = i === 7 ? d.big : !d.big && B.nPax === i + 1; return '<button type="button" data-bk="nPax" data-v="' + (i + 1) + '" aria-pressed="' + on + '">' + x + '</button>'; }).join('') + '</div>' + err('nPax') +
      (d.big ? stepper('gPax', B.gPax, 'Nombre exact de passagers', 'Nous composons votre flotte en fonction') : '') + '</div>';
    h += '<div class="es-grp"><span class="es-lb">Bagages</span>' + stepper('bagS', B.bagS, 'En soute', 'Grandes valises') + stepper('bagC', B.bagC, 'En cabine', 'Bagages à main') +
      (B.bagS > 2 || B.bagC > 2 ? '<span class="es-note" style="font-size:12px;color:var(--gold-t)">Au-delà de 2 bagages en soute et 2 en cabine, nous vous réservons un Van.</span>' : '') + '</div>';
    h += '<div class="es-grp"><span class="es-lb">Gamme</span>';
    if (d.big) {
      h += '<span class="es-note" style="font-size:13px">Pour ' + B.gPax + ' passagers, trois compositions possibles. Choisissez celle qui vous ressemble : la Maison l’ajuste avec vous.</span><div class="es-tiers">' + groupOpts(B).map(function (o) {
        var cap = o.list.reduce(function (a, k) { return a + G_CAP[k]; }, 0);
        return '<button type="button" class="es-tier es-fleet" data-bk="gOpt" data-v="' + o.k + '" aria-pressed="' + (B.gOpt === o.k) + '">' + fleetSvg(o.list) + '<span class="tx"><span class="tg">' + o.tag + '</span><span class="n" style="font-size:18px">' + fleetOf(o.list) + '</span><span class="sub">' + o.why + '</span><span class="sub" style="opacity:.7">' + cap + ' places · tarif sur mesure</span></span></button>';
      }).join('') + '</div>';
      h += '<span class="es-lb" style="margin-top:6px">' + (B.gOpt === 'mix' ? 'Berline des invités d’honneur' : 'Gamme souhaitée') + '</span><div class="es-seg three">' + [['c', 'Confort'], ['e', 'Business'], ['s', 'First']].map(function (x) { return '<button type="button" data-bk="gBer" data-v="' + x[0] + '" aria-pressed="' + ((B.gBer || 'e') === x[0]) + '">' + x[1] + '</button>'; }).join('') + '</div>';
      h += '<div class="es-promise"><span class="st">✦</span><span><b>Un Sprinter VIP, un autocar, un convoi sur mesure ?</b><span>Précisez-le en note : la Maison compose la flotte exacte avec vous. Votre proposition chiffrée arrive sous 2 heures, de 7 h à 21 h, par WhatsApp et e-mail.</span></span></div>';
    }
    else {
      var pr = prefRange(), only = pr && !B.allTiers && !(d.vanOnly && pr !== 'v');
      h += (only ? '<span class="es-note" style="font-size:12px;margin:0 0 4px">Votre gamme habituelle, d’après vos préférences.</span>' : '') +
      '<div class="es-tiers">' + TIERS.filter(function (t) { return t[0] !== 'g' && (!only || t[0] === pr); }).map(function (t) {
      var dis = d.vanOnly && ['c', 'e', 's'].indexOf(t[0]) >= 0, on = d.tier === t[0];
      var PUB = (S.bkQ && S.bkQ.pub) || {};
      var price = ['w', 'p'].indexOf(t[0]) >= 0 ? 'Sur mesure' : Q[t[0]] ? fmtE(Q[t[0]]) + (PUB[t[0]] && PUB[t[0]] > ((S.bkQ.totals || {})[t[0]] || 0) ? '<s style="display:block;font-size:11px;opacity:.55">' + fmtE(PUB[t[0]]) + '</s>' : '') : (loading ? '…' : '—');
      return '<button type="button" class="es-tier" data-bk="tier" data-v="' + t[0] + '" aria-pressed="' + on + '"' + (dis ? ' disabled' : '') + '>' + (t[3] ? '<img src="' + IMG + t[3] + '" alt="" loading="lazy" width="66" height="44">' : '<span class="ph"></span>') +
        '<span class="tx"><span class="n">' + t[1] + '</span><span class="sub">' + t[2] + '</span></span><span class="p">' + price + '</span></button>';
    }).join('') + '</div>' + (S.bkQ && S.bkQ.perk ? '<span class="es-note" style="font-size:13px;margin:4px 0 0;color:var(--gold-t);font-family:Georgia,serif">' + esc(S.bkQ.perk) + '</span>' : '') + (only ? '<button type="button" class="es-link" data-act="alltiers" style="align-self:flex-start;color:var(--gold-t);font-size:13px">Voir les autres gammes ›</button>' : '') +
      (tr && !Q.e && !loading && B.origin && B.destination ? '<span class="es-note" style="font-size:12px">Tarif fixe dès que l’adresse est reconnue. Sinon, la Maison vous adresse un tarif sur mesure.</span>' : '');
    }
    h += '</div>';
    if (tr) {
      h += '<div class="es-ret">' + tg('ret', B.ret, 'Et votre retour ?', 'Réservez-le maintenant : même gamme, votre chauffeur si disponible, prix garanti. Une seule réservation, l’esprit libre.') +
        (B.ret ? '<div class="es-form"><label>Date du retour<input type="date" name="ret_date" min="' + min + '" value="' + esc(B.ret_date) + '"></label><label>Heure<input type="time" name="ret_time" value="' + esc(B.ret_time) + '"></label>' +
          (d.air ? '<label class="full">Vol retour<input name="ret_flight" value="' + esc(B.ret_flight) + '" placeholder="AF 006 · nous suivons votre vol"></label>' : '') + (E.ret ? '<span class="es-err full">' + esc(E.ret) + '</span>' : '') + '<span class="es-note full" style="font-size:12px;color:var(--gold-t)">' + (d.total ? 'Retour au même tarif, garanti : ' + fmtE(((S.bkQ && S.bkQ.tiers) || {})[d.tier] || 0) + '.' : 'Retour au tarif sur mesure.') + '</span></div>' + (d.greeterOk ? '<button type="button" class="es-tg gold" style="margin-top:12px" data-bk="greeterRet" aria-pressed="' + !!B.greeterRet + '"><span class="tx"><span>Service Greeter pour le retour</span><span class="sub">La même assistance à l’aéroport pour votre trajet retour. 250 € + 50 € par personne supplémentaire.</span>' + (B.greeterRet && !d.big && B.nPax ? '<span class="sub">Pour vous : ' + greeterFee(B) + ' € · trajet retour</span>' : '') + '</span><span class="sw"><i></i></span></button>' : '') : '') + '</div>';
    }
    h += '<div class="es-grp">' + tg('kidsOn', B.kidsOn, 'Je voyage avec des enfants');
    if (B.kidsOn) {
      h += '<span class="es-note" style="font-size:12px">Indiquez l’âge de chaque enfant : nous installons le siège adapté avant votre arrivée.</span>' + B.kids.map(function (a, i) {
        return '<div class="es-kid"><label>Enfant ' + (i + 1) + '<select data-kid="' + i + '">' + AGES.map(function (o) { return '<option value="' + o[0] + '"' + (String(a) === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></label><span class="tx"><span class="es-k" style="font-size:10px">Équipement</span><span>' + seatFor(a) + '</span></span><button type="button" data-bkact="delkid" data-i="' + i + '" aria-label="Retirer cet enfant">✕</button></div>';
      }).join('') + '<button type="button" class="es-chip" data-bkact="addkid" style="align-self:flex-start;border-style:dashed">+ Ajouter un enfant</button><span class="es-note" style="font-size:11px">Âges indicatifs : le siège est ajusté à la taille et au poids de l’enfant, conformément à la réglementation.</span>';
    }
    h += '</div>';
    if (organiser()) {
      h += '<div class="es-grp"><span class="es-lb">Pour qui ?</span><div class="es-chips" role="group" aria-label="Voyageur">' + team().map(function (m) { var on = !B.other && (B.traveller || team()[0].id) === m.id; return '<button type="button" class="es-chip" data-bkfor="' + esc(m.id) + '" aria-pressed="' + on + '">' + esc(memberName(m)) + '</button>'; }).join('') +
        '<button type="button" class="es-chip" data-bkfor="guest" aria-pressed="' + !!B.other + '">Un invité</button></div>' + tg('sign', B.sign, 'Accueil avec panneau nominatif') + '</div>';
    } else h += '<div class="es-grp">' + tg('other', B.other, 'Je réserve pour quelqu’un d’autre') + tg('sign', B.sign, 'Accueil avec panneau nominatif') + '</div>';
    if (B.other) h += '<div class="es-form"><label class="full">Nom du passager<input name="pax_name" value="' + esc(B.pax_name) + '" placeholder="Nom de la personne accueillie"></label><label>Téléphone du passager<input type="tel" name="pax_phone" value="' + esc(B.pax_phone) + '" placeholder="Pour que le chauffeur puisse le joindre" autocomplete="off"></label><label>E-mail du passager · facultatif<input type="email" name="pax_email" value="' + esc(B.pax_email) + '" placeholder="Pour lui envoyer son accès à Mon espace" autocomplete="off"></label>' + (E.pax ? '<span class="es-err full">' + esc(E.pax) + '</span>' : '') + '</div>';
    h += '<div class="es-form">' + (S.me.contact.has_phone ? '' : '<label class="full">Votre téléphone (WhatsApp)<input type="tel" name="phone" value="' + esc(B.phone) + '" placeholder="+33 6 …">' + err('phone') + '</label>') +
      '<label class="full">Un mot pour votre chauffeur (facultatif)<textarea name="note" maxlength="600" placeholder="Code d’accès, étage, arrêt en route…">' + esc(B.note) + '</textarea></label></div>';
    h += (pc ? '<p class="es-note">Vos ' + pc + ' préférence' + (pc > 1 ? 's' : '') + ' à bord seront transmises à votre chauffeur.</p>' : '') +
      '<div class="es-row"><span class="es-k">Total TTC</span><span class="es-serif" style="font-size:28px">' + totalL + '</span></div>' +
      (S.bkMsg ? '<p class="es-err" role="alert">' + esc(S.bkMsg) + '</p>' : '') +
      '<button type="submit" class="es-main-btn">Vérifier ma réservation</button>' +
      '<div class="es-reas"><span>' + (d.total ? 'Tarif fixe, connu à l’avance.' : 'Tarif sur mesure, confirmé par la Maison.') + '</span><span>' + (payOn() && d.total ? 'Paiement sécurisé à la réservation · ' : '') + 'Suivi de vol, accueil nominatif et temps d’attente offert inclus.</span></div>' +
      '</form>';
    return h;
  }
  function saveFav(field) {
    readBk();
    var addr = (S.bk[field] || '').trim(); if (addr.length < 3) return;
    var label = window.prompt('Nom de cette adresse (ex. Maison, Bureau, Hôtel) :', '');
    if (!label || !label.trim()) return;
    var p = S.prefs || {}; if (Array.isArray(p)) p = {};
    p.places = places().concat([{ label: label.trim().slice(0, 30), address: addr }]).slice(0, 8);
    S.prefs = p; render();
    api('preferences', { method: 'POST', body: { prefs: p, dates: S.dates } }).then(function (j) { if (j.ok) { var np = j.prefs || {}; if (Array.isArray(np)) np = {}; S.prefs = np; render(); } });
  }
  function checkBk() {
    readBk();
    var B = S.bk, E = {}, tr = B.mode === 'transfer', d0 = bkDerived(B);
    if (!B.date) E.date = 'Choisissez une date.';
    if (!/^\d{2}:\d{2}$/.test(B.time || '')) E.time = 'Indiquez l’heure de prise en charge.';
    if ((B.origin || '').trim().length < 2) E.origin = 'Indiquez le lieu de prise en charge.';
    if (tr && (B.destination || '').trim().length < 2) E.destination = 'Indiquez la destination.';
    if (!d0.big && !B.nPax) E.nPax = 'Indiquez le nombre exact de passagers.';
    if (tr && B.ret) {
      if (!B.ret_date || !B.ret_time) E.ret = 'Indiquez la date et l’heure de votre retour.';
      else if (B.date && B.ret_date + B.ret_time <= B.date + (B.time || '')) E.ret = 'Le retour doit être postérieur à l’aller.';
    }
    if (B.other && ((B.pax_name || '').trim().length < 2 || (B.pax_phone || '').replace(/\D/g, '').length < 8)) E.pax = 'Indiquez le nom et le téléphone du passager.';
    if (!S.me.contact.has_phone && (B.phone || '').replace(/\D/g, '').length < 8) E.phone = 'Indiquez un numéro joignable.';
    if (Object.keys(E).length) { set({ bkErr: E, bkMsg: 'Vérifiez les champs indiqués.' }); return; }
    B.step = 'recap'; S.bkErr = {}; S.bkMsg = ''; render(); try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (x) {}
  }
  function submitBk() {
    var B = S.bk, d = bkDerived(B), tr = B.mode === 'transfer';
    var X = B.mode === 'tour' ? excOf(B) : null;
    var hours = X ? X.h : !tr ? (B.dur === 'hour' ? B.madH : B.dur === 'half' ? 5 : 10) : 0;
    var lines = bkRecap(B, d).filter(function (r) { return ['Prise en charge', 'Destination', 'Date et heure'].indexOf(r[0]) < 0; }).map(function (r) { return r[0] + ' : ' + r[1]; });
    lines.push('Total indiqué : ' + (d.total ? fmtE(d.total) : 'tarif sur mesure'));
    var paxN = d.big ? B.gPax : B.nPax || 1;
    var pay = payOn() && d.total && !(S.bkQ && S.bkQ.invoice);
    if (S.bkQ && S.bkQ.nego && d.total) lines.push('Tarif négocié du compte');
    if (S.bkQ && S.bkQ.invoice) lines.push(S.account !== 'perso' ? 'Règlement : facture mensuelle de la société' : 'Règlement : en fin de mois, sur relevé');
    var body = { mode: X ? 'tour' : tr ? 'transfer' : 'hourly', date: B.date, time: B.time, origin: B.origin, destination: X ? (X.kind === 'excursion' ? 'Excursion · ' : 'City tour · ') + X.n : tr ? B.destination : 'Mise à disposition', hours: hours, passengers: paxN, luggage: B.bagS + B.bagC,
      flight: d.air ? B.flight : '', train: d.gare ? B.train : '', range: d.big ? 'p' : d.tier, for_other: !!B.other, pax_name: B.pax_name, pax_phone: B.pax_phone, pax_email: B.pax_email, note: B.note, phone: B.phone, locale: CL.lang, summary: lines };
    if (S.account !== 'perso') { body.account = S.account; if (!B.other && B.traveller) body.traveller = B.traveller; }
    if (pay) { body.pricing = pricingOf(B, d); body.expected_total = d.total; if (PAYTEST) body.paytest = 1; }
    set({ busy: true, bkMsg: '' });
    api('book', { method: 'POST', body: body }).then(function (j) {
      if (j.ok && j.checkout_url) { location.href = j.checkout_url; return; }
      if (j.ok) { S.busy = false; S.bk = null; S.bkQ = null; S.bkVoice = null; S.bkDone = { ref: j.reference || '', paid: false }; loadTrips(); try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (x) {} render(); return; }
      if (j.__status === 401) { set({ busy: false, view: 'login', me: null }); return; }
      if (j.__status === 409 && j.code === 'price_changed') { S.bkQ = null; B.step = 'form'; requote(); set({ busy: false, bkMsg: j.message }); return; }
      if (j.errors) { B.step = 'form'; set({ busy: false, bkErr: j.errors, bkMsg: 'Vérifiez les champs indiqués.' }); return; }
      set({ busy: false, bkMsg: j.message || 'L’envoi n’a pas abouti. Réessayez, ou écrivez-nous sur WhatsApp.' });
    }).catch(function () { set({ busy: false, bkMsg: 'Connexion interrompue. Réessayez, ou écrivez-nous sur WhatsApp.' }); });
  }
  function onBkClick(t) {
    var B = S.bk; if (!B) return false;
    if (t.dataset.bkfor) { readBk(); if (t.dataset.bkfor === 'guest') { B.other = true; } else { B.other = false; B.traveller = t.dataset.bkfor; } render(); return true; }
    if (t.dataset.bk) {
      var k = t.dataset.bk, v = t.dataset.v;
      if (v != null) {
        if (k === 'nPax') setPax(B, v === '8' ? Math.max(+B.gPax || 8, 8) : v); else B[k] = v;
        if (k === 'route') {
          var sug = ROUTE_PL[v] || [];
          if (v === 'cdgorly') { B.origin = PL.cdg[0]; B.destination = PL.orly[0]; geocode('origin'); geocode('destination'); }
          else if (sug.length && !kindOf(B.origin) && !kindOf(B.destination)) { B.destination = PL[sug[0]][0]; geocode('destination'); }
          else if (v === 'ville' || v === 'other') { if (kindOf(B.origin)) B.origin = ''; if (kindOf(B.destination)) B.destination = ''; geocode('origin'); geocode('destination'); }
        }
      } else {
        B[k] = !B[k];
        if (k === 'kidsOn' && B.kidsOn && !B.kids.length) B.kids = [3];
      }
      render(); requote(); return true;
    }
    if (t.dataset.bkstep) {
      var key = t.dataset.bkstep, dd = +t.dataset.d, lim = { madH: [3, 12], madD: [2, 21], gPax: [8, 120], bagS: [0, 20], bagC: [0, 20] }[key];
      B[key] = Math.max(lim[0], Math.min(lim[1], (+B[key] || 0) + (key === 'gPax' && B.gPax >= 20 ? dd * 5 : dd)));
      render(); requote(); return true;
    }
    var a = t.dataset.bkact;
    if (a === 'swap') { var o = B.origin, ol = B.origin_ll, op = B.origin_pc; B.origin = B.destination; B.origin_ll = B.destination_ll; B.origin_pc = B.destination_pc; B.destination = o; B.destination_ll = ol; B.destination_pc = op; render(); requote(); return true; }
    if (a === 'addkid') { B.kids.push(5); render(); return true; }
    if (a === 'delkid') { B.kids.splice(+t.dataset.i, 1); if (!B.kids.length) B.kidsOn = false; render(); return true; }
    if (a === 'edit') { B.step = 'form'; S.bkMsg = ''; render(); return true; }
    if (a === 'send') { if (!S.busy) submitBk(); return true; }
    return false;
  }
  // Chauffeur préféré : choisi parmi ceux qui ont déjà conduit le client.
  function pastChauffeurs() {
    var seen = {}, out = [];
    (S.trips || []).slice().sort(function (a, b) { return (b.date || '') < (a.date || '') ? -1 : 1; }).forEach(function (t) {
      var c = t.chauffeur; if (!c || !c.id || seen[c.id] || (t.upcoming && !rideDone(t))) return;
      seen[c.id] = 1; out.push(c);
    });
    return out;
  }
  function prefDriver() { var id = S.prefs && S.prefs.driver; if (!id) return null; return pastChauffeurs().filter(function (c) { return c.id === id; })[0] || { id: id, name: CL.en ? 'your chauffeur' : 'votre chauffeur' }; }
  function savePrefsNow(msg) {
    api('preferences', { method: 'POST', body: { prefs: S.prefs || {}, dates: S.dates } }).then(function (j) {
      if (j.ok) { var p = j.prefs || {}; if (Array.isArray(p)) p = {}; set({ prefs: p, prefsDirty: false, prefsMsg: { ok: true, t: msg } }); }
      else set({ prefsMsg: { ok: false, t: j.message || 'L’enregistrement n’a pas abouti. Réessayez.' } });
    });
  }
  function prefCard() {
    var list = pastChauffeurs(), cur = S.prefs && S.prefs.driver;
    var h = '<div class="es-card"><span class="es-k">Mon chauffeur préféré</span><p class="es-note">Choisissez un chauffeur qui vous a déjà conduit. À chaque réservation, la Maison le sollicite en premier ; s’il n’est pas disponible, un autre chauffeur de la Maison vous est confié.</p>';
    if (!list.length) return h + '<p class="es-note">Après votre premier trajet, vous pourrez choisir ici le chauffeur qui vous a conduit.</p></div>';
    return h + '<div class="es-chips">' + list.map(function (c) { return '<button type="button" class="es-chip" data-pref="driver" data-val="' + esc(c.id) + '" aria-pressed="' + (cur === c.id) + '">★ ' + esc(c.name) + (c.vehicle ? ' · ' + esc(c.vehicle) : '') + '</button>'; }).join('') + '</div></div>';
  }
  function secPrefs() {
    if (S.choices === 'off') return '<div class="es-card es-empty"><span class="es-serif">Vos préférences arrivent très bientôt</span><p>En attendant, dites-nous comment vous aimez voyager : la Maison le note pour chaque trajet.</p><a class="es-btn ghost" href="' + wa('Bonjour French Class Prestige, voici mes préférences à bord : ') + '" target="_blank" rel="noopener">Écrire à la Maison</a></div>';
    if (!S.choices) return '<p class="es-note">Chargement de vos préférences…</p>';
    var P = S.prefs || {}, h = '<div class="es-card"><span class="es-k">À bord, comme vous l’aimez</span><p class="es-note">Dites-le une fois. La Maison les transmet à chaque chauffeur, à chaque trajet. Visibles uniquement par votre chauffeur et la Maison.</p>';
    Object.keys(S.choices).forEach(function (k) {
      var g = S.choices[k];
      h += '<div style="display:flex;flex-direction:column;gap:8px;margin-top:6px"><span style="font-size:14px">' + esc(g[0]) + '</span><div class="es-chips">' +
        Object.keys(g[1]).map(function (v) { return '<button type="button" class="es-chip" data-pref="' + k + '" data-val="' + esc(v) + '" aria-pressed="' + (P[k] === v) + '">' + esc(g[1][v]) + '</button>'; }).join('') + '</div></div>';
    });
    h += '<label style="margin-top:8px">Un mot pour votre chauffeur (facultatif)<textarea name="note" maxlength="300" data-prefnote placeholder="Ex. siège avant reculé, arrêt fleuriste possible">' + esc(P.note || '') + '</textarea></label></div>';
    h += prefCard();
    var pl = places();
    h += '<div class="es-card"><span class="es-k">Mes adresses</span><p class="es-note">Proposées en un geste quand vous réservez. Ajoutez-en depuis l’écran Réserver.</p>' +
      (pl.length ? pl.map(function (p, i) { return '<div class="es-date"><span><b style="font-weight:500">' + esc(p.label) + '</b> · ' + esc(p.address) + '</span><button type="button" class="es-x" data-delplace="' + i + '" aria-label="Retirer ' + esc(p.label) + '">×</button></div>'; }).join('') : '<p class="es-note">Aucune adresse enregistrée pour le moment.</p>') + '</div>';
    h += '<div class="es-card"><span class="es-k">Les dates qui comptent</span><p class="es-note">Si vous voyagez avec nous ce jour-là, la Maison prévoit une attention discrète.</p>';
    h += (S.dates.length ? S.dates.map(function (d, i) { var p = d.date.split('-'); return '<div class="es-date"><span>' + esc(d.label) + '</span><span style="display:flex;align-items:center;gap:6px;color:var(--gold-t)">' + (+p[1]) + ' ' + MONTHS_L[+p[0] - 1] + '<button type="button" class="es-x" data-deldate="' + i + '" aria-label="Retirer ' + esc(d.label) + '">×</button></span></div>'; }).join('') : '') +
      (S.dates.length < 6 ? '<div class="es-adddate"><label>Occasion<input name="dlabel" maxlength="40" placeholder="Ex. Anniversaire de mariage"></label><label>Jour<select name="dday">' + Array.apply(null, Array(31)).map(function (_, i) { return '<option>' + (i + 1) + '</option>'; }).join('') + '</select></label><label>Mois<select name="dmonth">' + MONTHS_L.map(function (m, i) { return '<option value="' + (i + 1) + '">' + m + '</option>'; }).join('') + '</select></label><button type="button" class="es-btn ghost" data-act="adddate" style="height:46px">Ajouter</button></div>' : '');
    h += '</div>';
    h += '<div class="es-sticky"><button type="button" class="es-btn" data-act="saveprefs"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Enregistrement…' : 'Enregistrer') + '</button>' +
      (S.prefsMsg ? '<span class="' + (S.prefsMsg.ok ? 'es-ok' : 'es-err') + '" role="status">' + esc(S.prefsMsg.t) + '</span>' : (S.prefsDirty ? '<span class="es-note">Modifications non enregistrées</span>' : '')) + '</div>';
    return h;
  }

  /* « Mes envies » : ce qui oriente la Sélection de la Maison, en France comme à l'étranger. */
  var ENV_FALLBACK = { envies: { gastronomie: 'Gastronomie', culture: 'Culture et musées', bienetre: 'Bien-être', shopping: 'Shopping', nuit: 'Vie nocturne', nature: 'Nature et châteaux', famille: 'En famille', sport: 'Sport' },
    voyages: { weekend: 'Week-ends en France', etranger: 'Séjours à l’étranger', surmesure: 'Voyages sur mesure', croisiere: 'Croisières' }, moments: { soir: 'Soirée', journee: 'Journée', weekend: 'Week-end' }, budget: { 1: '€', 2: '€€', 3: '€€€' } };
  function envOpts() { return S.envOpts || ENV_FALLBACK; }
  function suggestOn() { return !S.prefs || S.prefs.suggest !== 'off'; }
  function myTrips() { var today = new Date().toISOString().slice(0, 10); return ((S.prefs && S.prefs.trips) || []).filter(function (t) { return (t.to || t.from) >= today; }); }
  function envChips(key) {
    var o = envOpts()[key] || {}, cur = (S.prefs && S.prefs[key]) || [];
    return '<div class="es-chips">' + Object.keys(o).map(function (v) { return '<button type="button" class="es-chip" data-envl="' + key + '" data-val="' + esc(v) + '" aria-pressed="' + (cur.indexOf(v) >= 0) + '">' + esc(o[v]) + '</button>'; }).join('') + '</div>';
  }
  function envSwitch(k, on, label, note) {
    return '<div class="es-row" style="gap:14px;align-items:center"><span style="display:flex;flex-direction:column;gap:4px;flex:1"><span style="font-size:14px">' + label + '</span><span class="es-note" style="font-size:12px">' + note + '</span></span>' +
      '<button type="button" class="es-sw" role="switch" aria-checked="' + on + '" data-envsw="' + k + '" aria-label="' + label + '"><i></i></button></div>';
  }
  var MONTHS_EN_L = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  function fmtDay(d) { var x = d.split('-'); return (+x[2]) + ' ' + (CL.en ? MONTHS_EN_L : MONTHS_L)[+x[1] - 1]; }
  function secEnvies() {
    if (S.choices === 'off' || (S.choices && !S.envOpts)) return '<div class="es-card es-empty"><span class="es-serif">Vos envies arrivent très bientôt</span><p>Dites-nous ce qui vous ferait plaisir : la Maison prépare une sélection pour vous.</p><a class="es-btn ghost" href="' + wa('Bonjour French Class Prestige, voici mes envies : ') + '" target="_blank" rel="noopener">Écrire à la Maison</a></div>';
    if (!S.choices) return '<p class="es-note">Chargement de vos envies…</p>';
    var P = S.prefs || {}, on = suggestOn(), today = new Date().toISOString().slice(0, 10), h = '';
    h += '<div class="es-card">' + envSwitch('suggest', on, 'Suggestions de la Maison', 'Des propositions choisies pour vous : tables, expériences, séjours. Vous pouvez les couper à tout moment.') + '</div>';
    if (on) {
      h += '<div class="es-card"><span class="es-k">Ce qui vous fait envie</span><p class="es-note">Choisissez librement, rien n’est obligatoire.</p>' + envChips('envies') + '</div>';
      h += '<div class="es-card"><span class="es-k">Voyages et séjours</span><p class="es-note">Avec nos agences et hôtels partenaires, en France et à l’étranger.</p>' + envChips('voyages') + '</div>';
      var bo = envOpts().budget || {};
      h += '<div class="es-card"><span class="es-k">Vos moments</span>' + envChips('moments') +
        '<span style="font-size:14px;margin-top:6px">Budget indicatif</span><div class="es-chips">' + Object.keys(bo).map(function (v) { return '<button type="button" class="es-chip" data-pref="budget" data-val="' + esc(v) + '" aria-pressed="' + (P.budget === v) + '">' + esc(bo[v]) + '</button>'; }).join('') + '</div></div>';
      var tl = myTrips();
      h += '<div class="es-card"><span class="es-k">Mes voyages</span><p class="es-note">' + (adrOn() ? 'Où serez-vous prochainement ? Même sans réservation chez nous, la Maison vous propose ses adresses sur place.' : 'Où serez-vous prochainement ? La Maison prépare votre arrivée et vos déplacements sur place.') + '</p>' +
        tl.map(function (t) { var i = (P.trips || []).indexOf(t); return '<div class="es-date"><span><b style="font-weight:500">' + esc(t.place) + '</b> · ' + fmtDay(t.from) + (t.to && t.to !== t.from ? ' – ' + fmtDay(t.to) : '') + '</span><button type="button" class="es-x" data-deltrip="' + i + '" aria-label="Retirer ' + esc(t.place) + '">×</button></div>'; }).join('') +
        (tl.length < 6 ? '<div class="es-adddate"><label>Destination<input name="tplace" maxlength="60" placeholder="Ex. Lisbonne, Courchevel, Dubaï"></label><label>Du<input type="date" name="tfrom" min="' + today + '"></label><label>Au<input type="date" name="tto" min="' + today + '"></label><button type="button" class="es-btn ghost" data-act="addtrip" style="height:46px">Ajouter</button></div>' : '') + '</div>';
      h += '<div class="es-card">' + envSwitch('here', P.here === 'on', 'Autour de moi', 'À l’ouverture de votre espace, la ville où vous vous trouvez oriente la sélection. Approximative, jamais enregistrée.') + '</div>';
    }
    h += '<div class="es-sticky"><button type="button" class="es-btn" data-act="saveprefs"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Enregistrement…' : 'Enregistrer') + '</button>' +
      (S.prefsMsg ? '<span class="' + (S.prefsMsg.ok ? 'es-ok' : 'es-err') + '" role="status">' + esc(S.prefsMsg.t) + '</span>' : (S.prefsDirty ? '<span class="es-note">Modifications non enregistrées</span>' : '')) + '</div>';
    return h;
  }
  /* Accueil : la Sélection de la Maison, discrète, que le client peut couper. */
  function selCard() {
    if (S.account !== 'perso' || !S.envOpts || !suggestOn()) return '';
    var P = S.prefs || {}, o = envOpts(), tl = myTrips(), ev = (P.envies || []).concat(P.voyages || []);
    var lab = ev.slice(0, 3).map(function (k) { return (o.envies || {})[k] || (o.voyages || {})[k] || ''; }).filter(Boolean);
    if (!ev.length && !tl.length) return '<button type="button" class="es-sel" data-sec="envies"><span class="es-k">La Sélection de la Maison</span><span class="t">Dites-nous vos envies</span><span class="es-meta">Tables, expériences, séjours : la Maison choisit pour vous.</span><i>›</i></button>';
    var t = tl[0], msg = 'Bonjour French Class Prestige, je souhaite recevoir votre sélection' + (t ? ' pour mon séjour à ' + t.place + ' (' + fmtDay(t.from) + ')' : '') + (lab.length ? ' · envies : ' + lab.join(', ') : '') + '.';
    return '<div class="es-sel"><span class="es-k">La Sélection de la Maison</span><span class="t">' + (t ? esc(t.place) + ' · ' + fmtDay(t.from) : 'Pour vous, cette semaine') + '</span>' +
      (lab.length ? '<span class="es-meta">' + esc(lab.join(' · ')) + '</span>' : '') +
      '<span class="es-row" style="gap:12px"><a class="es-link" href="' + wa(msg) + '" target="_blank" rel="noopener" style="color:var(--gold-t)">Recevoir ma sélection ›</a><button type="button" class="es-link" data-sec="envies" style="font-size:12px">Mes envies</button></span></div>';
  }

  /* ---------- Mes offres : les agences de voyages partenaires proposent leurs voyages à la Sélection de la Maison ----------
     Réservé aux comptes partenaires « Agence de voyages », rôles Direction et Réservations. La Maison relit chaque offre. */
  var OF_FUND = { agence: 'Votre agence', a_convenir: 'À convenir avec la Maison' };
  function offersOn() { var a = S.me && acc(); return !!a && a.kind === 'partner' && a.trade === 'agency' && ['partner_admin', 'partner_operator'].indexOf(a.role) >= 0; }
  function offersLoad() {
    var acct = S.account;
    S.of = { acct: acct, list: null, reqs: [], rq: null, ref: null, edit: null, err: {}, msg: '', ok: '' };
    api('agency-offers?account=' + encodeURIComponent(acct)).then(function (j) {
      if (!S.of || S.of.acct !== acct) return;
      if (j.ok) { S.of.list = j.offers || []; S.of.reqs = j.requests || []; S.of.ref = j; } else { S.of.list = []; S.of.msg = j.message || 'Vos offres sont indisponibles pour le moment.'; }
      render();
    }).catch(function () { if (S.of) { S.of.list = []; S.of.msg = 'Connexion interrompue.'; render(); } });
  }
  function ofReady() { if (!S.of || S.of.acct !== S.account) offersLoad(); return S.of; }
  function offersCard() {
    if (!offersOn()) return '';
    var o = ofReady(), L = o.list || [], pub = L.filter(function (x) { return x.status === 'published'; }).length, chg = L.filter(function (x) { return x.status === 'changes'; }).length;
    var meta = o.list === null ? 'Proposez vos séjours, week-ends et expériences.' : !L.length ? 'Proposez vos séjours : la Maison les présente à ses voyageurs, avec un tarif réservé à ses membres.' :
      (pub ? pub + ' publiée' + (pub > 1 ? 's' : '') : 'Aucune publiée') + ' · ' + L.length + ' au total' + (chg ? ' · ' + chg + ' à modifier' : '');
    return '<button type="button" class="es-sel" data-sec="offers"><span class="es-k">Mes offres</span><span class="t">' + (chg ? 'La Maison vous demande une modification' : 'Vos voyages dans la Sélection de la Maison') + '</span><span class="es-meta">' + esc(meta) + '</span><i>›</i></button>';
  }
  function ofEur(n) { return n ? fmtE(n) : '—'; }
  function ofTag(x) {
    var c = { 'En ligne': '#2f6b4f', 'Publiée': '#2f6b4f', 'En relecture': 'var(--gold-t)', 'Modification demandée': '#9a5b13', 'Refusée': '#8a2c2c', 'Expirée': '#9a5b13' }[x.state] || 'rgba(11,31,58,.7)';
    return '<span style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:' + c + '">' + esc(x.state) + '</span>';
  }
  function ofForm() {
    var o = S.of, R = o.ref || {}, f = o.edit, E = o.err || {}, A = f.advantages || {}, th = f.themes || [];
    var err = function (k) { return E[k] ? '<span class="es-err" style="font-size:12px;letter-spacing:0;text-transform:none">' + esc(E[k]) + '</span>' : ''; };
    var opts = function (L, v) { return Object.keys(L || {}).map(function (k) { return '<option value="' + esc(k) + '"' + (k === v ? ' selected' : '') + '>' + esc(L[k]) + '</option>'; }).join(''); };
    var min = new Date().toISOString().slice(0, 10);
    return '<form class="es-card" data-form="offer" novalidate onsubmit="return false">' +
      '<span class="es-k">' + (f.id ? 'Modifier l’offre' : 'Nouvelle offre') + '</span><h2>' + (f.id ? esc(f.title || 'Votre voyage') : 'Proposer un voyage') + '</h2>' +
      (f.status === 'changes' && f.message ? '<div class="es-todo" style="border-color:var(--gold)"><span class="es-k">Message de la Maison</span><span>' + esc(f.message) + '</span></div>' : '') +
      (f.status === 'published' ? '<p class="es-note">Cette offre est publiée. Si vous la modifiez, elle repasse en relecture et n’est plus présentée tant que la Maison ne l’a pas relue.</p>' : '') +
      '<div class="es-form">' +
      '<label class="full">Titre du voyage<input name="title" maxlength="90" value="' + esc(f.title) + '" placeholder="Ex. Entre fleuve et forêt">' + err('title') + '</label>' +
      '<label>Destination<input name="place" maxlength="80" value="' + esc(f.place || (R.destinations || {})[f.destination] || '') + '" placeholder="Ex. Bali, Indonésie · Toscane · Guyane">' + err('place') + '</label>' +
      '<label>Période<input name="period" maxlength="60" value="' + esc(f.period) + '" placeholder="Ex. août à décembre">' + err('period') + '</label>' +
      '<label>Nombre de nuits<input type="number" name="nights" min="1" max="60" inputmode="numeric" value="' + esc(f.nights || '') + '">' + err('nights') + '</label>' +
      '<label>Offre valable jusqu’au<input type="date" name="ends" min="' + min + '" value="' + esc(f.ends) + '">' + err('ends') + '</label>' +
      '<label>Tarif public par personne (€)<input name="price_public" inputmode="numeric" value="' + esc(f.price_public || '') + '" placeholder="Votre prix habituel">' + err('price_public') + '</label>' +
      '<label>Tarif membre par personne (€)<input name="price_member" inputmode="numeric" value="' + esc(f.price_member || '') + '" placeholder="Silver, Gold et Signature">' + err('price_member') + '</label>' +
      '<label class="full">Ce qui est inclus<textarea name="included" maxlength="900" placeholder="Vols, hébergement, repas, excursions…">' + esc(f.included) + '</textarea>' + err('included') + '</label>' +
      '<label class="full">Conditions (acompte, annulation)<textarea name="conditions" maxlength="900">' + esc(f.conditions) + '</textarea></label>' +
      '</div>' +
      '<span class="es-k" style="margin-top:6px">Un avantage par niveau de membre</span><p class="es-note" style="margin:0">Une attention qui fait la différence : surclassement, dîner, transfert… Le financement de chaque avantage se décide avec la Maison, offre par offre.</p><div class="es-form">' +
      Object.keys(R.levels || {}).map(function (l) { var a = A[l] || {}; return '<label>' + esc(R.levels[l]) + '<input name="adv_' + l + '" maxlength="120" value="' + esc(a.text) + '">' + err('adv_' + l) + '</label><label>Offert par<select name="fund_' + l + '">' + opts(OF_FUND, a.funder === 'maison' ? 'a_convenir' : (a.funder || 'agence')) + '</select></label>'; }).join('') + '</div>' +
      '<span class="es-k" style="margin-top:6px">Thèmes · deux au plus</span><div class="es-chips" style="flex-wrap:wrap">' +
      Object.keys(R.themes || {}).map(function (k) { return '<label class="es-check" style="margin:0 14px 6px 0"><input type="checkbox" name="theme" value="' + esc(k) + '"' + (th.indexOf(k) >= 0 ? ' checked' : '') + '><span>' + esc(R.themes[k]) + '</span></label>'; }).join('') + '</div>' + err('themes') +
      '<span class="es-k" style="margin-top:6px">Photos · ' + (f.photos || []).length + ' sur ' + (R.maxPhotos || 8) + '</span>' +
      '<div class="es-ofph">' + (f.photos || []).map(function (u, i) { return '<span><img src="' + esc(u) + '" alt="Photo ' + (i + 1) + ' de l’offre" loading="lazy"><button type="button" data-act="of-delph" data-i="' + i + '" aria-label="Retirer la photo ' + (i + 1) + '">✕</button>' + (i === 0 ? '<b>Couverture</b>' : '') + '</span>'; }).join('') +
      ((f.photos || []).length < (R.maxPhotos || 8) ? '<label class="es-ofadd">' + (o.up ? esc(o.up) : '+ Ajouter des photos') + '<input type="file" name="ofphoto" accept="image/jpeg,image/png,image/webp" multiple hidden' + (o.up ? ' disabled' : '') + '></label>' : '') + '</div>' + err('photos') +
      (o.upErr ? '<p class="es-err" role="alert" style="margin:0">' + esc(o.upErr) + '</p>' : '') +
      '<p class="es-note" style="font-size:12px;margin:0">' + esc(R.photoRules || '') + ' La première photo sert de couverture.</p>' +
      '<div class="es-form"><label class="full">Lien vidéo (facultatif)<input name="video" inputmode="url" value="' + esc(f.video || '') + '" placeholder="https://youtu.be/… ou https://vimeo.com/…">' + err('video') +
      '<span class="es-note" style="font-size:12px;letter-spacing:0;text-transform:none">' + esc(R.videoRules || '') + '</span></label></div>' +
      '<p class="es-note" style="font-size:12px">Le tarif membre est inférieur au tarif que vous pratiquez partout ailleurs pour ce voyage. Chaque offre est présentée avec la mention « Voyage proposé avec ' + esc(acc().name) + ', agence immatriculée Atout France ».</p>' +
      (o.msg ? '<p class="es-err" role="alert">' + esc(o.msg) + '</p>' : '') +
      '<div class="es-row" style="justify-content:flex-start;flex-wrap:wrap;gap:10px"><button type="button" class="es-btn" data-act="of-submit"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Envoi…' : 'Soumettre à la Maison') + '</button>' +
      '<button type="button" class="es-btn ghost" data-act="of-save"' + (S.busy ? ' disabled' : '') + '>Enregistrer le brouillon</button><button type="button" class="es-btn ghost" data-act="of-cancel">Annuler</button></div></form>';
  }
  function ofRead() {
    var F = root.querySelector('[data-form="offer"]'), v = function (n) { var x = F && F.querySelector('[name="' + n + '"]'); return x ? x.value : ''; }, adv = {};
    Object.keys((S.of.ref || {}).levels || {}).forEach(function (l) { adv[l] = { text: v('adv_' + l), funder: v('fund_' + l) }; });
    return { title: v('title'), place: v('place'), video: v('video'), period: v('period'), nights: v('nights'), ends: v('ends'), price_public: v('price_public'), price_member: v('price_member'),
      included: v('included'), conditions: v('conditions'), advantages: adv, photos: ((S.of.edit || {}).photos || []).slice(),
      themes: F ? [].slice.call(F.querySelectorAll('[name="theme"]:checked')).map(function (x) { return x.value; }) : [] };
  }
  function ofKeep() { if (S.of && S.of.edit && root.querySelector('[data-form="offer"]')) S.of.edit = Object.assign({}, S.of.edit, ofRead()); }
  function ofUpload(files) {
    var o = S.of, R = o.ref || {}, max = R.maxPhotos || 8, list = [].slice.call(files || []), i = 0, errs = [];
    ofKeep();
    list = list.slice(0, Math.max(0, max - (o.edit.photos || []).length));
    if (!list.length) return;
    var next = function () {
      if (i >= list.length) { o.up = ''; o.upErr = errs.join(' '); render(); return; }
      var file = list[i++];
      o.up = 'Envoi ' + i + ' sur ' + list.length + '…'; render();
      if (file.size > (R.photoMaxMb || 10) * 1048576) { errs.push(file.name + ' : trop lourde (' + (R.photoMaxMb || 10) + ' Mo au plus).'); next(); return; }
      var fd = new FormData(); fd.append('photo', file); fd.append('account', S.account);
      fetch(API + 'agency-offers/photo', { method: 'POST', credentials: 'same-origin', headers: { 'X-FCP-Upload': '1' }, body: fd })
        .then(function (r) { return r.json().catch(function () { return {}; }); })
        .then(function (j) { if (j && j.ok && j.url) { o.edit.photos = (o.edit.photos || []).concat([j.url]); } else { errs.push(file.name + ' : ' + ((j && j.message) || 'envoi impossible.')); } next(); })
        .catch(function () { errs.push(file.name + ' : connexion interrompue.'); next(); });
    };
    o.upErr = ''; next();
  }
  function ofSend(action) {
    var o = S.of, body = { account: S.account, action: action, offer: ofRead() };
    if (o.edit && o.edit.id) body.id = o.edit.id;
    o.edit = Object.assign({}, o.edit, body.offer);
    S.busy = true; o.msg = ''; o.err = {}; render();
    api('agency-offers', { method: 'POST', body: body }).then(function (j) {
      S.busy = false;
      if (j.ok) { o.list = j.offers || []; o.reqs = j.requests || o.reqs; o.ref = j; o.edit = null; o.ok = action === 'submit' ? 'Votre offre est entre les mains de la Maison. Elle la relit et vous répond par e-mail.' : 'Brouillon enregistré.'; render(); window.scrollTo(0, 0); return; }
      if (j.id) o.edit.id = j.id;
      o.err = j.errors || {}; o.msg = j.message || 'Enregistrement impossible.'; render();
    }).catch(function () { S.busy = false; o.msg = 'Connexion interrompue.'; render(); });
  }
  /* Demandes de voyage reçues par l'agence : proposition, sans suite, réservation confirmée. */
  function rqDate(iso) { var d = new Date(iso); return isNaN(d) ? '' : d.getDate() + ' ' + MONTHS_L[d.getMonth()] + ' à ' + ('0' + d.getHours()).slice(-2) + ' h ' + ('0' + d.getMinutes()).slice(-2); }
  function rqCard(x) {
    var o = S.of, open = o.rq && o.rq.id === x.id ? o.rq : null, E = (open && open.err) || {};
    var err = function (k) { return E[k] ? '<span class="es-err" style="font-size:12px;letter-spacing:0;text-transform:none">' + esc(E[k]) + '</span>' : ''; };
    var tone = { sent: '#9a5b13', accepted: '#9a5b13', booked: '#2f6b4f', paid: '#2f6b4f', proposed: 'var(--gold-t)' }[x.status] || 'rgba(11,31,58,.6)';
    var h = '<div class="es-card"><div class="es-row" style="justify-content:space-between;flex-wrap:wrap;gap:6px"><span style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:' + tone + '">' + esc(x.label) + (x.late ? ' · en retard' : '') + '</span><span class="es-note" style="font-size:12px">Reçue le ' + esc(rqDate(x.at)) + '</span></div>' +
      '<span class="es-serif">' + esc(x.title) + '</span><span class="es-note">' + esc([x.place, x.nights ? x.nights + ' nuits' : ''].filter(Boolean).join(' · ')) + '</span>' +
      x.lines.map(function (l) { return '<span style="font-size:14px">' + esc(l) + '</span>'; }).join('');
    if (x.status === 'sent') h += '<span class="es-note" style="font-size:12px">Réponse attendue avant le ' + esc(rqDate(x.due)) + '. Les coordonnées du voyageur vous sont transmises dès qu’il accepte votre proposition.</span>';
    if (x.proposal && (x.status === 'proposed' || x.status === 'accepted')) h += '<div class="es-todo" style="background:#faf7f0"><span class="es-k">Votre proposition · ' + esc(fmtE(Math.round(x.proposal.price))) + '</span><span style="font-size:14px;white-space:pre-line">' + esc(x.proposal.message) + '</span><span class="es-meta">Valable jusqu’au ' + esc(fmtDate(x.proposal.until)) + ' · la Maison la présente au voyageur</span></div>';
    if (x.client) h += '<div class="es-todo" style="border-color:var(--gold)"><span class="es-k">Le voyageur</span><span>' + esc(x.client.name) + '</span><span class="es-meta">' + esc([x.client.email, x.client.phone].filter(Boolean).join(' · ')) + '</span>' + (x.status === 'accepted' ? '<span class="es-meta">Contactez-le pour le contrat et le règlement du voyage : votre agence vend et facture le voyage.</span>' : '') + '</div>';
    if (x.reason) h += '<span class="es-note">Motif : ' + esc(x.reason) + '</span>';
    if (x.booked) h += '<span style="font-size:14px">Voyage réservé : <b style="font-weight:500">' + esc(fmtE(Math.round(x.booked.amount))) + '</b>' + (x.commission && x.commission.amount ? ' · commission de la Maison ' + esc(fmtE(Math.round(x.commission.amount))) + (x.commission.state === 'received' ? ' (réglée)' : ' (à régler)') : '') + '</span>';
    if (open && open.mode === 'propose') {
      h += '<div class="es-form" data-form="rq"><label class="full">Votre proposition<textarea name="message" maxlength="1500" placeholder="Programme, dates possibles, hébergement, ce qui est inclus et ce qui ne l’est pas…">' + esc(open.message || (x.proposal ? x.proposal.message : '')) + '</textarea>' + err('message') + '</label>' +
        '<label>Prix total pour ces voyageurs (€)<input name="price" inputmode="numeric" value="' + esc(open.price || (x.proposal ? x.proposal.price : '')) + '">' + err('price') + '</label>' +
        '<label>Valable jusqu’au<input type="date" name="until" value="' + esc(open.until || (x.proposal ? x.proposal.until : '')) + '">' + err('until') + '</label></div>' +
        '<div class="es-row" style="justify-content:flex-start;gap:10px;flex-wrap:wrap"><button type="button" class="es-btn" data-act="of-rqsend" data-op="propose"' + (S.busy ? ' disabled' : '') + '>Envoyer la proposition</button><button type="button" class="es-btn ghost" data-act="of-rq" data-id="">Annuler</button></div>';
    } else if (open && open.mode === 'decline') {
      h += '<div class="es-form" data-form="rq"><label class="full">Motif<input name="reason" maxlength="400" placeholder="Complet aux dates demandées, voyage plus proposé…">' + err('reason') + '</label></div>' +
        '<div class="es-row" style="justify-content:flex-start;gap:10px"><button type="button" class="es-btn" data-act="of-rqsend" data-op="decline">Confirmer</button><button type="button" class="es-btn ghost" data-act="of-rq" data-id="">Annuler</button></div>';
    } else if (open && open.mode === 'booked') {
      h += '<div class="es-form" data-form="rq"><label class="full">Montant total du voyage réservé (€)<input name="amount" inputmode="numeric">' + err('amount') + '</label></div>' +
        '<div class="es-row" style="justify-content:flex-start;gap:10px"><button type="button" class="es-btn" data-act="of-rqsend" data-op="booked">Confirmer la réservation</button><button type="button" class="es-btn ghost" data-act="of-rq" data-id="">Annuler</button></div>';
    } else if (x.status === 'sent' || x.status === 'proposed') {
      h += '<div class="es-row" style="justify-content:flex-start;gap:14px;flex-wrap:wrap"><button type="button" class="es-btn" data-act="of-rq" data-id="' + esc(x.id) + '" data-mode="propose">' + (x.status === 'sent' ? 'Faire une proposition' : 'Modifier la proposition') + '</button><button type="button" class="es-link" data-act="of-rq" data-id="' + esc(x.id) + '" data-mode="decline" style="color:var(--navy)">Je ne peux pas donner suite</button></div>';
    } else if (x.status === 'accepted') {
      h += '<div class="es-row" style="justify-content:flex-start"><button type="button" class="es-btn" data-act="of-rq" data-id="' + esc(x.id) + '" data-mode="booked">Le voyage est réservé</button></div>';
    }
    if (open && open.msg) h += '<p class="es-err" role="alert">' + esc(open.msg) + '</p>';
    return h + '</div>';
  }
  function rqSend(op) {
    var o = S.of, F = root.querySelector('[data-form="rq"]'), v = function (n) { var x = F && F.querySelector('[name="' + n + '"]'); return x ? x.value : ''; };
    var body = { account: S.account, action: 'req', rid: o.rq.id, op: op, message: v('message'), price: v('price'), until: v('until'), reason: v('reason'), amount: v('amount') };
    o.rq.message = body.message; o.rq.price = body.price; o.rq.until = body.until;
    S.busy = true; o.rq.err = {}; o.rq.msg = ''; render();
    api('agency-offers', { method: 'POST', body: body }).then(function (j) {
      S.busy = false;
      if (j.ok) { o.list = j.offers || []; o.reqs = j.requests || []; o.ref = j; o.rq = null; o.ok = { propose: 'Proposition envoyée : la Maison la présente au voyageur.', decline: 'Demande close. Merci pour votre réponse.', booked: 'Réservation confirmée. Merci !' }[op]; render(); window.scrollTo(0, 0); return; }
      o.rq.err = j.errors || {}; o.rq.msg = j.message || 'Envoi impossible.'; render();
    }).catch(function () { S.busy = false; o.rq.msg = 'Connexion interrompue.'; render(); });
  }
  function rqSection() {
    var R = (S.of && S.of.reqs) || [];
    if (!R.length) return '';
    var act = R.filter(function (x) { return /sent|proposed|accepted/.test(x.status); }), done = R.filter(function (x) { return !/sent|proposed|accepted/.test(x.status); });
    return '<span class="es-k8" style="margin:8px 0 0">Demandes de voyage · ' + act.length + ' en cours</span><div class="es-grid">' + act.concat(done.slice(0, 6)).map(rqCard).join('') + '</div><span class="es-k8" style="margin:8px 0 0">Vos offres</span>';
  }
  function secOffers() {
    var o = ofReady(), h = '<div class="es-pg"><button type="button" class="es-back" data-sec="home">‹ Accueil</button><h1>Mes offres</h1>';
    if (o.edit) return h + ofForm() + '</div>';
    if (o.ok) h += '<div class="es-card gold"><span class="es-serif">' + esc(o.ok) + '</span></div>';
    h += '<div class="es-row"><span class="es-note">Vos séjours, week-ends et expériences, présentés par la Maison à ses voyageurs, avec un tarif réservé à ses membres. La Maison relit chaque offre avant de la publier.</span><button type="button" class="es-btn" data-act="of-new">Proposer un voyage</button></div>';
    if (o.list === null) return h + '<p class="es-note">Chargement…</p></div>';
    if (o.msg) h += '<p class="es-err" role="alert">' + esc(o.msg) + '</p>';
    if (!o.list.length) return h + rqSection() + '<div class="es-card es-empty"><span class="es-serif">Aucune offre pour le moment</span><p>Proposez un premier voyage : un titre, ce qui est inclus, vos deux tarifs et un avantage par niveau de membre.</p></div></div>';
    var D = (o.ref && o.ref.destinations) || {};
    h += rqSection();
    h += '<div class="es-grid">' + o.list.map(function (x) {
      var canEdit = x.status !== 'review';
      return '<div class="es-card"><div class="es-row" style="justify-content:space-between">' + ofTag(x) + (x.requests ? '<span class="es-note" style="font-size:12px">' + x.requests + ' demande' + (x.requests > 1 ? 's' : '') + '</span>' : '') + '</div>' +
        '<span class="es-serif">' + esc(x.title || 'Sans titre') + '</span><span class="es-note">' + esc([x.place || D[x.destination], x.nights ? x.nights + ' nuits' : '', x.period].filter(Boolean).join(' · ')) + '</span>' +
        '<span class="es-note">Public ' + ofEur(x.price_public) + ' · <b style="color:var(--gold-t)">Membre ' + ofEur(x.price_member) + '</b></span>' +
        (x.commission ? '<span class="es-note" style="font-size:12px">Commission convenue : ' + esc(x.commission) + '</span>' : '') +
        (x.status === 'changes' && x.message ? '<p class="es-note" style="border-left:2px solid var(--gold);padding-left:10px">' + esc(x.message) + '</p>' : '') +
        (x.status === 'refused' && x.message ? '<p class="es-note">' + esc(x.message) + '</p>' : '') +
        (x.status === 'review' ? '<span class="es-note" style="font-size:12px">La Maison relit votre offre.</span>' : '') +
        (canEdit ? '<button type="button" class="es-link" data-act="of-edit" data-id="' + esc(x.id) + '" style="align-self:flex-start;color:var(--gold-t)">' + (x.status === 'changes' ? 'Modifier et soumettre ›' : x.status === 'draft' ? 'Compléter ›' : 'Modifier ›') + '</button>' : '') + '</div>';
    }).join('') + '</div></div>';
    return h;
  }

  /* ---------- Carnets de voyage : le voyage du client de l'agence, à son nom, sur son téléphone ----------
     Comptes partenaires, rôles Direction et Réservations. Les trajets viennent des dossiers et restent à jour ;
     l'agence ajoute hôtels, réservations, expériences, vols. Le voyageur l'ouvre par un lien, sans compte. */
  function booksOn() { var a = S.me && acc(); return !!a && a.kind === 'partner' && ['partner_admin', 'partner_operator'].indexOf(a.role) >= 0; }
  function booksLoad() {
    var acct = S.account;
    S.bk = { acct: acct, list: null, trav: [], kinds: {}, edit: null, pick: false, err: {}, msg: '', ok: '' };
    api('travel-books?account=' + encodeURIComponent(acct)).then(function (j) {
      if (!S.bk || S.bk.acct !== acct) return;
      if (j.ok) { S.bk.list = j.books || []; S.bk.trav = j.travellers || []; S.bk.kinds = j.kinds || {}; } else { S.bk.list = []; S.bk.msg = j.message || 'Vos carnets sont indisponibles pour le moment.'; }
      render();
    }).catch(function () { if (S.bk) { S.bk.list = []; S.bk.msg = 'Connexion interrompue.'; render(); } });
  }
  function bkReady() { if (!S.bk || S.bk.acct !== S.account) booksLoad(); return S.bk; }
  function bkSpan(b) {
    var d = [];
    (b.steps || []).forEach(function (s) { if (s.date) d.push(s.date); });
    (b.hotels || []).forEach(function (h) { if (h.from) d.push(h.from); });
    (S.trips || []).forEach(function (t) { if ((b.refs || []).indexOf(t.reference) >= 0 && t.date) d.push(t.date); });
    d.sort();
    return d.length ? (d[0] === d[d.length - 1] ? fmtDay(d[0]) : fmtDay(d[0]) + ' → ' + fmtDay(d[d.length - 1])) : '';
  }
  function booksCard() {
    if (!booksOn()) return '';
    var b = bkReady(), L = b.list || [];
    return '<button type="button" class="es-sel" data-sec="books"><span class="es-k">Carnets de voyage</span><span class="t">' + (L.length ? L.length + ' carnet' + (L.length > 1 ? 's' : '') + ' remis à vos clients' : 'Le voyage de vos clients, à votre nom') + '</span><span class="es-meta">Programme jour par jour, chauffeurs, hôtels et réservations, sur leur téléphone.</span><i>›</i></button>';
  }
  function bkShare(b) {
    return 'Bonjour, voici votre carnet de voyage « ' + b.title + ' » : programme jour par jour, chauffeurs, hôtels et réservations. Il se met à jour à chaque changement. ' + b.url;
  }
  function bkRow(kind, i, x) {
    var K = S.bk.kinds || {}, del = '<button type="button" class="es-link" data-act="bk-del' + kind + '" data-i="' + i + '" style="align-self:flex-end;font-size:12px">Retirer</button>';
    if (kind === 'h') return '<div class="es-card" data-bkh="' + i + '" style="gap:8px;background:#faf7f0"><div class="es-form">' +
      '<label class="full">Hôtel<input name="name" maxlength="80" value="' + esc(x.name) + '" placeholder="Ex. Hôtel Plaza Athénée"></label>' +
      '<label class="full">Précision<input name="detail" maxlength="90" value="' + esc(x.detail) + '" placeholder="Ex. Paris 8e · Chambre Deluxe"></label>' +
      '<label>Arrivée<input type="date" name="from" value="' + esc(x.from) + '"></label><label>Nuits<input type="number" name="nights" min="1" max="30" value="' + esc(x.nights || 1) + '"></label></div>' + del + '</div>';
    return '<div class="es-card" data-bks="' + i + '" style="gap:8px;background:#faf7f0"><div class="es-form">' +
      '<label>Date<input type="date" name="date" value="' + esc(x.date) + '"></label><label>Heure<input type="time" name="time" value="' + esc(x.time) + '"></label>' +
      '<label>Type<select name="kind">' + Object.keys(K).map(function (k) { return '<option value="' + k + '"' + (k === (x.kind || 'table') ? ' selected' : '') + '>' + esc(K[k]) + '</option>'; }).join('') + '</select></label>' +
      '<label class="es-check" style="align-self:end"><input type="checkbox" name="inc"' + (x.inc ? ' checked' : '') + '><span>Inclus dans le voyage</span></label>' +
      '<label class="full">Titre<input name="title" maxlength="90" value="' + esc(x.title) + '" placeholder="Ex. Dîner au Grand Café"></label>' +
      '<label class="full">Adresse ou lieu<input name="place" maxlength="140" value="' + esc(x.place) + '" placeholder="Ex. 1 place Clemenceau, 75008 Paris"></label>' +
      '<label class="full">Note pour le voyageur<input name="note" maxlength="400" value="' + esc(x.note) + '" placeholder="Ex. Tenue chic, table garantie 15 minutes"></label>' +
      '<label class="full">Conditions d’annulation<input name="policy" maxlength="300" value="' + esc(x.policy) + '" placeholder="Ex. Annulation au plus tard 24 h avant. Au-delà : 50 € par personne."></label>' +
      '<label>Contact sur place<input name="cname" maxlength="50" value="' + esc((x.contact || {}).name) + '" placeholder="Ex. Camille, votre guide"></label><label>Son téléphone<input name="cphone" inputmode="tel" value="' + esc((x.contact || {}).phone) + '"></label>' +
      '</div>' + del + '</div>';
  }
  function bkRead() {
    var F = root.querySelector('[data-form="book"]'), e = S.bk.edit;
    if (!F) return e;
    var v = function (el, n) { var x = el.querySelector('[name="' + n + '"]'); return x ? (x.type === 'checkbox' ? x.checked : x.value) : ''; };
    return Object.assign({}, e, {
      title: v(F, 'title'), travellers: v(F, 'travellers'), cities: v(F, 'cities'), welcome: v(F, 'welcome'),
      advisor: { name: v(F, 'aname'), phone: v(F, 'aphone') },
      refs: [].slice.call(F.querySelectorAll('[name="ref"]:checked')).map(function (x) { return x.value; }),
      hotels: [].slice.call(F.querySelectorAll('[data-bkh]')).map(function (r) { return { name: v(r, 'name'), detail: v(r, 'detail'), from: v(r, 'from'), nights: v(r, 'nights') }; }),
      steps: [].slice.call(F.querySelectorAll('[data-bks]')).map(function (r, i) { var o = (e.steps || [])[i] || {}; return { id: o.id || '', date: v(r, 'date'), time: v(r, 'time'), kind: v(r, 'kind'), inc: v(r, 'inc'), title: v(r, 'title'), place: v(r, 'place'), note: v(r, 'note'), policy: v(r, 'policy'), contact: { name: v(r, 'cname'), role: '', phone: v(r, 'cphone') } }; })
    });
  }
  function bkKeep() { if (S.bk && S.bk.edit && root.querySelector('[data-form="book"]')) S.bk.edit = bkRead(); }
  function bkForm() {
    var b = S.bk, f = b.edit, E = b.err || {}, a = acc();
    var err = function (k) { return E[k] ? '<span class="es-err" style="font-size:12px;letter-spacing:0;text-transform:none">' + esc(E[k]) + '</span>' : ''; };
    var otherErr = Object.keys(E).filter(function (k) { return /^(step|hotel|advisor)/.test(k); }).map(function (k) { return E[k]; });
    var mineRefs = {}; (S.trips || []).forEach(function (t) { if (t.kind !== 'project') mineRefs[t.reference] = t; });
    var refList = (f.pool || []).concat((f.refs || []).filter(function (r) { return (f.pool || []).indexOf(r) < 0; }));
    return '<form class="es-card" data-form="book" novalidate onsubmit="return false">' +
      '<span class="es-k">' + (f.id ? 'Modifier le carnet' : 'Nouveau carnet') + '</span><h2>' + esc(f.title || 'Le carnet de voyage de votre client') + '</h2>' +
      '<p class="es-note">Vos trajets avec chauffeur s’y placent d’eux-mêmes et restent à jour : heure, chauffeur, véhicule. Ajoutez les hôtels et les étapes que vous avez réservés. Le carnet porte le nom de ' + esc(a.name) + '.</p>' +
      '<div class="es-form">' +
      '<label class="full">Titre du voyage<input name="title" maxlength="90" value="' + esc(f.title) + '" placeholder="Ex. Votre voyage de noces en France">' + err('title') + '</label>' +
      '<label>Pour<input name="travellers" maxlength="90" value="' + esc(f.travellers) + '" placeholder="Ex. Clara et Thomas Whitfield">' + err('travellers') + '</label>' +
      '<label>Étapes du voyage<input name="cities" maxlength="200" value="' + esc(Array.isArray(f.cities) ? f.cities.join(', ') : (f.cities || '')) + '" placeholder="Ex. Paris, Bordeaux, Courchevel"></label>' +
      '<label class="full">Mot d’accueil (facultatif)<textarea name="welcome" maxlength="400" placeholder="Quelques mots pour vos voyageurs">' + esc(f.welcome) + '</textarea></label>' +
      '<label>Votre conseiller<input name="aname" maxlength="60" value="' + esc((f.advisor || {}).name) + '" placeholder="Prénom"></label>' +
      '<label>Son téléphone (WhatsApp)<input name="aphone" inputmode="tel" value="' + esc((f.advisor || {}).phone) + '" placeholder="+33 6 …">' + err('advisor') + '</label></div>' +
      '<span class="es-k" style="margin-top:6px">Trajets avec chauffeur · ' + (f.refs || []).length + '</span>' +
      (refList.length ? '<div style="display:flex;flex-direction:column;gap:6px">' + refList.map(function (r) { var t = mineRefs[r]; return '<label class="es-check" style="margin:0"><input type="checkbox" name="ref" value="' + esc(r) + '"' + ((f.refs || []).indexOf(r) >= 0 ? ' checked' : '') + '><span>' + esc(t ? fmtDate(t.date, t.time) + ' · ' + (t.origin || '') + ' → ' + (t.destination || '') : r) + '</span></label>'; }).join('') + '</div>' : '<p class="es-note" style="margin:0">Aucun trajet pour ce voyageur : réservez-les depuis « Réserver pour un client », ils apparaîtront ici.</p>') +
      '<span class="es-k" style="margin-top:6px">Hôtels · ' + (f.hotels || []).length + '</span>' + (f.hotels || []).map(function (x, i) { return bkRow('h', i, x); }).join('') +
      '<button type="button" class="es-link" data-act="bk-addh" style="align-self:flex-start;color:var(--gold-t)">+ Ajouter un hôtel</button>' +
      '<span class="es-k" style="margin-top:6px">Étapes · réservations, expériences, vols · ' + (f.steps || []).length + '</span>' + (f.steps || []).map(function (x, i) { return bkRow('s', i, x); }).join('') +
      '<button type="button" class="es-link" data-act="bk-adds" style="align-self:flex-start;color:var(--gold-t)">+ Ajouter une étape</button>' +
      (otherErr.length ? '<p class="es-err" role="alert">' + otherErr.map(esc).join('<br>') + '</p>' : '') +
      (b.msg ? '<p class="es-err" role="alert">' + esc(b.msg) + '</p>' : '') +
      '<div class="es-row" style="justify-content:flex-start;flex-wrap:wrap;gap:10px"><button type="button" class="es-btn" data-act="bk-save"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Enregistrement…' : f.id ? 'Enregistrer' : 'Créer le carnet') + '</button>' +
      '<button type="button" class="es-btn ghost" data-act="bk-cancel">Annuler</button>' + (f.id ? '<button type="button" class="es-link" data-act="bk-remove" style="margin-left:auto">Supprimer le carnet</button>' : '') + '</div></form>';
  }
  function bkSend() {
    var b = S.bk, f = bkRead(), body = { account: S.account, action: f.id ? 'save' : 'create', book: f, refs: f.refs || [] };
    if (f.id) body.id = f.id;
    b.edit = f; S.busy = true; b.msg = ''; b.err = {}; render();
    api('travel-books', { method: 'POST', body: body }).then(function (j) {
      S.busy = false;
      if (j.ok) { b.list = j.books || []; b.trav = j.travellers || b.trav; b.edit = null; b.ok = f.id ? 'Carnet enregistré. Votre client voit les changements à sa prochaine ouverture.' : 'Carnet créé. Envoyez le lien à votre client.'; b.okId = j.saved || ''; render(); window.scrollTo(0, 0); return; }
      b.err = j.errors || {}; b.msg = j.message || 'Enregistrement impossible.'; render();
    }).catch(function () { S.busy = false; b.msg = 'Connexion interrompue.'; render(); });
  }
  function secBooks() {
    var b = bkReady(), h = '<div class="es-pg"><button type="button" class="es-back" data-sec="home">‹ Accueil</button><h1>Carnets de voyage</h1>';
    if (b.edit) return h + bkForm() + '</div>';
    if (b.pick) {
      h += '<p class="es-note">Pour quel voyageur ? Ses trajets avec chauffeur s’ajoutent au carnet.</p><div class="es-grid">' + b.trav.map(function (g, i) {
        return '<button type="button" class="es-sel" data-act="bk-pick" data-i="' + i + '"><span class="es-k">' + g.count + ' trajet' + (g.count > 1 ? 's' : '') + '</span><span class="t">' + esc(g.traveller) + '</span><span class="es-meta">' + esc(g.from === g.to ? fmtDay(g.from) : fmtDay(g.from) + ' → ' + fmtDay(g.to)) + '</span><i>›</i></button>';
      }).join('') + '<button type="button" class="es-sel" data-act="bk-pick" data-i="-1"><span class="es-k">Sans trajet pour l’instant</span><span class="t">Commencer un carnet vide</span><span class="es-meta">Vous ajouterez les trajets dès qu’ils sont réservés.</span><i>›</i></button></div>' +
        '<button type="button" class="es-btn ghost" data-act="bk-cancel" style="align-self:flex-start">Annuler</button></div>';
      return h;
    }
    if (b.ok) h += '<div class="es-card gold"><span class="es-serif">' + esc(b.ok) + '</span></div>';
    h += '<div class="es-row"><span class="es-note">Chaque voyageur reçoit son voyage à votre nom, jour par jour : chauffeurs, hôtels, réservations et conditions. Il l’ouvre par un lien, sans rien installer, et le carnet se met à jour à chaque changement.</span><button type="button" class="es-btn" data-act="bk-new">Créer un carnet</button></div>';
    if (b.list === null) return h + '<p class="es-note">Chargement…</p></div>';
    if (b.msg) h += '<p class="es-err" role="alert">' + esc(b.msg) + '</p>';
    if (!b.list.length) return h + '<div class="es-card es-empty"><span class="es-serif">Aucun carnet pour le moment</span><p>Créez le premier à partir des trajets d’un de vos clients, puis ajoutez ses hôtels et ses réservations.</p><a class="es-link" href="/carnet-exemple/?vue=agence" target="_blank" rel="noopener" style="color:var(--gold-t)">Voir un exemple de carnet ›</a></div></div>';
    h += '<div class="es-grid">' + b.list.map(function (x) {
      var span = bkSpan(x);
      return '<div class="es-card"' + (b.okId === x.id ? ' style="border-color:var(--gold)"' : '') + '><span class="es-k">' + esc(span || 'Dates à venir') + '</span><span class="es-serif">' + esc(x.title) + '</span><span class="es-note">Pour ' + esc(x.travellers) + ' · ' + (x.refs || []).length + ' trajet' + ((x.refs || []).length > 1 ? 's' : '') + ' · ' + (x.hotels || []).length + ' hôtel' + ((x.hotels || []).length > 1 ? 's' : '') + ' · ' + (x.steps || []).length + ' étape' + ((x.steps || []).length > 1 ? 's' : '') + '</span>' +
        (x.opened_at ? '<span class="es-note" style="font-size:12px">Ouvert par le voyageur</span>' : '<span class="es-note" style="font-size:12px">Pas encore ouvert par le voyageur</span>') +
        '<div class="es-row" style="justify-content:flex-start;gap:12px;flex-wrap:wrap"><a class="es-btn" href="' + esc(x.url) + '" target="_blank" rel="noopener">Ouvrir</a>' +
        '<a class="es-btn ghost" href="https://wa.me/?text=' + encodeURIComponent(bkShare(x)) + '" target="_blank" rel="noopener">Envoyer par WhatsApp</a>' +
        '<button type="button" class="es-link" data-act="bk-copy" data-url="' + esc(x.url) + '" style="color:var(--gold-t)">Copier le lien</button>' +
        '<button type="button" class="es-link" data-act="bk-edit" data-id="' + esc(x.id) + '" style="color:var(--gold-t)">Modifier ›</button></div></div>';
    }).join('') + '</div></div>';
    return h;
  }

  /* ---------- Rendu ---------- */
  function sections() {
    var a = acc();
    if (a.role === 'accounting' || a.role === 'partner_accounting') return [];
    // Un partenaire n'est pas un voyageur : son accueil s'appelle « Accueil », pas « Mon voyage ».
    var hl = a.kind === 'partner' ? 'Accueil' : 'Mon voyage', tl = a.kind === 'partner' ? 'Dossiers' : 'Trajets';
    if (organiser()) return [['home', hl], ['team', 'Équipe'], ['trips', tl], ['msg', 'Messages'], ['profile', 'Profil']];
    return [['home', hl], ['trips', tl], ['msg', 'Messages'], ['bill', a.kind === 'partner' ? 'Relevés' : 'Factures'], ['profile', 'Profil']];
  }

  function render() {
    if (!root) return;
    var dash = S.view === 'dash';
    document.body.classList.toggle('es-dash', dash);
    var top = '<div class="es-top"><div class="es-bar"><a href="' + HOME + '" aria-label="French Class Prestige, accueil"><img src="' + LOGO + '" alt="French Class Prestige"></a>' +
      (dash ? '<button type="button" class="es-link" data-act="logout">Se déconnecter</button>' : '<span style="display:flex;align-items:center"><span class="es-lng" role="group" aria-label="Langue"><button type="button" class="es-link" data-lang="fr" aria-pressed="' + (CL.en ? 'false' : 'true') + '">FR</button><span aria-hidden="true"> · </span><button type="button" class="es-link" data-lang="en" aria-pressed="' + (CL.en ? 'true' : 'false') + '">EN</button></span><a href="' + HOME + '">Retour au site</a></span>') + '</div>';
    var hero = '', body = '';
    if (dash) {
      var secs = sections(), a0 = acc();
      if (!secs.length || a0.role === 'accounting' || a0.role === 'partner_accounting') {
        body = '<div class="es-head"><span class="k">Mon espace</span><h1>' + greet() + '.</h1></div><div class="es-body"><div class="es-next"><span class="t">Vos factures et relevés</span><p class="es-note">Ils arrivent prochainement dans cet espace. En attendant, la Maison vous les adresse par e-mail chaque mois.</p><a class="es-main-btn" href="' + wa() + '" target="_blank" rel="noopener">Écrire à la Maison</a><button type="button" class="es-link" data-act="logout" style="color:var(--navy)">Se déconnecter</button></div></div>';
      } else {
        var tabOf = { dest: 'home', destd: 'home', home: 'home', team: 'team', prog: 'team', trips: 'trips', msg: 'msg', bill: 'bill', profile: 'profile', book: organiser() ? 'team' : 'trips', projects: 'home', prefs: 'profile', cards: 'profile', envies: 'profile', cprofile: 'home', pdemo: 'home', adr: 'home', offers: 'home', books: 'home' };
        if ((S.sec === 'team' || S.sec === 'prog') && !organiser()) S.sec = 'home';
        if (!tabOf[S.sec]) S.sec = 'home';
        if (!adrOn() && S.sec === 'adr' && !S.adrFromDemo) S.sec = 'home';
        if (S.sec === 'offers' && !offersOn()) S.sec = 'home';
        if (S.sec === 'books' && !booksOn()) S.sec = 'home';
        var back = function (to, label) { return '<button type="button" class="es-back" data-sec="' + to + '">‹ ' + label + '</button>'; };
        if (S.sec === 'home') body = headHome() + '<div class="es-body">' + secHome() + (brandOf() ? '<p class="es-by">Service opéré par French Class Prestige</p>' : '') + '</div>';
        else if (S.sec === 'trips') body = secTrips();
        else if (S.sec === 'msg') body = secMsg();
        else if (S.sec === 'bill') body = secBill();
        else if (S.sec === 'team') body = secTeam();
        else if (S.sec === 'prog') body = '<div class="es-pg" style="padding-bottom:0">' + back('team', 'Équipe') + '</div>' + secProg();
        else if (S.sec === 'profile') body = secProfile();
        else if (S.sec === 'dest') body = secDest();
        else if (S.sec === 'destd') body = secDestD();
        else if (S.sec === 'pdemo') body = secPdemo();
        else if (S.sec === 'adr') body = secAdr();
        else if (S.sec === 'offers') body = secOffers();
        else if (S.sec === 'books') body = secBooks();
        else if (S.sec === 'cprofile') body = '<div class="es-pg" style="padding-bottom:0">' + back('home', 'Accueil') + '</div>' + secCprofile();
        else if (S.sec === 'envies') body = '<div class="es-pg">' + back('profile', 'Profil') + '<h1>Mes envies</h1>' + secEnvies() + '</div>';
        else if (S.sec === 'cards') body = '<div class="es-pg">' + back('profile', CL.en ? 'Profile' : 'Profil') + '<h1>' + (CL.en ? 'My cards' : 'Mes cartes') + '</h1>' + (S.cards ? cardsRow() : (cardsLoad(), '<p class="es-note">' + (CL.en ? 'Loading…' : 'Chargement…') + '</p>')) + '</div>';
        else body = '<div class="es-pg">' + back(tabOf[S.sec], S.sec === 'prefs' ? 'Profil' : S.sec === 'book' ? (organiser() ? 'Équipe' : 'Trajets') : 'Mon voyage') + (S.sec === 'book' ? '' : '<h1>' + (S.sec === 'prefs' ? 'Mes préférences' : 'Mes projets') + '</h1>') + (S.sec === 'book' ? secBook() : S.sec === 'projects' ? secProjects() : secPrefs()) + '</div>';
        var unread = trips().some(function (t) { return t.chatUnread && chatOk(t); }), cur = tabOf[S.sec];
        body += '<nav class="es-tabs" aria-label="Navigation"><a class="es-dlogo" href="' + HOME + '" aria-label="French Class Prestige, accueil du site"><img src="' + LOGO + '" alt="French Class Prestige"></a><div style="--n:' + secs.length + '">' + secs.map(function (x) {
          return '<button type="button" data-sec="' + x[0] + '"' + (cur === x[0] ? ' aria-current="page"' : '') + '>' + tsvg(x[0]) + x[1] + (x[0] === 'msg' && unread ? '<span class="es-cdot"></span>' : '') + '</button>';
        }).join('') + '</div><span class="es-dact">' + (canBook() ? '<button type="button" class="es-dbook" data-sec="book" data-newbk="1">Réserver</button>' : '') +
          '<button type="button" class="es-dout" data-act="logout" aria-label="Se déconnecter" title="Se déconnecter"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l4-4-4-4M14 12H4"/></svg></button></span></nav>';
      }
      body = '<div class="es-app">' + body + '</div>';
      if (S.me && S.me.letter && !S.letterDone) body += letterHtml(S.me.letter);
    } else if (PREVIEW && S.view !== 'verify') {
      if (S.sec !== 'adr') S.sec = 'pdemo';
      body = '<div class="es-app es-preview">' + (S.sec === 'adr' ? secAdr() : secPdemo()) + '</div>';
    } else if (S.view === 'loading' || S.view === 'verify') {
      hero = '<div class="es-hero"><span class="es-eb">Mon espace</span><h1>' + (S.view === 'verify' ? 'Connexion…' : 'Un instant.') + '</h1></div>';
      var sk = function (w) { return '<span class="es-skel" style="width:' + w + '"></span>'; };
      body = S.err ? '<div class="es-card es-login"><p class="es-err" role="alert">' + esc(S.err) + '</p><button type="button" class="es-btn" data-act="again">Recevoir un nouveau lien</button></div>'
        : '<div class="es-card es-login" aria-busy="true" style="display:flex;flex-direction:column;gap:14px"><p class="es-note" style="margin:0">' + (CL.en ? 'Opening your space…' : 'Ouverture de votre espace…') + '</p>' + sk('100%') + sk('72%') + sk('48%') + '</div>';
    } else {
      hero = '<div class="es-hero"><span class="es-eb">Mon espace</span><h1>Vos trajets,<br><em>en un seul endroit.</em></h1></div>';
      body = viewLogin();
    }
    var keepFocus = document.activeElement && root.contains(document.activeElement) ? document.activeElement.name : null;
    root.innerHTML = dash ? body : top + hero + '</div><main class="es-main">' + body + '</main>';
    trDom(root);
    if (dash && S.sec === 'prog') setTimeout(progMap, 0);
    if (dash) applyBrand();
    var inp = root.querySelector('input[name="email"]');
    if (inp && S.view === 'login' && !S.busy) { try { inp.focus({ preventScroll: true }); } catch (e) {} }
    else if (keepFocus) { var el = root.querySelector('[name="' + keepFocus + '"]'); if (el) try { el.focus({ preventScroll: true }); } catch (e) {} }
  }

  /* ---------- Données ---------- */
  function loadTrips() {
    S.trips = null; render();
    api('trips?account=' + encodeURIComponent(S.account)).then(function (j) {
      if (j.__status === 401) { set({ view: 'login', me: null }); return; }
      set({ trips: j.trips || [], role: j.role || '', lostPrice: j.lostPrice || 52, pHome: j.partner || null });
      watchRide();
    }).catch(function () { set({ trips: [] }); });
  }
  /* Suivi du jour J : tant qu’une course du jour n’est pas terminée, le statut se met à jour seul. */
  var rideTimer = null;
  function watchRide() {
    if (rideTimer) { clearTimeout(rideTimer); rideTimer = null; }
    var d = new Date(), today = d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
    var live = (S.trips || []).some(function (t) { return t.date === today && !(t.ride && t.ride.status === 'done'); });
    if (!live) return;
    rideTimer = setTimeout(function () {
      if (S.view === 'login') return;
      api('trips?account=' + encodeURIComponent(S.account)).then(function (j) {
        if (j && j.ok) { set({ trips: j.trips || [], pHome: j.partner || S.pHome }); }
        watchRide();
      }).catch(watchRide);
    }, 15000);
  }
  /* Mise à jour discrète (sans écran de chargement) : retour dans l'application, notification reçue. */
  function refreshTrips() {
    if (S.view !== 'dash' || S.lostOpen) return; // ne jamais effacer un formulaire en cours de saisie
    api('trips?account=' + encodeURIComponent(S.account)).then(function (j) { if (j && j.ok) { set({ trips: j.trips || [], pHome: j.partner || S.pHome }); watchRide(); } }).catch(function () {});
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) refreshTrips(); });
  /* Suivi instantané : un signal temps réel (sans aucune donnée) déclenche une relecture immédiate.
     Si la connexion temps réel tombe, la mise à jour régulière prend le relais, et la connexion se rétablit seule. */
  var RT = { on: false };
  function rtConnect(cfg, onPing) {
    if (!cfg || !cfg.url || !cfg.ch || !window.WebSocket || RT.cfg) return;
    RT.cfg = cfg;
    var ws = null, hb = null, n = 0, retry = 1000, t = null, last = 0, wait = null;
    var ping = function () { var now = Date.now(), gap = now - last; clearTimeout(t); t = setTimeout(function () { last = Date.now(); onPing(); }, gap > 1500 ? 250 : 1500 - gap); };
    var later = function () { RT.on = false; clearTimeout(wait); wait = setTimeout(open, retry); retry = Math.min(retry * 2, 60000); };
    function open() {
      if (ws && ws.readyState < 2) return;
      try { ws = new WebSocket(cfg.url); } catch (e) { later(); return; }
      ws.onopen = function () {
        retry = 1000; RT.on = true;
        ws.send(JSON.stringify({ topic: 'realtime:' + cfg.ch, event: 'phx_join', payload: { config: { broadcast: { self: false, ack: false }, presence: { key: '' }, postgres_changes: [], private: false } }, ref: String(++n), join_ref: String(n) }));
        clearInterval(hb); hb = setInterval(function () { if (ws && ws.readyState === 1) ws.send(JSON.stringify({ topic: 'phoenix', event: 'heartbeat', payload: {}, ref: String(++n) })); }, 25000);
      };
      ws.onmessage = function (m) { var d; try { d = JSON.parse(m.data); } catch (e) { return; } if (d && d.event === 'broadcast' && d.payload && d.payload.event === 'refresh') ping(); };
      ws.onclose = function () { clearInterval(hb); later(); };
      ws.onerror = function () { try { ws.close(); } catch (e) {} };
    }
    document.addEventListener('visibilitychange', function () { if (!document.hidden && (!ws || ws.readyState > 1)) { retry = 1000; open(); } });
    open();
  }

  if ('serviceWorker' in navigator) navigator.serviceWorker.addEventListener('message', function (e) { if (e.data && (e.data.fcpPush || e.data.fcpOpen)) refreshTrips(); });
  function loadPrefs() {
    api('preferences').then(function (j) {
      if (!j.ok) { if (j.__status !== 401) set({ choices: 'off' }); return; }
      var p = j.prefs || {}; if (Array.isArray(p)) p = {};
      set({ prefs: p, dates: j.dates || [], choices: j.choices || null, envOpts: j.envies || null, prefsDirty: false });
    }).catch(function () {});
  }
  /* Lien d'invitation ouvert alors qu'on est déjà connecté (souvent : la personne qui recommande teste son lien). */
  /* Lettre du fondateur : une seule fois, à la toute première connexion. Texte composé par le serveur (FounderLetter). */
  var SIG_FONT = 'https://fonts.googleapis.com/css2?family=Pinyon+Script&display=swap';
  function letterHtml(L) {
    if (!document.getElementById('fcp-sigfont')) { var lk = document.createElement('link'); lk.id = 'fcp-sigfont'; lk.rel = 'stylesheet'; lk.href = SIG_FONT; document.head.appendChild(lk); }
    var serif = 'font-family:"Cormorant Garamond",Georgia,serif;', sans = 'font-family:Jost,Helvetica,Arial,sans-serif;';
    return '<div class="es-letter" role="dialog" aria-modal="true" aria-label="' + esc(L.kicker) + '" style="position:fixed;inset:0;z-index:2147483000;overflow-y:auto;background:radial-gradient(120% 70% at 80% 0%,#1d3459 0%,#0B1F3A 45%,#06142a 100%);color:#F6F1E7;-webkit-overflow-scrolling:touch">' +
      '<div style="min-height:100%;box-sizing:border-box;display:flex;flex-direction:column;align-items:center;padding:36px 24px 48px">' +
      '<img src="' + LOGO + '" alt="French Class Prestige" style="width:170px;max-width:60%;margin-bottom:14px">' +
      '<span style="' + sans + 'font-size:11px;letter-spacing:4px;text-transform:uppercase;color:#C6A15B;margin-bottom:22px;text-align:center">' + esc(L.kicker) + '</span>' +
      '<div style="width:100%;max-width:560px;border-top:1px solid rgba(198,161,91,.45);border-bottom:1px solid rgba(198,161,91,.45);padding:30px 4px 26px">' +
      '<p style="' + serif + 'font-size:26px;line-height:1.35;margin:0 0 20px;color:#F6F1E7">' + esc(L.hello) + '</p>' +
      L.paras.map(function (t) { return '<p style="' + serif + 'font-size:20px;line-height:1.55;margin:0 0 16px;color:#EFE7D6">' + esc(t) + '</p>'; }).join('') +
      '<p style="' + serif + 'font-size:20px;line-height:1.55;margin:0 0 16px;font-style:italic;color:#D9BE85">' + esc(L.welcome) + '</p>' +
      '<div style="margin-top:22px"><div style="' + serif + 'font-size:19px;font-style:italic;color:#EFE7D6">' + esc(L.close) + '</div>' +
      '<div style="font-family:\'Pinyon Script\',\'Snell Roundhand\',\'Apple Chancery\',cursive;font-size:46px;color:#C6A15B;line-height:1.15;margin:6px 0 2px">' + esc(L.sign) + '</div>' +
      '<div style="' + sans + 'font-size:11px;letter-spacing:3px;text-transform:uppercase;color:rgba(246,241,231,.65)">' + esc(L.role) + '</div></div></div>' +
      ((L.offers || []).length ? '<div style="width:100%;max-width:560px;margin-top:24px;border:1px solid rgba(198,161,91,.55);border-radius:8px;padding:16px 18px;box-sizing:border-box;background:rgba(198,161,91,.06)">' +
        '<span style="display:block;' + sans + 'font-size:10.5px;letter-spacing:3px;text-transform:uppercase;color:#C6A15B;margin-bottom:6px">✦ ' + esc(L.offerTitle) + '</span>' +
        L.offers.map(function (o) { return '<span style="display:block;' + serif + 'font-size:19px;line-height:1.4;color:#F6F1E7;margin-top:4px">' + esc(o) + '</span>'; }).join('') + '</div>' : '') +
      '<button type="button" data-act="letter-ok" style="margin-top:30px;' + sans + 'font-size:12px;letter-spacing:3px;text-transform:uppercase;background:#C6A15B;color:#0B1F3A;border:0;padding:17px 34px;border-radius:2px;cursor:pointer">' + esc(L.button) + '</button>' +
      '</div></div>';
  }
  function invOwnNotice() {
    if (!REF || !REF.fresh || !REF.inv || S.invOwnHide) return '';
    var en = CL.en;
    return '<div class="es-card" style="gap:10px;border-color:var(--gold)"><span class="es-serif" style="font-size:20px">' + (en ? 'This invitation is meant for someone else' : 'Cette invitation est destinée à un proche') + '</span>' +
      '<p class="es-note" style="margin:0">' + (en ? 'You are signed in to your own space, so the invitation does not open here. To see it as your guest will, open the link in a private window, or sign out.' : 'Vous êtes connecté à votre propre espace : l’invitation ne s’ouvre donc pas ici. Pour la voir comme votre invité, ouvrez le lien dans une fenêtre de navigation privée, ou déconnectez-vous.') + '</p>' +
      '<div class="es-row" style="justify-content:flex-start;gap:10px"><button type="button" class="es-btn" data-act="inv-own-out">' + (en ? 'Sign out and view it' : 'Me déconnecter et la voir') + '</button><button type="button" class="es-btn ghost" data-act="inv-own-hide">' + (en ? 'Close' : 'Fermer') + '</button></div></div>';
  }
  function loadMe() {
    return api('me').then(function (j) {
      if (!j.ok) {
        try { localStorage.removeItem('fcp_es_in'); } catch (x) {}
        var was = S.view;
        if (REF && REF.fresh) { S.view = 'signup'; S.su = S.su || {}; } else S.view = 'login';
        // Arrivée depuis l'écran « Votre réservation est confirmée » : l'adresse saisie avant le paiement (même onglet) envoie le code d'elle-même.
        if (S.view === 'login' && location.hash === '#bienvenue') {
          var pay = null; try { pay = JSON.parse(sessionStorage.getItem('fcp_pay') || 'null'); sessionStorage.removeItem('fcp_pay'); } catch (x) {}
          try { history.replaceState(null, '', location.pathname + location.search); } catch (x) {}
          if (pay && pay.e && Date.now() - (pay.t || 0) < 6 * 3600e3) {
            S.email = pay.e; S.paid = true; S.view = 'sent'; render();
            api('login', { method: 'POST', body: { email: pay.e, locale: CL.lang } }).then(function (r) { if (!r.ok) set({ view: 'login', paid: false, err: r.message || '' }); }).catch(function () { set({ view: 'login', paid: false }); });
            return;
          }
        }
        if (was !== S.view || S.err) render(); // ne pas effacer une adresse déjà en cours de saisie
        if (REF && !REF.name && REF.inv) api('invitation?inv=' + REF.inv).then(function (r) {
          if (r.ok && r.name) {
            REF.name = r.name; REF.company = r.company || ''; REF.perk = r.perk || ''; REF.guest = { first: r.first, last: r.last, status: r.status || '', perks: r.perks || [], until: r.until || '', welcome: r.welcome || '' };
            if (S.view === 'signup' || REF.fresh) { S.view = 'signup'; S.su = Object.assign({ civ: r.civ || '', first_name: r.first, last_name: r.last }, S.su || {}); }
            render();
          } else { REF.inv = ''; api('referrer?de=' + REF.code + '&locale=' + (CL.en ? 'en' : 'fr')).then(function (k) { if (k.ok && k.name) { REF.name = k.name; REF.company = k.company || ''; REF.perk = k.perk || ''; render(); } }); }
        });
        else if (REF && !REF.name) api('referrer?de=' + REF.code + '&locale=' + (CL.en ? 'en' : 'fr')).then(function (r) { if (r.ok && r.name) { REF.name = r.name; REF.company = r.company || ''; REF.perk = r.perk || ''; render(); } });
        return;
      }
      var saved = '';
      try { saved = localStorage.getItem('fcp_espace_acct') || ''; } catch (e) {}
      var ids = j.accounts.map(function (a) { return a.id; });
      var acct = ids.indexOf(saved) > -1 ? saved : (j.accounts.length > 1 && j.accounts[0].kind === 'personal' ? j.accounts[1].id : (j.accounts[0] || {}).id || 'perso');
      var stl = ''; try { stl = localStorage.getItem('fcp_lang') || ''; } catch (x) {}
      if (!stl && (j.lang === 'fr' || j.lang === 'en') && j.lang !== CL.lang) { try { localStorage.setItem('fcp_lang', j.lang); } catch (x) {} location.reload(); return; }
      try { localStorage.setItem('fcp_es_in', '1'); } catch (x) {}
      S.me = j; S.account = acct; S.view = 'dash';
      var ca = j.accounts.filter(function (a) { return a.id === acct; })[0], later = '';
      try { later = localStorage.getItem('fcp_cp_later_' + acct) || ''; } catch (x) {}
      if (ca && ca.kind === 'company' && ca.pending && ca.profile && !ca.profile_done && !later && !location.hash) S.sec = 'cprofile';
      rtConnect(j.live, function () { refreshTrips(); if (typeof CH !== 'undefined' && CH.ref) chatLoad(); });
      var m = /#(trajets|projets|preferences)/.exec(location.hash);
      if (m) S.sec = { trajets: 'trips', projets: 'projects', preferences: 'prefs' }[m[1]];
      loadTrips(); loadPrefs(); loadTeam(); loadProgs();
    }).catch(function () { set({ view: 'login', err: 'Connexion impossible pour le moment. Réessayez.' }); });
  }
  function readPj() {
    var f = root.querySelector('form[data-form="project"]'); if (!f || !S.pj) return;
    ['destination', 'date_start', 'date_end', 'travellers', 'phone', 'wishes'].forEach(function (n) { var el = f.querySelector('[name="' + n + '"]'); if (el) S.pj[n] = el.value; });
    var c = f.querySelector('[name="consent"]'); if (c) S.pj.consent = c.checked;
  }
  function readNote() { var t = root.querySelector('[data-prefnote]'); if (t && S.prefs) { if ((S.prefs.note || '') !== t.value) S.prefsDirty = true; S.prefs.note = t.value; } }


  // ---------- Messagerie avec le chauffeur (traduite, sans échange de numéros) ----------

  var CH = { ref: '', data: null, timer: null, sending: false, err: '' };
  (function () {
    var st = document.createElement('style');
    st.textContent = '.es-chat{position:fixed;inset:0;z-index:100000;background:rgba(5,14,31,.55);display:flex;justify-content:flex-end}' +
      '.es-chat .p{width:min(460px,100%);height:100%;background:#F6F1E7;color:#0B1F3A;display:flex;flex-direction:column;font-family:Jost,system-ui,sans-serif}' +
      '.es-chat .h{padding:18px 20px;background:#0B1F3A;color:#F6F1E7;display:flex;justify-content:space-between;align-items:center;gap:12px}' +
      '.es-chat .h b{font-family:"Cormorant Garamond",Georgia,serif;font-weight:500;font-size:22px;display:block}' +
      '.es-chat .h small{font-size:12px;color:#C6A15B}' +
      '.es-chat .h button{background:none;border:0;color:#F6F1E7;font-size:28px;cursor:pointer;line-height:1}' +
      '.es-chat .l{flex:1;overflow-y:auto;padding:16px 18px;display:flex;flex-direction:column;gap:8px}' +
      '.es-chat .m{max-width:85%;padding:9px 12px;border-radius:12px;background:#fff;font-size:15px;line-height:1.45;border:1px solid rgba(11,31,58,.08)}' +
      '.es-chat .m.me{align-self:flex-end;background:#0B1F3A;color:#F6F1E7}' +
      '.es-chat .m.mai{align-self:center;background:transparent;border-color:rgba(122,92,43,.4);font-size:13px}' +
      '.es-chat .m small{display:block;font-size:11px;opacity:.6;margin-top:3px}' +
      '.es-chat .m i{display:block;font-style:normal;font-size:12px;opacity:.6;margin-top:4px}' +
      '.es-chat .f{display:flex;gap:8px;padding:12px;border-top:1px solid rgba(11,31,58,.1);background:#fff}' +
      '.es-chat textarea{flex:1;border:1px solid rgba(11,31,58,.2);border-radius:8px;padding:10px;font:inherit;font-size:15px;min-height:46px;resize:none}' +
      '.es-chat .f button{background:#C6A15B;color:#0B1F3A;border:0;border-radius:8px;padding:0 16px;font:inherit;font-weight:500;cursor:pointer}' +
      '.es-chat .n{font-size:12px;color:rgba(11,31,58,.6);padding:0 18px 10px;line-height:1.5}' +
      '.es-chatbtn{position:relative}.es-cdot{position:absolute;top:8px;right:8px;width:9px;height:9px;border-radius:50%;background:#C6A15B}';
    document.head.appendChild(st);
  })();
  function chatT(fr, en) { return CL.en ? en : fr; }
  function hm(iso) { try { var d = new Date(iso); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); } catch (e) { return ''; } }
  function chatRender() {
    var el = document.getElementById('es-chat'); if (!el) return;
    var D = CH.data, list = el.querySelector('.l');
    var h = '';
    if (!D) h = '<p class="n">' + chatT('Chargement…', 'Loading…') + '</p>';
    else if (!D.msgs.length) h = '<p class="n">' + chatT('Écrivez à votre chauffeur dans votre langue : il lit votre message traduit, et ses réponses vous arrivent traduites.', 'Write to your chauffeur in your own language: he reads it translated, and his replies reach you translated.') + '</p>';
    else D.msgs.forEach(function (m) {
      var who = m.from === 'maison' ? 'French Class Prestige' : (m.mine ? chatT('Vous', 'You') : chatT('Votre chauffeur', 'Your chauffeur'));
      h += '<div class="m ' + (m.mine ? 'me' : (m.from === 'maison' ? 'mai' : '')) + '">' + esc(m.text) + (m.orig ? '<i>' + chatT('Original', 'Original') + ' : ' + esc(m.orig) + '</i>' : '') + '<small>' + esc(who) + ' · ' + hm(m.at) + '</small></div>';
    });
    if (CH.err) h += '<p class="n" style="color:#8c2f2f">' + esc(CH.err) + '</p>';
    if (D && D.trError && D.msgs.length) h += '<p class="n">' + chatT('Traduction momentanément indisponible : les messages s’affichent dans leur langue d’origine.', 'Translation temporarily unavailable: messages are shown in their original language.') + '</p>';
    list.innerHTML = h; list.scrollTop = list.scrollHeight;
    el.querySelector('.f').style.display = D && !D.open ? 'none' : 'flex';
  }
  function chatLoad() {
    if (!CH.ref) return;
    api('chat?ref=' + encodeURIComponent(CH.ref) + '&lang=' + CL.chat).then(function (j) {
      if (j.ok) { var changed = !CH.data || CH.data.msgs.length !== j.msgs.length; CH.data = j; if (changed) chatRender(); }
      else { CH.err = j.message || chatT('Messagerie indisponible.', 'Messaging unavailable.'); chatRender(); }
    });
  }
  function openChat(ref) {
    closeChat();
    CH.ref = ref; CH.data = null; CH.err = '';
    var el = document.createElement('div'); el.id = 'es-chat'; el.className = 'es-chat';
    el.innerHTML = '<div class="p"><div class="h"><span><b>' + chatT('Votre chauffeur', 'Your chauffeur') + '</b><small>' + esc(ref) + ' · ' + chatT('traduction automatique', 'automatic translation') + '</small></span><button type="button" aria-label="Fermer" data-x="1">×</button></div>' +
      '<div class="l"></div><p class="n">' + chatT('Aucun numéro n’est échangé. La Maison peut lire et intervenir pour vous aider.', 'No phone numbers are shared. The Maison can read and step in to help.') + '</p>' +
      '<div class="f"><textarea rows="2" maxlength="1000" placeholder="' + chatT('Votre message…', 'Your message…') + '"></textarea><button type="button" data-send="1">' + chatT('Envoyer', 'Send') + '</button></div></div>';
    document.body.appendChild(el);
    el.addEventListener('click', function (e) {
      if (e.target === el || e.target.closest('[data-x]')) { closeChat(); return; }
      if (e.target.closest('[data-send]')) chatSend();
    });
    chatRender(); chatLoad();
    CH.timer = setInterval(function () { if (!document.hidden) chatLoad(); }, 15000);
  }
  function closeChat() { clearInterval(CH.timer); var el = document.getElementById('es-chat'); if (el) el.remove(); CH.ref = ''; }
  function chatSend() {
    var el = document.getElementById('es-chat'); var ta = el && el.querySelector('textarea'); var t = ta ? ta.value.trim() : '';
    if (!t || CH.sending) return;
    CH.sending = true; CH.err = '';
    api('chat', { method: 'POST', body: { ref: CH.ref, text: t, lang: CL.chat } }).then(function (j) {
      CH.sending = false;
      if (j.ok) { CH.data = j; ta.value = ''; } else CH.err = j.message || chatT('Message non envoyé.', 'Message not sent.');
      chatRender();
    }).catch(function () { CH.sending = false; CH.err = chatT('Connexion interrompue.', 'Connection lost.'); chatRender(); });
  }

  function onClick(e) {
    var t = e.target.closest('[data-cardopen],[data-cardaddopen],[data-cardaddclose],[data-cardadd],[data-carddef],[data-carddel],[data-cardusage],[data-dest],[data-adr],[data-tbformula],[data-tbdate],[data-tbsvc],[data-tbtime],[data-tbocc],[data-tbpick],[data-tbstep],[data-prog],[data-pglink],[data-bkfor],[data-teamdays],[data-teamwho],[data-lang],[data-again],[data-act],[data-acct],[data-tab],[data-sec],[data-kind],[data-pref],[data-envl],[data-envsw],[data-deltrip],[data-deldate],[data-bk],[data-bkstep],[data-bkact],[data-fill],[data-pick],[data-fav],[data-delplace],[data-install],[data-instclose],[data-push],[data-pushclose],[data-favdrv],[data-copylink]');
    if (!t) return;
    if (t && t.dataset.adr) { S.adrFromDemo = S.sec === 'pdemo' || S.adrFromDemo; S.adrId = t.dataset.adr; S.tb = null; S.sec = 'adr'; render(); window.scrollTo(0, 0); return; }
    if (t.dataset.cardopen) { S.cardOpen = S.cardOpen === t.dataset.cardopen ? '' : t.dataset.cardopen; S.cardsMsg = ''; render(); return; }
    if (t.hasAttribute('data-cardaddopen')) { S.cardAdd = true; S.cardsMsg = ''; render(); return; }
    if (t.hasAttribute('data-cardaddclose')) { S.cardAdd = false; render(); return; }
    if (t.dataset.cardadd) {
      S.cardsBusy = true; S.cardsMsg = ''; render();
      api('cards', { method: 'POST', body: { action: 'add', usage: t.dataset.cardadd, locale: CL.en ? 'en' : 'fr' } }).then(function (j) { if (j && j.url) { location.href = j.url; return; } S.cardsBusy = false; S.cardsMsg = (j && j.message) || 'Ajout impossible pour le moment.'; render(); }).catch(function () { S.cardsBusy = false; render(); });
      return;
    }
    if (t.dataset.carddef || t.dataset.carddel || t.dataset.cardusage) {
      var cb = t.dataset.carddel ? { action: 'remove', id: t.dataset.carddel } : t.dataset.carddef ? { action: 'default', id: t.dataset.carddef } : { action: 'usage', id: t.dataset.card, usage: t.dataset.cardusage };
      if (cb.action === 'remove' && !window.confirm(CL.en ? 'Remove this card? It will no longer be suggested at payment.' : 'Retirer cette carte ? Elle ne sera plus proposée au paiement.')) return;
      api('cards', { method: 'POST', body: cb }).then(function (j) { if (j && j.ok) { S.cards.cards = j.cards || []; S.cardsMsg = cb.action === 'remove' ? (CL.en ? 'Card removed.' : 'Carte retirée.') : ''; if (cb.action === 'remove') S.cardOpen = ''; S.bkQ = null; } else S.cardsMsg = (j && j.message) || 'Action impossible.'; render(); });
      return;
    }
    if (S.sec === 'adr' && S.tb) { var aT = ADDR.filter(function (x) { return x.id === S.adrId; })[0]; if (aT && tbClick(t, aT)) return; }
    readPj(); readNote(); readBk(); readVc();
    if (t.dataset.again) {
      var src = trips().filter(function (x) { return x.reference === t.dataset.again; })[0]; if (!src) return;
      S.bk = newBk(); S.bkDone = ''; S.bkErr = {}; S.bkMsg = '';
      S.bk.origin = t.dataset.rev ? src.destination : src.origin; S.bk.destination = t.dataset.rev ? src.origin : src.destination;
      setPax(S.bk, src.passengers);
      S.bkQ = null; S.sec = 'book'; render(); geocode('origin'); geocode('destination'); try { window.scrollTo({ top: 0 }); } catch (x) {} return;
    }
    if (t.hasAttribute('data-install')) { if (INST.prompt) { INST.prompt.prompt(); INST.prompt = null; } else INST.help = true; render(); return; }
    if (t.hasAttribute('data-copylink')) { copyLink(t); return; }
    if (t.dataset.favdrv) { S.prefs = S.prefs || {}; S.prefs.driver = t.dataset.favdrv; render(); savePrefsNow('C’est noté : ce chauffeur sera sollicité en premier pour vos prochains trajets.'); return; }
    if (t.dataset.push) { if (t.dataset.push === 'on') pushOn(); else pushOff(); return; }
    if (t.hasAttribute('data-pushclose')) { PUSH.hide = true; try { localStorage.setItem('fcp_espace_push', '1'); } catch (x) {} render(); return; }
    if (t.hasAttribute('data-instclose')) { INST.hide = true; try { localStorage.setItem('fcp_espace_inst', '1'); } catch (x) {} render(); return; }
    if (t.dataset.pick) { pick(t.dataset.pick, +t.dataset.i); return; }
    if ((t.dataset.bk || t.dataset.bkstep || t.dataset.bkact || t.dataset.bkfor) && onBkClick(t)) return;
    if (t.dataset.fill) { S.bk[t.dataset.fill] = t.dataset.addr; render(); geocode(t.dataset.fill); return; }
    if (t.dataset.fav) { saveFav(t.dataset.fav); return; }
    if (t.dataset.delplace != null) { S.prefs.places.splice(+t.dataset.delplace, 1); set({ prefsDirty: true, prefsMsg: '' }); return; }
    if (t.dataset.prog) { openProg(t.dataset.prog); try { window.scrollTo({ top: 0 }); } catch (x) {} return; }
    if (t.dataset.pglink) { try { navigator.clipboard.writeText(t.dataset.pglink); t.textContent = CL.en ? 'Link copied' : 'Lien copié'; } catch (x) { window.prompt('', t.dataset.pglink); } return; }
    if (t.dataset.teamdays) { S.teamDays = +t.dataset.teamdays; render(); return; }
    if (t.dataset.teamwho != null && t.hasAttribute('data-teamwho')) { S.teamWho = t.dataset.teamwho; render(); return; }
    if (t.dataset.sec === 'book' && t.dataset.newbk) { S.bk = newBk(); if (t.dataset.for) S.bk.traveller = t.dataset.for; if (t.dataset.mode) S.bk.mode = t.dataset.mode; S.bkQ = null; S.bkDone = ''; S.bkErr = {}; S.bkMsg = ''; if (homeAddr() && S.bk.mode !== 'tour') { S.bk.origin = homeAddr(); setTimeout(function () { geocode('origin'); }, 0); } }
    if (t.dataset.acct) { S.account = t.dataset.acct; S.tab = 'up'; try { localStorage.setItem('fcp_espace_acct', S.account); } catch (x) {} loadTrips(); loadTeam(); loadProgs(); return; }
    if (t.dataset.dest) { S.destId = t.dataset.dest; S.destTab = 'voir'; S.sec = 'destd'; render(); try { window.scrollTo(0, 0); } catch (x) {} return; }
    if (t.dataset.sec && PREVIEW && S.view !== 'dash') { S.sec = t.dataset.sec === 'adr' ? 'adr' : 'pdemo'; render(); try { window.scrollTo(0, 0); } catch (x) {} return; }
    if (t.dataset.sec) { if (t.dataset.sec !== 'adr' && t.dataset.sec !== 'pdemo') S.adrFromDemo = false; if (t.dataset.sec !== 'book' || t.dataset.newbk) S.bkVoice = null; if (t.dataset.sec !== 'projects') S.pjVoice = ''; S.sec = t.dataset.sec; if (t.dataset.tab) S.tab = t.dataset.tab; S.prefsMsg = ''; if (t.dataset.new && !S.pj) S.pj = { kind: 'voyage', travellers: '2' }; S.pjDone = t.dataset.new ? '' : S.pjDone; render(); try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (x) {} return; }
    if (t.dataset.tab) { set({ tab: t.dataset.tab }); return; }
    if (t.dataset.kind) { S.pj.kind = t.dataset.kind; render(); return; }
    if (t.dataset.pref) { var k = t.dataset.pref, v = t.dataset.val; S.prefs = S.prefs || {}; S.prefs[k] = S.prefs[k] === v ? '' : v; set({ prefsDirty: true, prefsMsg: '' }); return; }
    if (t.dataset.envl) { var ek2 = t.dataset.envl, ev2 = t.dataset.val; S.prefs = S.prefs || {}; var L = (S.prefs[ek2] || []).slice(), ix = L.indexOf(ev2); if (ix >= 0) L.splice(ix, 1); else L.push(ev2); S.prefs[ek2] = L; set({ prefsDirty: true, prefsMsg: '' }); return; }
    if (t.dataset.envsw) { S.prefs = S.prefs || {}; if (t.dataset.envsw === 'suggest') S.prefs.suggest = S.prefs.suggest === 'off' ? '' : 'off'; else S.prefs.here = S.prefs.here === 'on' ? '' : 'on'; set({ prefsDirty: true, prefsMsg: '' }); return; }
    if (t.dataset.deltrip != null) { S.prefs.trips = (S.prefs.trips || []).slice(); S.prefs.trips.splice(+t.dataset.deltrip, 1); set({ prefsDirty: true, prefsMsg: '' }); return; }
    if (t.dataset.deldate != null) { S.dates.splice(+t.dataset.deldate, 1); set({ prefsDirty: true, prefsMsg: '' }); return; }
    var act = t.dataset.act;
    if (act === 'vcmic') { vcMic(); return; }
    if (act === 'vcgo') { vcGo(); return; }
    if (act === 'vcform') { VC.err = ''; VC.fallback = false; S.bk = newBk(); S.bkQ = null; S.bkDone = ''; S.bkErr = {}; S.bkVoice = null; S.sec = 'book'; render(); return; }
    if (act === 'vcraw') { VC.err = ''; VC.fallback = false; vcProject({ kind: 'conciergerie', destination: '', date_start: '', date_end: '', travellers: '1', wishes: VC.text }, ''); return; }
    if (act === 'chat') { openChat(t.dataset.ref); return; }
    if (t.dataset.lang) {
      var lg = t.dataset.lang; try { localStorage.setItem('fcp_lang', lg); } catch (x) {}
      api('lang', { method: 'POST', body: { lang: lg } }).then(function () { location.reload(); }).catch(function () { location.reload(); });
      return;
    }
    if (act === 'pickoffer') {
      if (!confirm(t.dataset.ag ? 'Confirmer ce choix ? Vos coordonnées sont transmises à l’agence, qui vous contacte pour finaliser et régler votre voyage.' : 'Confirmer ce choix ? Vous serez dirigé vers le paiement sécurisé.')) return;
      t.disabled = true; t.textContent = 'Enregistrement…';
      api('offer', { method: 'POST', body: { ref: t.dataset.ref, account: S.account, i: +t.dataset.i } }).then(function (j) { if (j && j.checkout_url) { location.href = j.checkout_url; return; } if (j && j.ok) refreshTrips(); else { t.disabled = false; t.textContent = (j && j.message) || 'Choix impossible'; } }).catch(function () { t.disabled = false; t.textContent = 'Choix impossible'; });
      return;
    }
    if (act === 'payoffer') {
      t.disabled = true; t.textContent = 'Ouverture du paiement…';
      api('offer', { method: 'POST', body: { ref: t.dataset.ref, account: S.account, action: 'pay' } }).then(function (j) { if (j && j.checkout_url) { location.href = j.checkout_url; return; } t.disabled = false; t.textContent = (j && j.message) || 'Paiement indisponible : écrivez à la Maison'; }).catch(function () { t.disabled = false; t.textContent = 'Paiement indisponible'; });
      return;
    }
    if (act === 'ask') { set({ askOpen: !S.askOpen }); return; }
    if (act === 'lostopen') { set({ lostOpen: t.dataset.ref, lostF: {}, lostMsg: '' }); return; }
    if (act === 'lostclose') { set({ lostOpen: '', lostMsg: '' }); return; }
    if (act === 'lostsend') {
      var lf = {}; root.querySelectorAll('[data-lost]').forEach(function (i) { lf[i.dataset.lost] = i.value; });
      S.lostF = lf; t.disabled = true;
      api('lost', { method: 'POST', body: { ref: t.dataset.ref, account: S.account, object: lf.object, address: lf.address, when: lf.when } }).then(function (j) {
        t.disabled = false;
        if (j && j.ok) { set({ lostOpen: '', lostF: {}, lostMsg: '' }); refreshTrips(); } else set({ lostMsg: (j && j.message) || 'Envoi impossible. Réessayez.' });
      }).catch(function () { t.disabled = false; set({ lostMsg: 'Envoi impossible. Réessayez.' }); });
      return;
    }
    if (act === 'extrapay') {
      t.disabled = true; t.textContent = 'Ouverture du paiement…';
      api('extra', { method: 'POST', body: { ref: t.dataset.ref, account: S.account } }).then(function (j) {
        if (j && j.ok && j.checkout_url) { location.href = j.checkout_url; return; }
        t.disabled = false; t.textContent = (j && j.message) || 'Paiement indisponible';
      }).catch(function () { t.disabled = false; t.textContent = 'Paiement indisponible'; });
      return;
    }
    if (act === 'lostpay') {
      t.disabled = true; t.textContent = 'Ouverture du paiement…';
      api('lost', { method: 'POST', body: { ref: t.dataset.ref, account: S.account, action: 'pay' } }).then(function (j) {
        if (j && j.ok && j.checkout_url) { location.href = j.checkout_url; return; }
        t.disabled = false; t.textContent = (j && j.message) || 'Paiement indisponible';
      }).catch(function () { t.disabled = false; t.textContent = 'Paiement indisponible'; });
      return;
    }
    if (act === 'co2csv') {
      var y = t.dataset.year;
      co2Csv(trips().filter(function (x) { return x.receipt && x.co2 && x.co2.final && (x.date || '').slice(0, 4) === y; }), y);
      return;
    }
    if (act === 'rcptmail') {
      var rf = t.dataset.ref; t.disabled = true; t.textContent = 'Envoi…';
      api('receipt', { method: 'POST', body: { ref: rf, account: S.account } }).then(function (j) { t.disabled = false; if (j && j.ok) set({ rcptSent: rf }); else { t.textContent = (j && j.message) || 'Envoi impossible'; } }).catch(function () { t.disabled = false; t.textContent = 'Envoi impossible'; });
      return;
    }
    if (act === 'sutype') { var sf = root.querySelector('form[data-form="signup"]'); var cur = sf ? readSu(sf) : (S.su || {}); cur.type = t.dataset.v === 'company' ? 'company' : 'perso'; set({ su: cur, suErr: {}, err: '' }); return; }
    if (act === 'cpset') {
      var k = t.dataset.k, v = t.dataset.v, pr = root.querySelector('form[data-form="cprofile"] [name="provider"]');
      if (pr && S.cp) S.cp.provider = pr.value;
      if (S.cp) { if (t.dataset.multi) { var i = S.cp[k].indexOf(v); if (i > -1) S.cp[k].splice(i, 1); else S.cp[k].push(v); } else S.cp[k] = S.cp[k] === v ? '' : v; }
      set({ cpErr: '' }); return;
    }
    if (act === 'cplater') { try { localStorage.setItem(cpLaterKey(), '1'); } catch (x) {} set({ sec: 'home', cpErr: '' }); return; }
    if (act === 'again') { set({ view: 'login', err: '', welcome: false }); return; }
    if (act === 'reco-share') { recoShare(); return; }
    if (act === 'inv-share') {
      var R0 = S.reco || {}, IV0 = (R0.invites || []).filter(function (i) { return i.url || i.status === 'joined'; }), it = IV0[+t.dataset.v];
      if (!it || !it.url) return;
      var who0 = R0.company ? R0.name + (CL.en ? ' of ' : ', de ') + R0.company : R0.name;
      var txt = CL.en ? it.first + ', French Class Prestige has prepared an invitation in your name, on behalf of ' + who0 + '. It opens directly to your space.' : it.first + ', French Class Prestige a préparé une invitation à votre nom, de la part de ' + who0 + '. Elle ouvre directement votre espace.';
      if (navigator.share) { navigator.share({ title: (CL.en ? 'Your invitation' : 'Votre invitation'), text: txt, url: it.url }).catch(function () {}); return; }
      if (navigator.clipboard) navigator.clipboard.writeText(txt + ' ' + it.url).then(function () { set({ recoMsg: CL.en ? 'Invitation copied. Paste it in a message.' : 'Invitation copiée. Collez-la dans un message.' }); }, function () { window.prompt('', it.url); });
      else window.prompt('', it.url);
      return;
    }
    if (act === 'addco-open') { S.addCo = {}; render(); return; }
    if (act === 'addco-cancel') { S.addCo = null; render(); return; }
    if (act === 'signup') { set({ view: 'signup', err: '', suErr: {}, su: { email: S.email } }); return; }
    if (act === 'alltiers') { readBk(); S.bk.allTiers = true; render(); return; }
    if (act === 'tbopen' && !adrOn()) { alert(CL.en ? 'Demo: on a partner’s page, your clients book a table here, with the chauffeur included.' : 'Démonstration : sur la fiche d’un partenaire, vos clients réservent ici leur table, chauffeur compris.'); return; }
    if (act === 'tbopen') { var aO = ADDR.filter(function (x) { return x.id === S.adrId; })[0]; if (aO) tbOpen(aO, t.dataset.v, !!t.dataset.trip); return; }
    if (act === 'tbclose') { S.tb = null; render(); window.scrollTo(0, 0); return; }
    if (act === 'tbsend') { var aS = ADDR.filter(function (x) { return x.id === S.adrId; })[0]; if (aS) tbSend(aS); return; }
    if (act === 'adrgeo') { S.adrManual = false; askGeo(false); return; }
    if (act === 'adrdest') { S.adrDest = t.dataset.v || ''; S.geoMsg = ''; S.adrManual = true; S.adrNear = false; render(); var r0 = document.querySelector('#fcp-espace .es-adrs'); if (r0) r0.scrollLeft = 0; return; }
    if (act === 'dtab') { S.destTab = t.dataset.v; render(); return; }
    if (act === 'dpick') { var dd = dsel(), cur = dd[S.destId] || [], ix = cur.indexOf(t.dataset.v); if (ix >= 0) cur.splice(ix, 1); else cur.push(t.dataset.v); dd[S.destId] = cur; if (!cur.length) delete dd[S.destId]; dselSave(); render(); return; }
    if (act === 'dsend') { destSend(); return; }
    if (act === 'pdsec') { S.pdSec = t.dataset.v; render(); return; }
    if (act === 'pdemo-book') { alert(CL.en ? 'Demo: as a partner, your concierge books here for your guests.' : 'Démonstration : en tant que partenaire, vous lancez ici chaque demande pour vos clients, en quelques secondes.'); return; }
    if (act === 'ci-email') { S.ci = { mode: 'email', val: '' }; render(); return; }
    if (act === 'ci-phone') { S.ci = { mode: 'phone' }; render(); return; }
    if (act === 'ci-cancel') { S.ci = null; render(); return; }
    if (act === 'delopen') { set({ delOpen: true, delErr: '', delWord: '' }); return; }
    if (act === 'delcancel') { set({ delOpen: false, delErr: '' }); return; }
    if (act === 'delgo') {
      var w = ((document.getElementById('es-delw') || {}).value || '').trim().toUpperCase();
      if (w !== 'SUPPRIMER' && w !== 'DELETE') { set({ delWord: w, delErr: CL.en ? 'Type DELETE to confirm.' : 'Tapez SUPPRIMER pour confirmer.' }); return; }
      set({ busy: true, delErr: '', delWord: w });
      api('delete-account', { method: 'POST', body: { confirm: w } }).then(function (j) {
        if (j && j.ok) { set({ busy: false, delOpen: false, view: 'deleted', me: null, trips: null, prefs: null, choices: null }); return; }
        set({ busy: false, delErr: (j && j.message) || 'La suppression n’a pas abouti. Réessayez.' });
      }).catch(function () { set({ busy: false, delErr: 'Connexion interrompue. Réessayez.' }); });
      return;
    }
    if (act === 'letter-ok') { S.letterDone = true; api('letter', { method: 'POST', body: {} }); render(); window.scrollTo(0, 0); return; }
    if (act === 'inv-own-hide') { S.invOwnHide = true; render(); return; }
    if (act === 'inv-own-out') { var u = location.pathname + '?de=' + REF.code + '&inv=' + REF.inv; api('logout', { method: 'POST', body: {} }).then(function () { location.href = u; }); return; }
    if (act === 'logout') { try { localStorage.removeItem('fcp_es_in'); } catch (x) {} api('logout', { method: 'POST', body: {} }).then(function () { set({ view: 'login', me: null, trips: null, prefs: null, choices: null }); }); return; }
    if (act === 'bk-new') { S.bk.pick = true; S.bk.ok = ''; S.bk.msg = ''; render(); window.scrollTo(0, 0); return; }
    if (act === 'bk-pick') { var bg = S.bk.trav[+t.dataset.i]; S.bk.pick = false; S.bk.err = {}; S.bk.msg = ''; S.bk.edit = { title: '', travellers: bg ? bg.traveller : '', cities: '', welcome: '', advisor: { name: cap((S.me.contact || {}).first_name || ''), phone: '' }, refs: bg ? bg.refs.slice() : [], pool: bg ? bg.refs.slice() : [], hotels: [], steps: [] }; render(); window.scrollTo(0, 0); return; }
    if (act === 'bk-edit') { var bkx = (S.bk.list || []).filter(function (x) { return x.id === t.dataset.id; })[0]; if (bkx) { var pool = []; (S.bk.trav || []).forEach(function (g) { if (g.refs.some(function (r) { return bkx.refs.indexOf(r) >= 0; }) || g.traveller === bkx.travellers) pool = pool.concat(g.refs); }); S.bk.edit = Object.assign(JSON.parse(JSON.stringify(bkx)), { pool: pool }); S.bk.err = {}; S.bk.msg = ''; S.bk.ok = ''; render(); window.scrollTo(0, 0); } return; }
    if (act === 'bk-addh') { bkKeep(); S.bk.edit.hotels = (S.bk.edit.hotels || []).concat([{ name: '', detail: '', from: '', nights: 1 }]); render(); return; }
    if (act === 'bk-adds') { bkKeep(); S.bk.edit.steps = (S.bk.edit.steps || []).concat([{ kind: 'table', date: '', time: '' }]); render(); return; }
    if (act === 'bk-delh' || act === 'bk-dels') { bkKeep(); S.bk.edit[act === 'bk-delh' ? 'hotels' : 'steps'].splice(+t.dataset.i, 1); render(); return; }
    if (act === 'bk-cancel') { S.bk.edit = null; S.bk.pick = false; S.bk.err = {}; S.bk.msg = ''; render(); return; }
    if (act === 'bk-save') { if (!S.busy) bkSend(); return; }
    if (act === 'bk-remove') { if (!window.confirm('Supprimer ce carnet ? Le lien envoyé au voyageur ne fonctionnera plus.')) return; S.busy = true; api('travel-books', { method: 'POST', body: { account: S.account, action: 'delete', id: S.bk.edit.id } }).then(function (j) { S.busy = false; if (j.ok) { S.bk.list = j.books || []; S.bk.edit = null; S.bk.ok = 'Carnet supprimé.'; } else { S.bk.msg = j.message || 'Suppression impossible.'; } render(); }); return; }
    if (act === 'bk-copy') { var u0 = t.dataset.url; (navigator.clipboard ? navigator.clipboard.writeText(u0) : Promise.reject()).then(function () { t.textContent = 'Lien copié'; }).catch(function () { window.prompt('Lien du carnet', u0); }); return; }
    if (act === 'of-new') { S.of.edit = { advantages: {}, themes: [], photos: [] }; S.of.err = {}; S.of.msg = ''; S.of.ok = ''; render(); window.scrollTo(0, 0); return; }
    if (act === 'of-edit') { var ofx = (S.of.list || []).filter(function (x) { return x.id === t.dataset.id; })[0]; if (ofx) { S.of.edit = JSON.parse(JSON.stringify(ofx)); S.of.err = {}; S.of.msg = ''; S.of.ok = ''; render(); window.scrollTo(0, 0); } return; }
    if (act === 'of-rq') { S.of.rq = t.dataset.id ? { id: t.dataset.id, mode: t.dataset.mode, err: {} } : null; S.of.ok = ''; render(); return; }
    if (act === 'of-rqsend') { if (!S.busy && S.of.rq) rqSend(t.dataset.op); return; }
    if (act === 'of-delph') { ofKeep(); S.of.edit.photos.splice(+t.dataset.i, 1); render(); return; }
    if (act === 'of-cancel') { S.of.edit = null; S.of.err = {}; S.of.msg = ''; render(); return; }
    if (act === 'of-save' || act === 'of-submit') { if (!S.busy) ofSend(act === 'of-submit' ? 'submit' : 'save'); return; }
    if (act === 'pjnew') { set({ pj: { kind: 'voyage', travellers: '2' }, pjErr: {}, pjMsg: '', pjDone: '' }); return; }
    if (act === 'pjcancel') { set({ pj: null, pjErr: {}, pjMsg: '' }); return; }
    if (act === 'adddate') {
      var l = (root.querySelector('[name="dlabel"]').value || '').trim(), d = +root.querySelector('[name="dday"]').value, m = +root.querySelector('[name="dmonth"]').value;
      if (l.length < 2) { set({ prefsMsg: { ok: false, t: 'Indiquez l’occasion, par exemple « Anniversaire ».' } }); return; }
      var maxd = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][m - 1]; if (d > maxd) d = maxd;
      S.dates.push({ label: l, date: (m < 10 ? '0' : '') + m + '-' + (d < 10 ? '0' : '') + d });
      set({ prefsDirty: true, prefsMsg: '' }); return;
    }
    if (act === 'addtrip') {
      var tp = (root.querySelector('[name="tplace"]').value || '').trim(), tf = root.querySelector('[name="tfrom"]').value, tt = root.querySelector('[name="tto"]').value;
      if (tp.length < 2 || !/^\d{4}-\d{2}-\d{2}$/.test(tf)) { set({ prefsMsg: { ok: false, t: 'Indiquez la destination et la date d’arrivée.' } }); return; }
      if (!/^\d{4}-\d{2}-\d{2}$/.test(tt) || tt < tf) tt = tf;
      S.prefs = S.prefs || {}; S.prefs.trips = (S.prefs.trips || []).concat([{ place: tp, from: tf, to: tt }]).sort(function (a, b) { return a.from < b.from ? -1 : 1; });
      set({ prefsDirty: true, prefsMsg: '' }); return;
    }
    if (act === 'saveprefs') {
      set({ busy: true, prefsMsg: '' });
      api('preferences', { method: 'POST', body: { prefs: S.prefs || {}, dates: S.dates } }).then(function (j) {
        if (j.ok) { var p = j.prefs || {}; if (Array.isArray(p)) p = {}; set({ busy: false, prefs: p, dates: j.dates || [], prefsDirty: false, prefsMsg: { ok: true, t: S.sec === 'envies' ? 'Enregistré. La Maison prépare votre sélection.' : 'Enregistré. La Maison en tiendra compte à chaque trajet.' } }); }
        else if (j.__status === 401) set({ busy: false, view: 'login', me: null });
        else set({ busy: false, prefsMsg: { ok: false, t: j.message || 'L’enregistrement n’a pas abouti. Réessayez.' } });
      }).catch(function () { set({ busy: false, prefsMsg: { ok: false, t: 'Connexion interrompue. Réessayez.' } }); });
    }
  }
  function onInput(e) { if (e.target.closest('[data-prefnote]')) { S.prefsDirty = true; } var af = e.target.getAttribute && e.target.getAttribute('data-addr-in'); if (af && S.bk) { S.bk[af] = e.target.value; S.bk[af + '_ll'] = null; S.bk[af + '_pc'] = null; suggest(af, e.target.value); } }
  function onSubmit(e) {
    var f = e.target.closest('form[data-form]');
    if (!f) return;
    e.preventDefault();
    if (f.dataset.form === 'book') { checkBk(); return; }
    if (f.dataset.form === 'amb') {
      var fd = new FormData(f), AF = { civ: String(fd.get('civ') || ''), first: String(fd.get('first') || '').trim(), last: String(fd.get('last') || '').trim(), lang: String(fd.get('lang') || 'fr') };
      if (AF.first.length < 2) { AF.err = CL.en ? 'Enter their first name.' : 'Indiquez son prénom.'; S.ambF = AF; render(); return; }
      AF.busy = true; S.ambF = AF; render();
      api('invite', { method: 'POST', body: { civ: AF.civ, first: AF.first, last: AF.last, lang: AF.lang } }).then(function (j) {
        if (!j.ok) { S.ambF = Object.assign(AF, { busy: false, err: j.message || (CL.en ? 'The invitation could not be prepared.' : 'L’invitation n’a pas pu être préparée.') }); render(); return; }
        S.ambF = {}; var R1 = S.reco || {};
        var txt = CL.en ? j.first + ', French Class Prestige has prepared an invitation in your name, on behalf of ' + (R1.name || '') + '. It opens directly to your space.' : j.first + ', French Class Prestige a préparé une invitation à votre nom, de la part de ' + (R1.name || '') + '. Elle ouvre directement votre espace.';
        S.reco = null; render();
        if (navigator.share) navigator.share({ title: CL.en ? 'Your invitation' : 'Votre invitation', text: txt, url: j.url }).catch(function () {});
        else if (navigator.clipboard) navigator.clipboard.writeText(txt + ' ' + j.url).then(function () { set({ recoMsg: CL.en ? 'Invitation copied. Paste it in a message.' : 'Invitation copiée. Collez-la dans un message.' }); });
        else window.prompt('', j.url);
      }).catch(function () { S.ambF = Object.assign(AF, { busy: false, err: CL.en ? 'Connection interrupted.' : 'Connexion interrompue.' }); render(); });
      return;
    }
    if (f.dataset.form === 'addco') { submitAddCo(f); return; }
    if (f.dataset.form === 'ci') { submitCi(f); return; }
    if (f.dataset.form === 'project') {
      readPj();
      var P = S.pj, E = {};
      if ((P.destination || '').trim().length < 2) E.destination = 'Indiquez une destination ou un lieu.';
      if (!P.date_start) E.date_start = 'Choisissez une date de début.';
      if (!(+P.travellers >= 1 && +P.travellers <= 60)) E.travellers = 'Indiquez le nombre de personnes (1 à 60).';
      if (!S.me.contact.has_phone && (P.phone || '').replace(/\D/g, '').length < 8) E.phone = 'Indiquez un numéro joignable.';
      if (!P.consent) E.consent = 'Merci d’accepter le traitement de votre demande.';
      if (Object.keys(E).length) { set({ pjErr: E, pjMsg: '' }); return; }
      set({ busy: true, pjErr: {}, pjMsg: '' });
      api('project', { method: 'POST', body: { kind: P.kind, destination: P.destination, date_start: P.date_start, date_end: P.date_end || '', travellers: +P.travellers, wishes: P.wishes || '', phone: P.phone || '', consent: true, locale: CL.lang } }).then(function (j) {
        if (j.ok) { S.busy = false; S.pj = null; S.pjVoice = ''; S.pjDone = j.reference || ''; loadTrips(); try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (x) {} }
        else if (j.__status === 401) set({ busy: false, view: 'login', me: null });
        else set({ busy: false, pjErr: j.errors || {}, pjMsg: j.message || (j.errors ? 'Vérifiez les champs indiqués.' : 'L’envoi n’a pas abouti. Réessayez, ou écrivez-nous sur WhatsApp.') });
      }).catch(function () { set({ busy: false, pjMsg: 'Connexion interrompue. Réessayez, ou écrivez-nous sur WhatsApp.' }); });
      return;
    }
    if (f.dataset.form === 'code') {
      var code = (f.querySelector('input[name="code"]').value || '').replace(/\D/g, '');
      if (code.length !== 6) { set({ err: 'Saisissez les 6 chiffres reçus par e-mail.' }); return; }
      set({ busy: true, err: '' });
      api('code', { method: 'POST', body: { email: S.email, code: code } }).then(function (j) {
        if (j.ok) { S.busy = false; S.err = ''; loadMe(); } else set({ busy: false, err: j.message || 'Code incorrect.' });
      }).catch(function () { set({ busy: false, err: 'Connexion interrompue. Réessayez.' }); });
      return;
    }
    if (f.dataset.form === 'cprofile') {
      var C = S.cp; if (!C) return;
      var pv = f.querySelector('[name="provider"]'); C.provider = pv ? pv.value : '';
      if (!C.employees || !C.regular || !C.trips || !C.needs.length) { set({ cpErr: 'Répondez aux quatre premières questions ; le budget reste facultatif.' }); return; }
      set({ busy: true, cpErr: '' });
      api('company-profile', { method: 'POST', body: { account: S.account, employees: C.employees, regular: C.regular, trips: C.trips, needs: C.needs, provider: C.provider, budget: C.budget } }).then(function (j) {
        if (j && j.ok) {
          var a = coAcct(); if (a) { a.profile = { employees: C.employees, regular: C.regular, trips: C.trips, needs: C.needs.slice(), provider: C.provider, budget: C.budget }; a.profile_done = true; }
          set({ busy: false, sec: 'home', cp: null });
        } else set({ busy: false, cpErr: (j && j.message) || 'L’enregistrement n’a pas abouti. Réessayez.' });
      }).catch(function () { set({ busy: false, cpErr: 'Connexion interrompue. Réessayez.' }); });
      return;
    }
    if (f.dataset.form === 'signup') {
      var su = readSu(f);
      su.locale = CL.en ? 'en' : 'fr';
      var er = {};
      if (su.type === 'company' && su.company.length < 2) er.company = 'Indiquez le nom de votre société.';
      if (su.type === 'company' && !su.department) er.department = 'Choisissez le département concerné.';
      if (su.first_name.length < 2) er.first_name = 'Indiquez votre prénom.';
      if (!su.last_name) er.last_name = 'Indiquez votre nom.';
      if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(su.email)) er.email = 'Indiquez une adresse e-mail valide.';
      if (su.phone.replace(/\D/g, '').length < 9) er.phone = 'Indiquez un numéro joignable.';
      if (!su.terms) er.terms = 'Acceptez les conditions de réservation pour continuer.';
      if (Object.keys(er).length) { set({ su: su, suErr: er, err: '' }); return; }
      set({ su: su, suErr: {}, busy: true, err: '', email: su.email });
      su.locale = CL.lang;
      if (su.type === 'company') su.account_type = 'company';
      if (REF) { su.de = REF.code; if (REF.inv) su.inv = REF.inv; }
      api('signup', { method: 'POST', body: su }).then(function (j) {
        if (j.ok) { try { localStorage.removeItem('fcp_de'); } catch (x) {} set({ busy: false, view: 'sent', welcome: true }); }
        else set({ busy: false, suErr: j.errors || {}, err: j.errors ? '' : (j.message || 'La création n’a pas abouti. Réessayez.') });
      }).catch(function () { set({ busy: false, err: 'Connexion interrompue. Réessayez.' }); });
      return;
    }
    var email = (f.querySelector('input[name="email"]').value || '').trim();
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { set({ email: email, err: 'Indiquez une adresse e-mail valide.' }); return; }
    set({ email: email, busy: true, err: '' });
    api('login', { method: 'POST', body: REF ? { email: email, de: REF.code, locale: CL.lang } : { email: email } }).then(function (j) {
      if (j.ok) set({ busy: false, view: 'sent' }); else set({ busy: false, err: j.message || 'L’envoi n’a pas abouti. Réessayez.' });
    }).catch(function () { set({ busy: false, err: 'L’envoi n’a pas abouti. Réessayez.' }); });
  }

  function boot() {
    var holder = document.getElementById('fcp-espace');
    if (!holder) { holder = document.createElement('div'); holder.id = 'fcp-espace'; document.body.insertBefore(holder, document.body.firstChild); }
    holder.removeAttribute('style'); root = holder;
    document.body.classList.add('fcp-espace-page');
    var st = document.createElement('style'); st.textContent = CSS + '#fcp-espace .es-skel{display:block;height:12px;border-radius:6px;background:linear-gradient(90deg,rgba(11,31,58,.06) 0%,rgba(11,31,58,.13) 50%,rgba(11,31,58,.06) 100%);background-size:200% 100%;animation:esSk 1.3s ease-in-out infinite}@keyframes esSk{0%{background-position:100% 0}100%{background-position:-100% 0}}@media (prefers-reduced-motion:reduce){#fcp-espace .es-skel{animation:none}}'; document.head.appendChild(st);
    if (!document.querySelector('link[data-fcp-fonts]')) { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = FONTS; l.setAttribute('data-fcp-fonts', ''); document.head.appendChild(l); }
    root.addEventListener('click', onClick);
    root.addEventListener('submit', onSubmit);
    root.addEventListener('input', onInput);
    // Réservation de table : champs texte gardés sans redessiner ; cases, listes et date redessinent.
    root.addEventListener('input', function (e) {
      var k = e.target.getAttribute && e.target.getAttribute('data-tbin'); if (!k || !S.tb || k === 'date') return;
      S.tb[k] = e.target.value;
      if (S.tb.err && S.tb.err[k]) { S.tb.err[k] = ''; var nx = e.target.parentNode && e.target.parentNode.nextElementSibling; if (nx && nx.classList.contains('es-err')) nx.remove(); }
    });
    root.addEventListener('change', function (e) {
      var g = e.target.getAttribute && function (n) { return e.target.getAttribute(n); }; if (!g || !S.tb) return;
      if (g('data-tbin') === 'date') { S.tb.date = e.target.value; S.tb.err.date = ''; render(); }
      else if (g('data-tbck')) { S.tb[g('data-tbck')] = !!e.target.checked; render(); }
      else if (g('data-tbage') !== null) { var v = e.target.value; S.tb.kids[+g('data-tbage')] = v === '' ? null : +v; S.tb.err.children = ''; render(); }
    });
    root.addEventListener('change', function (e) {
      if (e.target.name === 'ofphoto' && S.of && S.of.edit) { ofUpload(e.target.files); return; }
      var n = e.target.name;
      if (S.bk && (n === 'origin' || n === 'destination')) { readBk(); geocode(n); setTimeout(function () { if (S.sugItems && S.sugItems[n] && S.sugItems[n].length && document.activeElement && document.activeElement.name !== n && !(document.activeElement.dataset && document.activeElement.dataset.pick)) { S.sugItems[n] = []; var bx = root.querySelector('[data-sug="' + n + '"]'); if (bx) bx.innerHTML = ''; } }, 250); }
      else if (S.bk && e.target.hasAttribute('data-kid')) { readBk(); render(); }
      else if (S.bk && (n === 'date' || n === 'time')) { readBk(); requote(); }
    });
    pwaSetup();
    pushInit();
    window.addEventListener('beforeunload', function (e) { readNote(); if (S.prefsDirty && (S.sec === 'prefs' || S.sec === 'envies')) { e.preventDefault(); e.returnValue = ''; } });
    var cr = /#cartes\?etat=(ok|annule)(?:&s=(cs_[A-Za-z0-9_]+))?/.exec(location.hash);
    if (cr) { S.sec = 'cards'; try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {} if (cr[1] === 'ok' && cr[2]) { S.cardsBusy = true; api('cards', { method: 'POST', body: { action: 'confirm', session: cr[2] } }).then(function (j) { S.cardsBusy = false; S.cards = { enabled: true, cards: (j && j.cards) || [] }; S.cardsMsg = CL.en ? 'Card added.' : 'Carte ajoutée.'; render(); }); } }
    var pm = /#paiement\?ref=(FCP-\d{4}-\d{6})&etat=(ok|annule)/.exec(location.hash);
    if (pm) { try { localStorage.setItem('fcp_espace_acct', 'perso'); } catch (e) {} S.sec = 'book'; S.bkDone = { ref: pm[1], paid: pm[2] === 'ok', cancel: pm[2] !== 'ok' }; try { history.replaceState(null, '', location.pathname); } catch (e) {} }
    var m = /[?&]t=([a-f0-9]{64})/.exec(location.search);
    if (m) {
      set({ view: 'verify' });
      try { history.replaceState(null, '', location.pathname); } catch (e) {}
      api('verify', { method: 'POST', body: { token: m[1] } }).then(function (j) {
        if (j.ok) loadMe(); else set({ err: j.message || 'Ce lien n’est plus valable.' });
      }).catch(function () { set({ err: 'Connexion impossible pour le moment.' }); });
    } else {
      var known = ''; try { known = localStorage.getItem('fcp_es_in') || ''; } catch (e) {}
      if (!known && !REF) S.view = 'login'; // pas de session connue sur cet appareil : formulaire tout de suite, vérification en arrière-plan
      render(); loadMe();
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
