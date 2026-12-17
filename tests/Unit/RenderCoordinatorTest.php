<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Tests\Unit;

use Fiber;
use GouveaTech\Mvc\Exception\ConcurrentRenderingException;
use GouveaTech\Mvc\View\RenderCoordinator;
use PHPUnit\Framework\TestCase;

final class RenderCoordinatorTest extends TestCase
{
    public function testCoordinatorIsReentrantWithinOneExecutionContext(): void
    {
        $coordinator = new RenderCoordinator();

        $coordinator->enter();
        $coordinator->enter();
        $coordinator->leave();

        $fiber = new Fiber(static function () use ($coordinator): void {
            try {
                $coordinator->enter();
            } catch (ConcurrentRenderingException) {
                Fiber::suspend('still-owned-by-main-context');
                return;
            }
            throw new \LogicException('The active render was incorrectly released.');
        });
        self::assertSame('still-owned-by-main-context', $fiber->start());

        $coordinator->leave();
        $fiber->resume();
        self::assertTrue($fiber->isTerminated());
    }

    public function testSharedOutputBufferCannotBeUsedByAnotherFiber(): void
    {
        $coordinator = new RenderCoordinator();
        $fiber = new Fiber(static function () use ($coordinator): void {
            $coordinator->enter();
            Fiber::suspend();
            $coordinator->leave();
        });
        $fiber->start();

        $rejected = false;
        try {
            $coordinator->enter();
        } catch (ConcurrentRenderingException) {
            $rejected = true;
        } finally {
            $fiber->resume();
        }
        self::assertTrue($rejected);
    }
}
