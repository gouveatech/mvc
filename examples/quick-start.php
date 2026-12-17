<?php

declare(strict_types=1);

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

require __DIR__ . '/bootstrap.php';

final class QuickStartController
{
    public function __construct(private readonly ControllerResponder $responder)
    {
    }

    /** @param array<string, string> $parameters */
    public function index(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->view('home', ['title' => 'GouveaTech MVC is ready']);
    }
}

$application = new Application();
$httpProvider = new HttpServiceProvider(
    configureRoutes: static function (Router $router, Container $container): void {
        $container->bind(QuickStartController::class);
        $router->get('/', new ControllerAction(QuickStartController::class, 'index'));
    },
);
$application->registerProvider($httpProvider);
$application->registerProvider(new MvcServiceProvider(
    new MvcConfiguration([__DIR__ . '/quick-start/views']),
));

try {
    $application->boot();
    $container = $application->container();
    $requests = $container->get(ServerRequestFactoryInterface::class);
    if (!$requests instanceof ServerRequestFactoryInterface) {
        throw new RuntimeException('The HTTP request factory is not registered.');
    }
    $request = $requests->createServerRequest('GET', '/');
    $response = $httpProvider->kernel()->handle($request);
    $response->getBody()->rewind();
    echo $response->getBody()->getContents();
} finally {
    if ($application->state() === ApplicationState::RUNNING) {
        $application->shutdown();
    }
}
