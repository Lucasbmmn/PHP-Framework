<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\View\Renderer;

use JsonSerializable;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Presentation\View\Exception\TemplateNotFoundException;
use Lucasbmmn\Framework\Presentation\View\Exception\ViewRenderException;
use Lucasbmmn\Framework\Presentation\View\Property\SmartyProperties;
use Lucasbmmn\Framework\Presentation\View\Renderer\SmartyViewRendererEngine;
use Override;
use PHPUnit\Framework\TestCase;
use Smarty\Exception as SmartyException;
use Smarty\Smarty;
use stdClass;

final class SmartyViewRendererEngineTest extends TestCase
{
    public function testSupportsEngines(): void
    {
        $smarty = self::createStub(Smarty::class);
        $props = new SmartyProperties('templates', 'templates_c');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        self::assertTrue($engine->supports('smarty'));
        self::assertFalse($engine->supports('default'));
        self::assertFalse($engine->supports('twig'));
    }

    public function testRenderFetchesTemplateFromSmarty(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('home.tpl')
            ->willReturn(true);
        $smarty->expects(self::once())
            ->method('assign')
            ->with('title', 'Welcome');
        $smarty->expects(self::once())
            ->method('clearAllAssign');
        $smarty->expects(self::once())
            ->method('fetch')
            ->with('home.tpl')
            ->willReturn('<h1>Welcome</h1>');

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        $output = $engine->render('home', ['title' => 'Welcome']);

        self::assertSame('<h1>Welcome</h1>', $output);
    }

    public function testRenderThrowsTemplateNotFoundExceptionWhenTemplateMissing(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('missing_page.tpl')
            ->willReturn(false);

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        $this->expectException(TemplateNotFoundException::class);
        $this->expectExceptionMessageIs("Template 'missing_page.tpl' not found.");

        $engine->render('missing_page', []);
    }

    public function testRenderWithJsonSerializableObjectData(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('profile.tpl')
            ->willReturn(true);
        $smarty->expects(self::exactly(2))
            ->method('assign')
            ->willReturnCallback(fn (string $key, mixed $val) => $this);
        $smarty->expects(self::once())
            ->method('fetch')
            ->with('profile.tpl')
            ->willReturn('<p>Profile</p>');

        $dataObject = new class implements JsonSerializable {
            /**
             * @return array<string, string>
             */
            #[Override]
            public function jsonSerialize(): array
            {
                return ['username' => 'alice', 'role' => 'admin'];
            }
        };

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        $output = $engine->render('profile', $dataObject);
        self::assertSame('<p>Profile</p>', $output);
    }

    public function testRenderWithGenericObjectData(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('user.tpl')
            ->willReturn(true);
        $smarty->expects(self::once())
            ->method('assign')
            ->with('name', 'Bob');
        $smarty->expects(self::once())
            ->method('fetch')
            ->with('user.tpl')
            ->willReturn('<p>User</p>');

        $genericObj = new stdClass();
        $genericObj->name = 'Bob';

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        $output = $engine->render('user', $genericObj);
        self::assertSame('<p>User</p>', $output);
    }

    public function testRenderWithObjectContainingDataProperty(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('envelope.tpl')
            ->willReturn(true);
        $smarty->expects(self::once())
            ->method('assign')
            ->with('data', ['item1', 'item2']);
        $smarty->expects(self::once())
            ->method('fetch')
            ->with('envelope.tpl')
            ->willReturn('<p>Envelope</p>');

        $envelopeObj = new stdClass();
        $envelopeObj->data = ['item1', 'item2'];

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        $output = $engine->render('envelope', $envelopeObj);
        self::assertSame('<p>Envelope</p>', $output);
    }

    public function testRenderWithNullData(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('about.tpl')
            ->willReturn(true);
        $smarty->expects(self::never())
            ->method('assign');
        $smarty->expects(self::once())
            ->method('fetch')
            ->with('about.tpl')
            ->willReturn('<p>About</p>');

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        $output = $engine->render('about', null);
        self::assertSame('<p>About</p>', $output);
    }

    public function testRenderWhenTemplateAlreadyHasExtension(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('contact.tpl')
            ->willReturn(true);
        $smarty->expects(self::once())
            ->method('fetch')
            ->with('contact.tpl')
            ->willReturn('<p>Contact</p>');

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        $output = $engine->render('contact.tpl', []);
        self::assertSame('<p>Contact</p>', $output);
    }

    public function testRenderThrowsInvalidArgumentExceptionWhenDataIsScalar(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('page.tpl')
            ->willReturn(true);

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('View data must be an array or an object with extractable properties, int given.');

        $engine->render('page.tpl', 12345);
    }

    public function testRenderThrowsInvalidArgumentExceptionWhenObjectHasNonArrayJsonSerialize(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('page.tpl')
            ->willReturn(true);

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        $scalarJsonObj = new class implements JsonSerializable {
            #[Override]
            public function jsonSerialize(): string
            {
                return 'non-array-scalar';
            }
        };

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('View data must be an array or an object with extractable properties, ' . get_debug_type($scalarJsonObj) . ' given.');

        $engine->render('page.tpl', $scalarJsonObj);
    }

    public function testRenderThrowsViewRenderExceptionWhenSmartyFetchThrows(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('broken.tpl')
            ->willReturn(true);
        $smarty->expects(self::once())
            ->method('clearAllAssign');

        $smartyException = new SmartyException('Syntax error in template');
        $smarty->expects(self::once())
            ->method('fetch')
            ->with('broken.tpl')
            ->willThrowException($smartyException);

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        try {
            $engine->render('broken', ['var' => 'val']);
            self::fail('Expected ViewRenderException was not thrown.');
        } catch (ViewRenderException $e) {
            self::assertSame("Failed to render template 'broken.tpl': Syntax error in template", $e->getMessage());
            self::assertSame($smartyException, $e->getPrevious());
        }
    }

    public function testRenderThrowsViewRenderExceptionWhenTemplateExistsThrowsSmartyException(): void
    {
        $smarty = $this->createMock(Smarty::class);
        $smartyException = new SmartyException('Resource handler error');
        $smarty->expects(self::once())
            ->method('templateExists')
            ->with('broken.tpl')
            ->willThrowException($smartyException);
        $smarty->expects(self::once())
            ->method('clearAllAssign');

        $props = new SmartyProperties('templates', 'templates_c', '.tpl');
        $engine = new SmartyViewRendererEngine($smarty, $props);

        try {
            $engine->render('broken', ['var' => 'val']);
            self::fail('Expected ViewRenderException was not thrown.');
        } catch (ViewRenderException $e) {
            self::assertSame("Failed to render template 'broken.tpl': Resource handler error", $e->getMessage());
            self::assertSame($smartyException, $e->getPrevious());
        }
    }
}
