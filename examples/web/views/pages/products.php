<?php
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title'));
});
?>
<section class="page-intro">
    <p class="eyebrow">Catalog</p>
    <h1><?= $context->text($context->get('title')) ?></h1>
    <p>Every item below comes from a synthetic in-memory catalog.</p>
</section>
<div class="card-grid">
    <?php foreach ($context->get('products', []) as $product): ?>
        <?= $context->component('card', ['title' => $product['name']], [
            'body' => '<p>' . $context->text($product['summary']) . '</p><p class="price">'
                . $context->text($product['price']) . '</p><a href="/products/'
                . $context->attribute($product['id']) . '">View details</a>',
        ]) ?>
    <?php endforeach; ?>
</div>
