<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Application\UseCase;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Application\Port\FeatureContextProviderInterface;
use Sholokhov\Featureflag\Application\UseCase\EvaluateFeatureFlag;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Rule\FeatureRuleInterface;
use Sholokhov\Featureflag\Domain\Rule\FeatureRuleRegistryInterface;
use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;
use Sholokhov\Featureflag\Domain\DTO\FeatureStrategyConfiguration;

final class EvaluateFeatureFlagTest extends TestCase
{
    public function testMissingFeatureIsDisabledWithoutReadingContext(): void
    {
        $features = $this->createStub(FeatureFlagRepositoryInterface::class);
        $features->method('findByCode')->willReturn(null);
        $contextProvider = $this->createMock(FeatureContextProviderInterface::class);
        $contextProvider->expects(self::never())->method('current');

        $evaluator = $this->evaluator($features, [], $contextProvider);

        self::assertFalse($evaluator->execute('missing.flag'));
    }

    public function testDisabledFeatureIsFalseWithoutReadingContext(): void
    {
        $features = $this->createStub(FeatureFlagRepositoryInterface::class);
        $features->method('findByCode')->willReturn($this->feature(enabled: false));
        $contextProvider = $this->createMock(FeatureContextProviderInterface::class);
        $contextProvider->expects(self::never())->method('current');

        $evaluator = $this->evaluator($features, [], $contextProvider);

        self::assertFalse($evaluator->execute('checkout.v2'));
    }

    public function testEnabledFeatureWithoutRulesOrStrategiesIsEnabledWithoutReadingContext(): void
    {
        $features = $this->createStub(FeatureFlagRepositoryInterface::class);
        $features->method('findByCode')->willReturn($this->feature());
        $contextProvider = $this->createMock(FeatureContextProviderInterface::class);
        $contextProvider->expects(self::never())->method('current');

        $evaluator = $this->evaluator($features, [], $contextProvider);

        self::assertTrue($evaluator->execute('checkout.v2'));
    }

    public function testEveryRuntimeRuleMustAllowTheFeature(): void
    {
        $features = $this->createStub(FeatureFlagRepositoryInterface::class);
        $features->method('findByCode')->willReturn($this->feature(strategies: [
            new FeatureStrategyConfiguration('ip_list', ['ips' => ['192.0.2.10']]),
        ]));

        $context = new FeatureContext('192.0.2.10', 42, [], 's1');
        $contextProvider = $this->createMock(FeatureContextProviderInterface::class);
        $contextProvider->expects(self::once())->method('current')->willReturn($context);

        $allowRule = $this->createStub(FeatureRuleInterface::class);
        $allowRule->method('isEnabled')->willReturn(true);
        $denyRule = $this->createStub(FeatureRuleInterface::class);
        $denyRule->method('isEnabled')->willReturn(false);

        $evaluator = $this->evaluator($features, [$allowRule, $denyRule], $contextProvider);

        self::assertFalse($evaluator->execute('checkout.v2'));
    }

    /** @param list<FeatureRuleInterface> $rules */
    private function evaluator(
        FeatureFlagRepositoryInterface $features,
        array $rules,
        FeatureContextProviderInterface $contextProvider,
    ): EvaluateFeatureFlag {
        $ruleRegistry = $this->createStub(FeatureRuleRegistryInterface::class);
        $ruleRegistry->method('forFeature')->willReturn($rules);

        return new EvaluateFeatureFlag(
            $features,
            $ruleRegistry,
            $this->createStub(StrategyRegistryInterface::class),
            $contextProvider,
        );
    }

    /** @param list<FeatureStrategyConfiguration> $strategies */
    private function feature(bool $enabled = true, array $strategies = []): FeatureFlag
    {
        return new FeatureFlag('checkout.v2', 'Checkout v2', '', $enabled, strategies: $strategies);
    }
}
