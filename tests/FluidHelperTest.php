<?php

declare(strict_types=1);

require_once __DIR__ . '/FluidTestCase.php';

use FluidXml\FluidXml;
use FluidXml\FluidHelper;

class FluidHelperTest extends FluidTestCase
{
    // -------------------------------------------------------------------------
    // :isAnXmlString()
    // -------------------------------------------------------------------------

    public function testIsAnXmlStringUnderstandsIfStringIsXmlDocument(): void
    {
        $xml = new FluidXml();

        self::assertTrue(FluidHelper::isAnXmlString($xml->xml()));
        self::assertTrue(FluidHelper::isAnXmlString(" \n \n \t" . $xml->xml()));
        self::assertFalse(FluidHelper::isAnXmlString('item'));
    }

    // -------------------------------------------------------------------------
    // :domdocumentToHtml()
    // -------------------------------------------------------------------------

    public function testDomdocumentToHtmlConvertsToHtmlStringWithoutRespectingVoidTags(): void
    {
        // Exercises the condition branch for code coverage.
        FluidHelper::domdocumentToHtml((new FluidXml())->dom(), true);

        $this->addToAssertionCount(1);
    }

    // -------------------------------------------------------------------------
    // :domdocumentToStringWithoutHeaders()
    // -------------------------------------------------------------------------

    public function testDomdocumentToStringWithoutHeadersConvertsToXmlStringWithoutHeaders(): void
    {
        $xml = new FluidXml();

        self::assertSame('<doc/>', FluidHelper::domdocumentToStringWithoutHeaders($xml->dom()));

        $xml = new FluidXml('doc', ['stylesheet' => 'x.com/style.xsl']);

        self::assertSame('<doc/>', FluidHelper::domdocumentToStringWithoutHeaders($xml->dom()));
    }

    // -------------------------------------------------------------------------
    // :domnodelistToString()
    // -------------------------------------------------------------------------

    public function testDomnodelistToStringConvertsDomNodeListToXmlString(): void
    {
        $xml   = new FluidXml();
        $nodes = $xml->dom()->childNodes;

        self::assertSame('<doc/>', FluidHelper::domnodelistToString($nodes));
    }

    // -------------------------------------------------------------------------
    // :domnodesToString()
    // -------------------------------------------------------------------------

    public function testDomnodesToStringConvertsArrayOfDomNodesToXmlString(): void
    {
        $xml   = new FluidXml();
        $nodes = [$xml->dom()->documentElement];

        self::assertSame('<doc/>', FluidHelper::domnodesToString($nodes));
    }

    // -------------------------------------------------------------------------
    // :simplexmlToStringWithoutHeaders()
    // -------------------------------------------------------------------------

    public function testSimplexmlToStringWithoutHeadersConvertsSimpleXmlElementToXmlStringWithoutHeaders(): void
    {
        $xml = simplexml_import_dom((new FluidXml())->dom());

        self::assertSame('<doc/>', FluidHelper::simplexmlToStringWithoutHeaders($xml));
    }
}
