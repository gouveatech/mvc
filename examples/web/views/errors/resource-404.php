<?php
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title'));
});
?>
<section class="page-intro error-page">
    <p class="eyebrow">404</p>
    <h1><?= $context->text($context->get('message')) ?></h1>
    <p>This response came from the controller's selected view.</p>
</section>
