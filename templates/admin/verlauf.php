<?php /** @var array $student @var ?string $name @var ?array $sel @var list<array> $rows */
$E = \App\Services\Verlauf::EVENTS;
$fmt = static fn (?string $d): string => $d ? date('d.m.Y H:i', (int) strtotime($d)) : '–'; ?>
<main class="wrap">
  <?= $view->renderPartial('admin/_nav', ['nav' => 'uebersicht', 'flashes' => []]) ?>
  <section class="card">
    <h2>Verlauf der Wahl von <?= e($name ?: $student['display_name'] ?: $student['login']) ?> <span class="muted small">(<?= e($student['login']) ?>)</span></h2>
    <p class="muted small">
      <?php if ($sel === null): ?>Noch keine Wahl gespeichert.
      <?php else: ?>Zuletzt gespeichert <?= e($fmt($sel['updated_at'])) ?> (Stand <?= (int) $sel['version'] ?>)<?= $sel['submitted_at'] ? ', abgegeben ' . e($fmt($sel['submitted_at'])) : ', nicht abgegeben' ?>.<?php endif; ?>
      Das laufende Speichern des Schülers steht hier nicht, nur Abgaben, Freischaltungen und Änderungen durch die Schule.
    </p>
    <p class="actions">
      <?php if ($sel !== null): ?><a class="btn sm" href="<?= e($ctx->url('/admin/students/' . $student['id'])) ?>">Wahl ansehen</a><?php endif; ?>
      <a class="btn sm schreiben" href="<?= e($ctx->url('/admin/students/' . $student['id'] . '/bearbeiten')) ?>">Wahl bearbeiten</a>
      <a class="btn sm" href="<?= e($ctx->url('/admin')) ?>">Zurück zur Übersicht</a>
    </p>
    <div class="tablewrap"><table class="cards">
      <tr><th>Zeit</th><th>Ereignis</th><th>durch</th><th>Prüfcode</th><th>Ergebnis</th><th>Prüfungsfächer</th><th></th></tr>
      <?php foreach ($rows as $r):
        $sum = $r['summary'] ? (json_decode((string) $r['summary'], true) ?: []) : [];
        $roles = array_filter(is_array($sum['roles'] ?? null) ? $sum['roles'] : [], 'is_string'); ?>
      <tr>
        <td data-label="Zeit"><?= e($fmt($r['created_at'])) ?></td>
        <td data-label="Ereignis"><span class="tag <?= $r['event'] === 'abgabe' ? 'importiert' : ($r['event'] === 'admin' ? 'aktualisiert' : 'doppelt') ?>"><?= e($E[$r['event']] ?? $r['event']) ?></span>
          <?php if ($r['details'] !== ''): ?><br><span class="muted small"><?= e($r['details']) ?></span><?php endif; ?></td>
        <td data-label="durch"><?= e($r['actor']) ?></td>
        <td data-label="Prüfcode"><?= $r['code'] ? '<code>' . e($r['code']) . '</code>' : '' ?></td>
        <td data-label="Ergebnis"><?php if ($sum): ?><?= (int) ($sum['errors'] ?? 0) > 0 ? '<span class="tag fehler">' . (int) $sum['errors'] . ' Fehler</span>' : '<span class="tag importiert">zulässig</span>' ?>
          <span class="muted small"><?= e((string) ($sum['total'] ?? '')) ?> Kurse</span><?php endif; ?></td>
        <td data-label="Prüfungsfächer" class="small"><?= e(implode(', ', array_filter($roles))) ?></td>
        <td><?php if ($r['event'] === 'abgabe'): ?><a class="btn sm" href="<?= e($ctx->url('/admin/students/' . $student['id'] . '/bestaetigung?eintrag=' . $r['id'])) ?>">Bestätigung (PDF)</a><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="muted">Noch keine Einträge.</td></tr><?php endif; ?>
    </table></div>
  </section>
</main>
