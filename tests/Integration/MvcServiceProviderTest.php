<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Tests\Integration;

use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Container\Container;
use GouveaTech\Http\Provider\HttpServiceProvider;
use GouveaTech\Http\Routing\ControllerAction;
use GouveaTech\Http\Routing\Router;
use GouveaTech\Mvc\Controller\ControllerResponder;
use GouveaTech\Mvc\Provider\MvcServiceProvider;
use GouveaTech\Mvc\Tests\Support\TemporaryDirectory;
use GouveaTech\Mvc\View\MvcConfiguration;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

final class NonSeekableIntegrationStream implements StreamInterface
{
    private int $position = 0;

    private bool $closed = false;

    public function __construct(private readonly string $contents)
    {
    }

    public function __toString(): string
    {
        try {
            return $this->getContents();
        } catch (\Throwable) {
            return '';
        }
    }

    public function close(): void
    {
        $this->closed = true;
    }

    public function detach(): mixed
    {
        $this->closed = true;
        return null;
    }

    public function getSize(): ?int
    {
        return $this->closed ? null : strlen($this->contents);
    }

    public function tell(): int
    {
        $this->assertOpen();
        return $this->position;
    }

    public function eof(): bool
    {
        return $this->closed || $this->position >= strlen($this->contents);
    }

    public function isSeekable(): bool
    {
        return false;
    }

    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        throw new RuntimeException('This integration stream is not seekable.');
    }

    public function rewind(): void
    {
        throw new RuntimeException('This integration stream is not seekable.');
    }

    public function isWritable(): bool
    {
        return false;
    }

    public function write(string $string): int
    {
        throw new RuntimeException('This integration stream is not writable.');
    }

    public function isReadable(): bool
    {
        return !$this->closed;
    }

    public function read(int $length): string
    {
        $this->assertOpen();
        if ($length < 0) {
            throw new RuntimeException('Read length must not be negative.');
        }

        $chunk = substr($this->contents, $this->position, $length);
        $this->position += strlen($chunk);
        return $chunk;
    }

    public function getContents(): string
    {
        return $this->read(strlen($this->contents) - $this->position);
    }

    public function getMetadata(?string $key = null): mixed
    {
        $metadata = ['seekable' => false, 'mode' => 'r'];
        return $key === null ? $metadata : ($metadata[$key] ?? null);
    }

    private function assertOpen(): void
    {
        if ($this->closed) {
            throw new RuntimeException('The integration stream is closed.');
        }
    }
}

final class IntegrationProbeController
{
    public function __construct(private readonly ControllerResponder $responder)
    {
    }

    /** @param array<string, string> $parameters */
    public function home(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->view('pages.home', ['title' => 'Public contracts']);
    }

    /** @param array<string, string> $parameters */
    public function json(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->json(['status' => 'ok'], 202, ['X-MVC' => 'active']);
    }

    /** @param array<string, string> $parameters */
    public function jsonNotFound(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->json(['error' => 'invoice_not_found', 'id' => 7], 404, [
            'Cache-Control' => 'no-store',
            'Vary' => 'Accept',
            'X-Request-Id' => 'request-404-json',
            'X-Mvc-Custom' => 'preserved',
        ]);
    }

    /** @param array<string, string> $parameters */
    public function viewNotFound(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->view('errors.controller', ['message' => 'Invoice 7 was not found'], 404, [
            'Cache-Control' => 'private, no-store',
            'X-Request-Id' => 'request-404-view',
        ]);
    }

    /** @param array<string, string> $parameters */
    public function emptyNotFound(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->empty(404, [
            'Cache-Control' => 'no-store',
            'X-Request-Id' => 'request-404-empty',
        ]);
    }

    /** @param array<string, string> $parameters */
    public function textNotFound(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->plainTextNotFound('This controller response is not the router default.', 'request-404-text');
    }

    /** @param array<string, string> $parameters */
    public function nonSeekableExactTextNotFound(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->nonSeekableNotFound('Not Found', 'request-404-non-seekable-exact');
    }

    /** @param array<string, string> $parameters */
    public function nonSeekableNineByteTextNotFound(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->nonSeekableNotFound('Not found', 'request-404-non-seekable-nine');
    }

    /** @param array<string, string> $parameters */
    public function seekableConsumedNotFound(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        $response = $this->plainTextNotFound('Previously consumed custom response body.', 'request-404-seekable-consumed');
        $response->getBody()->read(4);
        return $response;
    }

    /** @param array<string, string> $parameters */
    public function seekableCustomTextNotFound(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->plainTextNotFound('This seekable custom response must remain untouched.', 'request-404-seekable-custom');
    }

    private function plainTextNotFound(string $body, string $requestId): ResponseInterface
    {
        return $this->responder->html($body, 404, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Request-Id' => $requestId,
        ]);
    }

    private function nonSeekableNotFound(string $body, string $requestId): ResponseInterface
    {
        return $this->plainTextNotFound($body, $requestId)
            ->withBody(new NonSeekableIntegrationStream($body));
    }

    /** @param array<string, string> $parameters */
    public function headNotFound(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->json(['error' => 'head_resource_not_found'], 404, [
            'Cache-Control' => 'no-store',
            'X-Request-Id' => 'request-head-404',
        ]);
    }

    /** @param array<string, string> $parameters */
    public function failure(ServerRequestInterface $request, array $parameters): never
    {
        throw new RuntimeException('Synthetic integration failure must remain private.');
    }
}

final class MvcServiceProviderTest extends TestCase
{
    private TemporaryDirectory $views;

    protected function setUp(): void
    {
        $this->views = TemporaryDirectory::create();
        $this->views->writeView('pages.home', <<<'PHP'
<?php
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title'));
});
?>
<h1><?= $context->text($context->get('title')) ?></h1>
PHP);
        $this->views->writeView('layouts.app', '<title><?= $context->sectionContent("title") ?></title><?= $context->content() ?>');
        $this->views->writeView('errors.404', '<h1>Missing: <?= $context->text($context->get("path")) ?></h1>');
        $this->views->writeView('errors.controller', '<h1 id="controller-404"><?= $context->text($context->get("message")) ?></h1>');
    }

    protected function tearDown(): void
    {
        $this->views->remove();
    }

    public function testProviderOrderControllersResponsesAndRouterNotFoundViewUsePublicContracts(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $home = $this->request($httpProvider, $factory, 'GET', '/');
            self::assertSame(200, $home->getStatusCode());
            self::assertStringContainsString('<title>Public contracts</title>', $this->body($home));

            $notFound = $this->request($httpProvider, $factory, 'GET', '/not-found');
            self::assertSame(404, $notFound->getStatusCode());
            self::assertStringContainsString('Missing: /not-found', $this->body($notFound));

            $json = $this->request($httpProvider, $factory, 'GET', '/api');
            self::assertSame(202, $json->getStatusCode());
            self::assertSame('active', $json->getHeaderLine('X-MVC'));
            self::assertSame('{"status":"ok"}', $this->body($json));

            $failure = $this->request($httpProvider, $factory, 'GET', '/failure');
            self::assertSame(500, $failure->getStatusCode());
            self::assertSame('Internal Server Error', $this->body($failure));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testControllerJson404PreservesBodyContentTypeAndAllHeaders(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $response = $this->request($httpProvider, $factory, 'GET', '/api/not-found');

            self::assertSame(404, $response->getStatusCode());
            self::assertSame('{"error":"invoice_not_found","id":7}', $this->body($response));
            self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
            self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
            self::assertSame('Accept', $response->getHeaderLine('Vary'));
            self::assertSame('request-404-json', $response->getHeaderLine('X-Request-Id'));
            self::assertSame('preserved', $response->getHeaderLine('X-Mvc-Custom'));
            self::assertSame((string) strlen('{"error":"invoice_not_found","id":7}'), $response->getHeaderLine('Content-Length'));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testControllerView404KeepsItsSelectedViewAndHeaders(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $response = $this->request($httpProvider, $factory, 'GET', '/view-not-found');
            $body = $this->body($response);

            self::assertSame(404, $response->getStatusCode());
            self::assertStringContainsString('<h1 id="controller-404">Invoice 7 was not found</h1>', $body);
            self::assertStringNotContainsString('Missing: /view-not-found', $body);
            self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
            self::assertSame('request-404-view', $response->getHeaderLine('X-Request-Id'));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testControllerEmpty404RemainsEmpty(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $response = $this->request($httpProvider, $factory, 'GET', '/empty-not-found');

            self::assertSame(404, $response->getStatusCode());
            self::assertSame('', $this->body($response));
            self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
            self::assertSame('request-404-empty', $response->getHeaderLine('X-Request-Id'));
            self::assertFalse($response->hasHeader('Content-Type'));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testRouterHead404KeepsTheConfiguredPageHeadersAndEmptyBody(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $get = $this->request($httpProvider, $factory, 'GET', '/head-missing-route');
            $head = $this->request($httpProvider, $factory, 'HEAD', '/head-missing-route');

            self::assertSame(404, $head->getStatusCode());
            self::assertSame('', $this->body($head));
            self::assertSame($get->getHeaderLine('Content-Type'), $head->getHeaderLine('Content-Type'));
            self::assertSame($get->getHeaderLine('Content-Length'), $head->getHeaderLine('Content-Length'));
            self::assertStringContainsString('/head-missing-route', $this->body($get));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testControllerPlainText404WithDifferentBodyIsPreserved(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $response = $this->request($httpProvider, $factory, 'GET', '/text-not-found');

            self::assertSame(404, $response->getStatusCode());
            self::assertSame('This controller response is not the router default.', $this->body($response));
            self::assertSame('text/plain; charset=utf-8', $response->getHeaderLine('Content-Type'));
            self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
            self::assertSame('request-404-text', $response->getHeaderLine('X-Request-Id'));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testNonSeekableText404MatchingRouterBodyIsNotConsumedOrReplaced(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $response = $this->request($httpProvider, $factory, 'GET', '/non-seekable/exact');

            self::assertSame(404, $response->getStatusCode());
            self::assertFalse($response->getBody()->isSeekable());
            self::assertSame('text/plain; charset=utf-8', $response->getHeaderLine('Content-Type'));
            self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
            self::assertSame('request-404-non-seekable-exact', $response->getHeaderLine('X-Request-Id'));
            self::assertSame('Not Found', $this->body($response));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testNonSeekableNineByteText404RetainsItsBodyAndHeaders(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $response = $this->request($httpProvider, $factory, 'GET', '/non-seekable/nine');

            self::assertSame(404, $response->getStatusCode());
            self::assertFalse($response->getBody()->isSeekable());
            self::assertSame('text/plain; charset=utf-8', $response->getHeaderLine('Content-Type'));
            self::assertSame('9', $response->getHeaderLine('Content-Length'));
            self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
            self::assertSame('request-404-non-seekable-nine', $response->getHeaderLine('X-Request-Id'));
            self::assertSame('Not found', $this->body($response));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testPreviouslyConsumedSeekable404StreamRemainsReadable(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $response = $this->request($httpProvider, $factory, 'GET', '/seekable/consumed');

            self::assertSame(404, $response->getStatusCode());
            self::assertTrue($response->getBody()->isSeekable());
            self::assertSame(4, $response->getBody()->tell());
            self::assertSame('request-404-seekable-consumed', $response->getHeaderLine('X-Request-Id'));
            self::assertSame('Previously consumed custom response body.', $this->body($response));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testSeekableCustomText404DoesNotGetConsumedByClassification(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $response = $this->request($httpProvider, $factory, 'GET', '/seekable/custom');

            self::assertSame(404, $response->getStatusCode());
            self::assertTrue($response->getBody()->isSeekable());
            self::assertSame(0, $response->getBody()->tell());
            self::assertSame('request-404-seekable-custom', $response->getHeaderLine('X-Request-Id'));
            self::assertSame('This seekable custom response must remain untouched.', $this->body($response));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testHeadController404PreservesItsHeadersAndEmptyBody(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication();

        try {
            $get = $this->request($httpProvider, $factory, 'GET', '/head-not-found');
            $head = $this->request($httpProvider, $factory, 'HEAD', '/head-not-found');

            self::assertSame(404, $head->getStatusCode());
            self::assertSame('', $this->body($head));
            self::assertSame('application/json; charset=utf-8', $head->getHeaderLine('Content-Type'));
            self::assertSame($get->getHeaderLine('Content-Length'), $head->getHeaderLine('Content-Length'));
            self::assertSame('no-store', $head->getHeaderLine('Cache-Control'));
            self::assertSame('request-head-404', $head->getHeaderLine('X-Request-Id'));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testCustom404sAndRouterDefaultRemainUnchangedWithoutNotFoundView(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication(notFoundView: null);

        try {
            $custom = $this->request($httpProvider, $factory, 'GET', '/api/not-found');
            $missing = $this->request($httpProvider, $factory, 'GET', '/not-found');

            self::assertSame(404, $custom->getStatusCode());
            self::assertSame('{"error":"invoice_not_found","id":7}', $this->body($custom));
            self::assertSame('request-404-json', $custom->getHeaderLine('X-Request-Id'));
            self::assertSame(404, $missing->getStatusCode());
            self::assertSame('text/plain; charset=utf-8', $missing->getHeaderLine('Content-Type'));
            self::assertSame('Not Found', $this->body($missing));
        } finally {
            $this->shutdown($application);
        }
    }

    public function testMissingConfiguredNotFoundViewBecomesTheHttpLayerGeneric500(): void
    {
        [$application, $httpProvider, $factory] = $this->bootApplication(notFoundView: 'errors.not-configured');

        try {
            $response = $this->request($httpProvider, $factory, 'GET', '/route-miss');

            self::assertSame(500, $response->getStatusCode());
            self::assertSame('Internal Server Error', $this->body($response));
        } finally {
            $this->shutdown($application);
        }
    }

    /** @return array{Application, HttpServiceProvider, ServerRequestFactoryInterface} */
    private function bootApplication(?string $notFoundView = 'errors.404'): array
    {
        $application = new Application();
        $httpProvider = new HttpServiceProvider(
            configureRoutes: static function (Router $router, Container $container): void {
                $container->bind(IntegrationProbeController::class);
                $router->get('/', new ControllerAction(IntegrationProbeController::class, 'home'));
                $router->get('/api', new ControllerAction(IntegrationProbeController::class, 'json'));
                $router->get('/api/not-found', new ControllerAction(IntegrationProbeController::class, 'jsonNotFound'));
                $router->get('/view-not-found', new ControllerAction(IntegrationProbeController::class, 'viewNotFound'));
                $router->get('/empty-not-found', new ControllerAction(IntegrationProbeController::class, 'emptyNotFound'));
                $router->get('/text-not-found', new ControllerAction(IntegrationProbeController::class, 'textNotFound'));
                $router->get('/non-seekable/exact', new ControllerAction(IntegrationProbeController::class, 'nonSeekableExactTextNotFound'));
                $router->get('/non-seekable/nine', new ControllerAction(IntegrationProbeController::class, 'nonSeekableNineByteTextNotFound'));
                $router->get('/seekable/consumed', new ControllerAction(IntegrationProbeController::class, 'seekableConsumedNotFound'));
                $router->get('/seekable/custom', new ControllerAction(IntegrationProbeController::class, 'seekableCustomTextNotFound'));
                $router->get('/head-not-found', new ControllerAction(IntegrationProbeController::class, 'headNotFound'));
                $router->get('/failure', new ControllerAction(IntegrationProbeController::class, 'failure'));
            },
            debug: false,
        );

        // Register MVC first to prove Core orders providers using their declared dependency.
        $application->registerProvider(new MvcServiceProvider(new MvcConfiguration(
            [$this->views->path],
            defaultLayout: 'layouts.app',
            notFoundView: $notFoundView,
        )));
        $application->registerProvider($httpProvider);
        $application->boot();

        $factory = $application->container()->get(ServerRequestFactoryInterface::class);
        if (!$factory instanceof ServerRequestFactoryInterface) {
            throw new RuntimeException('The HTTP request factory is not registered.');
        }

        return [$application, $httpProvider, $factory];
    }

    private function request(
        HttpServiceProvider $httpProvider,
        ServerRequestFactoryInterface $factory,
        string $method,
        string $path,
    ): ResponseInterface {
        return $httpProvider->kernel()->handle($factory->createServerRequest($method, $path));
    }

    private function shutdown(Application $application): void
    {
        if ($application->state()->value === 'running') {
            $application->shutdown();
        }
    }

    private function body(ResponseInterface $response): string
    {
        $body = $response->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }

        return $body->getContents();
    }
}
