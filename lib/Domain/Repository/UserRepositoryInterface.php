<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Repository;

use Sholokhov\Featureflag\Domain\Collection\UserCollection;

interface UserRepositoryInterface
{
    /** @param list<int> $ids */
    public function findByIds(array $ids): UserCollection;
}
