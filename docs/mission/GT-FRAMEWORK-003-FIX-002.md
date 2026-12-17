# GT-FRAMEWORK-003-FIX-002: final MVC correction

Date: 2026-12-17

Repository: `gouveatech/mvc`

Previous approved code candidate: `8978212bd83e3c0b2b4f7762837eae6f34b436f1`

Pre-mission audited branch head: `7ccb0cc4709d4fe4f5813a9be37d686c6d1eec68`

Corrected code candidate: `d525baa2c60eb856fbd7e8650863b3d10c88ad3e`

## R1: preserve non-seekable response streams

`NotFoundViewMiddleware` now checks that a `GET` response body is seekable and exactly nine bytes before converting it to a string to compare it with `Not Found`. Non-seekable bodies are not inspected or consumed. The existing `HEAD` classification remains unchanged. The middleware still replaces the standard router 404 and preserves custom response status, body, and headers when the response does not match that signature.

Only `src/Middleware/NotFoundViewMiddleware.php` changed under `src/` relative to the previously approved code candidate. Core, HTTP, other libraries, dependencies, and package configuration were not changed.

### Regression evidence

The four focused regressions failed against the original middleware before the correction:

| Case | Before correction | Corrected behavior |
|---|---|---|
| Non-seekable stream containing the exact `Not Found` text | Incorrectly classified and replaced | Body and custom headers preserved |
| Non-seekable custom text with nine bytes | Stream consumed; returned body empty | Body and custom headers preserved |
| Seekable stream already consumed by four bytes | Classifier advanced cursor to end | Cursor remains at four; body remains readable |
| Seekable custom text response | Classifier advanced cursor to end | Cursor remains at its original position; response preserved |

The full PHPUnit suite, including the existing B1 regressions, passed with 55 tests and 133 assertions. One symlink test was skipped because this Windows host does not permit creating symbolic links.

The SAPI demo passed, including the five demo endpoints and `/products/999` with Products still highlighted. It also exercised the router-default response, controller-owned 404 variants, and `HEAD` behavior.

## R2 and R3: HTTP 0.1.0 limitations documented

`README.md` and `docs/SECURITY.md` now state that a custom `HEAD` 404 with an empty body and `Content-Length: 9` can match the router's current default 404 signature when the content type also matches. No additional heuristic was added, and the HTTP package was not changed.

The documents also state that a custom response with the exact default 404 signature can be replaced, and that additional headers inserted by middleware after the router response may not be copied to the replacement view response. These remain limitations of the HTTP 0.1.0 contract.

## Homologation

| Check | Result |
|---|---|
| `composer check` on PHP 8.5.13 | Passed: Composer metadata, 63 PHP files linted, 55 tests / 133 assertions (1 local symlink skip), PHPStan without errors, locked Composer audit with no advisories, and SAPI demo |
| `composer validate --strict` | Passed |
| `composer audit --locked` | Passed: no security vulnerability advisories found |
| Independent README Quick Start | Passed in a temporary directory outside the repository; installed public Core and HTTP `v0.1.0` from Packagist and verified both installed versions |
| GouveaTech Code Audit | 0 findings across 4 changed files |
| Candidate Git metadata audit | 0 findings; authorized Angelo Gouvea author and committer; no AI co-author or signature |
| Candidate CI | [Run 50184544063](https://github.com/gouveatech/mvc/actions/runs/50184544063): success, all 12 jobs passed, including PHP 8.1–8.5 on Ubuntu and Windows, public Quick Start, and Code Audit/Git metadata |

## Remaining limitations

- A custom `HEAD` 404 with the matching status, content type, empty body, and `Content-Length: 9` can be mistaken for a router miss.
- A custom response with the exact router 404 signature can be replaced. Headers added later by middleware may not be preserved by that replacement.
- These are HTTP 0.1.0 contract limitations; explicit route-miss metadata is outside this mission.

The corrected candidate is published on `main` for the requested focused independent revalidation. No tag, GitHub Release, or Packagist publication was created.
