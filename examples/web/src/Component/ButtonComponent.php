<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Component;

use GouveaTech\Mvc\View\ComponentInterface;
use GouveaTech\Mvc\View\RenderContext;
use InvalidArgumentException;

final class ButtonComponent implements ComponentInterface
{
    /** @param array<string, mixed> $properties
     *  @param array<string, string> $slots
     */
    public function render(RenderContext $context, array $properties, array $slots = []): string
    {
        $label = $properties['label'] ?? '';
        $href = $properties['href'] ?? '#';
        $variant = $properties['variant'] ?? 'primary';
        if (!is_string($label) || !is_string($href) || !is_string($variant)
            || !in_array($variant, ['primary', 'secondary'], true)
        ) {
            throw new InvalidArgumentException('Button properties are invalid.');
        }

        return '<a class="button button--' . $context->attribute($variant)
            . '" href="' . $context->urlAttribute($href) . '">' . $context->text($label) . '</a>';
    }
}
