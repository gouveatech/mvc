<?php
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title', 'GouveaTech MVC'));
});
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $context->sectionContent('title', 'GouveaTech MVC') ?> · GouveaTech</title>
    <link rel="stylesheet" href="/assets/app.css">
    <?= $context->sectionContent('styles') ?>
</head>
<body>
<?= $context->partial('partials.header', ['active' => $context->get('active', 'home')]) ?>
<main class="page-shell"><?= $context->content() ?></main>
<?= $context->partial('partials.footer') ?>
<?= $context->sectionContent('scripts') ?>
</body>
</html>
