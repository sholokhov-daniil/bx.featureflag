<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Facade;

use Sholokhov\Featureflag\Presentation\Input\FeatureFlagData;

/** Immutable input contract for registering a feature flag through the public API. */
final readonly class FeatureFlagInput extends FeatureFlagData
{
}
