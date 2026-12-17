<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Controller;

use GouveaTech\Mvc\Controller\ControllerResponder;
use GouveaTech\Mvc\Examples\Web\Support\ProductCatalog;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HomeController
{
    public function __construct(
        private readonly ControllerResponder $responder,
        private readonly ProductCatalog $products,
    ) {
    }

    /** @param array<string, string> $parameters */
    public function index(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->view('pages.home', [
            'title' => 'A calmer way to build',
            'products' => array_slice($this->products->all(), 0, 2),
            'active' => 'home',
        ]);
    }
}
