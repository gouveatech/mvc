<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Middleware;

use GouveaTech\Mvc\Controller\ControllerResponder;
use GouveaTech\Http\Factory\ResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Replaces only the HTTP router's standard plain 404 response with a configured view. */
final class NotFoundViewMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ControllerResponder $responder,
        private readonly ResponseFactory $responses,
        private readonly string $view,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        if ($response->getStatusCode() !== 404
            || $response->getHeaderLine('Content-Type') !== 'text/plain; charset=utf-8') {
            return $response;
        }

        $head = $request->getMethod() === 'HEAD';
        $body = $response->getBody();
        $routerDefault = $head
            ? $response->getHeaderLine('Content-Length') === '9' && $body->getSize() === 0
            : $body->isSeekable() && $body->getSize() === 9 && (string) $body === 'Not Found';
        if (!$routerDefault) {
            return $response;
        }

        $notFound = $this->responder->view($this->view, ['path' => $request->getUri()->getPath()], 404);

        return $head ? $this->responses->withoutBody($notFound) : $notFound;
    }
}
