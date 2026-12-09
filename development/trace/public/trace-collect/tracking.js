/* ADDEVA TRACE v5 — public page paths and anonymous behavior. */
(() => {
  'use strict';
  if(location.origin!=='https://addeva.jp'||window.addevaTrace)return;
  // Use the existing website analytics preference; no TRACE-specific choice.
  const allowed=()=>{try{const c=JSON.parse(localStorage.getItem('addeva_tracking_consent_v1')||'null');return c?.analytics!==false && navigator.globalPrivacyControl!==true && navigator.doNotTrack!=='1';}catch{return false;}};
  try{localStorage.removeItem('addeva_trace_consent_v1');}catch{}
  if(!allowed()){try{localStorage.removeItem('addeva_trace_v1');}catch{}return;}
  const id=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('');
  const page=id(), key='addeva_trace_v1', now=Date.now();
  let identity,newSession=false;try{identity=JSON.parse(localStorage.getItem(key)||'null');if(!identity||!identity.visitor||now-identity.created>30*86400000){identity={visitor:id(),created:now,session:id(),last:now};newSession=true;}else if(now-identity.last>1800000){identity.session=id();newSession=true;}identity.last=now;localStorage.setItem(key,JSON.stringify(identity));}catch{return;}
  let session=identity.session, path=location.pathname;
  const roots=new Set(["/company.html","/support-guide.html","/quality-support.html","/b2b.html","/faq.html","/development-program.html","/contact.html","/contact_thanks.html","/privacy-policy.html","/terms.html","/story.html","/policies.html"]);
  if(path==='/index.html')path='/';
  if(['/contents/index.html','/product/urbanflex/index.html','/product/bsc20/index.html'].includes(path))path=path.replace(/index\.html$/,'');
  if(path!=='/'&&!roots.has(path)&&!(path.length<=180&&/^\/(?:contents|product)\/(?:[a-z0-9_-]+\/)*(?:[a-z0-9_-]+\.html)?$/.test(path)))return;
  const ua=navigator.userAgent, device=/Android/i.test(ua)?'Android':/iPhone/i.test(ua)?'iPhone':/iPad/i.test(ua)?'iPad':/Windows|Macintosh|Linux/i.test(ua)?'Desktop':'Other';
  const browser=/FBAN|FBAV/i.test(ua)?'Facebook':/Edg/i.test(ua)?'Edge':/Chrome|CriOS/i.test(ua)?'Chrome':/Firefox|FxiOS/i.test(ua)?'Firefox':/Safari/i.test(ua)?'Safari':'Other';
  const qs=new URLSearchParams(location.search);let source='direct';try{const host=document.referrer?new URL(document.referrer).hostname:'';source=/^(fb|facebook)$/i.test(qs.get('utm_source')||'')&&/^(paid|cpc|paid_social)$/i.test(qs.get('utm_medium')||'')?'facebook_paid':/(^|\.)facebook\.com$/.test(host)?'facebook':/(^|\.)zalo\.(me|vn)$/.test(host)?'zalo':/(^|\.)google\.[a-z.]+$/.test(host)?'google':host===location.hostname?'internal':host?'other':'direct';}catch{}
  try{if(newSession||!identity.source){identity.source=source;localStorage.setItem(key,JSON.stringify(identity));}else source=identity.source;}catch{}
  let test=false;try{test=sessionStorage.getItem('addeva_tracking_test')==='1'||sessionStorage.getItem('addeva_ga4_test')==='1';}catch{}
  const send=(events)=>{if(!allowed())return;const data={visitor:identity.visitor,session,source,device,browser,test,events};try{fetch('/trace-collect/',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data),keepalive:true,credentials:'same-origin',referrerPolicy:'no-referrer',cache:'no-store'}).catch(()=>{});}catch{}};
  const event=(kind,data={})=>({id:id(),page,kind,path,at:Date.now(),...data});
  let visible=0,started=document.visibilityState==='visible'?performance.now():null;
  const seconds=()=>Math.min(1800,Math.round((visible+(started===null?0:performance.now()-started))/1000));
  const beat=()=>{if(!allowed()){try{localStorage.removeItem(key);}catch{}return;}send([event('heartbeat',{seconds:seconds()})]);};
  const touch=()=>{try{const v=JSON.parse(localStorage.getItem(key)||'null');if(v?.session===session){v.last=Date.now();localStorage.setItem(key,JSON.stringify(v));}}catch{}};
  const product=path.startsWith('/product/urbanflex')?'urbanflex':path.startsWith('/product/bsc20/')?'bsc20':'';
  const ready=()=>{const events=[event('page_view',{seconds:0})];if(product)events.push(event('view_item',{product}));send(events);touch();};
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready,{once:true});else ready();
  document.addEventListener('click',e=>{
    const a=e.target.closest?.('a[href]');if(!a)return;
    try{const u=new URL(a.href,location.href);if(u.protocol==='https:'&&(u.hostname==='amazon.co.jp'||u.hostname.endsWith('.amazon.co.jp')||u.hostname==='amzn.to')){send([event('amazon_click',{product})]);touch();}}catch{}
  },true);
  document.addEventListener('visibilitychange',()=>{if(started!==null){visible+=performance.now()-started;started=null;}if(document.visibilityState==='visible')started=performance.now();else beat();});
  window.addEventListener('pagehide',beat);setInterval(()=>{if(document.visibilityState==='visible'){beat();touch();}},30000);
  window.addevaTrace={active:true,recordContactSuccess(){if(path==='/contact.html'){send([event('contact_success')]);touch();}}};
})();
