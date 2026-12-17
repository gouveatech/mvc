<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Controller;

use GouveaTech\Mvc\Controller\ControllerResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/** Synthetic routes for demonstrating application-owned 404 responses. */
final class DemoNotFoundController
{
    public function __construct(private readonly ControllerResponder $responder)
    {
    }

    /** @param array<string, string> $parameters */
    public function json(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->json(['error' => 'demo_resource_not_found'], 404, [
            'Cache-Control' => 'no-store',
            'X-Request-Id' => 'demo-json-404',
        ]);
    }

    /** @param array<string, string> $parameters */
    public function empty(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->empty(404, [
            'Cache-Control' => 'no-store',
            'X-Request-Id' => 'demo-empty-404',
        ]);
    }

    /** @param array<string, string> $parameters */
    public function view(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->view('errors.resource-404', [
            'title' => 'Resource not found',
            'message' => 'This page was selected by its controller.',
            'active' => 'about',
        ], 404, [
            'Cache-Control' => 'private, no-store',
            'X-Request-Id' => 'demo-view-404',
        ]);
    }

    /** @param array<string, string> $parameters */
    public function text(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->html('This controller owns this text 404.', 404, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Request-Id' => 'demo-text-404',
        ]);
    }
}
