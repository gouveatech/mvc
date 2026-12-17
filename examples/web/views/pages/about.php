<?php
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title'));
});
?>
<section class="page-intro">
    <p class="eyebrow">About</p>
    <h1><?= $context->text($context->get('title')) ?></h1>
    <p>GouveaTech MVC keeps application coordination, HTTP contracts, and PHP presentation code in clear places.</p>
</section>
<?= $context->component('alert', ['tone' => 'success', 'message' => 'The page is rendered from a trusted PHP template.']) ?>
<section class="prose">
    <h2>Small pieces, explicit wiring</h2>
    <p>Controllers receive prepared data and presentation services. Templates receive a render context, not the service container.</p>
</section>
