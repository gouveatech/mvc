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
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;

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
    }

    protected function tearDown(): void
    {
        $this->views->remove();
    }

    public function testProviderOrderControllersResponsesAndNotFoundViewUsePublicContracts(): void
    {
        $application = new Application();
        $httpProvider = new HttpServiceProvider(
            configureRoutes: static function (Router $router, Container $container): void {
                $container->bind(IntegrationProbeController::class);
                $router->get('/', new ControllerAction(IntegrationProbeController::class, 'home'));
                $router->get('/api', new ControllerAction(IntegrationProbeController::class, 'json'));
                $router->get('/failure', new ControllerAction(IntegrationProbeController::class, 'failure'));
            },
            debug: false,
        );

        // Register MVC first to prove Core orders providers using their declared dependency.
        $application->registerProvider(new MvcServiceProvider(
            new MvcConfiguration([$this->views->path], defaultLayout: 'layouts.app', notFoundView: 'errors.404'),
        ));
        $application->registerProvider($httpProvider);

        try {
            $application->boot();
            $factory = $application->container()->get(ServerRequestFactoryInterface::class);
            self::assertInstanceOf(ServerRequestFactoryInterface::class, $factory);

            $home = $httpProvider->kernel()->handle($factory->createServerRequest('GET', '/'));
            self::assertSame(200, $home->getStatusCode());
            self::assertStringContainsString('<title>Public contracts</title>', $this->body($home));

            $notFound = $httpProvider->kernel()->handle($factory->createServerRequest('GET', '/not-found'));
            self::assertSame(404, $notFound->getStatusCode());
            self::assertStringContainsString('Missing: /not-found', $this->body($notFound));

            $json = $httpProvider->kernel()->handle($factory->createServerRequest('GET', '/api'));
            self::assertSame(202, $json->getStatusCode());
            self::assertSame('active', $json->getHeaderLine('X-MVC'));
            self::assertSame('{"status":"ok"}', $this->body($json));

            $failure = $httpProvider->kernel()->handle($factory->createServerRequest('GET', '/failure'));
            self::assertSame(500, $failure->getStatusCode());
            self::assertSame('Internal Server Error', $this->body($failure));
        } finally {
            if ($application->state()->value === 'running') {
                $application->shutdown();
            }
        }
    }

    private function body(ResponseInterface $response): string
    {
        $response->getBody()->rewind();
        return $response->getBody()->getContents();
    }
}
