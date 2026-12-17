<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use GouveaTech\Mvc\Exception\CircularTemplateReferenceException;
use GouveaTech\Mvc\Exception\RenderingException;
use GouveaTech\Mvc\Exception\TemplateDepthLimitException;

/** Mutable state scoped to exactly one top-level render call. */
final class RenderSession
{
    /** @var list<string> */
    private array $templates = [];

    /** @var list<string> */
    private array $components = [];

    /** @var array<string, string> */
    private array $sections = [];

    private int $depth = 0;
    private bool $closed = false;

    public function __construct(private readonly int $maxDepth)
    {
    }

    public function enterTemplate(string $canonicalPath): void
    {
        $this->assertOpen();
        if (in_array($canonicalPath, $this->templates, true)) {
            throw new CircularTemplateReferenceException('A template reference cycle was detected.');
        }
        $this->enterDepth();
        $this->templates[] = $canonicalPath;
    }

    public function leaveTemplate(): void
    {
        array_pop($this->templates);
        $this->leaveDepth();
    }

    public function renderComponent(string $name, callable $render): string
    {
        $this->assertOpen();
        if (in_array($name, $this->components, true)) {
            throw new CircularTemplateReferenceException('A presentation component cycle was detected.');
        }
        $this->enterDepth();
        $this->components[] = $name;
        try {
            $result = $render();
            if (!is_string($result)) {
                throw new RenderingException('A component must return a string.');
            }
            return $result;
        } finally {
            array_pop($this->components);
            $this->leaveDepth();
        }
    }

    public function setSection(string $name, string $content): void
    {
        $this->assertOpen();
        $this->assertSectionName($name);
        // Last definition wins within this render session.
        $this->sections[$name] = $content;
    }

    public function section(string $name, string $default = ''): string
    {
        $this->assertOpen();
        $this->assertSectionName($name);
        return $this->sections[$name] ?? $default;
    }

    public function assertOpen(): void
    {
        if ($this->closed) {
            throw new RenderingException('This render context is no longer active.');
        }
    }

    public function close(): void
    {
        $this->closed = true;
        $this->templates = [];
        $this->components = [];
        $this->sections = [];
        $this->depth = 0;
    }

    private function enterDepth(): void
    {
        $this->depth++;
        if ($this->depth > $this->maxDepth) {
            $this->depth--;
            throw new TemplateDepthLimitException('The configured template nesting limit was reached.');
        }
    }

    private function leaveDepth(): void
    {
        $this->depth = max(0, $this->depth - 1);
    }

    private function assertSectionName(string $name): void
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_.-]{0,63}$/D', $name) !== 1) {
            throw new RenderingException('Section names must be short logical identifiers.');
        }
    }
}
