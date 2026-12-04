<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Migration;

use Bitrix\Main\Application;

use Bitrix\Main\Data\Connection;
use Bitrix\Main\DB\Connection as DBConnection;

abstract class Migration
{
    abstract public function up(): void;

    abstract public function down(): void;

    public function __construct(
        protected DBConnection|Connection|null $connection = null
    )
    {
        $this->connection ??= Application::getConnection();
    }

    public function shouldRun(): bool
    {
        return true;
    }
}
