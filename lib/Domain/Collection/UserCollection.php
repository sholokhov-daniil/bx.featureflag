<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Collection;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Sholokhov\Featureflag\Domain\Entity\User;
use Traversable;

/** @implements IteratorAggregate<int, User> */
final class UserCollection implements IteratorAggregate, Countable
{
    /** @var array<int, User> */
    private array $users = [];

    /** @param iterable<User> $users */
    public function __construct(iterable $users = [])
    {
        foreach ($users as $user) {
            $this->users[$user->id] = $user;
        }
    }

    public function getById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->users);
    }

    public function count(): int
    {
        return count($this->users);
    }
}
