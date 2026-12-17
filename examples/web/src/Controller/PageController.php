<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Controller;

use GouveaTech\Mvc\Controller\ControllerResponder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class PageController
{
    public function __construct(private readonly ControllerResponder $responder)
    {
    }

    /** @param array<string, string> $parameters */
    public function about(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        return $this->responder->view('pages.about', [
            'title' => 'About the studio',
            'active' => 'about',
        ]);
    }

    /** @param array<string, string> $parameters */
    public function contact(ServerRequestInterface $request, array $parameters): ResponseInterface
    {
        $query = $request->getQueryParams();
        $name = is_string($query['name'] ?? null) ? $query['name'] : '';

        return $this->responder->view('pages.contact', [
            'title' => 'Let us talk',
            'name' => $name,
            'active' => 'contact',
        ]);
    }
}
