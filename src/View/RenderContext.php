<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use Closure;
use GouveaTech\Mvc\Exception\RenderingException;

/** Explicit presentation data and helpers for one active template invocation. */
final class RenderContext
{
    /**
     * @param array<string, mixed> $data
     * @param Closure(string, array<string, mixed>): string $partialRenderer
     * @param ?string $content Layout content; null outside a layout.
     */
    public function __construct(
        private readonly array $data,
        private readonly RenderSession $session,
        private readonly ComponentRegistry $components,
        private readonly HtmlEscaper $escaper,
        private readonly Closure $partialRenderer,
        private readonly ?string $content = null,
    ) {
    }

    public function has(string $key): bool
    {
        $this->session->assertOpen();
        return array_key_exists($key, $this->data);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->session->assertOpen();
        return array_key_exists($key, $this->data) ? $this->data[$key] : $default;
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        $this->session->assertOpen();
        return $this->data;
    }

    public function text(string|int|float|bool|null $value): string
    {
        $this->session->assertOpen();
        return $this->escaper->text($value);
    }

    public function attribute(string|int|float|bool|null $value): string
    {
        $this->session->assertOpen();
        return $this->escaper->attribute($value);
    }

    public function urlAttribute(string $url): string
    {
        $this->session->assertOpen();
        return $this->escaper->urlAttribute($url);
    }

    public function javascriptData(mixed $value): string
    {
        $this->session->assertOpen();
        return $this->escaper->javascriptData($value);
    }

    /**
     * Partials receive only the supplied local data; they do not inherit parent data.
     *
     * @param array<string, mixed> $data
     */
    public function partial(string $view, array $data = []): string
    {
        $this->session->assertOpen();
        return ($this->partialRenderer)($view, $data);
    }

    /** @param array<string, mixed> $properties
     *  @param array<string, string> $slots Trusted markup produced by application templates.
     */
    public function component(string $name, array $properties = [], array $slots = []): string
    {
        $this->session->assertOpen();
        return $this->session->renderComponent(
            $name,
            fn (): string => $this->components->render($name, $this, $properties, $slots),
        );
    }

    /** Store trusted template output directly; the last definition of a name wins. */
    public function section(string $name, string $content): void
    {
        $this->session->setSection($name, $content);
    }

    /** Capture a section callback with a nested, balanced output buffer. */
    public function captureSection(string $name, callable $render): void
    {
        $this->session->assertOpen();
        $outputBuffer = new OutputBufferCapture();
        $content = $outputBuffer->capture(static function () use ($render): void {
            $render();
        });
        $this->session->setSection($name, $content);
    }

    public function sectionContent(string $name, string $default = ''): string
    {
        return $this->session->section($name, $default);
    }

    public function content(): string
    {
        $this->session->assertOpen();
        if ($this->content === null) {
            throw new RenderingException('The content() helper is available only while rendering a layout.');
        }
        return $this->content;
    }
}
