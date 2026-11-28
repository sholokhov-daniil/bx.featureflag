<?php

namespace Sholokhov\Featureflag\Presentation\Compatibility;

use Sholokhov\Featureflag\Domain\Rule\FeatureRuleInterface;
use Sholokhov\Featureflag\Domain\Rule\FeatureRuleRegistryInterface;

/** @deprecated Use Domain\Rule\FeatureRuleRegistryInterface. */
interface RuleRegistryInterface extends FeatureRuleRegistryInterface
{
    /** @return list<FeatureRuleInterface> */
    public function getRules(): array;

    /** @return list<FeatureRuleInterface> */
    public function getByCode(string $code): array;
}
