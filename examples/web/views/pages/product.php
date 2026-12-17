<?php
$product = $context->get('product');
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title'));
});
?>
<section class="page-intro">
    <p class="eyebrow">Product <?= $context->text($product['id']) ?></p>
    <h1><?= $context->text($product['name']) ?></h1>
    <p><?= $context->text($product['summary']) ?></p>
    <p class="price"><?= $context->text($product['price']) ?></p>
    <?= $context->component('button', ['label' => 'Back to products', 'href' => '/products', 'variant' => 'secondary']) ?>
</section>
