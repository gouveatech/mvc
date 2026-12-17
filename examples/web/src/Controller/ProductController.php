<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Controller;

use GouveaTech\Mvc\Controller\ControllerResponder;
use GouveaTech\Mvc\Examples\Web\Support\ProductCatalog;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ProductController
{
    public function __construct(
        private readonly ControllerResponder $responder,
        private readonly ProductCatalog $products,
    ) {
    }

    /** @param array<string, string> $parameters */
    public function index(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->view('pages.products', [
            'title' => 'Useful things',
            'products' => $this->products->all(),
            'active' => 'products',
        ]);
    }

    /** @param array<string, string> $parameters */
    public function show(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        $product = $this->products->find((int) $parameters['id']);
        if ($product === null) {
            return $this->responder->view('errors.404', [
                'path' => $request->getUri()->getPath(),
                'active' => 'products',
            ], 404);
        }

        return $this->responder->view('pages.product', [
            'title' => $product['name'],
            'product' => $product,
            'active' => 'products',
        ]);
    }
}
