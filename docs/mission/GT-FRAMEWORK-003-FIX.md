# GT-FRAMEWORK-003-FIX: MVC audit corrections

Date: 2026-12-17

Repository: `gouveatech/mvc`

Independent audit: [`GT-FRAMEWORK-003-REAUDIT.md`](GT-FRAMEWORK-003-REAUDIT.md), audit commit `34768b49093da47af0af1b3a173d706fd117df34`

Rejected baseline: `1644e4a5f38570471c378924ff0cb1f8c99f8cc2`

Corrected candidate: `8978212bd83e3c0b2b4f7762837eae6f34b436f1`

## B1: preserve controller-owned 404 responses

The previous middleware transformed every response with status 404 into the configured `notFoundView`. That discarded controller-selected bodies, content types, and headers, including JSON responses, custom views, empty responses, and product-specific navigation context.

`NotFoundViewMiddleware` now replaces only the public HTTP router's current default 404 signature: status 404, exact `text/plain; charset=utf-8` content type, and `Not Found` body. For `HEAD`, it recognizes the router's corresponding empty body with `Content-Length: 9`. The middleware uses HTTP's public `ResponseFactory::withoutBody()` after rendering the configured view, so a configured `HEAD` 404 keeps the rendered page headers and has no body. No private HTTP implementation or HTTP package change was introduced.

The HTTP 0.1.0 contract does not identify a route miss explicitly. A controller that returns exactly the router's same status, content type, body (or matching `HEAD` signature) cannot be distinguished and may receive the configured view. An explicit route-miss signal is a possible future HTTP contract; it was not implemented here.

### Regression evidence

Before the middleware change, the new integration regressions ran on the rejected baseline and failed in six scenarios: controller JSON 404, controller-selected view 404, `empty(404)`, missing-route `HEAD`, custom plain-text 404, and controller-generated `HEAD` 404. Result: 8 tests, 27 assertions, 6 failures.

After correction, the suite verifies:

- JSON 404 body, content type, content length, `Cache-Control`, `Vary`, request ID, and custom headers remain intact.
- A controller-selected view and `empty(404)` remain unchanged.
- A router-miss `GET` receives the configured page; router-miss `HEAD` remains bodyless and carries the configured page's content length.
- A custom plain-text 404 with a different body remains unchanged.
- A custom controller 404 returned to `HEAD` remains bodyless with its original content type, content length, and headers.
- The application behaves as before when no `notFoundView` is configured, and non-404 responses remain unchanged.
- A missing configured not-found view is not checked during boot and produces HTTP's generic 500 response on a route miss; this remains a documented limitation.
- The web demo's `/products/999` keeps Products active while rendering the product-specific 404.

The final local `composer check` passed with 51 tests and 110 assertions; one symlink test was skipped on this Windows host. The integration tests, built-in SAPI checks, and CI provide the remaining coverage.

## Documentation notes N1–N6

- **N1, Fibers:** `README.md`, `docs/ARCHITECTURE.md`, and `docs/SECURITY.md` state that templates must not suspend Fibers. An abandoned suspended render can keep the renderer locked with buffers open, and output from another context can contaminate a resumed render. `Fiber::throw()` cleaned up in the cancellation cases tested; concurrent rendering remains unsupported.
- **N2, output buffering:** the README and security guide limit detection claims to changes observable in the buffer stack. They call out `ob_clean()`, closing and reopening a buffer at the same level, PHP's limits on non-removable buffers, and the rule that templates must not manipulate buffers directly.
- **N3, nested exceptions:** `docs/VIEWS.md` distinguishes top-level `ViewNotFoundException` from template-time `RenderingException` and documents access to the original cause through `getPrevious()`.
- **N4, components:** `docs/COMPONENTS.md` explains that partials receive only explicit data, components receive their caller's `RenderContext`, and properties/slots do not isolate context data or form a security boundary.
- **N5, JavaScript data:** README, security, and view guidance reserve `javascriptData()` for an appropriate JavaScript value position, require `attribute()` as well for JSON in an HTML attribute, and explain the special `__proto__` behavior when JSON is interpreted as an object literal.
- **N6:** README and security docs record that a missing configured not-found view can result in a 500 and that logical-name comparison can render the same file twice through case variants on case-insensitive filesystems. The web entry point sets `display_errors=0` and `log_errors=1` locally; no global PHP or XAMPP configuration was changed.

## Homologation

| Check | Result |
|---|---|
| `composer check` on PHP 8.5.13 | Passed: metadata validation, 63 PHP files linted, 51 tests / 110 assertions (1 local symlink skip), PHPStan with no errors, locked Composer audit with no advisories, Quick Start/demo checks |
| Regression demonstration | Six relevant failures on baseline; all corrected regression cases pass on the candidate |
| PHP built-in SAPI | Passed: required routes, `/products/1`, `/products/999`, CSS and escaping; router and controller 404 variants; `HEAD` body/header semantics; generic redacted 500 |
| Isolated Apache | `httpd -t` reported `Syntax OK`; 17 route, response-contract, `HEAD`, escaping, and CSS checks passed with `DocumentRoot` at `examples/web/public` |
| Independent README consumer | Passed with public `gouveatech/core:0.1.0` and `gouveatech/http:0.1.0` from Packagist; no path repository or local Core/HTTP replacement |
| GouveaTech Code Audit | 0 findings across 13 changed files |
| Candidate Git metadata audit | 0 findings; authorized Angelo Gouvea author and committer; no AI co-author or signature |
| Candidate CI | [Run 50176068282](https://github.com/gouveatech/mvc/actions/runs/50176068282): success, all 12 jobs passed, including PHP 8.1–8.5 on Ubuntu and Windows, README Quick Start, and Code Audit/Git metadata |

The isolated Apache configuration, logs, and process were temporary and have been removed. No shared Apache/XAMPP configuration was modified. Core, HTTP, and other libraries were not modified. No tag, GitHub Release, or Packagist publication was created; those actions are outside this mission.

## Remaining limits

- A custom response that exactly matches the HTTP router's current 404 signature can be treated as a route miss; HTTP 0.1.0 has no explicit marker.
- An invalid `notFoundView` is not rejected at boot and can turn a route miss into the HTTP layer's generic 500 response.
- Fiber suspension/abandonment, undetectable output-buffer manipulations, trusted executable templates, and the rendering/helper constraints listed under N1–N5 remain as documented.
- A logical view and layout name that differ only by case can resolve to the same file on a case-insensitive filesystem; the current self-layout guard compares names textually.
