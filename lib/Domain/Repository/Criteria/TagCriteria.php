<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Repository\Criteria;

use InvalidArgumentException;
use Sholokhov\Featureflag\Domain\Repository\Criteria\Tag\TagSort;

/**
 * Критерии поиска тегов
 */
final readonly class TagCriteria
{
    public function __construct(
        public ?int $id = null,
        public ?string $name = null,
        public TagSort $sort = TagSort::SortAscNameAscIdAsc,
        public ?int $limit = null,
        public int $offset = 0,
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
