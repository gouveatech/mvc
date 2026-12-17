<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Controller;

use GouveaTech\Mvc\Controller\ControllerResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HealthController
{
    public function __construct(private readonly ControllerResponder $responder)
    {
    }

    /** @param array<string, string> $parameters */
    public function index(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->json([
            'status' => 'ok',
            'service' => 'gouveatech/mvc-demo',
        ]);
    }
}
