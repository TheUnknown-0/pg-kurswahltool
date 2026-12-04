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
