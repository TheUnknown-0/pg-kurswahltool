<?php /** @var array{deadline: ?string, mode: string} $deadline @var array<string, string> $deadlineModes */ ?>
<main class="wrap">
  <?= $view->renderPartial('admin/_nav', ['nav' => 'einstellungen', 'flashes' => $flashes]) ?>

  <section class="card" id="frist">
    <h2>Abgabefrist</h2>
    <?php $expired = $deadline['deadline'] !== null && strtotime($deadline['deadline']) <= time(); ?>
    <p class="muted small">
      <?php if ($deadline['deadline'] === null): ?>Keine Frist gesetzt – Schüler können jederzeit ändern und abgeben.
      <?php else: ?>Frist: <b><?= e(date('d.m.Y, H:i', (int) strtotime($deadline['deadline']))) ?> Uhr</b><?= $expired ? ' – <b>abgelaufen</b>' : '' ?>.
      <?php endif; ?>
      Abgegebene Wahlen sind immer gesperrt, bis du sie in der Schülerliste freischaltest.</p>
    <form method="post" action="<?= e($ctx->url('/admin/settings')) ?>" class="narrow">
      <?= $csrf->field() ?>
      <label for="deadline">Abgabe bis</label>
      <input type="datetime-local" id="deadline" name="deadline" value="<?= $deadline['deadline'] ? e(date('Y-m-d\TH:i', (int) strtotime($deadline['deadline']))) : '' ?>">
      <label for="mode">Nach Ablauf der Frist</label>
      <select id="mode" name="mode">
        <?php foreach ($deadlineModes as $k => $label): ?><option value="<?= e($k) ?>" <?= $deadline['mode'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
      <p><button class="btn primary" type="submit">Speichern</button> <span class="muted small">Datum leeren = keine Frist</span></p>
    </form>
  </section>

  <section class="card" id="oeffentlich">
    <h2>Öffentlicher Bereich</h2>
    <p class="muted small">Die <a href="<?= e($ctx->url('/')) ?>">Startseite</a> mit Erklärvideo, Leitfaden, Kursangebot, Terminen und dem Planer zum Ausprobieren ist
      <b><?= $oeffentlich ? 'für alle erreichbar' : 'nur nach Anmeldung erreichbar' ?></b>.
      Geschlossen landen Besucher direkt auf der Anmeldung.</p>
    <form method="post" action="<?= e($ctx->url('/admin/settings/oeffentlich')) ?>" class="narrow">
      <?= $csrf->field() ?>
      <input type="hidden" name="oeffentlich" value="<?= $oeffentlich ? '0' : '1' ?>">
      <p><button class="btn primary" type="submit"><?= $oeffentlich ? 'Nur für angemeldete Konten' : 'Für alle öffnen (ohne Anmeldung)' ?></button></p>
    </form>
  </section>

  <section class="card" id="sicherheit">
    <h2>Anmeldung und Passwörter</h2>
    <p class="muted small">Eigene Passwörter: Schüler mindestens 5 Zeichen, Admin- und Lesekonten mindestens 12; nicht der eigene Name oder Login
      und keine sehr häufigen Passwörter. Nach <?= $idleMinutes > 0 ? '<b>' . $idleMinutes . ' Minuten</b> ohne Aktivität' : 'Inaktivität <b>nie</b>' ?>
      wird abgemeldet (Umgebungsvariable <code>SESSION_IDLE_MINUTES</code>). Wer sein Passwort ändert oder von der Schule ein neues bekommt,
      ist auf allen anderen Geräten abgemeldet.</p>
  </section>

  <section class="card" id="admins">
    <h2>Konten für den Admin-Bereich</h2>
    <p class="muted small"><b>Vollzugriff</b> darf alles. <b>Nur lesen</b> sieht Übersicht, Wahlen, Statistik und Protokoll und darf exportieren,
      aber nichts ändern, z. B. für Koordination oder Klassenleitungen. <b>Nur Feedback</b> sieht ausschließlich die Feedbackliste und darf
      Feedback als erledigt markieren, aber nicht löschen und keine Absender aufdecken. Alle Aktionen stehen im Protokoll mit dem jeweiligen Login.
      Passwörter dieser Konten gelten <?= \App\Services\Passwortablauf::TAGE ?> Tage, danach verlangt die nächste Anmeldung ein neues.</p>
    <div class="tablewrap"><table class="cards">
      <tr><th>Login</th><th>Name</th><th>Rolle</th><th>Letzte Anmeldung</th><th>Passwort</th><th>Aktionen</th></tr>
      <?php foreach ($adminKonten as $k): ?>
      <tr>
        <td data-label="Login"><code><?= e($k['login']) ?></code><?= (int) $k['id'] === (int) $auth->user()['id'] ? ' <span class="muted small">(du)</span>' : '' ?></td>
        <td data-label="Name"><?= e($k['display_name']) ?></td>
        <td data-label="Rolle"><?= e(\App\Controllers\AdminKontenController::ROLLEN[$k['role']] ?? $k['role']) ?></td>
        <td data-label="Letzte Anmeldung"><?= $k['last_login_at'] ? e(date('d.m.Y H:i', (int) strtotime($k['last_login_at']))) : '–' ?></td>
        <?php $rest = \App\Services\Passwortablauf::resttage((string) $k['role'], $k['pw_changed_at']); ?>
        <td data-label="Passwort"><?= $rest === null ? 'neues bei der nächsten Anmeldung fällig' : ($rest <= 0 ? 'abgelaufen, neues bei der nächsten Anmeldung fällig' : 'gilt noch ' . ($rest === 1 ? 'einen Tag' : $rest . ' Tage')) ?></td>
        <td data-label="Aktionen"><?php if ((int) $k['id'] !== (int) $auth->user()['id']): ?>
          <form method="post" action="<?= e($ctx->url('/admin/konten/' . $k['id'] . '/passwort')) ?>" class="inline">
            <?= $csrf->field() ?><input type="password" name="password" placeholder="neues Passwort" minlength="10" required autocomplete="new-password">
            <button class="btn sm" type="submit">setzen</button>
          </form>
          <form method="post" action="<?= e($ctx->url('/admin/konten/' . $k['id'] . '/abmelden')) ?>" class="inline">
            <?= $csrf->field() ?><input type="hidden" name="zurueck" value="admins"><button class="btn sm" type="submit">überall abmelden</button>
          </form>
          <form method="post" action="<?= e($ctx->url('/admin/konten/' . $k['id'] . '/loeschen')) ?>" class="inline" data-confirm="Konto <?= e($k['login']) ?> löschen?">
            <?= $csrf->field() ?><button class="btn sm danger" type="submit">löschen</button>
          </form>
        <?php else: ?><a class="btn sm" href="<?= e($ctx->url('/passwort')) ?>">eigenes Passwort</a><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <form method="post" action="<?= e($ctx->url('/admin/konten')) ?>" class="addform">
      <?= $csrf->field() ?>
      <div><label for="ak-login">Login</label><input type="text" id="ak-login" name="login" required autocapitalize="none" spellcheck="false" autocomplete="off" placeholder="z. B. koordination"></div>
      <div><label for="ak-name">Name <span class="muted small">(optional)</span></label><input type="text" id="ak-name" name="name" autocomplete="off"></div>
      <div><label for="ak-rolle">Rolle</label><select id="ak-rolle" name="rolle">
        <?php foreach (\App\Controllers\AdminKontenController::ROLLEN as $r => $l): ?><option value="<?= e($r) ?>" <?= $r === 'leser' ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
      </select></div>
      <div><label for="ak-pw">Passwort</label><input type="text" id="ak-pw" name="password" minlength="10" required autocomplete="new-password"></div>
      <div><button class="btn primary" type="submit">Anlegen</button></div>
    </form>
  </section>

  <section class="card" id="vorfuehrung">
    <h2>Vorführkonto</h2>
    <p class="muted small">Zum Zeigen, wie der Planer funktioniert (z. B. am Elternabend): ein Konto mit frei gewähltem Namen, ohne Schul-PDF.
      Es hat eine eigene Abgabefrist und ein eigenes Verhalten danach, unabhängig von der Frist oben; so lässt sich auch zeigen,
      was nach Fristende passiert. Kursangebot und Pflichtkurse kommen aus dem gewählten Jahrgang.
      Das Konto erscheint nicht in Schülerliste, Statistik und Exporten.
      „Vorführen“ öffnet den Planer direkt als dieses Konto; zurück in den Admin-Bereich geht es über Abmelden und erneutes Anmelden.</p>
    <?php if ($vorfuehrkonten): ?>
    <div class="tablewrap"><table class="cards">
      <tr><th>Login</th><th>Name</th><th>Klasse</th><th>Schüler-ID</th><th>Jahrgang</th><th>Eigene Frist</th><th>Wahl</th><th>Aktionen</th></tr>
      <?php foreach ($vorfuehrkonten as $d): ?>
      <tr>
        <td data-label="Login"><code><?= e($d['login']) ?></code><?= $d['has_password'] ? '' : ' <span class="muted small">(ohne Passwort)</span>' ?></td>
        <td data-label="Name"><?= e($d['profile']['name']) ?></td>
        <td data-label="Klasse"><?= e($d['profile']['klasse']) ?></td>
        <td data-label="Schüler-ID"><?= e($d['profile']['schuelerId'] ?? '1234567') ?></td>
        <td data-label="Jahrgang"><?= e($d['profile']['jahrgang']) ?></td>
        <td data-label="Eigene Frist">
          <?php if ($d['profile']['frist'] === ''): ?><span class="muted">keine</span>
          <?php else: $abgelaufen = strtotime($d['profile']['frist']) <= time(); ?>
            <?= e(date('d.m.Y H:i', (int) strtotime($d['profile']['frist']))) ?><?= $abgelaufen ? ' <span class="tag fehler">abgelaufen</span>' : '' ?>
            <br><span class="muted small">danach: <?= e($deadlineModes[$d['profile']['modus']] ?? '') ?></span>
          <?php endif; ?>
          <details class="nachfrist">
            <summary class="btn sm">ändern …</summary>
            <form method="post" action="<?= e($ctx->url('/admin/vorfuehrung/' . $d['id'] . '/frist')) ?>" class="inline">
              <?= $csrf->field() ?>
              <input type="datetime-local" name="frist" aria-label="Frist" value="<?= $d['profile']['frist'] !== '' ? e(date('Y-m-d\TH:i', (int) strtotime($d['profile']['frist']))) : '' ?>">
              <select name="modus" aria-label="Nach Fristende">
                <?php foreach ($deadlineModes as $k => $label): ?><option value="<?= e($k) ?>" <?= $d['profile']['modus'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
              </select>
              <button class="btn sm primary" type="submit">setzen</button>
            </form>
          </details>
        </td>
        <td data-label="Wahl"><?= $d['submitted_at'] ? '<span class="tag importiert">abgegeben</span>' : ($d['saved_at'] ? 'gespeichert' : '<span class="muted">leer</span>') ?></td>
        <td data-label="Aktionen" class="vf-actions">
          <form method="post" action="<?= e($ctx->url('/admin/vorfuehrung/' . $d['id'] . '/vorfuehren')) ?>" class="inline"
            data-confirm="Als <?= e($d['login']) ?> anmelden? Du wirst dabei aus dem Admin-Bereich abgemeldet.">
            <?= $csrf->field() ?><button class="btn sm primary" type="submit">Vorführen</button></form>
          <form method="post" action="<?= e($ctx->url('/admin/vorfuehrung/' . $d['id'] . '/zuruecksetzen')) ?>" class="inline"
            data-confirm="Wahl von <?= e($d['login']) ?> löschen und neu beginnen?">
            <?= $csrf->field() ?><button class="btn sm" type="submit">Wahl zurücksetzen</button></form>
          <form method="post" action="<?= e($ctx->url('/admin/vorfuehrung/' . $d['id'] . '/loeschen')) ?>" class="inline"
            data-confirm="Vorführkonto <?= e($d['login']) ?> löschen?">
            <?= $csrf->field() ?><button class="linkbtn danger" type="submit">löschen</button></form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
    <form method="post" action="<?= e($ctx->url('/admin/vorfuehrung')) ?>" class="addform">
      <?= $csrf->field() ?>
      <div><label for="vf-name">Name</label>
        <input type="text" id="vf-name" name="name" placeholder="z. B. Max Mustermann" maxlength="120" required autocomplete="off"></div>
      <div><label for="vf-klasse">Klasse</label>
        <input type="text" id="vf-klasse" name="klasse" value="10a" maxlength="20" autocomplete="off"></div>
      <div><label for="vf-sid">Schüler-ID</label>
        <input type="text" id="vf-sid" name="schueler_id" value="1234567" maxlength="10" inputmode="numeric" pattern="\d{0,10}" autocomplete="off"></div>
      <div><label for="vf-jahrgang">Abiturjahrgang</label>
        <select id="vf-jahrgang" name="jahrgang">
          <?php $vorwahl = \App\Services\Jahrgaenge::upcoming()[2] ?? ''; foreach ($jahrgaenge as $jg): ?>
          <option value="<?= e($jg) ?>" <?= $jg === $vorwahl ? 'selected' : '' ?>><?= e($jg) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div><label for="vf-frist">Eigene Abgabefrist <span class="muted small">(freiwillig)</span></label>
        <input type="datetime-local" id="vf-frist" name="frist"></div>
      <div><label for="vf-modus">Nach Fristende</label>
        <select id="vf-modus" name="modus">
          <?php foreach ($deadlineModes as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select></div>
      <div><label for="vf-login">Login <span class="muted small">(leer: vorfuehrung)</span></label>
        <input type="text" id="vf-login" name="login" placeholder="vorfuehrung" autocapitalize="none" spellcheck="false" autocomplete="off"></div>
      <div><label for="vf-pw">Passwort <span class="muted small">(freiwillig)</span></label>
        <input type="text" id="vf-pw" name="password" autocomplete="new-password" placeholder="nur für Anmeldung an einem anderen Gerät"></div>
      <div><button class="btn primary" type="submit">Vorführkonto anlegen</button></div>
    </form>
  </section>

  <section class="card" id="datenschutz">
    <h2>Datenschutz und Impressum</h2>
    <p class="muted small">Die <a href="<?= e($ctx->url('/datenschutz')) ?>">Datenschutzseite</a> zeigt genau den Text, den die Schule hier einträgt.
      Solange er leer ist, steht dort nur, dass die Hinweise noch fehlen. Den Text am besten von der Schulleitung oder der oder dem
      Datenschutzbeauftragten schreiben oder prüfen lassen.</p>
    <details class="ds-hilfe">
      <summary>Ausfüllhilfe: was der Planer speichert und wann er löscht</summary>
      <ul class="small">
        <li>Schülerkonto: Login (vorname.nachname), Name, Passwort nur als Hash, Zeitpunkt der letzten Anmeldung.</li>
        <li>Kurswahl-PDF vom Schulserver mit Name, Klasse, Jahrgang und Schüler-ID.</li>
        <li>Die Kurswahl selbst: Planung, letzter Speicherstand, Abgabe mit Prüfcode und Verlauf der Abgaben.</li>
        <li>Angabe, ob ein Auslandsjahr geplant ist, und in diesem Fall eine E-Mail-Adresse für Rückfragen (freiwillig vom Schüler eingetragen).</li>
        <li>Freiwilliges Feedback über den Knopf „Feedback“: Text, Art, Zeitpunkt und das Konto. Bei anonymem Feedback wird das Konto nicht angezeigt und nur bei Missbrauch mit Begründung aufgedeckt (Protokoll); die Verbindung zum Konto wird nach <?= max(30, (int) $retention['log_days']) ?> Tagen gelöscht.</li>
        <li>Sicherheit: fehlgeschlagene Anmeldeversuche mit IP-Adresse (ein Tag), Protokoll der Admin-Aktionen mit IP-Adresse.</li>
        <li>Ein technisch nötiges Sitzungs-Cookie (kurswahl_session), endet nach höchstens acht Stunden ohne Nutzung. Keine Analyse- oder Werbedienste, keine Inhalte von fremden Servern.</li>
        <li>Nur im Browser der Schüler: Planung zum Ausprobieren ohne Anmeldung, selbst hochgeladene PDF, noch nicht gespeicherte Änderungen.</li>
        <li>Löschen: Konten, PDFs und Wahlen löscht die Schule nach dem Abitur je Jahrgang. Protokolle nach <?= (int) $retention['log_days'] ?> Tagen,
          Import-Dateien nach <?= (int) $retention['import_days'] ?> Tagen, von den täglichen Sicherungen bleiben die letzten <?= (int) $retention['backup_keep'] ?>.</li>
      </ul>
    </details>
    <form method="post" action="<?= e($ctx->url('/admin/settings/datenschutz')) ?>">
      <?= $csrf->field() ?>
      <label for="ds-text">Text der Datenschutzseite</label>
      <textarea id="ds-text" name="text" rows="18" maxlength="<?= \App\Services\Datenschutz::MAX_TEXT ?>"
        placeholder="## Verantwortliche Stelle&#10;Name der Schule, Anschrift, Telefon, E-Mail&#10;&#10;## Welche Daten gespeichert werden&#10;- …"><?= e($datenschutz['text']) ?></textarea>
      <p class="muted small">Leerzeile: neuer Absatz. Zeile mit „## “ am Anfang: Überschrift. Zeilen mit „- “: Aufzählung. Web-Adressen werden zu Links.</p>
      <label for="ds-impressum">Link zum Impressum</label>
      <input type="text" id="ds-impressum" name="impressum" value="<?= e($datenschutz['impressum']) ?>" placeholder="https://…" inputmode="url">
      <p><button class="btn primary" type="submit">Speichern</button></p>
    </form>
  </section>

  <section class="card" id="termine">
    <h2>Termine</h2>
    <p class="muted small">Termine zur Kurswahl für die öffentliche Terminliste und die Präsentation (z. B. Elternabend, Beratung).
      Die <a href="#frist">Abgabefrist</a> von oben erscheint dort automatisch mit, sie muss hier nicht eingetragen werden.
      Die Uhrzeit ist freiwillig. Zum Löschen Datum oder Text leeren. Beim Speichern wird nach Datum sortiert.</p>
    <form method="post" action="<?= e($ctx->url('/admin/termine')) ?>">
      <?= $csrf->field() ?>
      <div class="tablewrap"><table class="termine-edit">
        <tr><th>Datum</th><th>Uhrzeit</th><th>Text</th></tr>
        <?php $rows = array_merge($termine ?? [], array_fill(0, 4, ['datum' => '', 'zeit' => '', 'text' => '']));
        foreach ($rows as $i => $t): ?>
        <tr>
          <td><input type="date" name="datum[]" value="<?= e($t['datum']) ?>" aria-label="Datum, Zeile <?= $i + 1 ?>"></td>
          <td><input type="time" name="zeit[]" value="<?= e($t['zeit']) ?>" aria-label="Uhrzeit, Zeile <?= $i + 1 ?>"></td>
          <td><input type="text" name="text[]" value="<?= e($t['text']) ?>" maxlength="200" aria-label="Text, Zeile <?= $i + 1 ?>"></td>
        </tr>
        <?php endforeach; ?>
      </table></div>
      <p><button class="btn primary" type="submit">Termine speichern</button>
        <span class="muted small">Weitere leere Zeilen erscheinen nach dem Speichern.</span></p>
    </form>
  </section>

  <section class="card" id="danksagung">
    <h2>Danksagung</h2>
    <p class="muted small">Unterstützer, denen die Schule danken möchte, erscheinen unten auf der <a href="<?= e($ctx->url('/')) ?>">Startseite</a>,
      den anderen öffentlichen Seiten und der Anmeldung, jeweils mit kleinem Logo, Name und kurzem Text. Ohne Einträge erscheint dort nichts.
      Logo: PNG, JPEG, GIF oder WebP bis <?= \App\Services\Danksagung::MAX_LOGO / 1024 ?> KB, am besten im Querformat mit wenig Rand.</p>
    <form method="post" action="<?= e($ctx->url('/admin/danksagung/titel')) ?>" class="dank-felder">
      <?= $csrf->field() ?>
      <div><label for="dank-titel-feld">Überschrift</label>
        <input type="text" id="dank-titel-feld" name="titel" value="<?= e($dankTitel) ?>" maxlength="80" placeholder="<?= e(\App\Services\Danksagung::TITEL_STANDARD) ?>"></div>
      <div><button class="btn" type="submit">Überschrift speichern</button></div>
    </form>
    <?php if ($dank !== []): ?>
    <div class="dank-edit">
      <?php foreach ($dank as $i => $d): $fid = 'dank-' . $d['id']; ?>
      <div class="dank-zeile">
        <div class="dank-vorschau"><?php if ($d['hat_logo']): ?><img src="<?= e($ctx->url('/danksagung/' . $d['id'] . '/logo') . '?v=' . $d['version']) ?>" alt="Logo von <?= e($d['name']) ?>"><?php else: ?>kein Logo<?php endif; ?></div>
        <div>
          <form method="post" action="<?= e($ctx->url('/admin/danksagung/' . $d['id'])) ?>" enctype="multipart/form-data" class="dank-felder">
            <?= $csrf->field() ?>
            <div><label for="<?= $fid ?>-name">Name</label>
              <input type="text" id="<?= $fid ?>-name" name="name" value="<?= e($d['name']) ?>" maxlength="<?= \App\Services\Danksagung::MAX_NAME ?>" required></div>
            <div><label for="<?= $fid ?>-link">Link <span class="muted small">(freiwillig)</span></label>
              <input type="url" id="<?= $fid ?>-link" name="link" value="<?= e($d['link']) ?>" maxlength="500" placeholder="https://…"></div>
            <div class="breit"><label for="<?= $fid ?>-text">Kurzer Text <span class="muted small">(freiwillig)</span></label>
              <input type="text" id="<?= $fid ?>-text" name="text" value="<?= e($d['text']) ?>" maxlength="<?= \App\Services\Danksagung::MAX_TEXT ?>"></div>
            <div><label for="<?= $fid ?>-logo"><?= $d['hat_logo'] ? 'Logo ersetzen' : 'Logo' ?></label>
              <input type="file" id="<?= $fid ?>-logo" name="logo" accept="image/png,image/jpeg,image/gif,image/webp"></div>
            <div><?php if ($d['hat_logo']): ?><label class="check"><input type="checkbox" name="logo_entfernen" value="1"> Logo entfernen</label><?php endif; ?>
              <button class="btn primary sm" type="submit">Speichern</button></div>
          </form>
          <div class="dank-aktionen">
            <?php foreach (['hoch' => ['nach oben', $i > 0], 'runter' => ['nach unten', $i < count($dank) - 1]] as $r => [$label, $geht]): if (!$geht) { continue; } ?>
            <form method="post" action="<?= e($ctx->url('/admin/danksagung/' . $d['id'] . '/verschieben')) ?>">
              <?= $csrf->field() ?><input type="hidden" name="richtung" value="<?= $r ?>"><button class="btn sm" type="submit"><?= $label ?></button>
            </form>
            <?php endforeach; ?>
            <form method="post" action="<?= e($ctx->url('/admin/danksagung/' . $d['id'] . '/loeschen')) ?>" data-confirm="„<?= e($d['name']) ?>“ aus der Danksagung entfernen?">
              <?= $csrf->field() ?><button class="btn sm danger" type="submit">entfernen</button>
            </form>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <h3>Neuer Eintrag</h3>
    <form method="post" action="<?= e($ctx->url('/admin/danksagung')) ?>" enctype="multipart/form-data" class="dank-felder">
      <?= $csrf->field() ?>
      <div><label for="dank-neu-name">Name</label>
        <input type="text" id="dank-neu-name" name="name" maxlength="<?= \App\Services\Danksagung::MAX_NAME ?>" required placeholder="z. B. Förderverein"></div>
      <div><label for="dank-neu-link">Link <span class="muted small">(freiwillig)</span></label>
        <input type="url" id="dank-neu-link" name="link" maxlength="500" placeholder="https://…"></div>
      <div class="breit"><label for="dank-neu-text">Kurzer Text <span class="muted small">(freiwillig)</span></label>
        <input type="text" id="dank-neu-text" name="text" maxlength="<?= \App\Services\Danksagung::MAX_TEXT ?>" placeholder="z. B. für die Unterstützung bei der Entwicklung"></div>
      <div><label for="dank-neu-logo">Logo <span class="muted small">(freiwillig)</span></label>
        <input type="file" id="dank-neu-logo" name="logo" accept="image/png,image/jpeg,image/gif,image/webp"></div>
      <div><button class="btn primary" type="submit">Hinzufügen</button></div>
    </form>
  </section>

</main>
