<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Migration;

use DateTimeImmutable;
use RuntimeException;

final class MigrationRunner
{
    private readonly string $migrationsPath;

    public function __construct(
        private readonly MigrationHistoryStoreInterface $storage,
        ?string $migrationsPath = null,
    ) {
        $this->migrationsPath = $migrationsPath ?? dirname(__DIR__, 3) . '/migrations';
    }

    /**
     * Запускает все ожидающие миграции по возрастанию имени файла.
     * Если shouldRun() возвращает false, текущая и последующие миграции остаются ожидающими.
     *
     * @return list<string> Имена успешно запущенных файлов миграций.
     */
    public function migrate(): array
    {
        $files = $this->getMigrationFiles();
        $this->storage->ensureSchema();
        $applied = array_fill_keys($this->storage->getAppliedNames(), true);
        $migrated = [];

        foreach ($files as $name => $path) {
            if (isset($applied[$name])) {
                continue;
            }

            $migration = $this->loadMigration($path);
            if (!$migration->shouldRun()) {
                break;
            }

            $migration->up();
            $this->storage->markApplied($name);
            $migrated[] = $name;
        }

        return $migrated;
    }

    /**
     * Возвращает миграции, которых ещё нет в истории выполнения.
     * Метод не загружает файлы миграций и не выполняет их код.
     *
     * @return list<string>
     */
    public function getPendingMigrationNames(): array
    {
        $files = $this->getMigrationFiles();
        $applied = array_fill_keys($this->storage->getAppliedNames(), true);

        return array_values(array_filter(
            array_keys($files),
            static fn(string $name): bool => !isset($applied[$name]),
        ));
    }

    /** Откатывает одну последнюю успешно применённую миграцию. */
    public function rollback(): ?string
    {
        $this->storage->ensureSchema();
        $name = $this->storage->getLatestAppliedName();
        if ($name === null) {
            return null;
        }

        if (!$this->isValidMigrationName($name)) {
            throw new RuntimeException(sprintf('Invalid migration name in history: %s', $name));
        }

        $path = $this->migrationsPath . DIRECTORY_SEPARATOR . $name;
        if (!is_file($path)) {
            throw new RuntimeException(sprintf('Migration file not found: %s', $name));
        }

        $migration = $this->loadMigration($path);
        $migration->down();
        $this->storage->forgetApplied($name);

        return $name;
    }

    /** @return array<string, string> Map of migration filename to full path, sorted by filename. */
    private function getMigrationFiles(): array
    {
        if (!is_dir($this->migrationsPath)) {
            throw new RuntimeException(sprintf('Migrations directory not found: %s', $this->migrationsPath));
        }

        $paths = glob($this->migrationsPath . DIRECTORY_SEPARATOR . '*.php') ?: [];
        $files = [];

        foreach ($paths as $path) {
            if (!is_file($path)) {
                continue;
            }

            $name = basename($path);
            if (!$this->isValidMigrationName($name)) {
                throw new RuntimeException(sprintf(
                    'Migration filename must start with a valid YmdHis or YmdHisv timestamp: %s',
                    $name,
                ));
            }

            $files[$name] = $path;
        }

        uksort($files, function (string $left, string $right): int {
            $timestampOrder = strcmp(
                $this->getSortableTimestamp($left),
                $this->getSortableTimestamp($right),
            );

            return $timestampOrder !== 0 ? $timestampOrder : strcmp($left, $right);
        });

        return $files;
    }

    private function isValidMigrationName(string $name): bool
    {
        if (
            strlen($name) > 255
            || preg_match('/^\d{14}(?:\d{3})?_[A-Za-z0-9][A-Za-z0-9_-]*\.php$/D', $name) !== 1
        ) {
            return false;
        }

        $timestamp = substr($name, 0, 14);
        $date = DateTimeImmutable::createFromFormat('!YmdHis', $timestamp);

        return $date !== false && $date->format('YmdHis') === $timestamp;
    }

    private function getSortableTimestamp(string $name): string
    {
        $timestamp = explode('_', $name, 2)[0];

        return strlen($timestamp) === 14 ? $timestamp . '000' : $timestamp;
    }

    private function loadMigration(string $path): Migration
    {
        $migration = require $path;
        if (!$migration instanceof Migration) {
            throw new RuntimeException(sprintf(
                'Migration file must return an instance of %s: %s',
                Migration::class,
                basename($path),
            ));
        }

        return $migration;
    }
}
