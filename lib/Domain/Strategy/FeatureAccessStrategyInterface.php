<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Strategy;

use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

interface FeatureAccessStrategyInterface
{
    public function getCode(): string;

    /** @param array<string, mixed> $config */
    public function isEnabled(array $config, FeatureContext $context): bool;
}
