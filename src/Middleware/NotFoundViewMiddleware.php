<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Middleware;

use GouveaTech\Mvc\Controller\ControllerResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Replaces the HTTP router's plain 404 response with one configured application view. */
final class NotFoundViewMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ControllerResponder $responder,
        private readonly string $view,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        if ($response->getStatusCode() !== 404) {
            return $response;
        }

        return $this->responder->view($this->view, ['path' => $request->getUri()->getPath()], 404);
    }
}
