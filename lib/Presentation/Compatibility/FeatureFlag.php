<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Compatibility;

use Bitrix\Main\Result;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag as FeatureFlagEntity;

/**
 * Backward-compatible facade model.
 *
 * @deprecated Use the application use cases and domain entity inside the module.
 */
final readonly class FeatureFlag
{
    public function __construct(private FeatureFlagEntity $feature)
    {
    }

    public function isEnabled(): bool
    {
        return Feature::isEnabled($this->getCode());
    }

    public function getCode(): string
    {
        return $this->feature->getCode();
    }

    public function getName(): string
    {
        return $this->feature->getName();
    }

    public function getDescription(): string
    {
        return $this->feature->getDescription();
    }

    public function disabled(): Result
    {
        return Feature::disabled($this->getCode());
    }

    public function enabled(): Result
    {
        return Feature::enabled($this->getCode());
    }

    public function delete(): Result
    {
        return Feature::unRegister($this->getCode());
    }
}
