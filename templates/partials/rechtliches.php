<?php
/** Links zu Datenschutz und (falls eingetragen) Impressum der Schule. @var \App\Core\Context $ctx */
$impressum = (new \App\Services\Datenschutz($ctx->db))->settings()['impressum'];
?>
<nav class="pub-links" aria-label="Rechtliches">
  <a href="<?= e($ctx->url('/datenschutz')) ?>">Datenschutz</a>
  <?php if ($impressum !== ''): ?><a href="<?= e($impressum) ?>" rel="noopener">Impressum</a><?php endif; ?>
</nav>
