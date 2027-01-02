/* ADDEVA | Fixed product banner and inline article product card for /contents/ pages.
 * Single source: image paths, text, destination URLs, CSS, timing and swipe interaction.
 */
(() => {
  if (!location.pathname.startsWith('/contents/')) return;

  // Inline UrbanFlex product card at the end of reading articles.
  // Enrich existing cards in place, and add a card where one is absent.
  // The contents index already has its own illustrated product-video section.
  function mountArticlePromo(){
    if(location.pathname==='/contents/'||location.pathname==='/contents/index.html')return;
    const main=document.querySelector('main');
    if(!main||!main.querySelector('article')||main.querySelector('[data-urbanflex-article-promo]'))return;
    const cardCandidates=[...main.querySelectorAll('a[href="/product/urbanflex/"]')];
    let card=cardCandidates.map(link=>link.parentElement).find(el=>
      el?.querySelector('.small.text-secondary')?.textContent.trim().toLowerCase()==='addeva urbanflex'
      &&el.querySelector('p'));
    if(card?.querySelector('img'))return;
    if(!card){
      const section=document.createElement('aside');
      section.className='section article-footer-section urbanflex-article-promo-section';
      section.setAttribute('aria-label','ADDEVA UrbanFlexの商品紹介');
      section.innerHTML='<div class="container container-narrow"><div class="border rounded-3 p-4"><div class="small text-secondary mb-2">ADDEVA UrbanFlex</div><p>UrbanFlexは、ADDEVAが海外出張のために最適化した3WAYビジネスリュックです。よろしければ、チェックしてください。</p><a class="btn btn-dark px-4" href="/product/urbanflex/">3WAYビジネスリュック UrbanFlexを見る</a></div></div>';
      main.appendChild(section);
      card=section.querySelector('.border.rounded-3');
    }
    card.setAttribute('data-urbanflex-article-promo','');
    card.classList.add('urbanflex-article-promo');
    const copy=document.createElement('div');
    copy.className='urbanflex-article-promo-copy';
    while(card.firstChild)copy.appendChild(card.firstChild);
    const photo=document.createElement('a');
    photo.className='urbanflex-article-promo-photo';
    photo.href='/product/urbanflex/';
    photo.setAttribute('aria-label','ADDEVA UrbanFlexの製品詳細を見る');
    const img=document.createElement('img');
    img.src='/assets/img/items/urbanflex/3REX-40_top_2.jpg';
    img.alt='ADDEVA UrbanFlex 3REX-40 3WAYビジネスリュック';
    img.width=2000;img.height=2667;img.loading='lazy';img.decoding='async';
    photo.appendChild(img);
    card.append(photo,copy);
    if(!document.getElementById('urbanflex-article-promo-style')){
      const style=document.createElement('style');
      style.id='urbanflex-article-promo-style';
      style.textContent=`
        .urbanflex-article-promo-section{padding:24px 0 32px;}
        .urbanflex-article-promo{display:grid;grid-template-columns:minmax(100px,180px) minmax(0,1fr);gap:clamp(1rem,3vw,2rem);align-items:center;}
        .urbanflex-article-promo-photo{display:block;width:100%;max-width:180px;justify-self:center;}
        .urbanflex-article-promo-photo img{display:block;width:100%;height:auto;max-height:220px;object-fit:contain;}
        .urbanflex-article-promo-copy{min-width:0;}
        .urbanflex-article-promo-copy p{margin-bottom:.75rem!important;}
        .urbanflex-article-promo-copy .btn{max-width:100%;white-space:normal;}
        @media(max-width:575.98px){
          .urbanflex-article-promo{grid-template-columns:minmax(0,1fr);gap:1rem;}
          .urbanflex-article-promo-photo{max-width:140px;}
          .urbanflex-article-promo-photo img{max-height:185px;}
        }
      `;
      document.head.appendChild(style);
    }
  }
  function mount(){
    try{mountArticlePromo();}catch(error){console.error('Article UrbanFlex card failed:',error);}
    if(document.getElementById('sim-product-promo'))return;
    const style=document.createElement('style');
    style.id='content-product-promo-style';
    style.textContent=`    /* Shared content product recommendation strip. */
    #sim-product-promo[hidden],#sim-product-promo-spacer[hidden]{display:none!important;}
    #sim-product-promo-spacer{height:calc(68px + env(safe-area-inset-bottom,0px));}
    #sim-product-promo{position:fixed;left:0;right:0;bottom:0;z-index:1030;background:#fff;color:#202830;border-top:1px solid #d9dee3;box-shadow:0 -3px 14px rgba(0,0,0,.09);padding-bottom:env(safe-area-inset-bottom,0px);}
    .sim-promo-inner{max-width:880px;height:67px;margin:0 auto;display:flex;align-items:stretch;padding:0 10px;gap:6px;}
    .sim-promo-slides{flex:1;min-width:0;position:relative;overflow:hidden;touch-action:pan-y pinch-zoom;}
    .sim-promo-slide{position:absolute;inset:0;display:flex;align-items:center;gap:12px;padding:4px 5px;color:#202830;text-decoration:none;visibility:hidden;pointer-events:none;transform:translateX(100%);}
    .sim-promo-slide.is-active{visibility:visible;pointer-events:auto;transform:translateX(0);}
    .sim-promo-slide.is-entering{animation:sim-promo-enter .6s ease-in-out both;}
    .sim-promo-slide.is-leaving{visibility:visible;pointer-events:none;animation:sim-promo-leave .6s ease-in-out both;}
    @keyframes sim-promo-enter{from{transform:translateX(100%);}to{transform:translateX(0);}}
    @keyframes sim-promo-leave{0%{transform:translateX(0);visibility:visible;}99%{visibility:visible;}100%{transform:translateX(-100%);visibility:hidden;}}
    .sim-promo-slide.is-entering.is-reverse{animation-name:sim-promo-enter-reverse;}
    .sim-promo-slide.is-leaving.is-reverse{animation-name:sim-promo-leave-reverse;}
    @keyframes sim-promo-enter-reverse{from{transform:translateX(-100%);}to{transform:translateX(0);}}
    @keyframes sim-promo-leave-reverse{0%{transform:translateX(0);visibility:visible;}99%{visibility:visible;}100%{transform:translateX(100%);visibility:hidden;}}
    .sim-promo-slide:hover,.sim-promo-slide:focus-visible{color:#202830;text-decoration:none;background:#f7f8fa;}
    .sim-promo-slide img{display:block;width:84px;height:56px;flex:none;object-fit:contain;}
    .sim-promo-slide img.sim-promo-bsc-photo{width:150px;height:60px;object-fit:cover;object-position:left center;border-radius:3px;}
    .sim-promo-copy{flex:1;min-width:0;line-height:1.35;}
    .sim-promo-name{display:block;font-size:12px;color:#59616b;font-weight:600;margin-bottom:3px;}
    .sim-promo-message{display:block;font-size:15px;font-weight:700;overflow-wrap:anywhere;}
    .sim-promo-cta{display:flex;align-items:center;gap:7px;color:#23517c;font-size:12px;font-weight:700;white-space:nowrap;}
    .sim-promo-controls{display:flex;align-items:center;gap:2px;flex:none;}
    .sim-promo-controls button{border:0;background:transparent;color:#59616b;width:36px;height:44px;padding:0;display:grid;place-items:center;font-size:19px;line-height:1;border-radius:5px;cursor:pointer;}
    .sim-promo-controls button:hover{background:#eef1f4;color:#202830;}
    .sim-promo-controls button:focus-visible,.sim-promo-slide:focus-visible{outline:2px solid #23517c;outline-offset:-2px;}
    @media(max-width:767.98px){
      #sim-product-promo-spacer{height:calc(76px + env(safe-area-inset-bottom,0px));}
      .sim-promo-inner{height:75px;padding:0 5px;gap:2px;}
      .sim-promo-slide{gap:7px;padding:4px 2px;}
      .sim-promo-slide img{width:59px;height:59px;}
      .sim-promo-slide img.sim-promo-bsc-photo{width:130px;height:52px;}
      .sim-promo-name{font-size:10px;margin-bottom:2px;}
      .sim-promo-message{font-size:13px;line-height:1.35;}
      .sim-promo-cta{font-size:16px;}
      .sim-promo-cta-text{display:none;}
      .sim-promo-controls{flex-direction:column;justify-content:center;gap:0;}
      .sim-promo-controls button{width:36px;height:36px;font-size:17px;}
    }
    @media(prefers-reduced-motion:reduce){.sim-promo-slide.is-entering,.sim-promo-slide.is-leaving,.sim-promo-slide.is-entering.is-reverse,.sim-promo-slide.is-leaving.is-reverse{animation:none;}.sim-promo-slide.is-leaving{visibility:hidden;}}
`;
    document.head.appendChild(style);
    const template=document.createElement('template');
    template.innerHTML=`  <div id="sim-product-promo-spacer" hidden aria-hidden="true"></div>
  <aside id="sim-product-promo" aria-label="ADDEVAの商品紹介" hidden>
    <div class="sim-promo-inner">
      <div class="sim-promo-slides">
        <a class="sim-promo-slide is-active" href="/product/urbanflex/" data-product="urbanflex" aria-label="ADDEVA Urbanflex：出張に強い3wayビジネスリュック。詳しく見る">
          <img src="/assets/img/items/urbanflex/3REX-40_top_2.jpg" width="84" height="56" alt="" decoding="async" loading="lazy">
          <span class="sim-promo-copy"><span class="sim-promo-name">［PR］ADDEVA Urbanflex</span><span class="sim-promo-message">出張に強い3wayビジネスリュック</span></span>
          <span class="sim-promo-cta" aria-hidden="true"><span class="sim-promo-cta-text">詳しく見る</span>›</span>
        </a>
        <a class="sim-promo-slide" href="/product/bsc20/" data-product="bsc20" aria-hidden="true" tabindex="-1" aria-label="Beatas BSC-20：丈夫だから、また選ばれる。詳しく見る">
          <img class="sim-promo-bsc-photo" src="/assets/img/items/bsc20/bsc20_banner02.webp" width="2172" height="353" alt="" decoding="async" loading="lazy">
          <span class="sim-promo-copy"><span class="sim-promo-name">［PR］Beatas BSC-20</span><span class="sim-promo-message">丈夫だから、また選ばれる。</span></span>
          <span class="sim-promo-cta" aria-hidden="true"><span class="sim-promo-cta-text">詳しく見る</span>›</span>
        </a>
      </div>
      <div class="sim-promo-controls">
        <button type="button" id="sim-promo-toggle" aria-label="商品紹介の自動切替を一時停止" title="一時停止">Ⅱ</button>
        <button type="button" id="sim-promo-close" aria-label="商品紹介を閉じる" title="閉じる">×</button>
      </div>
    </div>
  </aside>
`;
    document.body.appendChild(template.content);
      const banner=document.getElementById('sim-product-promo');
      const spacer=document.getElementById('sim-product-promo-spacer');
      const slideArea=banner.querySelector('.sim-promo-slides');
      const slides=[...slideArea.querySelectorAll('.sim-promo-slide')];
      const toggle=document.getElementById('sim-promo-toggle');
      const close=document.getElementById('sim-promo-close');
      const motion=window.matchMedia('(prefers-reduced-motion: reduce)');
      let current=0,timer=null,paused=motion.matches,hovered=false,focused=false,closed=false;
      let gesture=null,suppressClickUntil=0;
      function show(index,direction=1){
        const previous=current;
        const animate=previous!==index&&!motion.matches;
        current=index;
        slides.forEach((slide,i)=>{
          const active=i===current;
          slide.classList.toggle('is-active',active);
          slide.classList.toggle('is-entering',animate&&active);
          slide.classList.toggle('is-leaving',animate&&i===previous);
          slide.classList.toggle('is-reverse',animate&&direction<0&&(active||i===previous));
          slide.setAttribute('aria-hidden',String(!active));
          slide.tabIndex=active?0:-1;
        });
      }
      function schedule(){
        clearTimeout(timer);
        if(!closed&&!paused&&!hovered&&!focused&&!gesture&&!document.hidden){
          timer=setTimeout(()=>{show((current+1)%slides.length);schedule();},7000);
        }
      }
      function updateToggle(){
        toggle.textContent=paused?'▶':'Ⅱ';
        toggle.setAttribute('aria-label',paused?'商品紹介の自動切替を再開':'商品紹介の自動切替を一時停止');
        toggle.title=paused?'再開':'一時停止';
      }
      toggle.addEventListener('click',()=>{
        paused=!paused;
        updateToggle();
        if(!paused){show((current+1)%slides.length);}
        schedule();
      });
      close.addEventListener('click',()=>{
        closed=true;clearTimeout(timer);banner.hidden=true;spacer.hidden=true;
      });
      // Horizontal swipe changes slides; vertical scrolling and ordinary taps remain available.
      slideArea.addEventListener('touchstart',e=>{
        suppressClickUntil=0;
        const touch=e.touches.length===1?e.touches[0]:null;
        gesture=touch?{id:touch.identifier,x:touch.clientX,y:touch.clientY}:null;
        schedule();
      },{passive:true});
      slideArea.addEventListener('touchend',e=>{
        const start=gesture;
        gesture=null;
        const touch=start?[...e.changedTouches].find(t=>t.identifier===start.id):null;
        if(touch){
          const dx=touch.clientX-start.x,dy=touch.clientY-start.y;
          if(Math.abs(dx)>=40&&Math.abs(dx)>Math.abs(dy)*1.25){
            if(e.cancelable)e.preventDefault();
            suppressClickUntil=Date.now()+450;
            const direction=dx<0?1:-1;
            show((current+direction+slides.length)%slides.length,direction);
          }
        }
        schedule();
      },{passive:false});
      slideArea.addEventListener('touchcancel',()=>{gesture=null;schedule();},{passive:true});
      slideArea.addEventListener('click',e=>{
        if(Date.now()<suppressClickUntil&&e.detail!==0){e.preventDefault();e.stopImmediatePropagation();}
      },true);
      slideArea.addEventListener('keydown',e=>{
        if(e.key!=='ArrowLeft'&&e.key!=='ArrowRight')return;
        e.preventDefault();
        const direction=e.key==='ArrowRight'?1:-1;
        show((current+direction+slides.length)%slides.length,direction);
        slides[current].focus({preventScroll:true});
        schedule();
      });
      banner.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse'){hovered=true;schedule();}});
      banner.addEventListener('pointerleave',e=>{if(e.pointerType==='mouse'){hovered=false;schedule();}});
      banner.addEventListener('focusin',e=>{focused=e.target.closest('.sim-promo-slide')!==null;schedule();});
      banner.addEventListener('focusout',()=>{setTimeout(()=>{focused=!!document.activeElement?.closest('.sim-promo-slide');schedule();},0);});
      document.addEventListener('visibilitychange',schedule);
      if(motion.addEventListener){motion.addEventListener('change',e=>{if(e.matches){paused=true;updateToggle();schedule();}});}
      slides.forEach(slide=>slide.addEventListener('click',()=>{
        if(/^(www\.)?addeva\.jp$/.test(location.hostname)&&typeof window.gtag==='function'){
          window.gtag('event','content_product_banner_click',{product:slide.dataset.product,link_url:slide.href,page_path:location.pathname});
        }
      }));
      show(0);updateToggle();banner.hidden=false;spacer.hidden=false;schedule();
  }
  if(document.readyState==='loading'){
    document.addEventListener('DOMContentLoaded',mount,{once:true});
  }else{
    mount();
  }
})();
