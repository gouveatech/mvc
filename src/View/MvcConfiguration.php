<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use GouveaTech\Mvc\Exception\InvalidMvcConfigurationException;
use GouveaTech\Mvc\Exception\InvalidViewNameException;

/** Immutable application-owned MVC configuration. */
final class MvcConfiguration
{
    /**
     * @param list<string> $viewDirectories
     * @param array<string, ComponentInterface> $components Explicit component-name to instance map.
     */
    public function __construct(
        public readonly array $viewDirectories,
        public readonly ?string $defaultLayout = null,
        public readonly ?string $notFoundView = null,
        public readonly int $maxTemplateDepth = 32,
        public readonly array $components = [],
    ) {
        if ($viewDirectories === [] || !array_is_list($viewDirectories)) {
            throw new InvalidMvcConfigurationException('At least one view directory must be configured as a list.');
        }
        foreach ($viewDirectories as $directory) {
            if (!is_string($directory) || $directory === '' || preg_match('/[\x00-\x1f\x7f]/', $directory) === 1) {
                throw new InvalidMvcConfigurationException('View directories must be non-empty paths without control characters.');
            }
        }
        if ($maxTemplateDepth < 1 || $maxTemplateDepth > 128) {
            throw new InvalidMvcConfigurationException('The maximum template depth must be between 1 and 128.');
        }
        foreach ([$defaultLayout, $notFoundView] as $viewName) {
            if ($viewName !== null) {
                try {
                    new ViewName($viewName);
                } catch (InvalidViewNameException $failure) {
                    throw new InvalidMvcConfigurationException('Configured layout and error view names must be valid logical view names.', 0, $failure);
                }
            }
        }
        foreach ($components as $name => $component) {
            if (!is_string($name) || preg_match('/^[A-Za-z][A-Za-z0-9_.-]*$/D', $name) !== 1
                || !$component instanceof ComponentInterface
            ) {
                throw new InvalidMvcConfigurationException('Components must be explicitly mapped to valid names and ComponentInterface instances.');
            }
        }
    }
}
