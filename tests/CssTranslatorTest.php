<?php

declare(strict_types=1);

require_once __DIR__ . '/FluidTestCase.php';

use FluidXml\FluidXml;
use FluidXml\FluidNamespace;

class CssTranslatorTest extends FluidTestCase
{
    protected FluidXml $hml;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hml = new FluidXml(['html' => [
            'body' => [
                'div' => [
                    ['p'     => ['@class' => 'a', '@id' => '123', ['span']]],
                    ['h1'    => ['@class' => 'b']],
                    ['shape' => ['@class' => 'c']],
                    ['p'     => ['@class' => 'a b']],
                    ['p'     => ['@class' => 'a']],
                    ['span'  => ['@class' => 'b']],
                ],
            ],
        ]]);

        $this->hml->namespace('svg', 'http://svg.org');
        $this->hml->query('//body')
            ->add('svg:svg', true)
                ->add('svg:shape')
                ->add('svg:shape');
    }

    // -------------------------------------------------------------------------
    // .xpath()
    // -------------------------------------------------------------------------

    public function testXpathSupportsCssSelectorA(): void
    {
        self::assertSame($this->hml->query('//p')->array(), $this->hml->query('p')->array());
        self::assertSame(3, $this->hml->query('p')->size());
    }

    public function testXpathSupportsCssSelectorNsA(): void
    {
        self::assertSame($this->hml->query('//svg:shape')->array(), $this->hml->query('svg|shape')->array());
        self::assertSame(2, $this->hml->query('svg|shape')->size());
    }

    public function testXpathSupportsCssSelectorWildcardNsA(): void
    {
        self::assertSame(
            $this->hml->query('[local-name() = "shape"]')->array(),
            $this->hml->query('*|shape')->array()
        );
        self::assertSame(3, $this->hml->query('*|shape')->size());
    }

    public function testXpathSupportsCssSelectorRoot(): void
    {
        self::assertSame($this->hml->query('/*')->array(), $this->hml->query(':root')->array());
        self::assertSame(1, $this->hml->query(':root')->size());
    }

    public function testXpathSupportsCssSelectorId(): void
    {
        self::assertSame($this->hml->query('//*[@id="123"]')->array(), $this->hml->query('#123')->array());
        self::assertSame(1, $this->hml->query('#123')->size());
    }

    public function testXpathSupportsCssSelectorClassClass(): void
    {
        self::assertSame($this->hml->query('//p')->array(), $this->hml->query('.a')->array());
        self::assertSame(3, $this->hml->query('.a')->size());

        self::assertSame($this->hml->query('//p[2]')->array(), $this->hml->query('.a.b')->array());
        self::assertSame(1, $this->hml->query('.a.b')->size());

        self::assertSame($this->hml->query('//h1')->array(), $this->hml->query('h1.b')->array());
        self::assertSame(1, $this->hml->query('h1.b')->size());
    }

    public function testXpathSupportsCssSelectorAttr(): void
    {
        self::assertSame($this->hml->query('//div/*')->array(), $this->hml->query('[class]')->array());
        self::assertSame(6, $this->hml->query('[class]')->size());

        self::assertSame($this->hml->query('//*[@id]')->array(), $this->hml->query('[id]')->array());
        self::assertSame(1, $this->hml->query('[id]')->size());
    }

    public function testXpathSupportsCssSelectorAttrEqVal(): void
    {
        self::assertSame($this->hml->query('//p[@id]')->array(), $this->hml->query('p[id="123"]')->array());
        self::assertSame(1, $this->hml->query('p[id="123"]')->size());

        self::assertSame($this->hml->query('//*[@class="a"]')->array(), $this->hml->query('[class="a"]')->array());
        self::assertSame(2, $this->hml->query('[class="a"]')->size());
    }

    public function testXpathSupportsCssSelectorDescendant(): void
    {
        self::assertSame($this->hml->query('//div//span')->array(), $this->hml->query('div span')->array());
        self::assertSame(2, $this->hml->query('div span')->size());
    }

    public function testXpathSupportsCssSelectorDirectChild(): void
    {
        self::assertSame($this->hml->query('//div/p')->array(), $this->hml->query('div > p')->array());
        self::assertSame(3, $this->hml->query('div > p')->size());
    }

    public function testXpathSupportsCssSelectorUnion(): void
    {
        self::assertSame($this->hml->query('//p|//div')->array(), $this->hml->query('p, div')->array());
        self::assertSame(4, $this->hml->query('p, div')->size());
    }

    public function testXpathSupportsCssSelectorAdjacentSibling(): void
    {
        self::assertSame($this->hml->query('//p[3]')->array(), $this->hml->query('p + p')->array());
        self::assertSame(1, $this->hml->query('p + p')->size());
    }

    public function testXpathSupportsCssSelectorGeneralSibling(): void
    {
        self::assertSame($this->hml->query('//p[2]|//p[3]')->array(), $this->hml->query('h1 ~ p')->array());
        self::assertSame(2, $this->hml->query('h1 ~ p')->size());
    }

    public function testXpathSupportsMixingCssSelectors(): void
    {
        $expected = $this->hml->query('//p/span|//div|//*[@class="a"]|//*[@class="a b"]')->array();
        $actual   = $this->hml->query(':root #123 span, div, :root .a')->array();

        self::assertSame($expected, $actual);
        self::assertSame(5, $this->hml->query(':root #123 span, div, :root .a')->size());
    }
}
