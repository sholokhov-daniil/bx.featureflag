<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Port;

interface TransactionManagerInterface
{
    /**
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    public function run(callable $operation): mixed;
}
