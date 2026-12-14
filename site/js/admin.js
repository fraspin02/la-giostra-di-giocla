/* Area gestore: una sezione alla volta (dall'indirizzo #sezione) e menu a scomparsa su telefono */
(function(){
  var panels=[].slice.call(document.querySelectorAll('.adm-panel'));if(!panels.length)return;
  var links=[].slice.call(document.querySelectorAll('[data-adm-link]'));
  var title=document.querySelector('[data-adm-title]');
  var btn=document.querySelector('[data-adm-toggle]'),side=document.getElementById('adm-menu'),ov=document.querySelector('[data-adm-overlay]'),cls=document.querySelector('[data-adm-close]');
  var mq=matchMedia('(min-width:900px)');
  document.documentElement.classList.add('adm-js');

  function show(id,focus){
    var p=document.getElementById(id);
    if(!p||panels.indexOf(p)<0)p=panels[0];
    panels.forEach(function(x){x.hidden=x!==p});
    links.forEach(function(a){if(a.getAttribute('href')==='#'+p.id)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current')});
    if(title)title.textContent=p.getAttribute('data-title');
    document.title=p.getAttribute('data-title')+' | Area gestore';
    window.scrollTo(0,0);
    if(focus){var h=p.querySelector('h2');h.tabIndex=-1;h.focus({preventScroll:true})}
  }
  function isOpen(){return document.body.classList.contains('adm-menu-open')}
  function open(){
    document.body.classList.add('adm-menu-open');btn.setAttribute('aria-expanded','true');ov.hidden=false;
    var cur=side.querySelector('[aria-current]')||links[0];if(cur)cur.focus();
  }
  function close(back){
    if(!isOpen())return;
    document.body.classList.remove('adm-menu-open');btn.setAttribute('aria-expanded','false');ov.hidden=true;
    if(back)btn.focus();
  }
  btn.addEventListener('click',function(){isOpen()?close(true):open()});
  cls.addEventListener('click',function(){close(true)});
  ov.addEventListener('click',function(){close(true)});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&isOpen())close(true)});
  // Su telefono il focus resta dentro il menu aperto
  side.addEventListener('keydown',function(e){
    if(e.key!=='Tab'||mq.matches||!isOpen())return;
    var f=[].slice.call(side.querySelectorAll('a,button')),first=f[0],last=f[f.length-1];
    if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus()}
    else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus()}
  });
  mq.addEventListener('change',function(q){if(q.matches)close(false)});
  links.forEach(function(a){a.addEventListener('click',function(){if(a.getAttribute('href')===location.hash){show(location.hash.slice(1),true);close(false)}})});
  window.addEventListener('hashchange',function(){var f=document.querySelector('.admin-flash');if(f)f.remove();close(false);show(location.hash.slice(1),true)});
  show(location.hash.slice(1),false);
})();
