/* La giostra di Giocla — calendario prenotazioni (cliente + pannello gestore demo) */
(function(){
  'use strict';
  var root=document.querySelector('[data-booking]');
  if(!root)return;
  var MODE=root.getAttribute('data-mode')||'client';
  // Prezzi scritti dal server (index.php) leggendo il database.
  var PACCHETTI=[], EXTRA=0, WA='393387770610';
  try{PACCHETTI=JSON.parse(root.getAttribute('data-pacchetti')||'[]');EXTRA=+root.getAttribute('data-extra')||0}catch(e){}
  PACCHETTI.sort(function(a,b){return a.bambini-b.bambini});
  var fmtMonth=new Intl.DateTimeFormat('it-IT',{month:'long',year:'numeric'});
  var fmtLong=new Intl.DateTimeFormat('it-IT',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
  var DOW=['Lun','Mar','Mer','Gio','Ven','Sab','Dom'];

  function pad(n){return (n<10?'0':'')+n}
  function iso(d){return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate())}
  function fromIso(s){var p=s.split('-');return new Date(+p[0],p[1]-1,+p[2])}
  function addDays(d,n){var x=new Date(d);x.setDate(x.getDate()+n);return x}
  function addMonths(d,n){return new Date(d.getFullYear(),d.getMonth()+n,1)}
  function weekend(d){var g=d.getDay();return g===0||g===6}
  function euro(n){var d=n%1?2:0;return n.toLocaleString('it-IT',{minimumFractionDigits:d,maximumFractionDigits:d})+' €'}

  /* ---- Dati: api.php (database SQLite sul server).
     Anteprima statica (data-static): legge data/calendario.json e salva le modifiche solo in questo browser. ---- */
  var STATIC=root.hasAttribute('data-static'), DEMO_KEY='giocla-anteprima';
  var Store={
    load:function(){
      return fetch(STATIC?'data/calendario.json':'api.php?a=calendario',{cache:'no-store'}).then(function(r){if(!r.ok)throw r;return r.json()}).then(function(j){
        if(STATIC)try{var d=JSON.parse(localStorage.getItem(DEMO_KEY)||'null');if(d)j.occupati=d}catch(e){}
        j.occupati=j.occupati||{};return j;
      });
    },
    toggle:function(giorno,fascia,occupato){
      if(STATIC){
        var occ=JSON.parse(JSON.stringify(data.occupati||{})),l=occ[giorno]||[],i=l.indexOf(fascia);
        if(occupato&&i<0)l.push(fascia);if(!occupato&&i>-1)l.splice(i,1);
        if(l.length)occ[giorno]=l;else delete occ[giorno];
        try{localStorage.setItem(DEMO_KEY,JSON.stringify(occ))}catch(e){}
        return Promise.resolve({fasce:data.fasce,occupati:occ});
      }
      var m=document.querySelector('meta[name=csrf]');
      return fetch('api.php?a=occupato',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF':m?m.content:''},
        body:JSON.stringify({data:giorno,fascia:fascia,occupato:occupato})})
        .then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j.errore||'Errore');j.occupati=j.occupati||{};return j})});
    }
  };

  var data=null, today=new Date(); today.setHours(0,0,0,0);
  var minDate=MODE==='admin'?today:addDays(today,1);
  var maxDate=addMonths(today,MODE==='admin'?13:7); maxDate=addDays(maxDate,-1);
  var view=new Date(minDate.getFullYear(),minDate.getMonth(),1);
  var selected=null, focusIso=null;

  var calEl=root.querySelector('[data-cal]'), slotsEl=root.querySelector('[data-slots]'), dateInput=root.querySelector('input[name=data]');

  function fasce(d){return data.fasce[d.getDay()||7]||[]}
  function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
  function busy(d){return data.occupati[iso(d)]||[]}
  function status(d){var f=fasce(d),b=busy(d),n=f.filter(function(s){return b.indexOf(s.id)>-1}).length;return !f.length?'closed':n===0?'free':(n===f.length?'full':'partial')}
  function inRange(d){return d>=minDate&&d<=maxDate&&fasce(d).length>0}

  function renderCal(){
    var first=new Date(view.getFullYear(),view.getMonth(),1), lead=(first.getDay()+6)%7, days=new Date(view.getFullYear(),view.getMonth()+1,0).getDate();
    var html='<div class="cal-head"><button type="button" class="cal-nav cal-nav--prev" data-nav="-1"'+(addMonths(view,-1)<new Date(minDate.getFullYear(),minDate.getMonth(),1)?' disabled':'')+'><svg aria-hidden="true"><use href="#i-chev"/></svg><span class="visually-hidden">Mese precedente</span></button>'+
      '<p class="cal-title" aria-live="polite">'+fmtMonth.format(view)+'</p>'+
      '<button type="button" class="cal-nav" data-nav="1"'+(addMonths(view,1)>maxDate?' disabled':'')+'><svg aria-hidden="true"><use href="#i-chev"/></svg><span class="visually-hidden">Mese successivo</span></button></div>';
    html+='<div class="cal-grid" role="group" aria-label="'+fmtMonth.format(view)+'">';
    DOW.forEach(function(d){html+='<span class="cal-dow" aria-hidden="true">'+d+'</span>'});
    for(var i=0;i<lead;i++)html+='<span class="cal-day is-empty" aria-hidden="true"></span>';
    var tabSet=false, candidate=null;
    for(var dd=1;dd<=days;dd++){
      var d=new Date(view.getFullYear(),view.getMonth(),dd), k=iso(d), st=status(d), ok=inRange(d);
      var dis=!ok||(MODE==='client'&&st==='full');
      var cls='cal-day'+(k===iso(today)?' is-today':'')+(ok&&st==='full'?' is-full':'')+(ok&&st==='partial'?' is-partial':'');
      var lbl=fmtLong.format(d)+(ok?(st==='full'?', occupato':st==='partial'?', alcune fasce occupate':', disponibile'):', non prenotabile');
      if(!dis&&!candidate)candidate=k;
      html+='<button type="button" class="'+cls+'" data-date="'+k+'" aria-label="'+lbl+'" aria-pressed="'+(k===selected)+'"'+(dis?' disabled':'')+' tabindex="-1">'+dd+'</button>';
    }
    html+='</div>';
    calEl.innerHTML=html;
    var t=(focusIso&&calEl.querySelector('[data-date="'+focusIso+'"]:not(:disabled)'))||(selected&&calEl.querySelector('[data-date="'+selected+'"]:not(:disabled)'))||(candidate&&calEl.querySelector('[data-date="'+candidate+'"]'));
    if(t)t.tabIndex=0;
    return t;
  }

  function renderSlots(){
    if(!selected){slotsEl.innerHTML='';return}
    var d=fromIso(selected), b=busy(d), f=fasce(d);
    var html='<p class="slots-title">'+fmtLong.format(d)+'</p><ul class="slot-list">';
    f.forEach(function(s){
      var isBusy=b.indexOf(s.id)>-1;
      if(MODE==='admin'){
        html+='<li class="slot"><button type="button" class="slot-btn'+(isBusy?' is-busy':'')+'" data-toggle="'+esc(s.id)+'" aria-pressed="'+isBusy+'"><span>'+esc(s.label)+'</span><span class="slot-state">'+(isBusy?'Occupato':'Libero')+'</span></button></li>';
      }else if(!isBusy){
        var id='fascia-'+esc(s.id);
        html+='<li class="slot"><input type="radio" name="fascia" id="'+id+'" value="'+esc(s.label)+'"><label for="'+id+'"><span>'+esc(s.label)+'</span><span class="slot-state">Libero</span></label></li>';
      }
    });
    slotsEl.innerHTML=html+'</ul>';
    if(MODE==='client'){var free=slotsEl.querySelectorAll('input:not(:disabled)');if(free.length===1)free[0].checked=true}
  }

  function select(k){
    selected=k;focusIso=k;
    if(dateInput)dateInput.value=k;
    var t=renderCal();renderSlots();updateTotal();
    if(t&&t.getAttribute('data-date')===k)t.focus();
    clearError('data');
  }

  calEl.addEventListener('click',function(e){
    var nav=e.target.closest('[data-nav]');
    if(nav){view=addMonths(view,+nav.getAttribute('data-nav'));focusIso=null;renderCal();calEl.querySelector('[data-nav="'+nav.getAttribute('data-nav')+'"]').focus();return}
    var day=e.target.closest('[data-date]');
    if(day&&!day.disabled)select(day.getAttribute('data-date'));
  });
  calEl.addEventListener('keydown',function(e){
    var day=e.target.closest('[data-date]');if(!day)return;
    var step={ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7}[e.key];
    if(e.key==='PageUp'||e.key==='PageDown'){e.preventDefault();var nd=fromIso(day.getAttribute('data-date'));nd.setMonth(nd.getMonth()+(e.key==='PageUp'?-1:1));move(nd);return}
    if(!step)return;e.preventDefault();
    var d=fromIso(day.getAttribute('data-date'));
    for(var i=0;i<62;i++){d=addDays(d,step>0?(Math.abs(step)):-Math.abs(step));if(d<minDate||d>maxDate)return;var s=status(d);if(MODE==='admin'||s!=='full')break}
    move(d);
  });
  function move(d){
    if(d<minDate||d>maxDate)return;
    if(d.getMonth()!==view.getMonth()||d.getFullYear()!==view.getFullYear())view=new Date(d.getFullYear(),d.getMonth(),1);
    focusIso=iso(d);var t=renderCal();if(t)t.focus();
  }

  /* ---- Pannello gestore ---- */
  if(MODE==='admin'){
    slotsEl.addEventListener('click',function(e){
      var b=e.target.closest('[data-toggle]');if(!b)return;
      var id=b.getAttribute('data-toggle'),occ=(data.occupati[selected]||[]).indexOf(id)<0;
      var nome=b.querySelector('span').textContent, giorno=fmtLong.format(fromIso(selected));
      conferma(occ?'Segnare come occupata?':'Rendere di nuovo libera?', nome+' · '+giorno, occ?'Segna occupata':'Rendi libera', function(si){
        if(!si){b.focus();return}
        salva(b,id,occ);
      });
    });
    // Popup di conferma prima di cambiare una fascia
    var dlg=document.createElement('dialog');dlg.className='adm-dialog';
    dlg.setAttribute('aria-labelledby','adm-dlg-t');dlg.setAttribute('aria-describedby','adm-dlg-d');
    dlg.innerHTML='<h3 class="adm-dialog-title" id="adm-dlg-t"></h3><p class="adm-dialog-text" id="adm-dlg-d"></p><div class="adm-dialog-actions"><button type="button" class="btn btn--ghost" value="no">Annulla</button><button type="button" class="btn btn--fuchsia" value="si"></button></div>';
    dlg.addEventListener('click',function(e){var x=e.target.closest('button[value]');if(x)dlg.close(x.value)});
    document.body.appendChild(dlg);
    var cb=null;
    dlg.addEventListener('close',function(){var f=cb;cb=null;if(f)f(dlg.returnValue==='si')});
    dlg.addEventListener('click',function(e){if(e.target===dlg)dlg.close('no')});
    function conferma(titolo,testo,ok,fn){
      dlg.querySelector('.adm-dialog-title').textContent=titolo;
      dlg.querySelector('.adm-dialog-text').textContent=testo;
      dlg.querySelector('[value=si]').textContent=ok;
      dlg.returnValue='';cb=fn;dlg.showModal();dlg.querySelector('[value=si]').focus();
    }
    function salva(b,id,occ){
      b.disabled=true;
      Store.toggle(selected,id,occ).then(function(j){data=j}).catch(function(err){alert(err.message||'Errore di salvataggio')}).then(function(){
        renderCal();renderSlots();
        var again=slotsEl.querySelector('[data-toggle="'+id+'"]');if(again)again.focus();
      });
    }
  }

  /* ---- Modulo cliente ---- */
  var form=MODE==='client'?root:null;
  function dayIdx(){return selected&&weekend(fromIso(selected))?1:0}
  // Pacchetto: il più grande fino al numero di bambini (almeno il più piccolo) + extra per ogni bambino in più.
  function quote(n){
    if(!PACCHETTI.length)return null;
    var p=PACCHETTI[0];PACCHETTI.forEach(function(x){if(x.bambini<=n)p=x});
    var ex=Math.max(0,n-p.bambini);
    return {pk:p.bambini,ex:ex,tot:(dayIdx()?p.weekend:p.feriale)+ex*EXTRA};
  }
  function kids(){return form?parseInt(form.elements.bambini.value,10)||0:0}
  function updateTotal(){
    if(!form)return;
    var out=form.querySelector('[data-total]'), n=kids();
    var q=n>0?quote(n):null;
    out.value=q?(selected?'':'da ')+euro(q.tot):'—';
  }
  function setError(name,msg){
    var f=form.querySelector('[data-err="'+name+'"]');if(f){f.textContent=msg;f.hidden=false}
    var el=form.elements[name];if(el&&el.setAttribute)el.setAttribute('aria-invalid','true');
  }
  function clearError(name){
    if(!form)return;var f=form.querySelector('[data-err="'+name+'"]');if(f){f.textContent='';f.hidden=true}
    var el=form.elements[name];if(el&&el.removeAttribute)el.removeAttribute('aria-invalid');
  }
  if(form){
    form.addEventListener('input',function(e){if(e.target.name)clearError(e.target.name);if(e.target.name==='bambini')updateTotal()});
    form.addEventListener('change',function(e){if(e.target.name==='fascia')clearError('fascia')});
    form.addEventListener('submit',function(e){
      e.preventDefault();
      var E=form.elements, errs=[];
      ['data','fascia','genitore','festeggiato','bambini'].forEach(clearError);
      if(!selected)errs.push(['data','Scegli il giorno della festa']);
      else if(!form.querySelector('input[name=fascia]:checked'))errs.push(['fascia','Scegli la fascia oraria']);
      if(!E.genitore.value.trim())errs.push(['genitore','Inserisci il tuo nome']);
      if(!E.festeggiato.value.trim())errs.push(['festeggiato','Inserisci il nome del festeggiato']);
      if(!(kids()>0))errs.push(['bambini','Inserisci il numero di bambini']);
      var box=form.querySelector('[data-errors]');
      if(errs.length){
        errs.forEach(function(x){setError(x[0],x[1])});
        box.innerHTML='<p>Controlla questi campi:</p><ul>'+errs.map(function(x){return '<li><a href="#f-'+x[0]+'">'+x[1]+'</a></li>'}).join('')+'</ul>';
        box.hidden=false;box.focus();return;
      }
      box.hidden=true;
      var d=fromIso(selected), n=kids(), q=quote(n)||{tot:0};
      var anni=E.anni.value?', '+E.anni.value+' anni':'';
      var lines=[
        'Ciao! Vorrei informazioni per un evento.',
        '',
        '📅 Data: '+fmtLong.format(d),
        '🕓 Fascia: '+form.querySelector('input[name=fascia]:checked').value,
        '🎂 Festeggiato: '+E.festeggiato.value.trim()+anni,
        '🎈 Bambini: '+n,
        '💶 Totale pacchetto: '+euro(q.tot)
      ];
      if(E.note.value.trim())lines.push('📝 Messaggio: '+E.note.value.trim());
      lines.push('','Nome: '+E.genitore.value.trim());
      var url='https://wa.me/'+WA+'?text='+encodeURIComponent(lines.join('\n'));
      var w=window.open(url,'_blank');if(w)w.opener=null;else location.href=url;
    });
  }

  function init(){
    Store.load().then(function(j){data=j;renderCal();renderSlots();updateTotal()}).catch(function(){
      calEl.innerHTML='<p class="field-error">Calendario non disponibile. Chiamaci al <a href="tel:+393387770610">338 777 0610</a>.</p>';
    });
  }
  // Sul sito il calendario si prepara solo quando la sezione si avvicina allo schermo.
  if(MODE==='client'&&'IntersectionObserver' in window&&location.hash!=='#prenota'){
    var io=new IntersectionObserver(function(en){if(en[0].isIntersecting){io.disconnect();init()}},{rootMargin:'800px 0px'});
    io.observe(root);
  }else init();
})();
