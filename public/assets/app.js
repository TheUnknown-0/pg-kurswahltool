// Login und Admin-Bereich: Logo-Ausfall, Rückfragen vor dem Löschen, Live-Stand des Hintergrund-Imports
document.querySelectorAll('img[data-hide-on-error]').forEach(img => {
  img.addEventListener('error', () => img.remove());
  if (img.complete && !img.naturalWidth) img.remove();
});
// Rückfrage vor dem Löschen; an document gehängt, damit es auch für nachgeladene Zeilen (Live-Suche) gilt
document.addEventListener('submit', e => {
  const f = e.target;
  if (f instanceof HTMLFormElement && f.dataset.confirm && !confirm(f.dataset.confirm)) e.preventDefault();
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

// Live-Suche in der Schülerliste: beim Tippen (kurz verzögert) und beim Ändern des Filters die Liste neu laden.
// Nur der Listenbereich wird ausgetauscht, das Suchfeld behält Fokus und Cursor. Ohne JavaScript bleibt „Filtern“.
(() => {
  const form = document.getElementById('live-search');
  const list = document.getElementById('schueler-liste');
  if (!form || !list) return;
  const status = document.getElementById('live-status');
  form.querySelector('button[type="submit"]').hidden = true;
  let timer = null, ctrl = null, last = new URLSearchParams(new FormData(form)).toString();
  const load = async () => {
    const params = new URLSearchParams(new FormData(form));
    [...params.keys()].forEach(k => { if (!params.get(k)) params.delete(k); });
    const qs = params.toString();
    if (qs === last) return;
    last = qs;
    if (ctrl) ctrl.abort();
    ctrl = new AbortController();
    status.textContent = 'sucht …';
    try {
      const url = form.action + (qs ? '?' + qs : '');
      const r = await fetch(url, {credentials: 'same-origin', signal: ctrl.signal, headers: {Accept: 'text/html'}});
      if (!r.ok) throw new Error(String(r.status));
      const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
      const neu = doc.getElementById('schueler-liste');
      if (!neu) throw new Error('Liste fehlt');
      document.getElementById('schueler-liste').replaceWith(neu);
      // Verweise in den neuen Zeilen gelten wieder für diese Ansicht
      history.replaceState(null, '', url + '#schueler');
      const n = neu.querySelectorAll('table tr').length - 1 - (neu.querySelector('td[colspan]') ? 1 : 0);
      status.textContent = n > 0 ? '' : 'keine Treffer';
    } catch (e) {
      if (e.name !== 'AbortError') { status.textContent = 'Suche fehlgeschlagen, mit Enter erneut versuchen'; last = null; }
    }
  };
  form.addEventListener('input', e => { if (e.target.name === 'q') { clearTimeout(timer); timer = setTimeout(load, 250); } });
  form.addEventListener('change', e => { if (['filter', 'klasse', 'jg'].includes(e.target.name)) { clearTimeout(timer); load(); } });
  form.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timer); last = null; load(); });
})();

// Schülerliste: alle auf der Seite anhaken; Bestätigung nur beim Löschen zeigen (an document, gilt auch nach der Live-Suche)
document.addEventListener('change', e => {
  const t = e.target;
  if (t.matches('[data-alle]')) document.querySelectorAll('#schueler-liste input[name="ids[]"]').forEach(c => { c.checked = t.checked; });
  if (t.matches('#sammel select[name="aktion"]')) {
    const l = t.form.querySelector('[data-nur-loeschen]');
    if (l) l.hidden = t.value !== 'loeschen';
  }
});
// Drucken und Text markieren (Liste „noch nicht abgegeben“)
document.querySelectorAll('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));
document.querySelectorAll('[data-select-all]').forEach(t => t.addEventListener('focus', () => t.select()));
