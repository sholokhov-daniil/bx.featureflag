<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Domain\Strategy\Access;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Domain\Strategy\Access\UserGroupAccessStrategy;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final class UserGroupAccessStrategyTest extends TestCase
{
    public function testAllowsUserWithAtLeastOneConfiguredGroup(): void
    {
        $strategy = new UserGroupAccessStrategy();

        self::assertTrue($strategy->isEnabled(
            ['groupIds' => [2, 5]],
            new FeatureContext(null, 42, [1, 5], null),
        ));
    }

    public function testDeniesUserWithoutMatchingGroup(): void
    {
        $strategy = new UserGroupAccessStrategy();

        self::assertFalse($strategy->isEnabled(
            ['groupIds' => [2, 5]],
            new FeatureContext(null, 42, [1, 3], null),
        ));
    }
}
