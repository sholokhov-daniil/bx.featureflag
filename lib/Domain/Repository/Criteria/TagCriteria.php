<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Repository\Criteria;

use InvalidArgumentException;

/**
 * Критерии поиска тегов
 */
final readonly class TagCriteria
{
    /** @param list<int> $ids */
    public function __construct(
        public ?int $id = null,
        public ?string $name = null,
        public ?int $limit = null,
        public int $offset = 0,
        public array $ids = [],
    )
    {
        if ($limit !== null && $limit < 1) {
            throw new InvalidArgumentException(
                'Limit must be greater than zero'
            );
        }

        if ($id !== null && $id < 1) {
            throw new InvalidArgumentException('ID must be greater than zero');
        }

        foreach ($ids as $requestedId) {
            if ($requestedId < 1) {
                throw new InvalidArgumentException('IDs must be greater than zero');
            }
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
