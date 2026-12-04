<?php

declare(strict_types=1);

use Sholokhov\Featureflag\Infrastructure\Migration\Migration;

return new class extends Migration {
    private const string TABLE_NAME = 'sholokhov_featureflag_tags';
    private const string COLUMN_NAME = 'COLOR';

    public function up(): void
    {
        if (!$this->connection->isTableExists(self::TABLE_NAME)) {
            throw new RuntimeException('Table "' . self::TABLE_NAME . '" does not exist.');
        }

        if ($this->connection->getTableField(self::TABLE_NAME, self::COLUMN_NAME) !== null) {
            throw new RuntimeException(sprintf(
                'Column "%s" already exists in table "%s".',
                self::COLUMN_NAME,
                self::TABLE_NAME,
            ));
        }

        $sqlHelper = $this->connection->getSqlHelper();
        $this->connection->queryExecute(sprintf(
            'ALTER TABLE %s ADD COLUMN %s VARCHAR(7) NOT NULL DEFAULT \'%s\'',
            $sqlHelper->quote(self::TABLE_NAME),
            $sqlHelper->quote(self::COLUMN_NAME),
            $sqlHelper->forSql('#64748b'),
        ));
        $this->connection->clearCaches(self::TABLE_NAME);
    }

    public function down(): void
    {
        if (!$this->connection->isTableExists(self::TABLE_NAME)) {
            throw new RuntimeException('Table "' . self::TABLE_NAME . '" does not exist.');
        }

        if ($this->connection->getTableField(self::TABLE_NAME, self::COLUMN_NAME) === null) {
            throw new RuntimeException(sprintf(
                'Column "%s" does not exist in table "%s".',
                self::COLUMN_NAME,
                self::TABLE_NAME,
            ));
        }

        $this->connection->dropColumn(self::TABLE_NAME, self::COLUMN_NAME);
    }
};
