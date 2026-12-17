# Architecture

## Boundaries

- **Core** owns application lifecycle, provider ordering, the dependency container, and application configuration.
- **HTTP** owns PSR-7/PSR-15 dispatch, route declarations, controller resolution, response factories, SAPI requests, and emission.
- **MVC** owns the application-facing response helper, logical view resolution, trusted PHP rendering, render context, sections, partials, and presentation components.
- Application controllers coordinate use cases and prepare data. Views render that data and do not access Core's container.

MVC does not add another router or controller resolver. Routes name an explicit `ControllerAction` service ID and method. The method receives the PSR request and route-parameter array supplied by HTTP.

## Provider and request flow

Register `HttpServiceProvider` and `MvcServiceProvider` before `Application::boot()`. MVC declares `gouveatech.http` as a provider dependency, obtains HTTP's `ResponseFactory` and `MiddlewareQueue`, registers its services as application instances, and optionally appends a 404 view middleware. Core registers providers before boot, so the dependency is honored even if MVC is registered first.

HTTP resolves the route's configured controller through Core. A controller calls `ControllerResponder`, which renders a view and delegates response creation to HTTP. In a SAPI front controller, HTTP creates the request, dispatches the route and middleware, and emits the response. Core's HTTP work unit is owned by HTTP.

## State and lifetimes

The provider registers immutable configuration, path resolver, component registry, escaper, coordinator, renderer, and responder as application instances. Each top-level render creates a `RenderSession`, and each template invocation receives its own `RenderContext`; sections, recursion stacks, and depth are cleared when rendering ends. Templates cannot replace the context by supplying a `context` data key because data is not extracted into local variables.

PHP output buffers are shared by the process rather than isolated per Fiber. A reentrant coordinator permits nested renders in the same execution context and rejects overlapping renders from a different Fiber or the main context. Use one application per process and do not suspend a Fiber while rendering. An abandoned suspended Fiber can keep the renderer locked with buffers open; if resumed after another context writes output, that output can enter the render. Cancellation with `Fiber::throw()` cleaned up in the tested cases, but concurrent rendering remains unsupported.

## Deliberate limits

The renderer uses trusted PHP templates, one optional outer layout, explicit partial data, and registered component instances. It has no template language, nested layout chain, persistence, or application service locator. See [Views](VIEWS.md), [Layouts](LAYOUTS.md), and [Threat Model](THREAT-MODEL.md).
