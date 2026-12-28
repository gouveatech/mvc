# GouveaTech MVC

PHP-native MVC and trusted-template rendering infrastructure for applications built with the GouveaTech Framework. Version `v0.2.0` is the source-available release, supporting PHP 8.1 through 8.5. The published `v0.1.0` release remains under its original MIT terms.

## Requirements

- PHP `>=8.1 <8.6` (PHP 8.1 through 8.5)
- Composer 2
- `gouveatech/core` `^0.2.0`
- `gouveatech/http` `^0.2.0`
- `psr/http-message` `^2.0`
- `psr/http-server-handler` `^1.0`
- `psr/http-server-middleware` `^1.0`
- MIT + Commons Clause 1.0 + GouveaTech Commercial Integration and Attribution Addendum 1.0

## Installation

Install the stable release from Packagist with Composer:

```sh
composer require gouveatech/mvc:^0.2.0
```

Composer resolves Core, HTTP, and the PSR-7 message and PSR-15 handler/middleware contracts from Packagist. This package does not use a path repository or a local copy of those dependencies.

## Quick start

This complete example registers HTTP routes and MVC services before boot, resolves the request factory through Core, dispatches a PSR-7 request, and shuts the application down. The snippet is extracted and executed against the published Core and HTTP packages by `php scripts/check-readme-quick-start.php`.

<!-- quick-start:begin -->
```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Application\ApplicationState;
use GouveaTech\Core\Container\Container;
use GouveaTech\Http\Provider\HttpServiceProvider;
use GouveaTech\Http\Routing\ControllerAction;
use GouveaTech\Http\Routing\Router;
use GouveaTech\Mvc\Controller\ControllerResponder;
use GouveaTech\Mvc\Provider\MvcServiceProvider;
use GouveaTech\Mvc\View\MvcConfiguration;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HomeController
{
    public function __construct(private readonly ControllerResponder $responses)
    {
    }

    /** @param array<string, string> $parameters */
    public function index(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responses->view('home', ['title' => 'GouveaTech MVC is ready']);
    }
}

$application = new Application();
$http = new HttpServiceProvider(
    configureRoutes: static function (Router $router, Container $container): void {
        $container->bind(HomeController::class);
        $router->get('/', new ControllerAction(HomeController::class, 'index'));
    },
);
$application->registerProvider($http);
$application->registerProvider(new MvcServiceProvider(
    new MvcConfiguration([__DIR__ . '/views']),
));

try {
    $application->boot();
    $factory = $application->container()->get(ServerRequestFactoryInterface::class);
    if (!$factory instanceof ServerRequestFactoryInterface) {
        throw new RuntimeException('The HTTP request factory is not registered.');
    }

    $response = $http->kernel()->handle($factory->createServerRequest('GET', '/'));
    $response->getBody()->rewind();
    echo $response->getBody()->getContents();
} finally {
    if ($application->state() === ApplicationState::RUNNING) {
        $application->shutdown();
    }
}
```
<!-- quick-start:end -->

The accompanying view at `views/home.php` is:

<!-- quick-start-view:begin -->
```php
<h1><?= $context->text($context->get('title')) ?></h1>
```
<!-- quick-start-view:end -->

For an executable copy with a local view, run `php examples/quick-start.php` after `composer install`. The broader synthetic web application is documented in [`examples/web`](examples/web/README.md).

## Delivered functionality

- `ViewRendererInterface` and `ViewRenderer` render logical names to strings with an explicit `RenderContext`.
- `MvcConfiguration` defines view roots, an optional default layout and 404 view, a template-depth limit, and an explicit component registry.
- `ControllerResponder` builds HTML, JSON, redirect, and empty PSR-7 responses through HTTP's `ResponseFactory`, including caller-selected status codes and headers.
- `MvcServiceProvider` registers the renderer and presentation services with Core and can add a configured 404 view middleware.
- PHP layouts, named sections, explicitly scoped partials, and registered presentation components use the same confined view resolver.
- Text, HTML-attribute, HTTP(S)/relative URL-attribute, and JavaScript-data helpers are separate. There is no CSS escaping helper or automatic escaping.
- Each render has its own context and sections. Recursive templates/components and excessive nesting are rejected. PHP output buffers are process-global, so a shared renderer rejects interleaving across Fibers. Templates must not suspend a Fiber: an abandoned suspended render can keep the renderer locked and its buffers open, and output from another context can contaminate a resumed render. This is not concurrent-rendering support.

Controllers are ordinary application classes; there is no required base class. Register a controller in Core and reference its service ID and method in HTTP's `ControllerAction`. Request values do not select controller classes or methods. Templates receive `$context`; they do not receive or locate the service container.

## Template example

```php
<?php

$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title'));
});
?>
<h1><?= $context->text($context->get('title')) ?></h1>
<?= $context->partial('partials.notice', ['message' => 'Saved']) ?>
```

Partials receive only the data passed to `partial()`. Layouts can read page sections with `sectionContent()` and insert the rendered page with `content()`. See [Views](docs/VIEWS.md) and [Layouts](docs/LAYOUTS.md) for the full contract.

## Contracts and limitations

- View names are logical dotted names such as `pages.home`; the resolver adds `.php` and only opens files below configured, existing roots. Templates are trusted PHP code. Never derive a view name from request input or allow end users to upload PHP templates.
- A render has one optional outer layout. Nested layouts are not implemented. Sections are local to that render, and the last definition of a section name wins.
- Partials do not inherit parent data. Pass every value they need explicitly.
- Component instances are application-owned and explicitly registered. Components receive the caller's `RenderContext` and can read its data; properties and slots are not an isolation boundary. Slot strings are trusted application-generated markup and must not contain unescaped user data.
- Templates must not manipulate PHP output buffers directly. The renderer detects changes observable in the output-buffer stack, but same-level operations such as `ob_clean()` or closing and reopening a buffer can hide changes. PHP restrictions on non-removable buffers also limit cleanup.
- `text()` and `attribute()` escape scalar values for quoted HTML text and attribute contexts. `urlAttribute()` validates a URL before attribute escaping. `javascriptData()` encodes data for an appropriate JavaScript value position; it is not a sanitizer for JavaScript source or HTML attributes. For JSON in an HTML attribute, compose `attribute(javascriptData($value))`. JSON interpreted as a JavaScript object literal has special `__proto__` behavior; do not treat this helper as a universal serializer for attacker-controlled object keys.
- The configured `notFoundView` recognizes the HTTP router's current `text/plain; charset=utf-8` 404 signature. HTTP 0.2.0 has no explicit route-miss marker: an identical controller 404 can be replaced, including its extra headers. For `HEAD`, any matching 404 with an empty body and `Content-Length: 9` can be mistaken for a route miss. Headers added to the router response by later middleware may not survive replacement. A missing configured view is not checked at boot and can turn a route miss into a generic 500 response.
- For a non-`HEAD` 404 with that exact content type, checking a seekable body of exactly nine bytes can leave its cursor at the end, even when its text does not match `Not Found` (O1). HTTP rewinds seekable response bodies before emission. Application code that reads such a body with `getContents()` before emission must rewind it first.
- `ControllerResponder` passes response creation to HTTP. HTTP's request routing, error handling, and response-emission limitations remain in force.
- No database, persistence, authentication, authorization, sessions, CSRF handling, form submission, CMS, administrative UI, or JavaScript framework is included.

See [Architecture](docs/ARCHITECTURE.md), [Controllers](docs/CONTROLLERS.md), [Views](docs/VIEWS.md), [Layouts](docs/LAYOUTS.md), [Components](docs/COMPONENTS.md), [Security](docs/SECURITY.md), and [Threat Model](docs/THREAT-MODEL.md).

## Development checks

```sh
composer install
composer check
composer validate --strict
composer audit --locked
php scripts/check-readme-quick-start.php
```

`composer check` runs metadata validation, PHP lint, PHPUnit, maximum-level PHPStan, the locked Composer audit, the executable example, and real requests through PHP's built-in SAPI. The GitHub Actions workflow covers PHP 8.1 through 8.5 on Ubuntu and Windows and audits source text and Git metadata.

## License and security

Starting with `v0.2.0`, this package is source-available under the MIT License,
Commons Clause 1.0 and GouveaTech Commercial Integration and Attribution
Addendum 1.0. The terms permit free use, modification and integration in
commercial software and SaaS, while restricting sale of the library itself or
a substantially equivalent derivative. Retain the included copyright,
license and attribution notices. This combined license is not approved by the
Open Source Initiative.

The published `v0.1.0` release remains under its original MIT terms. See
[LICENSE](LICENSE) for the complete terms for this version. Report security
issues using the process in [SECURITY.md](SECURITY.md).
