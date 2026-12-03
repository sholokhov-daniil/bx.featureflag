<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Persistence\Orm;

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\ORM\Event;
use Bitrix\Main\ORM\EventResult;
use Bitrix\Main\ORM\Fields;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\ORM\Data\DataManager;
use Override;
use Sholokhov\Featureflag\Infrastructure\Persistence\FeatureFlagFields;

/**
 * ORM таблица фича-флагов
 *
 * Хранит базовую информацию о фичах:
 * - код фичи
 * - состояние (включена/выключена)
 * - название и описание
 * - служебные поля (дата и пользователь создания/обновления)
 *
 * Поддерживает автоматическое заполнение:
 * - даты создания и обновления
 * - пользователя, создавшего/обновившего запись
 *
 * @package Sholokhov\Featureflag\Infrastructure\Persistence\Orm
 */
class FeatureTable extends DataManager
{
    /** Символьный код фичи (primary key) */
    public const string FIELD_CODE = FeatureFlagFields::Code->value;

    /** Флаг активности */
    public const string FIELD_ENABLED = FeatureFlagFields::Enabled->value;

    /** Название фичи */
    public const string FIELD_NAME = FeatureFlagFields::Name->value;

    /** Описание фичи */
    public const string FIELD_DESCRIPTION = FeatureFlagFields::Description->value;

    /** Идентификатор тега */
    public const string FIELD_TAG_ID = FeatureFlagFields::TagId->value;

    /** JSON-конфигурация стратегий доступа */
    public const string FIELD_STRATEGIES = FeatureFlagFields::Strategies->value;

    /** Дата создания */
    public const string FIELD_DATE_CREATE = FeatureFlagFields::DateCreate->value;

    /** Дата последнего обновления */
    public const string FIELD_DATE_UPDATE = FeatureFlagFields::DateUpdate->value;

    /** Пользователь, создавший запись */
    public const string FIELD_CREATED_BY = FeatureFlagFields::CreatedBy->value;

    /** Пользователь, обновивший запись */
    public const string FIELD_UPDATED_BY = FeatureFlagFields::UpdatedBy->value;

    /** Плановая дата удаления флага  */
    public const string REMOVE_PLANNED_AT = FeatureFlagFields::RemovePlannedAt->value;

    #[Override]
    public static function getTableName(): string
    {
        return 'sholokhov_featureflag';
    }

    /** @return list<Fields\Field> */
    #[Override]
    public static function getMap(): array
    {
        return [
            new Fields\StringField(self::FIELD_CODE)
                ->configurePrimary(),

            new Fields\BooleanField(self::FIELD_ENABLED)
                ->configureDefaultValue(false),

            new Fields\StringField(self::FIELD_NAME)
                ->configureRequired()
                ->configureSize(255),

            new Fields\TextField(self::FIELD_DESCRIPTION)
                ->configureDefaultValue(''),

            new Fields\IntegerField(self::FIELD_TAG_ID)
                ->configureNullable(),

            new Fields\ArrayField(self::FIELD_STRATEGIES)
                ->configureDefaultValue('')
                ->configureSerializationJson(),

            new Fields\DatetimeField(self::FIELD_DATE_CREATE)
                ->configureRequired()
                ->configureDefaultValueNow(),

            new Fields\DatetimeField(self::FIELD_DATE_UPDATE)
                ->configureRequired()
                ->configureDefaultValueNow(),

            new Fields\DatetimeField(self::REMOVE_PLANNED_AT)
                ->configureNullable(),

            new Fields\IntegerField(self::FIELD_CREATED_BY)
                ->configureRequired(),

            new Fields\IntegerField(self::FIELD_UPDATED_BY)
                ->configureRequired(),
        ];
    }

    #[Override]
    public static function onBeforeAdd(Event $event): EventResult
    {
        $result = new EventResult();

        $now = new DateTime();
        $userId = CurrentUser::get()->getId() ?? 0;

        $result->modifyFields([
            self::FIELD_DATE_CREATE => $now,
            self::FIELD_DATE_UPDATE => $now,
            self::FIELD_CREATED_BY => $userId,
            self::FIELD_UPDATED_BY => $userId,
        ]);

        return $result;
    }

    #[Override]
    public static function onBeforeUpdate(Event $event): EventResult
    {
        $result = new EventResult();

        $result->modifyFields([
            self::FIELD_DATE_UPDATE => new DateTime(),
            self::FIELD_UPDATED_BY => CurrentUser::get()->getId() ?? 0,
        ]);

        return $result;
    }
}
