<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\ValueObject;

final readonly class FeatureContext
{
    /** @param list<int> $userGroupIds */
    public function __construct(
        public ?string $ipAddress,
        public int $userId,
        public array $userGroupIds,
        public ?string $siteId,
        public bool $isAdmin = false,
    ) {
    }
}
