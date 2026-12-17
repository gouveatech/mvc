# Views and render context

## Names and roots

Configure one or more existing local view directories with `MvcConfiguration`. A logical name such as `pages.home` maps to `pages/home.php` below each configured root, in order. View names are at most 255 bytes and use dot-separated segments containing ASCII letters, digits, underscore, and hyphen. Path separators, absolute paths, extensions, control bytes, and stream-wrapper syntax are not accepted as names.

The resolver canonicalizes configured roots and the selected file. A final file reached through a symlink or Windows junction must remain under the canonical root. A configured root itself is trusted application configuration and may be an absolute local path.

## Rendering

`ViewRendererInterface` exposes `render($view, $data, $layout)` and `renderWithoutLayout($view, $data)`. Data keys must be non-empty strings; values may be any PHP value. The renderer does not call `extract()`. Templates receive the explicit `$context` helper, so a data key named `context`, `content`, or another internal name cannot replace it.

`RenderContext` provides:

- `has($key)`, `get($key, $default)`, and `data()` for explicit data access.
- `text($scalar)` and `attribute($scalar)` for quoted HTML text and attribute escaping.
- `urlAttribute($url)` for URL validation followed by quoted HTML attribute escaping.
- `javascriptData($value)` for JSON-encoded data in a JavaScript value position.
- `partial($view, $data)` and `component($name, $properties, $slots)` for registered presentation content.
- `section()`, `captureSection()`, `sectionContent()`, and `content()` for the active render/layout.

No output helper is a universal sanitizer. `text()` and `attribute()` accept scalar values only. For a URL attribute, pass a relative or HTTP(S) URL to `urlAttribute()`; protocol-relative and unsafe schemes are rejected. `javascriptData()` is for an appropriate JavaScript value position, not a raw HTML attribute. For JSON in an attribute, apply both helpers: `<?= $context->attribute($context->javascriptData($value)) ?>`, then read and parse the attribute as JSON. If JSON is inserted as a JavaScript object literal, a `__proto__` property has special object-literal semantics and can set the new object's prototype. Validate untrusted keys or transport JSON as an escaped string. There is no CSS escaping helper. PHP has no automatic escaping: escape each untrusted value at the output context.

## Partials

`partial('partials.card', ['title' => $title])` renders a confined PHP template with only the supplied local map. Parent view data is not inherited. Partials share the current render's sections and recursion/depth limits. Circular template references are rejected.

## Errors and trust

Invalid names, unsafe paths, missing files, invalid render data, unknown components, output-buffer violations, and rendering failures have specific exception classes. A missing top-level view or layout is reported as `ViewNotFoundException`. When a template invokes a missing partial, the parent template execution fails with `RenderingException`; the underlying `ViewNotFoundException` is available through `getPrevious()`:

```php
try {
    $renderer->render('pages.home');
} catch (RenderingException $failure) {
    $cause = $failure->getPrevious();
    // A nested missing partial has a ViewNotFoundException as its cause.
}
```

Other exceptions raised while a template is executing can likewise be wrapped in `RenderingException`, with the original failure retained as the previous cause. Failures that are already `RenderingException` may propagate directly. Do not display causes or filesystem paths to an HTTP client. PHP templates are trusted executable code. The resolver is a path boundary, not a sandbox for untrusted templates.

A view cannot also be its own layout when their logical names are textually identical. That check compares names, not canonical file paths; on case-insensitive filesystems, different names that resolve to the same file can render it twice.
