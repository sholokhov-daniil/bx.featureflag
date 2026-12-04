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

    if (!Loader::includeModule("sholokhov.featureflag")) {
        throw new RuntimeException(sprintf('Module "%s" is not installed', 'sholokhov.featureflag'));
    }

    $migrated = (new MigrationRunner(new MigrationHistoryStore()))->migrate();

    if ($migrated === []) {
        fwrite(STDOUT, "Новых миграций нет.\n");
        exit(0);
    }

    foreach ($migrated as $name) {
        fwrite(STDOUT, sprintf("Выполнена миграция: %s\n", $name));
    }

    fwrite(STDOUT, sprintf("Успешно выполнено миграций: %d\n", count($migrated)));
} catch (Throwable $exception) {
    fwrite(STDERR, sprintf("Ошибка выполнения миграций: %s\n", $exception->getMessage()));
    exit(1);
}
