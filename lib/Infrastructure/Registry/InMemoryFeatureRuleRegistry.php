<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Registry;

use Sholokhov\Featureflag\Domain\Rule\FeatureRuleInterface;
use Sholokhov\Featureflag\Domain\Rule\FeatureRuleRegistryInterface;

/** In-memory adapter with aliases for the older public registry API. */
final class InMemoryFeatureRuleRegistry implements FeatureRuleRegistryInterface
{
    /** @var list<FeatureRuleInterface> */
    private array $rules = [];

    public function register(FeatureRuleInterface $rule): FeatureRuleRegistryInterface
    {
        $this->rules[] = $rule;

        return $this;
    }

    /** @return list<FeatureRuleInterface> */
    public function all(): array
    {
        return $this->rules;
    }

    /** @return list<FeatureRuleInterface> */
    public function forFeature(string $code): array
    {
        return array_values(array_filter(
            $this->rules,
            static fn(FeatureRuleInterface $rule): bool => $rule->isSupported($code),
        ));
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
