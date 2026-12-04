/*! French Class Prestige — Mon espace v3 : application client (Mon voyage, Trajets, Messages, Profil) */
(function () {
  'use strict';
  var API = '/wp-json/fcp/v1/portal/';
  var LOGO = 'https://www.frenchclassprestige.com/wp-content/uploads/2026/11/fcp-logo-header.png';
  var WA_NUM = '33656898611';
  function wa(t) { return 'https://wa.me/' + WA_NUM + '?text=' + encodeURIComponent(t || 'Bonjour French Class Prestige, je vous écris depuis mon espace.'); }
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
    'body.fcp-espace-page.es-dash .gt_float_switcher,body.fcp-espace-page.es-dash #gt_float_wrapper,body.fcp-espace-page.es-dash [class*="wa__btn_popup"],body.fcp-espace-page.es-dash [class*="joinchat"],body.fcp-espace-page.es-dash [class*="whatsapp-float"],body.fcp-espace-page.es-dash [class*="wa-float"],body.fcp-espace-page.es-dash .qlwapp,body.fcp-espace-page.es-dash #ht-ctc-chat{display:none!important}',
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
    '#fcp-espace .es-pg{padding:calc(44px + env(safe-area-inset-top)) 16px 24px;display:flex;flex-direction:column;gap:16px}',
    '#fcp-espace .es-pg h1{font-size:34px;margin:0 8px;line-height:1.1}',
    '#fcp-espace .es-back{align-self:flex-start;background:none;border:0;font-family:inherit;font-size:13px;color:var(--gold-t);cursor:pointer;padding:4px 8px;margin-bottom:-6px}',
    '#fcp-espace .es-next{margin:-48px 0 0;background:#fff;border:1px solid var(--line);border-radius:8px;box-shadow:0 12px 30px rgba(5,14,31,.16);padding:18px;display:flex;flex-direction:column;gap:14px}',
    '#fcp-espace .es-next .t{font-family:"Cormorant Garamond",Georgia,serif;font-size:26px;line-height:1.05}',
    '#fcp-espace .es-chipst{font-size:11px;padding:4px 10px;border-radius:12px;background:rgba(176,141,79,.15);color:var(--gold-t);white-space:nowrap}',
    '#fcp-espace .es-chipst.n{background:rgba(11,31,58,.08);color:var(--navy)}',
    '#fcp-espace .es-drv{display:flex;align-items:center;gap:12px;padding-top:12px;border-top:1px solid var(--line)}',
    '#fcp-espace .es-av{overflow:hidden;width:44px;height:44px;flex:0 0 auto;border-radius:22px;background:var(--navy);color:#C9A867;display:flex;align-items:center;justify-content:center;font-family:"Cormorant Garamond",Georgia,serif;font-size:19px}',
    '#fcp-espace .es-main-btn{height:50px;width:100%;background:var(--navy);color:var(--ivory);border:0;border-radius:2px;font-family:inherit;font-size:12px;letter-spacing:2px;text-transform:uppercase;cursor:pointer;display:flex;align-items:center;justify-content:center;text-decoration:none;position:relative}',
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
    '#fcp-espace .es-tabs div{width:100%;max-width:520px;display:grid;grid-template-columns:repeat(var(--n,4),minmax(0,1fr))}',
    '#fcp-espace .es-tabs button{background:transparent;border:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;font-family:inherit;font-size:10px;letter-spacing:1px;text-transform:uppercase;color:rgba(11,31,58,.45);cursor:pointer;position:relative}',
    '#fcp-espace .es-tabs button[aria-current="page"]{color:var(--navy)}',
    '#fcp-espace .es-tabs .es-cdot{top:10px;right:calc(50% - 18px)}',
    '#fcp-espace .es-app .es-main{padding:0;max-width:none}',
    '#fcp-espace .es-app .es-form{grid-template-columns:1fr}',
    '#fcp-espace .es-app .es-sticky{bottom:calc(82px + env(safe-area-inset-bottom))}',
    '#fcp-espace .es-app .es-quick{grid-template-columns:1fr 1fr}'
  ].join('\n');

  var ICONS = {
    home: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>',
    trips: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M4 16l1.6-5.2A2 2 0 0 1 7.5 9.4h9a2 2 0 0 1 1.9 1.4L20 16v3h-2.5M4 16v3h2.5M4 16h16M8 19h8"/><circle cx="7.5" cy="16.5" r="0.6"/><circle cx="16.5" cy="16.5" r="0.6"/></svg>',
    projects: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M9 3v18M12 8h4M12 12h4M12 16h2"/></svg>',
    prefs: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg>'
  };
  var TABD = { home: 'M4 11l8-7 8 7v9h-5v-6H9v6H4z', trips: 'M4 7h16v3a2 2 0 0 0 0 4v3H4v-3a2 2 0 0 0 0-4z', msg: 'M20 11.6a8 8 0 0 1-11.8 7L4 20l1.4-4.1A8 8 0 1 1 20 11.6z', profile: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20c1.5-4 4.5-6 8-6s6.5 2 8 6' };
  function tsvg(k) { return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="' + TABD[k] + '"></path></svg>'; }
  var KINDS = [['voyage', 'Voyage sur mesure'], ['experience', 'Expérience privée'], ['conciergerie', 'Conciergerie'], ['evenement', 'Événement'], ['hebergement', 'Hébergement']];
  var KIND_L = {}; KINDS.forEach(function (k) { KIND_L[k[0]] = k[1]; });
  var MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  var MONTHS_L = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  var DAYS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];

  var S = { view: 'loading', me: null, account: 'perso', sec: 'home', tab: 'up', trips: null, role: '', email: '', err: '', busy: false,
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
  function viewLogin() {
    if (S.view === 'sent') {
      return '<div class="es-card es-login"><span class="es-serif">Le lien est parti.</span>' +
        '<p style="margin:0">Si un compte existe pour <strong>' + esc(S.email) + '</strong>, vous venez de recevoir un e-mail. Ouvrez le lien depuis cet appareil : il est valable 20 minutes et ne sert qu’une fois.</p>' +
        '<p class="es-note">Rien reçu ? Regardez dans les indésirables, ou écrivez-nous sur WhatsApp.</p>' +
        '<div class="es-row" style="justify-content:flex-start"><button type="button" class="es-btn ghost" data-act="again">Utiliser une autre adresse</button><a class="es-btn ghost" href="' + wa() + '" target="_blank" rel="noopener">WhatsApp</a></div></div>';
    }
    return '<form class="es-card es-login" data-form="login" novalidate>' +
      '<span class="es-serif">Accédez à votre espace</span>' +
      '<p style="margin:0">Indiquez l’adresse e-mail utilisée pour vos demandes. Nous vous envoyons un lien de connexion, sans mot de passe.</p>' +
      '<label>Adresse e-mail<input type="email" name="email" autocomplete="email" required value="' + esc(S.email) + '" placeholder="vous@exemple.com"></label>' +
      (S.err ? '<p class="es-err" role="alert">' + esc(S.err) + '</p>' : '') +
      '<button type="submit" class="es-btn"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Envoi…' : 'Recevoir mon lien') + '</button>' +
      '<p class="es-note">Votre espace s’ouvre dès votre première demande. Entreprises et partenaires : votre accès est créé par la Maison.</p>' +
      '</form>';
  }

  /* ---------- Éléments ---------- */
  function rideHtml(r) {
    if (!r || !r.status) return '';
    var steps = [['en_route', 'En route'], ['on_site', 'Sur place'], ['on_board', 'À bord'], ['done', 'Terminée']];
    return '<div class="es-ride' + (r.status === 'done' ? ' done' : '') + '"><span class="es-dot"></span><span><strong>' + esc(r.label) + '</strong>' + (r.time ? ' · ' + esc(r.time) : '') + '</span></div>' +
      '<div class="es-rsteps">' + steps.map(function (x) { return '<span class="' + ((r.steps || []).indexOf(x[0]) >= 0 ? 'on' : '') + '"><i></i>' + x[1] + '</span>'; }).join('') + '</div>';
  }
  function tripCard(t, dark) {
    var meta = [t.reference, t.passengers ? t.passengers + (t.passengers > 1 ? ' passagers' : ' passager') : '', t.flight ? 'Vol ' + t.flight : '', t.train ? 'Train ' + t.train : ''].filter(Boolean).join(' · ');
    return '<article class="es-card' + (dark ? ' dark' : '') + '">' +
      (dark ? '<span class="es-k">Votre prochaine prise en charge</span>' : '') +
      '<span class="es-when">' + esc(fmtDate(t.date, t.time)) + '</span>' +
      '<span class="es-route">' + esc(t.origin || 'Départ à préciser') + ' → ' + esc(t.destination || 'À préciser') + '</span>' +
      (t.traveller ? '<span class="es-meta">Pour ' + esc(t.traveller) + '</span>' : '') +
      '<span class="es-meta">' + esc(meta) + (t.total ? ' · ' + esc(t.total) : '') + '</span>' +
      '<span class="es-pill' + (isDone(t.status) ? ' done' : '') + '">' + esc(t.statusLabel) + '</span>' +
      (t.chauffeur && t.upcoming ? '<span class="es-meta">' + (/^en/i.test(document.documentElement.lang || '') ? 'Your chauffeur: ' : 'Votre chauffeur : ') + esc([t.chauffeur.name, t.chauffeur.vehicle, t.chauffeur.plate].filter(Boolean).join(' · ')) + '</span>' : '') + rideHtml(t.ride) +
      (t.chauffeur && t.upcoming ? '<div class="es-row" style="justify-content:flex-start;margin-top:8px"><button type="button" class="es-btn ghost es-chatbtn" data-act="chat" data-ref="' + esc(t.reference) + '">' + (CL.en ? 'Message my chauffeur' : 'Écrire à mon chauffeur') + (t.chatUnread ? '<span class="es-cdot"></span>' : '') + '</button></div>' : '') +
      (dark ? '<div class="es-row" style="justify-content:flex-start;margin-top:6px"><a class="es-btn ghost" href="' + wa('Bonjour French Class Prestige, au sujet de ma demande ' + t.reference + '.') + '" target="_blank" rel="noopener">Modifier ou poser une question</a></div>' : '') +
      '</article>';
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
      '</article>';
  }

  /* ---------- Sections (maquette validée) ---------- */
  function firstName(n) { return String(n || '').split(' ')[0]; }
  function chatOk(t) { return !!(t.chauffeur && t.upcoming && !isDone(t.status)); }
  function upcoming() { var up = trips().filter(function (t) { return t.upcoming && !isDone(t.status); }); up.sort(function (x, y) { return ((x.date || '9') + (x.time || '')) < ((y.date || '9') + (y.time || '')) ? -1 : 1; }); return up; }
  function habits() {
    var seen = {}, out = [];
    trips().slice().sort(function (a, b) { return (b.date || '') < (a.date || '') ? -1 : 1; }).forEach(function (t) {
      if (t.upcoming || !t.origin || !t.destination || t.origin === 'Mise à disposition' || out.length >= 2) return;
      var k = (t.origin + '→' + t.destination).toLowerCase(); if (seen[k]) return; seen[k] = 1; out.push(t);
    });
    return out;
  }
  function shortRoute(t) { var c = function (a) { a = String(a || ''); return a.length > 30 ? a.split(',')[0] : a; }; return c(t.origin || 'Départ à préciser') + ' → ' + c(t.destination || 'à préciser'); }
  function drvAv(t) {
    return t.chauffeur && t.chauffeur.photo ? '<img alt="" src="' + API + 'driver-photo?ref=' + encodeURIComponent(t.reference) + '" style="width:100%;height:100%;border-radius:50%;object-fit:cover">' : esc(firstName(t.chauffeur && t.chauffeur.name).charAt(0) || 'C');
  }
  function headHome() {
    var me = S.me, first = me.contact.first_name || '', a = acc();
    var h = '<div class="es-head"><div class="es-row"><span class="k">' + (a.kind === 'company' ? 'Mobilité · ' + esc(a.name) : a.kind === 'partner' ? 'Partenaire · ' + esc(a.name) : 'Mon voyage') + '</span>';
    if (me.accounts.length > 1) h += '<span class="es-chips">' + me.accounts.map(function (x) { return '<button type="button" class="es-badge" data-acct="' + esc(x.id) + '" aria-pressed="' + (x.id === S.account) + '">' + esc(x.kind === 'personal' ? 'Personnel' : x.name) + '</button>'; }).join('') + '</span>';
    return h + '</div><h1>' + greet() + (first ? ',<br><em>' + esc(first) + '.</em>' : '.') + '</h1></div>';
  }
  function secHome() {
    if (S.trips === null) return '<div class="es-next"><span class="es-note">Chargement…</span></div>';
    var up = upcoming(), n = up[0], h = '';
    if (n) {
      h += '<div class="es-next"><div class="es-row"><span class="es-k">Prochaine prise en charge</span><span class="es-chipst' + (n.chauffeur ? '' : ' n') + '">' + esc(n.chauffeur ? 'Chauffeur attribué' : n.statusLabel) + '</span></div>' +
        '<div style="display:flex;flex-direction:column;gap:4px"><span class="t">' + esc(shortRoute(n)) + '</span><span class="es-meta">' + esc([fmtDate(n.date, n.time), n.flight ? 'Vol ' + n.flight : '', n.train ? 'Train ' + n.train : '', n.traveller ? 'Pour ' + n.traveller : ''].filter(Boolean).join(' · ')) + '</span></div>' +
        (n.ride && n.ride.status ? rideHtml(n.ride) : '') +
        (n.arrival ? '<span class="es-k">' + (CL.en ? 'Your chauffeur is waiting for you' : 'Votre chauffeur vous attend') + '</span><img alt="' + (CL.en ? 'Your vehicle on site' : 'Votre véhicule sur place') + '" src="' + API + 'arrival?ref=' + encodeURIComponent(n.reference) + '" style="width:100%;border-radius:6px;display:block">' : '') +
        (n.chauffeur ? '<div class="es-drv"><span class="es-av">' + drvAv(n) + '</span><span style="display:flex;flex-direction:column;gap:2px;flex:1"><span style="font-size:14px">' + esc(firstName(n.chauffeur.name)) + ', votre chauffeur</span><span class="es-meta" style="font-size:12px">' + esc([n.chauffeur.vehicle, n.chauffeur.plate].filter(Boolean).join(' · ')) + '</span></span></div>' : '<span class="es-meta">Votre chauffeur vous est présenté dès qu’il est attribué, la veille au plus tard.</span>') +
        (chatOk(n) ? '<button type="button" class="es-main-btn" data-act="chat" data-ref="' + esc(n.reference) + '">' + (CL.en ? 'Message my chauffeur' : 'Écrire à mon chauffeur') + (n.chatUnread ? '<span class="es-cdot"></span>' : '') + '</button>' : '<a class="es-main-btn" href="' + wa('Bonjour French Class Prestige, au sujet de ma demande ' + n.reference + '.') + '" target="_blank" rel="noopener">Modifier ou poser une question</a>') + '</div>';
    } else {
      h += '<div class="es-next"><span class="es-k">Votre prochain trajet</span><span class="t">Aucun trajet prévu pour le moment.</span><span class="es-meta">Réservez en quelques instants : la Maison vous confirme, en général sous 30 minutes.</span>' + bookBtn('es-main-btn', 'Réserver un trajet') + '</div>';
    }
    h += '<a class="es-ask" href="' + wa() + '" target="_blank" rel="noopener"><b>✦</b><span>Demandez à la Maison…</span><i>›</i></a>';
    if (up.length > 1) {
      h += '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">Ensuite</span>' + up.slice(1, 3).map(function (t) { return '<button type="button" class="es-hab" data-sec="trips"><span>' + esc(shortRoute(t)) + '<small>' + esc(fmtDate(t.date, t.time)) + '</small></span><em>' + esc(t.statusLabel) + '</em></button>'; }).join('') + '</div>';
    }
    var hb = canBook() ? habits() : [];
    if (hb.length) {
      h += '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">Vos trajets habituels</span>' + hb.map(function (t) { return '<button type="button" class="es-hab" data-again="' + esc(t.reference) + '"><span>' + esc(shortRoute(t)) + '<small>' + esc(t.passengers ? t.passengers + (t.passengers > 1 ? ' passagers' : ' passager') : 'Même trajet, mêmes préférences') + '</small></span><em>Réserver ›</em></button>'; }).join('') + '</div>';
    }
    var pj = projects().filter(function (p) { return !isDone(p.status); })[0];
    if (pj) h += '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">Mon projet en cours</span>' + projectCard(pj) + '</div>';
    else if (S.account === 'perso') h += '<button type="button" class="es-hab" data-sec="projects" data-new="1" style="border-color:#B08D4F;background:#F6F1E7"><span><b style="font-family:\'Cormorant Garamond\',Georgia,serif;font-weight:400;font-size:21px">Composer un projet</b><small>Voyage, expérience, conciergerie, hébergement</small></span><em>›</em></button>';
    var last = trips().filter(function (t) { return !t.upcoming && /closed|mission|accepted/.test(t.status); }).sort(function (a, b) { return (b.date || '') < (a.date || '') ? -1 : 1; })[0];
    if (last) h += '<div class="es-wc"><span class="es-k">Votre dernier trajet · ' + esc(fmtDate(last.date, last.time)) + '</span><span style="font-size:14px">' + esc(shortRoute(last)) + (last.chauffeur ? ' · avec ' + esc(firstName(last.chauffeur.name)) : '') + '</span>' +
      '<div class="es-chips">' + (canBook() && last.origin && last.destination && last.origin !== 'Mise à disposition' ? '<button type="button" class="es-chip" data-again="' + esc(last.reference) + '" data-rev="1">Trajet retour</button>' : '') + '<a class="es-chip" style="display:inline-flex;align-items:center;text-decoration:none" href="' + wa('Bonjour, au sujet de mon trajet ' + last.reference + '.') + '" target="_blank" rel="noopener">Un mot à la Maison</a></div></div>';
    return h;
  }

  function tripRow(t) {
    var past = !t.upcoming || isDone(t.status);
    return '<div class="es-wc"><div class="es-row"><span class="es-meta" style="font-size:12px">' + esc(fmtDate(t.date, t.time)) + '</span><span class="es-chipst' + (past ? ' n' : '') + '">' + esc(t.statusLabel) + '</span></div>' +
      '<span class="t">' + esc(shortRoute(t)) + '</span>' +
      '<span class="es-meta">' + esc([t.reference, t.passengers ? t.passengers + (t.passengers > 1 ? ' passagers' : ' passager') : '', t.flight ? 'Vol ' + t.flight : '', t.traveller ? 'Pour ' + t.traveller : '', t.total || ''].filter(Boolean).join(' · ')) + '</span>' +
      (t.chauffeur && t.upcoming ? '<span class="es-meta">Chauffeur : ' + esc([firstName(t.chauffeur.name), t.chauffeur.vehicle, t.chauffeur.plate].filter(Boolean).join(' · ')) + '</span>' : '') + rideHtml(t.ride) +
      (chatOk(t) ? '<button type="button" class="es-btn ghost es-chatbtn" data-act="chat" data-ref="' + esc(t.reference) + '" style="height:42px">' + (CL.en ? 'Message my chauffeur' : 'Écrire à mon chauffeur') + (t.chatUnread ? '<span class="es-cdot"></span>' : '') + '</button>' : '') +
      (past && canBook() && t.origin && t.destination && t.origin !== 'Mise à disposition' ? '<button type="button" class="es-link" data-again="' + esc(t.reference) + '" style="align-self:flex-start;color:var(--gold-t)">Réserver à nouveau ›</button>' : '') + '</div>';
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
    return h + bookBtn('es-main-btn', bookLabel) + '</div>';
  }

  function secMsg() {
    var th = upcoming().filter(chatOk);
    var h = '<div class="es-pg"><h1>Messages</h1>';
    th.forEach(function (t) {
      h += '<button type="button" class="es-th" data-act="chat" data-ref="' + esc(t.reference) + '"><span class="es-av">' + drvAv(t) + '</span><span class="l"><b>' + esc(firstName(t.chauffeur.name)) + '</b><small>Votre chauffeur · ' + esc(fmtDate(t.date, t.time)) + '</small><small>' + esc(shortRoute(t)) + '</small></span>' + (t.chatUnread ? '<span class="es-cdot"></span>' : '') + '</button>';
    });
    h += '<a class="es-th" href="' + wa() + '" target="_blank" rel="noopener"><span class="es-av" style="font-size:15px">FCP</span><span class="l"><b>La Maison</b><small>Conciergerie French Class Prestige · WhatsApp</small><small>Une question, un changement ? Réponse en général sous 30 minutes.</small></span></a>';
    h += '<p class="es-note" style="margin:0 8px">' + (th.length ? 'Écrivez à votre chauffeur dans votre langue : il lit votre message traduit, et ses réponses vous arrivent traduites. Aucun numéro n’est échangé.' : 'La conversation avec votre chauffeur s’ouvre ici dès qu’il est attribué à votre trajet.') + '</p>';
    return h + '</div>';
  }

  function secProfile() {
    var me = S.me, c = me.contact, a = acc(), P = S.prefs || {}, rows = [];
    if (S.choices) Object.keys(S.choices).forEach(function (k) { var g = S.choices[k]; if (P[k] && g[1][P[k]]) rows.push([g[0], g[1][P[k]]]); });
    if (P.note) rows.push(['Note', P.note.length > 40 ? P.note.slice(0, 39) + '…' : P.note]);
    var pl = places();
    var h = '<div class="es-pg"><div style="display:flex;flex-direction:column;gap:4px"><h1>' + esc([c.first_name, c.last_name].filter(Boolean).join(' ') || 'Mon profil') + '</h1><span class="es-note" style="margin:0 8px">' + esc(a.kind === 'personal' ? 'Client de la Maison' : a.name + (a.role_label ? ' · ' + a.role_label : '')) + '</span></div>' +
      '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-row" style="margin:0 8px"><span class="es-k">Mes préférences</span><button type="button" class="es-link" data-sec="prefs" style="color:var(--gold-t);text-decoration:underline;padding:0;font-size:12px">Modifier</button></span>' +
      '<div class="es-list">' + (rows.length ? rows.map(function (r) { return '<div class="es-li"><span>' + esc(r[0]) + '</span><span class="v">' + esc(r[1]) + '</span></div>'; }).join('') : '<div class="es-li"><span class="es-note">Aucune préférence enregistrée.</span><button type="button" class="es-link" data-sec="prefs" style="color:var(--gold-t)">Les indiquer ›</button></div>') + '</div>' +
      '<span class="es-note" style="margin:0 8px;font-size:12px">Vos préférences sont transmises à chaque chauffeur, sans que vous ayez à les répéter.</span></div>';
    if (pl.length || (S.dates || []).length) {
      h += '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">Adresses et dates qui comptent</span><div class="es-list">' +
        pl.map(function (p) { return '<div class="es-li"><span>★ ' + esc(p.label) + '</span><span class="v m">' + esc(p.address.length > 32 ? p.address.slice(0, 31) + '…' : p.address) + '</span></div>'; }).join('') +
        (S.dates || []).map(function (d) { var x = d.date.split('-'); return '<div class="es-li"><span>' + esc(d.label) + '</span><span class="v">' + (+x[1]) + ' ' + MONTHS_L[+x[0] - 1] + '</span></div>'; }).join('') + '</div></div>';
    }
    h += '<div style="display:flex;flex-direction:column;gap:8px"><span class="es-k8">Mon compte</span><div class="es-list">' +
      '<div class="es-li"><span>E-mail</span><span class="v m">' + esc(c.email || '') + '</span></div>' +
      '<div class="es-li"><span>Téléphone</span><span class="v m">' + (c.has_phone ? 'Enregistré' : 'À indiquer lors d’une réservation') + '</span></div>' +
      (me.accounts.length > 1 ? me.accounts.map(function (x) { return '<div class="es-li"><span>' + esc(x.kind === 'personal' ? 'Compte personnel' : x.name) + '</span>' + (x.id === S.account ? '<span class="v">Actif</span>' : '<button type="button" class="es-link" data-acct="' + esc(x.id) + '" style="color:var(--gold-t)">Basculer ›</button>') + '</div>'; }).join('') : '') +
      '</div></div>';
    h += '<button type="button" class="es-link" data-act="logout" style="color:var(--navy);text-decoration:underline;font-size:13px;align-self:center">Se déconnecter</button>';
    return h + '</div>';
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
    if (S.pjDone) h += '<div class="es-card gold"><span class="es-k">Demande ' + esc(S.pjDone) + '</span><span class="es-serif">Votre projet est entre nos mains.</span><p class="es-note">Un membre de la Maison vous recontacte, en général sous 30 minutes, puis vous adresse une proposition personnalisée.</p></div>';
    if (S.pj) h += pjForm();
    else h += '<div class="es-row"><span class="es-note">Voyages, expériences, conciergerie : tout ce que la Maison compose pour vous.</span><button type="button" class="es-btn" data-act="pjnew">Nouveau projet</button></div>';
    if (S.trips === null) return h + '<p class="es-note">Chargement…</p>';
    if (!list.length && !S.pj) h += '<div class="es-card es-empty"><span class="es-serif">Aucun projet pour le moment</span><p>Un séjour, une soirée, une surprise : dites-nous votre envie, nous composons le reste.</p></div>';
    if (list.length) h += '<div class="es-grid">' + list.map(projectCard).join('') + '</div>';
    return h;
  }

  /* ---------- Réserver depuis Mon espace ---------- */
  var RANGES = [['c', 'Confort', '1 à 3 pers.'], ['e', 'Business', '1 à 3 pers.'], ['s', 'Signature', '1 à 3 pers.'], ['v', 'Van', 'jusqu’à 7'], ['w', 'Van VIP', 'jusqu’à 7'], ['p', 'Sprinter VIP', 'groupes']];
  function newBk() { return { mode: 'transfer', date: '', time: '', origin: '', destination: '', hours: '3', passengers: '1', luggage: '1', flight: '', train: '', range: 'e', other: false, pax_name: '', pax_phone: '', note: '', phone: '' }; }
  function readBk() {
    var f = root.querySelector('form[data-form="book"]'); if (!f || !S.bk) return;
    ['date', 'time', 'origin', 'destination', 'hours', 'passengers', 'luggage', 'flight', 'train', 'pax_name', 'pax_phone', 'note', 'phone'].forEach(function (n) { var el = f.querySelector('[name="' + n + '"]'); if (el) S.bk[n] = el.value; });
    var o = f.querySelector('[name="other"]'); if (o) S.bk.other = o.checked;
  }
  function canBook() { return !!(S.me && S.me.features && S.me.features.book) && S.account === 'perso'; }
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
    var fav = places(), rec = recentPlaces();
    if (!fav.length && !rec.length) return '';
    return '<div class="es-chips" style="margin-top:6px">' +
      fav.map(function (p) { return '<button type="button" class="es-chip" data-fill="' + field + '" data-addr="' + esc(p.address) + '">★ ' + esc(p.label) + '</button>'; }).join('') +
      rec.map(function (a) { return '<button type="button" class="es-chip" data-fill="' + field + '" data-addr="' + esc(a) + '">' + esc(a.length > 28 ? a.slice(0, 27) + '…' : a) + '</button>'; }).join('') + '</div>';
  }
  function secBook() {
    if (S.bkDone) return '<div class="es-card gold"><span class="es-k">Demande ' + esc(S.bkDone) + '</span><span class="es-serif">Votre trajet est entre nos mains.</span><p class="es-note">La Maison vous confirme le tarif et votre chauffeur, en général sous 30 minutes. Vous suivrez tout ici, dans vos trajets.</p><div class="es-row" style="justify-content:flex-start"><button type="button" class="es-btn" data-sec="trips">Voir mes trajets</button><button type="button" class="es-btn ghost" data-sec="book" data-newbk="1">Réserver un autre trajet</button></div></div>';
    var B = S.bk || (S.bk = newBk()), E = S.bkErr || {};
    function err(k) { return E[k] ? '<span class="es-err" style="font-size:12px;letter-spacing:0;text-transform:none">' + esc(E[k]) + '</span>' : ''; }
    function favBtn(k) { return B[k] && B[k].length > 3 && !places().some(function (p) { return p.address === B[k]; }) ? '<button type="button" class="es-link" data-fav="' + k + '" style="font-size:12px;margin-top:4px;align-self:flex-start">★ Ajouter à mes adresses</button>' : ''; }
    var today = new Date(); today.setMinutes(today.getMinutes() - today.getTimezoneOffset()); var min = today.toISOString().slice(0, 10);
    var pc = prefsCount();
    return '<form class="es-card" data-form="book" novalidate>' +
      '<span class="es-k">Réserver</span><h2>Où vous attend-on ?</h2>' +
      '<div class="es-chips" role="group" aria-label="Prestation">' +
      '<button type="button" class="es-chip" data-bkmode="transfer" aria-pressed="' + (B.mode === 'transfer') + '">Transfert</button>' +
      '<button type="button" class="es-chip" data-bkmode="hourly" aria-pressed="' + (B.mode === 'hourly') + '">Mise à disposition</button></div>' +
      '<div class="es-form">' +
      '<label>Date<input type="date" name="date" min="' + min + '" value="' + esc(B.date) + '">' + err('date') + '</label>' +
      '<label>Heure de prise en charge<input type="time" name="time" value="' + esc(B.time) + '">' + err('time') + '</label>' +
      '<label class="full">Prise en charge<input name="origin" value="' + esc(B.origin) + '" placeholder="Adresse, hôtel, aéroport, gare" autocomplete="street-address">' + addrChips('origin') + favBtn('origin') + err('origin') + '</label>' +
      (B.mode === 'transfer'
        ? '<label class="full">Destination<input name="destination" value="' + esc(B.destination) + '" placeholder="Adresse, hôtel, aéroport, gare">' + addrChips('destination') + favBtn('destination') + err('destination') + '</label>'
        : '<label>Durée<select name="hours">' + [3, 4, 5, 6, 7, 8, 10, 12].map(function (h) { return '<option value="' + h + '"' + (String(h) === String(B.hours) ? ' selected' : '') + '>' + h + ' heures</option>'; }).join('') + '</select>' + err('hours') + '</label>' +
          '<label>Programme (facultatif)<input name="destination" value="' + esc(B.destination) + '" placeholder="Ex. rendez-vous, shopping, dîner"></label>') +
      '<label>Passagers<input type="number" name="passengers" min="1" max="60" inputmode="numeric" value="' + esc(B.passengers) + '">' + err('passengers') + '</label>' +
      '<label>Bagages<input type="number" name="luggage" min="0" max="40" inputmode="numeric" value="' + esc(B.luggage) + '"></label>' +
      '<label>Vol (facultatif)<input name="flight" value="' + esc(B.flight) + '" placeholder="Ex. AF 1234"></label>' +
      '<label>Train (facultatif)<input name="train" value="' + esc(B.train) + '" placeholder="Ex. TGV 6201"></label>' +
      '</div>' +
      '<span style="font-size:14px;margin-top:6px">Votre véhicule</span><div class="es-chips">' + RANGES.map(function (r) { return '<button type="button" class="es-chip" data-bkrange="' + r[0] + '" aria-pressed="' + (B.range === r[0]) + '">' + r[1] + ' · ' + r[2] + '</button>'; }).join('') + '</div>' +
      '<div class="es-form" style="margin-top:6px">' +
      '<label class="es-check full"><input type="checkbox" name="other"' + (B.other ? ' checked' : '') + ' data-bkother="1"><span>Je réserve pour une autre personne</span></label>' +
      (B.other ? '<label>Nom du passager<input name="pax_name" value="' + esc(B.pax_name) + '"></label><label>Téléphone du passager<input type="tel" name="pax_phone" value="' + esc(B.pax_phone) + '" placeholder="+33 6 …"></label>' + (E.pax ? '<span class="es-err full">' + esc(E.pax) + '</span>' : '') : '') +
      (S.me.contact.has_phone ? '' : '<label>Votre téléphone (WhatsApp)<input type="tel" name="phone" value="' + esc(B.phone) + '" placeholder="+33 6 …">' + err('phone') + '</label>') +
      '<label class="full">Un mot pour la Maison (facultatif)<textarea name="note" maxlength="600" placeholder="Siège enfant, arrêt en route, panneau au nom de…">' + esc(B.note) + '</textarea></label>' +
      '</div>' +
      '<p class="es-note">' + (pc ? 'Vos ' + pc + ' préférence' + (pc > 1 ? 's' : '') + ' à bord seront transmises à votre chauffeur. ' : '') + 'La Maison vous confirme le tarif sur mesure et votre chauffeur, en général sous 30 minutes. Rien n’est débité à ce stade.</p>' +
      (S.bkMsg ? '<p class="es-err" role="alert">' + esc(S.bkMsg) + '</p>' : '') +
      '<div class="es-row" style="justify-content:flex-start"><button type="submit" class="es-btn"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Envoi…' : 'Confier mon trajet à la Maison') + '</button></div>' +
      '</form>';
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
  function submitBk() {
    readBk();
    var B = S.bk, E = {};
    if (!B.date) E.date = 'Choisissez une date.';
    if (!/^\d{2}:\d{2}$/.test(B.time || '')) E.time = 'Indiquez l’heure de prise en charge.';
    if ((B.origin || '').trim().length < 2) E.origin = 'Indiquez le lieu de prise en charge.';
    if (B.mode === 'transfer' && (B.destination || '').trim().length < 2) E.destination = 'Indiquez la destination.';
    if (!(+B.passengers >= 1 && +B.passengers <= 60)) E.passengers = 'Indiquez le nombre de passagers.';
    if (B.other && ((B.pax_name || '').trim().length < 2 || (B.pax_phone || '').replace(/\D/g, '').length < 8)) E.pax = 'Indiquez le nom et le téléphone du passager.';
    if (!S.me.contact.has_phone && (B.phone || '').replace(/\D/g, '').length < 8) E.phone = 'Indiquez un numéro joignable.';
    if (Object.keys(E).length) { set({ bkErr: E, bkMsg: '' }); return; }
    set({ busy: true, bkErr: {}, bkMsg: '' });
    api('book', { method: 'POST', body: { mode: B.mode, date: B.date, time: B.time, origin: B.origin, destination: B.destination, hours: +B.hours, passengers: +B.passengers, luggage: +B.luggage || 0, flight: B.flight, train: B.train, range: B.range, for_other: !!B.other, pax_name: B.pax_name, pax_phone: B.pax_phone, note: B.note, phone: B.phone, locale: 'fr' } }).then(function (j) {
      if (j.ok) { S.busy = false; S.bk = null; S.bkDone = j.reference || ''; loadTrips(); try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (x) {} }
      else if (j.__status === 401) set({ busy: false, view: 'login', me: null });
      else set({ busy: false, bkErr: j.errors || {}, bkMsg: j.message || (j.errors ? 'Vérifiez les champs indiqués.' : 'L’envoi n’a pas abouti. Réessayez, ou écrivez-nous sur WhatsApp.') });
    }).catch(function () { set({ busy: false, bkMsg: 'Connexion interrompue. Réessayez, ou écrivez-nous sur WhatsApp.' }); });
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

  /* ---------- Rendu ---------- */
  function sections() {
    var a = acc();
    if (a.role === 'accounting' || a.role === 'partner_accounting') return [];
    return [['home', 'Mon voyage'], ['trips', 'Trajets'], ['msg', 'Messages'], ['profile', 'Profil']];
  }

  function render() {
    if (!root) return;
    var dash = S.view === 'dash';
    document.body.classList.toggle('es-dash', dash);
    var top = '<div class="es-top"><div class="es-bar"><a href="/" aria-label="French Class Prestige, accueil"><img src="' + LOGO + '" alt="French Class Prestige"></a>' +
      (dash ? '<button type="button" class="es-link" data-act="logout">Se déconnecter</button>' : '<a href="/">Retour au site</a>') + '</div>';
    var hero = '', body = '';
    if (dash) {
      var secs = sections(), a0 = acc();
      if (!secs.length || a0.role === 'accounting' || a0.role === 'partner_accounting') {
        body = '<div class="es-head"><span class="k">Mon espace</span><h1>' + greet() + '.</h1></div><div class="es-body"><div class="es-next"><span class="t">Vos factures et relevés</span><p class="es-note">Ils arrivent prochainement dans cet espace. En attendant, la Maison vous les adresse par e-mail chaque mois.</p><a class="es-main-btn" href="' + wa() + '" target="_blank" rel="noopener">Écrire à la Maison</a><button type="button" class="es-link" data-act="logout" style="color:var(--navy)">Se déconnecter</button></div></div>';
      } else {
        var tabOf = { home: 'home', trips: 'trips', msg: 'msg', profile: 'profile', book: 'trips', projects: 'home', prefs: 'profile' };
        if (!tabOf[S.sec]) S.sec = 'home';
        var back = function (to, label) { return '<button type="button" class="es-back" data-sec="' + to + '">‹ ' + label + '</button>'; };
        if (S.sec === 'home') body = headHome() + '<div class="es-body">' + secHome() + '</div>';
        else if (S.sec === 'trips') body = secTrips();
        else if (S.sec === 'msg') body = secMsg();
        else if (S.sec === 'profile') body = secProfile();
        else body = '<div class="es-pg">' + back(tabOf[S.sec], S.sec === 'prefs' ? 'Profil' : S.sec === 'book' ? 'Trajets' : 'Mon voyage') + (S.sec === 'book' ? '' : '<h1>' + (S.sec === 'prefs' ? 'Mes préférences' : 'Mes projets') + '</h1>') + (S.sec === 'book' ? secBook() : S.sec === 'projects' ? secProjects() : secPrefs()) + '</div>';
        var unread = trips().some(function (t) { return t.chatUnread && chatOk(t); }), cur = tabOf[S.sec];
        body += '<nav class="es-tabs" aria-label="Navigation"><div style="--n:' + secs.length + '">' + secs.map(function (x) {
          return '<button type="button" data-sec="' + x[0] + '"' + (cur === x[0] ? ' aria-current="page"' : '') + '>' + tsvg(x[0]) + x[1] + (x[0] === 'msg' && unread ? '<span class="es-cdot"></span>' : '') + '</button>';
        }).join('') + '</div></nav>';
      }
      body = '<div class="es-app">' + body + '</div>';
    } else if (S.view === 'loading' || S.view === 'verify') {
      hero = '<div class="es-hero"><span class="es-eb">Mon espace</span><h1>' + (S.view === 'verify' ? 'Connexion…' : 'Un instant.') + '</h1></div>';
      body = S.err ? '<div class="es-card es-login"><p class="es-err" role="alert">' + esc(S.err) + '</p><button type="button" class="es-btn" data-act="again">Recevoir un nouveau lien</button></div>' : '';
    } else {
      hero = '<div class="es-hero"><span class="es-eb">Mon espace</span><h1>Vos trajets,<br><em>en un seul endroit.</em></h1></div>';
      body = viewLogin();
    }
    var keepFocus = document.activeElement && root.contains(document.activeElement) ? document.activeElement.name : null;
    root.innerHTML = dash ? body : top + hero + '</div><main class="es-main">' + body + '</main>';
    var inp = root.querySelector('input[name="email"]');
    if (inp && S.view === 'login' && !S.busy) { try { inp.focus({ preventScroll: true }); } catch (e) {} }
    else if (keepFocus) { var el = root.querySelector('[name="' + keepFocus + '"]'); if (el) try { el.focus({ preventScroll: true }); } catch (e) {} }
  }

  /* ---------- Données ---------- */
  function loadTrips() {
    S.trips = null; render();
    api('trips?account=' + encodeURIComponent(S.account)).then(function (j) {
      if (j.__status === 401) { set({ view: 'login', me: null }); return; }
      set({ trips: j.trips || [], role: j.role || '' });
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
        if (j && j.ok) { set({ trips: j.trips || [] }); }
        watchRide();
      }).catch(watchRide);
    }, 45000);
  }
  function loadPrefs() {
    api('preferences').then(function (j) {
      if (!j.ok) { if (j.__status !== 401) set({ choices: 'off' }); return; }
      var p = j.prefs || {}; if (Array.isArray(p)) p = {};
      set({ prefs: p, dates: j.dates || [], choices: j.choices || null, prefsDirty: false });
    }).catch(function () {});
  }
  function loadMe() {
    return api('me').then(function (j) {
      if (!j.ok) { set({ view: 'login' }); return; }
      var saved = '';
      try { saved = localStorage.getItem('fcp_espace_acct') || ''; } catch (e) {}
      var ids = j.accounts.map(function (a) { return a.id; });
      var acct = ids.indexOf(saved) > -1 ? saved : (j.accounts.length > 1 ? j.accounts[1].id : 'perso');
      S.me = j; S.account = acct; S.view = 'dash';
      var m = /#(trajets|projets|preferences)/.exec(location.hash);
      if (m) S.sec = { trajets: 'trips', projets: 'projects', preferences: 'prefs' }[m[1]];
      loadTrips(); loadPrefs();
    }).catch(function () { set({ view: 'login', err: 'Connexion impossible pour le moment. Réessayez.' }); });
  }
  function readPj() {
    var f = root.querySelector('form[data-form="project"]'); if (!f || !S.pj) return;
    ['destination', 'date_start', 'date_end', 'travellers', 'phone', 'wishes'].forEach(function (n) { var el = f.querySelector('[name="' + n + '"]'); if (el) S.pj[n] = el.value; });
    var c = f.querySelector('[name="consent"]'); if (c) S.pj.consent = c.checked;
  }
  function readNote() { var t = root.querySelector('[data-prefnote]'); if (t && S.prefs) { if ((S.prefs.note || '') !== t.value) S.prefsDirty = true; S.prefs.note = t.value; } }


  // ---------- Messagerie avec le chauffeur (traduite, sans échange de numéros) ----------
  var CL = (function () { var l = ((navigator.languages && navigator.languages[0]) || navigator.language || 'fr').slice(0, 2).toLowerCase(); return { lang: l, en: l !== 'fr' }; })();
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
    api('chat?ref=' + encodeURIComponent(CH.ref) + '&lang=' + CL.lang).then(function (j) {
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
    api('chat', { method: 'POST', body: { ref: CH.ref, text: t, lang: CL.lang } }).then(function (j) {
      CH.sending = false;
      if (j.ok) { CH.data = j; ta.value = ''; } else CH.err = j.message || chatT('Message non envoyé.', 'Message not sent.');
      chatRender();
    }).catch(function () { CH.sending = false; CH.err = chatT('Connexion interrompue.', 'Connection lost.'); chatRender(); });
  }

  function onClick(e) {
    var t = e.target.closest('[data-again],[data-act],[data-acct],[data-tab],[data-sec],[data-kind],[data-pref],[data-deldate],[data-bkmode],[data-bkrange],[data-fill],[data-fav],[data-bkother],[data-delplace]');
    if (!t) return;
    readPj(); readNote(); readBk();
    if (t.dataset.again) {
      var src = trips().filter(function (x) { return x.reference === t.dataset.again; })[0]; if (!src) return;
      S.bk = newBk(); S.bkDone = ''; S.bkErr = {}; S.bkMsg = '';
      S.bk.origin = t.dataset.rev ? src.destination : src.origin; S.bk.destination = t.dataset.rev ? src.origin : src.destination;
      if (src.passengers) S.bk.passengers = String(src.passengers);
      S.sec = 'book'; render(); try { window.scrollTo({ top: 0 }); } catch (x) {} return;
    }
    if (t.dataset.bkmode) { S.bk.mode = t.dataset.bkmode; render(); return; }
    if (t.dataset.bkrange) { S.bk.range = t.dataset.bkrange; render(); return; }
    if (t.dataset.fill) { S.bk[t.dataset.fill] = t.dataset.addr; render(); return; }
    if (t.dataset.fav) { saveFav(t.dataset.fav); return; }
    if (t.dataset.bkother) { S.bk.other = t.checked; render(); return; }
    if (t.dataset.delplace != null) { S.prefs.places.splice(+t.dataset.delplace, 1); set({ prefsDirty: true, prefsMsg: '' }); return; }
    if (t.dataset.sec === 'book' && t.dataset.newbk) { S.bk = newBk(); S.bkDone = ''; S.bkErr = {}; S.bkMsg = ''; }
    if (t.dataset.acct) { S.account = t.dataset.acct; S.tab = 'up'; try { localStorage.setItem('fcp_espace_acct', S.account); } catch (x) {} loadTrips(); return; }
    if (t.dataset.sec) { S.sec = t.dataset.sec; S.prefsMsg = ''; if (t.dataset.new && !S.pj) S.pj = { kind: 'voyage', travellers: '2' }; S.pjDone = t.dataset.new ? '' : S.pjDone; render(); try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (x) {} return; }
    if (t.dataset.tab) { set({ tab: t.dataset.tab }); return; }
    if (t.dataset.kind) { S.pj.kind = t.dataset.kind; render(); return; }
    if (t.dataset.pref) { var k = t.dataset.pref, v = t.dataset.val; S.prefs = S.prefs || {}; S.prefs[k] = S.prefs[k] === v ? '' : v; set({ prefsDirty: true, prefsMsg: '' }); return; }
    if (t.dataset.deldate != null) { S.dates.splice(+t.dataset.deldate, 1); set({ prefsDirty: true, prefsMsg: '' }); return; }
    var act = t.dataset.act;
    if (act === 'chat') { openChat(t.dataset.ref); return; }
    if (act === 'again') { set({ view: 'login', err: '' }); return; }
    if (act === 'logout') { api('logout', { method: 'POST', body: {} }).then(function () { set({ view: 'login', me: null, trips: null, prefs: null, choices: null }); }); return; }
    if (act === 'pjnew') { set({ pj: { kind: 'voyage', travellers: '2' }, pjErr: {}, pjMsg: '', pjDone: '' }); return; }
    if (act === 'pjcancel') { set({ pj: null, pjErr: {}, pjMsg: '' }); return; }
    if (act === 'adddate') {
      var l = (root.querySelector('[name="dlabel"]').value || '').trim(), d = +root.querySelector('[name="dday"]').value, m = +root.querySelector('[name="dmonth"]').value;
      if (l.length < 2) { set({ prefsMsg: { ok: false, t: 'Indiquez l’occasion, par exemple « Anniversaire ».' } }); return; }
      var maxd = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][m - 1]; if (d > maxd) d = maxd;
      S.dates.push({ label: l, date: (m < 10 ? '0' : '') + m + '-' + (d < 10 ? '0' : '') + d });
      set({ prefsDirty: true, prefsMsg: '' }); return;
    }
    if (act === 'saveprefs') {
      set({ busy: true, prefsMsg: '' });
      api('preferences', { method: 'POST', body: { prefs: S.prefs || {}, dates: S.dates } }).then(function (j) {
        if (j.ok) { var p = j.prefs || {}; if (Array.isArray(p)) p = {}; set({ busy: false, prefs: p, dates: j.dates || [], prefsDirty: false, prefsMsg: { ok: true, t: 'Enregistré. La Maison en tiendra compte à chaque trajet.' } }); }
        else if (j.__status === 401) set({ busy: false, view: 'login', me: null });
        else set({ busy: false, prefsMsg: { ok: false, t: j.message || 'L’enregistrement n’a pas abouti. Réessayez.' } });
      }).catch(function () { set({ busy: false, prefsMsg: { ok: false, t: 'Connexion interrompue. Réessayez.' } }); });
    }
  }
  function onInput(e) { if (e.target.closest('[data-prefnote]')) { S.prefsDirty = true; } }
  function onSubmit(e) {
    var f = e.target.closest('form[data-form]');
    if (!f) return;
    e.preventDefault();
    if (f.dataset.form === 'book') { submitBk(); return; }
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
      api('project', { method: 'POST', body: { kind: P.kind, destination: P.destination, date_start: P.date_start, date_end: P.date_end || '', travellers: +P.travellers, wishes: P.wishes || '', phone: P.phone || '', consent: true, locale: 'fr' } }).then(function (j) {
        if (j.ok) { S.busy = false; S.pj = null; S.pjDone = j.reference || ''; loadTrips(); try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch (x) {} }
        else if (j.__status === 401) set({ busy: false, view: 'login', me: null });
        else set({ busy: false, pjErr: j.errors || {}, pjMsg: j.message || (j.errors ? 'Vérifiez les champs indiqués.' : 'L’envoi n’a pas abouti. Réessayez, ou écrivez-nous sur WhatsApp.') });
      }).catch(function () { set({ busy: false, pjMsg: 'Connexion interrompue. Réessayez, ou écrivez-nous sur WhatsApp.' }); });
      return;
    }
    var email = (f.querySelector('input[name="email"]').value || '').trim();
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { set({ email: email, err: 'Indiquez une adresse e-mail valide.' }); return; }
    set({ email: email, busy: true, err: '' });
    api('login', { method: 'POST', body: { email: email } }).then(function (j) {
      if (j.ok) set({ busy: false, view: 'sent' }); else set({ busy: false, err: j.message || 'L’envoi n’a pas abouti. Réessayez.' });
    }).catch(function () { set({ busy: false, err: 'L’envoi n’a pas abouti. Réessayez.' }); });
  }

  function boot() {
    var holder = document.getElementById('fcp-espace');
    if (!holder) { holder = document.createElement('div'); holder.id = 'fcp-espace'; document.body.insertBefore(holder, document.body.firstChild); }
    holder.removeAttribute('style'); root = holder;
    document.body.classList.add('fcp-espace-page');
    var st = document.createElement('style'); st.textContent = CSS; document.head.appendChild(st);
    if (!document.querySelector('link[data-fcp-fonts]')) { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = FONTS; l.setAttribute('data-fcp-fonts', ''); document.head.appendChild(l); }
    root.addEventListener('click', onClick);
    root.addEventListener('submit', onSubmit);
    root.addEventListener('input', onInput);
    window.addEventListener('beforeunload', function (e) { readNote(); if (S.prefsDirty && S.sec === 'prefs') { e.preventDefault(); e.returnValue = ''; } });
    var m = /[?&]t=([a-f0-9]{64})/.exec(location.search);
    if (m) {
      set({ view: 'verify' });
      try { history.replaceState(null, '', location.pathname); } catch (e) {}
      api('verify', { method: 'POST', body: { token: m[1] } }).then(function (j) {
        if (j.ok) loadMe(); else set({ err: j.message || 'Ce lien n’est plus valable.' });
      }).catch(function () { set({ err: 'Connexion impossible pour le moment.' }); });
    } else {
      render(); loadMe();
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
