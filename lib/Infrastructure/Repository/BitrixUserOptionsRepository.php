<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Repository;

use Sholokhov\Featureflag\Application\Port\UserOptionsRepositoryInterface;

final class BitrixUserOptionsRepository implements UserOptionsRepositoryInterface
{
    public function get(string $category, string $name): mixed
    {
        return \CUserOptions::GetOption($category, $name, []);
    }

    public function save(string $category, string $name, array $value): void
    {
        \CUserOptions::SetOption($category, $name, $value);
    }
}
