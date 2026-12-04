<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Persistence\Orm;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields;

final class MigrationHistoryTable extends DataManager
{
    public const string FIELD_NAME = 'NAME';

    public static function getTableName(): string
    {
        return 'sholokhov_featureflag_migrations';
    }

    /** @return list<Fields\Field> */
    public static function getMap(): array
    {
        return [
            new Fields\StringField(self::FIELD_NAME)
                ->configureRequired()
                ->configureSize(255)
                ->configurePrimary(),
        ];
    }
}
