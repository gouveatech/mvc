<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Tests\Support;

use RuntimeException;

final class TemporaryDirectory
{
    private function __construct(public readonly string $path)
    {
    }

    public static function create(): self
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gouveatech-mvc-' . bin2hex(random_bytes(12));
        if (!mkdir($path, 0700, true)) {
            throw new RuntimeException('Unable to create an isolated test directory.');
        }

        return new self($path);
    }

    public function write(string $relativePath, string $contents): string
    {
        $relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
        $segments = explode(DIRECTORY_SEPARATOR, $relativePath);
        if ($relativePath === '' || str_starts_with($relativePath, DIRECTORY_SEPARATOR)
            || in_array('..', $segments, true)
            || preg_match('/^[A-Za-z]:/', $relativePath) === 1
        ) {
            throw new RuntimeException('The test path must remain inside its temporary directory.');
        }
        $path = $this->path . DIRECTORY_SEPARATOR . $relativePath;
        $parent = dirname($path);
        if (!is_dir($parent) && !mkdir($parent, 0700, true) && !is_dir($parent)) {
            throw new RuntimeException('Unable to create an isolated test subdirectory.');
        }
        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException('Unable to write an isolated test fixture.');
        }

        return $path;
    }

    public function writeView(string $logicalName, string $contents): string
    {
        $segments = explode('.', $logicalName);
        return $this->write(implode(DIRECTORY_SEPARATOR, $segments) . '.php', $contents);
    }

    public function remove(): void
    {
        if (!is_dir($this->path)) {
            return;
        }
        $root = realpath($this->path);
        $tempRoot = realpath(sys_get_temp_dir());
        if ($root === false || $tempRoot === false
            || !str_starts_with(
                strtolower($root . DIRECTORY_SEPARATOR),
                strtolower(rtrim($tempRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR),
            )
        ) {
            throw new RuntimeException('Refusing to remove a path outside the temporary directory.');
        }
        $this->removeDirectory($root);
    }

    private function removeDirectory(string $path): void
    {
        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $child = $path . DIRECTORY_SEPARATOR . $entry;
            if (is_link($child) || !is_dir($child)) {
                unlink($child);
                continue;
            }
            $this->removeDirectory($child);
        }
        rmdir($path);
    }
}
