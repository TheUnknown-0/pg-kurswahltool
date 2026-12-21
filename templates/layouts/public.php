<?php /** @var string $content @var string $title @var string $active */ ?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Kurswahl') ?> – Kurswahl-Planer</title>
<link rel="stylesheet" href="<?= e($ctx->url('/assets/public.css')) ?>">
</head>
<body class="pub">
<?= $view->renderPartial('partials/public_header', ['active' => $active ?? '']) ?>
<?= $content ?>
<?= $view->renderPartial('partials/danksagung') ?>
<footer class="pub-footer"><?= $view->renderPartial('partials/rechtliches') ?><?= $view->renderPartial('partials/version') ?></footer>
<script src="<?= e($ctx->url('/assets/app.js')) ?>"></script>
</body>
</html>
