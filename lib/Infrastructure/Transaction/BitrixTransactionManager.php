<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Transaction;

use Bitrix\Main\Application;
use Sholokhov\Featureflag\Application\Port\TransactionManagerInterface;
use Throwable;

final class BitrixTransactionManager implements TransactionManagerInterface
{
    public function run(callable $operation): mixed
    {
        $connection = Application::getConnection();
        $connection->startTransaction();

        try {
            $result = $operation();
            $connection->commitTransaction();

            return $result;
        } catch (Throwable $exception) {
            $connection->rollbackTransaction();
            throw $exception;
        }
    }
}
