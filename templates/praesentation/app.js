/* Auf Kurs zum Abitur: Skript der Präsentation. Erzeugt von tools/praesentation/build.py, nicht von Hand ändern. */
(function(){
  'use strict';
  /* Abbild der unveränderten Seite für „Als Datei speichern“ (vor allen Änderungen am DOM) */
  var PRISTINE = document.documentElement.outerHTML;
  var CONFIG = JSON.parse(document.getElementById('praes-config').textContent);
  var NS='http://www.w3.org/2000/svg', FONT='Segoe UI, system-ui, sans-serif';
  var $=function(s,r){return (r||document).querySelector(s);}, $$=function(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s));};
  function el(tag,attrs,parent,txt){var e=document.createElementNS(NS,tag);for(var k in attrs)e.setAttribute(k,attrs[k]);if(txt!=null)e.textContent=txt;if(parent)parent.appendChild(e);return e;}
  function T(x,y,txt,o,parent){ o=o||{}; return el('text',Object.assign({x:x,y:y,'font-family':FONT,'font-size':o.s||16,'font-weight':o.w||500,fill:o.c||'#1c2733','text-anchor':o.a||'start'},o.extra||{}),parent,txt); }
  function esc(s){return String(s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
  var FRAMED=(function(){try{return window.self!==window.top;}catch(e){return true;}})();
  var LS=function(k,v){ try{ if(v===undefined) return localStorage.getItem(k); localStorage.setItem(k,v); }catch(e){ return null; } };

  /* ================= Gliederung je Fassung ================= */
  var PLAN={
    schueler:[
      {id:'start',hud:'Start',label:'Grundlagen',slides:['titel','weg','aufbau','punkte','belegen']},
      {id:'s1',no:1,hud:'Ausgangslage',label:'Ausgangslage',dec:'Ihre Voraussetzungen eintragen',slides:['ausgangslage']},
      {id:'s2',no:2,hud:'LK',label:'Zwei Leistungskurse',dec:'zwei Fächer mit fünf Stunden, doppelt gewertet',slides:['lk1','lkgk']},
      {id:'s3',no:3,hud:'Prüfung',label:'Prüfungsfächer und 5. PK',dec:'3. und 4. Prüfungsfach, Referenzfach und Form der 5. PK',slides:['komponenten','pf34','baukasten','pk5']},
      {id:'s4',no:4,hud:'Pflichten',label:'Pflichten auffüllen',dec:'ergänzen, was noch fehlt',slides:['pflichten','geschichte','sprachen']},
      {id:'s5',no:5,hud:'Sport',label:'Sport und Zusatzkurse',dec:'vier Sportkurse, freiwillige Zusatzkurse',slides:['sport','sportangebot','zusatz']},
      {id:'s6',no:6,hud:'Rechnen',label:'Nachrechnen',dec:'auf 40 Kurse und 66 Stunden auffüllen',slides:['rechner','einbringen','beispiel']},
      {id:'s7',no:7,hud:'Abgabe',label:'Prüfen, beraten, abgeben',dec:'Wahl prüfen lassen und rechtzeitig abgeben',slides:['planer','pruefung','abgabe','termine','fallen','checkliste','blick']},
      {id:'danach',hud:'Danach',label:'Danach: das Abitur',slides:['zulassung','gesamt','punkterechner','nullpunkte','verweildauer','aendern','links','kontakt']}
    ],
    eltern:[
      {id:'start',hud:'Start',label:'Start',slides:['titel','weg']},
      {id:'e1',no:1,hud:'Ablauf',label:'Wie läuft die Oberstufe ab?',slides:['aufbau','punkte','lkgk']},
      {id:'e2',no:2,hud:'Wahl',label:'Was wählt mein Kind?',slides:['komponenten','pflichten','beispiel','planer']},
      {id:'e3',no:3,hud:'Note',label:'Wie entsteht die Abiturnote?',slides:['belegen','gesamt','punkterechner']},
      {id:'e4',no:4,hud:'Risiken',label:'Was kann schiefgehen?',slides:['zulassung','nullpunkte','verweildauer','nachpruefung','fhr']},
      {id:'e5',no:5,hud:'Termine',label:'Was ist bis wann zu tun?',slides:['termine','aendern']},
      {id:'e6',no:6,hud:'Hilfe',label:'Wie kann ich helfen?',slides:['tipps','links','kontakt']}
    ]
  };
  var BLICK=[['Ausgangslage','Sprachen seit wann, Wahlpflichtfach, Ruder-AG, Attest'],['Leistungskurse','1. LK aus Deutsch, Mathe, Naturwiss. oder Fremdsprache'],['Prüfungsfächer','zwei aus De/Ma/FS, alle drei Aufgabenfelder'],['Pflichten','De, Ma, FS, NW, AF II, Kunst/Musik/DS, Sport'],['Sport','höchstens drei Ballspiele, Nicht-Ballsport früh'],['Nachrechnen','40 Kurse, 66 Stunden, höchstens 24 Pflicht-GK'],['Abgeben','rot beheben, orange besprechen, Frist halten']];

  var app=$('#app'), stage=$('#stage'), deck=$('#deck'), slides=$$('.slide');
  var byId={}; slides.forEach(function(s){ byId[s.dataset.id]=s; });

  /* ================= Angaben ================= */
  var DEFAULTS=JSON.parse(JSON.stringify(CONFIG));
  var C=JSON.parse(JSON.stringify(CONFIG));
  try{ var saved=JSON.parse(LS('kw-praes-angaben')||'null'); if(saved && typeof saved==='object') C=Object.assign({},C,saved,{paeko:Object.assign({},C.paeko,saved.paeko),links:Object.assign({},C.links,saved.links)}); }catch(e){}
  if(C.anim===undefined) C.anim=true;
  if(!LS('kw-praes-angaben') && window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) C.anim=false;
  /* Nur gespeichert, was von den Voreinstellungen abweicht: so kommen neue Termine und Adressen vom Server weiter an. */
  function saveC(){ var d={}; Object.keys(C).forEach(function(k){ if(JSON.stringify(C[k])!==JSON.stringify(DEFAULTS[k])) d[k]=C[k]; }); LS('kw-praes-angaben',JSON.stringify(d)); }
  function applyAnim(){ app.classList.toggle('anim',!!C.anim); }
  function sj(y){ return y+'/'+String((y+1)%100).padStart(2,'0'); }
  function derived(){ var y=+C.q1||2027; return {y:y, e:sj(y-1), q12:sj(y), q34:sj(y+1), abi:y+2, geNeu:y>=2027}; }
  function val(v,ph){ return v && String(v).trim() ? String(v).trim() : ph; }
  function setTxt(n,v,ph){ var t=val(v,ph); n.textContent=t; n.classList.toggle('ph',t===ph); }
  function planerUrl(){ var u=(C.planerUrl||'').trim(); if(!u) return ''; if(!/^https?:\/\//i.test(u)) u='https://'+u; return u; }

  function renderConfig(){
    var D=derived();
    $$('[data-cfg]').forEach(function(n){
      var k=n.dataset.cfg, ph={'schule':'[Schule]','paeko.name':'[Name]','paeko.mail':'[E-Mail-Adresse]','paeko.raum':'[Raum]'}[k];
      var v=k.split('.').reduce(function(o,p){return o&&o[p];},C); setTxt(n,v,ph);
    });
    $$('[data-dyn="jahrgang"]').forEach(function(n){ n.textContent='Q1 ab Schuljahr '+D.q12+' · Abitur '+D.abi; });
    var pu=planerUrl(), LINKS={planer:pu, hilfe:pu?pu.replace(/\/?$/,'/')+'hilfe':'', homepage:C.links.homepage, lernraum:C.links.lernraum, senbjf:C.links.senbjf};
    $$('[data-link]').forEach(function(a){ var v=LINKS[a.dataset.link]; if(!v){ a.removeAttribute('href'); a.textContent=a.dataset.link==='hilfe'?'[Adresse des Planers]/hilfe':'[Adresse eintragen]'; a.classList.add('ph'); } else { a.href=v; a.textContent=v.replace(/^https?:\/\//,''); a.classList.remove('ph'); } });
    $$('[data-qr]').forEach(function(box){
      var v=LINKS[box.dataset.qr]; box.classList.remove('ph');
      if(!v){ box.textContent='QR-Code erscheint, sobald die Adresse unter „Angaben“ eingetragen ist'; box.classList.add('ph'); return; }
      if(!window.KwQR){ box.textContent='QR-Code nicht verfügbar; Adresse daneben'; return; }
      try{ box.innerHTML=window.KwQR.svg(v,0); }catch(e){ box.textContent=v; }
    });
    var tl=(C.termine||[]).filter(function(t){return t[0]||t[1];});
    $('#termine').innerHTML=tl.length?tl.map(function(t){ var d=val(t[0],'[Datum]'); return '<div class="f"><b class="'+(d==='[Datum]'?'ph':'')+'">'+esc(d)+'</b><span>'+esc(t[1]||'')+'</span></div>'; }).join(''):'<div><b class="ph">[Datum]</b><span>Termine unter „Angaben“ eintragen</span></div>';
    drawTitleRoute(D); drawAufbau(D); drawDuty(D); drawGe(D); drawAlerts(D); drawChecks(D);
    $('#c-q1-info').textContent='Abitur '+D.abi+' · zusätzliche Geschichte in '+(D.geNeu?'Q1+Q2 (neue Regel)':'Q3+Q4 (Übergangsregel)');
  }

  /* Formular */
  function fillForm(){
    var sel=$('#c-q1'); if(!sel.options.length){ for(var y=2025;y<=2032;y++){ var o=document.createElement('option'); o.value=y; o.textContent=sj(y)+' (Abitur '+(y+2)+')'; sel.appendChild(o); } }
    sel.value=String(C.q1);
    $('#c-schule').value=C.schule||''; $('#c-planer').value=C.planerUrl||'';
    $('#c-name').value=C.paeko.name||''; $('#c-mail').value=C.paeko.mail||''; $('#c-raum').value=C.paeko.raum||'';
    $('#c-home').value=C.links.homepage||''; $('#c-lern').value=C.links.lernraum||''; $('#c-sen').value=C.links.senbjf||'';
    $('#c-anim').checked=!!C.anim;
    drawTermRows();
  }
  function drawTermRows(){
    var box=$('#c-termine'); box.innerHTML='';
    (C.termine||[]).forEach(function(t,i){
      var r=document.createElement('div'); r.className='trow';
      r.innerHTML='<input aria-label="Datum, Termin '+(i+1)+'" placeholder="z. B. 12.–16.01." id="c-td'+i+'"><input aria-label="Beschreibung, Termin '+(i+1)+'" placeholder="Was passiert?" id="c-tt'+i+'"><button type="button" aria-label="Termin '+(i+1)+' entfernen">×</button>';
      r.children[0].value=t[0]||''; r.children[1].value=t[1]||'';
      r.children[0].addEventListener('input',function(e){ C.termine[i][0]=e.target.value; changed(); });
      r.children[1].addEventListener('input',function(e){ C.termine[i][1]=e.target.value; changed(); });
      r.children[2].addEventListener('click',function(){ C.termine.splice(i,1); drawTermRows(); changed(); });
      box.appendChild(r);
    });
  }
  function changed(){ saveC(); renderConfig(); drawAgenda(); msg('Gespeichert'); }
  var msgT=null; function msg(t){ var m=$('#c-msg'); m.textContent=t; clearTimeout(msgT); msgT=setTimeout(function(){m.textContent='';},1800); }
  function bind(id,fn){ $(id).addEventListener('input',function(e){ fn(e.target.value); changed(); }); }
  bind('#c-schule',function(v){C.schule=v;}); bind('#c-planer',function(v){C.planerUrl=v;});
  bind('#c-name',function(v){C.paeko.name=v;}); bind('#c-mail',function(v){C.paeko.mail=v;}); bind('#c-raum',function(v){C.paeko.raum=v;});
  bind('#c-home',function(v){C.links.homepage=v;}); bind('#c-lern',function(v){C.links.lernraum=v;}); bind('#c-sen',function(v){C.links.senbjf=v;});
  $('#c-q1').addEventListener('change',function(e){ C.q1=+e.target.value; changed(); });
  $('#c-anim').addEventListener('change',function(e){ C.anim=e.target.checked; saveC(); applyAnim(); msg(C.anim?'Animationen an':'Animationen aus'); });
  $('#c-add').addEventListener('click',function(){ C.termine.push(['','']); drawTermRows(); changed(); var n=$('#c-td'+(C.termine.length-1)); if(n) n.focus(); });
  $('#c-reset').addEventListener('click',function(){ C=JSON.parse(JSON.stringify(DEFAULTS)); try{localStorage.removeItem('kw-praes-angaben');}catch(e){} fillForm(); applyAnim(); renderConfig(); relist(list[state.i]); msg('Auf die Voreinstellungen zurückgesetzt'); });
  $('#c-done').addEventListener('click',function(){ toggleSetup(false); });
  $('#btn-setup').addEventListener('click',function(){ toggleSetup($('#setup').hidden); });
  function toggleSetup(open){ $('#setup').hidden=!open; $('#btn-setup').setAttribute('aria-expanded',String(open)); $('#btn-setup').setAttribute('aria-pressed',String(open)); setTimeout(fit,0); if(open){ var f=$('#c-schule'); if(f) f.focus({preventScroll:true}); } }
  if(FRAMED) $('#c-file').hidden=true;
  /* Eigenständige Datei: Angaben fest eingetragen, die Skripte (qrcode.js, app.js) direkt eingebettet,
     Teile nur für die App (data-app-only, etwa der Link zum Admin-Bereich) entfernt. */
  function scriptText(name){
    var tag=$$('script[src]').filter(function(s){ return s.getAttribute('src').split('/').pop()===name; })[0];
    if(!tag) return Promise.resolve(null);
    return fetch(tag.src,{credentials:'same-origin',cache:'no-store'}).then(function(r){ if(!r.ok) throw new Error(r.status); return r.text(); });
  }
  $('#c-file').addEventListener('click',function(){
    var json=JSON.stringify(C,null,2).replace(/</g,'\\u003c');
    Promise.all([scriptText('qrcode.js'),scriptText('app.js')]).then(function(js){
      var html=PRISTINE.replace(/<([a-z]+)\s[^>]*data-app-only[^>]*>[\s\S]*?<\/\1>/g,'')
        .replace(/(<script id="praes-config" type="application\/json">)[\s\S]*?(<\/script>)/, function(_,a,b){ return a+json+b; });
      ['qrcode.js','app.js'].forEach(function(name,i){
        if(js[i]===null) return;
        var re=new RegExp('<script src="[^"]*'+name.replace('.','\\.')+'"><\\/script>');
        html=html.replace(re,function(){ return '<script>\n'+js[i].replace(/<\/(script)/gi,'<\\/$1')+'\n<\/script>'; });
      });
      var blob=new Blob(['<!doctype html>\n'+html],{type:'text/html'});
      var a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='Auf-Kurs-zum-Abitur.html'; document.body.appendChild(a); a.click();
      setTimeout(function(){ URL.revokeObjectURL(a.href); a.remove(); },1000);
      msg('Datei gespeichert: Die Angaben sind darin fest eingetragen');
    }).catch(function(){ msg('Speichern nicht möglich: Skripte konnten nicht geladen werden (noch angemeldet?)'); });
  });

  /* Drucken bzw. als PDF speichern: eine Folie je A4-Seite quer, alle Einblendungen sichtbar, gewählte Fassung */
  $('#btn-print').addEventListener('click',function(){ window.print(); });
  window.addEventListener('beforeprint',function(){
    $$('.big b').forEach(function(b){ if(b.dataset.v) b.textContent=b.dataset.v; });
    $('#nz-k').textContent='40'; $('#nz-h').textContent='66';
  });

  /* ================= Gezeichnete Inhalte ================= */
  function drawTitleRoute(D){
    var box=$('#titleroute'); box.innerHTML='';
    var svg=el('svg',{viewBox:'0 0 1000 120',role:'img','aria-label':'Einführungsphase, Q1 bis Q4, Abitur '+D.abi},box);
    var st=[['E','Klasse 10'],['Q1',''],['Q2',''],['Q3',''],['Q4',''],['Abitur',String(D.abi)]], xs=st.map(function(s,i){return 40+i*184;});
    el('rect',{x:xs[1]-46,y:4,width:xs[2]-xs[1]+92,height:112,rx:14,fill:'#edf5ff'},svg);
    el('rect',{x:xs[3]-46,y:4,width:xs[4]-xs[3]+92,height:112,rx:14,fill:'#edf5ff'},svg);
    el('line',{x1:xs[0],y1:56,x2:xs[5],y2:56,stroke:'#153d6f','stroke-width':12,'stroke-linecap':'round','class':'rl',pathLength:1},svg);
    st.forEach(function(s,i){
      el('circle',{cx:xs[i],cy:56,r:i===5?17:13,fill:i===5?'#153d6f':'#fff',stroke:'#153d6f','stroke-width':5,'class':'rs',style:'--i:'+i},svg);
      T(xs[i],30,s[0],{s:20,w:800,c:'#153d6f',a:'middle'},svg);
      if(s[1]) T(xs[i],98,s[1],{s:15,c:'#5d6877',a:'middle'},svg);
    });
    T((xs[1]+xs[2])/2,110,D.q12,{s:13,w:700,c:'#8793a2',a:'middle'},svg);
    T((xs[3]+xs[4])/2,110,D.q34,{s:13,w:700,c:'#8793a2',a:'middle'},svg);
  }
  function drawAufbau(D){
    var box=$('#aufbau'); box.innerHTML='';
    var svg=el('svg',{viewBox:'0 0 1000 150',role:'img','aria-label':'Zeitachse der Oberstufe'},box);
    var cols=[['Klasse 10',D.e,'Einführungsphase',['Kurswahl im Winter'],'#365d44','#edf6f0'],['Klasse 11',D.q12,'Qualifikationsphase',['Q1','Q2'],'#153d6f','#edf5ff'],['Klasse 12',D.q34,'Qualifikationsphase',['Q3','Q4'],'#153d6f','#edf5ff']];
    cols.forEach(function(c,i){
      var x=10+i*330, gg=el('g',{'class':'rt',style:'--i:'+(i*2)},svg); el('rect',{x:x,y:10,width:310,height:96,rx:12,fill:c[5]},gg);
      T(x+16,38,c[0]+' · '+c[1],{s:18,w:750,c:'#142f50'},gg); T(x+16,60,c[2],{s:15,c:'#5d6877'},gg);
      c[3].forEach(function(q,j){ var bw=c[3].length===1?278:136, bx=x+16+j*(bw+6); el('rect',{x:bx,y:70,width:bw,height:26,rx:6,fill:c[4]},gg); T(bx+bw/2,88,q,{s:15,w:750,c:'#fff',a:'middle'},gg); });
    });
    T(990,136,'Abiturprüfungen im Frühjahr '+D.abi,{s:16,w:750,c:'#a52424',a:'end'},svg);
    T(10,136,'Ab Q1 zählt jedes Kurshalbjahr für das Abitur.',{s:15,c:'#5d6877'},svg);
  }
  (function(){
    var box=$('#scale'), h='', col=function(p){return p>=13?'#153d6f':p>=10?'#235a96':p>=7?'#4f84c4':p>=5?'#7fa3d1':p>=1?'#c25b4a':'#a52424';};
    var notes=['6','5−','5','5+','4−','4','4+','3−','3','3+','2−','2','2+','1−','1','1+'];
    h+='<div style="grid-column:1/-1;font-size:calc(var(--u)*1.3);font-weight:700;color:var(--ink-2);text-align:left;padding:0">Punkte und Noten</div>';
    for(var p=15;p>=0;p--) h+='<div style="background:'+col(p)+';--i:'+(15-p)+'">'+p+'</div>';
    for(p=15;p>=0;p--) h+='<div class="gl">'+notes[p]+'</div>';
    [['sehr gut',3],['gut',3],['befriedigend',3],['ausreichend',3],['mangelhaft',3],['ungenügend',1]].forEach(function(g){ h+='<div class="gr" style="grid-column:span '+g[1]+'">'+g[0]+'</div>'; });
    box.innerHTML=h;
  })();
  (function(){ var h=''; for(var i=0;i<40;i++) h+='<i class="'+(i<8?'lk':i<32?'':i<36?'sp':'fr')+'" style="--i:'+i+'"></i>'; $('#units').innerHTML=h; })();
  function line4(s,c){
    var xs=[18,72,138,192], h='<svg viewBox="0 0 210 26" aria-hidden="true"><path d="M18 13H192" stroke="#b9c4d2" stroke-width="2.5" stroke-dasharray="2 6" stroke-linecap="round" fill="none"/>';
    [[0,1],[1,2],[2,3]].forEach(function(p){ if(s[p[0]]&&s[p[1]]) h+='<path d="M'+xs[p[0]]+' 13H'+xs[p[1]]+'" stroke="'+c+'" stroke-width="7" stroke-linecap="round"/>'; });
    xs.forEach(function(x,i){ h+= s[i] ? '<circle cx="'+x+'" cy="13" r="6" fill="#fff" stroke="'+c+'" stroke-width="2.8"/>' : '<circle cx="'+x+'" cy="13" r="4" fill="#f5f7fa" stroke="#b9c4d2" stroke-width="1.6"/>'; });
    return h+'</svg>';
  }
  function drawDuty(D){
    var N='#153d6f', P='#4f84c4', ge=D.geNeu?[1,1,0,0]:[0,0,1,1];
    var rows=[['Deutsch',[1,1,1,1],N,''],['Mathematik',[1,1,1,1],N,''],['Eine Fremdsprache',[1,1,1,1],N,'in Kl. 10 neu begonnen: dazu eine fortgeführte Sprache in Q1+Q2'],
      ['Eine Naturwissenschaft',[1,1,1,1],N,'Physik, Chemie oder Biologie'],['+ Physik oder Chemie, wenn das Biologie ist',[1,1,0,0],P,'2 Kurse, am besten gleich in Q1+Q2'],['Ein Fach aus Aufgabenfeld II',[1,1,1,1],N,'Geschichte, Politik, Geografie, Philosophie oder Sozialwiss.'],
      ['+ Politik, wenn das Geschichte ist',[0,0,1,1],P,'oder ein weiteres Fach aus Aufgabenfeld II durchgehend'],
      ['+ Geschichte, wenn nicht',ge,P,D.geNeu?'<span class="neu">NEU</span> für Ihren Jahrgang in Q1+Q2':'für Ihren Jahrgang noch in Q3+Q4'],
      ['Musik, Kunst oder DS',[1,1,0,0],'#365d44','2 Kurse, Q1+Q2 oder Q3+Q4'],['Sportpraxis',[1,1,1,1],'#b66a00','ein Kurs je Halbjahr']];
    var h='<span class="h hh">Pflicht</span><span class="h qh"><span>Q1</span><span>Q2</span><span>Q3</span><span>Q4</span></span><span class="h hh">Hinweis</span>';
    rows.forEach(function(d,i){ h+='<b>'+d[0]+'</b>'+line4(d[1],d[2]).replace('<svg ','<svg style="--i:'+i+'" ')+'<small>'+d[3]+'</small>'; });
    $('#duty').innerHTML=h;
    $$('[data-dyn="ge-note"]').forEach(function(n){ n.textContent=D.geNeu?'Neu für diesen Jahrgang: Ist das durchgehende Fach im Aufgabenfeld II nicht Geschichte, kommt Geschichte in Q1 und Q2 dazu, nicht mehr in Q3 und Q4.':'Für diesen Jahrgang gilt noch die Übergangsregel: Geschichte in Q3 und Q4, wenn das durchgehende Fach nicht Geschichte ist.'; });
  }
  function drawGe(D){
    var N='#153d6f', P='#4f84c4';
    $('#ge1').innerHTML='<b>Geschichte</b>'+line4([1,1,1,1],N)+'<b>+ Politikwissenschaft</b>'+line4([0,0,1,1],P);
    $('#ge2').innerHTML='<b>z. B. Geografie</b>'+line4([1,1,1,1],N)+'<b>+ Geschichte</b>'+line4(D.geNeu?[1,1,0,0]:[0,0,1,1],P);
    $$('[data-dyn="ge-title"]').forEach(function(n){ n.textContent=D.geNeu?'Neu für Ihren Jahrgang: Geschichte in Q1 und Q2':'Geschichte oder Politik: das zweite Fach im Aufgabenfeld II'; });
    $$('[data-dyn="ge-box"]').forEach(function(n){ n.innerHTML=D.geNeu?'<span class="neu">NEU</span> bisher lag diese Geschichte in Q3 und Q4':'Ab Q1 im Schuljahr 2027/28 rückt diese Geschichte nach Q1 und Q2'; });
    $$('[data-dyn="ge-law"]').forEach(function(n){ n.innerHTML='<b>§ 25 Abs. 3 VO-GO:</b> zusätzlich die Kurse 1 und 2 im Fach Geschichte. <b>§ 49 Abs. 11:</b> Wer bis zum Schuljahr 2027/28 Abitur macht, belegt noch Q3 und Q4. '+(D.geNeu?'Für Ihren Jahrgang (Abitur '+D.abi+') gilt die neue Regel.':'Ihr Jahrgang (Abitur '+D.abi+') fällt noch unter die Übergangsregel.'); });
  }
  function drawAlerts(D){
    var A=[['Präsentationsprüfung im Prüfungsfach','Bei der Präsentationsprüfung muss die 5. PK ein eigenes, fünftes Fach sein.'],['Aufgabenfeld fehlt','Ohne Aufgabenfeld II unter den fünf Prüfungsteilen ist die Wahl ungültig.'],
      ['Referenzfach nicht durchgehend','Auch das Fach der 5. PK läuft von Q1 bis Q4.'],['Mehr als 24 Grundkurse einbringpflichtig','Belegen dürfen Sie mehr. Müssen aber mehr als 24 Grundkurse eingebracht werden, ist die Wahl ungültig.'],
      ['Biologie als einzige Naturwissenschaft','Der zusätzliche Block Physik oder Chemie fehlt.'],['Geschichte im falschen Jahr','Für Ihren Jahrgang '+(D.geNeu?'Q1+Q2, nicht mehr Q3+Q4.':'noch Q3+Q4.')],
      ['Nicht-Ballsport erst in Q4','Fällt er aus, bleiben nur Ballspiele.'],['Wahlpflichtfach vergessen','Informatik, Sozialwiss. und DS nur mit Wahlpflichtfach aus Klasse 10.']];
    $('#alerts').innerHTML=A.map(function(a){return '<div class="f"><b>'+a[0]+'</b>'+a[1]+'</div>';}).join('');
  }
  function drawChecks(D){
    var keep={}; $$('#checks input').forEach(function(i){ keep[i.id]=i.checked; });
    var I=['Fremdsprachen und Wahlpflichtfach im Planer eingetragen','Zwei Leistungskurse, der 1. LK erfüllt die strengere Regel','3. PF, 4. PF und Referenzfach der 5. PK gewählt','Alle drei Aufgabenfelder unter den fünf Prüfungsteilen',
      'Belegpflichten erfüllt, Geschichte in '+(D.geNeu?'Q1+Q2':'Q3+Q4'),'Vier Sportkurse, höchstens drei Ballspiele, Nicht-Ballsport früh','Zusatzkurse mit dem Päko besprochen','Mindestens 40 Kurse und 66 Jahreswochenstunden',
      'Keine rote Meldung, orange Hinweise besprochen','Im Planer vor der Frist „Wahl abgeben“ geklickt'];
    var h=''; [I.slice(0,5),I.slice(5)].forEach(function(col,c){ h+='<div class="chkbox">'+col.map(function(t,i){var id='ck'+c+'-'+i;return '<label for="'+id+'"><input type="checkbox" id="'+id+'"'+(keep[id]?' checked':'')+'><span>'+t+'</span></label>';}).join('')+'</div>'; });
    $('#checks').innerHTML=h;
  }
  (function(){
    var K={"A1":"Leichtathletik","B1":"Basketball","B3":"Fußball","B4":"Handball","B5":"Hockey","B6":"Rugby","B7":"Volleyball","B8":"Badminton","B10":"Tischtennis","B12":"Ultimate Frisbee","C1":"Geräteturnen","D1":"Gymnastik/Tanz","E1":"Schwimmen","G2":"Rudern","H1":"Fitness"};
    var item=function(k){ return '<span><b class="bdg '+(k[0]==='B'?'sp':'gk')+'">'+k+'</b>'+K[k]+'</span>'; }, keys=Object.keys(K);
    $('#sporttab').innerHTML='<h3>Ballspiele, höchstens drei</h3>'+keys.filter(function(k){return k[0]==='B';}).map(item).join('')
      +'<h3>Andere Bewegungsfelder</h3>'+keys.filter(function(k){return k[0]!=='B';}).map(item).join('');
  })();
  (function(){
    var box=$('#abgabe'), st=[['Prüfen','keine rote Meldung mehr'],['Beraten','orange Hinweise mit dem Päko'],['Abgeben','im Planer „Wahl abgeben“, dort gespeichert']];
    var svg=el('svg',{viewBox:'0 0 1000 170',role:'img','aria-label':'Drei Schritte bis zur Abgabe'},box), xs=st.map(function(s,i){return 170+i*330;});
    el('line',{x1:xs[0],y1:60,x2:xs[xs.length-1],y2:60,stroke:'#153d6f','stroke-width':12,'stroke-linecap':'round','class':'rl',pathLength:1},svg);
    st.forEach(function(s,i){ el('circle',{cx:xs[i],cy:60,r:20,fill:'#fff',stroke:'#153d6f','stroke-width':6,'class':'rs',style:'--i:'+i},svg); var g=el('g',{'class':'rt',style:'--i:'+i},svg); T(xs[i],24,String(i+1),{s:18,w:800,c:'#153d6f',a:'middle'},g); T(xs[i],112,s[0],{s:22,w:750,c:'#142f50',a:'middle'},g); T(xs[i],140,s[1],{s:14,c:'#5d6877',a:'middle'},g); });
  })();
  $('#blick').innerHTML=BLICK.map(function(b,i){return '<div class="f"><span class="no">'+(i+1)+'</span><b>'+b[0]+'</b>'+b[1]+'</div>';}).join('');
  (function(){
    var R=[['Normalfall',[['1','2'],['3','4 Abi'],null,null]],['Zurücktreten',[['1','2'],['1r','2r'],['3','4 Abi'],null]],['Abitur wiederholen',[['1','2'],['3','4'],['3r','4 Abi r'],null]],['Zurücktreten und Abitur wiederholen',[['1','2'],['1r','2r'],['3','4 Abi'],['3r','4 Abi r']]]];
    var vi=0, h='<div class="hd" style="text-align:left">Jahre</div><div class="hd">1 · Kl. 10</div><div class="hd">2</div><div class="hd">3</div><div class="hd">4</div><div class="hd">5</div>';
    R.forEach(function(r){ h+='<div class="lb">'+r[0]+'</div><div class="e">E-Phase</div>'; r[1].forEach(function(y){ if(!y){h+='<div></div>';return;} h+='<div class="q">'+y.map(function(q){vi++;return '<span style="--i:'+vi+'" class="'+(/r$/.test(q)?'r':'')+'">'+q.replace(/ ?r$/,'')+'</span>';}).join('')+'</div>'; }); });
    $('#vw').innerHTML=h;
  })();
  (function(){
    var T2=[['Stärken besprechen','Welche Fächer liegen Ihrem Kind, wo sind die Leistungen in Klasse 10 stabil? Leistungskurse zählen doppelt.'],['Pläne mitdenken','Studien- oder Berufswünsche können die Fächerwahl leiten.'],['Belastung einschätzen','Rund 33 Wochenstunden je Halbjahr, zwei Leistungskurse mit je fünf Stunden.'],
      ['Plan gemeinsam ansehen','Den Übersichtsplan aus dem Planer ausdrucken und durchgehen.'],['Beratung nutzen','Fachlehrkräfte, Curricula und Beispielklausuren, Pädagogische Koordination.'],['Fristen im Blick','Abgabetermine merken; Atteste bei versäumten Klausuren binnen drei Unterrichtstagen.']];
    $('#elterntipps').innerHTML=T2.map(function(t){return '<div class="pnl top f"><h3>'+t[0]+'</h3><p class="small">'+t[1]+'</p></div>';}).join('');
  })();

  /* ================= Interaktiv ================= */
  /* Netzplan */
  var EX=[['Mathematik','1. LK','lk',[1,1,1,1]],['Englisch','2. LK','lk',[1,1,1,1]],['Geschichte','3. PF','pf',[1,1,1,1]],['Biologie','4. PF','pf',[1,1,1,1]],['Bildende Kunst','5. PK','pk',[1,1,1,1]],
    ['Deutsch','GK','gk',[1,1,1,1]],['Chemie','GK','gk',[1,1,1,1]],['Philosophie','GK','gk',[1,1,1,1]],['Politikwiss.','GK','gk',[0,0,1,1]],['Kreat. Schreiben','ZK','zk',[1,1,0,0]],['Sport','Sport','sp',[1,1,1,1]]];
  var COL={lk:'#153d6f',pf:'#4f84c4',pk:'#365d44',gk:'#235a96',zk:'#8793a2',sp:'#b66a00'};
  (function(){
    var svg=$('#netz'), X=[310,425,540,655], top=62, step=38;
    [[0,1,'1. Jahr'],[2,3,'2. Jahr']].forEach(function(p){ el('rect',{x:X[p[0]]-44,y:16,width:X[p[1]]-X[p[0]]+88,height:472,rx:12,fill:'#edf5ff'},svg); T((X[p[0]]+X[p[1]])/2,482,p[2],{s:12,w:700,c:'#8793a2',a:'middle'},svg); });
    X.forEach(function(x,i){ T(x,44,'Q'+(i+1),{s:16,w:800,c:'#153d6f',a:'middle'},svg); });
    EX.forEach(function(r,i){
      var y=top+i*step+10, g=el('g',{},svg), bw=50, light=r[2]==='gk'||r[2]==='zk';
      el('rect',{x:10,y:y-11,width:bw,height:22,rx:5,fill:r[2]==='gk'?'#fff':(r[2]==='zk'?'#e8edf3':COL[r[2]]),stroke:light?'#b9c4d2':COL[r[2]]},g);
      T(10+bw/2,y+4.5,r[1],{s:11.5,w:700,c:light?'#40546b':'#fff',a:'middle'},g); T(70,y+5,r[0],{s:14.5,w:600},g);
      var f=r[3].indexOf(1), l=r[3].lastIndexOf(1);
      el('path',{d:'M'+X[f]+' '+y+' L'+X[l]+' '+y,'class':'ln',pathLength:1,stroke:COL[r[2]],'stroke-opacity':r[2]==='gk'?.45:1,style:'--i:'+i},g);
      r[3].forEach(function(on,q){ if(on) el('circle',{cx:X[q],cy:y,r:7,'class':'st',style:'--i:'+i},g); });
    });
  })();
  var nzTimer=null;
  function playNetz(){
    var svg=$('#netz');
    if(!C.anim){ svg.classList.remove('go'); $('#nz-k').textContent='40'; $('#nz-h').textContent='66'; return; }
    svg.classList.remove('go'); void svg.getBoundingClientRect(); svg.classList.add('go');
    var t0=performance.now(), K=$('#nz-k'), H=$('#nz-h'); if(nzTimer) cancelAnimationFrame(nzTimer);
    (function tick(t){ var k=Math.min(1,Math.max(0,(t-t0)/(EX.length*110+900))); K.textContent=Math.round(40*k); H.textContent=Math.round(66*k); if(k<1) nzTimer=requestAnimationFrame(tick); })(t0);
  }
  $('#nz-again').addEventListener('click',playNetz);

  /* Stunden-Rechner */
  var R={lk:8,gk:28,sp:4}, RMAX={lk:8,gk:40,sp:4};
  function calc(){
    ['lk','gk','sp'].forEach(function(k){ $('#r-'+k).textContent=R[k]; });
    var k=R.lk+R.gk+R.sp, h=(R.lk*5+R.gk*3+R.sp*2)/2, ks=$('#r-ks'), hs=$('#r-hs');
    $('#r-k').textContent=k; $('#r-h').textContent=String(h).replace('.',',');
    ks.className='s '+(k>=40?'okc':'badc'); ks.textContent=k>=40?'✓ erfüllt (mind. 40)':'es fehlen '+(40-k)+' Kurse';
    hs.className='s '+(h>=66?'okc':'badc'); hs.textContent=h>=66?'✓ erfüllt (mind. 66)':'es fehlen '+String(66-h).replace('.',',')+' Stunden';
  }
  $$('[data-st]').forEach(function(b){ b.addEventListener('click',function(){ var p=b.dataset.st.split(':'); R[p[0]]=Math.max(0,Math.min(RMAX[p[0]],R[p[0]]+(+p[1]))); calc(); }); });
  $$('[data-pre]').forEach(function(b){ b.addEventListener('click',function(){ var v=b.dataset.pre.split(',').map(Number); R.lk=v[0];R.gk=v[1];R.sp=v[2]; calc(); }); });
  calc();

  /* Punkte-Rechner */
  function de(x){return String(x).replace('.',',');}
  function punkte(){
    var v=function(id){return +$('#'+id).value;};
    ['p-lk','p-gk','p-1','p-2','p-3','p-4','p-5'].forEach(function(id){ $('#'+id+'o').textContent=de(v(id)); });
    var lk=Math.round(v('p-lk')*16), gk=Math.round(v('p-gk')*24), ex=[v('p-1'),v('p-2'),v('p-3'),v('p-4'),v('p-5')], b2=ex.reduce(function(a,b){return a+b;},0)*4, sum=lk+gk+b2;
    $('#p-bars').innerHTML=[['Leistungskurse',lk,240,80],['Grundkurse',gk,360,120],['Prüfungen',b2,300,100]].map(function(r){return '<div class="barrow"><span style="text-align:left;font-weight:600">'+r[0]+'</span><div class="tr"><i style="width:'+(r[1]/r[2]*100)+'%"></i><em style="left:'+(r[3]/r[2]*100)+'%"></em></div><span>'+r[1]+' / '+r[2]+'</span></div>';}).join('');
    var okLK=lk>=80, okGK=gk>=120, okB2=b2>=100, okPF=ex.filter(function(p){return p>=5;}).length>=2 && (ex[0]>=5||ex[1]>=5), pass=okLK&&okGK&&okB2&&okPF;
    var note=pass?Math.max(1,Math.floor((17/3-sum/180)*10+1e-9)/10):null;
    $('#p-note').textContent=note===null?'–':de(note.toFixed(1)); $('#p-note').style.color=pass?'var(--navy)':'var(--red)';
    $('#p-sum').textContent=sum+' von 900 Punkten'+(pass?'':' · nicht bestanden'); $('#p-sum').className='s '+(pass?'':'badc');
    $('#p-chk').innerHTML=[[okLK,'Leistungskurse mindestens 80'],[okGK,'Grundkurse mindestens 120'],[okB2,'Prüfungen mindestens 100'],[okPF,'zwei Prüfungen mit 5 Punkten, darunter ein LK']].map(function(c){return '<div class="'+(c[0]?'y':'n')+'"><i>'+(c[0]?'✓':'✗')+'</i><span>'+c[1]+'</span></div>';}).join('');
  }
  $$('.rng input').forEach(function(i){ i.addEventListener('input',punkte); });
  punkte();

  /* Prüfungsfach-Baukasten */
  var SUBJ={de:['Deutsch',1,'de','L1 L2 P K'],en:['Englisch',1,'fs','L1 L2 P K'],fr:['Französisch',1,'fs','L1 L2 P K'],la:['Latein',1,'fs','L1 L2 P K'],sp:['Spanisch',1,'fs','P K'],
    mu:['Musik',1,'kf','L2 P K'],ku:['Bildende Kunst',1,'kf','L2 P K'],ds:['Darstellendes Spiel',1,'kf','K'],
    ge:['Geschichte',2,'','L2 P K'],pw:['Politikwissenschaft',2,'','L2 P K'],geo:['Geografie',2,'','L2 P K'],phi:['Philosophie',2,'','P K'],psy:['Psychologie',2,'',''],sw:['Sozialwissenschaften',2,'','L2'],
    ma:['Mathematik',3,'ma','L1 L2 P K'],ph:['Physik',3,'','L1 L2 P K'],ch:['Chemie',3,'','L1 L2 P K'],bi:['Biologie',3,'','L1 L2 P K'],inf:['Informatik',3,'','L2 P K'],spo:['Sport',0,'kf','P4 K']};
  var ROLES=[['lk1','1. LK','lk','L1'],['lk2','2. LK','lk','L2'],['pf3','3. PF','pf','P'],['pf4','4. PF','pf','P4'],['pk5','5. PK','pk','K']];
  var BK={lk1:'ma',lk2:'en',pf3:'ge',pf4:'bi',pk5:'ku',form:'praes'};
  var BK_PRE=[['Beispiel',{lk1:'ma',lk2:'en',pf3:'ge',pf4:'bi',pk5:'ku',form:'praes'}],['Präsentation im PF',{lk1:'ma',lk2:'en',pf3:'ge',pf4:'bi',pk5:'ge',form:'praes'}],['Feld II fehlt',{lk1:'de',lk2:'en',pf3:'ma',pf4:'bi',pk5:'ku',form:'praes'}],['Kunst und Sport',{lk1:'ma',lk2:'en',pf3:'ku',pf4:'spo',pk5:'ge',form:'praes'}],['Lernleistung im PF',{lk1:'ma',lk2:'ge',pf3:'de',pf4:'bi',pk5:'ma',form:'bll'}]];
  function roleOk(id,role){ var r=SUBJ[id][3].split(' '); return role==='P4' ? (r.indexOf('P4')>-1||r.indexOf('P')>-1) : r.indexOf(role)>-1; }
  function drawBk(){
    var box=$('#bk'), h='';
    ROLES.forEach(function(r){
      h+='<div class="bk-row"><span class="bdg '+r[2]+'">'+r[1]+'</span><select id="bk-'+r[0]+'" aria-label="'+r[1]+'">'+Object.keys(SUBJ).map(function(k){return '<option value="'+k+'"'+(BK[r[0]]===k?' selected':'')+'>'+SUBJ[k][0]+'</option>';}).join('')+'</select></div>';
    });
    h+='<div class="bk-row"><span class="tiny">Form</span><select id="bk-form" aria-label="Form der 5. PK"><option value="praes"'+(BK.form==='praes'?' selected':'')+'>Präsentationsprüfung</option><option value="bll"'+(BK.form==='bll'?' selected':'')+'>Besondere Lernleistung</option></select></div>';
    box.innerHTML=h;
    ROLES.forEach(function(r){ $('#bk-'+r[0]).addEventListener('change',function(e){ BK[r[0]]=e.target.value; checkBk(); }); });
    $('#bk-form').addEventListener('change',function(e){ BK.form=e.target.value; checkBk(); });
    $('#bk-pre').innerHTML=BK_PRE.map(function(p,i){return '<button type="button" data-bkp="'+i+'">'+p[0]+'</button>';}).join('');
    checkBk();
  }
  $('#bk-pre').addEventListener('click',function(e){ var b=e.target.closest('[data-bkp]'); if(!b) return; BK=Object.assign({},BK_PRE[+b.dataset.bkp][1]); drawBk(); });
  function checkBk(){
    var ids=ROLES.map(function(r){return BK[r[0]];}), pf=ids.slice(0,4), pk=ids[4], C2=[];
    var slotBad=ROLES.filter(function(r){ var ok=roleOk(BK[r[0]],r[3]); $('#bk-'+r[0]).classList.toggle('bad',!ok); return !ok; });
    C2.push([slotBad.length===0, slotBad.length?slotBad.map(function(r){return SUBJ[BK[r[0]]][0]+' geht nicht als '+r[1];}).join('; '):'Jedes Fach ist in seiner Rolle möglich']);
    var dup=ids.filter(function(x,i){return ids.indexOf(x)!==i;});
    var dupBad=dup.length>0 && !(BK.form==='bll' && dup.length===1 && pf.indexOf(pk)>-1 && pf.filter(function(x){return x===pk;}).length===1 && new Set(pf).size===4);
    C2.push([!dupBad,'Jedes Fach nur einmal'+(dupBad?' (doppelt: '+SUBJ[dup[0]][0]+')':'')]);
    var core=pf.filter(function(x){return ['de','ma','fs'].indexOf(SUBJ[x][2])>-1;}).length;
    C2.push([core>=2,'Mindestens zwei aus Deutsch, Mathe, Fremdsprache unter den vier Prüfungsfächern']);
    var fs=pf.filter(function(x){return SUBJ[x][2]==='fs';}).length;
    C2.push([fs<2 || pf.some(function(x){return x==='de'||x==='ma';}),'Zwei Fremdsprachen nur zusammen mit Deutsch oder Mathe']);
    var kf=[BK.pf3,BK.pf4].filter(function(x){return SUBJ[x][2]==='kf';}).length;
    C2.push([kf<=1,'Höchstens eines aus Musik, Kunst, DS, Sport als 3./4. PF']);
    var afs=new Set(ids.map(function(x){return SUBJ[x][1];})), allAf=[1,2,3].every(function(a){return afs.has(a);});
    C2.push([allAf,'Alle drei Aufgabenfelder abgedeckt']);
    if(BK.form==='praes') C2.push([pf.indexOf(pk)<0,'Präsentationsprüfung: 5. PK ist ein eigenes, fünftes Fach']);
    else { var af4=new Set(pf.map(function(x){return SUBJ[x][1];})); C2.push([pf.indexOf(pk)<0 || [1,2,3].every(function(a){return af4.has(a);}),'Lernleistung im Prüfungsfach nur, wenn die vier Prüfungsfächer alle Felder abdecken']); }
    var ok=C2.every(function(c){return c[0];}), v=$('#bk-verdict');
    v.className='verdict '+(ok?'y':'n'); v.textContent=ok?'✓ zulässige Kombination':'✗ so nicht zulässig';
    $('#bk-af').innerHTML=[[1,'Feld I'],[2,'Feld II'],[3,'Feld III']].map(function(a){return '<span class="'+(afs.has(a[0])?'on':'')+'">'+a[1]+'</span>';}).join('');
    $('#bk-chk').innerHTML=C2.map(function(c){return '<div class="'+(c[0]?'y':'n')+'"><i>'+(c[0]?'✓':'✗')+'</i><span>'+esc(c[1])+'</span></div>';}).join('');
  }
  drawBk();

  /* ================= Folienfuß und Kopf ================= */
  slides.forEach(function(s){
    var sl=$('.sl',s);
    if(!s.hasAttribute('data-nokick')){ var k=document.createElement('div'); k.className='kick auto'; sl.insertBefore(k,sl.firstChild); }
    var h=document.createElement('div'); h.className='hud';
    h.innerHTML='<img src="'+$('.bar .name img').getAttribute('src')+'" alt=""><svg viewBox="0 0 1000 40" aria-hidden="true"></svg><span class="n"></span>';
    sl.appendChild(h);
  });

  /* ================= Fassung, Ansicht, Navigation ================= */
  var state={aud:'schueler', mode:'present', i:0, frag:0}, list=[], chOf={};
  try{ var sv=JSON.parse(LS('kw-praes')||'{}'); if(sv.aud) state.aud=sv.aud; if(sv.mode) state.mode=sv.mode; }catch(e){}
  if(window.innerWidth<760 && !LS('kw-praes')) state.mode='read';
  function saveState(){ LS('kw-praes', JSON.stringify({aud:state.aud, mode:state.mode})); }

  /* Ein- und ausgeblendete Folien je Fassung, gespeichert mit den Angaben (in diesem Browser und in der Datei) */
  function hiddenIds(){ if(!C.aus || typeof C.aus!=='object' || Array.isArray(C.aus)) C.aus={}; var a=C.aus[state.aud]; return Array.isArray(a)?a.filter(function(id){ return typeof id==='string'; }):[]; }
  function relist(keep){ var j=list.indexOf(keep); applyAud(); var k=list.indexOf(keep); state.i=k>-1?k:Math.max(0,Math.min(list.length-1,j)); applyMode(); }
  function toggleSlide(id){
    var a=hiddenIds().slice(), k=a.indexOf(id), cur=list[state.i];
    if(k>-1) a.splice(k,1); else { if(list.length<=1) return; a.push(id); }
    C.aus[state.aud]=a; saveC();
    if(cur && cur.dataset.id===id && k<0){ var j=state.i; applyAud(); state.i=Math.max(0,Math.min(list.length-1,j)); applyMode(); } else relist(cur);
  }
  function drawAgenda(){
    var box=$('#agenda'); box.innerHTML='';
    var chs=PLAN[state.aud].filter(function(c){return c.id!=='start';}), step=state.aud==='schueler'?44:58, h=chs.length*step+10;
    var svg=el('svg',{viewBox:'0 0 1000 '+h,role:'img','aria-label':'Kapitel dieser Präsentation'},box);
    el('line',{x1:40,y1:28,x2:40,y2:28+(chs.length-1)*step,stroke:'#153d6f','stroke-width':10,'stroke-linecap':'round','class':'rl',pathLength:1},svg);
    chs.forEach(function(c,i){
      var y=28+i*step;
      el('circle',{cx:40,cy:y,r:16,fill:c.no?'#fff':'#153d6f',stroke:'#153d6f','stroke-width':5,'class':'rs',style:'--i:'+i},svg);
      var g=el('g',{'class':'rt',style:'--i:'+i},svg);
      if(c.no) T(40,y+6,String(c.no),{s:16,w:800,c:'#153d6f',a:'middle'},g);
      T(78,y+8,c.label,{s:24,w:750,c:'#142f50'},g);
      if(c.dec) T(430,y+8,c.dec,{s:19,c:'#5d6877'},g);
    });
  }
  function applyAud(){
    app.dataset.aud=state.aud;
    $$('[data-only]').forEach(function(n){ n.hidden = n.dataset.only!==state.aud; });
    var plan=PLAN[state.aud]; list=[]; chOf={};
    slides.forEach(function(s){ s.hidden=true; });
    // Ausgeblendete Folien (Übersicht) überspringen; sind alle aus, gilt die Auswahl nicht
    var aus=hiddenIds(), all=[]; plan.forEach(function(c){ all=all.concat(c.slides.filter(function(id){ return byId[id]; })); });
    if(all.every(function(id){ return aus.indexOf(id)>-1; })) aus=[];
    plan.forEach(function(c,ci){ var first=true; c.slides.forEach(function(id){ var s=byId[id]; if(!s || aus.indexOf(id)>-1) return; s.hidden=false; deck.appendChild(s); list.push(s); chOf[id]={c:c,ci:ci,first:first}; first=false; }); });
    $$('[data-aud-btn]').forEach(function(b){ b.setAttribute('aria-pressed', String(b.dataset.audBtn===state.aud)); });
    drawAgenda(); drawKicks(); drawHud();
  }
  function drawKicks(){
    list.forEach(function(s){
      var k=$('.kick.auto',s); if(!k) return; var m=chOf[s.dataset.id], c=m.c, h;
      if(!c.no) h='<span class="b">'+c.label+'</span>';
      else if(state.aud==='schueler') h='<span class="b">Station '+c.no+'</span><span class="who">'+(m.first?'Ihre Entscheidung: <em>'+c.dec+'</em>':c.label)+'</span>';
      else h='<span class="b q">Frage '+c.no+'</span><span class="who">'+c.label+'</span>';
      k.innerHTML=h;
    });
  }
  function drawHud(){
    var chs=PLAN[state.aud], n=chs.length;
    list.forEach(function(s,idx){
      var svg=$('.hud svg',s); svg.innerHTML=''; var ci=chOf[s.dataset.id].ci, xs=chs.map(function(c,i){return 14+i*(972/(n-1));});
      el('line',{x1:xs[0],y1:12,x2:xs[n-1],y2:12,stroke:'#b9c4d2','stroke-width':5,'stroke-linecap':'round'},svg);
      el('line',{x1:xs[0],y1:12,x2:xs[ci],y2:12,stroke:'#153d6f','stroke-width':5,'stroke-linecap':'round'},svg);
      xs.forEach(function(x,i){
        el('circle',{cx:x,cy:12,r:i===ci?7.5:5,fill:'#fff',stroke:i<=ci?'#153d6f':'#b9c4d2','stroke-width':i===ci?3.4:2.4},svg);
        if(i===ci) el('circle',{cx:x,cy:12,r:3,fill:'#153d6f','class':'cur-st'},svg);
        T(x,36,(chs[i].no?chs[i].no+' ':'')+chs[i].hud,{s:13,w:i===ci?750:500,c:i===ci?'#142f50':(i<ci?'#5d6877':'#8793a2'),a:i===0?'start':(i===n-1?'end':'middle')},svg);
      });
      $('.hud .n',s).textContent=(idx+1)+' / '+list.length;
    });
  }
  function frags(s){ return $$('.f',s).filter(function(f){ return !f.closest('[hidden]'); }); }
  function setFrags(s,n){ frags(s).forEach(function(f,i){ f.classList.toggle('on',i<n); }); state.frag=n; }
  function applyMode(){
    app.classList.toggle('present', state.mode==='present'); app.classList.toggle('read', state.mode==='read');
    $$('[data-mode-btn]').forEach(function(b){ b.setAttribute('aria-pressed', String(b.dataset.modeBtn===state.mode)); });
    if(state.mode==='present'){ fit(); show(state.i,false); }
    else { slides.forEach(function(s){ s.classList.remove('cur'); $$('.f',s).forEach(function(f){f.classList.add('on');}); }); var c=list[state.i]; if(c) c.scrollIntoView({block:'start'}); $('#netz').classList.add('go'); }
  }
  function fit(){
    if(state.mode!=='present') return;
    var fs=!!document.fullscreenElement, nb=$('#notesbox'), showN=app.classList.contains('shownotes');
    var w=stage.clientWidth-(fs?0:28)-(showN?nb.offsetWidth+16:0), h=stage.clientHeight-(fs?0:44);
    app.style.setProperty('--sw',Math.max(240,Math.min(w,h*16/9))+'px');
  }
  var FN={netz:playNetz};
  function countUp(s){
    $$('.big b',s).forEach(function(b){
      if(b.id) return; var txt=b.dataset.v||b.textContent; b.dataset.v=txt; if(!/^\d+$/.test(txt)) return;
      if(!C.anim){ b.textContent=txt; return; }
      var n=+txt, t0=performance.now(); (function tk(t){ var k=Math.min(1,Math.max(0,(t-t0-250)/900)); k=1-Math.pow(1-k,3); b.textContent=Math.round(n*k); if(k<1) requestAnimationFrame(tk); })(t0);
    });
  }
  function show(i,back){
    i=Math.max(0,Math.min(list.length-1,i)); state.i=i;
    slides.forEach(function(s){ s.classList.remove('cur'); });
    var s=list[i]; if(!s) return; s.classList.add('cur');
    s.classList.remove('enter','back'); void s.offsetWidth; s.classList.add('enter'); if(back) s.classList.add('back');
    setFrags(s, back?frags(s).length:0);
    if(!back) countUp(s);
    $('#cnt').textContent=(i+1)+' / '+list.length;
    renderNotes();
    if(FN[s.dataset.fn] && !back) FN[s.dataset.fn]();
    try{ history.replaceState(null,'','#'+state.aud+'-'+(i+1)); }catch(e){}
  }
  function renderNotes(){
    var s=list[state.i], nx=list[state.i+1], left=frags(s).length-state.frag;
    $('#notesbox').innerHTML='<h4>Notizen · Folie '+(state.i+1)+'</h4>'+notesHtml(s)+(left>0?'<p style="color:var(--blue2);font-size:.9rem">Noch '+left+' Einblendung'+(left>1?'en':'')+' auf dieser Folie</p>':'')+(nx?'<div class="next"><b>Nächste Folie:</b> '+titleOf(nx)+'</div>':'');
    syncRef();
  }
  /* Stichpunkte der Folie (ohne die der anderen Fassung) */
  function slideNotes(s){ var n=$('.notes',s); if(!n) return ''; var li=$$('li',n).filter(function(x){ return !x.hidden && x.textContent.trim(); }); return li.length?'<ul>'+li.map(function(x){ return '<li>'+x.innerHTML+'</li>'; }).join('')+'</ul>':''; }
  /* dazu die eigenen Stichpunkte aus diesem Browser */
  function notesHtml(s){ var own=(ownNotes()[s.dataset.id]||[]); return slideNotes(s)+(own.length?'<ul class="own">'+own.map(function(t){ return '<li>'+esc(t)+'</li>'; }).join('')+'</ul>':''); }
  function titleOf(s){ var h=$('h2,h1',s); if(!h) return ''; var vis=$$('span',h).filter(function(x){return x.dataset.only && !x.hidden;}); return vis.length?vis[0].textContent:h.textContent; }
  function go(d){
    if(state.mode!=='present') return;
    var s=list[state.i], n=frags(s).length;
    if(d>0 && state.frag<n){ setFrags(s,state.frag+1); renderNotes(); return; }
    if(d<0 && state.frag>0){ setFrags(s,state.frag-1); renderNotes(); return; }
    if(d>0 && state.i<list.length-1) show(state.i+1,false);
    else if(d<0 && state.i>0) show(state.i-1,true);
  }
  function setAud(a){ var cur=list[state.i]; state.aud=a; saveState(); applyAud(); var j=list.indexOf(cur); state.i=j<0?0:j; applyMode(); }
  function setMode(m){ state.mode=m; saveState(); applyMode(); }

  $$('[data-aud-btn]').forEach(function(b){ b.addEventListener('click',function(){ setAud(b.dataset.audBtn); }); });
  $$('[data-mode-btn]').forEach(function(b){ b.addEventListener('click',function(){ setMode(b.dataset.modeBtn); }); });
  $('#btn-prev').addEventListener('click',function(){go(-1);});
  $('#btn-next').addEventListener('click',function(){go(1);});
  $('#btn-notes').addEventListener('click',toggleNotes);
  function toggleNotes(){ var on=!app.classList.contains('shownotes'); app.classList.toggle('shownotes',on); $('#btn-notes').setAttribute('aria-pressed',String(on)); fit(); }
  $('#btn-fs').addEventListener('click',toggleFs);
  function toggleFs(){ try{ if(document.fullscreenElement){ document.exitFullscreen(); } else { var p=app.requestFullscreen&&app.requestFullscreen(); if(p&&p.catch) p.catch(function(){}); } }catch(e){} }
  document.addEventListener('fullscreenchange',function(){ requestAnimationFrame(function(){ fit(); }); });
  window.addEventListener('resize',fit);
  stage.addEventListener('click',function(e){
    if(state.mode!=='present' || e.target.closest('button,input,select,a,label,dialog')) return;
    var s=list[state.i]; if(!s||!s.contains(e.target)) return;
    var r=s.getBoundingClientRect(); if(e.clientX>r.left+r.width*.7) go(1); else if(e.clientX<r.left+r.width*.3) go(-1);
  });
  // Wischen auf Tablet und Handy: waagerecht mindestens 50 px und deutlich mehr als senkrecht; nicht auf Reglern und Feldern
  var tx=null, ty=0;
  stage.addEventListener('touchstart',function(e){
    tx = (state.mode==='present' && e.touches.length===1 && !e.target.closest('button,input,select,textarea,a,label,dialog')) ? e.touches[0].clientX : null;
    if(tx!==null) ty=e.touches[0].clientY;
  },{passive:true});
  stage.addEventListener('touchend',function(e){
    if(tx===null) return;
    var t=e.changedTouches[0], dx=t.clientX-tx, dy=t.clientY-ty; tx=null;
    if(Math.abs(dx)>=50 && Math.abs(dx)>Math.abs(dy)*1.5) go(dx<0?1:-1);
  },{passive:true});
  document.addEventListener('keydown',function(e){
    if(e.target.closest && e.target.closest('input,select,textarea,.setup')) return;
    if($('#ov').open) return;
    var k=e.key;
    if(state.mode==='present'){
      if(k==='ArrowRight'||k==='PageDown'||k===' '||k==='ArrowDown'){ e.preventDefault(); go(1); return; }
      if(k==='ArrowLeft'||k==='PageUp'||k==='ArrowUp'||k==='Backspace'){ e.preventDefault(); go(-1); return; }
      if(k==='Home'){ show(0,false); return; } if(k==='End'){ show(list.length-1,true); return; }
      if(k==='n'||k==='N'){ toggleNotes(); return; }
      if(k==='f'||k==='F'){ toggleFs(); return; }
    }
    if(k==='l'||k==='L'){ setMode(state.mode==='read'?'present':'read'); return; }
    if(k==='ü'||k==='Ü'||k==='o'||k==='O'){ openOv(); }
  });

  /* Übersicht: springen und Folien ein- oder ausblenden */
  function renderOv(){
    var aus=hiddenIds(), n=aus.filter(function(id){ return byId[id] && PLAN[state.aud].some(function(c){ return c.slides.indexOf(id)>-1; }); }).length;
    var h='<div class="ovhead"><span>Ausgeblendete Folien werden beim Vortrag übersprungen und nicht gedruckt (Fassung '+(state.aud==='eltern'?'Eltern':'Schüler')+').</span>'+(n?'<button class="tb" type="button" data-showall>Alle '+n+' wieder einblenden</button>':'')+'</div>';
    PLAN[state.aud].forEach(function(c){
      h+='<div style="margin:10px 0 4px;font-size:.78rem;font-weight:750;letter-spacing:.08em;text-transform:uppercase;color:var(--blue2)">'+(c.no?(state.aud==='schueler'?'Station ':'Frage ')+c.no+' · ':'')+c.label+'</div>';
      c.slides.forEach(function(id){
        var s=byId[id]; if(!s) return; var i=list.indexOf(s), on=i>-1;
        h+='<div class="ovrow'+(on?'':' off')+'"><button type="button" '+(on?'data-goto="'+i+'"':'data-goto disabled')+' style="display:flex;gap:10px;text-align:left;border:0;background:'+(on&&i===state.i?'var(--zone)':'transparent')+';padding:6px 8px;border-radius:6px;cursor:'+(on?'pointer':'default')+';color:var(--ink)"><span style="color:var(--ink-3);min-width:2.2em;font-variant-numeric:tabular-nums">'+(on?i+1:'–')+'</span><span>'+esc(titleOf(s))+'</span></button>'
          +'<button type="button" class="ovtog" data-tog="'+id+'" aria-pressed="'+on+'" title="'+(on?'Folie ausblenden':'Folie wieder einblenden')+'">'+(on?'✓ eingeblendet':'ausgeblendet')+'</button></div>';
      });
    });
    var box=$('#ov-list'), top=box.scrollTop; box.innerHTML=h; box.scrollTop=top;
  }
  function openOv(){
    renderOv();
    try{ $('#ov').showModal(); }catch(e){ $('#ov').setAttribute('open',''); }
  }
  $('#btn-ov').addEventListener('click',openOv);
  $('#ov-close').addEventListener('click',function(){ $('#ov').close(); });
  $('#ov-list').addEventListener('click',function(e){
    var t=e.target.closest('[data-tog]'); if(t){ toggleSlide(t.dataset.tog); renderOv(); return; }
    if(e.target.closest('[data-showall]')){ C.aus[state.aud]=[]; saveC(); relist(list[state.i]); renderOv(); return; }
    var b=e.target.closest('[data-goto]'); if(!b || b.disabled) return; var i=+b.dataset.goto; $('#ov').close();
    if(state.mode==='present') show(i,false); else { state.i=i; list[i].scrollIntoView({block:'start',behavior:'smooth'}); }
  });

  /* Referentenansicht: Stichpunkte der Folie, eigene Stichpunkte (in diesem Browser gespeichert) und unten rechts eine Vorschau dessen, was das Publikum sieht */
  var ref=null, refStart=0, refTimer=null, refSlide=null;
  var REF_CSS='body{margin:0;font-family:Segoe UI,system-ui,sans-serif;background:#f1f4f8;color:#1c2733}header{position:sticky;top:0;z-index:2;display:flex;gap:10px;align-items:center;padding:12px 18px;background:#153d6f;color:#fff}header b{margin-right:auto;font-size:1.1rem}button{font:inherit;border:0;border-radius:7px;padding:8px 16px;background:#fff;color:#153d6f;font-weight:700;cursor:pointer}#t{font-variant-numeric:tabular-nums;font-size:1.3rem;font-weight:700}main{padding:18px 22px 300px;font-size:1.3rem;line-height:1.5;max-width:58ch}h1{font-size:1.45rem;color:#142f50;margin:0 0 12px;line-height:1.25}ul{margin:0;padding-left:1.2em;display:grid;gap:6px}h2{font-size:.8rem;letter-spacing:.08em;text-transform:uppercase;color:#2e5e9a;margin:22px 0 8px}#own li span{margin-right:8px}#own li button{padding:0 8px;background:none;color:#b3261e;font-size:1.1rem}#add{display:flex;gap:8px;margin-top:10px}#add input{flex:1;font:inherit;font-size:1.05rem;padding:8px 10px;border:1px solid #b9c4d3;border-radius:7px}#add button{background:#153d6f;color:#fff}.next{margin-top:22px;padding-top:12px;border-top:1px solid #d7dee8;color:#5d6877;font-size:1.05rem}#pv{position:fixed;right:16px;bottom:16px;width:400px;max-width:calc(100vw - 32px);border-radius:8px;box-shadow:0 6px 24px #0003;background:#fff;overflow:hidden}#pv small{display:block;padding:4px 8px 4px 30px;font-size:.75rem;color:#5d6877;background:#e6ebf2;user-select:none}#pvgrip{position:absolute;left:0;top:0;width:24px;height:24px;cursor:nwse-resize;touch-action:none;z-index:3;background:linear-gradient(135deg,#153d6f 0 34%,transparent 34%)}#pvgrip:hover{background:linear-gradient(135deg,#2e5e9a 0 40%,transparent 40%)}';
  function ownNotes(){ try{ return JSON.parse(LS('kw-praes-eigene')||'{}')||{}; }catch(e){ return {}; } }
  function setOwn(id,arr){ var o=ownNotes(); if(arr.length) o[id]=arr; else delete o[id]; LS('kw-praes-eigene',JSON.stringify(o)); }
  $('#btn-ref').addEventListener('click',function(){
    var w=null; try{ w=window.open('','kw-referent','width=1000,height=760'); }catch(e){ w=null; }
    if(!w){ if(!app.classList.contains('shownotes')) toggleNotes(); return; }
    ref=w; refStart=Date.now(); refSlide=null;
    w.document.open(); w.document.write('<!doctype html><html lang="de"><head><meta charset="utf-8"><title>Referentenansicht</title><style>'+REF_CSS+'</style></head><body><header><b id="c"></b><span id="t">0:00</span><button id="p">Zurück</button><button id="n">Weiter</button></header><main><h1 id="h"></h1><div id="m"></div><h2>Eigene Stichpunkte</h2><ul id="own"></ul><form id="add"><input id="ownin" placeholder="Eigenen Stichpunkt zu dieser Folie hinzufügen" autocomplete="off"><button type="submit">Hinzufügen</button></form><div id="nx" class="next"></div></main><div id="pv"><div id="pvgrip" title="Ziehen, um die Vorschau zu vergrößern oder zu verkleinern"></div><small>Publikum sieht · Ecke oben links ziehen ändert die Größe</small><div id="pvh"></div></div></body></html>');
    w.document.close();
    var d=w.document;
    d.getElementById('p').onclick=function(){ go(-1); };
    d.getElementById('n').onclick=function(){ go(1); };
    d.addEventListener('keydown',function(e){ if(e.target && e.target.tagName==='INPUT') return; if(['ArrowRight','PageDown',' '].indexOf(e.key)>-1){e.preventDefault();go(1);} if(['ArrowLeft','PageUp'].indexOf(e.key)>-1){e.preventDefault();go(-1);} });
    d.getElementById('add').addEventListener('submit',function(e){ e.preventDefault(); var inp=d.getElementById('ownin'), v=inp.value.trim(); if(!v) return; var id=list[state.i].dataset.id, a=(ownNotes()[id]||[]).concat([v.slice(0,300)]); setOwn(id,a); inp.value=''; renderOwn(); renderNotes(); });
    d.getElementById('own').addEventListener('click',function(e){ var b=e.target.closest('button[data-del]'); if(!b) return; var id=list[state.i].dataset.id, a=(ownNotes()[id]||[]).slice(); a.splice(+b.dataset.del,1); setOwn(id,a); renderOwn(); renderNotes(); });
    // Vorschau in einem Shadow-DOM, damit die Folien-Styles die Referentenseite nicht verändern
    var host=d.getElementById('pvh'), root=host.attachShadow({mode:'open'});
    var css=$$('style').map(function(x){ return x.textContent; }).join('\n').replace(/:root/g,':host');
    root.innerHTML='<style>'+css+'\n:host{display:block}*{animation:none!important;transition:none!important}.slide{box-shadow:none!important;border-radius:0!important}</style><div class="app present" id="pvapp"></div>';
    // Größe der Vorschau: Ecke oben links ziehen (rechts unten bleibt fest), Breite merken
    var pv=d.getElementById('pv'), grip=d.getElementById('pvgrip');
    function pvSize(px){ px=Math.round(Math.max(200,Math.min(w.innerWidth-32,px))); pv.style.width=px+'px'; syncPreview(); d.querySelector('main').style.paddingBottom=(pv.offsetHeight+40)+'px'; return px; }
    grip.addEventListener('pointerdown',function(e){
      e.preventDefault(); try{ grip.setPointerCapture(e.pointerId); }catch(x){}
      var x0=e.clientX, y0=e.clientY, w0=pv.offsetWidth;
      function mv(ev){ pvSize(w0+Math.max(x0-ev.clientX,(y0-ev.clientY)*16/9)); }
      function up(){ grip.removeEventListener('pointermove',mv); grip.removeEventListener('pointerup',up); grip.removeEventListener('pointercancel',up); LS('kw-praes-pv',String(pv.offsetWidth)); }
      grip.addEventListener('pointermove',mv); grip.addEventListener('pointerup',up); grip.addEventListener('pointercancel',up);
    });
    w.addEventListener('resize',function(){ pvSize(pv.offsetWidth); });
    ref=w; pvSize(+(LS('kw-praes-pv')||400)||400);
    clearInterval(refTimer); refTimer=setInterval(function(){ if(!ref||ref.closed){ clearInterval(refTimer); return; } var s=Math.floor((Date.now()-refStart)/1000); ref.document.getElementById('t').textContent=Math.floor(s/60)+':'+String(s%60).padStart(2,'0'); syncPreview(); },1000);
    syncRef();
  });
  function renderOwn(){
    if(!ref||ref.closed) return;
    var a=ownNotes()[list[state.i].dataset.id]||[];
    ref.document.getElementById('own').innerHTML=a.length?a.map(function(t,i){ return '<li><span>'+esc(t)+'</span><button type="button" data-del="'+i+'" title="Stichpunkt löschen" aria-label="Stichpunkt löschen">×</button></li>'; }).join(''):'<li style="list-style:none;margin-left:-1.2em;color:#5d6877;font-size:1rem">Noch keine. Sie werden in diesem Browser gespeichert.</li>';
  }
  function syncPreview(){
    try{
      var host=ref.document.getElementById('pvh'), box=host.shadowRoot.getElementById('pvapp'), s=list[state.i], c=s.cloneNode(true);
      c.classList.remove('enter','back');
      // Auswahlfelder behalten ihren aktuellen Wert beim Klonen nicht
      var src=$$('select',s), dst=c.querySelectorAll('select'); src.forEach(function(x,i){ if(dst[i]) dst[i].selectedIndex=x.selectedIndex; });
      box.style.setProperty('--sw',host.clientWidth+'px');
      box.replaceChildren(c);
    }catch(e){}
  }
  function syncRef(){
    if(!ref||ref.closed) return;
    var s=list[state.i], nx=list[state.i+1], left=frags(s).length-state.frag;
    try{ var d=ref.document;
      d.getElementById('c').textContent='Folie '+(state.i+1)+' / '+list.length+' · '+(state.aud==='eltern'?'Eltern':'Schüler')+(left>0?' · noch '+left+' Einblendung'+(left>1?'en':''):'');
      d.getElementById('h').textContent=titleOf(s);
      d.getElementById('m').innerHTML=slideNotes(s);
      d.getElementById('nx').innerHTML=nx?'<b>Nächste Folie:</b> '+esc(titleOf(nx)):'Letzte Folie';
      if(refSlide!==s){ refSlide=s; renderOwn(); }
      syncPreview(); }catch(e){}
  }

  /* ================= Start ================= */
  applyAnim(); fillForm(); renderConfig();
  var m=/^#(eltern|schueler)-(\d+)$/.exec(location.hash||'');
  if(m) state.aud=m[1];
  applyAud();
  if(m) state.i=Math.max(0,Math.min(list.length-1,(+m[2])-1));
  var needSetup=!LS('kw-praes-angaben') && (!C.planerUrl || !C.paeko.name);
  if(needSetup && !m) toggleSetup(true);
  applyMode();
  window.addEventListener('hashchange',function(){ var mm=/^#(eltern|schueler)-(\d+)$/.exec(location.hash||''); if(!mm) return; if(mm[1]!==state.aud){ state.aud=mm[1]; applyAud(); } state.i=(+mm[2])-1; applyMode(); });
})();
