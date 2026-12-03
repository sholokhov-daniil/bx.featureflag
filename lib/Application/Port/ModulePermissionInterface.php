<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Port;

/** Module-level authorization exposed to presentation adapters. */
interface ModulePermissionInterface
{
    public function canRead(): bool;

    public function canWrite(): bool;

    public function isDenied(): bool;

    public function hasFullAccess(): bool;

    public function getAccess(): string;
}
