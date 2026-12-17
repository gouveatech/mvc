<?php

declare(strict_types=1);

namespace GouveaTech\Mvc\Tests\Unit;

use GouveaTech\Mvc\Exception\CircularTemplateReferenceException;
use GouveaTech\Mvc\Exception\ConcurrentRenderingException;
use GouveaTech\Mvc\Exception\InvalidMvcConfigurationException;
use GouveaTech\Mvc\Exception\OutputBufferException;
use GouveaTech\Mvc\Exception\RenderingException;
use GouveaTech\Mvc\Exception\TemplateDepthLimitException;
use GouveaTech\Mvc\Tests\Support\TemporaryDirectory;
use GouveaTech\Mvc\View\ComponentInterface;
use GouveaTech\Mvc\View\ComponentRegistry;
use GouveaTech\Mvc\View\HtmlEscaper;
use GouveaTech\Mvc\View\RenderContext;
use GouveaTech\Mvc\View\RenderCoordinator;
use GouveaTech\Mvc\View\ViewPathResolver;
use GouveaTech\Mvc\View\ViewRenderer;
use Fiber;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ViewRendererTest extends TestCase
{
    private TemporaryDirectory $views;
    private ViewRenderer $renderer;

    protected function setUp(): void
    {
        $this->views = TemporaryDirectory::create();
        $this->renderer = $this->makeRenderer();
    }

    protected function tearDown(): void
    {
        $this->views->remove();
    }

    public function testDataIsExplicitAndCannotReplaceTheContextObject(): void
    {
        $this->view('pages.home', '<?= $context->text($context->get("title")) ?>|<?= $context->text($context->get("context")) ?>|<?= get_class($context) ?>');

        self::assertSame(
            '&lt;hello&gt;|not a context object|GouveaTech\\Mvc\\View\\RenderContext',
            $this->renderer->render('pages.home', ['title' => '<hello>', 'context' => 'not a context object']),
        );
    }

    public function testLayoutsSectionsAndLocallyScopedPartialsRenderTogether(): void
    {
        $this->view('pages.home', <<<'PHP'
<?php
$context->captureSection('title', static function () use ($context): void {
    echo $context->text($context->get('title'));
});
?>
page=<?= $context->text($context->get('title')) ?>;partial=<?= $context->partial('partials.child', ['local' => 'visible']) ?>
PHP);
        $this->view('partials.child', '<?= $context->text($context->get("local")) ?>:<?= $context->text($context->get("title", "not inherited")) ?>');
        $this->view('layouts.app', '<title><?= $context->sectionContent("title", "missing") ?></title><?= $context->content() ?>');

        self::assertSame(
            '<title>&lt;title&gt;</title>page=&lt;title&gt;;partial=visible:not inherited',
            $this->renderer->render('pages.home', ['title' => '<title>'], 'layouts.app'),
        );
    }

    public function testLastSectionDefinitionWinsAndRenderStateDoesNotLeak(): void
    {
        $this->view('pages.with-section', <<<'PHP'
<?php
$context->section('badge', 'first');
$context->section('badge', 'last');
?>
page
PHP);
        $this->view('pages.blank', 'blank');
        $this->view('layouts.app', '<?= $context->sectionContent("badge", "default") ?>:<?= $context->content() ?>');

        self::assertSame('last:page', $this->renderer->render('pages.with-section', [], 'layouts.app'));
        self::assertSame('default:blank', $this->renderer->render('pages.blank', [], 'layouts.app'));
    }

    public function testPartialRecursionIsRejected(): void
    {
        $this->view('pages.a', '<?= $context->partial("pages.b") ?>');
        $this->view('pages.b', '<?= $context->partial("pages.a") ?>');

        $this->expectException(CircularTemplateReferenceException::class);
        $this->renderer->renderWithoutLayout('pages.a');
    }

    public function testComponentRecursionIsRejected(): void
    {
        $component = new class implements ComponentInterface {
            public function render(RenderContext $context, array $properties, array $slots = []): string
            {
                return $context->component('loop');
            }
        };
        $renderer = $this->makeRenderer(['loop' => $component]);
        $this->view('pages.loop', '<?= $context->component("loop") ?>');

        $this->expectException(CircularTemplateReferenceException::class);
        $renderer->renderWithoutLayout('pages.loop');
    }

    public function testMaximumTemplateDepthIsEnforced(): void
    {
        $this->view('pages.a', '<?= $context->partial("pages.b") ?>');
        $this->view('pages.b', '<?= $context->partial("pages.c") ?>');
        $this->view('pages.c', 'end');
        $renderer = $this->makeRenderer(maxDepth: 2);

        $this->expectException(TemplateDepthLimitException::class);
        $renderer->renderWithoutLayout('pages.a');
    }

    public function testDirectRendererConstructionCannotBypassDepthBounds(): void
    {
        $this->expectException(InvalidMvcConfigurationException::class);
        $this->makeRenderer(maxDepth: 0);
    }

    public function testNestedOutputBufferingPreservesCallerBuffer(): void
    {
        $this->view('pages.home', 'rendered');
        $baseLevel = ob_get_level();
        ob_start();
        echo 'before:';
        $callerLevel = ob_get_level();

        try {
            $result = $this->renderer->renderWithoutLayout('pages.home');
            self::assertSame('rendered', $result);
            self::assertSame($callerLevel, ob_get_level());
            echo 'after';
            $contents = ob_get_clean();
            self::assertSame('before:after', $contents);
        } finally {
            while (ob_get_level() > $baseLevel) {
                ob_end_clean();
            }
        }
    }

    public function testTemplateExceptionDoesNotReturnPartialOutputOrLeakBuffer(): void
    {
        $this->view('pages.failure', '<?php echo "partial"; throw new RuntimeException("synthetic failure");');
        ob_start();
        echo 'caller';
        $callerLevel = ob_get_level();

        try {
            try {
                $this->renderer->renderWithoutLayout('pages.failure');
                self::fail('Expected a template failure.');
            } catch (RenderingException $failure) {
                self::assertInstanceOf(RuntimeException::class, $failure->getPrevious());
            }
            self::assertSame($callerLevel, ob_get_level());
            self::assertSame('caller', ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }

    public function testUnclosedTemplateBufferIsDiscardedAndRejected(): void
    {
        $this->view('pages.unbalanced', '<?php ob_start(); echo "partial";');
        ob_start();
        echo 'caller';
        $callerLevel = ob_get_level();

        try {
            $this->expectException(OutputBufferException::class);
            $this->renderer->renderWithoutLayout('pages.unbalanced');
        } finally {
            self::assertSame($callerLevel, ob_get_level());
            self::assertSame('caller', ob_get_contents());
            ob_end_clean();
        }
    }

    public function testEarlyClosureOfRendererBufferCannotCloseCallerBuffer(): void
    {
        $this->view('pages.closed-buffer', '<?php ob_end_clean(); echo "discarded";');
        ob_start();
        echo 'caller';
        $callerLevel = ob_get_level();

        try {
            $this->expectException(OutputBufferException::class);
            $this->renderer->renderWithoutLayout('pages.closed-buffer');
        } finally {
            self::assertSame($callerLevel, ob_get_level());
            self::assertSame('caller', ob_get_contents());
            ob_end_clean();
        }
    }

    public function testContextsExpireAfterRenderFinishes(): void
    {
        $this->view('pages.save-context', '<?php $GLOBALS["mvc_test_context"] = $context; echo "done";');
        $this->renderer->renderWithoutLayout('pages.save-context');
        $context = $GLOBALS['mvc_test_context'];
        unset($GLOBALS['mvc_test_context']);
        self::assertInstanceOf(RenderContext::class, $context);

        $this->expectException(RenderingException::class);
        $context->get('anything');
    }

    public function testRendererRejectsOverlappingFiberRender(): void
    {
        $this->view('pages.suspended', '<?php Fiber::suspend(); echo "rendered";');
        $fiber = new Fiber(fn (): string => $this->renderer->renderWithoutLayout('pages.suspended'));

        self::assertNull($fiber->start());
        $rejected = false;
        try {
            $this->renderer->renderWithoutLayout('pages.suspended');
        } catch (ConcurrentRenderingException) {
            $rejected = true;
        }
        self::assertTrue($rejected);

        $fiber->resume();
        self::assertSame('rendered', $fiber->getReturn());
    }

    /** @param array<string, ComponentInterface> $components */
    private function makeRenderer(array $components = [], int $maxDepth = 32): ViewRenderer
    {
        return new ViewRenderer(
            new ViewPathResolver([$this->views->path]),
            new ComponentRegistry($components),
            new HtmlEscaper(),
            new RenderCoordinator(),
            maxTemplateDepth: $maxDepth,
        );
    }

    private function view(string $name, string $source): void
    {
        $this->views->writeView($name, $source);
    }
}
