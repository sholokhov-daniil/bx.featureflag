<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Compatibility;

use Sholokhov\Featureflag\Domain\Rule\FeatureRuleInterface;
use Sholokhov\Featureflag\Domain\Rule\FeatureRuleRegistryInterface;

/** @deprecated Adapts the old registry method names to the domain registry. */
final readonly class LegacyRuleRegistryAdapter implements RuleRegistryInterface
{
    public function __construct(private FeatureRuleRegistryInterface $registry)
    {
    }

    public function register(FeatureRuleInterface $rule): self
    {
        $this->registry->register($rule);

        return $this;
    }

    /** @return list<FeatureRuleInterface> */
    public function all(): array
    {
        return $this->registry->all();
    }

    /** @return list<FeatureRuleInterface> */
    public function forFeature(string $code): array
    {
        return $this->registry->forFeature($code);
    }

    /** @return list<FeatureRuleInterface> */
    public function getRules(): array
    {
        return $this->all();
    }

    /** @return list<FeatureRuleInterface> */
    public function getByCode(string $code): array
    {
        return $this->forFeature($code);
    }
}
