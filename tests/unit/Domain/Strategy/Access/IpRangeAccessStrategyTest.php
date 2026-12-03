<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Domain\Strategy\Access;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Domain\Strategy\Access\IpRangeAccessStrategy;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final class IpRangeAccessStrategyTest extends TestCase
{
    public function testBothRangeBoundariesAreIncluded(): void
    {
        $strategy = new IpRangeAccessStrategy();
        $config = ['from' => '192.0.2.10', 'to' => '192.0.2.20'];

        self::assertTrue($strategy->isEnabled($config, new FeatureContext('192.0.2.10', 1, [], null)));
        self::assertTrue($strategy->isEnabled($config, new FeatureContext('192.0.2.20', 1, [], null)));
    }

    public function testRejectsAddressOutsideOrIncompatibleWithRange(): void
    {
        $strategy = new IpRangeAccessStrategy();

        self::assertFalse($strategy->isEnabled(
            ['from' => '192.0.2.10', 'to' => '192.0.2.20'],
            new FeatureContext('192.0.2.21', 1, [], null),
        ));
        self::assertFalse($strategy->isEnabled(
            ['from' => '192.0.2.10', 'to' => '2001:db8::10'],
            new FeatureContext('192.0.2.15', 1, [], null),
        ));
        self::assertFalse($strategy->isEnabled(
            ['from' => 'invalid', 'to' => '192.0.2.20'],
            new FeatureContext('192.0.2.15', 1, [], null),
        ));
    }
}
