<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Controller;

use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;

final class DemoErrorController
{
    /** @param array<string, string> $parameters */
    public function fail(ServerRequestInterface $request, array $parameters): never
    {
        throw new RuntimeException('Synthetic demo exception. It must not be shown to the browser.');
    }
}
