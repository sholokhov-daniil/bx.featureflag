<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Registry;

use Sholokhov\Featureflag\Domain\Strategy\FeatureAccessStrategyInterface;
use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface;

final class InMemoryFeatureAccessStrategyRegistry implements StrategyRegistryInterface
{
    /** @var array<string, FeatureAccessStrategyInterface> */
    private array $strategies = [];

    public function register(FeatureAccessStrategyInterface $strategy): static
    {
        $this->strategies[$strategy->getCode()] = $strategy;

        return $this;
    }

    public function get(string $code): ?FeatureAccessStrategyInterface
    {
        return $this->strategies[$code] ?? null;
    }

    /** @return list<FeatureAccessStrategyInterface> */
    public function getAll(): array
    {
        return array_values($this->strategies);
    }
}
