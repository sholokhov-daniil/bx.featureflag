<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Exception;

use DomainException;

final class DuplicateFeatureFlagCode extends DomainException
{
    public function __construct(string $code)
    {
        parent::__construct(sprintf('Feature flag "%s" already exists', $code));
    }
}
