<?php
$context->captureSection('title', static function (): void {
    echo 'Page not found';
});
?>
<section class="page-intro error-page">
    <p class="eyebrow">404</p>
    <h1>This page is not here.</h1>
    <p>The requested path <code><?= $context->text($context->get('path', '')) ?></code> did not match a route.</p>
    <?= $context->component('button', ['label' => 'Return home', 'href' => '/', 'variant' => 'secondary']) ?>
</section>
