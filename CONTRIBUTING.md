# Contributing

## Development setup

- PHP 8.1 through 8.5 and Composer 2 are supported.
- Install locked dependencies with `composer install`.
- Run `composer check` before proposing a change.
- For the independent README Quick Start check, run `php scripts/check-readme-quick-start.php`.
- The web example uses synthetic in-memory data and PHP's built-in server; it does not require a database.

## Change scope

Keep changes focused on MVC. Use the public Core and HTTP contracts, preserve PHP 8.1 compatibility, and do not add path repositories or copy dependency code. Add tests for public behavior and security boundaries. Document known limitations rather than implying unsupported behavior.

## Pull requests

Describe the behavior changed, the tests run, and any limitation that remains. Do not include real customer data, secrets, generated vendor files, AI co-authorship, or sign-off trailers.
