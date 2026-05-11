<?php

declare(strict_types=1);

require_once __DIR__ . '/FluidTestCase.php';

use FluidXml\FluidXml;
use FluidXml\FluidContext;
use FluidXml\FluidNamespace;
use FluidXml\FluidRepeater;
use function FluidXml\fluidxml;
use function FluidXml\fluidns;
use function FluidXml\fluidify;

class FluidXmlTest extends FluidTestCase
{
    // -------------------------------------------------------------------------
    // FLUIDXML_VERSION
    // -------------------------------------------------------------------------

    public function testVersionIsDefined(): void
    {
        require_once dirname(__DIR__) . '/src/FluidXml.php';

        self::assertTrue(defined('FLUIDXML_VERSION'));
    }

    // -------------------------------------------------------------------------
    // fluidxml()
    // -------------------------------------------------------------------------

    public function testFluidxmlBehavesLikeConstructor(): void
    {
        $xml   = new FluidXml();
        $alias = fluidxml();

        self::assertSame($xml->xml(), $alias->xml());

        $options = [
            'root'       => 'root',
            'version'    => '1.2',
            'encoding'   => 'UTF-16',
            'stylesheet' => 'stylesheet.xsl',
        ];

        $xml   = new FluidXml(null, $options);
        $alias = fluidxml(null, $options);

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // fluidify()
    // -------------------------------------------------------------------------

    public function testFluidifyBehavesLikeLoad(): void
    {
        $file = $this->outDir . '.test_fluidify.xml';
        $doc  = "<root>\n"
              . "  <parent>content</parent>\n"
              . "</root>";

        file_put_contents($file, $doc);
        $xml   = FluidXml::load($file);
        $alias = fluidify($file);
        unlink($file);

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // fluidns()
    // -------------------------------------------------------------------------

    public function testFluidnsBehavesLikeNamespaceConstructor(): void
    {
        $ns    = new FluidNamespace('x', 'x.com');
        $alias = fluidns('x', 'x.com');

        self::assertSame($ns->id(), $alias->id());
        self::assertSame($ns->uri(), $alias->uri());
        self::assertSame($ns->mode(), $alias->mode());

        $ns    = new FluidNamespace('x', 'x.com', FluidNamespace::MODE_IMPLICIT);
        $alias = fluidns('x', 'x.com', FluidNamespace::MODE_IMPLICIT);

        self::assertSame($ns->id(), $alias->id());
        self::assertSame($ns->uri(), $alias->uri());
        self::assertSame($ns->mode(), $alias->mode());
    }

    // -------------------------------------------------------------------------
    // FluidXml (top-level)
    // -------------------------------------------------------------------------

    public function testThrowsInvokingNotExistingStaticMethod(): void
    {
        try {
            FluidXml::lload();
        } catch (\Exception $e) {
            $actual = $e;
        }

        self::assertInstanceOf(\Exception::class, $actual);
    }

    // -------------------------------------------------------------------------
    // :load()
    // -------------------------------------------------------------------------

    public function testLoadImportsXmlFile(): void
    {
        $file = $this->outDir . '.test_load.xml';
        $doc  = "<root>\n"
              . "  <parent>content</parent>\n"
              . "</root>";

        file_put_contents($file, $doc);
        $xml = FluidXml::load($file);
        unlink($file);

        $this->assertEqualXml($xml, $doc);
    }

    public function testLoadThrowsForNotExistingFile(): void
    {
        set_error_handler(function () {});
        try {
            $xml = FluidXml::load('.impossible.xml');
        } catch (\Exception $e) {
            $actual = $e;
        } finally {
            restore_error_handler();
        }

        self::assertInstanceOf(\Exception::class, $actual);
    }

    public function testLoadImportsXmlFileContainingDoctype(): void
    {
        $file = $this->outDir . '.test_load_doctype.xml';
        $doc  = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
              . "<!DOCTYPE fcpxml>\n"
              . "<fcpxml version=\"1.8\"><resources/></fcpxml>";

        file_put_contents($file, $doc);
        $xml = FluidXml::load($file);
        unlink($file);

        $expected = "<fcpxml version=\"1.8\">\n  <resources/>\n</fcpxml>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testLoadAcceptsLibxmlFlags(): void
    {
        $file = $this->outDir . '.test_load_flags.xml';
        $doc  = "<root>\n"
              . "  <item>value</item>\n"
              . "</root>";

        file_put_contents($file, $doc);
        $xml = FluidXml::load($file, \LIBXML_PARSEHUGE);
        unlink($file);

        $this->assertEqualXml($xml, $doc);
    }

    // -------------------------------------------------------------------------
    // .addChild() with DOCTYPE
    // -------------------------------------------------------------------------

    public function testAddChildDoesNotThrowWithDoctypeXmlString(): void
    {
        $xml    = new FluidXml(null);
        $xmlStr = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                . "<!DOCTYPE fcpxml>\n"
                . "<fcpxml version=\"1.8\"><resources/></fcpxml>";

        $xml->addChild($xmlStr);

        $expected = "<fcpxml version=\"1.8\">\n  <resources/>\n</fcpxml>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // :new()
    // -------------------------------------------------------------------------

    public function testNewBehavesLikeConstructor(): void
    {
        $xml = new FluidXml();
        eval('$alias = \FluidXml\FluidXml::new();');

        self::assertSame($xml->xml(), $alias->xml());

        $options = [
            'root'       => 'root',
            'version'    => '1.2',
            'encoding'   => 'UTF-16',
            'stylesheet' => 'stylesheet.xsl',
        ];

        $xml = new FluidXml($options);
        eval('$alias = \FluidXml\FluidXml::new($options);');

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // .__construct()
    // -------------------------------------------------------------------------

    public function testConstructCreatesUtf8Xml10DocumentWithDefaultRoot(): void
    {
        $xml = new FluidXml();

        $this->assertEqualXml($xml, "<doc/>");
    }

    public function testConstructCreatesDocumentWithCustomRootAsFirstOrSecondArgument(): void
    {
        $xml = new FluidXml('document');

        $expected = "<document/>";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml(null, ['root' => 'document']);
        $this->assertEqualXml($xml, $expected);
    }

    public function testConstructCreatesDocumentWithNoRoot(): void
    {
        $xml      = new FluidXml(null);
        $expected = "";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml(null, ['root' => null]);
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml('doc', ['root' => null]);
        $this->assertEqualXml($xml, $expected);
    }

    public function testConstructCreatesDocumentWithStylesheetAndRoot(): void
    {
        $stylesheet = "<?xml-stylesheet type=\"text/xsl\" "
                    . "encoding=\"UTF-8\" "
                    . "indent=\"yes\" "
                    . "href=\"http://servo-php.org/fluidxml\"?>";

        $xml = new FluidXml('doc', ['stylesheet' => 'http://servo-php.org/fluidxml']);

        $expected = $stylesheet . "\n" . "<doc/>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testConstructCreatesDocumentWithStylesheetAndNoRoot(): void
    {
        $stylesheet = "<?xml-stylesheet type=\"text/xsl\" "
                    . "encoding=\"UTF-8\" "
                    . "indent=\"yes\" "
                    . "href=\"http://servo-php.org/fluidxml\"?>";

        $xml = new FluidXml(null, ['stylesheet' => 'http://servo-php.org/fluidxml']);

        $expected = $stylesheet;
        $this->assertEqualXml($xml, $expected);
    }

    public function testConstructImportsXmlString(): void
    {
        $doc = "<root>\n"
             . "  <parent>content</parent>\n"
             . "</root>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);
        $exp = $dom->saveXML();

        $xml = new FluidXml("\n " . $exp);
        $this->assertEqualXml($xml, $doc);

        $xml = new FluidXml("\n " . substr($exp, strpos($exp, "\n") + 1));
        $this->assertEqualXml($xml, $doc);
    }

    public function testConstructImportsArrayWithAtSyntax(): void
    {
        $xml = new FluidXml(['root' => [
            'child1' => ['@id' => 1],
            'child2' => 'Text 2',
        ]]);

        $expected = "<root>\n"
                  . "  <child1 id=\"1\"/>\n"
                  . "  <child2>Text 2</child2>\n"
                  . "</root>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testConstructImportsDomDocument(): void
    {
        $doc = "<root>\n"
             . "  <parent>content</parent>\n"
             . "</root>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $xml = new FluidXml($dom);
        $this->assertEqualXml($xml, $doc);
    }

    public function testConstructImportsDomNode(): void
    {
        $doc = "<root>\n"
             . "  <parent>content</parent>\n"
             . "</root>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $domxp = new \DOMXPath($dom);
        $nodes = $domxp->query('/root/parent');
        $xml   = new FluidXml($nodes[0]);

        $this->assertEqualXml($xml, "<parent>content</parent>");
    }

    public function testConstructImportsDomNodeList(): void
    {
        $doc = "<root>\n"
             . "  <parent>content</parent>\n"
             . "</root>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $domxp = new \DOMXPath($dom);
        $nodes = $domxp->query('/root/parent');
        $xml   = new FluidXml($nodes);

        $this->assertEqualXml($xml, "<parent>content</parent>");
    }

    public function testConstructImportsSimpleXmlElement(): void
    {
        $doc = "<root>\n"
             . "  <parent>content</parent>\n"
             . "</root>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $xml = new FluidXml(simplexml_import_dom($dom));
        $this->assertEqualXml($xml, $doc);
    }

    public function testConstructImportsFluidXml(): void
    {
        $doc = "<root>\n"
             . "  <parent>content</parent>\n"
             . "</root>";

        $xml = new FluidXml(new FluidXml($doc));
        $this->assertEqualXml($xml, $doc);
    }

    public function testConstructImportsFluidContext(): void
    {
        $doc = "<root>\n"
             . "  <parent>content</parent>\n"
             . "</root>";

        $cx  = (new FluidXml($doc))->query('/root');
        $xml = new FluidXml($cx);

        $this->assertEqualXml($xml, $doc);
    }

    public function testConstructThrowsForNotSupportedDocuments(): void
    {
        try {
            $xml = new FluidXml(1);
        } catch (\Exception $e) {
            $actual = $e;
        }

        self::assertInstanceOf(\Exception::class, $actual);
    }

    public function testConstructThrowsInvokingNotExistingMethod(): void
    {
        $xml = new FluidXml();
        try {
            $xml->qquery();
        } catch (\Exception $e) {
            $actual = $e;
        }

        self::assertInstanceOf(\Exception::class, $actual);
    }

    // -------------------------------------------------------------------------
    // .namespace()
    // -------------------------------------------------------------------------

    public function testNamespaceIsFluid(): void
    {
        $xml = new FluidXml();
        self::assertInstanceOf(\FluidXml\FluidInterface::class, $xml->namespace('a', 'b'));
    }

    public function testNamespaceAcceptsNamespace(): void
    {
        $xml  = new FluidXml();
        $xNs  = new FluidNamespace('x', 'x.com');
        $xxNs = fluidns('xx', 'xx.com', FluidNamespace::MODE_IMPLICIT);
        $nss  = $xml->namespace($xNs)
                    ->namespace($xxNs)
                    ->namespaces();

        self::assertSame($xNs, $nss[$xNs->id()]);
        self::assertSame($xxNs, $nss[$xxNs->id()]);
    }

    public function testNamespaceAcceptsIdUriAndOptionalMode(): void
    {
        $xml = new FluidXml();

        $nss = $xml->namespace('x', 'x.com')
                   ->namespace('xx', 'xx.com', FluidNamespace::MODE_IMPLICIT)
                   ->namespaces();

        self::assertSame('x.com', $nss['x']->uri());
        self::assertSame(FluidNamespace::MODE_EXPLICIT, $nss['x']->mode());
        self::assertSame('xx.com', $nss['xx']->uri());
        self::assertSame(FluidNamespace::MODE_IMPLICIT, $nss['xx']->mode());
    }

    public function testNamespaceAcceptsVariableNamespacesArguments(): void
    {
        $xml  = new FluidXml();
        $xNs  = new FluidNamespace('x', 'x.com');
        $xxNs = fluidns('xx', 'xx.com', FluidNamespace::MODE_IMPLICIT);

        $nss = $xml->namespace($xNs, $xxNs)->namespaces();

        self::assertSame($xNs, $nss[$xNs->id()]);
        self::assertSame($xxNs, $nss[$xxNs->id()]);
    }

    // -------------------------------------------------------------------------
    // .query()
    // -------------------------------------------------------------------------

    public function testQueryIsFluid(): void
    {
        $this->assertIsFluid('query', '.');
    }

    public function testQueryAcceptsQueryReturningRootNodesXpath(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->query('/*');

        self::assertSame('doc', $cx[0]->nodeName);

        $xml->appendSibling('meta');
        $cx = $xml->query('/*');

        self::assertSame('doc', $cx[0]->nodeName);
        self::assertSame('meta', $cx[1]->nodeName);
    }

    public function testQueryAcceptsQueryReturningRootNodesCss(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->query(':root');

        self::assertSame('doc', $cx[0]->nodeName);

        $xml->appendSibling('meta');
        $cx = $xml->query(':root');

        self::assertSame('doc', $cx[0]->nodeName);
        self::assertSame('meta', $cx[1]->nodeName);
    }

    public function testQueryAcceptsArrayOfQueriesXpath(): void
    {
        $xml = new FluidXml();
        $xml->addChild('html', true)
            ->addChild(['head', 'body'])
            ->query(['//html', 'head', '//body'])
            ->setAttribute('lang', 'en');

        $expected = "<doc>\n"
                  . "  <html lang=\"en\">\n"
                  . "    <head lang=\"en\"/>\n"
                  . "    <body lang=\"en\"/>\n"
                  . "  </html>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testQueryAcceptsArrayOfQueriesXpathAndCss(): void
    {
        $xml = new FluidXml();
        $xml->addChild('html', true)
            ->addChild(['head', 'body'])
            ->query(['//html', 'head', '//body'])
            ->setAttribute('lang', 'en');

        $expected = "<doc>\n"
                  . "  <html lang=\"en\">\n"
                  . "    <head lang=\"en\"/>\n"
                  . "    <body lang=\"en\"/>\n"
                  . "  </html>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testQueryAcceptsVariableNumberOfQueriesXpathAndCss(): void
    {
        $xml = new FluidXml();
        $xml->addChild('html', true)
            ->addChild(['head', 'body'])
            ->query('//html', 'head', '//body')
            ->setAttribute('lang', 'en');

        $expected = "<doc>\n"
                  . "  <html lang=\"en\">\n"
                  . "    <head lang=\"en\"/>\n"
                  . "    <body lang=\"en\"/>\n"
                  . "  </html>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testQuerySupportsRelativeQueriesXpath(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild('html', true)
                   ->addChild(['head', 'body'])
                   ->query('./body');

        self::assertSame('body', $cx[0]->nodeName);

        $xml = new FluidXml();
        $xml->addChild('html', true)->addChild(['head', 'body']);
        $cx = $xml->query('/doc/html')->query('./head');

        self::assertSame('head', $cx[0]->nodeName);
    }

    public function testQueryQueriesRootFromSubQueryXpath(): void
    {
        $xml = new FluidXml();
        $xml->addChild('html', true)->addChild(['head', 'body']);
        $cx = $xml->query('/doc/html/body')
                  ->addChild('h1')
                  ->query('/doc/html/head');

        self::assertSame('head', $cx[0]->nodeName);
    }

    public function testQueryQueriesRootFromSubQueryCss(): void
    {
        $xml = new FluidXml();
        $xml->addChild('html', true)->addChild(['head', 'body']);
        $cx = $xml->query('body')
                  ->addChild('h1')
                  ->query(':root head');

        self::assertSame('head', $cx[0]->nodeName);
    }

    public function testQueryPerformsRelativeQueriesAscendingDomTree(): void
    {
        $xml = new FluidXml();
        $xml->addChild('html', true)
            ->addChild(['head', 'body'], true)
            ->query('../body')
            ->addChild('h1')
            ->query('../..')
            ->addChild('extra');

        $expected = "<doc>\n"
                  . "  <html>\n"
                  . "    <head/>\n"
                  . "    <body>\n"
                  . "      <h1/>\n"
                  . "    </body>\n"
                  . "  </html>\n"
                  . "  <extra/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testQueryQueriesNamespacedNodesXpath(): void
    {
        $xml  = new FluidXml();
        $xNs  = new FluidNamespace('x', 'x.com');
        $xxNs = fluidns('xx', 'xx.com', FluidNamespace::MODE_IMPLICIT);

        $xml->namespace($xNs, $xxNs);

        $xml->addChild('x:a',  true)
            ->addChild('x:b',  true)
            ->addChild('xx:c', true)
            ->addChild('xx:d', true)
            ->addChild('e',    true)
            ->addChild('x:f',  true)
            ->addChild('g');

        $r = $xml->query('/doc/a');
        self::assertSame(0, $r->length());

        $r = $xml->query('/doc/x:a');
        self::assertSame('x:a', $r[0]->nodeName);

        $r = $xml->query('/doc/x:a/x:b');
        self::assertSame('x:b', $r[0]->nodeName);

        $r = $xml->query('/doc/x:a/x:b/c');
        self::assertSame(0, $r->length());

        $r = $xml->query('/doc/x:a/x:b/xx:c');
        self::assertSame('c', $r[0]->nodeName);

        $r = $xml->query('/doc/x:a/x:b/xx:c/xx:d');
        self::assertSame('d', $r[0]->nodeName);

        $r = $xml->query('/doc/x:a/x:b/xx:c/xx:d/e');
        self::assertSame('e', $r[0]->nodeName);

        $r = $xml->query('/doc/x:a/x:b/xx:c/xx:d/e/f');
        self::assertSame(0, $r->length());

        $r = $xml->query('/doc/x:a/x:b/xx:c/xx:d/e/x:f');
        self::assertSame('x:f', $r[0]->nodeName);

        $r = $xml->query('/doc/x:a/x:b/xx:c/xx:d/e/x:f/g');
        self::assertSame('g', $r[0]->nodeName);
    }

    public function testQueryQueriesNamespacedNodesCss(): void
    {
        $xml  = new FluidXml();
        $xNs  = new FluidNamespace('x', 'x.com');
        $xxNs = fluidns('xx', 'xx.com', FluidNamespace::MODE_IMPLICIT);

        $xml->namespace($xNs, $xxNs);

        $xml->addChild('x:a',  true)
            ->addChild('x:b',  true)
            ->addChild('xx:c', true)
            ->addChild('xx:d', true)
            ->addChild('e',    true)
            ->addChild('x:f',  true)
            ->addChild('g');

        $r = $xml->query('a');
        self::assertSame(0, $r->length());

        $r = $xml->query('x|a');
        self::assertSame('x:a', $r[0]->nodeName);

        $r = $xml->query('x|a > x|b');
        self::assertSame('x:b', $r[0]->nodeName);

        $r = $xml->query('x|a > x|b > c');
        self::assertSame(0, $r->length());

        $r = $xml->query('x|a > x|b > xx|c');
        self::assertSame('c', $r[0]->nodeName);

        $r = $xml->query('x|a > x|b > xx|c > xx|d');
        self::assertSame('d', $r[0]->nodeName);

        $r = $xml->query('x|a > x|b > xx|c > xx|d > e');
        self::assertSame('e', $r[0]->nodeName);

        $r = $xml->query('x|a > x|b > xx|c > xx|d > e > f');
        self::assertSame(0, $r->length());

        $r = $xml->query('x|a > x|b > xx|c > xx|d > e > x|f');
        self::assertSame('x:f', $r[0]->nodeName);

        $r = $xml->query('x|a > x|b > xx|c > xx|d > e > x|f > g');
        self::assertSame('g', $r[0]->nodeName);
    }

    // -------------------------------------------------------------------------
    // .__invoke()
    // -------------------------------------------------------------------------

    public function testInvokeIsFluid(): void
    {
        $this->assertIsFluid('__invoke', '/*');
    }

    public function testInvokeBehavesLikeQuery(): void
    {
        $xml = new FluidXml();

        $actual   = $xml('/*');
        $expected = $xml->query('/*');
        self::assertEquals($expected, $actual);
    }

    // -------------------------------------------------------------------------
    // .each()
    // -------------------------------------------------------------------------

    public function testEachIsFluid(): void
    {
        $this->assertIsFluid('each', function () {});
    }

    public function testEachIteratesNodesInsideContext(): void
    {
        $xml = new FluidXml();

        $xml->each(function ($i, $n) {
            self::assertInstanceOf(FluidContext::class, $this);
            self::assertInstanceOf(\DOMNode::class, $n);
            self::assertSame(0, $i);
        });

        $xml->each('eachassert_FluidXmlTest');

        $xml->addChild('child1')->addChild('child2');

        $nodes = [];
        $index = 0;
        $xml->query('/doc/*')
            ->each(function ($i, $n) use (&$nodes, &$index) {
                $idx = $i + 1;
                $this->setText($n->nodeName . $idx);
                $nodes[] = $n;
                self::assertSame($index, $i);
                ++$index;
            });

        self::assertSame($xml->query('/doc/*')->array(), $nodes);

        $expected = "<doc>\n"
                  . "  <child1>child11</child1>\n"
                  . "  <child2>child22</child2>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml();
        $xml->addChild('child1')->addChild('child2');

        $xml->query('/doc/*')->each('eachsettext_FluidXmlTest');

        $expected = "<doc>\n"
                  . "  <child1>child11</child1>\n"
                  . "  <child2>child22</child2>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .map()
    // -------------------------------------------------------------------------

    public function testMapMapsOverNodesInsideContext(): void
    {
        $xml = new FluidXml();

        $xml->map(function ($i, $n) {
            self::assertInstanceOf(FluidContext::class, $this);
            self::assertInstanceOf(\DOMNode::class, $n);
            self::assertSame(0, $i);
        });

        $xml->map('mapassert_FluidXmlTest');

        $xml->addChild(['child1' => 'child1'])->addChild(['child2' => 'child2']);

        $actual = $xml->query('/doc/*')
            ->map(function ($i, $n) {
                $idx = $i + 1;
                return $n->nodeValue . $idx;
            });

        $expected = ['child11', 'child22'];
        self::assertSame($expected, $actual);

        $actual = $xml->query('/doc/*')->map('mapfn_FluidXmlTest');
        self::assertSame($expected, $actual);
    }

    // -------------------------------------------------------------------------
    // .filter()
    // -------------------------------------------------------------------------

    public function testFilterIsFluid(): void
    {
        $this->assertIsFluid('filter', function () {});
    }

    public function testFilterFiltersNodesInsideContext(): void
    {
        $xml = new FluidXml();

        $xml->filter(function ($i, $n) {
            self::assertInstanceOf(FluidContext::class, $this);
            self::assertInstanceOf(\DOMNode::class, $n);
            self::assertSame(0, $i);
        });

        $xml->each('filterassert_FluidXmlTest');
        $xml->times(4)->addChild('child');

        $index    = 0;
        $children = $xml->query('//child');

        $cx = $children->filter(function ($i, $n) use (&$index) {
            self::assertSame($index, $i);
            ++$index;

            if ($i === 0) {
                return true;
            }

            if (($i % 2) === 0) {
                return false;
            }
        });

        self::assertSame([$children[0], $children[1], $children[3]], $cx->array());

        $cx->setText('not filtered');

        $expected = "<doc>\n"
                  . "  <child>not filtered</child>\n"
                  . "  <child>not filtered</child>\n"
                  . "  <child/>\n"
                  . "  <child>not filtered</child>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .times()
    // -------------------------------------------------------------------------

    public function testTimesIsFluid(): void
    {
        self::assertInstanceOf(FluidRepeater::class, (new FluidXml())->times(4));
        $this->assertIsFluid('times', 4, function () {});
    }

    public function testTimesRepeatsFollowingMethodCall(): void
    {
        $xml = new FluidXml();

        $xml->times(2)
                ->add('child')
            ->add('lastchild');

        $expected = "<doc>\n"
                  . "  <child/>\n"
                  . "  <child/>\n"
                  . "  <lastchild/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testTimesSwitchesContext(): void
    {
        $xml = new FluidXml();

        $xml->times(2)
                ->add('child', true)
                    ->add('subchild');

        $expected = "<doc>\n"
                  . "  <child>\n"
                  . "    <subchild/>\n"
                  . "  </child>\n"
                  . "  <child>\n"
                  . "    <subchild/>\n"
                  . "  </child>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testTimesRepeatsClosureBoundToContext(): void
    {
        $xml = new FluidXml();

        $xml->add('parent', true)
                ->times(2, function ($i) {
                    $this->add("child{$i}");
                });

        $expected = "<doc>\n"
                  . "  <parent>\n"
                  . "    <child0/>\n"
                  . "    <child1/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testTimesRepeatsCallable(): void
    {
        $xml = new FluidXml();

        $xml->add('parent', true)
                ->times(2, 'addchild_FluidXmlTest');

        $expected = "<doc>\n"
                  . "  <parent>\n"
                  . "    <child0/>\n"
                  . "    <child1/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testTimesWithCallableDoesNotRepeatFollowingMethodCall(): void
    {
        $xml = new FluidXml();

        $xml->add('parent', true)
                ->times(2, function ($i) {
                    $this->add("child{$i}");
                })
                ->add('lastchild');

        $expected = "<doc>\n"
                  . "  <parent>\n"
                  . "    <child0/>\n"
                  . "    <child1/>\n"
                  . "    <lastchild/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .addChild()
    // -------------------------------------------------------------------------

    public function testAddChildIsFluid(): void
    {
        $this->assertIsFluid('addChild', 'a');
    }

    public function testAddChildAddsChildUsingArgumentSyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child1')
            ->addChild('parent', true)
            ->addChild('child2');

        $expected = "<doc>\n"
                  . "  <child1/>\n"
                  . "  <parent>\n"
                  . "    <child2/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildUsingArraySyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1'])
            ->addChild(['parent'], true)
            ->addChild(['child2']);

        $expected = "<doc>\n"
                  . "  <child1/>\n"
                  . "  <parent>\n"
                  . "    <child2/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithStringValueArgumentSyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child1', 'value1')
            ->addChild('parent', true)
                ->addChild('child2', 'value2');

        $expected = "<doc>\n"
                  . "  <child1>value1</child1>\n"
                  . "  <parent>\n"
                  . "    <child2>value2</child2>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithStringValueArraySyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1' => 'value1'])
            ->addChild('parent', true)
                ->addChild(['child2' => 'value2']);

        $expected = "<doc>\n"
                  . "  <child1>value1</child1>\n"
                  . "  <parent>\n"
                  . "    <child2>value2</child2>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithEmptyStringValueArgumentSyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child1', '')
            ->addChild('parent', true)
                ->addChild('child2', '');

        $expected = "<doc>\n"
                  . "  <child1/>\n"
                  . "  <parent>\n"
                  . "    <child2/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithEmptyStringValueArraySyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1' => ''])
            ->addChild('parent', true)
                ->addChild(['child2' => '']);

        $expected = "<doc>\n"
                  . "  <child1/>\n"
                  . "  <parent>\n"
                  . "    <child2/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithNullValueArgumentSyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child1', null)
            ->addChild('parent', true)
                ->addChild('child2', null);

        $expected = "<doc>\n"
                  . "  <child1/>\n"
                  . "  <parent>\n"
                  . "    <child2/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithNullValueArraySyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1' => null])
            ->addChild('parent', true)
                ->addChild(['child2' => null]);

        $expected = "<doc>\n"
                  . "  <child1/>\n"
                  . "  <parent>\n"
                  . "    <child2/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithIntegerValueArgumentSyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child1', 1)
            ->addChild('parent', true)
                ->addChild('child2', 1);

        $expected = "<doc>\n"
                  . "  <child1>1</child1>\n"
                  . "  <parent>\n"
                  . "    <child2>1</child2>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithIntegerValueArraySyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1' => 1])
            ->addChild('parent', true)
                ->addChild(['child2' => 1]);

        $expected = "<doc>\n"
                  . "  <child1>1</child1>\n"
                  . "  <parent>\n"
                  . "    <child2>1</child2>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithZeroValueArgumentSyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child1', 0)
            ->addChild('parent', true)
                ->addChild('child2', 0);

        $expected = "<doc>\n"
                  . "  <child1>0</child1>\n"
                  . "  <parent>\n"
                  . "    <child2>0</child2>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithZeroValueArraySyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1' => 0])
            ->addChild('parent', true)
                ->addChild(['child2' => 0]);

        $expected = "<doc>\n"
                  . "  <child1>0</child1>\n"
                  . "  <parent>\n"
                  . "    <child2>0</child2>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildEscapesXmlSpecialCharsArgumentSyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child1', 'a & b')
            ->addChild('parent', true)
                ->addChild('child2', 'a < b');

        $expected = "<doc>\n"
                  . "  <child1>a &amp; b</child1>\n"
                  . "  <parent>\n"
                  . "    <child2>a &lt; b</child2>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildEscapesXmlSpecialCharsArraySyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1' => 'Hello & World', 'child2' => 'Tom & Jerry']);

        $expected = "<doc>\n"
                  . "  <child1>Hello &amp; World</child1>\n"
                  . "  <child2>Tom &amp; Jerry</child2>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsManyChildrenWithAndWithoutValue(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1', 'child2', 'child3' => 'value3', 'child4' => 'value4'])
            ->addChild('parent', true)
            ->addChild(['child5', 'child6', 'child7' => 'value7', 'child8' => 'value8']);

        $expected = "<doc>\n"
                  . "  <child1/>\n"
                  . "  <child2/>\n"
                  . "  <child3>value3</child3>\n"
                  . "  <child4>value4</child4>\n"
                  . "  <parent>\n"
                  . "    <child5/>\n"
                  . "    <child6/>\n"
                  . "    <child7>value7</child7>\n"
                  . "    <child8>value8</child8>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsManyChildrenSameNameWithAndWithoutValue(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child', ['child'], ['child' => 'value1'], ['child' => 'value2']])
            ->addChild('parent', true)
            ->addChild(['child', ['child'], ['child' => 'value3'], ['child' => 'value4']]);

        $expected = "<doc>\n"
                  . "  <child/>\n"
                  . "  <child/>\n"
                  . "  <child>value1</child>\n"
                  . "  <child>value2</child>\n"
                  . "  <parent>\n"
                  . "    <child/>\n"
                  . "    <child/>\n"
                  . "    <child>value3</child>\n"
                  . "    <child>value4</child>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsManyChildrenWithNestedArrays(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1' => ['child11' => ['child111', 'child112' => 'value112'], 'child12' => 'value12'],
                        'child2' => ['child21', 'child22' => ['child221', 'child222']]])
            ->addChild('parent', true)
            ->addChild(['child3' => ['child31' => ['child311', 'child312' => 'value312'], 'child32' => 'value32'],
                        'child4' => ['child41', 'child42' => ['child421', 'child422']]]);

        $expected = <<<EOF
<doc>
  <child1>
    <child11>
      <child111/>
      <child112>value112</child112>
    </child11>
    <child12>value12</child12>
  </child1>
  <child2>
    <child21/>
    <child22>
      <child221/>
      <child222/>
    </child22>
  </child2>
  <parent>
    <child3>
      <child31>
        <child311/>
        <child312>value312</child312>
      </child31>
      <child32>value32</child32>
    </child3>
    <child4>
      <child41/>
      <child42>
        <child421/>
        <child422/>
      </child42>
    </child4>
  </parent>
</doc>
EOF;
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildWithSomeAttributes(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child1', ['class' => 'Class attr', 'id' => 'Id attr1'])
            ->addChild('parent', true)
            ->addChild('child2', ['class' => 'Class attr', 'id' => 'Id attr2']);

        $expected = "<doc>\n"
                  . "  <child1 class=\"Class attr\" id=\"Id attr1\"/>\n"
                  . "  <parent>\n"
                  . "    <child2 class=\"Class attr\" id=\"Id attr2\"/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsManyChildrenWithSomeAttributes(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1', 'child2'], ['class' => 'Class attr', 'id' => 'Id attr1'])
            ->addChild('parent', true)
            ->addChild(['child3', 'child4'], ['class' => 'Class attr', 'id' => 'Id attr2']);

        $expected = "<doc>\n"
                  . "  <child1 class=\"Class attr\" id=\"Id attr1\"/>\n"
                  . "  <child2 class=\"Class attr\" id=\"Id attr1\"/>\n"
                  . "  <parent>\n"
                  . "    <child3 class=\"Class attr\" id=\"Id attr2\"/>\n"
                  . "    <child4 class=\"Class attr\" id=\"Id attr2\"/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsChildrenWithAttributesAndTextUsingAtSyntax(): void
    {
        $xml   = new FluidXml();
        $attrs = [
            '@class' => 'Class attr',
            '@'      => 'Text content',
            '@id'    => 'Id attr',
        ];
        $xml->addChild(['child1' => $attrs])
            ->addChild(['child2' => $attrs], true)
                ->addChild(['child3' => $attrs]);

        $expected = "<doc>\n"
                  . "  <child1 class=\"Class attr\" id=\"Id attr\">Text content</child1>\n"
                  . "  <child2 class=\"Class attr\" id=\"Id attr\">"
                  .      "Text content"
                  .      "<child3 class=\"Class attr\" id=\"Id attr\">Text content</child3>"
                  .    "</child2>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsTextContentUsingAtTextAlias(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['child1' => ['@:text' => 'Hello']]);

        $expected = "<doc>\n"
                  . "  <child1>Hello</child1>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsCdataContentUsingAtCdataSyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['chapter' => [
            '@id'     => '1',
            '@:cdata' => 'Ideas About <The> Universe',
        ]]);

        $expected = "<doc>\n"
                  . "  <chapter id=\"1\"><![CDATA[Ideas About <The> Universe]]></chapter>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsCommentContentUsingAtCommentSyntax(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['node' => ['@:comment' => 'This is a comment']]);

        $expected = "<doc>\n"
                  . "  <node>\n"
                  . "    <!--This is a comment-->\n"
                  . "  </node>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildSwitchesContext(): void
    {
        $xml = new FluidXml();

        self::assertInstanceOf(FluidContext::class, $xml->addChild('child', true));
        self::assertInstanceOf(FluidContext::class, $xml->addChild('child', 'value', true));
        self::assertInstanceOf(FluidContext::class, $xml->addChild(['child1', 'child2'], true));
        self::assertInstanceOf(FluidContext::class, $xml->addChild(['child1' => 'value1', 'child2' => 'value2'], true));
        self::assertInstanceOf(FluidContext::class, $xml->addChild('child', ['attr' => 'value'], true));
        self::assertInstanceOf(FluidContext::class, $xml->addChild(['child1', 'child2'], ['attr' => 'value'], true));
    }

    public function testAddChildAddsNamespacedChildren(): void
    {
        $xml = new FluidXml();
        $xml->namespace(new FluidNamespace('x', 'x.com'));
        $xml->namespace(fluidns('xx', 'xx.com', FluidNamespace::MODE_IMPLICIT));
        $xml->addChild('x:xTag1', true)->addChild('x:xTag2');
        $xml->addChild('xx:xxTag1', true)->addChild('xx:xxTag2')->addChild('tag3');

        $expected = "<doc>\n"
                  . "  <x:xTag1 xmlns:x=\"x.com\">\n"
                  . "    <x:xTag2/>\n"
                  . "  </x:xTag1>\n"
                  . "  <xxTag1 xmlns=\"xx.com\">\n"
                  . "    <xxTag2/>\n"
                  . "    <tag3/>\n"
                  . "  </xxTag1>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildFillsDocumentWithXmlString(): void
    {
        $xml = new FluidXml(null);
        $xml->addChild('<root/>');

        $this->assertEqualXml($xml, "<root/>");
    }

    public function testAddChildFillsDocumentWithXmlStringWithMultipleRootNodes(): void
    {
        $xml = new FluidXml(null);
        $xml->addChild('<root1/><root2/>');

        $expected = "<root1/>\n"
                  . "<root2/>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsXmlStringWithMultipleRootNodes(): void
    {
        $xml = new FluidXml();
        $xml->addChild('<child1/><child2/>');

        $expected = "<doc>\n"
                  . "  <child1/>\n"
                  . "  <child2/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml();
        $xml->addChild('parent', true)
            ->addChild('<child1/><child2/>');

        $expected = "<doc>\n"
                  . "  <parent>\n"
                  . "    <child1/>\n"
                  . "    <child2/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildAddsDomDocument(): void
    {
        $doc = "<doc>\n"
             . "  <parent>content</parent>\n"
             . "</doc>";
        $dom = new \DOMDocument();
        $dom->loadXML('<parent>content</parent>');

        $xml = new FluidXml();
        $xml->addChild($dom);

        $this->assertEqualXml($xml, $doc);
    }

    public function testAddChildAddsDomNode(): void
    {
        $doc = "<doc>\n"
             . "  <parent>content</parent>\n"
             . "</doc>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $xp    = new \DOMXPath($dom);
        $nodes = $xp->query('/doc/parent');
        $xml   = new FluidXml();
        $xml->addChild($nodes[0]);

        $this->assertEqualXml($xml, $doc);
    }

    public function testAddChildAddsDomNodeList(): void
    {
        $doc = "<doc>\n"
             . "  <parent>content</parent>\n"
             . "</doc>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $xp    = new \DOMXPath($dom);
        $nodes = $xp->query('/doc/parent');
        $xml   = new FluidXml();
        $xml->addChild($nodes);

        $this->assertEqualXml($xml, $doc);
    }

    public function testAddChildAddsSimpleXmlElement(): void
    {
        $doc = "<doc>\n"
             . "  <parent>content</parent>\n"
             . "</doc>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $sxml = simplexml_import_dom($dom);
        $xml  = new FluidXml();
        $xml->addChild($sxml->children());

        $this->assertEqualXml($xml, $doc);
    }

    public function testAddChildAddsFluidXml(): void
    {
        $doc = "<doc>\n"
             . "  <parent>content</parent>\n"
             . "</doc>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $nodes = $dom->documentElement->childNodes;
        $fxml  = new FluidXml($nodes);
        $xml   = new FluidXml();
        $xml->addChild($fxml);

        $this->assertEqualXml($xml, $doc);
    }

    public function testAddChildAddsFluidContext(): void
    {
        $doc = "<doc>\n"
             . "  <parent>content</parent>\n"
             . "</doc>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $fxml = (new FluidXml($dom))->query('/doc/parent');
        $xml  = new FluidXml();
        $xml->addChild($fxml);

        $this->assertEqualXml($xml, $doc);
    }

    public function testAddChildAddsManyInstances(): void
    {
        $doc = "<doc>\n"
             . "  <parent>content</parent>\n"
             . "</doc>";
        $dom = new \DOMDocument();
        $dom->loadXML($doc);

        $fxml = (new FluidXml($dom))->query('/doc/parent');
        $xml  = new FluidXml();
        $xml->addChild([$fxml, 'imported' => $fxml]);

        $expected = "<doc>\n"
                  . "  <parent>content</parent>\n"
                  . "  <imported>\n"
                  . "    <parent>content</parent>\n"
                  . "  </imported>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddChildThrowsForNotSupportedInput(): void
    {
        $xml = new FluidXml();
        try {
            $xml->addChild(0);
        } catch (\Exception $e) {
            $actual = $e;
        }

        self::assertInstanceOf(\Exception::class, $actual);
    }

    // -------------------------------------------------------------------------
    // .add()
    // -------------------------------------------------------------------------

    public function testAddIsFluid(): void
    {
        $this->assertIsFluid('add', 'a');
    }

    public function testAddBehavesLikeAddChild(): void
    {
        $xml = new FluidXml();
        $xml->addChild('parent', true)
            ->addChild(['child1', 'child2'], ['class' => 'child']);

        $alias = new FluidXml();
        $alias->add('parent', true)
              ->add(['child1', 'child2'], ['class' => 'child']);

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // .prependSibling()
    // -------------------------------------------------------------------------

    public function testPrependSiblingIsFluid(): void
    {
        $this->assertIsFluid('prependSibling', 'a');
    }

    public function testPrependSiblingAddsMoreThanOneRootNodeToDocumentWithOneRoot(): void
    {
        $xml = new FluidXml();
        $xml->prependSibling('meta');
        $xml->prependSibling('extra');
        $cx = $xml->query('/*');

        self::assertSame('extra', $cx[0]->nodeName);
        self::assertSame('meta', $cx[1]->nodeName);
        self::assertSame('doc', $cx[2]->nodeName);
    }

    public function testPrependSiblingAddsMoreThanOneRootNodeToDocumentWithNoRoot(): void
    {
        $xml = new FluidXml(null);
        $xml->prependSibling('meta');
        $xml->prependSibling('extra');
        $cx = $xml->query('/*');

        self::assertSame('extra', $cx[0]->nodeName);
        self::assertSame('meta', $cx[1]->nodeName);
    }

    public function testPrependSiblingAddsSiblingNodeBeforeNode(): void
    {
        $xml = new FluidXml();
        $xml->addChild('parent', true)
            ->prependSibling('sibling1')
            ->prependSibling('sibling2');

        $expected = "<doc>\n"
                  . "  <sibling1/>\n"
                  . "  <sibling2/>\n"
                  . "  <parent/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testPrependSiblingAddsXmlDocumentInstanceBeforeNode(): void
    {
        $dom = new \DOMDocument();
        $dom->loadXML('<parent>content</parent>');

        $xml = new FluidXml();
        $xml->prependSibling($dom);

        $expected = "<parent>content</parent>\n"
                  . "<doc/>";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml();
        $xml->addChild('sibling', true)
            ->prependSibling($dom);

        $expected = "<doc>\n"
                  . "  <parent>content</parent>\n"
                  . "  <sibling/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .prepend()
    // -------------------------------------------------------------------------

    public function testPrependIsFluid(): void
    {
        $this->assertIsFluid('prepend', 'a');
    }

    public function testPrependBehavesLikePrependSibling(): void
    {
        $xml = new FluidXml();
        $xml->prependSibling('sibling1', true)
            ->prependSibling(['sibling2', 'sibling3'], ['class' => 'sibling']);

        $alias = new FluidXml();
        $alias->prepend('sibling1', true)
              ->prepend(['sibling2', 'sibling3'], ['class' => 'sibling']);

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // .appendSibling()
    // -------------------------------------------------------------------------

    public function testAppendSiblingIsFluid(): void
    {
        $this->assertIsFluid('appendSibling', 'a');
    }

    public function testAppendSiblingAddsMoreThanOneRootNodeToDocumentWithOneRoot(): void
    {
        $xml = new FluidXml();
        $xml->appendSibling('meta');
        $xml->appendSibling('extra');
        $cx = $xml->query('/*');

        self::assertSame('doc', $cx[0]->nodeName);
        self::assertSame('extra', $cx[1]->nodeName);
        self::assertSame('meta', $cx[2]->nodeName);
    }

    public function testAppendSiblingAddsMoreThanOneRootNodeToDocumentWithNoRoot(): void
    {
        $xml = new FluidXml(null);
        $xml->appendSibling('meta');
        $xml->appendSibling('extra');
        $cx = $xml->query('/*');

        self::assertSame('meta', $cx[0]->nodeName);
        self::assertSame('extra', $cx[1]->nodeName);
    }

    public function testAppendSiblingAddsSiblingNodeAfterNode(): void
    {
        $xml = new FluidXml();
        $xml->addChild('parent', true)
            ->appendSibling('sibling1')
            ->appendSibling('sibling2');

        $expected = "<doc>\n"
                  . "  <parent/>\n"
                  . "  <sibling2/>\n"
                  . "  <sibling1/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAppendSiblingAddsXmlDocumentInstanceAfterNode(): void
    {
        $dom = new \DOMDocument();
        $dom->loadXML('<parent>content</parent>');

        $xml = new FluidXml();
        $xml->appendSibling($dom);

        $expected = "<doc/>\n"
                  . "<parent>content</parent>";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml();
        $xml->addChild('sibling', true)
            ->appendSibling($dom);

        $expected = "<doc>\n"
                  . "  <sibling/>\n"
                  . "  <parent>content</parent>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .append()
    // -------------------------------------------------------------------------

    public function testAppendIsFluid(): void
    {
        $this->assertIsFluid('append', 'a');
    }

    public function testAppendBehavesLikeAppendSibling(): void
    {
        $xml = new FluidXml();
        $xml->appendSibling('sibling1', true)
            ->appendSibling(['sibling2', 'sibling3'], ['class' => 'sibling']);

        $alias = new FluidXml();
        $alias->append('sibling1', true)
              ->append(['sibling2', 'sibling3'], ['class' => 'sibling']);

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // .setAttribute()
    // -------------------------------------------------------------------------

    public function testSetAttributeIsFluid(): void
    {
        $this->assertIsFluid('setAttribute', 'a', 'b');
    }

    public function testSetAttributeSetsAttributesOfRootNode(): void
    {
        $xml = new FluidXml();
        $xml->setAttribute('attr1', 'Attr1 Value')
            ->setAttribute('attr2', 'Attr2 Value');

        $expected = "<doc attr1=\"Attr1 Value\" attr2=\"Attr2 Value\"/>";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml();
        $xml->setAttribute(['attr1' => 'Attr1 Value', 'attr2' => 'Attr2 Value']);

        $expected = "<doc attr1=\"Attr1 Value\" attr2=\"Attr2 Value\"/>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testSetAttributeChangesAttributesOfRootNode(): void
    {
        $xml = new FluidXml();
        $xml->setAttribute('attr1', 'Attr1 Value')
            ->setAttribute('attr2', 'Attr2 Value');

        $xml->setAttribute('attr2', 'Attr2 New Value');

        $expected = "<doc attr1=\"Attr1 Value\" attr2=\"Attr2 New Value\"/>";
        $this->assertEqualXml($xml, $expected);

        $xml->setAttribute('attr1', 'Attr1 New Value');

        $expected = "<doc attr1=\"Attr1 New Value\" attr2=\"Attr2 New Value\"/>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testSetAttributeSetsAttributesOfNode(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child', true)
            ->setAttribute('attr1', 'Attr1 Value')
            ->setAttribute('attr2', 'Attr2 Value');

        $expected = "<doc>\n"
                  . "  <child attr1=\"Attr1 Value\" attr2=\"Attr2 Value\"/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml();
        $xml->addChild('child', true)
            ->setAttribute(['attr1' => 'Attr1 Value', 'attr2' => 'Attr2 Value']);

        $expected = "<doc>\n"
                  . "  <child attr1=\"Attr1 Value\" attr2=\"Attr2 Value\"/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testSetAttributeSetsAttributesWithoutValuesOfNode(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child', true)
            ->setAttribute('attr1')
            ->setAttribute('attr2');

        $expected = "<doc>\n"
                  . "  <child attr1=\"\" attr2=\"\"/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml();
        $xml->addChild('child', true)
            ->setAttribute(['attr1', 'attr2']);

        $expected = "<doc>\n"
                  . "  <child attr1=\"\" attr2=\"\"/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testSetAttributeChangesAttributesOfNode(): void
    {
        $xml = new FluidXml();
        $xml->addChild('child', true)
            ->setAttribute('attr1', 'Attr1 Value')
            ->setAttribute('attr2', 'Attr2 Value')
            ->setAttribute('attr2', 'Attr2 New Value');

        $expected = "<doc>\n"
                  . "  <child attr1=\"Attr1 Value\" attr2=\"Attr2 New Value\"/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);

        $xml = new FluidXml();
        $xml->addChild('child', true)
            ->setAttribute(['attr1' => 'Attr1 Value', 'attr2' => 'Attr2 Value'])
            ->setAttribute('attr1', 'Attr1 New Value');

        $expected = "<doc>\n"
                  . "  <child attr1=\"Attr1 New Value\" attr2=\"Attr2 Value\"/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .attr()
    // -------------------------------------------------------------------------

    public function testAttrIsFluid(): void
    {
        $this->assertIsFluid('attr', 'a', 'b');
    }

    public function testAttrBehavesLikeSetAttribute(): void
    {
        $xml = new FluidXml();
        $xml->setAttribute('attr1', 'Value 1')
            ->setAttribute('attr2')
            ->setAttribute(['attr3' => 'Value 3', 'attr4' => 'Value 4'])
            ->setAttribute(['attr5', 'attr6'])
            ->addChild('child', true)
            ->setAttribute('attr1', 'Value 1')
            ->setAttribute('attr2')
            ->setAttribute(['attr3' => 'Value 3', 'attr4' => 'Value 4'])
            ->setAttribute(['attr5', 'attr6']);

        $alias = new FluidXml();
        $alias->attr('attr1', 'Value 1')
              ->attr('attr2')
              ->attr(['attr3' => 'Value 3', 'attr4' => 'Value 4'])
              ->attr(['attr5', 'attr6'])
              ->addChild('child', true)
              ->attr('attr1', 'Value 1')
              ->attr('attr2')
              ->attr(['attr3' => 'Value 3', 'attr4' => 'Value 4'])
              ->attr(['attr5', 'attr6']);

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // .setText()
    // -------------------------------------------------------------------------

    public function testSetTextIsFluid(): void
    {
        $this->assertIsFluid('setText', 'a');
    }

    public function testSetTextSetsOrChangesTextOfRootNode(): void
    {
        $xml = new FluidXml();
        $xml->setText('First Text')
            ->setText('Second Text');

        $expected = "<doc>Second Text</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testSetTextSetsOrChangesTextOfNode(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild('p', true);
        $cx->setText('First Text')
           ->setText('Second Text');

        $expected = "<doc>\n"
                  . "  <p>Second Text</p>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .text()
    // -------------------------------------------------------------------------

    public function testTextIsFluid(): void
    {
        $this->assertIsFluid('text', 'a');
    }

    public function testTextBehavesLikeSetText(): void
    {
        $xml = new FluidXml();
        $xml->setText('Text1')
            ->addChild('child', true)
            ->setText('Text2');

        $alias = new FluidXml();
        $alias->text('Text1')
              ->addChild('child', true)
              ->text('Text2');

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // .addText()
    // -------------------------------------------------------------------------

    public function testAddTextIsFluid(): void
    {
        $this->assertIsFluid('addText', 'a');
    }

    public function testAddTextAddsTextToRootNode(): void
    {
        $xml = new FluidXml();
        $xml->addText('First Line')
            ->addText('Second Line');

        $expected = "<doc>First LineSecond Line</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddTextAddsTextToNode(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild('p', true);
        $cx->addText('First Line')
           ->addText('Second Line');

        $expected = "<doc>\n"
                  . "  <p>First LineSecond Line</p>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .setCdata()
    // -------------------------------------------------------------------------

    public function testSetCdataIsFluid(): void
    {
        $this->assertIsFluid('setCdata', 'a');
    }

    public function testSetCdataSetsOrChangesCdataOfRootNode(): void
    {
        $xml = new FluidXml();
        $xml->setCdata('First Data')
            ->setCdata('Second Data');

        $expected = "<doc><![CDATA[Second Data]]></doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testSetCdataSetsOrChangesCdataOfNode(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild('p', true);
        $cx->setCdata('First Data')
           ->setCdata('Second Data');

        $expected = "<doc>\n"
                  . "  <p><![CDATA[Second Data]]></p>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .cdata()
    // -------------------------------------------------------------------------

    public function testCdataIsFluid(): void
    {
        $this->assertIsFluid('cdata', 'a');
    }

    public function testCdataBehavesLikeSetCdata(): void
    {
        $xml = new FluidXml();
        $xml->setCdata('Text1')
            ->addChild('child', true)
            ->setCdata('Text2');

        $alias = new FluidXml();
        $alias->cdata('Text1')
              ->addChild('child', true)
              ->cdata('Text2');

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // .addCdata()
    // -------------------------------------------------------------------------

    public function testAddCdataIsFluid(): void
    {
        $this->assertIsFluid('addCdata', 'a');
    }

    public function testAddCdataAddsCdataToRootNode(): void
    {
        $xml = new FluidXml();
        $xml->addCdata('// <, > are characters that should be escaped in a XML context.')
            ->addCdata('// Even & is a characters that should be escaped in a XML context.');

        $expected = "<doc>"
                  . "<![CDATA[// <, > are characters that should be escaped in a XML context.]]>"
                  . "<![CDATA[// Even & is a characters that should be escaped in a XML context.]]>"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddCdataAddsCdataToNode(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild('pre', true);
        $cx->addCdata('// <, > are characters that should be escaped in a XML context.')
           ->addCdata('// Even & is a characters that should be escaped in a XML context.');

        $expected = "<doc>\n"
                  . "  <pre>"
                  . "<![CDATA[// <, > are characters that should be escaped in a XML context.]]>"
                  . "<![CDATA[// Even & is a characters that should be escaped in a XML context.]]>"
                  .    "</pre>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .setComment()
    // -------------------------------------------------------------------------

    public function testSetCommentIsFluid(): void
    {
        $this->assertIsFluid('setComment', 'a');
    }

    public function testSetCommentSetsOrChangesCommentOfRootNode(): void
    {
        $xml = new FluidXml();
        $xml->setComment('First')
            ->setComment('Second');

        $expected = "<doc><!--Second--></doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testSetCommentSetsOrChangesCommentOfNode(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild('p', true);
        $cx->setComment('First')
           ->setComment('Second');

        $expected = "<doc>\n"
                  . "  <p><!--Second--></p>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .comment()
    // -------------------------------------------------------------------------

    public function testCommentIsFluid(): void
    {
        $this->assertIsFluid('comment', 'a');
    }

    public function testCommentBehavesLikeSetComment(): void
    {
        $xml = new FluidXml();
        $xml->setComment('Text1')
            ->addChild('child', true)
            ->setComment('Text2');

        $alias = new FluidXml();
        $alias->comment('Text1')
              ->addChild('child', true)
              ->comment('Text2');

        self::assertSame($xml->xml(), $alias->xml());
    }

    // -------------------------------------------------------------------------
    // .addComment()
    // -------------------------------------------------------------------------

    public function testAddCommentIsFluid(): void
    {
        $this->assertIsFluid('addComment', 'a');
    }

    public function testAddCommentAddsCommentsToRootNode(): void
    {
        $xml = new FluidXml();
        $xml->addComment('First')
            ->addComment('Second');

        $expected = "<doc>\n"
                  . "  <!--First-->\n"
                  . "  <!--Second-->\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testAddCommentAddsCommentsToNode(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild('pre', true);
        $cx->addComment('First')
           ->addComment('Second');

        $expected = "<doc>\n"
                  . "  <pre>\n"
                  . "    <!--First-->\n"
                  . "    <!--Second-->\n"
                  . "  </pre>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .remove()
    // -------------------------------------------------------------------------

    public function testRemoveIsFluid(): void
    {
        $this->assertIsFluid('remove', 'a');
    }

    public function testRemoveRemovesRootNode(): void
    {
        $xml = new FluidXml();
        $xml->addChild('parent', true)
            ->addChild(['child1', 'child2'], ['class' => 'removable']);

        $xml->remove();

        $this->assertEqualXml($xml, '');
    }

    public function testRemoveRemovesResultsOfPreviousQuery(): void
    {
        $xml = new FluidXml();
        $xml->addChild('parent', true)
            ->addChild(['child1', 'child2'], ['class' => 'removable']);

        $xml->query('//*[@class="removable"]')->remove();

        $expected = "<doc>\n"
                  . "  <parent/>\n"
                  . "</doc>";
        $this->assertEqualXml($xml, $expected);
    }

    public function testRemoveRemovesAbsoluteAndRelativeTargetsXpath(): void
    {
        $expected = "<doc>\n"
                  . "  <parent/>\n"
                  . "</doc>";

        $newDoc = function () {
            $xml = new FluidXml();
            $xml->addChild('parent', true)
                ->addChild(['child1', 'child2'], ['class' => 'removable']);
            return $xml;
        };

        $xml = $newDoc();
        $xml->remove('//*[@class="removable"]');
        $this->assertEqualXml($xml, $expected);

        $xml = $newDoc();
        $xml->query('/doc')->remove('//*[@class="removable"]');
        $this->assertEqualXml($xml, $expected);

        $xml = $newDoc();
        $xml->query('/doc/parent')->remove('./*[@class="removable"]');
        $this->assertEqualXml($xml, $expected);
    }

    public function testRemoveRemovesAbsoluteAndRelativeTargetsCss(): void
    {
        $expected = "<doc>\n"
                  . "  <parent/>\n"
                  . "</doc>";

        $newDoc = function () {
            $xml = new FluidXml();
            $xml->addChild('parent', true)
                ->addChild(['child1', 'child2'], ['class' => 'removable']);
            return $xml;
        };

        $xml = $newDoc();
        $xml->remove('.removable');
        $this->assertEqualXml($xml, $expected);

        $xml = $newDoc();
        $xml->query('/doc')->remove(':root .removable');
        $this->assertEqualXml($xml, $expected);

        $xml = $newDoc();
        $xml->query('/doc/parent')->remove('.removable');
        $this->assertEqualXml($xml, $expected);
    }

    public function testRemoveRemovesAbsoluteAndRelativeTargetsArrayOfQueriesXpathAndCss(): void
    {
        $expected = "<doc>\n"
                  . "  <parent/>\n"
                  . "</doc>";

        $newDoc = function () {
            $xml = new FluidXml();
            $xml->addChild('parent', true)
                ->addChild(['child1', 'child2'], ['class' => 'removable']);
            return $xml;
        };

        $xml = $newDoc();
        $xml->remove(['//child1', ':root child2']);
        $this->assertEqualXml($xml, $expected);

        $xml = $newDoc();
        $xml->query('/doc')->remove(['//child1', ':root child2']);
        $this->assertEqualXml($xml, $expected);

        $xml = $newDoc();
        $xml->query('/doc/parent')->remove(['./child1', 'child2']);
        $this->assertEqualXml($xml, $expected);
    }

    public function testRemoveRemovesAbsoluteAndRelativeTargetsVariableListOfQueriesXpathAndCss(): void
    {
        $expected = "<doc>\n"
                  . "  <parent/>\n"
                  . "</doc>";

        $newDoc = function () {
            $xml = new FluidXml();
            $xml->addChild('parent', true)
                ->addChild(['child1', 'child2'], ['class' => 'removable']);
            return $xml;
        };

        $xml = $newDoc();
        $xml->remove('//child1', ':root child2');
        $this->assertEqualXml($xml, $expected);

        $xml = $newDoc();
        $xml->query('/doc')->remove('//child1', ':root child2');
        $this->assertEqualXml($xml, $expected);

        $xml = $newDoc();
        $xml->query('/doc/parent')->remove('./child1', 'child2');
        $this->assertEqualXml($xml, $expected);
    }

    // -------------------------------------------------------------------------
    // .dom()
    // -------------------------------------------------------------------------

    public function testDomReturnsAssociatedDomDocumentInstance(): void
    {
        $xml = new FluidXml();

        self::assertInstanceOf(\DOMDocument::class, $xml->dom());
        self::assertInstanceOf(\DOMDocument::class, $xml->query('/*')->dom());
    }

    // -------------------------------------------------------------------------
    // .xml()
    // -------------------------------------------------------------------------

    public function testXmlReturnsDocumentAsXmlString(): void
    {
        $xml = new FluidXml();
        $xml->addChild('parent', true)
                ->addChild('child', 'content');

        $expected = "<doc>\n"
                  . "  <parent>\n"
                  . "    <child>content</child>\n"
                  . "  </parent>\n"
                  . "</doc>";

        $this->assertEqualXml($xml, $expected);
    }

    public function testXmlReturnsDocumentAsXmlStringWithoutXmlHeaders(): void
    {
        $xml = new FluidXml('doc', ['stylesheet' => 'x.com/style.xsl']);
        $xml->addChild('parent', true)
                ->addChild('child', 'content');

        $actual   = $xml->xml(true);
        $expected = "<doc>\n"
                  . "  <parent>\n"
                  . "    <child>content</child>\n"
                  . "  </parent>\n"
                  . "</doc>";
        self::assertSame($expected, $actual);
    }

    public function testXmlReturnsNodeAndDescendantsAsXmlString(): void
    {
        $xml = new FluidXml();
        $xml->addChild('parent', true)
                ->addText('parent content')
                ->addChild('child', 'content');

        $actual   = $xml->query('//parent')->xml();
        $expected = "<parent>parent content<child>content</child></parent>";
        self::assertSame($expected, $actual);

        $xml = new FluidXml();
        $xml->addChild('parent', true)
                ->addChild('child', 'content1')
                ->addChild('child', 'content2');

        $actual   = $xml->query('//child')->xml();
        $expected = "<child>content1</child>\n"
                  . "<child>content2</child>";
        self::assertSame($expected, $actual);
    }

    public function testXmlRendersEmptyElementsAsExplicitClosingTagsWithLibxmlNoemptytag(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['parent' => ['child1', 'child2']]);

        $actual   = $xml->xml(true, \LIBXML_NOEMPTYTAG);
        $expected = "<doc>\n"
                  . "  <parent>\n"
                  . "    <child1></child1>\n"
                  . "    <child2></child2>\n"
                  . "  </parent>\n"
                  . "</doc>";
        self::assertSame($expected, $actual);
    }

    public function testXmlPassesLibxmlNoemptytagThroughWhenQueryingContext(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['parent' => ['child1', 'child2']]);

        $actual   = $xml->query('//parent')->xml(false, \LIBXML_NOEMPTYTAG);
        $expected = "<parent>\n"
                  . "  <child1></child1>\n"
                  . "  <child2></child2>\n"
                  . "</parent>";
        self::assertSame($expected, $actual);
    }

    // -------------------------------------------------------------------------
    // .toArray()
    // -------------------------------------------------------------------------

    public function testToArrayExportsSimpleElementWithTextContent(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['type' => 'Herbivore']);

        $actual   = $xml->toArray();
        $expected = ['doc' => ['type' => 'Herbivore']];
        self::assertSame($expected, $actual);
    }

    public function testToArrayExportsAttributesUsingAtPrefix(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['animal' => ['@operation' => 'create', '@' => 'data']]);

        $actual   = $xml->toArray();
        $expected = ['doc' => ['animal' => ['@operation' => 'create', '@' => 'data']]];
        self::assertSame($expected, $actual);
    }

    public function testToArrayExportsNestedElementsAsNestedArrays(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['animal' => [
            '@operation' => 'create',
            'type'       => 'Herbivore',
            'attribute'  => ['legs' => '4', 'head' => '1'],
        ]]);

        $actual   = $xml->toArray();
        $expected = ['doc' => [
            'animal' => [
                '@operation' => 'create',
                'type'       => 'Herbivore',
                'attribute'  => ['legs' => '4', 'head' => '1'],
            ],
        ]];
        self::assertSame($expected, $actual);
    }

    public function testToArrayExportsRepeatedSiblingElementsAsIndexedArrays(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['chapters' => [
            ['chapter' => 'One'],
            ['chapter' => 'Two'],
        ]]);

        $actual   = $xml->toArray();
        $expected = ['doc' => [
            'chapters' => [
                ['chapter' => 'One'],
                ['chapter' => 'Two'],
            ],
        ]];
        self::assertSame($expected, $actual);
    }

    public function testToArrayExportsEmptyElementAsNull(): void
    {
        $xml = new FluidXml();
        $xml->addChild('empty');

        $actual   = $xml->toArray();
        $expected = ['doc' => ['empty' => null]];
        self::assertSame($expected, $actual);
    }

    public function testToArrayExportsQueriedNodesViaFluidContext(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['animal' => ['type' => 'Herbivore', 'legs' => '4']]);

        $actual   = $xml->query('//type')->toArray();
        $expected = [['type' => 'Herbivore']];
        self::assertSame($expected, $actual);
    }

    public function testToArrayExportsNamespaceDeclarationsUsingAtXmlnsPrefix(): void
    {
        $xml = new FluidXml('animal');
        $xml->namespace(new FluidNamespace('foo', 'http://foo.com'));
        $xml->addChild('foo:legs', '4');

        $actual   = $xml->toArray();
        $expected = ['animal' => [
            'foo:legs' => [
                '@xmlns:foo' => 'http://foo.com',
                '@'          => '4',
            ],
        ]];
        self::assertSame($expected, $actual);
    }

    // -------------------------------------------------------------------------
    // .toObject()
    // -------------------------------------------------------------------------

    public function testToObjectReturnsstdClassMirroringToArray(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['animal' => ['@operation' => 'create', 'type' => 'Herbivore']]);

        $obj = $xml->toObject();
        self::assertInstanceOf(\stdClass::class, $obj);
        self::assertInstanceOf(\stdClass::class, $obj->doc);
        self::assertInstanceOf(\stdClass::class, $obj->doc->animal);
        self::assertSame('create', $obj->doc->animal->{'@operation'});
        self::assertSame('Herbivore', $obj->doc->animal->type);
    }

    public function testToObjectPreservesIndexedArraysForRepeatedSiblings(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['chapters' => [
            ['chapter' => 'One'],
            ['chapter' => 'Two'],
        ]]);

        $obj = $xml->toObject();
        self::assertTrue(is_array($obj->doc->chapters));
        self::assertInstanceOf(\stdClass::class, $obj->doc->chapters[0]);
        self::assertSame('One', $obj->doc->chapters[0]->chapter);
    }

    public function testToObjectReturnsArrayOfstdClassForFluidContext(): void
    {
        $xml = new FluidXml();
        $xml->addChild(['animal' => ['type' => 'Herbivore', 'legs' => '4']]);

        $result = $xml->query('//animal')->toObject();
        self::assertTrue(is_array($result));
        self::assertInstanceOf(\stdClass::class, $result[0]);
        self::assertInstanceOf(\stdClass::class, $result[0]->animal);
        self::assertSame('Herbivore', $result[0]->animal->type);
    }

    // -------------------------------------------------------------------------
    // .__toString()
    // -------------------------------------------------------------------------

    public function testToStringBehavesLikeXml(): void
    {
        $xml = new FluidXml();
        $cx  = $xml->addChild('parent', true)->addChild(['child1', 'child2']);

        $actual   = trim("$xml");
        $expected = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                  . "<doc>\n"
                  . "  <parent>\n"
                  . "    <child1/>\n"
                  . "    <child2/>\n"
                  . "  </parent>\n"
                  . "</doc>";
        self::assertSame($expected, $actual);

        $actual   = "$cx";
        $expected = "<parent>\n"
                  . "  <child1/>\n"
                  . "  <child2/>\n"
                  . "</parent>";
        self::assertSame($expected, $actual);
    }

    // -------------------------------------------------------------------------
    // .html()
    // -------------------------------------------------------------------------

    public function testHtmlReturnsDocumentAsValidHtml5String(): void
    {
        $xml = new FluidXml([
            'html' => ['body' => ['input', 'div']],
        ]);

        $actual   = $xml->html();
        $expected = "<!DOCTYPE html>\n"
                  . "<html>\n"
                  . "  <body>\n"
                  . "    <input/>\n"
                  . "    <div></div>\n"
                  . "  </body>\n"
                  . "</html>";
        self::assertSame($expected, $actual);
    }

    public function testHtmlReturnsDocumentAsValidHtml5StringWithoutDoctype(): void
    {
        $xml = new FluidXml([
            'html' => ['body' => ['input', 'div']],
        ]);

        $actual   = $xml->html(true);
        $expected = "<html>\n"
                  . "  <body>\n"
                  . "    <input/>\n"
                  . "    <div></div>\n"
                  . "  </body>\n"
                  . "</html>";
        self::assertSame($expected, $actual);
    }

    public function testHtmlReturnsNodeAndDescendantsAsHtmlString(): void
    {
        $xml = new FluidXml([
            'html' => ['body' => ['input', 'div']],
        ]);

        $actual   = $xml->query('//body/*')->html();
        $expected = "<input/>\n"
                  . "<div></div>";
        self::assertSame($expected, $actual);
    }

    // -------------------------------------------------------------------------
    // .save()
    // -------------------------------------------------------------------------

    public function testSaveIsFluid(): void
    {
        $file = $this->outDir . '.test_save0.xml';
        $this->assertIsFluid('save', $file);
        unlink($file);
    }

    public function testSaveStoresEntireXmlDocumentInFile(): void
    {
        $xml = new FluidXml();
        $xml->addChild('parent', true)->addChild('child', 'content');

        $file = $this->outDir . '.test_save1.xml';
        $xml->save($file);

        $actual   = trim(file_get_contents($file));
        $expected = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                  . "<doc>\n"
                  . "  <parent>\n"
                  . "    <child>content</child>\n"
                  . "  </parent>\n"
                  . "</doc>";

        unlink($file);

        self::assertSame($expected, $actual);
    }

    public function testSaveStoresFragmentOfXmlDocumentInFile(): void
    {
        $xml = new FluidXml();
        $xml->addChild('parent', true)->addChild('child', 'content');

        $file = $this->outDir . '.test_save2.xml';
        $xml->query('//child')->save($file);

        $actual   = trim(file_get_contents($file));
        $expected = "<child>content</child>";

        unlink($file);

        self::assertSame($expected, $actual);
    }

    public function testSaveThrowsForNotWritableFile(): void
    {
        $xml = new FluidXml();

        set_error_handler(function () {});
        try {
            $xml->save('/.impossible/tmp/out.xml');
        } catch (\Exception $e) {
            $actual = $e;
        } finally {
            restore_error_handler();
        }

        self::assertInstanceOf(\Exception::class, $actual);
    }
}

// Free-standing callables used in .each() / .map() / .filter() / .times() tests

function eachassert_FluidXmlTest(\FluidXml\FluidContext $cx, int $i, \DOMNode $n): void
{
    assert($cx instanceof \FluidXml\FluidContext);
    assert($n instanceof \DOMNode);
    assert($i === 0);
}

function eachsettext_FluidXmlTest(\FluidXml\FluidContext $cx, int $i, \DOMNode $n): void
{
    $idx = $i + 1;
    $cx->setText($n->nodeName . $idx);
}

function mapassert_FluidXmlTest(\FluidXml\FluidContext $cx, int $i, \DOMNode $n): void
{
    assert($cx instanceof \FluidXml\FluidContext);
    assert($n instanceof \DOMNode);
    assert($i === 0);
}

function mapfn_FluidXmlTest(\FluidXml\FluidContext $cx, int $i, \DOMNode $n): string
{
    $idx = $i + 1;
    return $n->nodeValue . $idx;
}

function filterassert_FluidXmlTest(\FluidXml\FluidContext $cx, int $i, \DOMNode $n): void
{
    assert($cx instanceof \FluidXml\FluidContext);
    assert($n instanceof \DOMNode);
    assert($i === 0);
}

function addchild_FluidXmlTest(\FluidXml\FluidContext $parent, int $i): void
{
    $parent->add("child{$i}");
}
