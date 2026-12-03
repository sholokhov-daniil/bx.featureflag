<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Entity;

/** A user referenced by feature flag audit metadata. */
final readonly class User
{
    public function __construct(
        public int $id,
        public string $name,
        public string $lastName,
        public string $secondName,
        public string $login,
    ) {
    }

    public function displayName(): string
    {
        return trim(implode(' ', array_filter(
            [$this->lastName, $this->name, $this->secondName],
            static fn(string $part): bool => $part !== '',
        )));
    }
}
