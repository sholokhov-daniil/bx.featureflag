<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Infrastructure\Migration;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Infrastructure\Migration\MigrationRunner;
use Sholokhov\Featureflag\Infrastructure\Migration\MigrationHistoryStoreInterface;
use RuntimeException;

final class MigrationRunnerTest extends TestCase
{
    private string $migrationsPath;

    protected function setUp(): void
    {
        $this->migrationsPath = sys_get_temp_dir() . '/featureflag-migrations-' . bin2hex(random_bytes(6));
        mkdir($this->migrationsPath, recursive: true);
        $GLOBALS['featureflag_migration_events'] = [];
    }

    protected function tearDown(): void
    {
        foreach (glob($this->migrationsPath . '/*.php') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->migrationsPath);
        unset($GLOBALS['featureflag_migration_events']);
    }

    public function testMigrateRunsPendingFilesInTimestampOrderOnlyOnce(): void
    {
        $this->writeMigration('20261204000200_second.php', 'second');
        $this->writeMigration('20261204000100_first.php', 'first');
        $storage = new InMemoryMigrationStorage();
        $runner = new MigrationRunner($storage, $this->migrationsPath);

        self::assertSame([
            '20261204000100_first.php',
            '20261204000200_second.php',
        ], $runner->migrate());
        self::assertSame(['up:first', 'up:second'], $GLOBALS['featureflag_migration_events']);
        self::assertSame([
            '20261204000100_first.php',
            '20261204000200_second.php',
        ], $storage->applied);

        self::assertSame([], $runner->migrate());
        self::assertSame(['up:first', 'up:second'], $GLOBALS['featureflag_migration_events']);
    }

    public function testPendingMigrationNamesAreListedWithoutExecutingThem(): void
    {
        $this->writeMigration('20261204000100_applied.php', 'applied');
        $this->writeMigration('20261204000200_pending.php', 'pending');
        $this->writeMigration('20261204000300_waiting.php', 'waiting', shouldRun: false);
        $storage = new InMemoryMigrationStorage(['20261204000100_applied.php']);
        $runner = new MigrationRunner($storage, $this->migrationsPath);

        self::assertSame([
            '20261204000200_pending.php',
            '20261204000300_waiting.php',
        ], $runner->getPendingMigrationNames());
        self::assertSame([], $GLOBALS['featureflag_migration_events']);
        self::assertSame(['20261204000100_applied.php'], $storage->applied);
        self::assertSame(0, $storage->ensureSchemaCalls);
    }

    public function testMillisecondTimestampsAreAcceptedAndSortedWithLegacyNames(): void
    {
        $this->writeMigration('20261204000100001_millisecond_after.php', 'millisecond-after');
        $this->writeMigration('20261204000100_legacy.php', 'legacy');
        $this->writeMigration('20261204000100000_millisecond_zero.php', 'millisecond-zero');
        $runner = new MigrationRunner(new InMemoryMigrationStorage(), $this->migrationsPath);

        self::assertSame([
            '20261204000100000_millisecond_zero.php',
            '20261204000100_legacy.php',
            '20261204000100001_millisecond_after.php',
        ], $runner->migrate());
    }

    public function testFalseShouldRunStopsAtThatMigrationAndLeavesItPending(): void
    {
        $this->writeMigration('20261204000100_waiting.php', 'waiting', shouldRun: false);
        $this->writeMigration('20261204000200_later.php', 'later');
        $storage = new InMemoryMigrationStorage();

        self::assertSame([], (new MigrationRunner($storage, $this->migrationsPath))->migrate());
        self::assertSame([], $GLOBALS['featureflag_migration_events']);
        self::assertSame([], $storage->applied);
    }

    public function testRollbackRevertsOnlyTheLatestAppliedMigration(): void
    {
        $this->writeMigration('20261204000100_first.php', 'first');
        $this->writeMigration('20261204000200_second.php', 'second');
        $storage = new InMemoryMigrationStorage([
            '20261204000100_first.php',
            '20261204000200_second.php',
        ]);
        $runner = new MigrationRunner($storage, $this->migrationsPath);

        self::assertSame('20261204000200_second.php', $runner->rollback());
        self::assertSame(['down:second'], $GLOBALS['featureflag_migration_events']);
        self::assertSame(['20261204000100_first.php'], $storage->applied);
    }

    public function testMigrationFilenameMustStartWithTimestamp(): void
    {
        $this->writeMigration('create_table.php', 'invalid');

        $this->expectException(RuntimeException::class);
        (new MigrationRunner(new InMemoryMigrationStorage(), $this->migrationsPath))->migrate();
    }

    private function writeMigration(string $filename, string $event, bool $shouldRun = true): void
    {
        $shouldRunCode = $shouldRun ? 'true' : 'false';
        $migrationCode = <<<PHP
<?php
return new class extends \\Sholokhov\\Featureflag\\Infrastructure\\Migration\\Migration {
    public function __construct(?\\Bitrix\\Main\\DB\\Connection \$connection = null) { \$this->connection = \$connection; }
    public function shouldRun(): bool { return {$shouldRunCode}; }
    public function up(): void { \$GLOBALS['featureflag_migration_events'][] = 'up:{$event}'; }
    public function down(): void { \$GLOBALS['featureflag_migration_events'][] = 'down:{$event}'; }
};
PHP;
        file_put_contents($this->migrationsPath . '/' . $filename, $migrationCode);
    }
}

final class InMemoryMigrationStorage implements MigrationHistoryStoreInterface
{
    public int $ensureSchemaCalls = 0;

    /** @param list<string> $applied */
    public function __construct(public array $applied = [])
    {
    }

    public function ensureSchema(): void
    {
        $this->ensureSchemaCalls++;
    }

    /** @return list<string> */
    public function getAppliedNames(): array
    {
        return $this->applied;
    }

    public function getLatestAppliedName(): ?string
    {
        return $this->applied === [] ? null : $this->applied[array_key_last($this->applied)];
    }

    public function markApplied(string $name): void
    {
        $this->applied[] = $name;
    }

    public function forgetApplied(string $name): void
    {
        $this->applied = array_values(array_filter(
            $this->applied,
            static fn(string $appliedName): bool => $appliedName !== $name,
        ));
    }
}
