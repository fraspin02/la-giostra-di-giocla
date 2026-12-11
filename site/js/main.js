(function(){
  var t=document.querySelector('.nav-toggle'),m=document.getElementById('menu');
  if(t&&m){
    t.addEventListener('click',function(){var o=t.getAttribute('aria-expanded')==='true';t.setAttribute('aria-expanded',String(!o));m.classList.toggle('is-open',!o);});
    m.addEventListener('click',function(e){if(e.target.closest('a')){t.setAttribute('aria-expanded','false');m.classList.remove('is-open');}});
    document.addEventListener('keydown',function(e){if(e.key==='Escape'&&m.classList.contains('is-open')){t.setAttribute('aria-expanded','false');m.classList.remove('is-open');t.focus();}});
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
