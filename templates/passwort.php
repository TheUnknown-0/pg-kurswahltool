<?php /** @var ?string $error @var int $minLength @var string $back @var ?string $nav @var list<array> $flashes
 * @var bool $forced @var bool $startpasswort @var ?int $resttage @var int $maxTage */ ?>
<main class="wrap">
  <div class="card hero login">
    <span class="eyebrow">Konto</span>
    <h2 style="margin-top:8px"><?= $forced ? 'Neues Passwort wählen' : 'Passwort ändern' ?></h2>
    <?php foreach ($flashes as $f): ?><p class="msg <?= e($f['type']) ?>"><?= e($f['message']) ?></p><?php endforeach; ?>
    <?php if ($forced): ?><p class="msg warn"><?= $startpasswort
        ? 'Für dieses Konto ist ein neues Passwort fällig. Bitte wähle jetzt ein eigenes, danach geht es weiter. Das bisherige gilt dann nicht mehr, auch nicht das Startpasswort vom Server.'
        : 'Dein Passwort ist älter als ' . $maxTage . ' Tage. Bitte wähle jetzt ein neues, danach geht es weiter.' ?></p><?php endif; ?>
    <?php if ($error): ?><p class="msg error"><?= e($error) ?></p><?php endif; ?>
    <?php /* class="keep": Lesekonten dürfen sonst keine Formulare absenden, ihr eigenes Passwort aber schon */ ?>
    <form method="post" action="<?= e($ctx->url('/passwort')) ?>" class="keep">
      <?= $csrf->field() ?>
      <input type="text" name="username" value="<?= e($auth->user()['login']) ?>" autocomplete="username" hidden>
      <label for="current">Bisheriges Passwort</label>
      <input type="password" id="current" name="current" autocomplete="current-password" required autofocus>
      <label for="new">Neues Passwort <span class="muted small">(mindestens <?= $minLength ?> Zeichen, nicht dein Name oder Login)</span></label>
      <input type="password" id="new" name="new" autocomplete="new-password" minlength="<?= $minLength ?>" required>
      <label for="confirm">Neues Passwort wiederholen</label>
      <input type="password" id="confirm" name="confirm" autocomplete="new-password" minlength="<?= $minLength ?>" required>
      <button class="btn primary" type="submit">Passwort speichern</button>
    </form>
    <p class="muted small" style="margin-top:12px">Tipp: Drei zufällige Wörter sind leicht zu merken und schwer zu erraten.
      Nach dem Ändern bist du auf allen anderen Geräten abgemeldet.</p>
    <?php if ($forced): ?>
    <form method="post" action="<?= e($ctx->url('/logout')) ?>" class="inline keep" style="margin-top:12px"><?= $csrf->field() ?><button class="btn sm" type="submit">Abmelden</button></form>
    <?php else: ?>
    <?php if ($resttage !== null): ?><p class="muted small">Passwörter für den Admin-Bereich gelten <?= $maxTage ?> Tage.
      Deines gilt noch <?= $resttage === 1 ? 'einen Tag' : $resttage . ' Tage' ?>, danach verlangt die nächste Anmeldung ein neues.</p><?php endif; ?>
    <form method="post" action="<?= e($ctx->url('/sitzungen/beenden')) ?>" class="inline keep" style="margin-top:8px">
      <?= $csrf->field() ?>
      <button class="btn sm" type="submit">Auf allen anderen Geräten abmelden</button>
    </form>
    <p class="small" style="margin-top:16px"><a href="<?= e($ctx->url($back)) ?>">Zurück</a></p>
    <?php endif; ?>
  </div>
</main>
