<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use Fiber;
use GouveaTech\Mvc\Exception\ConcurrentRenderingException;
use LogicException;

/** Reentrant within one execution context and fail-closed across concurrent Fibers. */
final class RenderCoordinator
{
    /** @var Fiber<mixed, mixed, mixed, mixed>|null */
    private ?Fiber $owner = null;
    private bool $active = false;
    private int $depth = 0;

    public function enter(): void
    {
        $current = Fiber::getCurrent();
        if ($this->active && $this->owner !== $current) {
            throw new ConcurrentRenderingException('Concurrent rendering on a shared PHP output-buffer stack is not supported.');
        }

        $this->active = true;
        $this->owner = $current;
        $this->depth++;
    }

    public function leave(): void
    {
        if (!$this->active || $this->depth < 1 || $this->owner !== Fiber::getCurrent()) {
            throw new LogicException('The render coordinator was released by a different execution context.');
        }

        $this->depth--;
        if ($this->depth === 0) {
            $this->active = false;
            $this->owner = null;
        }
    }
}
