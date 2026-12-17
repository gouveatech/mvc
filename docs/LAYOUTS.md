# Layouts and sections

`MvcConfiguration` can set one default layout. A controller can choose another layout for one response with `ControllerResponder::view()`. `ViewRenderer::renderWithoutLayout()` explicitly omits it. A render applies the layout after the page has rendered, so the layout can read sections collected by the page and the page's final HTML through `content()`.

```php
<?php
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title', 'Untitled'));
});
?>
<h1><?= $context->text($context->get('title', 'Untitled')) ?></h1>
```

```php
<!doctype html>
<html lang="en">
<head><title><?= $context->sectionContent('title', 'Application') ?></title></head>
<body><main><?= $context->content() ?></main></body>
</html>
```

`captureSection()` captures balanced output from a callback. `section($name, $content)` stores explicit rendered markup. Section names are short logical identifiers. A missing section returns the supplied default; if the same section is defined more than once in one render, the last definition wins. Section content is trusted template output, so escape untrusted values before capturing or storing it.

Each render owns a fresh section map, which is cleared on both success and failure. Nested layouts are not implemented. A view cannot name itself as its own layout; template cycles and configured depth-limit violations are rejected.

Layouts and pages are regular PHP templates. They must not manipulate output buffers directly. See [Views](VIEWS.md) for escaping and template trust rules.
