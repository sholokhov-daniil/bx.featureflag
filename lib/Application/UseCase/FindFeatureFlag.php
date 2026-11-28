<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\UseCase;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;

final readonly class FindFeatureFlag
{
    public function __construct(private FeatureFlagRepositoryInterface $repository)
    {
    }

    public function execute(string $code): ?FeatureFlag
    {
        return $this->repository->findByCode($code);
    }
}
