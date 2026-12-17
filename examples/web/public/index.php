<?php

declare(strict_types=1);

use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Application\ApplicationState;
use GouveaTech\Core\Config\ConfigRepository;
use GouveaTech\Core\Container\Container;
use GouveaTech\Core\Container\Lifetime;
use GouveaTech\Http\Emitter\SapiResponseEmitter;
use GouveaTech\Http\Factory\SapiRequestFactory;
use GouveaTech\Http\Provider\HttpServiceProvider;
use GouveaTech\Http\Routing\ControllerAction;
use GouveaTech\Http\Routing\Router;
use GouveaTech\Mvc\Examples\Web\Component\AlertComponent;
use GouveaTech\Mvc\Examples\Web\Component\ButtonComponent;
use GouveaTech\Mvc\Examples\Web\Component\CardComponent;
use GouveaTech\Mvc\Examples\Web\Component\FormFieldComponent;
use GouveaTech\Mvc\Examples\Web\Controller\DemoErrorController;
use GouveaTech\Mvc\Examples\Web\Controller\DemoNotFoundController;
use GouveaTech\Mvc\Examples\Web\Controller\HealthController;
use GouveaTech\Mvc\Examples\Web\Controller\HomeController;
use GouveaTech\Mvc\Examples\Web\Controller\PageController;
use GouveaTech\Mvc\Examples\Web\Controller\ProductController;
use GouveaTech\Mvc\Examples\Web\Support\ProductCatalog;
use GouveaTech\Mvc\Provider\MvcServiceProvider;
use GouveaTech\Mvc\View\MvcConfiguration;

$application = null;
ini_set('display_errors', '0');
ini_set('log_errors', '1');

try {
    require dirname(__DIR__, 2) . '/bootstrap.php';

    $application = new Application(new ConfigRepository([
        'app' => ['name' => 'GouveaTech MVC Demo'],
    ]));
    $application->container()->instance(ProductCatalog::class, new ProductCatalog());

    $httpProvider = new HttpServiceProvider(
        configureRoutes: static function (Router $router, Container $container): void {
            foreach ([HomeController::class, PageController::class, ProductController::class, HealthController::class, DemoErrorController::class, DemoNotFoundController::class] as $controller) {
                $container->bind($controller, lifetime: Lifetime::TRANSIENT);
            }
            $router->get('/', new ControllerAction(HomeController::class, 'index'))->name('home');
            $router->get('/about', new ControllerAction(PageController::class, 'about'))->name('about');
            $router->get('/products', new ControllerAction(ProductController::class, 'index'))->name('products.index');
            $router->get('/products/{id}', new ControllerAction(ProductController::class, 'show'))
                ->whereNumber('id')->name('products.show');
            $router->get('/contact', new ControllerAction(PageController::class, 'contact'))->name('contact');
            $router->get('/api/health', new ControllerAction(HealthController::class, 'index'))->name('health');
            $router->get('/demo/error', new ControllerAction(DemoErrorController::class, 'fail'));
            $router->get('/demo/404/json', new ControllerAction(DemoNotFoundController::class, 'json'));
            $router->get('/demo/404/empty', new ControllerAction(DemoNotFoundController::class, 'empty'));
            $router->get('/demo/404/view', new ControllerAction(DemoNotFoundController::class, 'view'));
            $router->get('/demo/404/text', new ControllerAction(DemoNotFoundController::class, 'text'));
        },
        debug: false,
        reporter: static function (Throwable $failure): void {
            error_log($failure::class . ': ' . $failure->getMessage());
        },
    );

    $configuration = new MvcConfiguration(
        [dirname(__DIR__) . '/views'],
        defaultLayout: 'layouts.app',
        notFoundView: 'errors.404',
        components: [
            'button' => new ButtonComponent(),
            'card' => new CardComponent(),
            'alert' => new AlertComponent(),
            'formField' => new FormFieldComponent(),
        ],
    );
    $application->registerProvider($httpProvider);
    $application->registerProvider(new MvcServiceProvider($configuration));

    $application->boot();
    $container = $application->container();
    $requests = $container->get(SapiRequestFactory::class);
    $emitter = $container->get(SapiResponseEmitter::class);
    if (!$requests instanceof SapiRequestFactory || !$emitter instanceof SapiResponseEmitter) {
        throw new RuntimeException('The public HTTP SAPI services are not registered.');
    }
    $httpProvider->kernel()->handleGlobalsAndEmit(
        $requests,
        $emitter,
    );
} catch (Throwable $failure) {
    error_log($failure::class . ': ' . $failure->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo 'Internal Server Error';
} finally {
    if ($application instanceof Application && $application->state() === ApplicationState::RUNNING) {
        $application->shutdown();
    }
}
