<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Rule;

interface FeatureRuleRegistryInterface
{
    public function register(FeatureRuleInterface $rule): self;

    /** @return list<FeatureRuleInterface> */
    public function all(): array;

    /** @return list<FeatureRuleInterface> */
    public function forFeature(string $code): array;
}
