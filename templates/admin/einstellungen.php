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
    <p class="muted small">Eigene Passwörter: Schüler mindestens 8 Zeichen, Admin- und Lesekonten mindestens 12; nicht der eigene Name oder Login
      und keine sehr häufigen Passwörter. Nach <?= $idleMinutes > 0 ? '<b>' . $idleMinutes . ' Minuten</b> ohne Aktivität' : 'Inaktivität <b>nie</b>' ?>
      wird abgemeldet (Umgebungsvariable <code>SESSION_IDLE_MINUTES</code>). Wer sein Passwort ändert oder von der Schule ein neues bekommt,
      ist auf allen anderen Geräten abgemeldet.</p>
    <form method="post" action="<?= e($ctx->url('/admin/settings/sicherheit')) ?>" class="narrow">
      <?= $csrf->field() ?>
      <label class="check"><input type="checkbox" name="wechsel" value="1" <?= $wechselPflicht ? 'checked' : '' ?>>
        Schüler müssen ein von der Schule vergebenes Passwort beim ersten Anmelden ändern</label>
      <p class="muted small">Gilt für Passwörter, die ab jetzt vergeben werden (Import, Anlegen, „Passwort setzen“). Admin- und Lesekonten müssen ihr Startpasswort immer ändern.</p>
      <p><button class="btn primary" type="submit">Speichern</button></p>
    </form>
  </section>

  <section class="card" id="admins">
    <h2>Konten für den Admin-Bereich</h2>
    <p class="muted small"><b>Vollzugriff</b> darf alles. <b>Nur lesen</b> sieht Übersicht, Wahlen, Statistik und Protokoll und darf exportieren,
      aber nichts ändern, z. B. für Koordination oder Klassenleitungen. Alle Aktionen stehen im Protokoll mit dem jeweiligen Login.</p>
    <div class="tablewrap"><table class="cards">
      <tr><th>Login</th><th>Name</th><th>Rolle</th><th>Letzte Anmeldung</th><th>Aktionen</th></tr>
      <?php foreach ($adminKonten as $k): ?>
      <tr>
        <td data-label="Login"><code><?= e($k['login']) ?></code><?= (int) $k['id'] === (int) $auth->user()['id'] ? ' <span class="muted small">(du)</span>' : '' ?></td>
        <td data-label="Name"><?= e($k['display_name']) ?></td>
        <td data-label="Rolle"><?= e(\App\Controllers\AdminKontenController::ROLLEN[$k['role']] ?? $k['role']) ?><?= (int) $k['must_change_pw'] ? ' <span class="tag aktualisiert">Startpasswort</span>' : '' ?></td>
        <td data-label="Letzte Anmeldung"><?= $k['last_login_at'] ? e(date('d.m.Y H:i', (int) strtotime($k['last_login_at']))) : '–' ?></td>
        <td data-label="Aktionen"><?php if ((int) $k['id'] !== (int) $auth->user()['id']): ?>
          <form method="post" action="<?= e($ctx->url('/admin/konten/' . $k['id'] . '/passwort')) ?>" class="inline">
            <?= $csrf->field() ?><input type="password" name="password" placeholder="neues Startpasswort" minlength="10" required autocomplete="new-password">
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
      <div><label for="ak-pw">Startpasswort</label><input type="text" id="ak-pw" name="password" minlength="10" required autocomplete="new-password"></div>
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
      <tr><th>Login</th><th>Name</th><th>Klasse</th><th>Jahrgang</th><th>Eigene Frist</th><th>Wahl</th><th>Aktionen</th></tr>
      <?php foreach ($vorfuehrkonten as $d): ?>
      <tr>
        <td data-label="Login"><code><?= e($d['login']) ?></code><?= $d['has_password'] ? '' : ' <span class="muted small">(ohne Passwort)</span>' ?></td>
        <td data-label="Name"><?= e($d['profile']['name']) ?></td>
        <td data-label="Klasse"><?= e($d['profile']['klasse']) ?></td>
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
    <p class="muted small">Die <a href="<?= e($ctx->url('/datenschutz')) ?>">Datenschutzseite</a> beschreibt, was der Planer speichert und wann es gelöscht wird.
      Ergänze hier die verantwortliche Stelle mit Kontakt (Schule, Schulleitung, Datenschutzbeauftragte) und den Link zum Impressum der Schulwebseite.
      Den Text am besten von der Schulleitung oder der oder dem Datenschutzbeauftragten prüfen lassen.</p>
    <form method="post" action="<?= e($ctx->url('/admin/settings/datenschutz')) ?>" class="narrow">
      <?= $csrf->field() ?>
      <label for="ds-verantwortlich">Verantwortliche Stelle und Kontakt</label>
      <textarea id="ds-verantwortlich" name="verantwortlich" rows="6" maxlength="3000"
        placeholder="Name der Schule&#10;Anschrift&#10;Telefon, E-Mail&#10;&#10;Datenschutzbeauftragte/r: Name, E-Mail"><?= e($datenschutz['verantwortlich']) ?></textarea>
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

</main>
