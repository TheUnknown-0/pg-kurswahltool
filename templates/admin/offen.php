<?php /** @var list<array> $rows @var array $in @var string $desc @var list<string> $klassen */
$status = static fn (array $r): string => $r['saved'] === null ? 'keine Wahl gespeichert'
    : ((int) $r['errors'] > 0 ? 'gespeichert, ' . (int) $r['errors'] . ' Fehler offen' : 'gespeichert, nicht abgegeben');
$text = '';
foreach ($rows as $r) {
    $text .= ($r['klasse'] ? $r['klasse'] . ': ' : '') . $r['name'] . ' (' . $r['login'] . ') - ' . $status($r) . "\n";
} ?>
<main class="wrap offen">
  <div class="no-print"><?= $view->renderPartial('admin/_nav', ['nav' => 'uebersicht', 'flashes' => []]) ?></div>
  <section class="card">
    <h2>Noch nicht abgegeben: <?= e($desc === 'alle' ? 'alle Klassen' : $desc) ?></h2>
    <p class="muted small">Stand <?= e(date('d.m.Y H:i')) ?> Uhr, <?= count($rows) ?> Schüler.</p>
    <form method="get" action="<?= e($ctx->url('/admin/offen')) ?>" class="filters no-print">
      <select name="klasse" aria-label="Klasse">
        <option value="">alle Klassen</option>
        <?php foreach ($klassen as $k): ?><option value="<?= e($k) ?>" <?= ($in['klasse'] ?? '') === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
        <option value="-" <?= ($in['klasse'] ?? '') === '-' ? 'selected' : '' ?>>ohne Klasse</option>
      </select>
      <?php if (isset($in['jg'])): ?><input type="hidden" name="jg" value="<?= e($in['jg']) ?>"><?php endif; ?>
      <button class="btn sm" type="submit">Anzeigen</button>
      <button class="btn sm" type="button" data-print>Drucken</button>
      <a class="btn sm" href="<?= e($ctx->url('/admin')) ?>">Zurück zur Übersicht</a>
    </form>
    <div class="tablewrap"><table class="cards">
      <tr><th>Klasse</th><th>Name</th><th>Login</th><th>Stand</th></tr>
      <?php foreach ($rows as $r): ?>
      <tr><td data-label="Klasse"><?= e($r['klasse'] ?? '') ?></td><td data-label="Name"><?= e($r['name']) ?></td>
        <td data-label="Login"><code><?= e($r['login']) ?></code></td><td data-label="Stand"><?= e($status($r)) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="4" class="muted">Alle haben abgegeben.</td></tr><?php endif; ?>
    </table></div>
    <?php if ($rows): ?>
    <details class="no-print" style="margin-top:12px"><summary>Als Text zum Kopieren (z. B. für eine Nachricht an die Klassenleitung)</summary>
      <textarea readonly rows="<?= min(20, count($rows) + 1) ?>" style="width:100%;margin-top:8px" data-select-all><?= e($text) ?></textarea>
    </details>
    <?php endif; ?>
  </section>
</main>
