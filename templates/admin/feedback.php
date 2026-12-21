<?php /** @var list<array<string, mixed>> $rows @var string $filter @var bool $darfStatus @var bool $darfAlles */
use App\Services\Feedback; ?>
<main class="wrap">
  <?= $view->renderPartial('admin/_nav', ['nav' => 'feedback', 'flashes' => $flashes]) ?>

  <section class="card" id="feedback">
    <h2>Feedback</h2>
    <p class="muted small">Feedback, das angemeldete Schüler (und Admin-Konten) über den Knopf „Feedback“ geschickt haben.
      Bei <b>anonymem</b> Feedback ist das Konto gespeichert, wird aber nicht angezeigt. Nur bei Missbrauch (Beleidigung, Drohung, Spam)
      kann ein Konto mit Vollzugriff den Absender mit Begründung aufdecken; das steht im Protokoll und ist für alle Admins sichtbar.
      Konten „nur Feedback“ (unter Einstellungen) sehen nur diese Liste und können Feedback als erledigt markieren.
      Nach der Löschfrist für Protokolle wird die Verbindung zum Konto gelöscht. Neues Feedback gilt nach dem Öffnen dieser Seite als gelesen.
      <a href="<?= e($ctx->url('/feedback')) ?>">Selbst Feedback geben</a></p>
    <div class="filters">
      <?php foreach (['offen' => 'Offen', 'erledigt' => 'Erledigt', 'alle' => 'Alle'] as $k => $label): ?>
        <a class="btn sm<?= $filter === $k ? ' primary' : '' ?>" href="<?= e($ctx->url('/admin/feedback?zeige=' . $k)) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if ($rows === []): ?>
      <p class="muted">Hier ist gerade nichts.</p>
    <?php else: ?>
    <ul class="fb-liste">
      <?php foreach ($rows as $r): $anonym = (int) $r['anonym'] === 1; $offen = $anonym && $r['aufgedeckt_at'] === null; ?>
      <li id="fb-<?= (int) $r['id'] ?>" class="fb-<?= e($r['status']) ?>">
        <div class="fb-kopf">
          <span class="tag fb-<?= e($r['status']) ?>"><?= e(Feedback::STATUS[$r['status']] ?? $r['status']) ?></span>
          <b><?= e(Feedback::ARTEN[$r['art']] ?? $r['art']) ?></b>
          <span class="muted small"><?= e(date('d.m.Y, H:i', (int) strtotime($r['created_at']))) ?></span>
          <span class="small fb-von">
            <?php if ($offen): ?>anonym
            <?php elseif (!$r['hat_konto']): ?><?= $anonym ? 'anonym' : 'Konto gelöscht' ?>
            <?php else: ?><?= e($r['name'] !== '' && $r['name'] !== null ? $r['name'] : $r['login']) ?> <span class="muted">(<?= e($r['login']) ?>)</span>
              <?php if ($anonym): ?><span class="tag fb-aufgedeckt" title="<?= e('Grund: ' . $r['aufgedeckt_grund']) ?>">aufgedeckt von <?= e($r['aufgedeckt_von']) ?>, <?= e(date('d.m.Y', (int) strtotime($r['aufgedeckt_at']))) ?></span><?php endif; ?>
            <?php endif; ?>
          </span>
        </div>
        <div class="fb-text"><?= nl2br(e($r['text'])) ?></div>
        <div class="fb-aktionen">
          <?php if ($darfStatus): ?>
          <form method="post" action="<?= e($ctx->url('/admin/feedback/' . $r['id'] . '/status')) ?>" class="inline keep">
            <?= $csrf->field() ?><input type="hidden" name="status" value="<?= $r['status'] === 'erledigt' ? 'gelesen' : 'erledigt' ?>">
            <button class="btn sm" type="submit"><?= $r['status'] === 'erledigt' ? 'wieder öffnen' : 'erledigt' ?></button>
          </form>
          <?php endif; ?>
          <?php if ($darfAlles): ?>
          <form method="post" action="<?= e($ctx->url('/admin/feedback/' . $r['id'] . '/loeschen')) ?>" class="inline" data-confirm="Dieses Feedback löschen?">
            <?= $csrf->field() ?><button class="btn sm danger" type="submit">löschen</button>
          </form>
          <?php if ($offen && $r['hat_konto']): ?>
          <details class="fb-aufdecken" data-schreiben>
            <summary class="small">Absender aufdecken (nur bei Missbrauch)</summary>
            <form method="post" action="<?= e($ctx->url('/admin/feedback/' . $r['id'] . '/aufdecken')) ?>">
              <?= $csrf->field() ?>
              <label for="grund-<?= (int) $r['id'] ?>">Grund <span class="muted small">(steht im Protokoll)</span></label>
              <input type="text" id="grund-<?= (int) $r['id'] ?>" name="grund" maxlength="300" minlength="5" required placeholder="z. B. Beleidigung einer Lehrkraft">
              <button class="btn sm" type="submit">Absender anzeigen</button>
            </form>
          </details>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</main>
