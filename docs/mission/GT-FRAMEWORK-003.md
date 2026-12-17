# GT-FRAMEWORK-003 - MVC Layer Implementation

## Status

The MVC candidate is published on `main`, all candidate CI jobs passed, and the repository is ready for the independent review requested by the mission. This mission did not authorize a tag, GitHub Release, or Packagist publication; none was created.

## Candidate and CI

- Repository: [gouveatech/mvc](https://github.com/gouveatech/mvc)
- Candidate commit: [`1644e4a5f38570471c378924ff0cb1f8c99f8cc2`](https://github.com/gouveatech/mvc/commit/1644e4a5f38570471c378924ff0cb1f8c99f8cc2)
- Branch: `main`
- CI run: [run 1](https://github.com/gouveatech/mvc/actions/runs/50164517115) - success; all 12 jobs passed.
- CI coverage: PHP 8.1, 8.2, 8.3, 8.4, and 8.5 on Ubuntu and Windows; independent README Quick Start consumer; GouveaTech Code Audit and Git metadata audit.
- Code Audit and Git metadata CI jobs passed. The candidate commit author and committer are Angelo Gouvea using the authorized GouveaTech identity. No co-author or sign-off trailers were present.

## Architecture and public API

The package is `gouveatech/mvc`, namespace `GouveaTech\Mvc`, MIT licensed, and supports PHP `>=8.1 <8.6`.

- Core owns the application lifecycle, provider ordering, and container. `MvcServiceProvider` depends on `gouveatech.http`, registers MVC services as application instances, and may add a configured 404 view middleware.
- HTTP owns routes, controller resolution, PSR-7 responses, error handling, and SAPI emission. Applications declare controllers through `ControllerAction`; request values do not select PHP classes or methods.
- Controllers are ordinary application classes without a required base class. `ControllerResponder` delegates HTML, JSON, redirect, and empty responses to HTTP's `ResponseFactory` and offers view rendering with explicit status, headers, and layout selection.
- `ViewRendererInterface`, `ViewRenderer`, `MvcConfiguration`, and `RenderContext` provide confined PHP view rendering, explicit data access, layouts, sections, partials, components, and output helpers.
- `ViewPathResolver` maps logical dotted names to `.php` files under configured canonical roots. Escaping is context-specific through `text()`, `attribute()`, `urlAttribute()`, and `javascriptData()`.
- `RenderSession` keeps sections, recursion tracking, and depth per top-level render. `RenderCoordinator` rejects overlapping render calls from different Fibers because PHP output buffers are shared.

Runtime requirements are public `gouveatech/core ^0.1.0`, `gouveatech/http ^0.1.0`, `psr/http-message ^2.0`, `psr/http-server-handler ^1.0`, and `psr/http-server-middleware ^1.0`. PHPUnit and PHPStan are development-only dependencies. The lock file resolves Core and HTTP from their public Packagist releases; there are no path repositories or copied dependency sources.

## Documentation and examples

The repository includes public English documentation for architecture, controllers, views, layouts, components, security, and the threat model. `CHANGELOG.md` remains `Unreleased` until publication is separately authorized.

`examples/quick-start.php` is executable. The README's PHP example and view are extracted into an independent temporary Composer consumer by `scripts/check-readme-quick-start.php`. That consumer installed public Core and HTTP v0.1.0 from Packagist and ran the example successfully; the current MVC source was loaded as the package under test, without a path repository or local Core/HTTP substitute.

`examples/web` is a synthetic, in-memory application with no database. It demonstrates the six requested routes, plus a synthetic error route, a configured 404 page, shared layout, sections, partials, components, escaping, and JSON.

## Validation evidence

### Local Composer and PHP checks

On PHP 8.5.13, the final `composer check` passed:

- `composer validate --strict` passed.
- PHP lint passed for 61 PHP files.
- PHPUnit passed 43 tests and 69 assertions; the symlink-escape test was skipped locally because this Windows environment did not permit creating a symlink.
- Maximum-level PHPStan reported no errors.
- `composer audit --locked` reported no security advisories.
- The executable Quick Start and PHP built-in SAPI integration demo passed.
- GouveaTech Code Audit scanned 83 candidate-tree text files with zero findings. Git metadata audit found no authorship or trailer findings.

GitHub Actions completed all five PHP versions on both operating systems. The PHP 8.1 Ubuntu and Windows job logs show 43 tests and 70 assertions, including the symlink regression; the matrix and both extra jobs all concluded successfully.

### SAPI integration

The PHP built-in server exercised the home, about, product list, product detail, contact, health JSON, missing-page 404, synthetic 500, and static CSS paths. Status codes and HTML, JSON, plain-text, and CSS content types were checked. The contact input was escaped, the 404 path rendered, and the public 500 body did not reveal the synthetic exception.

### Isolated Apache

An isolated Apache 2.4 instance passed `httpd -t` and served the demo with `DocumentRoot` set to `examples/web/public`. All nine route/static checks passed with expected status, content type, rendered content, and error redaction. The temporary config, logs, and process were removed afterward. The shared Apache/XAMPP configuration and `C:\xampp\htdocs\.htaccess` were not modified. The local PHP configuration logged an unrelated startup warning that its cURL extension was unavailable; it did not affect these requests.

## Security contracts and remaining limits

- PHP templates are trusted executable application code, not a sandbox. Do not accept user-uploaded templates or derive view names from request data.
- The renderer does not auto-escape. Escape each untrusted value for its output context. No CSS escaper or general HTML sanitizer is supplied.
- Sections, returned component markup, and component slots are trusted markup. Component properties remain ordinary data and must be escaped by the component.
- Partials receive only explicitly supplied data. They do not inherit their parent view's data.
- One optional outer layout is supported; nested layouts are not implemented. Repeated section names use the last definition.
- Output buffering detects common imbalance and preserves the caller's existing buffers in tested cases. Templates must not manipulate buffers directly; PHP cannot prevent trusted template code from repeatedly closing buffers it does not own.
- A shared renderer rejects interleaving across Fibers. A Fiber must not suspend while rendering.
- Authentication, authorization, persistence, sessions, CSRF, CMS, administrative UI, and business validation remain application responsibilities.

## Final state

The candidate implementation and documentation are pushed to `main` at the SHA above. Candidate CI is fully approved. The package is ready for the focused independent review; release and Packagist publication remain outside this mission.
