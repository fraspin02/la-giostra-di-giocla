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
  var y=document.querySelector('[data-year]');if(y)y.textContent=new Date().getFullYear();
})();
