# Controllers

Controllers are ordinary application classes. They do not extend an MVC base class. Register each controller with Core and declare it in HTTP using `ControllerAction`; route input cannot choose a class or method.

```php
$http = new HttpServiceProvider(
    configureRoutes: static function (Router $router, Container $container): void {
        $container->bind(ProductController::class);
        $router->get('/products/{id}', new ControllerAction(ProductController::class, 'show'))
            ->whereNumber('id')
            ->name('products.show');
    },
);
```

HTTP resolves the controller service through Core and calls the action with a `ServerRequestInterface` and a string-keyed route-parameter array. Controllers should obtain use-case services through constructor injection, validate request data, and pass prepared values to presentation code.

`MvcServiceProvider` registers `ControllerResponder`. Constructor-inject it into controllers to create HTTP responses:

```php
return $this->responses->view('products.show', ['product' => $product]);
return $this->responses->viewWithoutLayout('email.preview', $data, 202, ['X-Preview' => 'yes']);
return $this->responses->html('<p>Trusted application markup</p>', 200, ['X-Example' => 'yes']);
return $this->responses->json(['status' => 'ok'], 200);
return $this->responses->redirect('/account', 303);
return $this->responses->empty(204);
```

`view()` accepts a logical view name, string-keyed data, status, headers, and an optional layout name. A `null` layout uses the configured default. Use `viewWithoutLayout()` to explicitly omit the default layout. HTML strings passed to `html()` are trusted application output; escape any untrusted content before including it.

The responder delegates to HTTP's `ResponseFactory`. HTTP continues to own error handling and response emission. In production mode its error middleware returns a generic public error response; configure an application-owned reporter for private diagnostics.
