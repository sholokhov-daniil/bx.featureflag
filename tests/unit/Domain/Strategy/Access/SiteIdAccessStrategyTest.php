<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Domain\Strategy\Access;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Domain\Strategy\Access\SiteIdAccessStrategy;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final class SiteIdAccessStrategyTest extends TestCase
{
    public function testSiteIdMustMatchExactly(): void
    {
        $strategy = new SiteIdAccessStrategy();

        self::assertTrue($strategy->isEnabled(
            ['siteIds' => ['s1', 's2']],
            new FeatureContext(null, 42, [], 's1'),
        ));
        self::assertFalse($strategy->isEnabled(
            ['siteIds' => ['s1', 's2']],
            new FeatureContext(null, 42, [], 'S1'),
        ));
    }

    public function testMissingSiteIdIsDenied(): void
    {
        $strategy = new SiteIdAccessStrategy();

        self::assertFalse($strategy->isEnabled(
            ['siteIds' => ['s1']],
            new FeatureContext(null, 42, [], null),
        ));
    }
}
