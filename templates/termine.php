<?php
/**
 * Öffentliche Termine als Zeitleiste (TermineController::index).
 *
 * @var \App\Core\Context $ctx
 * @var array<string, list<array{datum: string, zeit: string, text: string, frist: bool, vergangen: bool, naechster: bool}>> $monate
 */
use App\Controllers\TermineController;

?>
<main class="pub-main">
  <header class="pub-pagehead">
    <span class="pub-eyebrow">Termine</span>
    <h1>Termine zur Kurswahl</h1>
    <p>Infoabende, Beratung und die Abgabefrist. Vergangene Termine sind ausgegraut.</p>
  </header>

  <section class="pub-card pub-block tm-card" aria-label="Zeitleiste">
    <?php if ($monate === []): ?>
      <p class="pub-empty">Die Schule trägt die Termine zur Kurswahl gerade noch ein. Schau bald wieder vorbei; bis dahin kannst du dir schon den <a href="<?= e($ctx->url('/hilfe')) ?>">Leitfaden</a> ansehen.</p>
    <?php else: ?>
      <?php foreach ($monate as $monat => $liste): ?>
        <h2 class="tm-month"><?= e($monat) ?></h2>
        <ol class="tm-line">
          <?php foreach ($liste as $t): [$tag, $wt] = TermineController::tag($t['datum']); ?>
            <li class="<?= trim(($t['vergangen'] ? 'past ' : '') . ($t['frist'] ? 'frist ' : '') . ($t['naechster'] ? 'next' : '')) ?>">
              <span class="pub-day"><b><?= e($tag) ?></b><small><?= e($wt) ?></small></span>
              <div class="tm-body">
                <?php if ($t['frist']): ?><span class="pub-badge">Abgabefrist</span><?php endif; ?>
                <?php if ($t['naechster'] && !$t['frist']): ?><span class="pub-badge next">Als Nächstes</span><?php endif; ?>
                <?php if ($t['vergangen']): ?><span class="pub-badge past">vorbei</span><?php endif; ?>
                <h3><?= e($t['text']) ?></h3>
                <time datetime="<?= e($t['datum'] . ($t['zeit'] !== '' ? 'T' . $t['zeit'] : '')) ?>"><?= e(TermineController::datum($t['datum'], $t['zeit'])) ?></time>
                <?php if ($t['frist'] && !$t['vergangen']): ?>
                  <p>Bis dahin gibst du deine Wahl im Planer ab und reichst das gedruckte Kurswahlformular ein.</p>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
  <p class="pub-small pub-center">Alle Angaben ohne Gewähr. Kurzfristige Änderungen gibt die Schule bekannt.</p>
</main>
