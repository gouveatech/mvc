<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

interface ViewRendererInterface
{
    /** @param array<string, mixed> $data */
    public function render(string $view, array $data = [], ?string $layout = null): string;

    /** @param array<string, mixed> $data */
    public function renderWithoutLayout(string $view, array $data = []): string;
}
