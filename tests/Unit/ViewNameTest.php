<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Tests\Unit;

use GouveaTech\Mvc\Exception\InvalidViewNameException;
use GouveaTech\Mvc\View\ViewName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ViewNameTest extends TestCase
{
    public function testLogicalNameBecomesPhpRelativePath(): void
    {
        $name = new ViewName('pages.account.profile-card');

        self::assertSame(
            'pages' . DIRECTORY_SEPARATOR . 'account' . DIRECTORY_SEPARATOR . 'profile-card.php',
            $name->relativePhpPath(),
        );
    }

    #[DataProvider('invalidNames')]
    public function testUnsafeOrUnexpectedNamesAreRejected(string $name): void
    {
        $this->expectException(InvalidViewNameException::class);
        new ViewName($name);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'dot segment' => ['pages..home'];
        yield 'traversal' => ['../secret'];
        yield 'backslash' => ['pages\\secret'];
        yield 'slash' => ['pages/secret'];
        yield 'absolute' => ['C:\\secret'];
        yield 'wrapper' => ['php://filter'];
        yield 'php extension' => ['pages.home.php'];
        yield 'html extension' => ['pages.home.html'];
        yield 'nul byte' => ["pages\0home"];
        yield 'control character' => ["pages\x1fhome"];
        yield 'non ascii' => ['páginas.home'];
    }
}
