<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Port;

use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

interface FeatureContextProviderInterface
{
    public function current(): FeatureContext;
}
