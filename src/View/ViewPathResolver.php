<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use GouveaTech\Mvc\Exception\InvalidMvcConfigurationException;
use GouveaTech\Mvc\Exception\UnsafeViewPathException;
use GouveaTech\Mvc\Exception\ViewNotFoundException;

/** Resolves PHP templates beneath canonical, explicitly configured roots. */
final class ViewPathResolver
{
    /** @var list<string> */
    private readonly array $roots;

    /** @param list<string> $directories */
    public function __construct(array $directories)
    {
        if ($directories === [] || !array_is_list($directories)) {
            throw new InvalidMvcConfigurationException('At least one view directory must be configured.');
        }

        $roots = [];
        foreach ($directories as $directory) {
            if (!is_string($directory)
                || $directory === ''
                || preg_match('/[\x00-\x1f\x7f]/', $directory) === 1
                || preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:\/\//', $directory) === 1
            ) {
                throw new InvalidMvcConfigurationException('View roots must be local filesystem directories.');
            }
            $canonical = realpath($directory);
            if ($canonical === false || !is_dir($canonical)) {
                throw new InvalidMvcConfigurationException('A configured view directory does not exist.');
            }
            if (!in_array($canonical, $roots, true)) {
                $roots[] = $canonical;
            }
        }
        $this->roots = $roots;
    }

    public function resolve(string $name): string
    {
        $viewName = new ViewName($name);
        $relative = $viewName->relativePhpPath();

        foreach ($this->roots as $root) {
            $candidate = $root . DIRECTORY_SEPARATOR . $relative;
            if (!file_exists($candidate) && !is_link($candidate)) {
                continue;
            }

            $canonical = realpath($candidate);
            if ($canonical === false || !is_file($canonical)) {
                throw new ViewNotFoundException('The requested view could not be resolved.');
            }
            if (!$this->isWithinRoot($root, $canonical)) {
                throw new UnsafeViewPathException('The resolved view is outside the configured directories.');
            }

            return $canonical;
        }

        throw new ViewNotFoundException('The requested view could not be resolved.');
    }

    private function isWithinRoot(string $root, string $candidate): bool
    {
        $root = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $root), DIRECTORY_SEPARATOR);
        $candidate = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $candidate);
        $prefix = $root . DIRECTORY_SEPARATOR;
        if (PHP_OS_FAMILY === 'Windows') {
            $root = strtolower($root);
            $candidate = strtolower($candidate);
            $prefix = strtolower($prefix);
        }

        return str_starts_with($candidate, $prefix);
    }
}
