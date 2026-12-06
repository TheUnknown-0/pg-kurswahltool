<?php /** @var ?string $error @var int $minLength @var string $back @var ?string $nav @var bool $forced @var list<array> $flashes */ ?>
<main class="wrap">
  <div class="card hero login">
    <span class="eyebrow">Konto</span>
    <h2 style="margin-top:8px"><?= $forced ? 'Eigenes Passwort wählen' : 'Passwort ändern' ?></h2>
    <?php foreach ($flashes as $f): ?><p class="msg <?= e($f['type']) ?>"><?= e($f['message']) ?></p><?php endforeach; ?>
    <?php if ($forced): ?><p class="msg warn">Dein Passwort wurde von der Schule vergeben. Bitte wähle jetzt ein eigenes, danach geht es weiter.</p><?php endif; ?>
    <?php if ($error): ?><p class="msg error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="<?= e($ctx->url('/passwort')) ?>">
      <?= $csrf->field() ?>
      <input type="text" name="username" value="<?= e($auth->user()['login']) ?>" autocomplete="username" hidden>
      <label for="current"><?= $forced ? 'Passwort von der Schule' : 'Bisheriges Passwort' ?></label>
      <input type="password" id="current" name="current" autocomplete="current-password" required autofocus>
      <label for="new">Neues Passwort <span class="muted small">(mindestens <?= $minLength ?> Zeichen, nicht dein Name oder Login)</span></label>
      <input type="password" id="new" name="new" autocomplete="new-password" minlength="<?= $minLength ?>" required>
      <label for="confirm">Neues Passwort wiederholen</label>
      <input type="password" id="confirm" name="confirm" autocomplete="new-password" minlength="<?= $minLength ?>" required>
      <button class="btn primary" type="submit">Passwort speichern</button>
    </form>
    <p class="muted small" style="margin-top:12px">Tipp: Drei zufällige Wörter sind leicht zu merken und schwer zu erraten.
      Nach dem Ändern bist du auf allen anderen Geräten abgemeldet.</p>
    <?php if (!$forced): ?>
    <form method="post" action="<?= e($ctx->url('/sitzungen/beenden')) ?>" class="inline keep" style="margin-top:8px">
      <?= $csrf->field() ?>
      <button class="btn sm" type="submit">Auf allen anderen Geräten abmelden</button>
    </form>
    <p class="small" style="margin-top:16px"><a href="<?= e($ctx->url($back)) ?>">Zurück</a></p>
    <?php else: ?>
    <form method="post" action="<?= e($ctx->url('/logout')) ?>" class="inline keep" style="margin-top:12px"><?= $csrf->field() ?><button class="btn sm" type="submit">Abmelden</button></form>
    <?php endif; ?>
  </div>
</main>
