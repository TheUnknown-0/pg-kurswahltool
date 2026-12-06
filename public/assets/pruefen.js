// Admin: alle Wahlen neu prüfen. Jede Wahl wird unsichtbar im Planer geöffnet; der Planer meldet die neu berechnete
// Kurzfassung per postMessage zurück, diese Seite speichert sie. Zwei Wahlen laufen gleichzeitig.
(function(){
  const box=document.getElementById('pruefen'); if(!box) return;
  const base=box.dataset.base, csrf=box.dataset.csrf;
  const start=document.getElementById('pruefen-start'), bar=document.getElementById('pruefen-fortschritt'),
    status=document.getElementById('pruefen-status'), result=document.getElementById('pruefen-ergebnis'),
    tbody=result.querySelector('tbody'), frames=document.getElementById('pruefen-rahmen');
  const PARALLEL=2, TIMEOUT=30000;
  const waiting=new Map();
  window.addEventListener('message', e=>{
    if(e.origin!==location.origin || !e.data || !e.data.kwRecheck) return;
    const w=waiting.get(e.data.id); if(w) w(e.data);
  });
  const post=(url, body)=>fetch(base+url,{method:'POST',credentials:'same-origin',
    headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(body)});
  const label=n=>n===null||n===undefined?'nicht geprüft':n>0?`${n} Fehler`:'zulässig';
  function row(s, after, note){
    const tr=document.createElement('tr');
    [['Login',s.login],['vorher',label(s.errors)],['jetzt',note||label(after)]].forEach(([l,t])=>{ const td=document.createElement('td'); td.dataset.label=l; td.textContent=t; tr.append(td); });
    const td=document.createElement('td'); const a=document.createElement('a'); a.href=base+'admin/students/'+s.id; a.textContent='ansehen'; td.append(a); tr.append(td);
    tbody.append(tr); result.hidden=false;
  }
  function checkOne(s){
    return new Promise(resolve=>{
      const f=document.createElement('iframe');
      f.style.cssText='position:absolute;left:-10000px;top:0;width:1200px;height:800px;border:0';
      f.tabIndex=-1;
      const done=d=>{ clearTimeout(t); waiting.delete(s.id); f.remove(); resolve(d); };
      const t=setTimeout(()=>done({error:'keine Antwort'}), TIMEOUT);
      waiting.set(s.id, done);
      f.src=base+'admin/students/'+s.id+'/pruefen';
      frames.append(f);
    });
  }
  start.onclick=async()=>{
    start.disabled=true; tbody.textContent=''; result.hidden=true;
    status.textContent='Liste wird geladen …';
    let list;
    try{ const r=await fetch(base+'admin/api/pruefen',{credentials:'same-origin',headers:{'Accept':'application/json'}}); list=(await r.json()).students; }
    catch(e){ status.textContent='Die Liste konnte nicht geladen werden.'; start.disabled=false; return; }
    bar.hidden=false; bar.max=list.length||1; bar.value=0;
    let checked=0, changed=0, failed=0, i=0;
    const worker=async()=>{
      while(i<list.length){
        const s=list[i++];
        const d=await checkOne(s);
        if(d.error || !d.summary){ failed++; row(s, null, 'nicht prüfbar: '+(d.error||'unbekannt')); }
        else{
          try{
            const r=await post('admin/api/pruefen/'+s.id, {version:d.version, summary:d.summary});
            if(!r.ok) throw new Error(r.status);
            const j=await r.json();
            checked++;
            const now=d.summary.errors;
            if(!j.updated) row(s, null, 'inzwischen neu gespeichert, übersprungen');
            else if(now!==s.errors){ changed++; row(s, now); }
          }catch(e){ failed++; row(s, null, 'Speichern fehlgeschlagen'); }
        }
        bar.value=checked+failed;
        status.textContent=`${checked+failed} von ${list.length} geprüft …`;
      }
    };
    await Promise.all(Array.from({length:PARALLEL}, worker));
    try{ await post('admin/api/pruefen/fertig', {checked, changed, failed}); }catch(e){}
    status.textContent=`Fertig: ${checked} Wahlen geprüft, bei ${changed} hat sich das Ergebnis geändert`+(failed?`, ${failed} nicht prüfbar.`:'.')+(changed||failed?' Die Liste zeigt nur diese.':'');
    start.disabled=false;
  };
})();
