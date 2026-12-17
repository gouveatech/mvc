<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use GouveaTech\Mvc\Exception\InvalidViewNameException;

/** A logical, dot-separated name. It is never interpreted as an operating-system path. */
final class ViewName
{
    /** @var list<string> */
    public readonly array $segments;

    public function __construct(public readonly string $value)
    {
        if (strlen($value) > 255
            || preg_match('/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*$/D', $value) !== 1
            || preg_match('/\.(?:php|phtml|html?|twig|blade|inc)$/iD', $value) === 1
        ) {
            throw new InvalidViewNameException('View names must be dot-separated logical names without path syntax or file extensions.');
        }

        $this->segments = explode('.', $value);
    }

    public function relativePhpPath(): string
    {
        return implode(DIRECTORY_SEPARATOR, $this->segments) . '.php';
    }
}
