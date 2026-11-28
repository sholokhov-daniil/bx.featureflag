<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\UseCase;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Exception\EntityNotFound;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Application\Services\FeatureAccessStrategyValidator;

final readonly class UpdateFeatureFlag
{
    public function __construct(
        private FeatureFlagRepositoryInterface $repository,
        private TagRepositoryInterface $tags,
        private FeatureAccessStrategyValidator $strategyValidator,
    )
    {
    }

    public function execute(FeatureFlag $feature): FeatureFlag
    {
        $this->strategyValidator->validate($feature->getStrategies());

        if ($this->repository->findByCode($feature->getCode()) === null) {
            throw new EntityNotFound(sprintf('Feature flag "%s" was not found', $feature->getCode()));
        }

        if ($feature->getTagId() !== null && $this->tags->findById($feature->getTagId()) === null) {
            throw new EntityNotFound(sprintf('Tag "%d" was not found', $feature->getTagId()));
        }

        return $this->repository->update($feature);
    }
}
