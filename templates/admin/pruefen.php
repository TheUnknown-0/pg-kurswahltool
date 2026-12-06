<?php /** @var int $count */ ?>
<main class="wrap">
  <?= $view->renderPartial('admin/_nav', ['nav' => 'uebersicht', 'flashes' => []]) ?>
  <section class="card" id="pruefen" data-csrf="<?= e($csrf->token()) ?>" data-base="<?= e($ctx->url('/')) ?>">
    <h2>Alle Wahlen neu prüfen</h2>
    <p>Die Prüfung einer Wahl (Fehler, Hinweise, Kurse je Halbjahr) rechnet der Planer, wenn der Schüler speichert.
      Ändern sich danach Pflichtkurse, Kursangebot oder die Regeln selbst (nach einem Update), stimmt die Anzeige in der
      Übersicht nicht mehr. Hier wird jede gespeicherte Wahl mit dem aktuellen Stand neu geprüft.</p>
    <p class="muted small">Die Wahlen selbst bleiben unverändert, auch Abgaben und Speicherzeitpunkte. Die Prüfung läuft in diesem
      Browserfenster; lass es offen, bis sie fertig ist. Bei <?= $count ?> Wahlen dauert das etwa <?= max(1, (int) ceil($count / 120)) ?> Minute(n).</p>
    <p class="actions"><button type="button" class="btn primary" id="pruefen-start" <?= $count === 0 ? 'disabled' : '' ?>>Prüfung starten (<?= $count ?> Wahlen)</button>
      <a class="btn" href="<?= e($ctx->url('/admin')) ?>">Zurück zur Übersicht</a></p>
    <progress id="pruefen-fortschritt" max="1" value="0" hidden></progress>
    <p id="pruefen-status" aria-live="polite"></p>
    <div class="tablewrap" id="pruefen-ergebnis" hidden><table class="cards">
      <thead><tr><th>Login</th><th>vorher</th><th>jetzt</th><th></th></tr></thead><tbody></tbody>
    </table></div>
    <div id="pruefen-rahmen" aria-hidden="true"></div>
  </section>
</main>
<script src="<?= e($ctx->url('/assets/pruefen.js')) ?>"></script>
