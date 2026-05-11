<?php

declare(strict_types=1);

require_once __DIR__ . '/FluidTestCase.php';

use FluidXml\FluidNamespace;

class FluidNamespaceTest extends FluidTestCase
{
    // -------------------------------------------------------------------------
    // .__construct()
    // -------------------------------------------------------------------------

    public function testConstructAcceptsIdUriAndOptionalMode(): void
    {
        $nsId   = 'x';
        $nsUri  = 'x.com';
        $nsMode = FluidNamespace::MODE_EXPLICIT;
        $ns     = new FluidNamespace($nsId, $nsUri);

        self::assertSame($nsId, $ns->id());
        self::assertSame($nsUri, $ns->uri());
        self::assertSame($nsMode, $ns->mode());

        $nsMode = FluidNamespace::MODE_IMPLICIT;
        $ns     = new FluidNamespace($nsId, $nsUri, $nsMode);

        self::assertSame($nsMode, $ns->mode());
    }

    // -------------------------------------------------------------------------
    // .id()
    // -------------------------------------------------------------------------

    public function testIdReturnsNamespaceId(): void
    {
        $nsId = 'x';
        $ns   = new FluidNamespace($nsId, 'x.com');

        self::assertSame($nsId, $ns->id());
    }

    // -------------------------------------------------------------------------
    // .uri()
    // -------------------------------------------------------------------------

    public function testUriReturnsNamespaceUri(): void
    {
        $nsUri = 'x.com';
        $ns    = new FluidNamespace('x', $nsUri);

        self::assertSame($nsUri, $ns->uri());
    }

    // -------------------------------------------------------------------------
    // .mode()
    // -------------------------------------------------------------------------

    public function testModeReturnsNamespaceMode(): void
    {
        $nsId  = 'x';
        $nsUri = 'x.com';
        $ns    = new FluidNamespace($nsId, $nsUri);

        self::assertSame(FluidNamespace::MODE_EXPLICIT, $ns->mode());

        $nsMode = FluidNamespace::MODE_IMPLICIT;
        $ns     = new FluidNamespace($nsId, $nsUri, $nsMode);

        self::assertSame($nsMode, $ns->mode());
    }

    // -------------------------------------------------------------------------
    // .querify() / __invoke
    // -------------------------------------------------------------------------

    public function testQuerifyFormatsXpathQueryToUseNamespaceId(): void
    {
        $ns = new FluidNamespace('x', 'x.com');

        self::assertSame('x:current/x:child', $ns('current/child'));
        self::assertSame('//x:current/x:child', $ns('//current/child'));

        $ns = new FluidNamespace('x', 'x.com', FluidNamespace::MODE_IMPLICIT);

        self::assertSame('x:current/x:child', $ns('current/child'));
        self::assertSame('//x:current/x:child', $ns('//current/child'));
    }
}
