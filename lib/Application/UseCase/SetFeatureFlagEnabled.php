<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\UseCase;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Exception\EntityNotFound;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;

/** Changes the global enabled state without evaluating runtime access rules. */
final readonly class SetFeatureFlagEnabled
{
    public function __construct(private FeatureFlagRepositoryInterface $repository)
    {
    }

    public function execute(string $code, bool $enabled): FeatureFlag
    {
        $flag = $this->repository->findByCode($code)
            ?? throw new EntityNotFound(sprintf('Feature flag "%s" was not found', $code));

        $enabled ? $flag->enable() : $flag->disable();

        return $this->repository->update($flag);
    }
}
