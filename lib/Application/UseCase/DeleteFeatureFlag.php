<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\UseCase;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Exception\EntityNotFound;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;

/** Removes a feature flag from persistent storage. */
final readonly class DeleteFeatureFlag
{
    public function __construct(private FeatureFlagRepositoryInterface $repository)
    {
    }

    public function execute(string $code): FeatureFlag
    {
        $feature = $this->repository->findByCode($code);
        if ($feature === null) {
            throw new EntityNotFound(sprintf('Feature flag "%s" was not found', $code));
        }

        $this->repository->deleteByCode($code);

        return $feature;
    }
}
