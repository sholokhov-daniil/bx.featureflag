<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Strategy;

/** Registry for UI-configurable strategies shown in the admin catalog. */
interface StrategyRegistryInterface
{
    public function register(FeatureStrategyInterface $strategy): static;

    public function get(string $code): ?FeatureStrategyInterface;

    /** @return list<FeatureStrategyInterface> */
    public function getAll(): array;
}
