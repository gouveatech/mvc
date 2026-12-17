<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Component;

use GouveaTech\Mvc\View\ComponentInterface;
use GouveaTech\Mvc\View\RenderContext;
use InvalidArgumentException;

final class AlertComponent implements ComponentInterface
{
    /** @param array<string, mixed> $properties
     *  @param array<string, string> $slots
     */
    public function render(RenderContext $context, array $properties, array $slots = []): string
    {
        $message = $properties['message'] ?? '';
        $tone = $properties['tone'] ?? 'info';
        if (!is_string($message) || !is_string($tone)
            || !in_array($tone, ['info', 'success', 'warning'], true)
        ) {
            throw new InvalidArgumentException('Alert properties are invalid.');
        }

        return '<p class="alert alert--' . $context->attribute($tone) . '" role="status">'
            . $context->text($message) . '</p>';
    }
}
