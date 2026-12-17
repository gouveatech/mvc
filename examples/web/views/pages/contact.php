<?php
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title'));
});
?>
<section class="page-intro">
    <p class="eyebrow">Contact</p>
    <h1><?= $context->text($context->get('title')) ?></h1>
    <p>The query-string value below is deliberately escaped in text and attribute contexts.</p>
</section>
<?= $context->component('alert', ['tone' => 'info', 'message' => 'This demo form does not submit or store data.']) ?>
<form class="contact-form" method="get" action="/contact">
    <?= $context->component('formField', [
        'id' => 'name',
        'label' => 'Your name',
        'value' => $context->get('name', ''),
    ]) ?>
    <?= $context->component('formField', [
        'id' => 'email',
        'label' => 'Email address',
        'type' => 'email',
    ]) ?>
    <button class="button button--primary" type="submit">Preview safely</button>
</form>
