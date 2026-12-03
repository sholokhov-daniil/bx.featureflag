<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Domain\Strategy\Access;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Domain\Strategy\Access\UserIdAccessStrategy;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final class UserIdAccessStrategyTest extends TestCase
{
    public function testMatchesUserIdFromDelimitedConfiguration(): void
    {
        $strategy = new UserIdAccessStrategy();

        self::assertTrue($strategy->isEnabled(
            ['userIds' => '7, 42; 99'],
            new FeatureContext(null, 42, [], null),
        ));
    }

    public function testGuestOrNonMatchingUserIsDenied(): void
    {
        $strategy = new UserIdAccessStrategy();

        self::assertFalse($strategy->isEnabled(
            ['userIds' => [42]],
            new FeatureContext(null, 0, [], null),
        ));
        self::assertFalse($strategy->isEnabled(
            ['userIds' => [42]],
            new FeatureContext(null, 43, [], null),
        ));
    }
}
