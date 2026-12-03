<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Mapper;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Presentation\Input\FeatureFlagData;
use Sholokhov\Featureflag\Presentation\Validation\StrategyConfigurationValidator;

/** Prepares and maps input shared by the public and HTTP adapters. */
final readonly class FeatureFlagFactory
{
    public function __construct(
        private StrategyConfigurationValidator $validator,
        private FeatureFlagInputMapper $mapper,
    ) {
    }

    public function create(FeatureFlagData $input): FeatureFlag
    {
        $strategies = $this->validator->validateBulk($input->strategies);

        return $this->mapper->toEntity($input, $strategies);
    }
}
