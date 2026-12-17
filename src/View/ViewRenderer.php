<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use GouveaTech\Mvc\Exception\InvalidRenderDataException;
use GouveaTech\Mvc\Exception\InvalidMvcConfigurationException;
use GouveaTech\Mvc\Exception\InvalidViewNameException;
use GouveaTech\Mvc\Exception\RenderingException;
use GouveaTech\Mvc\Exception\UnsafeViewPathException;
use GouveaTech\Mvc\Exception\ViewNotFoundException;
use Throwable;

/** PHP view renderer with per-call context, confined resolution, and guarded output buffers. */
final class ViewRenderer implements ViewRendererInterface
{
    private readonly OutputBufferCapture $outputBuffers;

    public function __construct(
        private readonly ViewPathResolver $paths,
        private readonly ComponentRegistry $components,
        private readonly HtmlEscaper $escaper,
        private readonly RenderCoordinator $coordinator,
        private readonly ?string $defaultLayout = null,
        private readonly int $maxTemplateDepth = 32,
    ) {
        if ($maxTemplateDepth < 1 || $maxTemplateDepth > 128) {
            throw new InvalidMvcConfigurationException('The maximum template depth must be between 1 and 128.');
        }
        $this->outputBuffers = new OutputBufferCapture();
    }

    /** @param array<string, mixed> $data */
    public function render(string $view, array $data = [], ?string $layout = null): string
    {
        return $this->renderTopLevel($view, $data, $layout ?? $this->defaultLayout);
    }

    /** @param array<string, mixed> $data */
    public function renderWithoutLayout(string $view, array $data = []): string
    {
        return $this->renderTopLevel($view, $data, null);
    }

    /**
     * Render a partial within the caller's isolated session.
     *
     * @internal
     * @param array<string, mixed> $data
     */
    public function renderPartial(string $view, array $data, RenderSession $session): string
    {
        $this->assertData($data);
        return $this->renderTemplate($view, $data, $session);
    }

    /** @param array<string, mixed> $data */
    private function renderTopLevel(string $view, array $data, ?string $layout): string
    {
        $this->assertData($data);
        $this->coordinator->enter();
        $session = new RenderSession($this->maxTemplateDepth);

        try {
            $content = $this->renderTemplate($view, $data, $session);
            if ($layout === null) {
                return $content;
            }
            if ($layout === $view) {
                throw new RenderingException('A view cannot also be its own layout.');
            }

            return $this->renderTemplate($layout, $data, $session, $content);
        } catch (Throwable $failure) {
            if ($failure instanceof RenderingException
                || $failure instanceof InvalidRenderDataException
                || $failure instanceof InvalidViewNameException
                || $failure instanceof UnsafeViewPathException
                || $failure instanceof ViewNotFoundException
            ) {
                throw $failure;
            }
            throw new RenderingException('View rendering failed.', 0, $failure);
        } finally {
            $session->close();
            $this->coordinator->leave();
        }
    }

    /** @param array<string, mixed> $data */
    private function renderTemplate(string $view, array $data, RenderSession $session, ?string $content = null): string
    {
        $canonicalPath = $this->paths->resolve($view);
        $session->enterTemplate($canonicalPath);
        $context = new RenderContext(
            $data,
            $session,
            $this->components,
            $this->escaper,
            fn (string $partial, array $localData): string => $this->renderPartial($partial, $localData, $session),
            $content,
        );

        try {
            return $this->outputBuffers->capture(static function () use ($canonicalPath, $context): void {
                require $canonicalPath;
            });
        } catch (Throwable $failure) {
            if ($failure instanceof RenderingException) {
                throw $failure;
            }
            throw new RenderingException('Template execution failed.', 0, $failure);
        } finally {
            $session->leaveTemplate();
        }
    }

    /** @param array<array-key, mixed> $data */
    private function assertData(array $data): void
    {
        foreach ($data as $key => $_value) {
            if (!is_string($key) || $key === '') {
                throw new InvalidRenderDataException('Render data must use non-empty string keys.');
            }
        }
    }
}
