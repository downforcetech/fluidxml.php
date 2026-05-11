<?php

declare(strict_types=1);

require_once __DIR__ . '/FluidTestCase.php';

use FluidXml\FluidXml;
use FluidXml\FluidContext;
use FluidXml\FluidDocument;
use FluidXml\FluidInsertionHandler;

class FluidContextTest extends FluidTestCase
{
    public function testIsIterableReturningDomNodeObjects(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild(['head', 'body'], true);

        self::assertInstanceOf(\Iterator::class, $cx);

        $representation = [];
        foreach ($cx as $k => $v) {
            self::assertTrue(is_int($k));
            self::assertInstanceOf(\DOMNode::class, $v);
            $representation[$k] = $v->nodeName;
        }

        self::assertSame([0 => 'head', 1 => 'body'], $representation);
    }

    // -------------------------------------------------------------------------
    // .__construct()
    // -------------------------------------------------------------------------

    public function testConstructAcceptsDomDocument(): void
    {
        $xml = new FluidXml();

        $doc     = new FluidDocument();
        $handler = new FluidInsertionHandler($doc);
        $newCx   = new FluidContext($doc, $handler, $xml->dom());

        self::assertSame($xml->dom(), $newCx[0]);
    }

    public function testConstructAcceptsDomNode(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild(['head'], true);

        $doc     = new FluidDocument();
        $handler = new FluidInsertionHandler($doc);
        $newCx   = new FluidContext($doc, $handler, $cx[0]);

        self::assertSame($cx->array(), $newCx->array());
    }

    public function testConstructAcceptsArrayOfDomNode(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild(['head', 'body'], true);

        $doc     = new FluidDocument();
        $handler = new FluidInsertionHandler($doc);
        $newCx   = new FluidContext($doc, $handler, $cx->array());

        self::assertSame($cx->array(), $newCx->array());
    }

    public function testConstructAcceptsDomNodeList(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild(['head', 'body'], true);
        $dom = $xml->dom();

        $domxp = new \DOMXPath($dom);
        $nodes = $domxp->query('/doc/*');

        $doc     = new FluidDocument();
        $handler = new FluidInsertionHandler($doc);
        $newCx   = new FluidContext($doc, $handler, $nodes);

        self::assertSame($cx->array(), $newCx->array());
    }

    public function testConstructAcceptsFluidContext(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild(['head', 'body'], true);

        $doc     = new FluidDocument();
        $handler = new FluidInsertionHandler($doc);
        $newCx   = new FluidContext($doc, $handler, $cx);

        self::assertSame($cx->array(), $newCx->array());
    }

    public function testConstructThrowsForNotSupportedDocument(): void
    {
        $doc     = new FluidDocument();
        $handler = new FluidInsertionHandler($doc);

        try {
            new FluidContext($doc, $handler, 'node');
        } catch (\Exception $e) {
            $actual = $e;
        }

        self::assertInstanceOf(\Exception::class, $actual);
    }

    // -------------------------------------------------------------------------
    // []
    // -------------------------------------------------------------------------

    public function testArrayAccessAccessesNodesInsideContext(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild(['head', 'body'], true);

        self::assertInstanceOf(\DOMElement::class, $cx[0]);
        self::assertInstanceOf(\DOMElement::class, $cx[1]);
    }

    public function testArrayAccessBehavesLikeArray(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild(['head', 'body', 'extra'], true);

        self::assertTrue(isset($cx[0]));
        self::assertFalse(isset($cx[3]));
        self::assertNull($cx[3]);

        try {
            $cx[] = "value";
        } catch (\Exception $e) {
            $actual = $e;
        }
        self::assertInstanceOf(\Exception::class, $actual);

        unset($cx[1]);

        self::assertSame('head', $cx[0]->nodeName);
        self::assertSame('extra', $cx[1]->nodeName);
    }

    // -------------------------------------------------------------------------
    // .array()
    // -------------------------------------------------------------------------

    public function testArrayReturnsArrayOfNodesInsideContext(): void
    {
        $xml = new FluidXml(null);

        $a = $xml->array();

        self::assertTrue(is_array($a));
        self::assertCount(1, $a);
        self::assertSame([$xml->dom()], $a);

        $xml = new FluidXml();

        $a = $xml->array();

        self::assertTrue(is_array($a));
        self::assertCount(1, $a);
        self::assertSame([$xml->dom()->documentElement], $a);

        $cx = $xml->addChild(['head', 'body'], true);

        $a = $cx->array();

        self::assertTrue(is_array($a));
        self::assertCount(2, $a);
    }

    // -------------------------------------------------------------------------
    // .length()
    // -------------------------------------------------------------------------

    public function testLengthReturnsNumberOfNodesInsideContext(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->query('/*');

        self::assertSame(1, $xml->length());
        self::assertSame(1, $cx->length());

        $cx = $xml->addChild(['child1', 'child2'], true);
        self::assertSame(2, $cx->length());

        $cx = $cx->addChild(['subchild1', 'subchild2', 'subchild3']);
        self::assertSame(2, $cx->length());

        $cx = $cx->addChild(['subchild4', 'subchild5', 'subchild6', 'subchild7'], true);
        self::assertSame(8, $cx->length());

        $expected = "<doc>\n"
                  . "  <child1>\n"
                  . "    <subchild1/>\n"
                  . "    <subchild2/>\n"
                  . "    <subchild3/>\n"
                  . "    <subchild4/>\n"
                  . "    <subchild5/>\n"
                  . "    <subchild6/>\n"
                  . "    <subchild7/>\n"
                  . "  </child1>\n"
                  . "  <child2>\n"
                  . "    <subchild1/>\n"
                  . "    <subchild2/>\n"
                  . "    <subchild3/>\n"
                  . "    <subchild4/>\n"
                  . "    <subchild5/>\n"
                  . "    <subchild6/>\n"
                  . "    <subchild7/>\n"
                  . "  </child2>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .size()
    // -------------------------------------------------------------------------

    public function testSizeBehavesLikeLength(): void
    {
        $xml = new FluidXml();

        self::assertSame($xml->length(), $xml->size());

        $cx = $xml->addChild('parent', true)->addChild(['child1', 'child2']);

        self::assertSame($cx->length(), $cx->size());
    }
}
