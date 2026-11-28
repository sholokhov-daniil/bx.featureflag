<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Rule;

use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

interface FeatureRuleInterface
{
    public function isSupported(string $code): bool;

    public function isEnabled(string $code, FeatureContext $context): bool;
}
