<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Domain\Strategy\Access;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Domain\Strategy\Access\IpListAccessStrategy;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final class IpListAccessStrategyTest extends TestCase
{
    public function testMatchesEquivalentIpv6Representations(): void
    {
        $strategy = new IpListAccessStrategy();
        $context = new FeatureContext('2001:db8::1', 42, [], 's1');

        self::assertTrue($strategy->isEnabled(
            ['ips' => ['2001:0db8:0:0:0:0:0:1']],
            $context,
        ));
    }

    public function testDoesNotMatchInvalidOrDifferentIpAddress(): void
    {
        $strategy = new IpListAccessStrategy();

        self::assertFalse($strategy->isEnabled(
            ['ips' => ['192.0.2.10']],
            new FeatureContext('not-an-ip', 42, [], 's1'),
        ));
        self::assertFalse($strategy->isEnabled(
            ['ips' => '192.0.2.11'],
            new FeatureContext('192.0.2.10', 42, [], 's1'),
        ));
    }
}
