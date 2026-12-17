<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\View;

use GouveaTech\Mvc\Exception\UnsafeUrlException;
use GouveaTech\Mvc\Exception\InvalidJavaScriptDataException;
use JsonException;

/** Context-specific output helpers. No method marks a value as universally safe HTML. */
final class HtmlEscaper
{
    public function text(string|int|float|bool|null $value): string
    {
        return htmlspecialchars($this->scalar($value), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    public function attribute(string|int|float|bool|null $value): string
    {
        return htmlspecialchars($this->scalar($value), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    /** Validate a relative or HTTP(S) URL, then escape it for a quoted HTML attribute. */
    public function urlAttribute(string $url): string
    {
        if (strlen($url) > 2048
            || preg_match('/[\x00-\x20\x7f\\\\]/', $url) === 1
            || preg_match('/%(?![a-f0-9]{2})|%(?:0[0-9a-f]|7f)/i', $url) === 1
            || str_starts_with($url, '//')
        ) {
            throw new UnsafeUrlException('The URL is not allowed in an HTML URL attribute.');
        }

        if (preg_match('/^([A-Za-z][A-Za-z0-9+.-]*):/', $url, $match) === 1) {
            $scheme = strtolower($match[1]);
            $parts = parse_url($url);
            if (!in_array($scheme, ['http', 'https'], true)
                || !is_array($parts)
                || !isset($parts['host'])
                || isset($parts['user'])
                || isset($parts['pass'])
            ) {
                throw new UnsafeUrlException('Only HTTP and HTTPS absolute URLs are allowed.');
            }
        } else {
            $path = explode('?', explode('#', $url, 2)[0], 2)[0];
            $firstSegment = explode('/', $path, 2)[0];
            if (str_contains($firstSegment, ':')) {
                throw new UnsafeUrlException('The URL contains an ambiguous scheme.');
            }
        }

        return $this->attribute($url);
    }

    /** Encode data for a JavaScript value position; this is not CSS or HTML escaping. */
    public function javascriptData(mixed $value): string
    {
        try {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR
                | JSON_HEX_TAG
                | JSON_HEX_APOS
                | JSON_HEX_AMP
                | JSON_HEX_QUOT
                | JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE,
            );
        } catch (JsonException $failure) {
            throw new InvalidJavaScriptDataException('The value cannot be encoded as JavaScript data.', 0, $failure);
        }
    }

    private function scalar(string|int|float|bool|null $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'true' : 'false',
            default => (string) $value,
        };
    }
}
