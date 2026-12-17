<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Controller;

use GouveaTech\Http\Factory\ResponseFactory;
use GouveaTech\Mvc\View\ViewRendererInterface;
use Psr\Http\Message\ResponseInterface;

/** Explicit controller presentation helpers built on the public HTTP ResponseFactory. */
final class ControllerResponder
{
    public function __construct(
        private readonly ViewRendererInterface $views,
        private readonly ResponseFactory $responses,
    ) {
    }

    /** @param array<string, mixed> $data
     *  @param array<array-key, mixed> $headers
     */
    public function view(
        string $view,
        array $data = [],
        int $status = 200,
        array $headers = [],
        ?string $layout = null,
    ): ResponseInterface {
        return $this->responses->html($this->views->render($view, $data, $layout), $status, $headers);
    }

    /** @param array<string, mixed> $data
     *  @param array<array-key, mixed> $headers
     */
    public function viewWithoutLayout(
        string $view,
        array $data = [],
        int $status = 200,
        array $headers = [],
    ): ResponseInterface {
        return $this->responses->html($this->views->renderWithoutLayout($view, $data), $status, $headers);
    }

    /** @param array<array-key, mixed> $headers */
    public function html(string $body, int $status = 200, array $headers = []): ResponseInterface
    {
        return $this->responses->html($body, $status, $headers);
    }

    /** @param array<array-key, mixed> $headers */
    public function json(mixed $data, int $status = 200, array $headers = []): ResponseInterface
    {
        return $this->responses->json($data, $status, $headers);
    }

    /** @param array<array-key, mixed> $headers */
    public function redirect(string $location, int $status = 302, array $headers = []): ResponseInterface
    {
        return $this->responses->redirect($location, $status, $headers);
    }

    /** @param array<array-key, mixed> $headers */
    public function empty(int $status = 204, array $headers = []): ResponseInterface
    {
        return $this->responses->empty($status, $headers);
    }
}
