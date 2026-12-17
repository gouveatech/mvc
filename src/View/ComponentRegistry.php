<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use GouveaTech\Mvc\Exception\UnknownComponentException;

/** Immutable explicit registry; component classes are never selected from request data. */
final class ComponentRegistry
{
    /** @param array<string, ComponentInterface> $components */
    public function __construct(private readonly array $components = [])
    {
    }

    /** @param array<string, mixed> $properties
     *  @param array<string, string> $slots
     */
    public function render(string $name, RenderContext $context, array $properties = [], array $slots = []): string
    {
        $component = $this->components[$name] ?? null;
        if ($component === null) {
            throw new UnknownComponentException('The requested presentation component is not registered.');
        }

        foreach ($slots as $slot => $content) {
            if (!is_string($slot) || !is_string($content)) {
                throw new UnknownComponentException('Component slot names and contents must be strings.');
            }
        }

        return $component->render($context, $properties, $slots);
    }
}
