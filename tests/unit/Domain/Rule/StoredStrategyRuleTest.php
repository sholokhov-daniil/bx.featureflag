<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Domain\Rule;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sholokhov\Featureflag\Domain\Rule\StoredStrategyRule;
use Sholokhov\Featureflag\Domain\Strategy\FeatureAccessStrategyInterface;
use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;
use Sholokhov\Featureflag\Domain\DTO\FeatureStrategyConfiguration;

final class StoredStrategyRuleTest extends TestCase
{
    public function testAllowsFeatureWhenAnyRegisteredStrategyMatches(): void
    {
        $first = $this->createStub(FeatureAccessStrategyInterface::class);
        $first->method('isEnabled')->willReturn(false);
        $second = $this->createStub(FeatureAccessStrategyInterface::class);
        $second->method('isEnabled')->willReturn(true);

        $registry = $this->createStub(StrategyRegistryInterface::class);
        $registry->method('get')->willReturnMap([
            ['ip_list', $first],
            ['user_ids', $second],
        ]);

        $rule = new StoredStrategyRule(
            [
                new FeatureStrategyConfiguration('ip_list', []),
                new FeatureStrategyConfiguration('user_ids', []),
            ],
            $registry,
            $this->context(),
        );

        self::assertTrue($rule->allows());
    }

    public function testUnknownOrNonMatchingStrategiesDenyAccess(): void
    {
        $strategy = $this->createStub(FeatureAccessStrategyInterface::class);
        $strategy->method('isEnabled')->willReturn(false);

        $registry = $this->createStub(StrategyRegistryInterface::class);
        $registry->method('get')->willReturnMap([
            ['unknown', null],
            ['ip_list', $strategy],
        ]);

        $rule = new StoredStrategyRule(
            [
                new FeatureStrategyConfiguration('unknown', []),
                new FeatureStrategyConfiguration('ip_list', []),
            ],
            $registry,
            $this->context(),
        );

        self::assertFalse($rule->allows());
    }

    public function testStrategyExceptionDeniesAccessAndDoesNotEscape(): void
    {
        $strategy = $this->createStub(FeatureAccessStrategyInterface::class);
        $strategy->method('isEnabled')->willThrowException(new RuntimeException('strategy failed'));

        $registry = $this->createStub(StrategyRegistryInterface::class);
        $registry->method('get')->willReturn($strategy);

        $rule = new StoredStrategyRule(
            [new FeatureStrategyConfiguration('ip_list', [])],
            $registry,
            $this->context(),
        );

        self::assertFalse($rule->allows());
    }

    private function context(): FeatureContext
    {
        return new FeatureContext('192.0.2.10', 42, [5], 's1');
    }
}
