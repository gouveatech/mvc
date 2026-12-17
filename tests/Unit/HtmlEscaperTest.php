<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Tests\Unit;

use GouveaTech\Mvc\Exception\InvalidJavaScriptDataException;
use GouveaTech\Mvc\Exception\UnsafeUrlException;
use GouveaTech\Mvc\View\HtmlEscaper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HtmlEscaperTest extends TestCase
{
    public function testTextAndAttributeEscapingHandleQuotesAndInvalidUtf8(): void
    {
        $escaper = new HtmlEscaper();

        self::assertSame('&lt;&quot;&apos;&amp;', $escaper->text('<"\'&'));
        self::assertSame('&lt;&quot;&apos;&amp;', $escaper->attribute('<"\'&'));
        self::assertStringContainsString("\u{FFFD}", $escaper->text("bad\xFF"));
    }

    public function testSafeUrlAttributeAcceptsRelativeAndHttpUrls(): void
    {
        $escaper = new HtmlEscaper();

        self::assertSame('/products/101?next=a:b', $escaper->urlAttribute('/products/101?next=a:b'));
        self::assertSame('https://example.test/a?b=1&amp;c=2', $escaper->urlAttribute('https://example.test/a?b=1&c=2'));
    }

    #[DataProvider('unsafeUrls')]
    public function testUnsafeUrlSchemesAndSyntaxAreRejected(string $url): void
    {
        $this->expectException(UnsafeUrlException::class);
        (new HtmlEscaper())->urlAttribute($url);
    }

    /** @return iterable<string, array{string}> */
    public static function unsafeUrls(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'data' => ['data:text/html,hello'];
        yield 'protocol relative' => ['//example.test/path'];
        yield 'backslash' => ['\\\\example.test\\path'];
        yield 'control escape' => ['/path%0dheader'];
        yield 'invalid escape' => ['/path%2'];
        yield 'credentials' => ['https://user:pass@example.test/'];
    }

    public function testJavascriptDataUsesJsonHexEscapesAndRejectsInvalidUtf8(): void
    {
        $escaper = new HtmlEscaper();

        self::assertSame('"\\u003C/script\\u003E"', $escaper->javascriptData('</script>'));
        $this->expectException(InvalidJavaScriptDataException::class);
        $escaper->javascriptData("\xFF");
    }
}
