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
