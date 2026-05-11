<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

abstract class FluidTestCase extends TestCase
{
    protected string $outDir;

    protected function setUp(): void
    {
        $this->outDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR;
    }

    protected function assertEqualXml(mixed $xml, string $expected): void
    {
        $header = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        self::assertSame(trim($header . $expected), trim($xml->xml()));
    }

    protected function assertIsFluid(string $method, mixed ...$args): void
    {
        $instance = new \FluidXml\FluidXml();
        if (method_exists($instance, $method)) {
            self::assertInstanceOf(\FluidXml\FluidInterface::class, call_user_func([$instance, $method], ...$args));
        }
        $instance = $instance->query('/*');
        if (method_exists($instance, $method)) {
            self::assertInstanceOf(\FluidXml\FluidInterface::class, call_user_func([$instance, $method], ...$args));
        }
    }
}
