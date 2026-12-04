<?php
/**
 * Öffentliches Kursangebot je Abiturjahrgang (KursangebotController::index).
 *
 * @var \App\Core\Context $ctx @var list<string> $jahrgaenge @var string $jahrgang
 * @var array<int, array{titel: string, untertitel: string, rows: list<array{name: string, sems: list<int>, hinweis: string}>}> $felder
 * @var list<string> $nichtAngeboten
 * @var list<array{name: string, sems: list<int>}> $pflicht @var list<array{name: string, sems: list<int>}> $zusatz
 * @var array<int, list<array{code: string, name: string}>> $sport
 */

// Linie mit vier Stationen Q1 bis Q4 (verbunden, wo aufeinanderfolgende Halbjahre angeboten werden)
$track = static function (array $sems, string $cls = ''): string {
    $on = array_map(static fn (int $q): bool => in_array($q, $sems, true), [1, 2, 3, 4]);
    $label = $sems === [] ? 'nicht angeboten' : implode(', ', array_map(static fn (int $q): string => 'Q' . $q, $sems));
    $h = '<span class="ka-track ' . e($cls) . '" role="img" aria-label="' . e($label) . '">';
    foreach ($on as $i => $o) {
        $c = $o ? 'on' : 'off';
        if ($o && $i > 0 && $on[$i - 1]) {
            $c .= ' l';
        }
        if ($o && $i < 3 && $on[$i + 1]) {
            $c .= ' r';
        }
        $h .= '<i class="' . $c . '"></i>';
    }

    return $h . '</span>';
};
$qhead = '<span class="ka-qs" aria-hidden="true"><span>Q1</span><span>Q2</span><span>Q3</span><span>Q4</span></span>';
$stufe = ['jetzt in Q3/Q4', 'jetzt in Q1/Q2', 'wählt jetzt in Klasse 10'];
?>
<main class="pub-main">
  <header class="pub-pagehead">
    <span class="pub-eyebrow">Kursangebot</span>
    <h1>Was dein Jahrgang wählen kann</h1>
    <p>Angebotene Fächer, Pflichtkurse, Zusatzkurse und Sportkurse in den Halbjahren Q1 bis Q4. Jede Linie zeigt, in welchen Halbjahren ein Kurs angeboten wird.</p>
  </header>

  <nav class="ka-pick" aria-label="Abiturjahrgang wählen">
    <span class="ka-pick-label">Abiturjahrgang</span>
    <div class="ka-seg">
      <?php foreach ($jahrgaenge as $i => $jg): ?>
        <a href="<?= e($ctx->url('/kursangebot') . '?jahrgang=' . rawurlencode($jg)) ?>"<?= $jg === $jahrgang ? ' class="on" aria-current="true"' : '' ?>>
          <b><?= e($jg) ?></b><small><?= e($stufe[$i] ?? '') ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </nav>

  <p class="pub-callout"><b>Gut zu wissen:</b> Ein Kurs kommt nur zustande, wenn sich genug Schülerinnen und Schüler dafür anmelden. Das Angebot kann sich bis zur Kurswahl noch ändern; maßgeblich ist, was die Schule bekannt gibt.</p>

  <section class="pub-card pub-block" aria-labelledby="faecher-h">
    <h2 id="faecher-h">Fächer nach Aufgabenfeld</h2>
    <?php foreach ($felder as $nr => $f): ?>
      <div class="ka-af af<?= (int) $nr ?>">
        <div class="ka-af-head"><h3><?= e($f['titel']) ?> <small><?= e($f['untertitel']) ?></small></h3><?= $qhead ?></div>
        <?php if ($f['rows'] === []): ?>
          <p class="pub-empty">In diesem Aufgabenfeld ist für <?= e($jahrgang) ?> noch nichts eingetragen.</p>
        <?php endif; ?>
        <?php foreach ($f['rows'] as $r): ?>
          <div class="ka-row">
            <span class="ka-name"><b><?= e($r['name']) ?></b><?php if ($r['hinweis'] !== ''): ?><small><?= e($r['hinweis']) ?></small><?php endif; ?></span>
            <?= $track($r['sems'], 'af' . (int) $nr) ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <?php if ($nichtAngeboten !== []): ?>
      <p class="pub-small ka-not">Für <?= e($jahrgang) ?> nicht angeboten: <?= e(implode(', ', $nichtAngeboten)) ?>.</p>
    <?php endif; ?>
    <p class="pub-small">Fremdsprachen und Fächer wie Informatik setzen voraus, was du bis Klasse 10 belegt hast. Was davon für dich gilt, prüft der Planer.</p>
  </section>

  <div class="st-cols">
    <section class="pub-card pub-block" aria-labelledby="pflicht-h">
      <h2 id="pflicht-h">Pflichtkurse der Schule</h2>
      <p class="pub-lead">Diese Kurse belegen alle im Jahrgang <?= e($jahrgang) ?>.</p>
      <?php if ($pflicht === []): ?>
        <p class="pub-empty">Für diesen Jahrgang hat die Schule keine eigenen Pflichtkurse festgelegt.</p>
      <?php else: ?>
        <div class="ka-af pf">
          <div class="ka-af-head"><h3>Fach</h3><?= $qhead ?></div>
          <?php foreach ($pflicht as $p): ?>
            <div class="ka-row"><span class="ka-name"><b><?= e($p['name']) ?></b></span><?= $track($p['sems'], 'pf') ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <p class="pub-small">Dazu kommen die Belegpflichten der VO-GO, etwa eine Fremdsprache und eine Naturwissenschaft durchgängig. Sie hängen von deiner Wahl ab; der <a href="<?= e($ctx->url('/hilfe')) ?>#pflichten">Leitfaden</a> erklärt sie.</p>
    </section>

    <section class="pub-card pub-block" aria-labelledby="zusatz-h">
      <h2 id="zusatz-h">Zusatzkurse</h2>
      <p class="pub-lead">Zählen zu den 40 Kursen und 66 Stunden. Kurse über zwei Halbjahre belegst du einmal, in Q1+Q2 oder in Q3+Q4.</p>
      <?php if ($zusatz === []): ?>
        <p class="pub-empty">Für diesen Jahrgang sind keine Zusatzkurse eingetragen.</p>
      <?php else: ?>
        <div class="ka-af zk">
          <div class="ka-af-head"><h3>Kurs</h3><?= $qhead ?></div>
          <?php foreach ($zusatz as $z): ?>
            <div class="ka-row"><span class="ka-name"><b><?= e($z['name']) ?></b></span><?= $track($z['sems'], 'zk') ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <section class="pub-card pub-block" aria-labelledby="sport-h">
    <h2 id="sport-h">Sportkurse je Halbjahr</h2>
    <p class="pub-lead">Ein Sportkurs pro Halbjahr, höchstens drei aus den Ballspielen (Kürzel B). Ob ein Kurs zustande kommt, hängt von den Anmeldungen ab.</p>
    <div class="ka-sport">
      <?php foreach ($sport as $q => $kurse): ?>
        <div class="ka-half">
          <h3><span class="ka-station" aria-hidden="true"></span>Q<?= (int) $q ?></h3>
          <?php if ($kurse === []): ?>
            <p class="pub-empty">Noch keine Kurse eingetragen.</p>
          <?php else: ?>
            <ul>
              <?php foreach ($kurse as $k): ?>
                <li><span class="pub-chip<?= str_starts_with($k['code'], 'B') ? ' ball' : '' ?>"><?= e($k['code']) ?></span><?= e($k['name']) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>
