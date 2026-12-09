<?php

declare(strict_types=1);

namespace Tests\Smoke;

use PHPUnit\Framework\TestCase;

final class EnvironmentTest extends TestCase
{
    public function testPhpVersionIsAtLeast85(): void
    {
        self::assertGreaterThanOrEqual(80500, PHP_VERSION_ID);
    }
}
