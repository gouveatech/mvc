# Security

MVC provides rendering safeguards; it does not make arbitrary PHP templates safe.

## Trusted templates and view selection

PHP files in configured view roots execute as application code. Keep those roots under deployment control and do not accept template uploads from users. View names must be logical, application-selected names such as `pages.home`; never use request parameters directly as view names. Canonical-path checks reject a resolved symlink or junction that escapes its configured root.

## Escaping by output context

Use `$context->text()` for HTML text and `$context->attribute()` for a quoted attribute. Use `$context->urlAttribute()` only for URL-valued attributes; it permits relative and HTTP(S) URLs and rejects unsafe schemes, protocol-relative URLs, control characters, backslashes, malformed percent escapes, and credentials.

`$context->javascriptData()` encodes a value for an appropriate JavaScript value position, for example inside a `<script>` element:

```php
<script>
const pageData = <?= $context->javascriptData($pageData) ?>;
</script>
```

Do not put its output directly in an HTML attribute. If an attribute must carry JSON, escape the JSON string for the attribute as well, then parse the dataset value:

```php
<div id="page" data-config="<?= $context->attribute($context->javascriptData($pageData)) ?>"></div>
```

```js
const pageData = JSON.parse(document.querySelector('#page').dataset.config);
```

When the encoded JSON is interpreted as a JavaScript object literal, a `__proto__` property has special object-literal semantics and may set the object's prototype. Validate untrusted object keys or keep JSON as a string and parse it. This helper is not a sanitizer for arbitrary JavaScript, HTML attributes, CSS, or markup.

MVC does not auto-escape template expressions. `content()`, captured sections, component return values, and slots are trusted rendered markup. Escape untrusted content before it enters those values. Do not treat HTML sanitization as part of this package.

## Output buffers and concurrency

Templates must not manipulate output buffers directly. Detection depends on changes observable in the buffer stack: `ob_clean()` can discard captured content without changing the level, and a template can hide a close by reopening a buffer. PHP's rules for non-removable buffers also limit what cleanup is possible. Do not rely on universal detection or containment of buffer tampering.

PHP output buffers are process-global. The renderer rejects overlapping work from different execution contexts, but it is not safe for concurrent rendering. Templates must not suspend Fibers. If a rendering Fiber is suspended and abandoned, the renderer can remain locked and its buffers can remain open; output written by another context may contaminate the render if the Fiber is later resumed. In the cancellation cases tested, `Fiber::throw()` unwinds the render and allows cleanup, but this does not make interleaved rendering supported.

## Configured not-found view

The configured `notFoundView` recognizes the HTTP router's current default response by its 404 status, exact `text/plain; charset=utf-8` content type, and, for a seekable `GET` body of nine bytes, the `Not Found` text. It does not convert a non-seekable body to a string. HTTP 0.1.0 has no explicit route-miss marker, so a controller that deliberately returns the same `GET` signature is indistinguishable and can receive the configured view, including loss of its additional headers.

For `HEAD`, the router has already removed the body when MVC sees the response, leaving the content type and `Content-Length: 9` as its identifying details. A custom `HEAD` 404 with those same details can therefore also be mistaken for a route miss, regardless of the original nine-byte body. Headers added to the router's response by a later middleware may not be copied to the configured view response. These are limitations of the HTTP 0.1.0 contract; a future explicit route-miss signal could remove the ambiguity, but MVC does not add one.

For a non-`HEAD` 404 with the matching content type, the middleware converts a seekable body of exactly nine bytes to a string for comparison. This can leave the stream cursor at the end even when the text differs from `Not Found` (O1). HTTP rewinds seekable bodies before emitting the response, so the emitted body remains intact. Application code that reads the body before emission must rewind it first.

The configured view name is not resolved at application boot. If it does not exist, handling a route miss raises a rendering failure and HTTP returns its generic 500 response. Configure and verify the view as part of application setup.

The web example sets `display_errors=0` in its own entry point and logs failures through its local error handler. This is local to the example request; configure production PHP error display and private logging in the application rather than changing global PHP or XAMPP settings.

## HTTP boundary

Use HTTP's `ControllerAction` with application-declared service IDs and method names. Never derive those values from request input. MVC delegates response creation and error handling to HTTP. Configure production error handling and private logging in the application; do not send exception details to clients.

See the [Threat Model](THREAT-MODEL.md) and [Views](VIEWS.md).
