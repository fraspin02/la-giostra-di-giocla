(function(){
  var t=document.querySelector('.nav-toggle'),m=document.getElementById('menu');
  if(t&&m&&m.showModal){
    var close=function(){if(m.open)m.close();};
    t.addEventListener('click',function(){m.showModal();t.setAttribute('aria-expanded','true');});
    m.addEventListener('close',function(){t.setAttribute('aria-expanded','false');t.focus({preventScroll:true});});
    m.addEventListener('click',function(e){if(e.target===m||e.target.closest('[data-close-menu]')||e.target.closest('a[href^="#"]'))close();});
    matchMedia('(min-width:1100px)').addEventListener('change',function(q){if(q.matches)close();});
  }
  var b=document.querySelector('[data-load-map]');
  if(b){b.addEventListener('click',function(){
    var f=document.createElement('iframe');
    f.src='https://www.google.com/maps?q=Via%20Roberto%20Wenner%2065%2C%2084131%20Salerno&z=16&output=embed';
    f.title='Mappa: La giostra di Giocla, Via Roberto Wenner 65, Salerno';
    f.loading='lazy';f.referrerPolicy='no-referrer-when-downgrade';f.setAttribute('allowfullscreen','');
    var box=document.getElementById('mappa');box.innerHTML='';box.appendChild(f);f.focus();
  });}
  var go=function(){document.documentElement.classList.add("anim")};window.addEventListener("load",function(){("requestIdleCallback" in window)?requestIdleCallback(go,{timeout:2500}):setTimeout(go,1200)});
  var hd=document.querySelector('.overlay-header .site-header');
  if(hd){var on=null,tk=false,upd=function(){tk=false;var s=window.scrollY>8;if(s!==on){on=s;hd.classList.toggle('is-scrolled',s);}};
    window.addEventListener('scroll',function(){if(!tk){tk=true;requestAnimationFrame(upd);}},{passive:true});upd();}
  var y=document.querySelector('[data-year]');if(y)y.textContent=new Date().getFullYear();
})();
/* Instagram: ultimi post generati in build (data/instagram.json) */
(function(){
  var grid=document.querySelector('[data-ig]');if(!grid||!('IntersectionObserver' in window))return;
  var io=new IntersectionObserver(function(en){
    if(!en[0].isIntersecting)return;io.disconnect();
    var get=function(u){return fetch(u,{cache:'no-cache'}).then(function(r){return r.json()})};
    // Anteprima su GitHub Pages: senza post reali mostra post di esempio.
    get('data/instagram.json').then(function(j){
      if((j.posts||[]).length||!/\.github\.io$/.test(location.hostname))return j;
      return get('data/instagram-esempio.json');
    }).then(function(j){
      var posts=(j.posts||[]).slice(0,8);if(!posts.length)return;
      grid.innerHTML=posts.map(function(p){
        var esc=function(s){return String(s).replace(/[&<>"']/g,function(c){return '&#'+c.charCodeAt(0)+';'})};var cap=(p.caption||'').replace(/\s+/g,' ').trim(), alt=esc(cap?cap.slice(0,120):'Post Instagram de La giostra di Giocla');
        var badge=p.type==='VIDEO'?'<span class="ig-badge"><svg aria-hidden="true"><use href="#i-reel"/></svg></span>':p.type==='CAROUSEL_ALBUM'?'<span class="ig-badge"><svg aria-hidden="true"><use href="#i-carousel"/></svg></span>':'';
        var kind=p.type==='VIDEO'?'Reel':'Post';
        return '<li><a href="'+esc(p.permalink)+'" target="_blank" rel="noopener" aria-label="'+kind+' su Instagram: '+alt+'"><img src="'+esc(p.img)+'" width="480" height="480" loading="lazy" decoding="async" alt="">'+badge+'</a></li>';
      }).join('');
      grid.hidden=false;
    }).catch(function(){});
  },{rootMargin:'400px'});
  io.observe(grid.parentNode);
})();

/* Recensioni vere: automatiche (data/recensioni.json) + statiche (data/recensioni-statiche.json) */
(function(){
  var sec=document.querySelector('[data-reviews]');if(!sec||!('IntersectionObserver' in window))return;
  var esc=function(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return '&#'+c.charCodeAt(0)+';'})};
  var NAME={google:'Google',facebook:'Facebook'};
  var stars=function(r){r=Math.round(r);return '<span class="stars" aria-label="'+r+' stelle su 5">'+'★★★★★'.slice(0,r)+'<span aria-hidden="true" style="opacity:.25">'+'★★★★★'.slice(r)+'</span></span>'};
  var fmt=new Intl.DateTimeFormat('it-IT',{month:'long',year:'numeric'});
  var io=new IntersectionObserver(function(en){
    if(!en[0].isIntersecting)return;io.disconnect();
    var get=function(u){return fetch(u,{cache:'no-cache'}).then(function(r){return r.json()}).catch(function(){return {}})};
    // Fonte automatica (Google/Facebook, generata in build) + fonte statica compilata a mano.
    Promise.all([get('data/recensioni.json'),get('data/recensioni-statiche.json')]).then(function(r){
      var j=r[0]||{}, st=r[1]||{}, key=function(f){return String(f||'').trim().toLowerCase()};
      var s={};Object.keys(j.sources||{}).forEach(function(k){s[k]=j.sources[k]});
      (st.voti||[]).forEach(function(v){var k=key(v.fonte);if(k&&!s[k])s[k]={rating:v.media,count:v.totale,url:v.link,label:v.fonte}});
      var seen={},list=(st.recensioni||[]).map(function(v){return {source:key(v.fonte),label:v.fonte,author:v.autore,rating:v.stelle,text:v.testo,date:v.data}})
        .concat(j.reviews||[]).filter(function(v){var t=String(v.text||'').trim().slice(0,40).toLowerCase();if(!t||seen[t])return false;seen[t]=1;return true}).slice(0,6);
      if(!list.length&&!Object.keys(s).some(function(k){return s[k]&&s[k].rating}))return;
      sec.querySelector('[data-reviews-list]').hidden=!list.length;
      sec.querySelector('[data-reviews-score]').innerHTML=Object.keys(s).map(function(k){var x=s[k];if(!x||!x.rating)return '';
        var inner='<b>'+String(x.rating).replace('.',',')+'</b>'+stars(x.rating)+'<span>'+esc(NAME[k]||x.label||k)+(x.count?' · '+x.count+' recensioni':'')+'</span>';
        return x.url?'<a href="'+esc(x.url)+'" target="_blank" rel="noopener">'+inner+'</a>':'<span>'+inner+'</span>'}).join('');
      sec.querySelector('[data-reviews-list]').innerHTML=list.map(function(v){
        var yr=/^\d{4}$/.test(String(v.date||'')), d=v.date&&!yr?new Date(v.date):null;
        return '<li class="review">'+(v.rating?stars(v.rating):(v.source==='facebook'?'<span class="review-rec">Consigliato</span>':''))+'<blockquote><p>'+esc(v.text)+'</p></blockquote><button type="button" class="review-more" aria-expanded="false" hidden>Leggi tutto</button>'+
          '<footer><span class="review-avatar" aria-hidden="true">'+esc((v.author||'?').charAt(0).toUpperCase())+'</span><span><cite>'+esc(v.author)+'</cite>'+
          '<small>'+esc(NAME[v.source]||v.label||'')+(yr?' · '+v.date:(d&&!isNaN(d)?' · '+fmt.format(d):''))+'</small></span></footer></li>';
      }).join('');
      sec.hidden=false;
      [].forEach.call(sec.querySelectorAll('.review'),function(c){var q=c.querySelector('blockquote'),b=c.querySelector('.review-more');
        if(q.scrollHeight>q.clientHeight+2){b.hidden=false;b.addEventListener('click',function(){var o=c.classList.toggle('is-open');b.setAttribute('aria-expanded',o);b.textContent=o?'Mostra meno':'Leggi tutto'})}});
    }).catch(function(){});
  },{rootMargin:'600px'});
  io.observe(document.getElementById('instagram')||document.body);
})();

/* Galleria ludoteca: foto ingrandita al click */
(function(){
  var figs=document.querySelectorAll('.gallery figure');if(!figs.length||!window.HTMLDialogElement)return;
  var d=document.createElement('dialog');d.className='lightbox';
  d.innerHTML='<button type="button" class="lightbox-close" aria-label="Chiudi">&times;</button><div class="lightbox-img"></div>';
  document.body.appendChild(d);
  var box=d.querySelector('.lightbox-img');
  d.addEventListener('click',function(e){if(e.target===d||e.target.closest('.lightbox-close')||e.target.closest('.lightbox-img'))d.close()});
  [].forEach.call(figs,function(f){
    var pic=f.querySelector('picture');if(!pic)return;
    f.tabIndex=0;f.setAttribute('role','button');
    var img=pic.querySelector('img');f.setAttribute('aria-label','Ingrandisci: '+(f.querySelector('figcaption')||{}).textContent);
    var open=function(){
      var c=pic.cloneNode(true);
      [].forEach.call(c.querySelectorAll('source'),function(s){s.sizes='100vw'});
      var ci=c.querySelector('img');ci.loading='eager';ci.removeAttribute('sizes');
      var big=pic.querySelector('source[type="image/webp"]');
      if(big){var u=big.srcset.split(',').pop().trim().split(' ')[0].replace('.webp','.jpg');ci.src=u}
      box.innerHTML='';box.appendChild(c);d.showModal();
    };
    f.addEventListener('click',open);
    f.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();open()}});
  });
})();
