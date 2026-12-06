<?php
/**
 * @var array $stats @var list<array> $students @var list<array> $unassigned @var list<array> $studentOptions
 * @var list<array> $log @var list<array> $flashes @var string $q @var string $filter
 * @var int $total @var int $page @var int $pages @var string $klasse @var string $jg @var array $filterParams
 * @var list<string> $klassen @var list<string> $jahrgaengeListe @var list<array> $fortschritt
 */
$klassenOptions = static function (string $sel) use ($klassen): string {
    $h = '<option value="">alle Klassen</option>';
    foreach ($klassen as $k) {
        $h .= '<option value="' . e($k) . '"' . ($sel === $k ? ' selected' : '') . '>' . e($k) . '</option>';
    }

    return $h . '<option value="-"' . ($sel === '-' ? ' selected' : '') . '>ohne Klasse</option>';
};
$jgOptions = static function (string $sel) use ($jahrgaengeListe): string {
    $h = '<option value="">alle Jahrgänge</option>';
    foreach ($jahrgaengeListe as $j) {
        $h .= '<option value="' . e($j) . '"' . ($sel === $j ? ' selected' : '') . '>' . e($j) . '</option>';
    }

    return $h . '<option value="-"' . ($sel === '-' ? ' selected' : '') . '>ohne Jahrgang</option>';
};
$fmt = static fn (?string $d): string => $d ? date('d.m.Y H:i', strtotime($d)) : '–';
?>
<main class="wrap">
  <?= $view->renderPartial('admin/_nav', ['nav' => 'uebersicht', 'flashes' => $flashes]) ?>

  <section class="card hero">
    <span class="eyebrow">Stand</span>
    <h2 style="margin-top:6px">Übersicht</h2>
    <div class="stats" id="stats" data-url="<?= e($ctx->url('/admin/api/status')) ?>" data-last-log="<?= (int) $stats['last_log_id'] ?>">
      <div class="stat"><b data-k="students"><?= $stats['students'] ?></b>Schülerkonten</div>
      <div class="stat"><b data-k="with_pdf"><?= $stats['with_pdf'] ?></b>mit Schul-PDF</div>
      <div class="stat"><b data-k="unassigned"><?= $stats['unassigned'] ?></b>PDFs ohne Konto</div>
      <div class="stat"><b data-k="saved"><?= $stats['saved'] ?></b>Wahlen gespeichert</div>
      <div class="stat"><b data-k="submitted"><?= $stats['submitted'] ?></b>abgegeben</div>
      <div class="stat"><b data-k="queue"><?= $stats['queue'] + $stats['folder'] ?></b>Dateien warten auf Import</div>
    </div>
    <p class="msg <?= $stats['worker_ok'] ? 'ok' : 'warn' ?> small" id="worker" style="margin-top:14px">
      <?= $stats['worker_ok']
        ? 'Import-Worker läuft (zuletzt aktiv ' . e($fmt($stats['worker_seen'])) . ').'
        : 'Import-Worker meldet sich nicht' . ($stats['worker_seen'] ? ' (zuletzt ' . e($fmt($stats['worker_seen'])) . ')' : '') . ' – hochgeladene Dateien werden erst eingelesen, wenn er läuft.' ?>
    </p>
  </section>

  <?php if ($fortschritt): $maxN = max(array_column($fortschritt, 'n')); ?>
  <section class="card" id="fortschritt">
    <h2>Fortschritt je Klasse</h2>
    <div class="tablewrap"><table class="cards fortschritt">
      <tr><th>Klasse</th><th class="num">Schüler</th><th class="num">gespeichert</th><th class="num">abgegeben</th><th class="num">mit Fehlern</th><th style="width:30%">Anteil abgegeben</th><th></th></tr>
      <?php foreach ($fortschritt as $f): $k = $f['klasse'] === '' ? '-' : $f['klasse']; $pct = $f['n'] ? (int) round(100 * $f['submitted'] / $f['n']) : 0; ?>
      <tr>
        <td data-label="Klasse"><a href="<?= e($ctx->url('/admin?klasse=' . rawurlencode($k))) ?>#schueler"><?= e($f['klasse'] === '' ? 'ohne Klasse' : $f['klasse']) ?></a></td>
        <td data-label="Schüler" class="num"><?= $f['n'] ?></td>
        <td data-label="gespeichert" class="num"><?= $f['saved'] ?></td>
        <td data-label="abgegeben" class="num"><?= $f['submitted'] ?></td>
        <td data-label="mit Fehlern" class="num"><?php if ($f['errors']): ?><a href="<?= e($ctx->url('/admin?filter=fehler&klasse=' . rawurlencode($k))) ?>#schueler"><?= $f['errors'] ?></a><?php else: ?><span class="muted">0</span><?php endif; ?></td>
        <td data-label="Anteil"><span class="bar" title="<?= $pct ?> %"><i style="width:<?= $pct ?>%"></i></span> <span class="muted small"><?= $pct ?> %</span></td>
        <td><?php if ($f['submitted'] < $f['n']): ?><a class="btn sm" href="<?= e($ctx->url('/admin/offen?klasse=' . rawurlencode($k))) ?>">noch offen (<?= $f['n'] - $f['submitted'] ?>)</a><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <p class="small"><a href="<?= e($ctx->url('/admin/offen')) ?>">Liste aller, die noch nicht abgegeben haben</a> (zum Drucken oder Kopieren)</p>
  </section>
  <?php endif; ?>

  <div class="grid2">
    <section class="card">
      <h2>Kurswahl-PDFs einlesen</h2>
      <p class="muted small">PDFs des Schulservers einzeln oder als Archiv (ZIP oder 7z). Die Verarbeitung läuft im Hintergrund; jede PDF wird
        über den Namen dem Konto <code>vorname.nachname</code> zugeordnet. Alternativ Dateien in den Import-Ordner
        des Servers legen.</p>
      <form method="post" action="<?= e($ctx->url('/admin/upload')) ?>" enctype="multipart/form-data">
        <?= $csrf->field() ?>
        <input type="file" name="files[]" accept=".pdf,.zip,.7z,application/pdf,application/zip,application/x-7z-compressed" multiple required>
        <p><button class="btn primary" type="submit">Hochladen</button></p>
      </form>
    </section>

    <section class="card">
      <h2>Schülerkonten importieren</h2>
      <p class="muted small">Vorläufiges Format: CSV mit Kopfzeile <code>login;passwort;name</code>
        (Spalte <code>name</code> optional, Trennzeichen <code>;</code> <code>,</code> oder Tab). Vorhandene Konten bleiben
        unverändert, außer du setzt das Häkchen unten. Danach werden passende PDFs automatisch zugeordnet.</p>
      <form method="post" action="<?= e($ctx->url('/admin/users/import')) ?>" enctype="multipart/form-data">
        <?= $csrf->field() ?>
        <input type="file" name="csv" accept=".csv,.txt,text/csv" required>
        <label class="check small"><input type="checkbox" name="passwoerter" value="1">
          Passwörter vorhandener Konten mit denen aus der Datei überschreiben</label>
        <p><button class="btn primary" type="submit">Importieren</button></p>
      </form>
    </section>
  </div>

  <section class="card" id="export">
    <h2>Export</h2>
    <p class="muted small">Formulare: jede Kurswahl-PDF des Schulservers mit den Kreuzen der gespeicherten Wahl, byte-gleich
      zum Original und unter dem Original-Dateinamen. Ohne gespeicherte Wahl bleibt die PDF unausgefüllt (siehe <code>Hinweise.txt</code> im Archiv).
      Die Formulare kommen als 7z-Archiv; zum Öffnen unter Windows z.&nbsp;B. 7-Zip verwenden.
      Einzelne Schüler exportierst du unten in der Schülerliste (Spalte „Export“).</p>
    <form method="get" action="<?= e($ctx->url('/admin/export/formulare')) ?>" class="filters">
      <select name="jg" aria-label="Jahrgang"><?= $jgOptions('') ?></select>
      <select name="klasse" aria-label="Klasse"><?= $klassenOptions('') ?></select>
      <select name="filter" aria-label="Status"><option value="">alle Wahlen</option><option value="abgegeben">nur abgegebene</option></select>
      <button class="btn primary" type="submit">Formulare (7z)</button>
      <button class="btn" type="submit" formaction="<?= e($ctx->url('/admin/export/wahlen')) ?>">Wahlen (CSV)</button>
    </form>
    <h3>Für die LUSD</h3>
    <p class="muted small">Die ausgefüllten Fachwahlbögen eines Abiturjahrgangs als ZIP, wie es die Berliner LUSD unter
      <b>Unterricht › Abiturplanung › Fachwahlexport/Import</b> annimmt (dort den Jahrgang wählen, die ZIP-Datei auswählen und
      bei Bedarf „vorhandene Fachwahlen überschreiben“ ankreuzen). Das ZIP enthält nur ausgefüllte Bögen, sonst nichts;
      Schüler ohne gespeicherte Wahl fehlen (siehe „noch nicht abgegeben“). Die Bögen müssen aus dem Fachwahlexport der LUSD stammen.</p>
    <form method="get" action="<?= e($ctx->url('/admin/export/lusd')) ?>" class="filters">
      <select name="jg" aria-label="Abiturjahrgang" required><?php foreach ($jahrgaengeListe as $j): ?><option value="<?= e($j) ?>"><?= e($j) ?></option><?php endforeach; ?></select>
      <label class="check small"><input type="checkbox" name="alle" value="1"> auch nicht abgegebene Wahlen</label>
      <button class="btn primary" type="submit">Fachwahlbögen für die LUSD (ZIP)</button>
    </form>
  </section>

  <section class="card">
    <h2>Schüler hinzufügen</h2>
    <form method="post" action="<?= e($ctx->url('/admin/users/create')) ?>" class="addform">
      <?= $csrf->field() ?>
      <div><label for="add-name">Vorname Nachname</label>
        <input type="text" id="add-name" name="name" placeholder="z. B. Anna Schmidt" autocomplete="off"></div>
      <div><label for="add-login">Login <span class="muted small">(leer = aus dem Namen)</span></label>
        <input type="text" id="add-login" name="login" placeholder="vorname.nachname" autocapitalize="none" spellcheck="false" autocomplete="off"></div>
      <div><label for="add-pw">Passwort</label>
        <input type="text" id="add-pw" name="password" minlength="4" required autocomplete="new-password"></div>
      <div><button class="btn primary" type="submit">Anlegen</button></div>
    </form>
  </section>

  <?php if ($unassigned): ?>
  <section class="card">
    <h2>PDFs ohne Konto (<?= count($unassigned) ?>)</h2>
    <p class="muted small">Für diese PDFs gibt es kein Konto mit dem abgeleiteten Login. Lege das Konto an (Import) oder ordne von Hand zu.</p>
    <div class="tablewrap"><table class="cards">
      <tr><th>Name in der PDF</th><th>Klasse</th><th>erwarteter Login</th><th>Datei</th><th>Zuordnen</th><th></th></tr>
      <?php foreach ($unassigned as $p): ?>
      <tr>
        <td data-label="Name in der PDF"><?= e($p['name']) ?></td><td data-label="Klasse"><?= e($p['klasse']) ?></td><td data-label="erwarteter Login"><code><?= e($p['login_key']) ?></code></td>
        <td data-label="Datei" class="file"><a href="<?= e($ctx->url('/admin/pdfs/' . $p['id'])) ?>"><?= e($p['filename']) ?></a></td>
        <td data-label="Zuordnen">
          <form method="post" action="<?= e($ctx->url('/admin/pdfs/' . $p['id'] . '/assign')) ?>" class="inline">
            <?= $csrf->field() ?>
            <input type="text" name="login" list="student-logins" placeholder="Login eingeben …" required autocomplete="off" autocapitalize="none" spellcheck="false" aria-label="Login des Kontos">
            <button class="btn sm" type="submit">Zuordnen</button>
          </form>
        </td>
        <td data-label="">
          <form method="post" action="<?= e($ctx->url('/admin/pdfs/' . $p['id'] . '/delete')) ?>" class="inline" data-confirm="PDF von <?= e($p['name']) ?> löschen?">
            <?= $csrf->field() ?><button class="btn sm danger" type="submit">Löschen</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <datalist id="student-logins"><?php foreach ($studentOptions as $o): ?><option value="<?= e($o['login']) ?>"><?php endforeach; ?></datalist>
  </section>
  <?php endif; ?>

  <section class="card" id="schueler">
    <h2>Schüler</h2>
    <form method="get" action="<?= e($ctx->url('/admin')) ?>" class="filters" id="live-search">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Login oder Name suchen" aria-label="Login oder Name suchen" autocomplete="off" spellcheck="false" aria-controls="schueler-liste">
      <select name="filter">
        <option value="">alle</option>
        <option value="ohne-pdf" <?= $filter === 'ohne-pdf' ? 'selected' : '' ?>>ohne Schul-PDF</option>
        <option value="ohne-wahl" <?= $filter === 'ohne-wahl' ? 'selected' : '' ?>>ohne gespeicherte Wahl</option>
        <option value="abgegeben" <?= $filter === 'abgegeben' ? 'selected' : '' ?>>abgegeben</option>
        <option value="nicht-abgegeben" <?= $filter === 'nicht-abgegeben' ? 'selected' : '' ?>>nicht abgegeben</option>
        <option value="fehler" <?= $filter === 'fehler' ? 'selected' : '' ?>>Wahl mit Fehlern</option>
      </select>
      <button class="btn sm" type="submit">Filtern</button>
      <select name="jg" aria-label="Jahrgang"><?= $jgOptions($jg) ?></select>
      <select name="klasse" aria-label="Klasse"><?= $klassenOptions($klasse) ?></select>
      <span class="muted small" id="live-status" aria-live="polite"></span>
      <a class="btn sm schreiben" href="<?= e($ctx->url('/admin/pruefen')) ?>" title="Nach Änderungen an Pflichtkursen, Kursangebot oder Regeln">Alle Wahlen neu prüfen</a>
    </form>
    <div id="schueler-liste">
    <div class="tablewrap"><table class="cards">
      <tr><th><input type="checkbox" data-alle aria-label="alle auf dieser Seite anhaken"></th><th>Login</th><th>Name (PDF)</th><th>Klasse</th><th>Schul-PDF</th><th>Wahl</th><th>Export</th><th>Letzte Anmeldung</th><th>Aktionen</th></tr>
      <?php foreach ($students as $s): ?>
      <tr>
        <td data-label="Auswahl"><input type="checkbox" name="ids[]" value="<?= (int) $s['id'] ?>" form="sammel" aria-label="<?= e($s['login']) ?> auswählen"></td>
        <td data-label="Login"><code><?= e($s['login']) ?></code></td>
        <td data-label="Name (PDF)"><?= e($s['pdf_name'] ?? $s['display_name']) ?></td>
        <td data-label="Klasse"><?= e($s['klasse'] ?? '') ?></td>
        <td data-label="Schul-PDF"><?php if ($s['pdf_id']): ?>
          <a href="<?= e($ctx->url('/admin/pdfs/' . $s['pdf_id'])) ?>">PDF</a>
          <form method="post" action="<?= e($ctx->url('/admin/pdfs/' . $s['pdf_id'] . '/assign')) ?>" class="inline" data-confirm="Zuordnung der PDF lösen?">
            <?= $csrf->field() ?><input type="hidden" name="user_id" value="0"><button class="btn sm" type="submit">lösen</button>
          </form>
        <?php else: ?><span class="muted">fehlt</span><?php endif; ?></td>
        <td data-label="Wahl">
          <?php if ($s['submitted_at']): ?><span class="tag importiert">abgegeben</span> <?= e($fmt($s['submitted_at'])) ?>
          <?php elseif ($s['saved_at']): ?>gespeichert <?= e($fmt($s['saved_at'])) ?>
          <?php else: ?><span class="muted">keine</span><?php endif; ?>
          <?php if ($s['errors'] !== null && (int) $s['errors'] > 0): ?><br><span class="tag fehler"><?= (int) $s['errors'] ?> Fehler</span>
          <?php elseif ($s['errors'] !== null): ?><br><span class="tag importiert">zulässig</span><?php endif; ?>
          <br><?php if ($s['saved_at']): ?><a href="<?= e($ctx->url('/admin/students/' . $s['id'])) ?>">ansehen</a> · <?php endif; ?><span class="schreiben"><a href="<?= e($ctx->url('/admin/students/' . $s['id'] . '/bearbeiten')) ?>">bearbeiten</a> · </span><a href="<?= e($ctx->url('/admin/students/' . $s['id'] . '/verlauf')) ?>">Verlauf</a>
          <?php if ($s['extended_until']): ?><br><span class="tag aktualisiert">Nachfrist bis <?= e($fmt($s['extended_until'])) ?></span><?php endif; ?>
          <?php if ($s['submitted_at'] && !$nachfrist): ?>
            <form method="post" action="<?= e($ctx->url('/admin/students/' . $s['id'] . '/unlock')) ?>" class="inline" data-confirm="Wahl von <?= e($s['login']) ?> wieder freischalten?">
              <?= $csrf->field() ?><button class="btn sm" type="submit">freischalten</button>
            </form>
          <?php elseif ($nachfrist): ?>
            <details class="nachfrist">
              <summary class="btn sm"><?= $s['submitted_at'] ? 'freischalten …' : ($s['extended_until'] ? 'Nachfrist ändern …' : 'Nachfrist …') ?></summary>
              <form method="post" action="<?= e($ctx->url('/admin/students/' . $s['id'] . '/unlock')) ?>" class="inline">
                <?= $csrf->field() ?>
                <input type="datetime-local" name="bis" aria-label="Nachfrist bis"
                  value="<?= e(date('Y-m-d\TH:i', $s['extended_until'] ? strtotime((string) $s['extended_until']) : strtotime('+3 days 23:59'))) ?>">
                <button class="btn sm primary" type="submit"><?= $s['submitted_at'] ? 'freischalten' : 'setzen' ?></button>
              </form>
            </details>
          <?php endif; ?>
        </td>
        <td data-label="Export" class="nowrap">
          <?php if ($s['pdf_id']): ?><a class="btn sm" href="<?= e($ctx->url('/admin/students/' . $s['id'] . '/form')) ?>"
            title="<?= $s['saved_at'] ? 'Kurswahl-PDF mit den Kreuzen der gespeicherten Wahl' : 'Noch keine Wahl gespeichert – PDF unausgefüllt' ?>">Formular (PDF)</a><?php endif; ?>
          <a class="btn sm" href="<?= e($ctx->url('/admin/students/' . $s['id'] . '/csv')) ?>" title="Wahl dieses Schülers als CSV für Excel">Wahl (CSV)</a>
        </td>
        <td data-label="Letzte Anmeldung"><?= e($fmt($s['last_login_at'])) ?></td>
        <td data-label="Aktionen">
          <form method="post" action="<?= e($ctx->url('/admin/users/' . $s['id'] . '/password')) ?>" class="inline">
            <?= $csrf->field() ?>
            <input type="password" name="password" placeholder="neues Passwort" autocomplete="new-password" minlength="4" required>
            <button class="btn sm" type="submit">setzen</button>
          </form>
          <form method="post" action="<?= e($ctx->url('/admin/users/' . $s['id'] . '/delete')) ?>" class="inline" data-confirm="Konto <?= e($s['login']) ?> und gespeicherte Wahl löschen?">
            <?= $csrf->field() ?><button class="btn sm danger" type="submit">löschen</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$students): ?><tr><td colspan="9" class="muted">Keine Konten gefunden.</td></tr><?php endif; ?>
    </table></div>
    <?php if ($students): ?>
    <form method="post" action="<?= e($ctx->url('/admin/sammel')) ?>" id="sammel" class="filters sammel">
      <?= $csrf->field() ?>
      <?php foreach ($filterParams as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
      <b class="small">Sammelaktion</b>
      <select name="umfang" aria-label="für wen">
        <option value="auswahl">für angehakte Schüler</option>
        <option value="alle">für alle <?= $total ?> Treffer der Liste</option>
      </select>
      <select name="aktion" aria-label="Aktion" required>
        <option value="">Aktion wählen …</option>
        <?php foreach (\App\Controllers\SammelController::AKTIONEN as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?>
      </select>
      <?php if ($nachfrist): ?><label class="small">Nachfrist bis <input type="datetime-local" name="bis" value="<?= e(date('Y-m-d\TH:i', strtotime('+3 days 23:59'))) ?>"></label><?php endif; ?>
      <label class="check small" data-nur-loeschen hidden><input type="checkbox" name="bestaetigt" value="1"> Ja, wirklich löschen</label>
      <button class="btn sm primary" type="submit">Ausführen</button>
    </form>
    <?php endif; ?>
    <?php if ($pages > 1):
      $link = static fn (int $n): string => $ctx->url('/admin?' . http_build_query(array_filter(['q' => $q, 'filter' => $filter, 'seite' => $n > 1 ? $n : null]))) . '#schueler'; ?>
    <nav class="pager" aria-label="Seiten der Schülerliste">
      <span class="muted small"><?= $total ?> Konten, Seite <?= $page ?> von <?= $pages ?></span>
      <?php if ($page > 1): ?><a class="btn sm" href="<?= e($link($page - 1)) ?>">« zurück</a><?php endif; ?>
      <?php for ($n = 1; $n <= $pages; $n++): ?>
        <?php if ($n === $page): ?><b class="btn sm" aria-current="page"><?= $n ?></b><?php else: ?><a class="btn sm" href="<?= e($link($n)) ?>"><?= $n ?></a><?php endif; ?>
      <?php endfor; ?>
      <?php if ($page < $pages): ?><a class="btn sm" href="<?= e($link($page + 1)) ?>">weiter »</a><?php endif; ?>
    </nav>
    <?php endif; ?>
    </div>
  </section>

  <section class="card">
    <h2>Import-Protokoll</h2>
    <div class="tablewrap"><table class="cards">
      <tr><th>Zeit</th><th>Quelle</th><th>Datei</th><th>Status</th><th>Hinweis</th></tr>
      <?php foreach ($log as $l): ?>
      <tr>
        <td data-label="Zeit"><?= e($fmt($l['created_at'])) ?></td><td data-label="Quelle"><?= e($l['source']) ?></td><td data-label="Datei" class="file"><?= e($l['filename']) ?></td>
        <td data-label="Status"><span class="tag <?= e($l['status']) ?>"><?= e($l['status']) ?></span></td><td data-label="Hinweis"><?= e($l['message']) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$log): ?><tr><td colspan="5" class="muted">Noch nichts eingelesen.</td></tr><?php endif; ?>
    </table></div>
  </section>
</main>
