<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Migration;

interface MigrationHistoryStoreInterface
{
    public function ensureSchema(): void;

    /** @return list<string> Migration filenames in the order they were applied. */
    public function getAppliedNames(): array;

    public function getLatestAppliedName(): ?string;

    public function markApplied(string $name): void;

    public function forgetApplied(string $name): void;
}
