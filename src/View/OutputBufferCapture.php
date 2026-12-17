<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use GouveaTech\Mvc\Exception\OutputBufferException;
use Throwable;

/** Captures output while preserving the caller's existing buffer stack on detectable failures. */
final class OutputBufferCapture
{
    public function capture(callable $render): string
    {
        $callerLevel = ob_get_level();
        ob_start();
        if (ob_get_level() !== $callerLevel + 1) {
            throw new OutputBufferException('Unable to start a template output buffer.');
        }
        ob_start();
        if (ob_get_level() !== $callerLevel + 2) {
            @ob_end_clean();
            throw new OutputBufferException('Unable to start a template capture buffer.');
        }
        $expectedLevel = $callerLevel + 2;

        try {
            $render();
            if (ob_get_level() !== $expectedLevel) {
                throw new OutputBufferException('A template changed an output buffer it does not own.');
            }
            $output = ob_get_contents();
            if ($output === false || !ob_end_clean()) {
                throw new OutputBufferException('A template output buffer could not be read safely.');
            }
            if (ob_get_level() !== $callerLevel + 1) {
                throw new OutputBufferException('The output buffer stack changed during capture.');
            }
            $guardOutput = ob_get_contents();
            if ($guardOutput === false || $guardOutput !== '' || !ob_end_clean()) {
                throw new OutputBufferException('A template flushed output outside its capture buffer.');
            }
            if (ob_get_level() !== $callerLevel) {
                throw new OutputBufferException('The caller output buffer stack was changed.');
            }

            return $output;
        } catch (Throwable $failure) {
            while (ob_get_level() > $callerLevel) {
                if (!@ob_end_clean()) {
                    break;
                }
            }
            if (ob_get_level() !== $callerLevel) {
                throw new OutputBufferException('The output buffer stack was changed outside the renderer.', 0, $failure);
            }
            throw $failure;
        }
    }
}
