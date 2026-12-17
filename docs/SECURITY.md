# Security

MVC provides rendering safeguards; it does not make arbitrary PHP templates safe.

## Trusted templates and view selection

PHP files in configured view roots execute as application code. Keep those roots under deployment control and do not accept template uploads from users. View names must be logical, application-selected names such as `pages.home`; never use request parameters directly as view names. Canonical-path checks reject a resolved symlink or junction that escapes its configured root.

## Escaping by output context

Use `$context->text()` for HTML text and `$context->attribute()` for a quoted attribute. Use `$context->urlAttribute()` only for URL-valued attributes; it permits relative and HTTP(S) URLs and rejects unsafe schemes, protocol-relative URLs, control characters, backslashes, malformed percent escapes, and credentials. Use `$context->javascriptData()` to JSON-encode data in a JavaScript value position. Neither helper handles CSS, JavaScript source code, or arbitrary HTML markup.

MVC does not auto-escape template expressions. `content()`, captured sections, component return values, and slots are trusted rendered markup. Escape untrusted content before it enters those values. Do not treat HTML sanitization as part of this package.

## Output buffers and concurrency

The renderer captures output with nested buffers and rejects detectable imbalance or early closure. Trusted template code can still call buffer functions repeatedly and close buffers it does not own; do not allow templates to do that. PHP output buffers are shared across Fibers, so the renderer rejects overlapping work from different execution contexts. A Fiber must not suspend while rendering.

## HTTP boundary

Use HTTP's `ControllerAction` with application-declared service IDs and method names. Never derive those values from request input. MVC delegates response creation and error handling to HTTP. Configure production error handling and private logging in the application; do not send exception details to clients.

See the [Threat Model](THREAT-MODEL.md) and [Views](VIEWS.md).
