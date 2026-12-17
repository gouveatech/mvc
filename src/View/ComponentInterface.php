<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

interface ComponentInterface
{
    /**
     * Slots are trusted markup produced by application templates. Component properties are ordinary data.
     * @param array<string, mixed> $properties
     * @param array<string, string> $slots
     */
    public function render(RenderContext $context, array $properties, array $slots = []): string;
}
