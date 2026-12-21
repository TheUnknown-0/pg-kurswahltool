<?php /** @var ?string $error @var array{art: string, text: string, anonym: bool} $eingabe @var list<array> $eigene
 * @var string $zurueck @var int $retentionDays @var list<array> $flashes */
use App\Services\Feedback; ?>
<main class="wrap">
  <div class="card hero login feedback">
    <span class="eyebrow">Feedback</span>
    <h2 style="margin-top:8px">Was können wir besser machen?</h2>
    <?php foreach ($flashes as $f): ?><p class="msg <?= e($f['type']) ?>"><?= e($f['message']) ?></p><?php endforeach; ?>
    <?php if ($error): ?><p class="msg error"><?= e($error) ?></p><?php endif; ?>
    <p class="muted small">Ideen, Fehler, Lob: Alles hilft uns, den Kurswahl-Planer zu verbessern. Für Fragen zu deiner eigenen Kurswahl
      wende dich bitte direkt an den Pädagogischen Koordinator.</p>
    <form method="post" action="<?= e($ctx->url('/feedback')) ?>" class="keep">
      <?= $csrf->field() ?>
      <label for="fb-art">Worum geht es?</label>
      <select id="fb-art" name="art" required>
        <option value="">Bitte wählen</option>
        <?php foreach (Feedback::ARTEN as $k => $label): ?><option value="<?= e($k) ?>" <?= $eingabe['art'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
      <label for="fb-text">Dein Feedback</label>
      <textarea id="fb-text" name="text" rows="7" maxlength="<?= Feedback::MAX_TEXT ?>" required minlength="3"><?= e($eingabe['text']) ?></textarea>
      <fieldset class="fb-wie">
        <legend>Absender</legend>
        <label class="check"><input type="radio" name="anonym" value="0" <?= $eingabe['anonym'] ? '' : 'checked' ?>>
          <span><b>Mit meinem Namen</b><br><span class="muted small">Wer das Feedback an der Schule bearbeitet, sieht, von wem es kommt, und kann nachfragen.</span></span></label>
        <label class="check"><input type="radio" name="anonym" value="1" <?= $eingabe['anonym'] ? 'checked' : '' ?>>
          <span><b>Anonym</b><br><span class="muted small">Wer das Feedback bearbeitet, sieht deinen Namen nicht.</span></span></label>
      </fieldset>
      <div class="msg warn small fb-anonym-info">
        <b>So anonym ist „anonym“:</b> Auch bei anonymem Feedback speichert der Planer, von welchem Konto es kommt, damit Missbrauch
        (z. B. Beleidigungen oder Drohungen) verfolgt werden kann. Angezeigt wird der Name niemandem. Nur bei Missbrauch kann ein Admin
        den Absender aufdecken; dafür muss er einen Grund angeben, und das steht im Protokoll. Nach <?= $retentionDays ?> Tagen wird die
        Verbindung zu deinem Konto gelöscht, danach ist das Feedback ganz anonym.
      </div>
      <button class="btn primary" type="submit">Feedback senden</button>
    </form>
    <p style="margin-top:14px"><a href="<?= e($ctx->url($zurueck)) ?>">← Zurück</a></p>
    <?php if ($eigene !== []): ?>
    <h3 style="margin-top:22px">Dein bisheriges Feedback</h3>
    <ul class="fb-eigene">
      <?php foreach ($eigene as $r): ?>
      <li>
        <div class="muted small"><?= e(date('d.m.Y, H:i', (int) strtotime($r['created_at']))) ?> · <?= e(Feedback::ARTEN[$r['art']] ?? $r['art']) ?>
          · <?= (int) $r['anonym'] === 1 ? 'anonym' : 'mit Namen' ?> · <span class="tag fb-<?= e($r['status']) ?>"><?= e(Feedback::STATUS[$r['status']] ?? $r['status']) ?></span></div>
        <div class="fb-text"><?= nl2br(e($r['text'])) ?></div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</main>
