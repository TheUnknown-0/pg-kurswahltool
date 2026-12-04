// Login und Admin-Bereich: Logo-Ausfall, Rückfragen vor dem Löschen, Live-Stand des Hintergrund-Imports
document.querySelectorAll('img[data-hide-on-error]').forEach(img => {
  img.addEventListener('error', () => img.remove());
  if (img.complete && !img.naturalWidth) img.remove();
});
document.querySelectorAll('form[data-confirm]').forEach(f => {
  f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
});

(() => {
  const box = document.getElementById('stats');
  if (!box) return;
  let lastLog = +box.dataset.lastLog;
  const tick = async () => {
    try {
      const r = await fetch(box.dataset.url, {headers: {Accept: 'application/json'}, credentials: 'same-origin'});
      if (!r.ok) return;
      const s = await r.json();
      ['students', 'with_pdf', 'unassigned', 'saved', 'submitted'].forEach(k => { const el = box.querySelector(`[data-k="${k}"]`); if (el) el.textContent = s[k]; });
      box.querySelector('[data-k="queue"]').textContent = s.queue + s.folder;
      const w = document.getElementById('worker');
      w.className = 'msg small ' + (s.worker_ok ? 'ok' : 'warn');
      w.textContent = s.worker_ok ? 'Import-Worker läuft.' : 'Import-Worker meldet sich nicht – hochgeladene Dateien werden erst eingelesen, wenn er läuft.';
      // Import fertig: Seite neu laden, damit Protokoll und Listen aktuell sind
      if (s.last_log_id !== lastLog && s.queue + s.folder === 0) { lastLog = s.last_log_id; location.reload(); }
    } catch (e) { /* nächster Versuch */ }
  };
  setInterval(tick, 5000);
})();

// Pflichtkurse: ein Kreuz gilt für den Halbjahresblock (Q1+Q2 bzw. Q3+Q4)
document.querySelectorAll('.pbox').forEach(cb => {
  cb.addEventListener('change', () => {
    if (!cb.dataset.pair) return;
    document.querySelectorAll(`.pbox[data-pair="${cb.dataset.pair}"]`).forEach(o => { o.checked = cb.checked; });
  });
});

// Versionsnummer: Changelog-Dialog für Admins (öffnet auch über #changelog in der Adresse)
(() => {
  const dlg = document.getElementById('changelog');
  if (!dlg || typeof dlg.showModal !== 'function') return;
  document.querySelectorAll('[data-dialog="changelog"]').forEach(b => b.addEventListener('click', () => dlg.showModal()));
  dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
  if (location.hash === '#changelog') {
    dlg.showModal();
    history.replaceState(null, '', location.pathname + location.search);
  }
})();

// Nach dem Speichern an derselben Stelle bleiben statt nach oben zu springen.
// Beim Absenden merkt sich die Seite die Scrollposition; lädt danach dieselbe Seite, springt sie dorthin
// und zeigt die Rückmeldung (gespeichert, Fehler) als Hinweis unten rechts.
(() => {
  const KEY = 'kw-scroll';
  document.addEventListener('submit', e => {
    const f = e.target;
    if (e.defaultPrevented || !(f instanceof HTMLFormElement) || f.method.toLowerCase() !== 'post') return;
    if (!f.querySelector('input[name="_back"]')) {
      const i = document.createElement('input');
      i.type = 'hidden'; i.name = '_back'; i.value = location.pathname + location.search;
      f.appendChild(i);
    }
    try { sessionStorage.setItem(KEY, JSON.stringify({p: location.pathname, y: Math.round(scrollY), t: Date.now()})); } catch (err) { /* ohne Speicher: normal oben */ }
  });
  let s = null;
  try { s = JSON.parse(sessionStorage.getItem(KEY) || 'null'); sessionStorage.removeItem(KEY); } catch (err) { s = null; }
  if (!s || s.p !== location.pathname || Date.now() - s.t > 60000 || s.y < 40) return;
  const go = () => window.scrollTo({top: s.y, behavior: 'instant'});
  go(); addEventListener('load', go, {once: true});
  const flashes = [...document.querySelectorAll('.msg.flash')];
  if (!flashes.length) return;
  const box = document.createElement('div');
  box.className = 'toasts'; box.setAttribute('role', 'status');
  flashes.forEach(m => { const c = m.cloneNode(true); c.classList.remove('flash'); box.appendChild(c); });
  document.body.appendChild(box);
  const close = () => { box.classList.add('weg'); setTimeout(() => box.remove(), 400); };
  box.addEventListener('click', close);
  setTimeout(close, flashes.some(m => m.classList.contains('error')) ? 9000 : 4000);
})();
