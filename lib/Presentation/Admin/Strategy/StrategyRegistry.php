<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Strategy;

/** In-memory registry for the admin strategy catalog. */
final class StrategyRegistry implements StrategyRegistryInterface
{
    /** @var array<string, FeatureStrategyInterface> */
    private array $strategies = [];

    public function register(FeatureStrategyInterface $strategy): static
    {
        $this->strategies[$strategy->getCode()] = $strategy;

        return $this;
    }

    public function get(string $code): ?FeatureStrategyInterface
    {
        return $this->strategies[$code] ?? null;
    }

    /** @return list<FeatureStrategyInterface> */
    public function getAll(): array
    {
        return array_values($this->strategies);
    }
}
