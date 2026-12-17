<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Provider;

use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Config\ConfigRepository;
use GouveaTech\Core\Container\Container;
use GouveaTech\Core\Provider\ServiceProvider;
use GouveaTech\Http\Factory\ResponseFactory;
use GouveaTech\Http\Middleware\MiddlewareQueue;
use GouveaTech\Mvc\Controller\ControllerResponder;
use GouveaTech\Mvc\Exception\InvalidMvcConfigurationException;
use GouveaTech\Mvc\Middleware\NotFoundViewMiddleware;
use GouveaTech\Mvc\View\ComponentRegistry;
use GouveaTech\Mvc\View\HtmlEscaper;
use GouveaTech\Mvc\View\MvcConfiguration;
use GouveaTech\Mvc\View\RenderCoordinator;
use GouveaTech\Mvc\View\ViewPathResolver;
use GouveaTech\Mvc\View\ViewRenderer;
use GouveaTech\Mvc\View\ViewRendererInterface;
use RuntimeException;

/** Registers MVC services after the public HTTP provider has registered its contracts. */
final class MvcServiceProvider implements ServiceProvider
{
    private bool $registered = false;

    public function __construct(private readonly MvcConfiguration $configuration)
    {
    }

    public function id(): string
    {
        return 'gouveatech.mvc';
    }

    /** @return list<string> */
    public function dependencies(): array
    {
        return ['gouveatech.http'];
    }

    public function register(Container $container, ConfigRepository $configuration): void
    {
        $responses = $container->get(ResponseFactory::class);
        if (!$responses instanceof ResponseFactory) {
            throw new RuntimeException('The public HTTP ResponseFactory is not registered.');
        }

        $paths = new ViewPathResolver($this->configuration->viewDirectories);
        $components = new ComponentRegistry($this->configuration->components);
        $escaper = new HtmlEscaper();
        $coordinator = new RenderCoordinator();
        $renderer = new ViewRenderer(
            $paths,
            $components,
            $escaper,
            $coordinator,
            $this->configuration->defaultLayout,
            $this->configuration->maxTemplateDepth,
        );
        $responder = new ControllerResponder($renderer, $responses);

        $services = [
            MvcConfiguration::class => $this->configuration,
            ViewPathResolver::class => $paths,
            ComponentRegistry::class => $components,
            HtmlEscaper::class => $escaper,
            RenderCoordinator::class => $coordinator,
            ViewRenderer::class => $renderer,
            ViewRendererInterface::class => $renderer,
            ControllerResponder::class => $responder,
        ];
        foreach ($services as $id => $service) {
            if ($container->has($id)) {
                throw new InvalidMvcConfigurationException('The MVC provider cannot replace an existing container entry.');
            }
        }
        foreach ($services as $id => $service) {
            $container->instance($id, $service);
        }

        if ($this->configuration->notFoundView !== null) {
            $queue = $container->get(MiddlewareQueue::class);
            if (!$queue instanceof MiddlewareQueue) {
                throw new RuntimeException('The public HTTP middleware queue is not registered.');
            }
            $queue->append([new NotFoundViewMiddleware($responder, $responses, $this->configuration->notFoundView)]);
        }

        $this->registered = true;
    }

    public function boot(Application $application): void
    {
        if (!$this->registered) {
            throw new RuntimeException('MVC services must be registered before provider boot.');
        }
    }

    public function shutdown(Application $application): void
    {
        $this->registered = false;
    }
}
