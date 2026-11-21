<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Repository\Criteria;

use InvalidArgumentException;

/**
 * Критерии поиска фича-флагов.
 */
final readonly class FeatureFlagCriteria
{
    public function __construct(
        public ?string $code = null,
        public ?string $name = null,
        public ?bool $enabled = null,
        public ?int $tagId = null,
        // TODO: сделать сортировку множественной
        public FeatureFlagSort $sort = FeatureFlagSort::CreatedAtDesc,
        public ?int $limit = null,
        public int $offset = 0,
    ) {
        if ($limit !== null && $limit < 1) {
            throw new InvalidArgumentException(
                'Limit must be greater than zero'
            );
        }

        if ($offset < 0) {
            throw new InvalidArgumentException(
                'Offset cannot be negative'
            );
        }

        if ($offset > 0 && $limit === null) {
            throw new InvalidArgumentException(
                'Offset requires a limit'
            );
        }
    }
}