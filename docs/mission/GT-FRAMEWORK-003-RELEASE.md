# GT-FRAMEWORK-003-RELEASE: MVC v0.1.0

Date: 2026-12-17 (America/Sao_Paulo)

Repository: `gouveatech/mvc`

Approved code candidate: `d525baa2c60eb856fbd7e8650863b3d10c88ad3e`

Audited `src/` tree: `e48391b29df6398c50327c5d813a6f8ed4275e83`

Audited `tests/` tree: `a8e42d9452754cd7a85036ce7bc2471b5f0f5bbe`

Release documentation commit and tag target: `2ffd4d3ca38def00668e1c0c5ff09bd64bae400c`

## GitHub publication

- Annotated tag: `v0.1.0`
- Tag object SHA: `ac48f2bee9910bd20c3915a63ea5c6202e570a46`
- Tag target: `2ffd4d3ca38def00668e1c0c5ff09bd64bae400c`
- GitHub Release: [GouveaTech MVC v0.1.0](https://github.com/gouveatech/mvc/releases/tag/v0.1.0), published as stable and latest on 2026-12-17 at 21:36:27 America/Sao_Paulo.
- The public source archive for the tag returned HTTP 200.

The tag points to the documentation-only release commit. The `src/` and `tests/` trees match the independently audited candidate exactly.

## Packagist publication

- Package: [gouveatech/mvc](https://packagist.org/packages/gouveatech/mvc)
- Stable version `v0.1.0` is available.
- Packagist source and dist both resolve to `2ffd4d3ca38def00668e1c0c5ff09bd64bae400c`, the target of tag `v0.1.0`.
- Packagist metadata reports the MIT license, PHP `>=8.1 <8.6`, Core and HTTP `^0.1.0`, and the declared PSR-7/PSR-15 requirements.
- The active GitHub webhook for `packagist.org` subscribes to push and repository-advisory events.
- The package was initially absent and required manual submission by the repository owner. The owner completed registration; no credentials were requested.

## Pre-release quality and CI

| Check | Result |
|---|---|
| `composer check` on PHP 8.5.13 | Passed: metadata validation, 63 PHP files linted, 55 tests / 133 assertions (one local symlink skip), PHPStan without errors, locked audit without advisories, and SAPI demo |
| `composer validate --strict` | Passed |
| `composer audit --locked` | Passed: no security vulnerability advisories found |
| README Quick Start before tag | Passed from the final README in an independent temporary consumer with public Core and HTTP `v0.1.0` |
| GouveaTech Code Audit | 0 findings across the 4 release-documentation files |
| Git authorship and metadata audit | 0 findings across the 3 commits after the approved code candidate; authorized Angelo Gouvea identity, no AI co-author or signature |
| Release commit CI | [Run 50192938972](https://github.com/gouveatech/mvc/actions/runs/50192938972): all 12 jobs passed, including PHP 8.1–8.5 on Ubuntu and Windows, Quick Start, and Code Audit/Git metadata |

One PHPUnit symlink test was skipped locally because the Windows host does not permit creating symbolic links. The Windows and Ubuntu CI matrix passed all jobs.

## Independent public-package homologation

A new temporary project outside the repository ran:

```sh
composer require gouveatech/mvc:0.1.0
```

Composer installed the public dist archives and verified:

| Package | Version | Git reference |
|---|---|---|
| `gouveatech/mvc` | `v0.1.0` | `2ffd4d3ca38def00668e1c0c5ff09bd64bae400c` |
| `gouveatech/core` | `v0.1.0` | `e03116a64232126ba6fedffca6709a9e9142c47c` |
| `gouveatech/http` | `v0.1.0` | `caa27f3def185970f5f816efff54e8eaab0c6091` |

The consumer had no path repositories or development dependencies. PSR-4 autoloading resolved MVC, Core, and HTTP classes. The exact Quick Start and view extracted from the installed package's README ran and rendered “GouveaTech MVC is ready”.

The packaged web example then passed 14 real HTTP checks through PHP's built-in SAPI. Coverage included application boot, controllers, views, layouts, components, escaping, JSON, CSS, the configured 404, controller-owned JSON/empty/view/text 404 responses, `/products/999` with Products active, `HEAD` without a response body, and a generic safe 500.

A second PHP SAPI consumer using the installed public packages preserved both the exact `Not Found` body and a custom nine-byte body from non-seekable streams, along with their custom headers.

No vulnerability advisories were reported during the Composer checks or installation.

The local Composer executable emitted an outdated-version notice. No package advisories were reported, and the host Composer installation was not changed in this release mission.

## Security configuration and known limitations

Private Vulnerability Reporting is disabled for the GitHub repository. `SECURITY.md` directs reporters to contact the owner privately when that feature is unavailable. No repository security settings were changed during this mission.

The following HTTP 0.1.0 limitations remain documented in the README and security guide:

- **R2:** A custom `HEAD` 404 with the matching content type, empty body, and `Content-Length: 9` can be mistaken for a router miss.
- **R3:** A custom 404 with the exact router signature can be replaced. Extra headers on that response, including headers added by later middleware, may not survive replacement.
- **O1:** Classifying a seekable, non-`HEAD` 404 body of exactly nine bytes can leave its cursor at the end, even when its text differs from `Not Found`. HTTP rewinds seekable bodies before emission; application code reading the body first must rewind it.
- A configured not-found view is not validated at boot; a missing view can result in HTTP's generic 500 response on a route miss.

## Final status

`gouveatech/mvc v0.1.0` is published on GitHub and Packagist. The published version matches the approved code candidate, its dependencies resolve to the public Core and HTTP `v0.1.0` packages, CI passed, and installation and runtime behavior were verified using the public package in an independent consumer.
