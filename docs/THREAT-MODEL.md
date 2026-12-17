# Threat Model

## Assets

- Application source and trusted PHP templates.
- The configured mapping from logical view/component names to application-owned code.
- Rendered HTML and response data sent to clients.
- The caller's PHP output-buffer stack and per-render state.

## Trust boundaries

- HTTP requests, route values, query parameters, and user-provided content are untrusted.
- View roots, route declarations, controllers, component registrations, templates, and explicit slot markup are trusted application configuration/code.
- Core and HTTP are external Composer packages with their own documented contracts and security boundaries.

## Threats and controls

| Threat | Control | Residual limit |
|---|---|---|
| View-name traversal or wrapper access | Strict logical-name grammar; fixed `.php` extension; canonical root containment | Trusted template code can perform its own file I/O |
| Symlink or junction escapes a view root | Resolve final canonical path and verify the root boundary | The configured root and its permissions must remain trusted |
| HTML injection through template data | Explicit text/attribute helpers and synthetic tests | No automatic escaping; developers must choose the correct output context |
| Unsafe URL scheme in an HTML URL attribute | URL helper allows only relative or HTTP(S) forms and rejects ambiguous syntax | It does not decide whether an allowed destination is appropriate for a business flow |
| JavaScript value injection | JSON encoding with HTML-sensitive characters escaped | Not a sanitizer for JavaScript source, CSS, or event-handler policy |
| Client chooses a controller or component class | HTTP routes use configured `ControllerAction`; component names map to registered instances | Applications must not build route declarations from request data |
| Template/component recursion or excessive nesting | Per-render recursion tracking and configured depth limit | Trusted PHP code can still consume CPU or memory outside these checks |
| Partial output or buffer corruption | Nested capture, balance checks, cleanup on failures | Repeated direct buffer closure by trusted template code can reach caller-owned buffers |
| Two Fibers interleave renderer buffers | Shared coordinator fails closed across execution contexts | Concurrent renders on a single renderer are not supported |
| Exception internals leak in production | MVC retains causes for private diagnosis; HTTP owns generic public error behavior | Applications must configure HTTP production/debug mode correctly |

## Out of scope

MVC is not a PHP sandbox, HTML sanitizer, authentication or authorization system, CSRF defense, session manager, persistence layer, CMS, or tenant-isolation boundary. Do not execute templates or component classes supplied by users. Apply business validation and access control in application services and controllers.
