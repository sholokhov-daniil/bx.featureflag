<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\UseCase;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Exception\EntityNotFound;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Application\Services\FeatureAccessStrategyValidator;

final readonly class CreateFeatureFlag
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
        $this->strategyValidator->validate($feature->strategies);

        if ($feature->tagId !== null && $this->tags->findById($feature->tagId) === null) {
            throw new EntityNotFound(sprintf('Tag "%d" was not found', $feature->tagId));
        }

        return $this->repository->create($feature);
    }
}
