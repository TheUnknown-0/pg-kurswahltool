<?php /** @var string $nav @var list<array{type: string, message: string}> $flashes */
$items = ['uebersicht' => ['/admin', 'Übersicht'], 'jahrgaenge' => ['/admin/jahrgaenge', 'Jahrgänge'], 'statistik' => ['/admin/statistik', 'Statistik'],
    'einstellungen' => ['/admin/einstellungen', 'Einstellungen'], 'praesentation' => ['/admin/praesentation', 'Präsentation'],
    'feedback' => ['/admin/feedback', 'Feedback'], 'protokoll' => ['/admin/protokoll', 'Protokoll']];
// Feedbackkonten sehen nur ihren Reiter
if (($auth->user()['role'] ?? null) === 'feedback') {
    $items = ['feedback' => $items['feedback']];
}
$fbNeu = (new \App\Services\Feedback($ctx->db))->anzahlNeu(); ?>
<nav class="card adminnav">
  <div class="tabs">
    <?php foreach ($items as $k => [$href, $label]): ?>
      <a class="tab <?= $nav === $k ? 'on' : '' ?>" href="<?= e($ctx->url($href)) ?>"><?= e($label) ?><?php if ($k === 'feedback' && $fbNeu > 0 && $nav !== 'feedback'): ?> <span class="badge" title="neues Feedback"><?= $fbNeu ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </div>
  <form method="post" action="<?= e($ctx->url('/logout')) ?>" class="inline keep">
    <?= $csrf->field() ?>
    <span class="muted small"><?= e($auth->user()['login']) ?><?= match ($auth->user()['role']) { 'leser' => ' (nur lesen)', 'feedback' => ' (nur Feedback)', default => '' } ?></span>
    <a class="btn sm" href="<?= e($ctx->url('/passwort')) ?>">Passwort ändern</a>
    <button class="btn sm" type="submit">Abmelden</button>
  </form>
</nav>
<?php $update = $auth->isAdmin() ? (new \App\Services\UpdateCheck($ctx->db, $ctx->config['update']))->status() : ['available' => false];
if ($update['available']): ?>
  <p class="msg warn update-note">
    Update verfügbar: Version <?= e($update['latest']) ?> (installiert <?= e($update['current']) ?>).
    <button type="button" class="linkbtn" data-dialog="changelog">Was ist neu?</button>
  </p>
<?php endif; ?>
<?php foreach ($flashes ?? [] as $f): ?>
  <p class="msg flash <?= e($f['type']) ?>"><?= e($f['message']) ?></p>
<?php endforeach; ?>
