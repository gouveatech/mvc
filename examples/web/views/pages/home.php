<?php
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title'));
});
?>
<section class="hero">
    <p class="eyebrow">A small, explicit PHP framework stack</p>
    <h1><?= $context->text($context->get('title')) ?></h1>
    <p class="hero__lead">Build complete web applications with controllers, trusted PHP views, and a few focused building blocks.</p>
    <?= $context->component('button', ['label' => 'Browse the catalog', 'href' => '/products']) ?>
</section>
<section class="section">
    <div class="section-heading">
        <p class="eyebrow">A few useful things</p>
        <h2>Made for everyday work</h2>
    </div>
    <div class="card-grid">
        <?php foreach ($context->get('products', []) as $product): ?>
            <?= $context->component('card', ['title' => $product['name']], [
                'body' => '<p>' . $context->text($product['summary']) . '</p><a href="/products/'
                    . $context->attribute($product['id']) . '">View details</a>',
            ]) ?>
        <?php endforeach; ?>
    </div>
</section>
