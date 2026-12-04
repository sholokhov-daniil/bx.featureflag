<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Migration;

use RuntimeException;
use Sholokhov\Featureflag\Infrastructure\Persistence\Orm\MigrationHistoryTable;

final class MigrationHistoryStore implements MigrationHistoryStoreInterface
{
    public function ensureSchema(): void
    {
        $entity = MigrationHistoryTable::getEntity();
        $connection = $entity->getConnection();

        if (!$connection->isTableExists(MigrationHistoryTable::getTableName())) {
            $entity->createDbTable();
        }
    }

    public function getAppliedNames(): array
    {
        $connection = MigrationHistoryTable::getEntity()->getConnection();
        if (!$connection->isTableExists(MigrationHistoryTable::getTableName())) {
            return [];
        }

        $result = MigrationHistoryTable::getList([
            'select' => [MigrationHistoryTable::FIELD_NAME],
            'order' => [MigrationHistoryTable::FIELD_NAME => 'ASC'],
        ]);

        $names = [];
        while ($row = $result->fetch()) {
            $names[] = (string)$row[MigrationHistoryTable::FIELD_NAME];
        }

        return $names;
    }

    public function getLatestAppliedName(): ?string
    {
        $row = MigrationHistoryTable::getList([
            'select' => [MigrationHistoryTable::FIELD_NAME],
            'order' => [MigrationHistoryTable::FIELD_NAME => 'DESC'],
            'limit' => 1,
        ])->fetch();

        return $row === false ? null : (string)$row[MigrationHistoryTable::FIELD_NAME];
    }

    public function markApplied(string $name): void
    {
        $result = MigrationHistoryTable::add([
            MigrationHistoryTable::FIELD_NAME => $name,
        ]);

        if (!$result->isSuccess()) {
            throw new RuntimeException(implode('; ', $result->getErrorMessages()));
        }
    }

    public function forgetApplied(string $name): void
    {
        $result = MigrationHistoryTable::delete($name);
        if (!$result->isSuccess()) {
            throw new RuntimeException(implode('; ', $result->getErrorMessages()));
        }
    }
}
