/* La giostra di Giocla — calendario prenotazioni (cliente + pannello gestore demo) */
(function(){
  'use strict';
  var root=document.querySelector('[data-booking]');
  if(!root)return;
  var MODE=root.getAttribute('data-mode')||'client';
  var PREZZI={15:[330,340],20:[360,380],25:[400,420],30:[440,460],35:[480,500],40:[520,540]};
  var EXTRA=7, WA='393387770610', DEMO_KEY='giocla-slots-demo';
  var fmtMonth=new Intl.DateTimeFormat('it-IT',{month:'long',year:'numeric'});
  var fmtLong=new Intl.DateTimeFormat('it-IT',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
  var DOW=['Lun','Mar','Mer','Gio','Ven','Sab','Dom'];

  function pad(n){return (n<10?'0':'')+n}
  function iso(d){return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate())}
  function fromIso(s){var p=s.split('-');return new Date(+p[0],p[1]-1,+p[2])}
  function addDays(d,n){var x=new Date(d);x.setDate(x.getDate()+n);return x}
  function addMonths(d,n){return new Date(d.getFullYear(),d.getMonth()+n,1)}
  function weekend(d){var g=d.getDay();return g===0||g===6}
  function euro(n){return n.toLocaleString('it-IT')+' €'}

  /* ---- Adapter dati ----
     ESEMPIO: legge data/slots.json; il pannello demo salva le modifiche nel localStorage
     di questo browser. Per un backend vero (es. Supabase) basta sostituire load/save. */
  var Store={
    load:function(){
      return fetch('data/slots.json',{cache:'no-store'}).then(function(r){return r.json()}).then(function(j){
        try{var d=JSON.parse(localStorage.getItem(DEMO_KEY)||'null');if(d&&d.occupati)j.occupati=d.occupati}catch(e){}
        j.occupati=j.occupati||{};return j;
      });
    },
    save:function(data){localStorage.setItem(DEMO_KEY,JSON.stringify({occupati:data.occupati,updated:new Date().toISOString()}))},
    reset:function(){localStorage.removeItem(DEMO_KEY)}
  };

  var data=null, today=new Date(); today.setHours(0,0,0,0);
  var minDate=MODE==='admin'?today:addDays(today,1);
  var maxDate=addMonths(today,MODE==='admin'?13:7); maxDate=addDays(maxDate,-1);
  var view=new Date(minDate.getFullYear(),minDate.getMonth(),1);
  var selected=null, focusIso=null;

  var calEl=root.querySelector('[data-cal]'), slotsEl=root.querySelector('[data-slots]'), dateInput=root.querySelector('input[name=data]');

  function fasce(d){return weekend(d)?data.fasce.weekend:data.fasce.feriali}
  function busy(d){return data.occupati[iso(d)]||[]}
  function status(d){var f=fasce(d),b=busy(d),n=f.filter(function(s){return b.indexOf(s.id)>-1}).length;return n===0?'free':(n===f.length?'full':'partial')}
  function inRange(d){return d>=minDate&&d<=maxDate}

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
        html+='<li class="slot"><button type="button" class="slot-btn'+(isBusy?' is-busy':'')+'" data-toggle="'+s.id+'" aria-pressed="'+isBusy+'"><span>'+s.label+'</span><span class="slot-state">'+(isBusy?'Occupato':'Libero')+'</span></button></li>';
      }else{
        var id='fascia-'+s.id;
        html+='<li class="slot"><input type="radio" name="fascia" id="'+id+'" value="'+s.label+'"'+(isBusy?' disabled':'')+'><label for="'+id+'"><span>'+s.label+'</span><span class="slot-state">'+(isBusy?'Occupato':'Libero')+'</span></label></li>';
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
      var id=b.getAttribute('data-toggle'),list=(data.occupati[selected]||[]).slice(),i=list.indexOf(id);
      if(i>-1)list.splice(i,1);else list.push(id);
      if(list.length)data.occupati[selected]=list;else delete data.occupati[selected];
      Store.save(data);renderCal();renderSlots();
      var again=slotsEl.querySelector('[data-toggle="'+id+'"]');if(again)again.focus();
    });
    var exp=document.querySelector('[data-export]'),rst=document.querySelector('[data-reset]');
    if(exp)exp.addEventListener('click',function(){
      var out={fasce:data.fasce,occupati:data.occupati};
      var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([JSON.stringify(out,null,2)],{type:'application/json'}));a.download='slots.json';a.click();
    });
    if(rst)rst.addEventListener('click',function(){Store.reset();Store.load().then(function(j){data=j;renderCal();renderSlots()})});
  }

  /* ---- Modulo cliente ---- */
  var form=MODE==='client'?root:null;
  function dayIdx(){return selected&&weekend(fromIso(selected))?1:0}
  function updateTotal(){
    if(!form)return;
    var sel=form.elements.pacchetto, out=form.querySelector('[data-total]'), det=form.querySelector('[data-total-detail]');
    Array.prototype.forEach.call(sel.options,function(o){var p=PREZZI[o.value];if(!p)return;o.textContent=o.value+' bambini — '+(selected?euro(p[dayIdx()]):euro(p[0])+' / '+euro(p[1]))});
    var p=PREZZI[sel.value], ex=Math.max(0,parseInt(form.elements.extra.value,10)||0);
    if(!p){out.value='—';det.textContent='';return}
    if(!selected){out.value='da '+euro(p[0]+ex*EXTRA);det.textContent='Lun–Ven '+euro(p[0])+' · Sab–Dom '+euro(p[1])+(ex?' · + '+ex+' extra × '+EXTRA+' €':'');return}
    out.value=euro(p[dayIdx()]+ex*EXTRA);
    det.textContent='Pacchetto '+euro(p[dayIdx()])+(ex?' + '+ex+' extra × '+EXTRA+' €':'');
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
    form.addEventListener('input',function(e){if(e.target.name)clearError(e.target.name);if(e.target.name==='pacchetto'||e.target.name==='extra')updateTotal()});
    form.addEventListener('change',function(e){if(e.target.name==='fascia')clearError('fascia');if(e.target.name==='pacchetto')updateTotal()});
    form.addEventListener('submit',function(e){
      e.preventDefault();
      var E=form.elements, errs=[];
      ['data','fascia','genitore','festeggiato','pacchetto'].forEach(clearError);
      if(!selected)errs.push(['data','Scegli il giorno della festa']);
      else if(!form.querySelector('input[name=fascia]:checked'))errs.push(['fascia','Scegli la fascia oraria']);
      if(!E.genitore.value.trim())errs.push(['genitore','Inserisci il tuo nome']);
      if(!E.festeggiato.value.trim())errs.push(['festeggiato','Inserisci il nome del festeggiato']);
      if(!E.pacchetto.value)errs.push(['pacchetto','Scegli il pacchetto']);
      var box=form.querySelector('[data-errors]');
      if(errs.length){
        errs.forEach(function(x){setError(x[0],x[1])});
        box.innerHTML='<p>Controlla questi campi:</p><ul>'+errs.map(function(x){return '<li><a href="#f-'+x[0]+'">'+x[1]+'</a></li>'}).join('')+'</ul>';
        box.hidden=false;box.focus();return;
      }
      box.hidden=true;
      var d=fromIso(selected), p=PREZZI[E.pacchetto.value][dayIdx()], ex=Math.max(0,parseInt(E.extra.value,10)||0);
      var extras=[].map.call(form.querySelectorAll('input[name=servizi]:checked'),function(i){return i.value});
      var adulti=form.querySelector('input[name=adulti]:checked');
      var anni=E.anni.value?', '+E.anni.value+' anni':'';
      var lines=[
        'Ciao! Vorrei prenotare una festa di compleanno alla Giostra di Giocla.',
        '',
        '📅 Data: '+fmtLong.format(d),
        '🕓 Fascia: '+form.querySelector('input[name=fascia]:checked').value,
        '🎂 Festeggiato: '+E.festeggiato.value.trim()+anni,
        '🎈 Pacchetto: '+E.pacchetto.value+' bambini ('+euro(p)+')'+(ex?' + '+ex+' bambini extra':''),
        '💶 Totale pacchetto: '+euro(p+ex*EXTRA)
      ];
      if(adulti)lines.push('🍽 Adulti: '+adulti.value);
      if(extras.length)lines.push('✨ Servizi extra: '+extras.join(', '));
      if(E.note.value.trim())lines.push('📝 Note: '+E.note.value.trim());
      lines.push('','Nome: '+E.genitore.value.trim());
      var url='https://wa.me/'+WA+'?text='+encodeURIComponent(lines.join('\n'));
      var w=window.open(url,'_blank','noopener');if(!w)location.href=url;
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
