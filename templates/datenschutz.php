<?php
/**
 * Datenschutzhinweise (DatenschutzController::index). Den Text schreibt die Schule selbst in den Admin-Einstellungen.
 *
 * @var \App\Core\Context $ctx
 * @var array{text: string, impressum: string} $ds
 */
?>
<main class="pub-main ds">
  <header class="pub-pagehead">
    <span class="pub-eyebrow">Datenschutz</span>
    <h1>Datenschutzhinweise</h1>
  </header>

  <section class="pub-card pub-block">
    <?php if ($ds['text'] !== ''): ?>
      <?= \App\Services\Datenschutz::html($ds['text']) ?>
    <?php else: ?>
      <p>Die Schule hat ihre Datenschutzhinweise noch nicht eingetragen.</p>
    <?php endif; ?>
    <?php if ($ds['impressum'] !== ''): ?>
      <p><a href="<?= e($ds['impressum']) ?>" rel="noopener">Impressum der Schule</a></p>
    <?php endif; ?>
  </section>
</main>
