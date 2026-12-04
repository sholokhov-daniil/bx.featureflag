<?php

declare(strict_types=1);

use Sholokhov\Featureflag\Infrastructure\Migration\Migration;

return new class extends Migration {
    public function up(): void
    {
        $moduleRoot = dirname(__DIR__);
        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;

        if (!is_string($documentRoot) || $documentRoot === '') {
            throw new RuntimeException('Document root is not configured.');
        }

        $from = $moduleRoot . DIRECTORY_SEPARATOR . 'install'
            . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'sholokhov'
            . DIRECTORY_SEPARATOR . 'featureflag' . DIRECTORY_SEPARATOR . 'admin';

        $to = rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'local' . DIRECTORY_SEPARATOR . 'js'
            . DIRECTORY_SEPARATOR . 'sholokhov' . DIRECTORY_SEPARATOR . 'featureflag' . DIRECTORY_SEPARATOR . 'admin';

        if (!is_dir($from)) {
            throw new RuntimeException(sprintf('Admin assets directory not found: %s', $from));
        }

        if (!function_exists('CopyDirFiles')) {
            throw new RuntimeException('Bitrix CopyDirFiles() function is not available.');
        }

        if (!CopyDirFiles($from, $to, true, true)) {
            throw new RuntimeException(sprintf('Failed to copy admin assets from %s to %s.', $from, $to));
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($files as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $sourcePath = $file->getPathname();
            $relativePath = substr($sourcePath, strlen($from) + 1);
            $destinationPath = $to . DIRECTORY_SEPARATOR . $relativePath;

            if (!is_file($destinationPath)) {
                throw new RuntimeException(sprintf('Admin asset was not copied: %s', $destinationPath));
            }

            $sourceHash = hash_file('sha256', $sourcePath);
            $destinationHash = hash_file('sha256', $destinationPath);

            if ($sourceHash === false || $sourceHash !== $destinationHash) {
                throw new RuntimeException(sprintf('Admin asset was not copied correctly: %s', $destinationPath));
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Admin asset update cannot be rolled back automatically.');
    }
};
