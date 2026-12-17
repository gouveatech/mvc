<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Examples\Web\Component;

use GouveaTech\Mvc\View\ComponentInterface;
use GouveaTech\Mvc\View\RenderContext;
use InvalidArgumentException;

final class FormFieldComponent implements ComponentInterface
{
    /** @param array<string, mixed> $properties
     *  @param array<string, string> $slots
     */
    public function render(RenderContext $context, array $properties, array $slots = []): string
    {
        $id = $properties['id'] ?? '';
        $label = $properties['label'] ?? '';
        $value = $properties['value'] ?? '';
        $type = $properties['type'] ?? 'text';
        if (!is_string($id) || !is_string($label) || !is_string($value)
            || !is_string($type) || !in_array($type, ['text', 'email'], true)
        ) {
            throw new InvalidArgumentException('Form field properties are invalid.');
        }

        return '<label class="field" for="' . $context->attribute($id) . '"><span>'
            . $context->text($label) . '</span><input id="' . $context->attribute($id)
            . '" name="' . $context->attribute($id) . '" type="' . $context->attribute($type)
            . '" value="' . $context->attribute($value) . '"></label>';
    }
}
