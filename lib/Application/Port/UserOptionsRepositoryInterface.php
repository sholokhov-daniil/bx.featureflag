<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Port;

interface UserOptionsRepositoryInterface
{
    public function get(string $category, string $name): mixed;

    /** @param array<string, mixed> $value */
    public function save(string $category, string $name, array $value): void;
}
