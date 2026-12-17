<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Component;

use GouveaTech\Mvc\View\ComponentInterface;
use GouveaTech\Mvc\View\RenderContext;
use InvalidArgumentException;

final class CardComponent implements ComponentInterface
{
    /** @param array<string, mixed> $properties
     *  @param array<string, string> $slots
     */
    public function render(RenderContext $context, array $properties, array $slots = []): string
    {
        $title = $properties['title'] ?? '';
        if (!is_string($title)) {
            throw new InvalidArgumentException('Card title must be a string.');
        }
        $body = $slots['body'] ?? '';

        return '<article class="card"><h2>' . $context->text($title) . '</h2><div class="card__body">'
            . $body . '</div></article>';
    }
}
