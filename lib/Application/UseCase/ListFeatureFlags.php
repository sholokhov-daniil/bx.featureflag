<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\UseCase;

use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;

final readonly class ListFeatureFlags
{
    public function __construct(private FeatureFlagRepositoryInterface $repository)
    {
    }

    public function execute(?FeatureFlagCriteria $criteria = null): iterable
    {
        return $this->repository->find($criteria ?? new FeatureFlagCriteria());
    }
}
