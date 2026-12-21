<?php
/**
 * Kopfzeile des öffentlichen Bereichs (siehe App\Services\PublicHeader).
 *
 * @var string $active @var \App\Core\Context $ctx @var \App\Core\Auth $auth
 */
use App\Services\PublicHeader;

$user = $auth->user();
?>
<header class="pub-header">
  <div class="pub-header-in">
    <a class="pub-brand" href="<?= e($ctx->url('/')) ?>">
      <img class="pub-logo" src="<?= e($ctx->url('/assets/logo.png')) ?>" alt="" data-hide-on-error>
      <span><b>Kurswahl</b><small>Paulsen-Gymnasium Berlin</small></span>
    </a>
    <nav class="pub-nav" aria-label="Bereiche">
      <?php foreach (PublicHeader::NAV as $k => [$href, $label]): ?>
        <a href="<?= e($ctx->url($href)) ?>"<?= $active === $k ? ' class="on" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($user === null): ?>
      <a class="pub-login" href="<?= e($ctx->url('/login')) ?>">Anmelden</a>
    <?php elseif (in_array($user['role'], \App\Core\Auth::STAFF, true)): ?>
      <a class="pub-login" href="<?= e($ctx->url('/admin')) ?>">Admin</a>
    <?php elseif ($user['role'] === 'feedback'): ?>
      <a class="pub-login" href="<?= e($ctx->url('/admin/feedback')) ?>">Feedback</a>
    <?php else: ?>
      <a class="pub-login" href="<?= e($ctx->url('/planer')) ?>">Meine Kurswahl</a>
    <?php endif; ?>
  </div>
</header>
