<?php
/**
 * Danksagung unten auf den öffentlichen Seiten und der Anmeldung. Ohne Einträge erscheint nichts.
 *
 * @var \App\Core\Context $ctx
 */
$dankService = new \App\Services\Danksagung($ctx->db);
$dankEintraege = $dankService->all();
if ($dankEintraege === []) {
    return;
}
?>
<section class="dank" aria-labelledby="dank-titel">
  <h2 id="dank-titel"><?= e($dankService->titel()) ?></h2>
  <ul class="dank-liste">
    <?php foreach ($dankEintraege as $d):
        $tag = $d['link'] !== '' ? 'a' : 'div';
        $attr = $d['link'] !== '' ? ' href="' . e($d['link']) . '" rel="noopener" target="_blank"' : ''; ?>
      <li><<?= $tag ?> class="dank-eintrag"<?= $attr ?>>
        <?php if ($d['hat_logo']): ?>
          <img src="<?= e($ctx->url('/danksagung/' . $d['id'] . '/logo') . '?v=' . $d['version']) ?>" alt="" loading="lazy" data-hide-on-error>
        <?php endif; ?>
        <span><b><?= e($d['name']) ?></b><?php if ($d['text'] !== ''): ?><small><?= e($d['text']) ?></small><?php endif; ?></span>
      </<?= $tag ?>></li>
    <?php endforeach; ?>
  </ul>
</section>
