<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Tests\Unit;

use GouveaTech\Mvc\Exception\InvalidMvcConfigurationException;
use GouveaTech\Mvc\Exception\UnsafeViewPathException;
use GouveaTech\Mvc\Exception\ViewNotFoundException;
use GouveaTech\Mvc\Tests\Support\TemporaryDirectory;
use GouveaTech\Mvc\View\ViewPathResolver;
use PHPUnit\Framework\TestCase;

final class ViewPathResolverTest extends TestCase
{
    private TemporaryDirectory $views;

    protected function setUp(): void
    {
        $this->views = TemporaryDirectory::create();
    }

    protected function tearDown(): void
    {
        $this->views->remove();
    }

    public function testResolvesExistingPhpViewInsideConfiguredRoot(): void
    {
        $path = $this->views->writeView('pages.home', '<?php echo "home";');

        self::assertSame(realpath($path), (new ViewPathResolver([$this->views->path]))->resolve('pages.home'));
    }

    public function testMissingViewHasNoAbsolutePathInMessage(): void
    {
        $this->expectException(ViewNotFoundException::class);
        $this->expectExceptionMessage('The requested view could not be resolved.');
        (new ViewPathResolver([$this->views->path]))->resolve('pages.missing');
    }

    public function testInvalidRootWrappersAreRejected(): void
    {
        $this->expectException(InvalidMvcConfigurationException::class);
        new ViewPathResolver(['php://filter/resource=/etc/passwd']);
    }

    public function testSymlinkResolvingOutsideRootIsRejected(): void
    {
        $outside = TemporaryDirectory::create();
        try {
            $target = $outside->writeView('secret', '<?php echo "secret";');
            $link = $this->views->path . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . 'secret.php';
            mkdir(dirname($link), 0700, true);
            if (!@symlink($target, $link)) {
                self::markTestSkipped('The operating system does not permit creating a symbolic link for this test.');
            }
            $this->expectException(UnsafeViewPathException::class);
            (new ViewPathResolver([$this->views->path]))->resolve('pages.secret');
        } finally {
            $outside->remove();
        }
    }
}
