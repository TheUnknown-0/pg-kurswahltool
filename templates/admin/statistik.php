<?php
/** @var list<string> $jahrgaenge @var string $jg @var bool $nurAbgegeben @var array $stat @var int $ohnePdf @var int $min @var int $mq */
$q = static fn (string $j, bool $nur): string => '/admin/statistik?jg=' . rawurlencode($j) . ($nur ? '&nur=abgegeben' : '');
$max = static fn (array $rows): int => max(1, ...array_values(array_map(static fn ($v): int => is_array($v) ? max($v) : (int) $v, $rows ?: [1])));
$semTable = static function (string $title, array $rows) use ($max, $min): string {
    if ($rows === []) {
        return '';
    }
    $m = $max($rows);
    $h = '<h3>' . e($title) . '</h3><div class="tablewrap"><table><tr><th>Kurs</th><th class="num">Q1</th><th class="num">Q2</th><th class="num">Q3</th><th class="num">Q4</th><th style="width:28%"></th></tr>';
    foreach ($rows as $name => $n) {
        $h .= '<tr><td>' . e($name) . '</td>';
        foreach ($n as $v) {
            // Unter der Mindestgröße: Kurs käme so vermutlich nicht zustande
            $h .= $min > 0 && $v > 0 && $v < $min
                ? '<td class="num"><span class="tag fehler" title="unter der Mindestgröße von ' . $min . '">' . $v . '</span></td>'
                : '<td class="num">' . ($v ?: '<span class="muted">–</span>') . '</td>';
        }
        $h .= '<td><span class="bar"><i style="width:' . round(100 * max($n) / $m) . '%"></i></span></td></tr>';
    }

    return $h . '</table></div>';
};
$countTable = static function (string $title, array $rows) use ($max): string {
    if ($rows === []) {
        return '';
    }
    $m = $max($rows);
    $h = '<h3>' . e($title) . '</h3><table>';
    foreach ($rows as $name => $n) {
        $h .= '<tr><td>' . e($name) . '</td><td class="num">' . $n . '</td><td style="width:40%"><span class="bar"><i style="width:' . round(100 * $n / $m) . '%"></i></span></td></tr>';
    }

    return $h . '</table>';
};
?>
<main class="wrap">
  <?= $view->renderPartial('admin/_nav', ['nav' => 'statistik', 'flashes' => $flashes]) ?>

  <section class="card">
    <h2>Statistik</h2>
    <p class="muted small">Grundlage sind die gespeicherten Wahlen (Stand beim letzten Speichern), zugeordnet über den Jahrgang der Schul-PDF.
      Zählt je Halbjahr, wie viele Schüler einen Kurs belegt haben – auch Wahlen, die laut Planer noch Fehler haben.</p>
    <nav class="tabs">
      <?php foreach ($jahrgaenge as $j): ?>
        <a class="tab <?= $jg === $j ? 'on' : '' ?>" href="<?= e($ctx->url($q($j, $nurAbgegeben))) ?>"><?= e($j) ?></a>
      <?php endforeach; ?>
      <?php if ($ohnePdf > 0): ?>
        <a class="tab <?= $jg === '' ? 'on' : '' ?>" href="<?= e($ctx->url($q('', $nurAbgegeben))) ?>">ohne Schul-PDF</a>
      <?php endif; ?>
    </nav>
    <p class="small">
      <a href="<?= e($ctx->url($q($jg, false))) ?>" class="<?= $nurAbgegeben ? '' : 'tag importiert' ?>">alle gespeicherten Wahlen</a> ·
      <a href="<?= e($ctx->url($q($jg, true))) ?>" class="<?= $nurAbgegeben ? 'tag importiert' : '' ?>">nur abgegebene</a> ·
      <a href="<?= e($ctx->url(str_replace('/admin/statistik?', '/admin/statistik/csv?', $q($jg, $nurAbgegeben)))) ?>">als CSV herunterladen</a>
    </p>
    <form method="post" action="<?= e($ctx->url('/admin/statistik/mindestgroesse')) ?>" class="filters small">
      <?= $csrf->field() ?><input type="hidden" name="jg" value="<?= e($jg) ?>"><?php if ($nurAbgegeben): ?><input type="hidden" name="nur" value="abgegeben"><?php endif; ?>
      <label for="min">Kurse markieren mit weniger als</label>
      <input type="number" id="min" name="min" min="0" max="99" value="<?= $min ?>" style="width:5em"> Schülern
      <button class="btn sm" type="submit">Speichern</button>
      <span class="muted">(0 = keine Markierung)</span>
    </form>
    <div class="stats">
      <div class="stat"><b><?= $stat['students'] ?></b>Schüler</div>
      <div class="stat"><b><?= $stat['saved'] ?></b>Wahl gespeichert</div>
      <div class="stat"><b><?= $stat['submitted'] ?></b>abgegeben</div>
      <div class="stat"><b><?= $stat['counted'] ?></b>ausgewertet</div>
      <div class="stat"><b><?= $stat['errors'] ?></b>davon mit Fehlern</div>
    </div>
  </section>

  <?php if ($stat['counted'] === 0): ?>
    <section class="card"><p class="muted">Noch keine Wahlen zum Auswerten.</p></section>
  <?php else: ?>
  <section class="card">
    <?= $semTable('Kurse je Halbjahr', $stat['kurse']) ?>
  </section>
  <div class="grid2">
    <section class="card">
      <?= $countTable('Leistungskurse', $stat['lk']) ?>
      <?= $countTable('LK-Kombinationen (1. + 2. LK)', $stat['lkPaare']) ?>
    </section>
    <section class="card">
      <?= $countTable('3. Prüfungsfach', $stat['pf3']) ?>
      <?= $countTable('4. Prüfungsfach', $stat['pf4']) ?>
      <?= $countTable('Referenzfach 5. PK', $stat['pk5']) ?>
      <?= $countTable('Form der 5. PK', $stat['pkForm']) ?>
    </section>
  </div>
  <?php if ($stat['ersatz']): ?>
  <section class="card">
    <h3>Ersatzwünsche für unsichere Kurse</h3>
    <div class="grid2">
    <?php foreach ($stat['ersatz'] as $kurs => $alts): ?>
      <div><?= $countTable('statt ' . $kurs, $alts) ?></div>
    <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
  <section class="card" id="ausland">
    <h3>Auslandsjahr</h3>
    <p class="muted small">Geplant: <?= $stat['auslandZahl']['ja'] ?> · nicht geplant: <?= $stat['auslandZahl']['nein'] ?> · noch keine Angabe: <?= $stat['auslandZahl']['offen'] ?></p>
    <?php if ($stat['ausland']): ?>
    <div class="tablewrap"><table>
      <tr><th>Name</th><th>Klasse</th><th>E-Mail-Adresse</th></tr>
      <?php foreach ($stat['ausland'] as $a): ?>
      <tr><td><?= e($a['name']) ?></td><td><?= e($a['klasse']) ?></td><td><?= $a['mail'] !== '' ? e($a['mail']) : '<span class="muted">fehlt</span>' ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </section>
  <section class="card" id="matrix">
    <h3>Kombinationen je Halbjahr</h3>
    <p class="muted small">Wie viele Schüler zwei Kurse im selben Halbjahr belegen. Kurse mit 0 gemeinsamen Schülern können parallel
      (im selben Band) liegen. Leistungskurse stehen getrennt als „(LK)“. Auf der Diagonale steht die Kursgröße.</p>
    <nav class="tabs">
      <?php for ($i = 1; $i <= 4; $i++): ?>
        <a class="tab <?= $mq === $i ? 'on' : '' ?>" href="<?= e($ctx->url($q($jg, $nurAbgegeben) . '&mq=' . $i)) ?>#matrix">Q<?= $i ?></a>
      <?php endfor; ?>
    </nav>
    <?php $m = $stat['matrix'][$mq - 1]; $names = array_keys($m); $mmax = 1;
      foreach ($m as $a => $row) {
          foreach ($row as $b => $v) {
              $mmax = $a === $b ? $mmax : max($mmax, $v);
          }
      } ?>
    <?php if (!$names): ?><p class="muted">Keine Kurse in Q<?= $mq ?>.</p><?php else: ?>
    <div class="tablewrap"><table class="matrix">
      <tr><th></th><?php foreach ($names as $b): ?><th class="vert" title="<?= e($b) ?>"><span><?= e($b) ?></span></th><?php endforeach; ?></tr>
      <?php foreach ($names as $a): ?>
      <tr><th class="row"><?= e($a) ?></th>
        <?php foreach ($names as $b): $v = $m[$a][$b] ?? 0; ?>
          <?php if ($a === $b): ?><td class="diag"><?= $v ?></td>
          <?php elseif ($v === 0): ?><td title="<?= e($a . ' + ' . $b) ?>: keine gemeinsamen Schüler"></td>
          <?php else: ?><td title="<?= e($a . ' + ' . $b . ': ' . $v) ?>" style="background:rgba(35,90,150,<?= round(0.08 + 0.72 * $v / $mmax, 2) ?>);<?= $v / $mmax > 0.5 ? 'color:#fff' : '' ?>"><?= $v ?: '' ?></td><?php endif; ?>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </section>
  <div class="grid2">
    <section class="card"><?= $semTable('Sportkurse', $stat['sport']) ?: '<h3>Sportkurse</h3><p class="muted">keine</p>' ?></section>
    <section class="card"><?= $semTable('Zusatzkurse', $stat['zusatz']) ?: '<h3>Zusatzkurse</h3><p class="muted">keine</p>' ?></section>
  </div>
  <?php endif; ?>
</main>
