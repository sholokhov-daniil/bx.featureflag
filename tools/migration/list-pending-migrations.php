<?php

declare(strict_types=1);

use Bitrix\Main\Loader;
use Sholokhov\Featureflag\Infrastructure\Migration\MigrationHistoryStore;
use Sholokhov\Featureflag\Infrastructure\Migration\MigrationRunner;

$moduleRoot = dirname(__DIR__, 2);
$documentRoot = dirname($moduleRoot, 3);
$prologPath = $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

try {
    if (!is_file($prologPath)) {
        throw new RuntimeException(sprintf('Bitrix prolog not found: %s', $prologPath));
    }

    $_SERVER['DOCUMENT_ROOT'] = $documentRoot;
    $DOCUMENT_ROOT = $documentRoot;

    define('NO_KEEP_STATISTIC', true);
    define('NOT_CHECK_PERMISSIONS', true);

    require_once $prologPath;

    if (!Loader::includeModule('sholokhov.featureflag')) {
        throw new RuntimeException('Module "sholokhov.featureflag" is not installed');
    }

    $pending = (new MigrationRunner(new MigrationHistoryStore()))->getPendingMigrationNames();
    $useColors = stream_isatty(STDOUT)
        && getenv('NO_COLOR') === false
        && getenv('TERM') !== 'dumb';
    $colorize = static function (string $text, string $color) use ($useColors): string {
        return $useColors ? sprintf("\033[%sm%s\033[0m", $color, $text) : $text;
    };

    if ($pending === []) {
        fwrite(STDOUT, $colorize("✓ Все миграции выполнены.\n", '32'));
        exit(0);
    }

    fwrite(STDOUT, sprintf(
        "%s (%s):\n",
        $colorize('Ожидают выполнения', '1;33'),
        $colorize((string)count($pending), '1;33'),
    ));

    foreach ($pending as $name) {
        fwrite(STDOUT, sprintf("  %s %s\n", $colorize('•', '33'), $colorize($name, '36')));
    }
} catch (Throwable $exception) {
    fwrite(STDERR, sprintf("Ошибка получения списка миграций: %s\n", $exception->getMessage()));
    exit(1);
}
