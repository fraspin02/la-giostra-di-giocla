/* Modifica dei testi direttamente sulla pagina (solo gestore loggato, index.php?modifica) */
(function(){
  var me=document.currentScript, STATIC=!!(me&&me.hasAttribute('data-static'));
  var els=[].slice.call(document.querySelectorAll('[data-t]'));if(!els.length)return;
  var orig={}, byKey={};
  var probe=document.createElement('div');probe.contentEditable='plaintext-only';
  var mode=probe.contentEditable==='plaintext-only'?'plaintext-only':'true';
  document.documentElement.classList.add('ed-on');
  els.forEach(function(el){var k=el.getAttribute('data-t');orig[k]=el.textContent;byKey[k]=el;el.contentEditable=mode;el.spellcheck=true});

  var bar=document.createElement('div');bar.className='ed-bar';bar.setAttribute('role','region');bar.setAttribute('aria-label','Modifica testi');
  bar.innerHTML='<span class="ed-title">Modifica testi</span><span class="ed-status" aria-live="polite"></span>'+
    '<button type="button" class="ed-btn ed-btn--ghost" data-ed-undo disabled>Annulla</button>'+
    '<button type="button" class="ed-btn ed-btn--save" data-ed-save disabled>Salva</button>'+
    '<a class="ed-btn ed-btn--ghost" href="'+(STATIC?'admin.html':'admin.php')+'">Area gestore</a>';
  document.body.appendChild(bar);
  var st=bar.querySelector('.ed-status'),undo=bar.querySelector('[data-ed-undo]'),save=bar.querySelector('[data-ed-save]');

  function changed(){return els.filter(function(el){return el.textContent!==orig[el.getAttribute('data-t')]})}
  function refresh(msg){
    var n=changed().length;
    els.forEach(function(el){el.classList.toggle('ed-changed',el.textContent!==orig[el.getAttribute('data-t')])});
    undo.disabled=save.disabled=!n;
    st.textContent=msg||(n?(n===1?'1 modifica':n+' modifiche'):'');
  }

  // Dentro un testo: niente a capo, incolla solo testo, i clic non aprono link o foto
  document.addEventListener('keydown',function(e){
    var el=e.target.closest&&e.target.closest('[data-t]');if(!el)return;
    e.stopPropagation();
    if(e.key==='Enter'){e.preventDefault();el.blur()}
    if(e.key==='Escape'){el.textContent=orig[el.getAttribute('data-t')];refresh();el.blur()}
  },true);
  document.addEventListener('paste',function(e){
    if(!(e.target.closest&&e.target.closest('[data-t]')))return;
    e.preventDefault();
    var txt=(e.clipboardData||window.clipboardData).getData('text').replace(/\s+/g,' ');
    document.execCommand('insertText',false,txt);
  },true);
  document.addEventListener('click',function(e){
    if(bar.contains(e.target))return;
    if(e.target.closest('[data-t]'))e.stopPropagation();
    if(e.target.closest('a,button'))e.preventDefault();
  },true);
  document.addEventListener('submit',function(e){e.preventDefault();e.stopPropagation()},true);
  document.addEventListener('input',function(e){if(e.target.closest&&e.target.closest('[data-t]'))refresh()});

  undo.addEventListener('click',function(){els.forEach(function(el){el.textContent=orig[el.getAttribute('data-t')]});refresh()});
  save.addEventListener('click',function(){
    var dati={};changed().forEach(function(el){dati[el.getAttribute('data-t')]=el.textContent});
    if(STATIC){refresh('Anteprima: modifiche non salvate');return}
    save.disabled=true;st.textContent='Salvataggio…';
    var m=document.querySelector('meta[name=csrf]');
    fetch('api.php?a=testi',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF':m?m.content:''},body:JSON.stringify(dati)})
      .then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j.errore||'Errore');return j})})
      .then(function(j){Object.keys(j.testi).forEach(function(k){if(byKey[k]){byKey[k].textContent=j.testi[k];orig[k]=j.testi[k]}});refresh('Salvato')})
      .catch(function(err){refresh();st.textContent=err.message||'Errore di salvataggio'});
  });
  window.addEventListener('beforeunload',function(e){if(!STATIC&&changed().length){e.preventDefault();e.returnValue=''}});
  refresh();
})();
