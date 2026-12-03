<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Strategy;

interface StrategyRegistryInterface
{
    public function register(FeatureAccessStrategyInterface $strategy): static;

    public function get(string $code): ?FeatureAccessStrategyInterface;

    /** @return list<FeatureAccessStrategyInterface> */
    public function getAll(): array;
}
