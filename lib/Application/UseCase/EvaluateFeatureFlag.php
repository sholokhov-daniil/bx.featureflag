<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\UseCase;

use Sholokhov\Featureflag\Application\Port\FeatureContextProviderInterface;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Rule\FeatureRuleRegistryInterface;
use Sholokhov\Featureflag\Domain\Rule\StoredStrategyRule;
use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface;

final readonly class EvaluateFeatureFlag
{
    public function __construct(
        private FeatureFlagRepositoryInterface $features,
        private FeatureRuleRegistryInterface $rules,
        private StrategyRegistryInterface $strategies,
        private FeatureContextProviderInterface $contextProvider,
    ) {
    }

    public function execute(string $code): bool
    {
        $feature = $this->features->findByCode($code);
        if ($feature === null || !$feature->isEnabled()) {
            return false;
        }

        $rules = $this->rules->forFeature($code);
        $strategies = $feature->getStrategies();
        if ($rules === [] && $strategies === []) {
            return true;
        }

        $context = $this->contextProvider->current();
        foreach ($rules as $rule) {
            if (!$rule->isEnabled($code, $context)) {
                return false;
            }
        }

        if ($strategies === []) {
            return true;
        }

        return (new StoredStrategyRule(
            items: $strategies,
            registry: $this->strategies,
            context: $context,
        ))->allows();
    }
}
